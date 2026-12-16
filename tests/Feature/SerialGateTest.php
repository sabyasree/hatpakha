<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Serial;
use App\Models\User;
use App\Support\SearchCrawler;
use App\Support\SerialGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * D436 (owner, 2026-12-16: "for every serial, to read more than 3 episodes, they need to login. Payment not required,
 * but they need to login"): episodes 1 to 3 are open; from the fourth a guest gets the opening and a sign-in box, cut
 * on the server; proved search crawlers get the whole text; nothing of it is kept by a shared cache.
 */
class SerialGateTest extends TestCase
{
    use RefreshDatabase;

    private const GOOGLEBOT = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    private const SECRET = 'গোপন কথাটা এইখানে লেখা আছে';

    protected function tearDown(): void
    {
        SearchCrawler::fake();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function body(int $n): string
    {
        return '<p>পর্ব '.$n.' এর প্রথম অনুচ্ছেদ, সবাই পড়তে পারে।</p><p>দ্বিতীয় অনুচ্ছেদ <em>একটু</em> এগোয়।</p><h3>মাঝের শিরোনাম</h3>'
            .'<blockquote><p>চতুর্থ অংশ, তখনও রাত।</p></blockquote><p>'.self::SECRET.'।</p><p>শেষ অনুচ্ছেদ।</p>';
    }

    /** @return array{0: Serial, 1: array<int, Post>} */
    private function serial(): array
    {
        Carbon::setTestNow('2026-12-20 10:00:00');
        $s = Serial::create(['title' => 'কুয়াশার শহর', 'slug' => 'kuasha', 'status' => 'active', 'day' => 6, 'genre' => 'রহস্য', 'logline' => 'এক শহর, যেখানে কুয়াশা নামলে মানুষ হারিয়ে যায়।']);
        $eps = [];
        foreach ([1 => 'কুয়াশা নামে', 2 => 'চিঠি', 3 => 'পুরনো বাড়ি', 4 => 'রাতের ট্রেন', 5 => 'শেষ স্টেশন'] as $n => $t) {
            $eps[$n] = $this->makePost(['slug' => 'kuasha-'.$n, 'title' => 'কুয়াশার শহর (পর্ব '.$n.'): '.$t, 'serial_id' => $s->id, 'episode_no' => $n,
                'published_at' => '2026-12-0'.$n.' 03:30:00', 'format' => 'prose', 'body_html' => $this->body($n), 'excerpt' => $s->logline]);
        }

        return [$s, $eps];
    }

    public function test_a_guest_reads_three_episodes_whole_and_the_opening_of_the_fourth(): void
    {
        [, $eps] = $this->serial();
        $this->get($eps[3]->url())->assertOk()->assertSee(self::SECRET)->assertDontSee('data-serial-gate', false)->assertDontSee('class="gated"', false);

        $page = $this->get($eps[4]->url())->assertOk();
        $page->assertSee('পর্ব 4 এর প্রথম অনুচ্ছেদ')->assertSee('মাঝের শিরোনাম')->assertDontSee('চতুর্থ অংশ')->assertDontSee(self::SECRET)->assertDontSee('শেষ অনুচ্ছেদ')
            ->assertSee('বাকিটা পড়তে সাইন ইন করুন')->assertSee('হাতপাখায় পড়া সবসময় বিনামূল্যে')
            ->assertSee('href="'.url('/login').'/?next=%2Fkuasha-4%2F"', false)->assertSee('href="'.url('/register').'/?next=%2Fkuasha-4%2F"', false)
            ->assertDontSee('/login/google', false)
            // the way around the serial, the feelings card and the comments stay
            ->assertSee('← আগের পর্ব')->assertSee('পরের পর্ব →')->assertSee('id="reactions"', false)->assertDontSee('ক্রমশ…');
        // no ad inside the sign-in box
        preg_match('~<section id="porte-thakun".*?</section>~s', $page->getContent(), $box);
        $this->assertNotEmpty($box);
        $this->assertStringNotContainsString('adsbygoogle', $box[0]);
        $this->assertStringNotContainsString('data-ad', $box[0]);
    }

    public function test_the_google_button_shows_when_google_sign_in_is_on(): void
    {
        [, $eps] = $this->serial();
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        $this->get($eps[4]->url())->assertSee('href="'.url('/login/google').'/?next=%2Fkuasha-4%2F"', false);
    }

    public function test_a_signed_in_reader_reads_everything_with_the_rest_marked(): void
    {
        [, $eps] = $this->serial();
        $page = $this->actingAs(User::factory()->create())->get($eps[4]->url())->assertOk();
        $page->assertSee(self::SECRET)->assertSee('শেষ অনুচ্ছেদ')->assertDontSee('data-serial-gate', false)->assertSee('ক্রমশ…');
        $html = $page->getContent();
        // the opening first, then the rest inside .gated
        $this->assertLessThan(strpos($html, '<div class="gated">'), strpos($html, 'মাঝের শিরোনাম'));
        $this->assertGreaterThan(strpos($html, '<div class="gated">'), strpos($html, 'চতুর্থ অংশ'));
        $this->assertSame(1, substr_count($html, 'পর্ব 4 এর প্রথম অনুচ্ছেদ, সবাই পড়তে পারে।</p>'));
    }

    public function test_only_a_crawler_proved_by_dns_gets_the_whole_text(): void
    {
        [, $eps] = $this->serial();
        $asked = 0;
        SearchCrawler::fake(function (string $ip) use (&$asked) {
            $asked++;

            return $ip === '66.249.66.1' ? 'crawl-66-249-66-1.googlebot.com' : ($ip === '203.0.113.9' ? 'crawl.googlebot.com.evil.example' : 'host.example.net');
        }, fn (string $host) => $host === 'crawl-66-249-66-1.googlebot.com' ? ['66.249.66.1'] : ['198.51.100.7']);

        // the real one: whole text, inside .gated, and never stored by a shared cache
        $real = $this->withServerVariables(['REMOTE_ADDR' => '66.249.66.1'])->withHeader('User-Agent', self::GOOGLEBOT)->get($eps[4]->url())->assertOk();
        $real->assertSee(self::SECRET)->assertSee('<div class="gated">', false)->assertDontSee('data-serial-gate', false);
        $this->assertStringContainsString('no-store', (string) $real->headers->get('Cache-Control'));
        // asked again within the day: the answer comes from the cache, the DNS is not asked twice
        $this->withServerVariables(['REMOTE_ADDR' => '66.249.66.1'])->withHeader('User-Agent', self::GOOGLEBOT)->get($eps[5]->url())->assertSee(self::SECRET);
        $this->assertSame(1, $asked);

        // the name alone is not enough: another address, a look-alike host, a name that does not lead back
        foreach (['198.51.100.20', '203.0.113.9'] as $ip) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->withHeader('User-Agent', self::GOOGLEBOT)->get($eps[4]->url())
                ->assertOk()->assertDontSee(self::SECRET)->assertSee('data-serial-gate', false);
        }
        SearchCrawler::fake(fn () => 'crawl-9.googlebot.com', fn () => ['192.0.2.1']);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.77'])->withHeader('User-Agent', self::GOOGLEBOT)->get($eps[4]->url())->assertDontSee(self::SECRET);
        // an ordinary browser at Google's address is a guest too
        $this->withServerVariables(['REMOTE_ADDR' => '66.249.66.1'])->withHeader('User-Agent', 'Mozilla/5.0 Firefox/130')->get($eps[4]->url())->assertDontSee(self::SECRET);
    }

    public function test_bing_is_proved_the_same_way_and_only_scalars_are_cached(): void
    {
        [, $eps] = $this->serial();
        SearchCrawler::fake(fn () => 'msnbot-157-55-39-1.search.msn.com.', fn () => ['157.55.39.1']);
        $this->withServerVariables(['REMOTE_ADDR' => '157.55.39.1'])->withHeader('User-Agent', 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)')
            ->get($eps[4]->url())->assertSee(self::SECRET);
        $this->assertSame(1, Cache::get('crawler.'.sha1('157.55.39.1|.search.msn.com')));
        // Google's name from Bing's address proves nothing
        $this->withServerVariables(['REMOTE_ADDR' => '157.55.39.1'])->withHeader('User-Agent', self::GOOGLEBOT)->get($eps[4]->url())->assertDontSee(self::SECRET);
    }

    public function test_no_shared_cache_keeps_a_gated_episode_and_guests_keep_no_cookie(): void
    {
        [, $eps] = $this->serial();
        // an open episode is shared as before (D65)
        $open = $this->get($eps[3]->url());
        $this->assertStringContainsString('s-maxage=600', (string) $open->headers->get('Cache-Control'));

        $guest = $this->get($eps[4]->url());
        $this->assertStringContainsString('no-store', (string) $guest->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', (string) $guest->headers->get('Cache-Control'));
        $this->assertNull($guest->headers->get('CDN-Cache-Control'));
        $this->assertSame([], $guest->headers->getCookies(), 'a first-time guest leaves without a session cookie');

        $member = $this->actingAs(User::factory()->create())->get($eps[4]->url());
        $this->assertStringContainsString('no-store', (string) $member->headers->get('Cache-Control'));
        $this->assertNull($member->headers->get('CDN-Cache-Control'));
    }

    public function test_structured_data_says_which_part_needs_a_sign_in(): void
    {
        [$s, $eps] = $this->serial();
        $work = fn (Post $p) => collect(json_decode(str($this->get($p->url())->getContent())->betweenFirst('<script type="application/ld+json"', '</script>')->after('>')->value(), true)['@graph'])
            ->firstWhere('@id', $p->url().'#work');

        $four = $work($eps[4]);
        $this->assertFalse($four['isAccessibleForFree']);
        $this->assertSame(['@type' => 'WebPageElement', 'isAccessibleForFree' => false, 'cssSelector' => '.gated'], $four['hasPart']);
        $this->assertSame(4, $four['position']);
        $this->assertSame($s->url().'#series', $four['isPartOf'][0]['@id']);

        $three = $work($eps[3]);
        $this->assertArrayNotHasKey('isAccessibleForFree', $three);
        $this->assertArrayNotHasKey('hasPart', $three);
    }

    public function test_the_other_doors_follow_the_same_rule(): void
    {
        [, $eps] = $this->serial();
        // Markdown for AI agents is made from the guest's page
        $md = $this->get($eps[4]->url(), ['Accept' => 'text/markdown'])->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
        $md->assertSee('পর্ব 4 এর প্রথম অনুচ্ছেদ')->assertDontSee(self::SECRET)->assertSee('বাকিটা পড়তে সাইন ইন করুন');
        $this->get($eps[3]->url(), ['Accept' => 'text/markdown'])->assertSee(self::SECRET);

        // the feed carries a short description, never the text
        $this->get('/feed/')->assertOk()->assertSee('kuasha-4')->assertDontSee(self::SECRET);

        // the print sheet: a guest goes to the episode's sign-in box; a signed-in reader gets the sheet, unshared
        $this->get('/print/kuasha-4/')->assertRedirect($eps[4]->url().'#porte-thakun');
        $this->get('/print/kuasha-3/')->assertOk()->assertSee(self::SECRET);
        SearchCrawler::fake(fn () => 'crawl-1.googlebot.com', fn () => ['66.249.66.1']);
        $this->withServerVariables(['REMOTE_ADDR' => '66.249.66.1'])->withHeader('User-Agent', self::GOOGLEBOT)->get('/print/kuasha-4/')->assertRedirect();
        $sheet = $this->actingAs(User::factory()->create())->get('/print/kuasha-4/')->assertOk()->assertSee(self::SECRET);
        $this->assertStringContainsString('no-store', (string) $sheet->headers->get('Cache-Control'));
        // the old /amp/ address only leads to the page
        $this->get('/kuasha-4/amp/')->assertRedirect($eps[4]->url());
    }

    public function test_a_writers_recorded_reading_is_not_played_to_a_guest(): void
    {
        [, $eps] = $this->serial();
        $eps[4]->forceFill(['audio_path' => '/storage/audio/kuasha-4.mp3', 'audio_status' => 'approved'])->saveQuietly();
        $this->get($eps[4]->url())->assertDontSee('kuasha-4.mp3');
        $this->actingAs(User::factory()->create())->get($eps[4]->url())->assertSee('kuasha-4.mp3');
    }

    public function test_the_desk_preview_shows_the_whole_episode(): void
    {
        [, $eps] = $this->serial();
        $editor = User::factory()->create(['role' => \App\Enums\Role::Editor]);
        $this->actingAs($editor)->get(route('post.preview', $eps[4]).'/')->assertOk()->assertSee(self::SECRET)->assertDontSee('data-serial-gate', false);
    }

    public function test_signing_in_brings_the_reader_back_to_the_episode(): void
    {
        [, $eps] = $this->serial();
        $user = User::factory()->create(['email' => 'pathok@example.com', 'password' => 'kobita12345']);
        $this->get('/login/?next=%2Fkuasha-4%2F')->assertOk();
        $this->post('/login/', ['email' => 'pathok@example.com', 'password' => 'kobita12345'])->assertRedirect($eps[4]->url());
        $this->get($eps[4]->url())->assertSee(self::SECRET);
    }

    public function test_a_new_account_goes_back_to_the_episode(): void
    {
        [, $eps] = $this->serial();
        $this->get('/register/?next=%2Fkuasha-4%2F')->assertOk();
        $this->post('/register/', ['name' => 'রিনা দাস', 'email' => 'rina@example.com', 'password' => 'kobita12345', 'terms' => '1',
            'started' => Crypt::encryptString((string) (now()->timestamp - 10))])->assertRedirect($eps[4]->url());
        // an address off the site is never taken
        $this->post('/logout/');
        $this->get('/register/?next=https://evil.example/')->assertOk();
        $this->assertNull(session('url.intended'));
        $this->get('/register/?next=//evil.example/')->assertOk();
        $this->assertNull(session('url.intended'));
    }

    public function test_with_real_mail_the_link_in_the_email_leads_back_to_the_episode(): void
    {
        [, $eps] = $this->serial();
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $this->get('/register/?next=%2Fkuasha-4%2F')->assertOk();
        $this->post('/register/', ['name' => 'মিতা সেন', 'email' => 'mita@example.com', 'password' => 'kobita12345', 'terms' => '1',
            'started' => Crypt::encryptString((string) (now()->timestamp - 10))])->assertRedirect(url('/register/check-email').'/');
        $user = User::where('email', 'mita@example.com')->firstOrFail();
        $this->assertGuest();

        // opened on another device: no session from the sign-up
        $this->flushSession();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($link)->assertRedirect($eps[4]->url());
        $this->assertAuthenticatedAs($user);
        $this->get($eps[4]->url())->assertSee(self::SECRET);
    }

    public function test_the_serials_page_tells_guests_which_episodes_need_a_sign_in(): void
    {
        [$s, $eps] = $this->serial();
        $page = $this->get($s->url())->assertOk()->assertSee('প্রথম তিনটি পর্ব সবার জন্য খোলা');
        $this->assertSame(2, substr_count($page->getContent(), '· সাইন ইন করে পড়ুন'));
        $this->assertStringContainsString('href="'.$eps[4]->url().'"', $page->getContent(), 'still an ordinary link');
        $this->actingAs(User::factory()->create())->get($s->url())->assertDontSee('সাইন ইন করে পড়ুন')->assertDontSee('প্রথম তিনটি পর্ব সবার জন্য খোলা');
    }

    public function test_the_cut_falls_between_blocks_and_never_breaks_a_tag(): void
    {
        [$open, $rest] = SerialGate::split('<p>এক</p><figure><img src="/a.jpg" alt=""></figure><p>দুই <strong>জোর</strong></p><blockquote><p>তিন</p><p>ভেতরে</p></blockquote><p>চার</p><p>পাঁচ</p>');
        $this->assertSame('<p>এক</p><figure><img src="/a.jpg" alt=""></figure><p>দুই <strong>জোর</strong></p><blockquote><p>তিন</p><p>ভেতরে</p></blockquote>', $open);
        $this->assertSame('<p>চার</p><p>পাঁচ</p>', $rest);

        // a long first paragraph: the opening stops as soon as it has enough words
        $long = '<p>'.trim(str_repeat('শব্দ ', 160)).'</p><p>দুই</p><p>তিন</p><p>চার</p>';
        $this->assertSame(['<p>'.trim(str_repeat('শব্দ ', 160)).'</p>', '<p>দুই</p><p>তিন</p><p>চার</p>'], SerialGate::split($long));

        // one huge paragraph, or tags that do not add up: a plain-text opening, the whole body kept as the rest
        foreach (['<p>'.trim(str_repeat('শব্দ<br>', 400)).'</p>', trim(str_repeat('খোলা লেখা ', 200)), '<p>এক</p></div><p>'.str_repeat('দুই ', 200).'</p>'] as $odd) {
            [$open, $rest] = SerialGate::split($odd);
            $this->assertSame(trim($odd), $rest);
            $this->assertMatchesRegularExpression('~^<p>[^<>]+…</p>$~u', $open);
            $this->assertSame(150, count(preg_split('/\s+/u', trim(strip_tags($open)))));
        }

        // a very short episode has nothing to hold back
        $this->assertSame(['<p>এক</p><p>দুই</p>', ''], SerialGate::split('<p>এক</p><p>দুই</p>'));
    }

    public function test_a_very_short_fourth_episode_is_simply_open(): void
    {
        [, $eps] = $this->serial();
        $eps[4]->forceFill(['body_html' => '<p>ছোট্ট পর্ব।</p><p>এটুকুই।</p>'])->save();
        $page = $this->get($eps[4]->url())->assertOk()->assertSee('এটুকুই')->assertDontSee('data-serial-gate', false);
        $this->assertStringNotContainsString('isAccessibleForFree', $page->getContent());
    }

    public function test_an_ordinary_piece_and_a_piece_numbered_without_a_serial_are_untouched(): void
    {
        Carbon::setTestNow('2026-12-20 10:00:00');
        $p = $this->makePost(['slug' => 'ekla', 'episode_no' => 9, 'format' => 'prose', 'body_html' => $this->body(9)]);
        $this->assertFalse(SerialGate::inRange($p));
        $this->get($p->url())->assertOk()->assertSee(self::SECRET)->assertDontSee('data-serial-gate', false);
    }
}
