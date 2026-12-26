<?php

namespace Tests\Feature;

use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** D494: the দু'জনে shelf of the খেলাঘর: two players on one phone, or the computer at three strengths. */
class ArcadeDuoTest extends TestCase
{
    use RefreshDatabase;

    /** The nine games of the shelf, in shelf order (D501: ভেলাডুবি, a game of our own rules, where বাঘবন্দি was planned). */
    private const SHELF = ['katakuti', 'ghor-dokhol', 'ke-age', 'char-sari', 'bhela-dubi', 'sholo-guti', 'guti-katakati', 'ulte-dokhol', 'pashar-dour'];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));
        Cache::flush();
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array<string, array<string, mixed>> the games of the shelf that can be played now */
    private function ready(): array
    {
        return array_filter(array_intersect_key(Arcade::all(), array_flip(self::SHELF)), fn ($g) => $g['ready']);
    }

    public function test_the_shelf_is_versus_games_that_never_feed_a_board_or_the_league(): void
    {
        $all = Arcade::all();
        foreach (self::SHELF as $slug) {
            $this->assertArrayHasKey($slug, $all, $slug);
            $this->assertSame('duo', $all[$slug]['group'], $slug);
            $this->assertSame('versus', $all[$slug]['kind'], $slug);
            $this->assertFalse(Arcade::hasBoard($all[$slug]), $slug.': a versus game has no board');
        }
        $this->assertSame(self::SHELF, array_keys(array_filter(Arcade::all(), fn ($g) => $g['group'] === 'duo' && ! $g['classic'])), 'the shelf is these nine, in this order');
        $this->assertCount(9, $this->ready());
    }

    public function test_each_ready_game_has_its_page_with_the_how_to_and_the_three_strengths(): void
    {
        foreach ($this->ready() as $slug => $g) {
            $html = $this->get('/khela/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString(e($g['how'][0]), $html, $slug.': the first how-to step is on the page');
            $this->assertStringContainsString(e($g['qa'][0][0]), $html, $slug.': the first question is on the page');
            foreach (['sohoj', 'majhari', 'kothin'] as $level) {
                $this->assertStringContainsString('data-level="'.$level.'"', $html, $slug.' '.$level);
            }
            // a versus game sends no score: nothing to start a scored round with, and no share of a score
            $this->assertStringNotContainsString('data-arc-board', $html, $slug);
        }
    }

    public function test_each_detail_file_is_complete_and_says_what_a_level_changes(): void
    {
        foreach ($this->ready() as $slug => $g) {
            $d = Arcade::detail($slug);
            foreach (['ready', 'since', 'how', 'levels', 'qa'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.': '.$key);
            }
            $this->assertArrayNotHasKey('score', $d, $slug.': a versus game has no score rule');
            $this->assertNull($d['fun'] ?? null, $slug.': the play-tester sets the mark, not the author');
            $this->assertGreaterThanOrEqual(4, count($d['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug);
            $this->assertSame(['sohoj', 'majhari', 'kothin'], array_keys($d['levels']), $slug);
            foreach ($d['levels'] as $level => $note) {
                $this->assertGreaterThan(20, mb_strlen($note), $slug.' '.$level);
                $this->assertStringContainsString('কম্পিউটার', $note, $slug.' '.$level.': a level is the computer\'s strength');
            }
            $this->assertCount(3, array_unique($d['levels']), $slug.': three different notes');
            foreach ([...$d['how'], ...$d['levels'], ...array_merge(...$d['qa'])] as $text) {
                $this->assertSame($text, \Normalizer::normalize($text, \Normalizer::FORM_C), $slug.': text is NFC');
                $this->assertDoesNotMatchRegularExpression('/[\[\]{}]|TODO|lorem/i', $text, $slug.': no placeholder');
            }
            // every game can be played alone and by two: the page says so
            $this->assertStringContainsString('কম্পিউটারের সঙ্গে', implode(' ', [...$d['how'], ...array_merge(...$d['qa'])]), $slug);
        }
    }

    public function test_each_game_file_mounts_itself_and_stays_inside_the_shell(): void
    {
        foreach ($this->ready() as $slug => $g) {
            $js = file_get_contents(Arcade::scriptPath($slug));
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", $js, $slug);
            // listeners, timers and frames only through the shell, so they end with the round
            $this->assertDoesNotMatchRegularExpression('/\b(setInterval|setTimeout|requestAnimationFrame|addEventListener)\s*\(/', $js, $slug);
            $this->assertStringNotContainsString('fetch(', $js, $slug.': a game never talks to the server');
            $this->assertStringNotContainsString('localStorage', $js, $slug.': notes go through ctx.store');
            // colours come from the logo palette's variables (white and its see-through shades apart)
            preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $js, $m);
            $this->assertSame([], array_values(array_diff(array_map('strtolower', $m[0]), ['#fff'])), $slug.': a colour outside the palette');
        }
    }

    public function test_the_rules_named_on_the_pages_are_the_ones_the_brief_asked_to_state(): void
    {
        $ready = $this->ready();
        if (isset($ready['guti-katakati'])) {
            $this->assertStringContainsString('কাটা বাধ্যতামূলক', implode(' ', $ready['guti-katakati']['how']));
        }
        if (isset($ready['sholo-guti'])) {
            $this->assertStringContainsString('কাটা বাধ্যতামূলক নয়', implode(' ', $ready['sholo-guti']['how']));
            $this->assertStringContainsString('৩৭', implode(' ', $ready['sholo-guti']['how']));
        }
    }

    /**
     * D501: ভেলাডুবি. The rules are ours and the page says so; node plays whole games against a second writing of the
     * rules (no hop allowed that they forbid, none refused that they allow, no level game, no endless one) and
     * measures the three strengths against a beginner.
     */
    public function test_bhela_dubi_plays_by_its_stated_rules_and_its_levels_are_set_by_play(): void
    {
        $g = Arcade::all()['bhela-dubi'];
        $d = Arcade::detail('bhela-dubi');
        $how = implode(' ', $d['how']);
        foreach (['ছ\'টা করে সাত সারিতে', 'কোনাকুনি, এক ঘর', 'সেটা ডুবে যায়', 'দ্বিতীয়বারে ডোবে', 'সেখানে লাফ দেওয়া যায় না', 'সে হারে', 'সমান-সমান হয় না'] as $rule) {
            $this->assertStringContainsString($rule, $how, 'the page states the rule: '.$rule);
        }
        // our own rules, said to be ours: no old name, no tradition
        $this->assertStringContainsString('আমাদের নিজেদের বানানো', $d['qa'][0][1]);
        $said = implode(' ', [$g['bn'], $g['en'], $g['pitch'], $g['pitch_en'], $how, ...$d['levels'], ...array_merge(...array_slice($d['qa'], 1))]);
        $this->assertDoesNotMatchRegularExpression('/পুরোনো|প্রাচীন|ঐতিহ্য|লোকখেলা|বাংলার|tradition|ancient|classic|old game/iu', $said);
        $this->assertSame('ভেলাডুবি', $g['bn']);
        $this->assertLessThanOrEqual(Arcade::SLUG_MAX, strlen('bhela-dubi'));
        $html = $this->get('/khela/bhela-dubi/')->assertOk()->getContent();
        $this->assertStringContainsString(e($g['pitch']), $html);

        $js = (string) file_get_contents(Arcade::scriptPath('bhela-dubi'));
        $this->assertStringContainsString('sohoj: { d: 1, near: 1, blind: .6, safe: 6 }, majhari: { d: 3, near: 1, blind: .47 }, kothin: { d: 6, ms: 900, deep: 1, slip: .06 }', $js);
        // D509 (the independent play-test, mark 4): a running match is kept in the browser and "নতুন দান" asks before it throws one away;
        // the ponds of this match are pips beside the names, the matches won a named line; the level tabs step aside for two players
        $this->assertSame(4, Arcade::FUN['bhela-dubi']);
        foreach (["const KEY = 'run' + (v.ai ? ctx.level : '2p');", 'v.guard = { on: running, clear:', "class: 'bd-pips'", "'এ পর্যন্ত জেতা দান: '", '.is-bd .dv-chip em { display: none; }'] as $part) {
            $this->assertStringContainsString($part, $js);
        }
        foreach (self::SHELF as $slug) {
            $kit = (string) file_get_contents(Arcade::scriptPath($slug));
            $this->assertStringContainsString("ctx.levelRow?.(mode() === 'ai');", $kit, $slug);
            $this->assertStringContainsString("if (api.guard?.on() && !b.dataset.sure)", $kit, $slug);
        }
        $this->assertStringContainsString("levelRow: (on) => { const row = $('[data-arc-levels]'); if (row) row.hidden = !on; }", (string) file_get_contents(resource_path('js/arcade/shell.js')));
        $this->assertStringContainsString('চলতি দান এই ফোন বা কম্পিউটারেই রাখা থাকে', $how);
        // D507: a game is a match: three ponds won (one pond lasted half a minute)
        $this->assertStringContainsString('const BHELA_PONDS = 3;', $js);
        $this->assertStringContainsString('যে আগে তিনটে পুকুর জেতে, দান তার', $how);
        $this->assertStringContainsString('(W = 6, H = 7, NH = 4, NS = 4)', $js, 'the pond the page describes');
        $this->assertStringNotContainsString('short(', $js, 'a versus game stays out of the mix');
        $node = (new \Symfony\Component\Process\ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $p = new \Symfony\Component\Process\Process([$node, base_path('tests/js/bhela-dubi.check.mjs')], base_path());
        $p->setTimeout(180);
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }

    /** D499 (the blind re-test): ষোলো গুটি's easy level was a walkover (13-0) and its middle level a wall (0-6): both set by play. */
    public function test_sholo_guti_levels_are_set_by_play(): void
    {
        $js = (string) file_get_contents(resource_path('js/arcade/games/sholo-guti.js'));
        $this->assertStringContainsString('sohoj: { d: 1, blind: .15 }, majhari: { d: 2, blind: .3 }', $js);
        $node = (new \Symfony\Component\Process\ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $p = new \Symfony\Component\Process\Process([$node, base_path('tests/js/sholo-guti.check.mjs')], base_path());
        $p->setTimeout(180);
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }

    /**
     * The play-test's faults, each checked on the game's own rules (the same code the page plays with), by the
     * stand-in page of ArcadeKidsTest::play().
     */
    public function test_the_play_test_faults_stay_fixed(): void
    {
        $got = ArcadeKidsTest::play($this, 'duo');
        $this->assertSame([], $got['bad'], 'a text that reads null/undefined, or a rule that does not hold');
        $this->assertCount(9, $got['games']);
        foreach ($got['games'] as $slug => $played) {
            $this->assertGreaterThan(0, $played, $slug.': games played to the end by tapping');
        }
        $out = $got['out'];

        // the easy computer loses often to a beginner (was: a beginner won 1 game in 6 at কাটাকুটি; উল্টে দখল and
        // এক সারিতে চার were as strong), and is still not a walkover. [won, level, lost] in hundredths, longest game in moves
        foreach ($out['easy'] as $name => [$won, $level, $lost, $longest]) {
            $this->assertGreaterThanOrEqual(30, $won, $name.': a beginner wins at least three games in ten on সহজ');
            $this->assertGreaterThan(0, $lost, $name.': the easy computer still wins some');
        }
        $this->assertSame(0, $out['hard3'][0], 'কঠিন on the 3×3 board is never beaten');

        // ষোলো গুটি: 1 piece against 12 was called "সমান সমান". At the end of the moves the side with more pieces wins.
        foreach ($out['sholo'] as $i => $b) {
            $this->assertSame([[37, 80, [16, 16]], [25, 50, [12, 12]]][$i], [$b['points'], $b['cap'], $b['start']]);
            $this->assertSame([-1, 1, 0, null, -1], [$b['oneVsTwelve'], $b['twelveVsOne'], $b['equal'], $b['before'], $b['none']]);
        }
        $this->assertLessThanOrEqual(80, $out['easy']['sholo-guti 16'][3], 'a game is over in 40 moves each');
        $this->assertLessThanOrEqual(50, $out['easy']['sholo-guti 12'][3]);
        $how = implode(' ', (require database_path('arcade/sholo-guti.php'))['how']);
        $this->assertStringContainsString('চল্লিশটা করে চাল', $how);
        $this->assertStringContainsString('যার গুটি বেশি, সে জেতে', $how);

        // গুটি কাটাকাটি: 25 quiet moves each end the game for the side with more pieces
        $this->assertSame(['quiet' => 50, 'more' => 1, 'equal' => 0, 'before' => null], $out['guti']);
        $this->assertStringContainsString('কাটা বাধ্যতামূলক', (require database_path('arcade/guti-katakati.php'))['how'][0], 'the forced capture is the first thing the page says');

        // কাটাকুটি: the third board keeps three marks a side; the 5×5 rows cannot be squeezed (they were 35px)
        $this->assertSame(['most' => 3, 'cap' => 40], $out['three']);
        $js = file_get_contents(resource_path('js/arcade/games/katakuti.js'));
        $this->assertStringContainsString("grid-template-rows: repeat(' + N + ', 1fr)", $js);

        // কে আগে: several rule cards a level (was: always +1 +2 +3 to a target), each with a fair target for either opener
        $this->assertSame(['sohoj' => 4, 'majhari' => 6, 'kothin' => 7], $out['cards']);

        // ঘর দখল: a touch on a drawn line does nothing (-2); beside a free line it draws that one; far away, nothing
        $this->assertSame(0, $out['line']['free']);
        $this->assertSame(-2, $out['line']['onDrawn']);
        $this->assertSame(-2, $out['line']['nearDrawn']);
        $this->assertGreaterThan(0, $out['line']['besideFree']);
        $this->assertSame(-1, $out['line']['nowhere']);
    }
}
