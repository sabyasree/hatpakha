<?php

namespace Tests\Feature;

use App\Console\Commands\ArcadeStatus;
use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The খেলাঘর's shell after the play-tests: the stage comes first on a phone, the result sheet says only what is true,
 * the digits switch turns the whole page, the stage wears palette colours only, and the play-test gate can be seen
 * (hatpakha:arcade-status) and closed (config arcade.fun_gate).
 */
class ArcadeShellTest extends TestCase
{
    use RefreshDatabase;

    private const PALETTE = ['#2DAAE2', '#7CCBEE', '#1A86C2', '#12304A', '#CB1B32', '#B0162B', '#7A1022', '#F08D90', '#EFC08D', '#FBEBD8', '#E39A6A', '#13212C',
        '#FFFBF4', '#4D5A63', '#E8DCCB', '#DDF1FA', '#FFFFFF', '#000000'];

    /** The game files that still paint a colour outside the logo palette (their owners' list). It may only get shorter. */
    private const OFF_PALETTE = [];   // the seven reflex games that painted #0c161e were put right in the rework: no game is off the palette now

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00', 'Asia/Kolkata'));
        Cache::flush();
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Arcade::$detailUsing = null;
        Arcade::flush();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function shell(): string
    {
        return (string) file_get_contents(resource_path('js/arcade/shell.js'));
    }

