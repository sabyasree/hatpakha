<?php

namespace Tests\Feature;

use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * D494: the অঙ্কের ধাঁধা shelf of the arcade (twelve games). Every puzzle a player meets must have an answer, and where
 * the kind of puzzle asks for it, exactly one: the generators are run here over 200 seeds a level. Games made in PHP
 * are checked directly; games made in the browser expose their generators, and node runs them.
 */
class ArcadeMathTest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = [
        'chinho-boshao', 'chobbish-banao', 'dhara-puron', 'songkhya-pyramid', 'jadu-borgo', 'khoper-onko',
        'daripalla', 'bhognangsho-melao', 'dosh-melao', 'taka-gono', 'dhape-dhape', 'guner-chhok',
    ];

    private const LEVELS = ['sohoj', 'majhari', 'kothin'];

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

    private function detail(string $slug): array
    {
        return require base_path('database/arcade/'.$slug.'.php');
    }

    public function test_every_game_declares_what_the_arcade_asks_for(): void
    {
        foreach (self::SLUGS as $slug) {
            $g = Arcade::find($slug);
            $this->assertNotNull($g, $slug.' is in the registry');
            $this->assertSame('math', $g['group'] ?? 'math', $slug);
            $d = $this->detail($slug);
            $this->assertTrue($d['ready'], $slug);
            $this->assertNull($d['fun'], $slug.': the fun score is the owner\'s to give');
            $this->assertFileExists(base_path('resources/js/arcade/games/'.$slug.'.js'));
            $this->assertGreaterThanOrEqual(3, count($d['how']), $slug.' how-to');
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug.' questions');
            foreach ($d['qa'] as $qa) {
                $this->assertCount(2, $qa, $slug);
            }
            $this->assertSame(self::LEVELS, array_keys($d['levels']), $slug.' has three declared levels');
            $this->assertCount(3, array_unique($d['levels']), $slug.': the levels are described differently');
            $this->assertSame('high', $d['score']['dir'], $slug);
            $this->assertGreaterThan(0, $d['score']['max'], $slug);
            // the texts are real Bengali, in the composed form, with no placeholder brackets
            $texts = array_merge($d['how'], array_values($d['levels']), ...$d['qa']);
            $this->assertCount(count($texts), array_unique($texts), $slug.': no text twice');
            foreach ($texts as $text) {
                $this->assertSame(\Normalizer::normalize($text, \Normalizer::FORM_C), $text, $slug.' NFC');
                $this->assertMatchesRegularExpression('/[\x{0980}-\x{09FF}]/u', $text, $slug);
                $this->assertDoesNotMatchRegularExpression('/[\[\]{}]|TODO|lorem/i', $text, $slug);
            }
        }
    }

    public function test_every_game_page_opens_with_its_how_to(): void
    {
        foreach (self::SLUGS as $slug) {
            $d = $this->detail($slug);
            $this->get('/khela/'.$slug.'/')->assertOk()->assertSee($d['how'][0])->assertSee($d['levels']['kothin'])->assertSee($d['qa'][0][0]);
        }
    }

    public function test_put_the_signs_in_has_one_answer_a_row(): void
    {
        $d = $this->detail('chinho-boshao');
        foreach (self::LEVELS as $level) {
            for ($seed = 1; $seed <= 200; $seed++) {
                [$p] = ($d['make'])($seed, $level);
                $this->assertCount(5, $p['rows']);
                foreach ($p['rows'] as $row) {
                    $this->assertCount($level === 'kothin' ? 4 : 3, $row['n']);
                    $this->assertCount(1, ($d['solve'])($row['n'], $row['r'], $level), "chinho $level seed $seed: ".json_encode($row));
                }
            }
            $this->assertCount(60, ($d['stages'])($level));
        }
        $this->assertSame(['+', '-'], ($d['make'])(1, 'sohoj')[0]['ops'], 'the easy level is plus and minus only');
    }

    public function test_the_pyramid_is_pinned_down_by_its_given_bricks(): void
    {
        $d = $this->detail('songkhya-pyramid');
        foreach (self::LEVELS as $level) {
            $seen = [];
            for ($seed = 1; $seed <= 200; $seed++) {
                [$p, $sig] = ($d['make'])($seed, $level);
                $seen[$sig] = true;
                $n = count($p['rows']);
                $this->assertSame(['sohoj' => 3, 'majhari' => 4, 'kothin' => 5][$level], $n);
                $this->assertSame($n, ($d['rank'])($p['rows']), "pyramid $level seed $seed: the given bricks fix every brick");
                $filled = ($d['steps'])($p['rows']);
                $whole = ! in_array(null, array_merge(...$filled), true);
                // the first two levels can be done one brick at a time; the hard one cannot
                $this->assertSame($level !== 'kothin', $whole, "pyramid $level seed $seed");
                if ($whole) {
                    for ($r = 0; $r < $n - 1; $r++) {
                        foreach ($filled[$r] as $c => $v) {
                            $this->assertSame($filled[$r + 1][$c] + $filled[$r + 1][$c + 1], $v);
                        }
                    }
                }
            }
            $this->assertGreaterThan(190, count($seen), "pyramid $level: seeds give different puzzles");
            $stages = ($d['stages'])($level);
            $this->assertCount(60, $stages);
            $this->assertGreaterThan(55, count(array_unique(array_map('json_encode', $stages))));
        }
    }

    public function test_cage_arithmetic_has_exactly_one_answer(): void
    {
        $d = $this->detail('khoper-onko');
        foreach (self::LEVELS as $level) {
            $seen = [];
            for ($seed = 1; $seed <= 200; $seed++) {
                [$p, $sig] = ($d['make'])($seed, $level);
                $seen[$sig] = true;
                $n = ['sohoj' => 3, 'majhari' => 4, 'kothin' => 5][$level];
                $this->assertSame($n, $p['n']);
                $cells = array_merge(...array_column($p['cages'], 'cells'));
                sort($cells);
                $this->assertSame(range(0, $n * $n - 1), $cells, "khop $level seed $seed: every cell is in one cage");
                $this->assertSame(1, ($d['count'])($p), "khop $level seed $seed");
            }
            $this->assertGreaterThan(150, count($seen), "khop $level: seeds give different puzzles");
            $this->assertCount(60, ($d['stages'])($level));
        }
    }

    public function test_the_number_path_has_exactly_one_path(): void
    {
        $d = $this->detail('dhape-dhape');
        foreach (self::LEVELS as $level) {
            $seen = [];
            // the 6×6 search is the slow one: 60 seeds here, and its 60 stages below
            for ($seed = 1; $seed <= ($level === 'kothin' ? 60 : 200); $seed++) {
                [$p, $sig] = ($d['make'])($seed, $level);
                $seen[$sig] = true;
                $n = ['sohoj' => 4, 'majhari' => 5, 'kothin' => 6][$level];
                $this->assertSame($n, $p['n']);
                $this->assertCount(count($p['marks']), array_unique($p['marks']));
                $this->assertSame(1, ($d['count'])($n, $p['marks']), "dhape $level seed $seed");
                // both ends of the path are numbered, and the last number is the last cell
                $this->assertGreaterThanOrEqual(4, count($p['marks']));
                $this->assertLessThan($n * $n, max($p['marks']));
            }
            $this->assertGreaterThan($level === 'kothin' ? 55 : 150, count($seen));
            $stages = ($d['stages'])($level);
            $this->assertCount(60, $stages);
            foreach ($stages as $p) {
                $this->assertSame(1, ($d['count'])($p['n'], $p['marks']));
            }
        }
    }

    /** The games made in the browser: node runs their own generators and checkers over 200 seeds a level. */
    public function test_the_browser_made_games_always_deal_a_fair_puzzle(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $script = <<<'JS'
        import fs from 'node:fs';
        const G = {};
        // the shell's seeded chance (resources/js/arcade/shell.js)
        const rng = (seed) => { let a = (seed >>> 0) || 1; const next = () => { a |= 0; a = (a + 0x6D2B79F5) | 0; let x = Math.imul(a ^ (a >>> 15), 1 | a); x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x; return ((x ^ (x >>> 14)) >>> 0) / 4294967296; }; next.int = (n) => Math.floor(next() * n); next.pick = (l) => l[next.int(l.length)]; next.shuffle = (l) => { const o = [...l]; for (let i = o.length - 1; i > 0; i--) { const j = next.int(i + 1); [o[i], o[j]] = [o[j], o[i]]; } return o; }; return next; };
        globalThis.hpArcade = { mount: (s, d) => { G[s] = d; }, rng };
        const load = (slug) => { (0, eval)(fs.readFileSync(process.argv[2] + '/' + slug + '.js', 'utf8')); return G[slug]; };
        const bad = [], out = {};
        const fail = (...a) => { if (bad.length < 20) bad.push(a.join(' ')); };
        const LEVELS = ['sohoj', 'majhari', 'kothin'];

        // ২৪ বানাও: every table of a level reaches 24 with the level's signs; the lists are long enough not to repeat soon
        let g = load('chobbish-banao');
        out.tables = LEVELS.map((l) => g.tables(l).length);
        for (const l of LEVELS) for (const n of g.tables(l)) {
            const steps = g.solve(n, l === 'sohoj' ? ['+', '-', '*'] : ['+', '-', '*', '/']);
            if (!steps || steps.length !== 3 || steps[2][3] !== 24) fail('24', l, n);
            if (n.some((v) => v < 1 || v > (l === 'sohoj' ? 6 : l === 'majhari' ? 9 : 13))) fail('24 range', l, n);
        }
        if (g.solve([1, 1, 1, 1], ['+', '-', '*', '/']) !== null) fail('24: 1 1 1 1 has no answer');

        // ধারা পূরণ, দাঁড়িপাল্লা: 25 questions a run, the answer is among the choices once and fits the rule
        for (const slug of ['dhara-puron', 'daripalla']) {
            g = load(slug);
            for (const l of LEVELS) for (let s = 1; s <= 200; s++) { const r = rng(s); for (let i = 0; i < 25; i++) { const q = g.make(r, l, i); if (!g.fits(q)) fail(slug, l, s, i, JSON.stringify(q)); } }
        }
        out.kinds = G['dhara-puron'].kinds.length;

        // জাদু-বর্গ: one answer, and it is a magic square; the easy and hard levels go one line at a time
        g = load('jadu-borgo');
        for (const l of LEVELS) for (let s = 1; s <= 200; s++) {
            const p = g.make(rng(s), l), full = g.solve(p);
            if (!full || !g.isMagic(p.n, full, p.sum)) { fail('jadu', l, s); continue; }
            if (p.n !== (l === 'kothin' ? 4 : 3) || p.cells.filter((v) => v === null).length !== (l === 'sohoj' ? 4 : l === 'majhari' ? 6 : 8)) fail('jadu shape', l, s);
            if (g.stepwise(p) !== (l !== 'majhari')) fail('jadu stepwise', l, s);
            if (new Set(full).size !== full.length || full.some((v) => v < 1)) fail('jadu numbers', l, s);
        }

        // ভগ্নাংশ মেলাও: every board pairs off completely
        g = load('bhognangsho-melao');
        for (const l of LEVELS) for (let s = 1; s <= 200; s++) { const r = rng(s); for (let i = 0; i < 6; i++) { const c = g.make(r, l, i); if (!g.fits(c) || c.length !== (l === 'sohoj' ? 6 : 12)) fail('bhog', l, s, i); } }

        // দশ মেলাও: the board always holds a pair, also after sixty refills
        g = load('dosh-melao');
        for (const l of LEVELS) for (let s = 1; s <= 200; s++) {
            const r = rng(s); let board = g.deal(r, l);
            if (board.length !== 20 || g.pairsIn(board) !== 10) fail('dosh deal', l, s);
            for (let k = 0; k < 60; k++) {
                const i = board.findIndex((a, x) => board.some((b, y) => y !== x && g.match(a, b))), j = board.findIndex((b, y) => y !== i && g.match(board[i], b));
                if (i < 0 || j < 0) { fail('dosh stuck', l, s, k); break; }
                board = g.refill(r, board, [i, j], l);
                if (board.length !== 20 || g.pairsIn(board) < 1) { fail('dosh refill', l, s, k); break; }
            }
        }

        // টাকা গোনো: the amount can be made, and "fewest" is the true fewest; only real Indian denominations
        g = load('taka-gono');
        const REAL = [1, 2, 5, 10, 20, 50, 100, 200, 500];
        for (const l of LEVELS) {
            if (g.TRAY[l].some(([v]) => !REAL.includes(v))) fail('taka tray', l);
            for (let s = 1; s <= 200; s++) { const r = rng(s); for (let i = 0; i < 10; i++) { const q = g.make(r, l, i); if (!g.fits(q, l)) fail('taka', l, s, i, JSON.stringify(q)); if (q.paid && !REAL.includes(q.paid)) fail('taka paid', q.paid); } }
        }
        if (g.fewest(47, [1, 2, 5, 10, 20, 50, 100]) !== 4 || g.fewest(6, [1, 3, 4]) !== 2) fail('taka fewest');

        // গুণের ছক: the called numbers are exactly the grid's products
        g = load('guner-chhok');
        for (const l of LEVELS) for (let s = 1; s <= 200; s++) { const r = rng(s); for (let i = 0; i < 8; i++) { const q = g.make(r, l, i); if (!g.fits(q)) fail('guner', l, s, i); if (Math.max(...q.rows, ...q.cols) > (l === 'sohoj' ? 6 : l === 'majhari' ? 9 : 12)) fail('guner range', l, s); } }

        // every game has the short round the mix mode needs
        for (const slug of Object.keys(G)) if (typeof G[slug].init !== 'function' || typeof G[slug].short !== 'function') fail(slug, 'init/short');
        console.log(JSON.stringify({ bad, out, games: Object.keys(G).length }));
        JS;
        $file = tempnam(sys_get_temp_dir(), 'arcmath').'.mjs';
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
        $this->assertSame(8, $got['games']);
        $this->assertSame([97, 295, 833], $got['out']['tables'], 'the tables of ২৪ বানাও');
        $this->assertGreaterThanOrEqual(10, $got['out']['kinds']);
    }
}
