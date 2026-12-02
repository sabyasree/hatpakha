<?php

namespace Tests\Feature;

use App\Models\Serial;
use App\Support\PoemLines;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Desktop reading (owner-approved mock-up DRead1-4, 2026-12): measure, poems, focus mode, serial strip, the end of a piece. */
class DesktopReadingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_poem_lines_are_wrapped_for_a_hanging_indent_and_never_centred_one_by_one(): void
    {
        $this->makePost(['slug' => 'kobita', 'body_html' => '<p>প্রথম লাইনটা বেশ লম্বা<br>দ্বিতীয় <em>লাইন</em><br><br>তৃতীয় লাইন</p><p>নতুন স্তবক</p>']);
        $html = $this->get('/kobita/')->assertOk()->getContent();

        // (on save the body formatter already turns <br><br> into a new stanza)
        $this->assertStringContainsString('<p><span class="ln">প্রথম লাইনটা বেশ লম্বা</span><br><span class="ln">দ্বিতীয় <em>লাইন</em></span></p>', $html);
        $this->assertStringContainsString('<p><span class="ln">তৃতীয় লাইন</span></p>', $html);
        $this->assertStringContainsString('<p><span class="ln">নতুন স্তবক</span></p>', $html);
        $this->assertMatchesRegularExpression('~class="poem-bn mt-8[^"]*" lang="bn" data-read-body~', $html);
        $this->assertDoesNotMatchRegularExpression('~class="poem-bn[^"]*text-center~', $html, 'a poem is a left-aligned block, centred as a whole');
    }

    public function test_the_line_wrapper_keeps_every_word_and_leaves_awkward_markup_alone(): void
    {
        $this->assertStringContainsString('<span class="ln ln-gap" aria-hidden="true"></span>', PoemLines::wrap('<p>এক<br><br>দুই</p>'), 'a blank line inside a stanza stays');
        $in = '<p>এক<br>দুই</p><p class="ta-center"><em>তিন<br>চার</em></p><figure><img src="/a.jpg"></figure><p>পাঁচ<br></p>';
        $out = PoemLines::wrap($in);
        $this->assertSame(strip_tags(str_replace('<br>', '', $in)), strip_tags($out), 'only tags around the lines change, never a word');
        $this->assertStringContainsString('<p class="ta-center"><em>তিন<br>চার</em></p>', $out, 'a <br> inside another tag is left as it was');
        $this->assertStringContainsString('<figure><img src="/a.jpg"></figure>', $out);
        $this->assertStringContainsString('<p><span class="ln">পাঁচ</span></p>', $out, 'a trailing <br> draws no empty line');
        $this->assertSame('', PoemLines::wrap(''));
    }

    public function test_prose_is_not_wrapped_and_the_focus_button_and_its_way_out_are_there(): void
    {
        $this->makePost(['slug' => 'golpo', 'format' => 'prose', 'body_html' => '<p>এক লাইন<br>আরেক লাইন</p>']);
        $html = $this->get('/golpo/')->assertOk()->getContent();

        $this->assertStringNotContainsString('class="ln"', $html);
        // the rail's button, the "অ অ" panel's (computers), and the exit at the top right
        $this->assertSame(2, substr_count($html, 'data-read-focus-set="toggle"'));
        $this->assertStringContainsString('শুধু লেখা', $html);
        $this->assertStringContainsString('data-read-focus-exit', $html);
        $this->assertMatchesRegularExpression('~data-read-focus-exit class="[^"]*\bhidden\b~', $html, 'the exit shows only in focus mode (CSS)');
        $this->assertStringContainsString('localStorage.getItem(\'hp.focus\')', $html, 'focus mode is put back before the page draws');
        $this->assertMatchesRegularExpression('~<script nonce="[^"]+">\(function\(\)\{try\{if\(localStorage.getItem\(\'hp.focus\'\)~', $html, 'the inline script carries the CSP nonce');
        $this->assertStringContainsString('data-crumbs', $html, 'the breadcrumb can step aside in focus mode');
        // the progress ring's colours live in CSS (the night page switches them)
        $this->assertStringContainsString('class="hp-ring-track"', $html);
        $this->assertStringNotContainsString('stroke="#CB1B32"', $html);
    }

    public function test_the_standfirst_shows_only_a_written_excerpt(): void
    {
        $this->makePost(['slug' => 'nijer', 'format' => 'prose', 'title' => 'পেনসিলের সারি', 'excerpt' => 'চন্দননগরের এক অবসরপ্রাপ্ত ব্যাংককর্মী খুলে বসেন পুরনো হিসেবের খাতা।',
            'body_html' => '<p>সকালের মুড়িতে নলেন গুড় সবে গলতে শুরু করেছে।</p>']);
        $this->get('/nijer/')->assertOk()->assertSee('data-standfirst', false)->assertSee('খুলে বসেন পুরনো হিসেবের খাতা');

        // a copy of the opening lines (made automatically) is not a standfirst
        $this->makePost(['slug' => 'copy', 'format' => 'prose', 'excerpt' => 'সকালের মুড়িতে নলেন গুড় সবে গলতে শুরু করেছে…',
            'body_html' => '<p>সকালের মুড়িতে নলেন গুড় সবে গলতে শুরু করেছে। তারপর আরও।</p>']);
        $this->get('/copy/')->assertOk()->assertDontSee('data-standfirst', false);

        $this->makePost(['slug' => 'faka', 'format' => 'prose', 'excerpt' => null]);
        $this->get('/faka/')->assertOk()->assertDontSee('data-standfirst', false);
    }

    public function test_a_serial_episode_has_a_one_line_strip_on_a_computer_and_keeps_the_phone_box(): void
    {
        $s = Serial::create(['title' => 'কুয়াশার শহর', 'slug' => 'kuasha', 'status' => 'active', 'day' => 6]);
        $eps = [];
        foreach ([1, 2, 3] as $n) {
            $eps[$n] = $this->makePost(['slug' => 'kuasha-'.$n, 'title' => 'কুয়াশার শহর (পর্ব '.$n.')', 'serial_id' => $s->id, 'episode_no' => $n,
                'published_at' => '2026-12-0'.$n.' 03:30:00', 'format' => 'prose', 'body_html' => '<p>পর্ব '.$n.'</p>']);
        }
        $html = $this->get($eps[2]->url())->assertOk()->getContent();
        $strip = substr($html, strpos($html, 'data-serial-strip'), 6000);

        $this->assertStringContainsString('পর্ব ২/৩', $strip);
        $this->assertStringContainsString('← প্রথম পর্ব</a>', $strip);
        $this->assertStringContainsString('সব পর্ব (৩)', $strip);
        $this->assertStringContainsString('<details', $strip, 'the list still opens without a script');
        $this->assertStringContainsString('এটি পর্ব ২ · মোট ৩টি পর্ব বেরিয়েছে', $strip, 'the phone keeps its box (D281)');
        $this->assertStringContainsString('md:min-h-[52px]', $strip);
    }

    public function test_the_share_actions_are_one_row_under_the_reaction_card(): void
    {
        $this->makePost(['slug' => 'share', 'format' => 'prose']);
        $html = $this->get('/share/')->assertOk()->getContent();
        $row = substr($html, strpos($html, 'data-share-row'), 3000);
        $row = substr($row, 0, strpos($row, '</div>'));

        foreach (['wa.me/?text=', 'facebook.com/sharer', 'পরে পড়ব', '/print/share/', 'data-copy="', 'লিংক কপি'] as $action) {
            $this->assertStringContainsString($action, $row, $action);
        }
        $this->assertStringContainsString('flex flex-wrap', substr($html, strpos($html, 'data-share-row') - 80, 120));
        $this->assertLessThan(strpos($html, 'data-share-row'), strpos($html, 'id="reactions"'), 'the row follows the card');
        $this->assertSame(1, substr_count($html, 'data-share-block'), 'one share block on the page');
    }
}
