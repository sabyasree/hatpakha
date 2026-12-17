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

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 10:00:00');
        Cache::flush();
    }

    protected function tearDown(): void
    {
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

    public function test_the_privacy_policy_says_what_is_counted(): void
    {
        $policy = (string) file_get_contents(database_path('content/pages/privacy-policy.html'));
        $this->assertStringContainsString('যে খোঁজে কিছু মেলেনি', $policy);
        $this->assertStringContainsString('কতটা পর্যন্ত পড়লেন', $policy);
        $this->assertStringContainsString('এক চাপের উত্তর', $policy);
    }
}
