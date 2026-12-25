<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Author;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The computer's navigation (owner, 2026-12-02, "ok with these, build all of it"; boards DNav1–DNav4). */
class DesktopNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-02 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function header(string $html): string
    {
        $h = substr($html, strpos($html, '<header data-dnav'));

        return substr($h, 0, strpos($h, '</header>'));
    }

    private function panel(string $html, string $id): string
    {
        $p = substr($html, strpos($html, 'id="'.$id.'"'));

        return substr($p, 0, strpos($p, '</section>'));
    }

    /** D487: the four items became the six doors (App\Support\Doors); খেলুন opens a panel like the others. */
    public function test_six_doors_in_order_as_disclosure_buttons_and_the_old_menu_gone(): void
    {
        $this->makePost(['slug' => 'ek']);
        $header = $this->header($this->get('/ek/')->assertOk()->getContent());
        $nav = substr($header, strpos($header, 'aria-label="প্রধান মেনু"'));
        $nav = substr($nav, 0, strpos($nav, '</nav>'));
        $order = [strpos($nav, 'id="dnav-porun-btn"'), strpos($nav, 'id="dnav-likhun-btn"'), strpos($nav, 'id="dnav-door-play-btn"'), strpos($nav, 'id="dnav-door-learn-btn"'),
            strpos($nav, 'id="dnav-door-make-btn"'), strpos($nav, 'id="dnav-door-kids-btn"'), strpos($nav, 'id="dnav-rest-btn"')];
        $this->assertNotContains(false, $order, 'the six doors, and "আরও" for narrower screens, are all there');
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order, 'in that order');
        // disclosure buttons, not a role=menu
        $this->assertMatchesRegularExpression('~<button type="button" id="dnav-porun-btn" data-dnav-item data-dnav-trigger data-dnav-door="read" aria-expanded="false" aria-controls="dnav-porun" aria-current="true"~', $nav, 'পড়ুন is marked on a piece');
        $this->assertStringNotContainsString('role="menu"', $header);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/khela/aaj').'/', '~').'" class="[^"]*">খেলুন</a><button type="button" id="dnav-door-play-btn"[^>]*aria-controls="dnav-door-play"[^>]*>খেলুন</button>~u', $nav, 'no dot for a guest');
        $this->assertStringContainsString('aria-labelledby="dnav-porun-h"', $nav);
        // without JavaScript each door is a link to its hub
        $this->assertStringContainsString('href="'.url('/notun-lekha').'/" class="', $nav);
        // the right side: search, sign in, লেখা পাঠান (unchanged)
        $this->assertStringContainsString('placeholder="লেখা, লেখক বা বিষয় খুঁজুন"', $header);
        $this->assertLessThan(strpos($header, '>লেখা পাঠান</a>'), strpos($header, '>সাইন ইন</a>'));
        $this->assertStringContainsString('href="'.url('/submit').'/"', $header);
        // the old desktop menu is gone (the phone sheets keep their own "সব বিভাগ")
        foreach (['>সব বিভাগ', 'data-menu', '📱', '>অ্যাকাউন্ট<'] as $gone) {   // ("লেখা ও আড্ডার সব বিভাগ" is a panel's last line, D492)
            $this->assertStringNotContainsString($gone, substr($header, strpos($header, 'data-dnav-full')), $gone);
        }
    }

    public function test_the_games_dot_shows_until_todays_games_are_played(): void
    {
        $this->makePost(['slug' => 'ek']);
        $u = User::factory()->create(['role' => Role::Reader]);
        DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => 'word', 'day' => '2026-11-30', 'points' => 80, 'seconds' => 50]);
        $header = $this->header($this->actingAs($u)->get('/ek/')->assertOk()->getContent());
        $this->assertMatchesRegularExpression('~>খেলুন<span data-game-dot[^>]*></span><span class="sr-only">আজকের খেলা বাকি</span></a>~u', $header);
        $this->assertMatchesRegularExpression('~>খেলুন<span data-game-dot[^>]*></span><span class="sr-only">আজকের খেলা বাকি</span></button>~u', $header);
    }

    public function test_the_read_menu_holds_every_way_into_reading(): void
    {
        $this->makePost(['slug' => 'ek']);
        $issue = Issue::create(['slug' => '2026-12', 'title' => 'ডিসেম্বর সংখ্যা', 'status' => 'published', 'published_at' => '2026-12-01 00:00:00']);
        $this->makePost(['slug' => 'issue-piece'])->forceFill(['issue_id' => $issue->id])->saveQuietly();
        Cache::flush();
        $porun = $this->panel($this->get('/ek/')->assertOk()->getContent(), 'dnav-porun');
        $this->assertStringContainsString(' hidden ', $porun, 'closed until opened, but in the page');
        foreach (['/category/short-stories/', '/category/poetry/', '/dharabahik/', '/archive/', '/lekhok/', '/pathoker-pochhondo/', '/sonkha/'] as $p) {
            $this->assertStringContainsString(url($p === '/archive/' ? '/archive' : rtrim($p, '/')).'/', $porun, $p);
        }
        $this->assertStringContainsString('পুরোনো লেখার ভাণ্ডার', $porun);   // D492: the owner's wording
        $this->assertStringContainsString('এই মাসের সংখ্যা', $porun);
        $this->assertStringContainsString('ডিসেম্বর সংখ্যা', $porun);
        $this->assertStringContainsString('১টি লেখা', $porun);
        $this->assertStringContainsString('data-dnav-resume hidden', $porun, 'a guest\'s place is filled in from this browser');

        Carbon::setTestNow('2027-01-05 10:00:00');
        $porun = $this->panel($this->get('/ek/')->getContent(), 'dnav-porun');
        $this->assertStringContainsString('সাম্প্রতিক সংখ্যা', $porun, 'last month\'s issue is not "this month\'s"');
    }

    public function test_the_write_menu_puts_a_writers_draft_first(): void
    {
        $this->makePost(['slug' => 'ek']);
        $guest = $this->panel($this->get('/ek/')->getContent(), 'dnav-likhun');
        $this->assertStringContainsString('পাঠাতে একটি বিনামূল্যের অ্যাকাউন্ট লাগে', $guest);
        $this->assertStringContainsString('সাইন ইন ছাড়াই', $guest);
        $this->assertStringContainsString(url('/bangla-typing').'/', $guest);
        $this->assertStringNotContainsString('আপনার অসমাপ্ত লেখা', $guest);
        $this->assertStringNotContainsString('আমার জমা দেওয়া লেখা', $guest);

        $writer = User::factory()->create(['role' => Role::Writer, 'name' => 'রিনা বসু']);
        $author = Author::create(['slug' => 'rina', 'display_name' => 'রিনা বসু', 'user_id' => $writer->id]);
        $draft = $this->makePost(['slug' => 'khosra', 'title' => 'বিকেলের খসড়া', 'status' => 'draft', 'published_at' => null], $author);
        $panel = $this->panel($this->actingAs($writer)->get('/ek/')->getContent(), 'dnav-likhun');
        $this->assertStringContainsString(url('/submit/'.$draft->id).'/', $panel);
        $this->assertLessThan(strpos($panel, 'নতুন লেখা শুরু করুন'), strpos($panel, 'বিকেলের খসড়া'), 'the draft comes first');
        $this->assertStringContainsString('আমার জমা দেওয়া লেখা', $panel);
        $this->assertStringNotContainsString('পাঠাতে একটি বিনামূল্যের অ্যাকাউন্ট লাগে', $panel);
    }

    public function test_the_account_menu_and_desk_only_for_editors(): void
    {
        $this->makePost(['slug' => 'ek']);
        $reader = User::factory()->create(['role' => Role::Reader, 'name' => 'মিতা সেন']);
        $html = $this->actingAs($reader)->get('/ek/')->assertOk()->getContent();
        $this->assertStringContainsString('aria-controls="dnav-account" aria-label="আমার হাতপাখা"', $this->header($html));
        $acct = $this->panel($html, 'dnav-account');
        $order = array_map(fn ($s) => strpos($acct, $s), ['নমস্কার, মিতা', 'সেভ করা লেখা', 'পড়ার ইতিহাস', 'প্রোফাইল ও সেটিংস', 'লগ আউট']);
        $this->assertNotContains(false, $order);
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order);
        $this->assertStringContainsString(url('/account/reading').'/#saved', $acct);
        $this->assertStringContainsString(url('/account/reading').'/#history', $acct);
        $this->assertStringContainsString('method="POST" action="'.url('/logout').'/"', $acct);
        $this->assertStringNotContainsString('ডেস্ক', $acct);
        $this->assertStringNotContainsString('আমার জমা দেওয়া লেখা', $acct, 'a reader does not write');
        // the guest box is for guests only
        $this->assertStringNotContainsString('নতুন অ্যাকাউন্ট', $this->panel($html, 'dnav-aro'));

        $editor = User::factory()->create(['role' => Role::Editor]);
        $acct = $this->panel($this->actingAs($editor)->get('/ek/')->getContent(), 'dnav-account');
        $this->assertStringContainsString('href="'.url('/desk').'"', $acct);
        $this->assertStringContainsString('ডেস্ক', $acct);
    }

    /** D487: what the "আরও" menu held is in the doors now; the footer is as it was. */
    public function test_the_doors_hold_what_the_more_menu_held_and_the_footer_matches(): void
    {
        $this->makePost(['slug' => 'ek']);
        $html = $this->get('/ek/')->getContent();
        $header = $this->header($html);
        $this->assertStringNotContainsString('id="dnav-aro"', $html);
        // "আরও" under 1280px opens the other three doors, drawn once
        foreach (['dnav-door-learn', 'dnav-door-make', 'dnav-door-kids'] as $id) {
            $this->assertSame(1, substr_count($header, 'id="'.$id.'"'), $id);
        }
        $rest = substr($header, strpos($header, 'id="dnav-rest"'));
        foreach (['জানুন ও শিখুন', 'টুলস ও ছাপার পাতা', 'ছোটদের জন্য', 'বাংলা ক্যালেন্ডার ও তিথি', 'বাংলা শিখি', 'সব টুলস ও ছাপার পাতা দেখুন'] as $text) {
            $this->assertStringContainsString($text, $rest, $text);
        }
        foreach (['/janun/learn-bengali', '/aaj', '/poribar', '/janun/learn-bengali/parents', '/tools', '/free-printables', '/bornomala'] as $p) {
            $this->assertStringContainsString('href="'.url($p).'/"', $rest, $p);
        }
        $play = $this->panel($html, 'dnav-door-play');
        foreach (['/khela/aaj', '/khela/purono', '/khela/akshorjal', '/khela/lorai', '/khela/dol', '/khela/board'] as $p) {
            $this->assertStringContainsString('href="'.url($p).'/"', $play, $p);
        }
        $write = $this->panel($html, 'dnav-likhun');
        foreach (['হাতপাখা', 'নতুন অ্যাকাউন্ট', 'হাতপাখা আড্ডা'] as $text) {
            $this->assertStringContainsString($text, $write, $text);
        }
        foreach (['/kolom', '/adda', '/lekhar-dak', '/about-hatpakha', '/contact-us', '/advertise', '/app', '/hatpakhay-ki-ache'] as $p) {
            $this->assertStringContainsString('href="'.url($p).'/"', $write, $p);
        }
        $this->assertStringNotContainsString('/pashe-thakun/', $write, 'only when UPI is set');

        $footer = substr($html, strpos($html, 'data-footer-cols'));
        $this->assertStringContainsString('>পুরোনো লেখার ভাণ্ডার</a>', $footer);   // D493: the menus' name for it
        $this->assertStringNotContainsString('আর্কাইভ', $footer);
        $write = substr($footer, strpos($footer, '>লেখা ও আড্ডা</h2>'));   // D493: the column carries the door's name
        $write = substr($write, 0, strpos($write, '</ul>'));
        $this->assertStringNotContainsString('/khela/', $write, 'games are not under লিখুন');
    }
}
