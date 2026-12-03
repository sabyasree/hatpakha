<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Post;
use App\Models\User;
use App\Notifications\TemplateMail;
use App\Support\MailTemplates;
use App\Support\ShareKit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * D374 (owner: "add the kit into email, so the writer can share directly from an e-mail click"; yes to the counted
 * link, the tall picture with the cover, and the longer e-mail): the share kit in the go-live e-mail, on
 * /chhobi/{post}/, and the writer's count of readers their shares brought.
 */
class ShareKitTest extends TestCase
{
    use RefreshDatabase;

    private const UA = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131 Mobile Safari/537.36';

    private User $writer;

    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00', 'Asia/Kolkata'));
        config(['mail.off_live' => 'allow', 'mail.default' => 'smtp']);
        $this->writer = User::factory()->create(['name' => 'Swapan', 'email' => 'swapan@example.com', 'email_verified_at' => '2026-11-01 10:00:00']);
        $a = Author::create(['slug' => 'swapanc', 'display_name' => 'Swapan', 'display_name_bn' => 'স্বপন চক্রবর্তী', 'user_id' => $this->writer->id]);
        $this->post = $this->makePost(['slug' => 'bidhi', 'title' => 'বিধির বিধান', 'status' => 'published', 'published_at' => '2026-12-02 09:00:00'], $a);
    }

    public function test_the_counted_link_goes_to_the_piece_and_counts_people_once(): void
    {
        $this->withHeader('User-Agent', self::UA)->get('/l/'.$this->post->id.'/w/')
            ->assertStatus(302)->assertHeader('X-Robots-Tag', 'noindex')
            ->assertRedirect($this->post->url().'?utm_source=writer-share&utm_medium=whatsapp&utm_campaign=post-'.$this->post->id);
        $this->withHeader('User-Agent', self::UA)->get('/l/'.$this->post->id.'/f/')->assertStatus(302);
        $this->assertSame(1, (int) DB::table('share_visits')->sum('visits'), 'The same person again within half an hour is not counted twice');

        $this->withHeader('User-Agent', 'WhatsApp/2.23.20.0 A')->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->get('/l/'.$this->post->id.'/w/')->assertStatus(302);
        $this->withHeader('User-Agent', 'facebookexternalhit/1.1')->withServerVariables(['REMOTE_ADDR' => '10.0.0.3'])->get('/l/'.$this->post->id.'/f/')->assertStatus(302);
        $this->assertSame(1, (int) DB::table('share_visits')->sum('visits'), 'Link previews are not readers');

        $this->withHeader('User-Agent', self::UA)->withServerVariables(['REMOTE_ADDR' => '10.0.0.4'])->get('/l/'.$this->post->id.'/i/');
        $this->assertSame([$this->post->id => 2], ShareKit::counts([$this->post->id]));
        $this->assertSame(['post_id', 'via', 'day', 'visits'], array_values(array_diff(array_keys((array) DB::table('share_visits')->first()), ['id'])), 'Totals only: nothing about the visitor');

        $this->get('/l/'.$this->post->id.'/x/')->assertNotFound();
        $hidden = $this->makePost(['slug' => 'pore', 'title' => 'পরে', 'status' => 'scheduled', 'published_at' => '2026-12-05 09:00:00']);
        $this->get('/l/'.$hidden->id.'/w/')->assertNotFound();
    }

    public function test_the_go_live_email_carries_the_whole_kit(): void
    {
        $html = $this->mailHtml(ShareKit::mail(ShareKit::data($this->post->load('authors', 'section'))));
        $id = $this->post->id;
        $this->assertStringContainsString('আপনার শেয়ার-কিট', $html);
        $this->assertStringContainsString('https://wa.me/?text='.rawurlencode(ShareKit::text($this->post, 'w')), $html);
        $this->assertStringContainsString(rawurlencode('/l/'.$id.'/w/'), $html, 'WhatsApp carries the counted link');
        $this->assertStringContainsString('facebook.com/sharer/sharer.php?u='.rawurlencode(ShareKit::link($this->post, 'f')), $html);
        foreach (['?m=square&amp;to=ig', '?m=square"', '?m=tall', '?m=wide'] as $q) {
            $this->assertStringContainsString('/chhobi/'.$id.'/'.$q, $html);
        }
        $this->assertStringContainsString(ShareKit::link($this->post, 'l'), $html, 'The words to copy end with the counted link');
        $this->assertStringContainsString('স্বপন চক্রবর্তী', $html);
        $this->assertStringContainsString('/author/swapanc/', $html);
        // the read button is white; the only red button is WhatsApp
        $this->assertStringContainsString('button-quiet', $html);
        $this->assertStringNotContainsString('button-primary', $html);
        $this->assertStringNotContainsString('<svg', $html, 'Gmail drops SVG');
        $this->assertLessThan(strpos($html, 'আপনার শেয়ার-কিট'), strpos($html, 'button-quiet'), 'The good news and the piece first, then the kit');
    }

    public function test_a_text_saved_in_desk_before_the_kit_still_gets_it(): void
    {
        MailTemplates::save('piece_live', ['subject' => 'লেখা বেরোল', 'greeting' => 'নমস্কার, {নাম}', 'body' => "## “{লেখা}” বেরোল\n\n[বোতাম]\n\nবন্ধুদের জানান।", 'button' => 'পড়ুন', 'salutation' => '— হাতপাখা'], null);
        $html = $this->mailHtml(ShareKit::mail(ShareKit::data($this->post->load('authors', 'section'))));
        $this->assertStringContainsString('আপনার শেয়ার-কিট', $html);
        $this->assertLessThan(strpos($html, 'বন্ধুদের জানান'), strpos($html, 'আপনার শেয়ার-কিট'), 'Right after the button');

        // the /desk preview shows it with sample words
        $this->assertStringContainsString('আপনার শেয়ার-কিট', MailTemplates::preview('piece_live'));
    }

    public function test_the_kit_page_offers_four_sizes_and_the_instagram_step(): void
    {
        $page = $this->get('/chhobi/'.$this->post->id.'/?m=tall')->assertOk()->assertSee('noindex', false)
            ->assertSee('data-size="tall"', false)->assertSee(ShareKit::link($this->post, 'l'), false)->getContent();
        foreach (['post', 'square', 'tall', 'wide'] as $k) {
            $this->assertStringContainsString('data-kit-size="'.$k.'"', $page);
        }
        $this->assertStringNotContainsString('ইনস্টাগ্রামে দিতে:', $page);
        $this->get('/chhobi/'.$this->post->id.'/?m=square&to=ig')->assertSee('ইনস্টাগ্রামে দিতে:')->assertSee('data-size="square"', false)
            ->assertSee('data-ig-link="'.ShareKit::link($this->post, 'i').'"', false);
        $this->get('/chhobi/'.$this->post->id.'/?m=<b>')->assertSee('data-size="post"', false);

        $js = file_get_contents(public_path('js/hp-share-card.js'));
        $this->assertStringContainsString("tall: [1080, 1920]", $js);
        $this->assertStringContainsString("kind === 'tall' && cover", $js, 'The tall picture carries the cover (owner OK)');
    }

    public function test_the_writer_sees_how_many_their_shares_brought(): void
    {
        DB::table('share_visits')->insert([['post_id' => $this->post->id, 'via' => 'w', 'day' => '2026-12-03', 'visits' => 46], ['post_id' => $this->post->id, 'via' => 'f', 'day' => '2026-12-03', 'visits' => 1]]);
        $this->actingAs($this->writer)->get('/account/stats/')->assertOk()
            ->assertSee('জন পাঠক আপনার শেয়ার করা লিংক থেকে এসেছেন')->assertSee('৪৭')
            ->assertSee(ShareKit::page($this->post), false);
    }

    public function test_the_kit_keeps_to_the_palette_and_the_privacy_page_says_what_is_counted(): void
    {
        $palette = ['#13212C', '#CB1B32', '#EFC08D', '#FFFBF4', '#4D5A63', '#E8DCCB', '#FBEBD8', '#FFFFFF', '#F08D90', '#12304A', '#DDF1FA'];
        foreach (['resources/views/mail/share-kit.blade.php', 'public/js/hp-share-card.js'] as $f) {
            preg_match_all('/#[0-9A-Fa-f]{6}\b/', file_get_contents(base_path($f)), $m);
            $this->assertSame([], array_values(array_diff(array_unique(array_map('strtoupper', $m[0])), $palette)), $f);
        }
        $this->assertStringContainsString('hatpakha.com/l/১২৩/w/', file_get_contents(database_path('content/pages/privacy-policy.html')));
    }

    private function mailHtml(string $kit): string
    {
        $n = new TemplateMail('piece_live', ['{লেখা}' => $this->post->title, '{হোয়াটসঅ্যাপ}' => ShareKit::whatsapp($this->post), '{ছবি}' => ShareKit::page($this->post), MailTemplates::KIT => $kit], $this->post->url(), $this->post->id);

        return (string) $n->toMail($this->writer)->render();
    }
}
