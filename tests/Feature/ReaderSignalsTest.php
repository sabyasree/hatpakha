<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Post;
use App\Models\Serial;
use App\Models\User;
use App\Notifications\FormReceived;
use App\Support\ReaderSignals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * D438 (owner, 2026-12-17: "how to get feedback from the users … how they feel, what they want more, what is not
 * good"): how far readers get, the sign-in box and why a guest did not sign in, searches that found nothing, and the
 * writers' question in the receipt e-mail. Totals only: nothing names a reader.
 */
class ReaderSignalsTest extends TestCase
{
    use RefreshDatabase;

    private const UA = ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; Android 14) Chrome/130 Mobile'];

    /** @var list<string> */
    private array $bare = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 10:00:00');
        Cache::flush();
        // 2026-12-17: "reads" is a reserved word on MariaDB (the live site); SQLite does not mind, so the tests passed and
        // the counters failed live. Every statement of these tests is checked: the word is never written without quotes.
        $this->bare = [];
        DB::listen(function ($q) {
            if (preg_match('/(?<![`"\w])reads(?![`"\w])/', $q->sql)) {
                $this->bare[] = $q->sql;
            }
        });
    }

    protected function tearDown(): void
    {
        $bare = $this->bare;
        $this->assertSame([], $bare, 'The column "reads" must be quoted in raw SQL (reserved on MariaDB).');
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function episode(int $n = 4): Post
    {
        $s = Serial::firstOrCreate(['slug' => 'kuasha'], ['title' => 'কুয়াশার শহর', 'status' => 'active', 'day' => 6, 'genre' => 'রহস্য', 'logline' => 'এক শহর।']);

        return $this->makePost(['slug' => 'kuasha-'.$n, 'title' => 'কুয়াশার শহর (পর্ব '.$n.')', 'serial_id' => $s->id, 'episode_no' => $n, 'format' => 'prose',
            'published_at' => '2026-12-1'.$n.' 03:30:00', 'body_html' => str_repeat('<p>একটি অনুচ্ছেদ, যাতে কয়েকটা কথা আছে।</p>', 12)]);
    }

    public function test_how_far_a_reader_got_is_kept_as_a_daily_total_once_per_browser(): void
    {
        $post = $this->makePost();
        $this->post('/v/'.$post->id.'/read', ['d' => 80], self::UA)->assertNoContent();
        $this->post('/v/'.$post->id.'/read', ['d' => 100], self::UA)->assertNoContent();   // the same browser again: not counted twice
        $row = DB::table('read_stats')->where('post_id', $post->id)->first();
        $this->assertSame([1, 1, 1, 1, 0], [(int) $row->reads, (int) $row->q25, (int) $row->q50, (int) $row->q75, (int) $row->q100]);
        $this->assertSame('2026-12-20', (string) $row->day);

        $this->post('/v/'.$post->id.'/read', ['d' => 100], ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone) Safari/17'])->assertNoContent();
        $row = DB::table('read_stats')->where('post_id', $post->id)->first();
        $this->assertSame([2, 1], [(int) $row->reads, (int) $row->q100]);
    }

    public function test_programs_and_unpublished_pieces_are_not_counted_and_no_cookie_is_set(): void
    {
        $post = $this->makePost();
        $this->post('/v/'.$post->id.'/read', ['d' => 50], ['HTTP_USER_AGENT' => 'Googlebot/2.1'])->assertNoContent();
        $draft = $this->makePost(['status' => 'draft']);
        $res = $this->post('/v/'.$draft->id.'/read', ['d' => 50], self::UA)->assertNoContent();
        $this->assertSame(0, DB::table('read_stats')->count());
        $this->assertSame([], $res->headers->getCookies());
    }

    public function test_the_sign_in_box_is_counted_when_seen_and_when_a_button_is_pressed(): void
    {
        $post = $this->episode();
        $this->post('/v/'.$post->id.'/read', ['g' => 1], self::UA)->assertNoContent();
        $this->post('/v/'.$post->id.'/read', ['g' => 2], self::UA)->assertNoContent();
        $row = DB::table('read_stats')->where('post_id', $post->id)->first();
        $this->assertSame([1, 1, 0], [(int) $row->gate_shown, (int) $row->gate_click, (int) $row->reads]);
    }

    public function test_a_guest_at_the_box_gets_the_question_and_the_answer_is_kept_without_the_person(): void
    {
        $post = $this->episode();
        $page = $this->get($post->url())->assertOk();
        $page->assertSee('data-gate-why="'.$post->id.'"', false)->assertSee('সাইন ইন করছেন না?');
        foreach (ReaderSignals::GATE as $key => $label) {
            $page->assertSee('data-why="'.$key.'"', false)->assertSee($label);
        }
        $this->assertStringContainsString('data-gate-why="'.$post->id.'" hidden', $page->getContent());   // shown by the script only

        $this->post('/v/'.$post->id.'/why', ['a' => 'hassle', 'note' => 'ফোনে <b>Google</b> দিয়ে ঢোকা যাচ্ছিল না'], self::UA)->assertNoContent();
        $this->post('/v/'.$post->id.'/why', ['a' => 'later'], self::UA)->assertNoContent();   // one answer a day from a browser
        $rows = DB::table('feedback_answers')->get();
        $this->assertCount(1, $rows);
        $this->assertSame(['gate', 'hassle', 'ফোনে Google দিয়ে ঢোকা যাচ্ছিল না', $post->id, null], [$rows[0]->kind, $rows[0]->answer, $rows[0]->note, (int) $rows[0]->post_id, $rows[0]->user_id]);
    }

    public function test_an_unknown_answer_or_a_piece_that_is_not_an_episode_is_dropped(): void
    {
        $post = $this->episode();
        $this->post('/v/'.$post->id.'/why', ['a' => 'buy-pills'], self::UA)->assertNoContent();
        $poem = $this->makePost();
        $this->post('/v/'.$poem->id.'/why', ['a' => 'hassle'], self::UA)->assertNoContent();
        $this->assertSame(0, DB::table('feedback_answers')->count());
    }

    public function test_a_signed_in_reader_gets_no_question(): void
    {
        $post = $this->episode();
        $this->actingAs(User::factory()->create())->get($post->url())->assertOk()->assertDontSee('data-gate-why', false);
    }

    public function test_a_search_that_finds_nothing_is_kept_as_words_and_a_count(): void
    {
        $this->get('/search/?q='.rawurlencode('জলদস্যুর গল্প'), self::UA)->assertOk();
        $this->get('/search/?q='.rawurlencode('জলদস্যুর  গল্প'), self::UA)->assertOk();
        $rows = DB::table('search_misses')->get();
        $this->assertCount(1, $rows);
        $this->assertSame(['জলদস্যুর গল্প', 2], [$rows[0]->shown, (int) $rows[0]->times]);

        // A search that finds a piece is not a miss; nor is a link, a long string, or a program's search.
        $this->makePost(['title' => 'শিউলি ফুলের কথা']);
        $this->get('/search/?q='.rawurlencode('শিউলি'), self::UA)->assertOk();
        $this->get('/search/?q='.rawurlencode('http://spam.example.com/x'), self::UA)->assertOk();
        $this->get('/search/?q='.rawurlencode('অজানা শব্দ'), ['HTTP_USER_AGENT' => 'AhrefsBot/7.0'])->assertOk();
        $this->assertSame(1, DB::table('search_misses')->count());
    }

    public function test_the_receipt_letter_asks_the_writer_and_the_answer_is_saved_only_on_the_button(): void
    {
        $writer = User::factory()->create(['name' => 'মেঘলা দাস']);
        $html = (string) (new FormReceived('submission', 'বৃষ্টির দিন'))->toMail($writer)->render();
        $this->assertStringContainsString('লেখা পাঠাতে কেমন লাগল?', $html);
        foreach (ReaderSignals::WRITER as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $url = ReaderSignals::writerUrl($writer->id, 'hard');
        $this->assertStringContainsString(e($url), $html);

        // Opening the link (as a mail scanner does) saves nothing; it shows the question with the answer chosen.
        $this->get($url)->assertRedirect();   // the site's trailing-slash rule; the signature still holds
        $url = str_replace('/lekhok-mot/'.$writer->id.'?', '/lekhok-mot/'.$writer->id.'/?', $url);
        $this->get($url)->assertOk()->assertSee('value="hard" class="h-5 w-5 accent-[#13212C]" checked', false)->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(0, DB::table('feedback_answers')->count());

        $this->post($url, ['answer' => 'hard', 'note' => 'ছবি তোলার ধাপটা বুঝিনি'])->assertOk()->assertSee('আপনার উত্তর পেয়েছি');
        $this->post($url, ['answer' => 'easy'])->assertOk();   // pressed again: still one answer
        $rows = DB::table('feedback_answers')->get();
        $this->assertCount(1, $rows);
        $this->assertSame(['writer', 'hard', 'ছবি তোলার ধাপটা বুঝিনি', $writer->id], [$rows[0]->kind, $rows[0]->answer, $rows[0]->note, (int) $rows[0]->user_id]);
    }

    public function test_the_writers_page_needs_the_signed_link(): void
    {
        $writer = User::factory()->create();
        $this->get('/lekhok-mot/'.$writer->id.'/?a=easy')->assertForbidden();
        $this->post('/lekhok-mot/'.$writer->id.'/', ['answer' => 'easy'])->assertForbidden();
        $this->assertSame(0, DB::table('feedback_answers')->count());
    }

    public function test_the_desk_page_shows_the_four_reports_to_the_owner_only(): void
    {
        $post = $this->episode();
        ReaderSignals::read($post->id, 0, 1);
        ReaderSignals::read($post->id, 0, 2);
        ReaderSignals::answer('gate', 'story', 'প্রথম তিন পর্বে তেমন কিছু ঘটেনি', $post->id);
        ReaderSignals::answer('writer', 'easy', null, null, User::factory()->create()->id);
        ReaderSignals::miss('জলদস্যুর গল্প');
        $poem = $this->makePost(['title' => 'লম্বা প্রবন্ধ']);
        for ($i = 0; $i < 20; $i++) {
            ReaderSignals::read($poem->id, $i < 5 ? 100 : 30, 0);
        }
        DB::table('post_views')->insert(['post_id' => $post->id, 'day' => '2026-12-19', 'views' => 12]);

        $r = ReaderSignals::report(30);
        $this->assertSame([1, 1], [$r['gate']['shown'], $r['gate']['click']]);
        $this->assertSame(['story' => 1], $r['gate']['answers']);
        $this->assertSame(20, $r['depth']['reads']);
        $this->assertSame([5, 20], [$r['depth']['q100'], $r['depth']['q25']]);
        $this->assertSame(25, $r['left'][0]['done']);
        $this->assertSame('কুয়াশার শহর', $r['serials'][0]['title']);
        $this->assertSame(12, $r['serials'][0]['rows'][0]['views']);

        $owner = User::factory()->create(['role' => Role::Admin]);
        \Livewire\Livewire::actingAs($owner)->test(\App\Filament\Pages\ReaderSignalsPage::class)
            ->assertSee('গল্পটা তেমন টানল না')->assertSee('প্রথম তিন পর্বে তেমন কিছু ঘটেনি')->assertSee('জলদস্যুর গল্প')->assertSee('লম্বা প্রবন্ধ')->assertSee('কুয়াশার শহর');
        $this->assertFalse((function () {
            auth()->login(User::factory()->create(['role' => Role::Editor]));

            return \App\Filament\Pages\ReaderSignalsPage::canAccess();
        })());
    }

    // ---- D439: pages that are not pieces ----

    /** The address and proof a page carries, read from its HTML. @return array{0: string, 1: string} */
    private function carried(string $html): array
    {
        $this->assertSame(1, preg_match('/<span hidden data-pv="([^"]+)" data-pv-k="([a-f0-9]{20})"/', $html, $m), 'the page carries no visit counter');

        return [html_entity_decode($m[1]), $m[2]];
    }

    public function test_a_reference_page_and_a_tool_carry_the_counter_and_end_with_the_question(): void
    {
        foreach (['/janun/bangla-calendar/', '/bangla-word-counter/'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            [$path, $key] = $this->carried($html);
            $this->assertSame($url, $path);
            $this->assertSame(ReaderSignals::pageKey($url), $key);
            $this->assertStringContainsString('এই পাতা কাজে লাগল?', $html);
            $this->assertStringContainsString('<section data-helpful hidden', $html);   // shown by the script only
        }
        $this->assertStringContainsString('data-pv-depth', $this->get('/janun/bangla-calendar/')->getContent());
        $this->assertStringNotContainsString('data-pv-depth', $this->get('/bangla-word-counter/')->getContent());   // a tool is used, not read
    }

    /** D470 (owner: "add the helpful question to all these pages"). */
    public function test_the_printable_and_childrens_pages_end_with_the_question_in_english(): void
    {
        foreach (['/reward-chart-printable/', '/addition-worksheets/', '/alphabet-tracing-worksheets/', '/printable-calendar-2027/', '/dot-to-dot-printables/'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('Did this page help?', $html, $url);
            $this->assertStringContainsString('<section data-helpful hidden', $html, $url);
        }
        foreach (['/kids/', '/free-printables/', '/coloring-pages/'] as $url) {
            $this->assertStringNotContainsString('data-helpful', $this->get($url)->assertOk()->getContent(), $url);   // lists of links
        }
    }

    public function test_the_home_page_and_lists_are_counted_but_get_no_question(): void
    {
        foreach (['/', '/janun/', '/tools/'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame($url, $this->carried($html)[0]);
            $this->assertStringNotContainsString('data-helpful', $html);
        }
    }

    public function test_pieces_search_error_pages_and_account_pages_carry_no_page_counter(): void
    {
        $post = $this->makePost();
        $this->assertStringNotContainsString('data-pv=', $this->get($post->url())->assertOk()->getContent());   // pieces have their own counter
        $this->assertStringNotContainsString('data-pv=', $this->get('/search/?q='.rawurlencode('কিছু'))->assertOk()->getContent());
        $this->assertStringNotContainsString('data-pv=', $this->get('/no-such-page-here/')->assertNotFound()->getContent());
        $this->assertStringNotContainsString('data-pv=', $this->get('/login/')->assertOk()->getContent());
        $this->assertStringNotContainsString('data-pv=', $this->get('/@%2F%2Fevil.example/')->assertNotFound()->getContent());   // an odd address never breaks the page
    }

    public function test_a_page_visit_and_depth_are_kept_as_daily_totals_for_addresses_this_site_drew(): void
    {
        $path = '/janun/bangla-calendar/';
        $key = ReaderSignals::pageKey($path);
        $res = $this->post('/pv', ['p' => $path, 'k' => $key, 's' => 'search'], self::UA)->assertNoContent();
        $this->post('/pv', ['p' => $path, 'k' => $key, 's' => 'search'], self::UA)->assertNoContent();   // the same browser again
        $this->post('/pv', ['p' => $path, 'k' => $key, 'd' => 96], self::UA)->assertNoContent();
        $row = DB::table('page_stats')->where('path', $path)->first();
        $this->assertSame(['reference', 1, 1, 1, 1], [$row->kind, (int) $row->views, (int) $row->search, (int) $row->reads, (int) $row->q100]);
        $this->assertSame('2026-12-20', (string) $row->day);
        $this->assertSame([], $res->headers->getCookies());

        // A made-up address, a wrong proof, or a program: nothing is kept.
        $this->post('/pv', ['p' => '/buy-pills/', 'k' => $key], self::UA)->assertNoContent();
        $this->post('/pv', ['p' => '/tools/', 'k' => 'aaaaaaaaaaaaaaaaaaaa'], self::UA)->assertNoContent();
        $this->post('/pv', ['p' => '/tools/', 'k' => ReaderSignals::pageKey('/tools/')], ['HTTP_USER_AGENT' => 'AhrefsBot/7.0'])->assertNoContent();
        $this->assertSame(1, DB::table('page_stats')->count());
    }

    public function test_did_this_page_help_keeps_the_answer_the_address_and_the_words_only(): void
    {
        $path = '/bangla-word-counter/';
        $key = ReaderSignals::pageKey($path);
        $this->post('/pv/helpful', ['p' => $path, 'k' => $key, 'a' => 'no', 'note' => 'অক্ষর গোনার <i>উপায়</i> পাইনি'], self::UA)->assertNoContent();
        $this->post('/pv/helpful', ['p' => $path, 'k' => $key, 'a' => 'yes'], self::UA)->assertNoContent();   // one answer a day
        $this->post('/pv/helpful', ['p' => '/janun/', 'k' => 'wrong', 'a' => 'no'], self::UA)->assertNoContent();
        $rows = DB::table('feedback_answers')->get();
        $this->assertCount(1, $rows);
        $this->assertSame(['page', 'no', 'অক্ষর গোনার উপায় পাইনি', $path, null, null], [$rows[0]->kind, $rows[0]->answer, $rows[0]->note, $rows[0]->path, $rows[0]->user_id, $rows[0]->post_id]);
    }

    public function test_the_desk_page_lists_the_pages_and_the_answers(): void
    {
        ReaderSignals::pageView('/janun/bangla-calendar/', 'search');
        ReaderSignals::pageView('/bangla-word-counter/', null);
        ReaderSignals::answer('page', 'no', 'মাস ধরে ছাপার উপায় চাই', null, null, '/janun/bangla-calendar/');
        ReaderSignals::answer('page', 'yes', null, null, null, '/bangla-word-counter/');
        $r = ReaderSignals::report(30);
        $this->assertEquals(['yes' => 1, 'no' => 1], $r['helpful']['answers']);
        $this->assertSame('/janun/bangla-calendar/', $r['helpful']['rows'][0]['path']);   // the page with a "no" comes first
        $this->assertCount(2, $r['pages']);

        \Livewire\Livewire::actingAs(User::factory()->create(['role' => Role::Admin]))->test(\App\Filament\Pages\ReaderSignalsPage::class)
            ->assertSee('/janun/bangla-calendar/')->assertSee('মাস ধরে ছাপার উপায় চাই')->assertSee('/bangla-word-counter/');
    }

    public function test_the_privacy_policy_says_what_is_counted(): void
    {
        $policy = (string) file_get_contents(database_path('content/pages/privacy-policy.html'));
        $this->assertStringContainsString('যে খোঁজে কিছু মেলেনি', $policy);
        $this->assertStringContainsString('কতটা পর্যন্ত পড়লেন', $policy);
        $this->assertStringContainsString('এক চাপের উত্তর', $policy);
        $this->assertStringContainsString('পাতার হিসাব', $policy);
        $this->assertStringContainsString('এই পাতা কাজে লাগল?', $policy);
    }
}
