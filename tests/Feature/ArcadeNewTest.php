<?php

namespace Tests\Feature;

use App\Support\Arcade;
use App\Support\ArcadeScores;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * D496: the two games that took the place of the fact quizzes: রঙের ধারা (Pattern Line) and ঘড়ি মেলাও (Set the
 * Clock). Both are made wholly in the browser, with no list and no outside fact, so node runs their generators and
 * checkers here. Also: বাঘবন্দি is left out for good (D501: ভেলাডুবি has its place), and the count of games is the ready count.
 */
class ArcadeNewTest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = ['ronger-dhara' => 'logic', 'ghori-melao' => 'math'];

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

    public function test_both_games_declare_what_the_arcade_asks_for_and_open(): void
    {
        foreach (self::SLUGS as $slug => $group) {
            $g = Arcade::find($slug);
            $this->assertNotNull($g, $slug.' is ready');
            $this->assertSame($group, $g['group']);
            $this->assertSame('both', $g['lang']);
            $this->assertSame('endless', $g['kind']);
            $this->assertFalse($g['kids']);
            $this->assertSame(['sohoj', 'majhari', 'kothin'], Arcade::levels($g));
            $this->assertSame(60, $g['path']);
            $this->assertSame('generated', $g['pool']);
            $this->assertGreaterThanOrEqual(4, count($g['how']));
            $this->assertGreaterThanOrEqual(3, count($g['qa']));
            $text = file_get_contents(Arcade::detailPath($slug)).file_get_contents(Arcade::scriptPath($slug));
            $this->assertSame($text, \Normalizer::normalize($text, \Normalizer::FORM_C), $slug.' is NFC');
            $js = file_get_contents(Arcade::scriptPath($slug));
            foreach (['setInterval(', 'requestAnimationFrame(', 'addEventListener(', 'localStorage', 'Math.random'] as $bare) {
                $this->assertStringNotContainsString($bare, $js, $slug.' uses the shell for '.$bare);
            }
            $this->assertDoesNotMatchRegularExpression('/#(?!fff\b)[0-9a-fA-F]{3,8}\b/', $js, $slug.': colours come from the palette variables');
            $this->get('/khela/'.$slug.'/')->assertOk()->assertSee(e($g['how'][0]), false)->assertSee('data-level="kothin"', false)->assertSee('data-mode="path"', false);
            // an honest best run passes, an impossible one is refused, and nothing is taken in the first seconds
            $this->assertNull(ArcadeScores::refuse($g, 450, 120), $slug.': thirty right answers in two minutes');
            $this->assertNotNull(ArcadeScores::refuse($g, 450, 20), $slug.': thirty right answers in twenty seconds');
            $this->assertNotNull(ArcadeScores::refuse($g, 30, 1), $slug.': sent too soon');
            $this->assertNotNull(ArcadeScores::refuse($g, 6000, 3000), $slug.': over the ceiling');
        }
    }

    public function test_every_question_has_exactly_one_answer(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $script = <<<'JS'
        import fs from 'node:fs';
        const G = {};
        // the shell's seeded chance (resources/js/arcade/shell.js)
        const rng = (seed) => { let a = (seed >>> 0) || 1; const next = () => { a |= 0; a = (a + 0x6D2B79F5) | 0; let x = Math.imul(a ^ (a >>> 15), 1 | a); x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x; return ((x ^ (x >>> 14)) >>> 0) / 4294967296; }; next.int = (n) => Math.floor(next() * n); next.pick = (l) => l[next.int(l.length)]; next.shuffle = (list) => { const out = [...list]; for (let i = out.length - 1; i > 0; i--) { const j = next.int(i + 1); [out[i], out[j]] = [out[j], out[i]]; } return out; }; return next; };
        globalThis.hpArcade = { mount: (s, d) => { G[s] = d; }, rng };
        const load = (slug) => { (0, eval)(fs.readFileSync(process.argv[2] + '/' + slug + '.js', 'utf8')); return G[slug]; };
        const bad = [], out = { kinds: {}, forms: {} };
        const fail = (...a) => { if (bad.length < 20) bad.push(a.join(' ')); };
        const LEVELS = ['sohoj', 'majhari', 'kothin'];

        // রঙের ধারা: of every tile there is, exactly one keeps the rule in the hidden place, and it is among the four once
        let g = load('ronger-dhara');
        out.tiles = g.EVERY.length;
        for (const l of LEVELS) for (let s = 1; s <= 200; s++) { const r = rng(s); let last = ''; for (let i = 0; i < 25; i++) {
            const q = g.make(r, l, i);
            if (!q || !g.fits(q)) { fail('dhara', l, s, i); continue; }
            (out.kinds[l] ??= {})[q.kind] = 1;
            if (g.fills(q).length !== 1) fail('dhara: more than one tile fits', l, s, i);
            if (l === 'sohoj' && (q.hide !== q.seq.length - 1 || q.table)) fail('dhara: easy hides only the last tile of a line', s, i);
            if (l === 'sohoj' && i < 2 && q.kind !== 'unit') fail('dhara: easy starts with a plain repeat', s, i);
            // D500: easy takes its kinds by turns: never the same kind of rule twice running after the first two
            if (l === 'sohoj' && i >= 2 && q.kind === last) fail('dhara: easy asks one kind twice running', s, i);
            last = q.kind;
        } }
        // a question with a second tile that would also fit must be thrown out by the check
        const two = g.make(rng(7), 'sohoj', 0);
        if (g.fits({ ...two, seq: two.seq.slice(0, 3), hide: 2 })) fail('dhara: a three-tile line cannot pin anything down');
        if (g.fits({ ...two, choices: [two.choices[0], two.choices[0], two.choices[1], two.choices[2]] })) fail('dhara: a choice shown twice');

        // ঘড়ি মেলাও: the time suits the level's step; four different readings, one of them the clock's
        g = load('ghori-melao');
        for (const l of LEVELS) for (let s = 1; s <= 200; s++) { const r = rng(s); for (let i = 0; i < 25; i++) {
            const q = g.make(r, l, i);
            if (!q || !g.fits(q, l)) { fail('ghori', l, s, i, JSON.stringify(q)); continue; }
            (out.forms[l] ??= {})[q.type + ':' + q.form] = 1;
            if (q.m % g.stepOf(l, i)) fail('ghori step', l, s, i);
            if (i === 0 && q.type !== 'read') fail('ghori: the first question is a reading');
            if (q.type !== (i % 2 ? 'set' : 'read')) fail('ghori: reading and setting take turns (D500)', l, s, i);
            if (q.type === 'read' && q.choices.filter((c) => g.say(c, q.form)[0] === g.say(q.m, q.form)[0]).length !== 1) fail('ghori: two choices read alike', l, s, i);
        } }
        if (g.stepOf('sohoj', 0) !== 60 || g.stepOf('sohoj', 6) !== 30 || g.stepOf('majhari', 0) !== 15 || g.stepOf('majhari', 8) !== 5 || g.stepOf('kothin', 4) !== 1) fail('ghori steps');
        // every minute of the dial has a reading, and no two times of a form read alike
        for (const form of ['words', 'clock', 'am', 'pm']) for (const k of [0, 1]) {
            const seen = new Set();
            for (let m = 0; m < 720; m++) { const s = g.say(m, form)[k]; if (!s || seen.has(s)) fail('ghori say', form, m, s); seen.add(s); }
        }
        out.say = [0, 30, 90, 150, 195, 225, 230, 250, 705].map((m) => g.say(m)[0]);
        out.day = [g.say(225, 'am')[0], g.say(225, 'pm')[0], g.say(0, 'am')[0], g.say(0, 'pm')[0], g.say(719, 'pm')[0], g.say(0, 'clock')[0]];
        if (g.fits({ type: 'read', m: 180, form: 'words', step: 60, choices: [180, 180, 240, 300] }, 'sohoj')) fail('ghori: a choice shown twice');
        if (g.fits({ type: 'set', m: 185, form: 'words', step: 15 }, 'majhari')) fail('ghori: a time off the step');

        for (const slug of Object.keys(G)) if (typeof G[slug].init !== 'function' || typeof G[slug].short !== 'function') fail(slug, 'init/short');
        console.log(JSON.stringify({ bad, out }));
        JS;
        $file = tempnam(sys_get_temp_dir(), 'arcnew').'.mjs';
        file_put_contents($file, preg_replace('/^        /m', '', $script));
        try {
            $run = new Process([$node, $file, base_path('resources/js/arcade/games')]);
            $run->setTimeout(120);
            $run->run();
            $this->assertTrue($run->isSuccessful(), $run->getErrorOutput());
            $got = json_decode(trim($run->getOutput()), true);
        } finally {
            @unlink($file);
            @unlink(substr($file, 0, -4));
        }
        $this->assertSame([], $got['bad']);
        $this->assertSame(4 * 3 * 3 + 4 * 3 * 4, $got['out']['tiles'], 'four shapes, four colours, one to three; a triangle also turns');
        $this->assertEqualsCanonicalizing(['unit', 'two', 'grow', 'turn'], array_keys($got['out']['kinds']['sohoj']));
        $this->assertEqualsCanonicalizing(['unit', 'two', 'grow', 'turn', 'three', 'table'], array_keys($got['out']['kinds']['majhari']));
        $this->assertEqualsCanonicalizing(['two', 'turn', 'three', 'table'], array_keys($got['out']['kinds']['kothin']));
        // the everyday Bengali for a time, written out so a change of wording is seen
        $this->assertSame(['বারোটা', 'সাড়ে বারোটা', 'দেড়টা', 'আড়াইটে', 'সওয়া তিনটে', 'পৌনে চারটে', 'চারটে বাজতে 10 মিনিট', 'চারটে বেজে 10 মিনিট', 'পৌনে বারোটা'], $got['out']['say']);
        $this->assertSame(['03:45', '15:45', '00:00', '12:00', '23:59', '12:00'], $got['out']['day']);
        $this->assertEqualsCanonicalizing(['read:words', 'set:words'], array_keys($got['out']['forms']['sohoj']));
        $this->assertContains('read:pm', array_keys($got['out']['forms']['kothin']), 'the 24-hour clock is asked on the hard level');
    }

    /**
     * D501: বাঘবন্দি is left out (owner, 2026-12-27) and ভেলাডুবি, a game of our own rules, has its place: still 100
     * tiles planned, and the count people see is the count they can play.
     */
    public function test_the_tiger_game_is_gone_and_the_count_is_the_ready_count(): void
    {
        $all = Arcade::all();
        $this->assertCount(Arcade::PLANNED, $all);
        $this->assertArrayNotHasKey('baghbondi', $all);
        $this->assertFileDoesNotExist(Arcade::scriptPath('baghbondi'));
        $this->assertFileDoesNotExist(Arcade::detailPath('baghbondi'));
        $this->get('/khela/baghbondi/')->assertNotFound();
        $this->assertTrue($all['bhela-dubi']['ready']);
        $this->assertSame(['duo', 'versus'], [$all['bhela-dubi']['group'], $all['bhela-dubi']['kind']]);
        // every other new game has its two files; only কার লেখা? may wait (it needs enough published pieces)
        $waiting = array_keys(array_filter($all, fn ($g) => ! $g['classic'] && ! $g['ready']));
        // D500: শব্দ-শিকল is held back by the lead after two play-tests (its files stay; no page)
        // D506: Odd Word Out too, after a third play-test at 3
        $this->assertSame([], array_values(array_diff($waiting, ['kar-lekha', 'shobdo-shikol', 'odd-word-out'])));
        foreach (['shobdo-shikol', 'odd-word-out'] as $heldSlug) {
            $this->assertContains($heldSlug, $waiting);
            $this->assertTrue($all[$heldSlug]['held']);
            $this->get('/khela/'.$heldSlug.'/')->assertNotFound();
        }
        foreach ($all as $slug => $g) {
            if (! $g['classic']) {
                $this->assertFileExists(Arcade::scriptPath($slug));
                $this->assertFileExists(Arcade::detailPath($slug));
            }
        }
        $ready = count(Arcade::ready());
        $this->assertLessThan(Arcade::PLANNED, $ready);
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertStringContainsString(\App\Support\Bn::num((string) $ready).'টি খেলা', $html);
        $this->assertStringNotContainsString('১০০টি', $html);
        $this->assertStringNotContainsString('বাঘবন্দি', $html);
        $this->assertStringContainsString('/khela/ronger-dhara/', $html);
        $this->assertStringContainsString('/khela/ghori-melao/', $html);
    }

    /** D496: the mix plays real short rounds, never the day's own puzzle, and only games that have one. */
    public function test_the_mix_takes_only_games_with_a_short_round_and_never_spoils_the_day(): void
    {
        $short = array_filter(Arcade::ready(), fn ($g) => \App\Support\ArcadeDaily::hasShort($g));
        $this->assertGreaterThanOrEqual(55, count($short));
        foreach ($short as $slug => $g) {
            $this->assertNotContains($g['group'], ['kids', 'versus'], $slug);
        }
        // the two whose short round would show the day's answers stay out
        foreach (['age-pore', 'kar-lekha'] as $slug) {
            $this->assertFalse((require Arcade::detailPath($slug))['short'], $slug);
        }
        // every way a game writes its short round is seen
        foreach (["hpArcade.mount('x', { init: play(0), short: play(8), make });", "hpArcade.mount('x', {\n    init(stage, ctx) {},\n    // a quick one\n    short(stage, ctx) {},\n});", "hpArcade.mount('x', { init, short });"] as $js) {
            $this->assertTrue(\App\Support\ArcadeDaily::exportsShort($js), $js);
        }
        $this->assertFalse(\App\Support\ArcadeDaily::exportsShort("hpArcade.mount('x', { init(stage, ctx) { const shortest = 1; } });"));
        // a daily puzzle with stages gives the mix a stage, not today's puzzle
        $g = Arcade::find('songkhya-pyramid');
        $round = \App\Http\Controllers\ArcadeController::mixRound($g, 0, '2026-12-25');
        $level = Arcade::levels($g)[0];
        $this->assertNotNull($round['data']);
        $this->assertContains($round['data'], \App\Http\Controllers\ArcadeController::stages($g)[$level]);
        $this->assertNotSame(\App\Http\Controllers\ArcadeController::data($g, '2026-12-25')[$level] ?? null, $round['data']);
        // the shell: a round that will not end is ended, and can be left
        $shell = (string) file_get_contents(resource_path('js/arcade/shell.js'));
        $this->assertStringContainsString('MIX_CAP', $shell);
        $this->assertStringContainsString('.call(def, stage', $shell, 'a game that says this.init(...) works');
    }

    /** D496: nothing for testing is left on a player's page; the stage lists are made before the first visitor. */
    public function test_no_debug_handle_reaches_players_and_the_lists_are_made_ahead(): void
    {
        foreach (glob(resource_path('js/arcade/games/*.js')) as $file) {
            foreach (preg_split('/\R/', (string) file_get_contents($file)) as $n => $line) {
                if (preg_match('/\b(cv|sky|canvas)\.hp\s*=/', $line)) {
                    $this->assertStringContainsString('ctx.test', $line, basename($file).':'.($n + 1));
                }
            }
        }
        $this->assertStringContainsString('window.hpArcadeTest', (string) file_get_contents(resource_path('js/arcade/shell.js')));
        $this->assertStringNotContainsString('hpArcadeTest', (string) file_get_contents(resource_path('views/arcade/play.blade.php')));
        \Illuminate\Support\Facades\Cache::flush();
        $this->artisan('hatpakha:arcade-warm')->assertSuccessful();
        [$stages, $days] = \App\Support\ArcadeDeal::warm('2026-12-25');
        $this->assertGreaterThan(10, $stages);
        $this->assertGreaterThan(10, $days);
        $this->assertStringContainsString('hatpakha:arcade-warm', (string) file_get_contents(base_path('.github/workflows/deploy.yml')));
    }

    /** docs/SEO.md: every game page has its own title (60 letters at most, with the site's name) and its own description. */
    public function test_every_game_page_has_its_own_short_title_and_description(): void
    {
        $titles = $descriptions = [];
        foreach (Arcade::all() as $slug => $g) {
            if ($g['classic']) {
                continue;   // the ten older pages keep the titles they are found by
            }
            $title = Arcade::title($g).' | হাতপাখা';
            $this->assertLessThanOrEqual(60, grapheme_strlen($title), $title);
            $this->assertArrayNotHasKey($title, $titles, $slug.' and '.($titles[$title] ?? '').' share a title');
            $titles[$title] = $slug;
            $d = Arcade::description($g);
            $this->assertGreaterThan(50, mb_strlen($d), $slug);
            $this->assertArrayNotHasKey($d, $descriptions, $slug.' and '.($descriptions[$d] ?? '').' share a description');
            $descriptions[$d] = $slug;
        }
        $page = $this->get('/khela/ghori-melao/')->assertOk()->getContent();
        $this->assertStringContainsString('<title>'.e(Arcade::title(Arcade::find('ghori-melao'))), $page);
    }
}
