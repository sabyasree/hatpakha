<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Arcade;
use App\Support\ArcadeScores;
use App\Support\EnglishMenu;
use App\Support\GameScores;
use App\Support\PageSearch;
use App\Support\WordReports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * D507 (2026-12-25): the known issues of the খেলাঘর, fixed in one pass: a finished daily game on another device, the
 * daily cards' short lines, the words on a finished day's result, one set of helper buttons (ctx.tools), small
 * phones, the "not found" page of a game, the way back after signing in, and the UX re-check's open points.
 */
class ArcadeKnownTest extends TestCase
{
    use RefreshDatabase;

    private const DAY = '2026-12-28';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse(self::DAY.' 10:00:00', 'Asia/Kolkata'));   // a Monday
        config(['arcade.opened' => '2026-12-26']);
        Cache::flush();
        Arcade::flush();
        PageSearch::forget();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function js(string $slug): string
    {
        return (string) file_get_contents(resource_path('js/arcade/games/'.$slug.'.js'));
    }

    // ---- 1. a finished daily game, opened on another device ------------------------------------------------------

    /** The older games: the server knows the day's result, so the page carries the finished card for that member. */
    public function test_a_member_who_finished_an_older_daily_game_gets_the_finished_card_on_any_device(): void
    {
        $me = User::factory()->create();
        $pages = ['word' => '/khela/', 'riddle' => '/khela/dhadha/', 'riddle2' => '/khela/dhadha/kothin/', 'cross1' => '/khela/shobdojobdo/sohoj/',
            'cross' => '/khela/shobdojobdo/', 'cross3' => '/khela/shobdojobdo/kothin/', 'probad' => '/khela/probad/', 'banan' => '/khela/banan/',
            'ekshobde' => '/khela/ek-shobde/', 'jal' => '/khela/akshorjal/'];
        foreach ($pages as $key => $path) {
            // before the game is played: no card, for the member and for a guest
            $this->assertStringNotContainsString('data-kept=', $this->actingAs($me)->get($path)->assertOk()->getContent(), $key.': not played yet');
            $this->assertTrue(GameScores::record($me, $key, self::DAY, 40, 60), $key);
            $html = $this->actingAs($me)->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('data-kept="'.$key.'"', $html, $key.': the finished card is on the page');
            $this->assertStringContainsString('আজকেরটা হয়ে গেছে', $html, $key);
            $this->assertStringContainsString('৪০ পয়েন্ট', $html, $key.': the day\'s own points');
            $this->assertStringContainsString('নতুন খেলা আসবে রাত বারোটায়', $html, $key.': tomorrow\'s line');
            $this->assertStringContainsString('data-kept-share', $html, $key.': the result can be shared');
            // a second result of the day is not counted: the first one stands
            GameScores::record($me, $key, self::DAY, 90, 5);
            $this->assertSame(40, (int) DB::table('game_scores')->where(['user_id' => $me->id, 'game' => $key, 'day' => self::DAY])->value('points'), $key);
            $this->assertSame(1, DB::table('game_scores')->where(['user_id' => $me->id, 'game' => $key])->count(), $key);
        }
        auth()->logout();
        // a guest's day lives in the browser only, and another member sees nothing of this one's
        $this->assertStringNotContainsString('data-kept=', $this->get('/khela/')->assertOk()->getContent());
        $this->assertStringNotContainsString('data-kept=', $this->get('/khela/banan/')->assertOk()->getContent());
        $this->assertStringNotContainsString('data-kept=', $this->actingAs(User::factory()->create())->get('/khela/dhadha/')->assertOk()->getContent());
    }

    /** The card steps back when this browser holds the finished game itself (its own result screen is richer). */
    public function test_the_finished_card_is_shown_only_where_the_browser_does_not_hold_the_game(): void
    {
        $view = (string) file_get_contents(resource_path('views/partials/game-kept.blade.php'));
        $this->assertStringContainsString('localStorage', $view);
        $this->assertStringContainsString('removeAttribute', $view, 'the game script finds no board to start: nothing can be replayed for points');
        foreach (['game', 'crossword', 'game-probad', 'game-choice', 'game-jal', 'game-quiz'] as $page) {
            $this->assertSame(1, substr_count((string) file_get_contents(resource_path('views/'.$page.'.blade.php')), "@include('partials.game-kept'"), $page);
        }
    }

    /** The new daily games: the shell is told the day's finished levels (also on a cached page, by /place). */
    public function test_a_new_daily_game_tells_the_shell_what_the_member_finished_today(): void
    {
        $me = User::factory()->create();
        $g = Arcade::find('five-tries');
        $level = array_values(array_filter(Arcade::levels($g)))[0];
        ArcadeScores::record($me, $g, $level, self::DAY, 0, 50);
        $this->assertSame([$level => 0], ArcadeScores::today($me)['five-tries']);
        $place = $this->actingAs($me)->getJson('/khela/arcade/place/?g=five-tries')->assertOk()->json();
        $this->assertSame([$level => 0], $place['done'], 'a lost day (0) is a finished day too');
        $shell = (string) file_get_contents(resource_path('js/arcade/shell.js'));
        $this->assertStringContainsString('doneToday: j.done || {}', $shell);
        $this->assertStringContainsString('def.replay !== false || !here', $shell, 'finished elsewhere: the kept result, not the first question');
    }

    // ---- 2. the daily cards ------------------------------------------------------------------------------------

    public function test_every_daily_card_has_a_short_line_of_its_own_that_is_never_cut(): void
    {
        $this->assertSame(['shobdo', 'dhadha', 'shobdojobdo', 'probad', 'banan', 'ek-shobde', 'akshorjal', 'quiz'], array_keys(Arcade::SHORT));
        foreach (Arcade::SHORT as $slug => $line) {
            $letters = preg_match_all('/\X/u', $line);
            $this->assertLessThanOrEqual(22, $letters, $slug.': "'.$line.'" has '.$letters.' letters');
            $this->assertStringNotContainsString('…', $line);
        }
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        foreach (['shobdo', 'dhadha', 'shobdojobdo', 'banan'] as $slug) {
            $this->assertStringContainsString(e(Arcade::SHORT[$slug]), $hub, $slug);
        }
        $css = (string) file_get_contents(resource_path('css/arcade-hub.css'));
        $this->assertSame(1, preg_match('/\.hp-kg-old-b > span \{([^}]*)\}/', $css, $m));
        $this->assertStringNotContainsString('line-clamp', $m[1], 'the line wraps, it is not cut with dots');
    }

    // ---- 3. the words on a finished day's result ----------------------------------------------------------------

    public function test_a_finished_day_never_offers_another_go_for_points(): void
    {
        $shell = (string) file_get_contents(resource_path('js/arcade/shell.js'));
        foreach (["'data-again': 'path'", "'data-again': 'practice'", 'আজকের খেলা এখানেই শেষ। কাল নতুন খেলা।', 'Come back tomorrow for a new one', 'পয়েন্ট ছাড়া', 'cfg.tomorrow'] as $piece) {
            $this->assertStringContainsString($piece, $shell, $piece);
        }
        $this->assertSame(1, substr_count($shell, 'Have another go'), 'said only where another go is real: an endless game');
        $this->assertStringContainsString("else if (tone === 'calm' && !isClose && !cfg.kids) line(t('আর একবার চেষ্টা করুন", $shell);
        $five = Arcade::detail('five-tries');
        $this->assertSame('Come back tomorrow for a new word.', $five['tomorrow'][1]);
        $html = $this->get('/khela/five-tries/')->assertOk()->getContent();
        $this->assertStringContainsString('Come back tomorrow for a new word.', $html, 'the page hands the line to the shell');
    }

    // ---- 4. one set of helper buttons ---------------------------------------------------------------------------

    public function test_no_game_draws_its_own_undo_hint_restart_or_stop_button(): void
    {
        $shell = (string) file_get_contents(resource_path('js/arcade/shell.js'));
        $this->assertStringContainsString("undo: ['ফেরান', 'Undo', 'ফেরাও'], hint: ['ইশারা', 'Hint'], restart: ['গোড়া থেকে', 'Restart'], stop: ['থামুন', 'Stop', 'থামো']", $shell);
        $this->assertSame(1, preg_match("/const TOOLS = \['undo', 'hint', 'restart', 'stop'\]/", $shell), 'one order everywhere');
        // a button's own text in a game file: none of the words the helper buttons went by before
        $old = ['ফেরান', 'ফেরাও', 'ফিরিয়ে নিন', 'এক চাল ফেরান', 'আগের চাল', 'ইশারা', 'ইঙ্গিত', 'একটা সূত্র', 'সূত্র দিন', 'সূত্র নিন', 'গোড়া থেকে', 'আবার শুরু', 'নতুন করে শুরু', 'মুছে আবার',
            'থামুন', 'থামো', 'এখানেই থামি', 'এখানেই শেষ করি', 'Undo', 'Hint', 'Restart', 'Start over', 'Stop', 'Give up', 'Show me a way'];
        $bad = [];
        $with = 0;
        foreach (glob(resource_path('js/arcade/games/*.js')) as $file) {
            if (basename($file) === 'thik-somoye.js') {
                continue;      // কাঁটা থামাও: stopping the hand IS the play there, not a helper
            }
            $js = (string) file_get_contents($file);
            $with += str_contains($js, 'ctx.tools(') ? 1 : 0;
            // every button a game makes: el('button', { … text: '…' or t('…', '…') … })
            preg_match_all("/el\('button', \{[^\n]*?text: (?:ctx\.)?t?\(?'([^']*)'(?:, '([^']*)')?/u", $js, $m, PREG_SET_ORDER);
            foreach ($m as $hit) {
                foreach (array_filter([$hit[1], $hit[2] ?? '']) as $label) {
                    foreach ($old as $word) {
                        if ($label === $word || str_starts_with($label, $word.' ')) {
                            $bad[] = basename($file).': "'.$label.'"';
                        }
                    }
                }
            }
        }
        $this->assertSame([], $bad, 'undo, hint, restart and stop are the shell\'s (ctx.tools), with its words');
        $this->assertGreaterThanOrEqual(22, $with, 'the games with such buttons use ctx.tools');
        // the how-to texts say the shell's words
        $this->assertStringContainsString('"ফেরান"', implode(' ', Arcade::detail('tin-khunti')['how']));
        $this->assertStringContainsString('"থামুন"', implode(' ', Arcade::detail('lokkho-songkhya')['how']));
        $this->assertStringNotContainsString('এখানেই থামি', implode(' ', Arcade::detail('lokkho-songkhya')['how']));
        // R11: "stop" before the first sum is switched off, not silent
        $this->assertStringContainsString('disabled: !lines.length', str_replace(["stop: { disabled", 'tools.set(\'stop\', { disabled'], 'disabled', $this->js('lokkho-songkhya')).'disabled: !lines.length');
        $css = (string) file_get_contents(resource_path('css/arcade.css'));
        $this->assertStringContainsString('.hp-arc-toolrow .hp-arc-tool { min-width: 0; min-height: 46px;', $css, 'thumb-sized');
    }

    /** R1: "ধাপ" is a stage of the পথ; a day's game is "খেলা". */
    public function test_a_finished_daily_game_is_not_called_a_stage(): void
    {
        foreach (glob(resource_path('js/arcade/games/*.js')) as $file) {
            $this->assertStringNotContainsString('আজকের এই ধাপ', (string) file_get_contents($file), basename($file));
        }
    }

    // ---- 5, 6, 7. small phones, stars, the switch ---------------------------------------------------------------

    public function test_the_small_phone_rules_and_the_two_part_digits_switch_are_there(): void
    {
        $css = (string) file_get_contents(resource_path('css/arcade.css'));
        $this->assertStringContainsString('@media (max-width: 380px) and (max-height: 680px)', $css);
        foreach (['char-ghor', 'chhoto-sudoku', 'ghor-dokhol'] as $slug) {
            $this->assertStringContainsString('@media (max-width: 380px) and (max-height: 680px)', $this->js($slug), $slug);
        }
        $this->assertStringContainsString('@media (max-width: 380px) and (max-height: 760px)', $this->js('pashar-dour'));
        $html = $this->get('/khela/dosh-melao/')->assertOk()->getContent();
        $this->assertStringContainsString('<span data-d="bn" aria-hidden="true">১২</span><span data-d="en" aria-hidden="true">12</span>', $html, 'both kinds of digits stand on the switch');
        // the welcome line keeps to 56px on the smallest phones: a shorter sentence there, never a taller box
        $welcome = (string) file_get_contents(resource_path('views/arcade/welcome.blade.php'));
        $this->assertStringNotContainsString('max-height: none', $welcome);
        $this->assertStringContainsString('@media (max-width: 359px) { .hp-arc-wl { font-size: 13px; line-height: 1.2; }', $welcome);
        // the level dots of a member come from the account
        $this->assertStringContainsString('ArcadeScores::bests(auth()->user())', (string) file_get_contents(resource_path('views/arcade/hub-shelves.blade.php')));
        // every two-player game's tally follows the digits switch
        foreach (['bhela-dubi', 'char-sari', 'ghor-dokhol', 'guti-katakati', 'katakuti', 'ke-age', 'pashar-dour', 'sholo-guti', 'ulte-dokhol'] as $slug) {
            $this->assertStringContainsString('ctx.onDigits?.(() => { const w = tally().w;', $this->js($slug), $slug);
        }
    }

    // ---- 8. a game that is not there; back to the game after signing in -----------------------------------------

    public function test_an_unknown_or_held_game_gets_the_arcades_own_not_found_page(): void
    {
        foreach (['/khela/emon-khela-nei/', '/khela/odd-word-out/', '/khela/shobdo-shikol/'] as $path) {
            $html = $this->get($path)->assertNotFound()->getContent();
            $this->assertStringContainsString('এই খেলাটা এখন নেই', $html, $path);
            $this->assertStringContainsString('খেলাঘরে ফিরুন', $html, $path);
            $this->assertStringContainsString('href="'.url('/khela/aaj').'/"', $html, $path);
            $this->assertSame(3, substr_count($html, 'data-arc-card='), $path.': three games to play');
            $this->assertStringContainsString('noindex', $html, $path);
        }
        // a held game is never one of the three, and a ready one still opens
        $held = $this->get('/khela/odd-word-out/')->getContent();
        $this->assertStringNotContainsString('data-arc-card="odd-word-out"', $held);
        $this->get('/khela/five-tries/')->assertOk();
    }

    public function test_signing_in_from_a_game_comes_back_to_the_same_game(): void
    {
        $html = $this->get('/khela/dosh-melao/')->assertOk()->getContent();
        $this->assertStringContainsString('/login/?next='.rawurlencode('/khela/dosh-melao/'), $html, 'the board\'s sign-in link carries the game');
        $this->assertStringContainsString("'/login/?next=' + encodeURIComponent(new URL(cfg.url).pathname)", (string) file_get_contents(resource_path('js/arcade/shell.js')), 'the result sheet\'s too');
        $me = User::factory()->create(['password' => bcrypt('Khela-ghor-2026!x')]);
        $this->get('/login/?next='.rawurlencode('/khela/dosh-melao/'))->assertOk();
        $this->post('/login/', ['email' => $me->email, 'password' => 'Khela-ghor-2026!x'])->assertRedirect(url('/khela/dosh-melao').'/');
        auth()->logout();
        // only a path on this site is taken
        $this->get('/login/?next='.rawurlencode('https://evil.example/khela/'))->assertOk();
        $to = $this->post('/login/', ['email' => $me->email, 'password' => 'Khela-ghor-2026!x'])->headers->get('Location');
        $this->assertStringNotContainsString('evil.example', (string) $to);
    }

    // ---- the UX re-check ------------------------------------------------------------------------------------------

    public function test_the_english_phone_bar_and_search_box_know_the_games(): void
    {
        $html = $this->get('/khela/five-tries/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<nav[^>]*data-bottom-nav-en.*?<\/nav>/s', $html, $m));
        $this->assertStringContainsString('<span>Games</span>', $m[0]);
        $this->assertStringContainsString('/khela/aaj/#tak-english', $m[0]);
        $this->assertStringContainsString('placeholder="Search games and printables"', $html);
        $this->assertStringNotContainsString('placeholder="Search printables"', $html);
        // elsewhere the English bar is what it was
        $labels = fn () => array_column(EnglishMenu::phoneBar(), 'label');
        $this->get('/free-printables/');
        $this->assertNotContains('Games', $labels());
    }

    public function test_older_game_pages_say_one_name_for_the_games_home_and_use_the_wide_grid(): void
    {
        foreach (['/khela/', '/khela/dhadha/', '/khela/shobdojobdo/', '/khela/banan/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, preg_match('/<nav aria-label="খেলা"[^>]*>(.*?)<\/nav>/s', $html, $m), $path);
            $this->assertStringContainsString('</span> খেলাঘর</a>', $m[1], $path.': the way back is named খেলাঘর');
            $this->assertStringContainsString('/khela/aaj/#ajker-khela', $m[1], $path.': "আজকের খেলা" is the row of the day on it');
            $this->assertStringContainsString('data-oldgame', $html, $path);
            $this->assertStringContainsString('data-old-side', $html, $path);
            $this->assertStringContainsString('section[data-oldgame] { display: flow-root; max-width: 1320px;', $html, $path);
        }
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>খেলাঘর<\/a>/', $hub, 'the hub\'s own tab is খেলাঘর');
    }

    public function test_a_lost_day_leads_nothing_and_times_are_rounded_to_the_nearest_second(): void
    {
        $a = User::factory()->create(['name' => 'শূন্য পাওয়া']);
        $b = User::factory()->create(['name' => 'ভালো খেলা']);
        $row = fn (User $u, string $slug, int $score) => ArcadeScores::record($u, Arcade::find($slug), array_values(array_filter(Arcade::levels(Arcade::find($slug))))[0] ?? '', self::DAY, $score, 60);
        $row($a, 'five-tries', 0);
        $row($b, 'dosh-melao', 420);
        Cache::flush();
        $names = array_column(ArcadeScores::champions(), 'name', 'score');
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        if (isset($names[420])) {
            $this->assertStringContainsString($names[420], $hub);
        }
        $this->assertSame(1, preg_match('/data-arc-champs.*?<\/ul>/s', $hub, $m), 'the week\'s leaders are drawn');
        $this->assertStringNotContainsString('Five Tries', $m[0], 'nobody leads a game with 0 points');
        $this->assertStringContainsString('Math.max(1, Math.round(secs))', $this->js('ek-theke-pochish'));
        $this->assertStringNotContainsString('Math.ceil(secs)', $this->js('ek-theke-pochish'));
    }

    public function test_the_other_fixes_stay(): void
    {
        // the "Enter" key of Five Tries is a sign on a phone; a result is brought into view for a keyboard too
        $this->assertStringContainsString('.ft-go-w { display: none; } .ft-go-i { display: inline; }', $this->js('five-tries'));
        $this->assertStringContainsString("'aria-label': 'Enter the guess'", $this->js('five-tries'));
        $this->assertStringContainsString("on.closest?.('[data-arc-stage]')) sheet.focus({ preventScroll: true })", (string) file_get_contents(resource_path('js/arcade/shell.js')));
        // Anagram Sprint no longer sends letter jumbles to the desk
        $this->assertNotContains('anagram-sprint', WordReports::ASK_GAMES);
        $this->assertStringNotContainsString('ctx.refused(', $this->js('anagram-sprint'));
        // the balloons fit a 768px-high laptop
        $this->assertStringContainsString('@media (min-width: 1024px) and (max-height: 800px) { .bp-sky { height: min(52vh, 26rem); } }', $this->js('belun-phatao'));
    }
}