    public function test_the_stage_comes_first_on_a_game_page(): void
    {
        $html = $this->get('/khela/lokkho-songkhya/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<main id="main">'), 'the page keeps the layout\'s <main id="main"> exactly');
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), 'one h1: the name in the slim bar');
        // the order a phone reads: slim bar (back, name, tools) → level and mode → stage → result → how to → board → questions
        $at = fn (string $needle) => strpos($html, $needle);
        foreach (['class="hp-arc-top"', 'class="hp-arc-back"', '<h1 data-arc-keep>', 'data-arc-digits', 'data-arc-sound', 'class="hp-arc-ctl"', 'data-arc-levels', 'data-arc-modes',
            'data-arc-stage', 'data-arc-sheet', 'id="hp-arc-how-h"', 'id="hp-arc-board-h"', 'id="hp-arc-qa-h"'] as $i => $needle) {
            $this->assertNotFalse($at($needle), $needle);
            if ($i) {
                $this->assertGreaterThan($last, $at($needle), $needle.' comes after what a phone shows before it');
            }
            $last = $at($needle);
        }
        // nothing but the bar and the level row stands between the top of the page and the stage
        $between = substr($html, (int) $at('class="hp-arc-page"'), $at('data-arc-stage') - $at('class="hp-arc-page"'));
        foreach (['hp-arc-sec', 'hp-arc-how', 'hp-arc-tile', 'data-arc-welcome', 'data-arc-task', 'data-ad'] as $no) {
            $this->assertStringNotContainsString($no, $between, $no.' must be below the stage');
        }
        // the site's header steps aside on a phone only; the way back and the site's bottom bar are still in the page
        $this->assertStringContainsString('@media (max-width: 767px) { header[data-dnav], nav.en-nav[data-en-nav] { display: none; } }', $html);
        $this->assertStringContainsString('data-bottom-nav', $html);
        $this->assertMatchesRegularExpression('#class="hp-arc-back" href="[^"]*/khela/aaj/"#', $html);
        $this->assertStringContainsString('/khela/board/', substr($html, (int) $at('id="hp-arc-board-h"')), 'the way to সেরাদের মঞ্চ is kept, under the board');

        // a game with neither levels nor a path has no second row at all
        $kids = $this->get('/khela/gunte-shikhi/')->assertOk()->getContent();
        $this->assertStringNotContainsString('class="hp-arc-ctl"', $kids);
        $this->assertSame(1, substr_count($kids, '<main id="main">'));

        $css = (string) file_get_contents(resource_path('css/arcade.css'));
        $this->assertStringContainsString('html[data-playing] [data-bottom-nav] { display: none; }', $css);
        $this->assertStringContainsString('.hp-arc-sheet, .hp-arc-stage { scroll-margin:', $css, 'the result is never left under the phone\'s bottom bar');
        $this->assertStringContainsString('navAside', $this->shell());
    }

    public function test_the_games_home_and_the_board_fit_a_phone(): void
    {
        // the older daily games are compact rows on a phone (all of them inside a screen and a half at 390×844, measured in a browser)
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        // D499: one list of the older daily games, two to a row on a phone, before the first shelf
        $this->assertSame(1, substr_count($hub, '<ul class="hp-kg-old"'));
        $this->assertLessThan(strpos($hub, 'id="tak-'), strpos($hub, 'hp-kg-old'), 'the older games stand before the shelves');
        $css = (string) file_get_contents(resource_path('css/arcade.css'));
        $hubCss = (string) file_get_contents(resource_path('css/arcade-hub.css'));   // D504: the hub's own sheet
        $this->assertStringContainsString('.hp-kg-old { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));', $hubCss);
        $this->assertStringContainsString('.hp-kg-shelf.is-lazy { content-visibility: auto;', $hubCss);
        // সেরাদের মঞ্চ: a grid child may not push the page wider than a phone (it did: 711px at 390)
        $board = $this->get('/khela/board/')->assertOk()->getContent();
        $this->assertStringContainsString('<section class="min-w-0 pb-12 pt-2" data-board>', $board);
        $this->assertStringContainsString('<div class="min-w-0 pb-12 lg:pt-2" data-stage-side>', $board);
    }

    public function test_the_result_sheet_says_only_what_is_true(): void
    {
        $js = $this->shell();

        // a first score is not "beating the old best of 0"
        $this->assertStringContainsString('const first = before === null || (cfg.dir !== \'low\' && before === 0);', $js);
        $this->assertStringContainsString('!first && better(score, before)', $js);
        $this->assertStringContainsString('প্রথম বার: এটাই এখন সেরা', $js);   // D503: said in the "আপনার সেরা" box of the sheet
        // "close" needs proof from the game (miss within close); a headline that claims it without proof is replaced
        $this->assertStringContainsString('const isClose = !result.won && miss !== null && closeAt !== null && miss > 0 && miss <= closeAt;', $js);
        $this->assertStringContainsString('result.close ?? cfg.close ?? null', $js);
        // English counts: "1 point", "2 points"
        $this->assertStringContainsString('const plural = (n, one, more) =>', $js);
        $this->assertStringNotContainsString("stars + ' stars'", $js);
        $this->assertStringNotContainsString("' stages'", $js);
        // a stage of the পথ lost a moment ago and played again with the same deal: two stars at most
        $this->assertStringContainsString('const capped = round.path && round.retry > 0 && !round.variants && stars > 2;', $js);
        // the report link is on every round of a word, English or quiz game, the পথ's too
        $this->assertStringContainsString('if (cfg.report) extra.append(', $js);
        $this->assertStringNotContainsString('cfg.report && !round.path', $js);
        // two-player games never move the level suggestion
        $this->assertStringContainsString("keys.length < 2 || cfg.kind === 'versus'", $js);
        // the links under the buttons stand apart
        $this->assertMatchesRegularExpression('/\.hp-arc-sheet-x \{[^}]*display: flex;[^}]*gap: 0 1\.4rem;/', (string) file_get_contents(resource_path('css/arcade.css')));

        // the detail file's 'close' reaches the page (none: "close" is never said)
        Arcade::$detailUsing = fn (string $slug, array $real) => $slug === 'lokkho-songkhya' ? ['close' => 10] + $real : $real;
        Arcade::flush();
        $cfg = fn (string $slug) => json_decode(html_entity_decode((string) preg_replace('/^.*data-arcade="([^"]+)".*$/s', '$1', $this->get('/khela/'.$slug.'/')->assertOk()->getContent())), true);
        $this->assertSame(10, $cfg('lokkho-songkhya')['close']);
        $this->assertNull($cfg('chinho-boshao')['close']);
    }

    public function test_the_digits_switch_turns_the_whole_page(): void
    {
        $js = $this->shell();
        $this->assertStringContainsString("new CustomEvent('hp-arcade:digits'", $js);
        $this->assertStringContainsString("if (view === 'path') drawPath();", $js, 'the map of the পথ is drawn again');
        $this->assertStringContainsString('onDigits:', $js);
        $this->assertStringContainsString('live.handle?.redraw?.()', $js);
        $this->assertStringContainsString("redigit(document.querySelector('.hp-arc-page')", $js, 'the how-to, the board and the result follow');
        // names stay as they are written
        $this->assertStringContainsString('<h1 data-arc-keep>', $this->get('/khela/chobbish-banao/')->assertOk()->getContent());
        $docs = (string) file_get_contents(base_path('docs/ARCADE.md'));
        foreach (['hp-arcade:digits', 'ctx.onDigits', 'ctx.plural', 'ctx.palette', 'variants: true', 'ARCADE_FUN_GATE', 'hatpakha:arcade-status'] as $word) {
            $this->assertStringContainsString($word, $docs, $word.' is in docs/ARCADE.md');
        }
    }

    public function test_the_shell_and_the_stylesheet_use_palette_colours_only_and_no_game_adds_another(): void
    {
        $off = function (string $text): array {
            preg_match_all('/#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b/', $text, $m);
            $bad = [];
            foreach ($m[0] as $hex) {
                $h = strtoupper(strlen($hex) === 4 ? '#'.$hex[1].$hex[1].$hex[2].$hex[2].$hex[3].$hex[3] : $hex);
                if (! in_array($h, self::PALETTE, true)) {
                    $bad[] = $hex;
                }
            }

            return array_values(array_unique($bad));
        };
        foreach (['css/arcade.css', 'js/arcade/shell.js', 'js/arcade/share.js', 'js/arcade/report.js'] as $file) {
            $this->assertSame([], $off((string) file_get_contents(resource_path($file))), $file);
        }
        $css = (string) file_get_contents(resource_path('css/arcade.css'));
        $this->assertStringContainsString('.hp-arc-night { background-color: var(--color-sky-night); }', $css);
        $this->assertStringContainsString('.hp-arc-deep { background-color: var(--color-navy); }', $css);
        $this->assertStringContainsString("navy: '#13212C', night: '#12304A'", $this->shell());

        $games = [];
        foreach (glob(resource_path('js/arcade/games/*.js')) ?: [] as $file) {
            // D502: রং চেনো alone may paint its teaching green and yellow (ArcadeKidsTest keeps them from leaking)
            $allowed = basename($file) === 'rong-cheno.js' ? ArcadeKidsTest::TEACHING : [];
            if (array_udiff($off((string) file_get_contents($file)), $allowed, 'strcasecmp')) {
                $games[] = basename($file, '.js');
            }
        }
        $this->assertSame([], array_values(array_diff($games, self::OFF_PALETTE)), 'a game paints a colour outside the logo palette (docs/DESIGN.md): use ctx.palette or .hp-arc-night');
    }

    public function test_the_play_testers_marks_are_in_the_registry(): void
    {
        $all = Arcade::all();
        foreach (Arcade::FUN as $slug => $mark) {
            $this->assertArrayHasKey($slug, $all, $slug);
            $this->assertFalse($all[$slug]['classic'], $slug);
            $this->assertContains($mark, [1, 2, 3, 4, 5], $slug);
            $this->assertSame($mark, $all[$slug]['fun'], $slug.': the registry\'s mark stands over the detail file\'s');
        }
        $this->assertSame(4, Arcade::FUN_MIN);
        $this->assertSame(5, $all['chobbish-banao']['fun']);
        // D500: the blind re-tests' marks, exactly as the two testers gave them; D506: the six they left at 3 as the
        // third tester (re-test C) marked them after their rework (শব্দ-শিকল was not played again: held back at 3)
        $again = ['pakha-shobdo' => 4, 'word-chain' => 4, 'letter-fan' => 4, 'jadu-borgo' => 4, 'khoper-onko' => 4, 'taka-gono' => 4, 'ghori-melao' => 4,
            'ronger-dhara' => 4, 'shobdo-chhok' => 4, 'bakyo-sajao' => 4, 'shobdo-shikol' => 3, 'odd-word-out' => 3, 'beshi-na-kom' => 4,
            'tin-khunti' => 4, 'sorao' => 4, 'golokdhadha' => 4, 'mil-khojo' => 4, 'jora-melao' => 4, 'it-sajao' => 4, 'ki-diye-shuru' => 4, 'bindu-joro' => 4,
            'katakuti' => 4, 'ke-age' => 4, 'sholo-guti' => 4, 'okkhor-brishti' => 4];
        $this->assertCount(25, $again);
        foreach ($again as $slug => $mark) {
            $this->assertSame($mark, Arcade::FUN[$slug], $slug);
        }
        // D506: nothing waits for another tester; the two still at 3 are held back (no page whatever the gate says)
        $this->assertSame([], Arcade::REPLAY);
        $under = array_keys(array_filter(Arcade::FUN, fn ($m) => $m < Arcade::FUN_MIN));
        $this->assertEqualsCanonicalizing(['shobdo-shikol', 'odd-word-out'], $under);
        foreach ($under as $slug) {
            $this->assertTrue($all[$slug]['held'], $slug);
            $this->assertFalse($all[$slug]['ready'], $slug);
            $this->assertNotEmpty(Arcade::detail($slug)['held']);
            $this->get('/khela/'.$slug.'/')->assertNotFound();
            $this->assertFileDoesNotExist(public_path('images/arcade/tiles/'.$slug.'.svg'));
        }
        $this->assertSame([], array_filter(Arcade::FUN, fn ($m) => $m < 3), 'nothing is marked under 3 any more');
    }

    public function test_the_fun_gate_is_off_by_default_and_keeps_weak_games_back_when_on(): void
    {
        // D506: no built game is marked under 4 any more, so one is made up: ভেলাডুবি has no tester's mark yet, and
        // its detail file's own mark then counts
        Arcade::$detailUsing = fn (string $slug, array $real) => $slug === 'bhela-dubi' ? ['fun' => 3] + $real : $real;
        Arcade::flush();
        $this->assertFalse(config('arcade.fun_gate'));
        $this->assertNotNull(Arcade::find('bhela-dubi'));
        $this->get('/khela/bhela-dubi/')->assertOk();
        $before = count(Arcade::ready());

        config(['arcade.fun_gate' => true]);
        Arcade::flush();
        Cache::flush();
        $this->assertNull(Arcade::find('bhela-dubi'), 'marked 3: kept back');
        $this->assertNotNull(Arcade::find('chobbish-banao'), 'marked 5: shown');
        $this->get('/khela/bhela-dubi/')->assertNotFound();
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertStringNotContainsString('/khela/bhela-dubi/', $hub);
        $this->assertStringContainsString('/khela/chobbish-banao/', $hub);
        $this->assertSame($before - 1, count(Arcade::ready()));
        $this->assertTrue(Arcade::all()['bhela-dubi']['built']);
        // a game held back by the lead is out whatever the gate says, and is not "built"
        $this->assertFalse(Arcade::all()['odd-word-out']['built']);
        $this->assertTrue(Arcade::all()['odd-word-out']['held']);
        // no older game is ever touched by the gate
        foreach (Arcade::all() as $g) {
            if ($g['classic'] && $g['slug'] !== 'shobdo') {
                $this->assertTrue($g['ready'], $g['slug']);
            }
        }

        // a game with no mark yet is shown unless the gate is strict (every built game has its mark since D500, so one is made up here)
        $this->assertTrue(Arcade::passesGate(null));
        config(['arcade.fun_gate' => 'strict']);
        Arcade::flush();
        $this->assertFalse(Arcade::passesGate(null));
        $this->assertNotNull(Arcade::find('chobbish-banao'));
        foreach (Arcade::playable() as $g) {
            $this->assertGreaterThanOrEqual(Arcade::FUN_MIN, $g['fun'], $g['slug']);
        }
    }

    public function test_the_status_command_shows_the_gate(): void
    {
        $rows = collect(ArcadeStatus::rows())->keyBy('slug');
        $this->assertCount(Arcade::PLANNED - 10, $rows);
        $this->assertTrue($rows['odd-word-out']['held'], 'D506: held back for the first release');
        $this->assertFalse($rows['odd-word-out']['ready']);
        $this->assertSame('ok', $rows['dosh-melao']['gate']);
        $this->assertSame('ok', $rows['ghori-melao']['gate']);
        // D500: --held lists what is under the mark, what the lead holds back, and what changed since its mark
        $this->assertTrue($rows['shobdo-shikol']['held']);
        $this->assertFalse($rows['shobdo-shikol']['built']);
        $this->assertFalse($rows['kar-lekha']['held'], 'waiting for pieces is not being held back');
        foreach (Arcade::REPLAY as $slug) {
            $this->assertTrue($rows[$slug]['replay'], $slug);
        }
        \Illuminate\Support\Facades\Artisan::call('hatpakha:arcade-status', ['--held' => true]);
        $held = \Illuminate\Support\Facades\Artisan::output();
        foreach (['shobdo-shikol', 'odd-word-out', 'bhela-dubi'] as $slug) {   // the two held back, and the one with no mark yet
            $this->assertStringContainsString($slug, $held);
        }
        $this->assertStringContainsString('held back', $held);
        $this->assertStringNotContainsString('okkhor-brishti', $held);
        $this->assertStringNotContainsString('pakha-shobdo', $held);
        $this->assertArrayNotHasKey('baghbondi', $rows, 'D504: left out, replaced by ভেলাডুবি');
        $this->assertTrue($rows['bhela-dubi']['built']);
        $this->assertNull($rows['bhela-dubi']['fun'], 'a new game has no mark until a tester gives one');
        $this->assertSame('daily', $rows['pakha-shobdo']['kind']);
        $this->assertIsInt($rows['pakha-shobdo']['days']);
        $this->assertNull($rows['aam-kuro']['days'], 'an endless game has no days to run out of');
        $this->assertSame('s m k', $rows['lokkho-songkhya']['levels']);

        $this->artisan('hatpakha:arcade-status')->expectsOutputToContain('Gate (ARCADE_FUN_GATE): off.')->expectsOutputToContain('word-chain')->assertSuccessful();
        $this->artisan('hatpakha:arcade-status', ['--held' => true])->doesntExpectOutputToContain('chobbish-banao')->assertSuccessful();
    }
}
