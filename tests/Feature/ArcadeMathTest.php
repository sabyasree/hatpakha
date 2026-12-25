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
        // ধারা পূরণ after the play-test: over 1,500 runs of 30 questions a level, no wrong choice makes the row obey ANY rule
        // family (the woven rows used to allow a second answer about one time in fifty), and no row comes twice in a run
        g = G['dhara-puron'];
        for (const l of LEVELS) for (let s = 1; s <= 1500; s++) {
            const r = rng(s), seen = new Set(), rows = new Set();
            for (let i = 0; i < 30; i++) {
                const q = g.make(r, l, i, seen);
                if (!q) { fail('dhara null', l, s, i); continue; }
                const fitting = q.choices.filter((c) => g.reads(q.seq.map((x, k) => (k === q.at ? c : x))));
                if (fitting.length !== 1 || fitting[0] !== q.answer) fail('dhara second answer', l, s, i, JSON.stringify(q));
                if (rows.has(q.seq.join())) fail('dhara row twice', l, s, i, q.seq.join());
                rows.add(q.seq.join());
            }
        }
        // the play-tester's three rows: the second reading is seen for what it is
        if (!g.reads([8, 31, 12, 28, 18, 25]) || !g.reads([2, 32, 4, 27, 8, 22]) || !g.reads([4, 20, 6, 15, 9, 10])) fail('dhara reads: a woven doubling row');
        if (g.reads([8, 31, 12, 28, 17, 25]) || g.reads([3, 1, 4, 1, 5, 9])) fail('dhara reads: a row of no rule');
        out.easyKinds = g.PLAN.sohoj.length;
        // দাঁড়িপাল্লা: every fifth scale is the heavy one; the easy set is twenty; its star marks fit under its top score
        g = G['daripalla'];
        if (!g.heavy(4) || !g.heavy(9) || g.heavy(0) || g.heavy(5)) fail('dari heavy');
        if (g.SET !== 20 || g.MARKS.sohoj[2] > 16 * 10 + 4 * 20) fail('dari easy marks');

        // জাদু-বর্গ (reworked): for every step of a level's run, the tray can be laid out in exactly one way, and that
        // way is a magic square; the easy level goes one line at a time, the hard level never does (lines must be
        // weighed together), the middle level starts with the centre rule and goes on to 4×4
        g = load('jadu-borgo');
        for (const l of LEVELS) for (const i of [0, 1, 2, 3, 4, 5, 6, 8, 9]) for (let s = 1; s <= 200; s++) {
            const p = g.make(rng(s * 31 + i), l, i), [n, holes, single] = g.plan(l, i);
            if (!p) { fail('jadu null', l, i, s); continue; }
            const full = g.solve(p);
            if (g.count(p, 3) !== 1 || !full || !g.isMagic(p.n, full, p.sum)) { fail('jadu', l, i, s); continue; }
            if (p.n !== n || p.tray.length !== holes || p.cells.filter((v) => v === null).length !== holes) fail('jadu shape', l, i, s);
            if (g.stepwise(p) !== single) fail('jadu stepwise', l, i, s);
            if (new Set(full).size !== full.length || full.some((v) => v < 1)) fail('jadu numbers', l, i, s);
            if ([...p.tray].sort((a, b) => a - b).join() !== p.cells.map((v, k) => (v === null ? full[k] : null)).filter((v) => v !== null).sort((a, b) => a - b).join()) fail('jadu tray', l, i, s);
        }
        if (g.plan('sohoj', 0)[2] !== true || g.plan('kothin', 0)[2] !== false || g.plan('kothin', 9)[1] !== 10 || g.plan('majhari', 0)[0] !== 3 || g.plan('majhari', 3)[0] !== 4) fail('jadu plan');
        if (!(g.MARKS.kothin[2] < g.MARKS.majhari[2] && g.MARKS.majhari[2] < g.MARKS.sohoj[2])) fail('jadu marks by level');

        // ভগ্নাংশ মেলাও: every board pairs off completely
        g = load('bhognangsho-melao');
        for (const l of LEVELS) for (let s = 1; s <= 200; s++) { const r = rng(s); for (let i = 0; i < 10; i++) { const c = g.make(r, l, i); if (!g.fits(c) || c.length !== (l === 'sohoj' ? 6 : 12)) fail('bhog', l, s, i); } }
        // the easy level from its fifth board: often a picture whose partner is an EQUAL fraction in other numbers
        let cross = 0;
        const crossed = (c) => c.some((x) => x.k === 'pie' && c.some((y) => y.k === 'frac' && g.same(x, y) && y.a !== x.a));
        for (let s = 1; s <= 200; s++) { if (crossed(g.make(rng(s), 'sohoj', 5))) cross++; if (crossed(g.make(rng(s), 'sohoj', 1))) fail('bhog: an equal-but-different pair too early', s); }
        if (cross < 100) fail('bhog: equal-but-different pairs on the fifth board', cross);

        // দশ মেলাও: the board always holds a pair, also after sixty refills
        g = load('dosh-melao');
        for (const l of LEVELS) for (let s = 1; s <= 200; s++) {
            const r = rng(s); let board = g.deal(r, l);
            if (board.length !== 20 || g.pairsIn(board) !== 10) fail('dosh deal', l, s);
            let most = 0;
            for (let k = 0; k < 60; k++) {
                // a tile of 10 never lies on the middle level's table (under a "১০" badge it wanted 90), and the table does not silt up
                if (l === 'majhari' && board.some((v) => v === 10 || v === 90)) { fail('dosh: a 10 or 90 on the middle level', s, k); break; }
                most = Math.max(most, ...board.map((v) => board.filter((x) => x === v).length));
                const i = board.findIndex((a, x) => board.some((b, y) => y !== x && g.match(a, b))), j = board.findIndex((b, y) => y !== i && g.match(board[i], b));
                if (i < 0 || j < 0) { fail('dosh stuck', l, s, k); break; }
                board = g.refill(r, board, [i, j], l);
                if (board.length !== 20 || g.pairsIn(board) < 1) { fail('dosh refill', l, s, k); break; }
            }
            if (l === 'sohoj' && most > 5) fail('dosh: the table silted up', s, most);
        }
        // stars a person can reach: fewer pairs are asked for as the sums get harder
        const stepped = (game) => { const m = G[game].MARKS; if (!(m.kothin[2] < m.majhari[2] && m.majhari[2] < m.sohoj[2] && m.kothin[0] < m.kothin[1] && m.kothin[1] < m.kothin[2])) fail(game, 'marks by level'); };
        stepped('dosh-melao');
        if (G['dosh-melao'].MARKS.kothin[2] > 20) fail('dosh: three stars on hard within reach (the tester made 20 pairs)');

        // টাকা গোনো (reworked into a shop): the amount can be made with what is in the tray or purse, "fewest" is the true
        // fewest, only real Indian denominations, the change is the note less the prices, and no amount twice in a run
        g = load('taka-gono');
        const REAL = [1, 2, 5, 10, 20, 50, 100, 200, 500];
        for (const l of LEVELS) {
            if (g.TRAY[l].some(([v]) => !REAL.includes(v))) fail('taka tray', l);
            let again = 0;
            for (let s = 1; s <= 200; s++) {
                const r = rng(s), used = new Set(), amounts = [], tags = new Map(), kept = new Map();
                for (let i = 0; i < (l === 'sohoj' ? 10 : 30); i++) {
                    let q = g.make(r, l, i, used, [], kept);
                    // as the game does: if the kept prices leave no new amount (about 1 run in 100, at the last easy purse), amounts start again; a price never changes
                    if (!q) { used.clear(); amounts.length = 0; again++; q = g.make(r, l, i, used, [], kept); }
                    if (!q || !g.fits(q, l)) { fail('taka', l, s, i, JSON.stringify(q)); continue; }
                    if (q.paid && (!REAL.includes(q.paid) || q.paid - q.total !== q.target)) fail('taka paid', JSON.stringify(q));
                    if (amounts.includes(q.target)) fail('taka: an amount twice in a run', l, s, i, q.target);
                    // D500: a thing keeps its price through a run
                    for (const [bn, , price] of q.things) { if (tags.has(bn) && tags.get(bn) !== price) fail('taka: one thing, two prices in a run', l, s, i, bn); tags.set(bn, price); }
                    amounts.push(q.target);
                    if (q.things.length !== g.plan(l, i)[0]) fail('taka things', l, s, i);
                    // the easy purse: on the 7th, 9th and 10th purchase largest-first is not the way
                    if (l === 'sohoj' && (i === 6 || i >= 8) && g.greedy(q.target, q.tray) === q.min) fail('taka purse trap', s, i, JSON.stringify(q));
                    if (l === 'sohoj' && i < 5 && q.tray.some((x) => x[2] !== undefined)) fail('taka: a purse too early', s, i);
                    if (l === 'kothin' && i >= 13 && (!q.out || q.tray.some((x) => x[0] === q.out))) fail('taka till', s, i);
                }
            }
            if (again > 6) fail('taka: amounts start again too often', l, again);
        }
        if (g.fewest(47, [1, 2, 5, 10, 20, 50, 100]) !== 4 || g.fewest(6, [1, 3, 4]) !== 2) fail('taka fewest');
        // a purse with one ₹5, three ₹2 and no ₹1: six rupees is 2 + 2 + 2, and largest-first gets stuck
        if (g.fewest(6, [[1, 1, 0], [2, 1, 3], [5, 1, 1]]) !== 3 || g.greedy(6, [[1, 1, 0], [2, 1, 3], [5, 1, 1]]) !== Infinity || g.fewest(9, [[2, 1, 2], [5, 1, 1]]) !== 3 || g.fewest(8, [[5, 1, 1]]) !== Infinity) fail('taka purse');
        if (new Set(g.SHOP.map((x) => x[0])).size !== g.SHOP.length || g.SHOP.some((x) => x[2] < 1 || x[3] <= x[2])) fail('taka shop');

        // গুণের ছক: the called numbers are exactly the grid's products
        g = load('guner-chhok');
        for (const l of LEVELS) for (let s = 1; s <= 200; s++) { const r = rng(s); for (let i = 0; i < 8; i++) { const q = g.make(r, l, i); if (!g.fits(q)) fail('guner', l, s, i); if (Math.max(...q.rows, ...q.cols) > (l === 'sohoj' ? 6 : l === 'majhari' ? 9 : 12)) fail('guner range', l, s); } }

        stepped('guner-chhok');
        if (G['guner-chhok'].MARKS.kothin[2] > 25) fail('guner: three stars on hard within reach (the tester filled 25 cells)');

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
        $this->assertGreaterThanOrEqual(7, $got['out']['easyKinds'], 'the easy level of ধারা পূরণ keeps bringing new kinds');
    }

    /** After the play-test: faults a player saw, each held here so it cannot come back. */
    public function test_the_faults_the_play_test_found_stay_fixed(): void
    {
        $js = fn (string $slug) => file_get_contents(base_path('resources/js/arcade/games/'.$slug.'.js'));

        // খোপের অঙ্ক: a cell is always a full square of the grid (no margins that leave gaps inside a cage), the cage is
        // one outlined slab, the clue is 16px, and the tip's digits follow the switch
        $khop = $js('khoper-onko');
        $this->assertStringNotContainsString('margin-top: 3px', $khop);
        $this->assertMatchesRegularExpression('/\.ko-c small \{[^}]*font-size: 1rem/', $khop);
        $this->assertMatchesRegularExpression('/\.ko-c\.t i \{ border-top: 3px solid/', $khop);
        $this->assertStringNotContainsString("'প্রতি সারি আর কলামে ১ থেকে '", $khop);
        // … and a path stage is never a plainly shifted square (12345 / 51234 / 45123 …)
        $even = $this->detail('khoper-onko')['even'];
        $this->assertTrue($even([0, 1, 2, 3, 4], 5));
        $this->assertTrue($even([3, 2, 1, 0, 4], 5));
        $this->assertTrue($even([0, 2, 4, 1, 3], 5));
        $this->assertFalse($even([0, 2, 1, 4, 3], 5));
        $this->assertFalse($even([0, 2, 1, 3], 4));

        // সংখ্যা-পিরামিড: the tip no longer points at a pink brick that is not there: a given brick is marked too
        $pyr = $js('songkhya-pyramid');
        $this->assertStringNotContainsString('গোলাপি ইট দেখুন', $pyr);
        $this->assertStringContainsString("'sp-b' + (wrongAt(r, c) ? ' is-bad' : '')", $pyr);

        // লক্ষ্য সংখ্যা: "so close" only within ten of the target
        $this->assertStringContainsString("gap <= 10 ? t('খুব কাছে গিয়েছিলেন'", $js('lokkho-songkhya'));

        // জাদু-বর্গ: a line is cheered only when no line is wrong
        $jadu = $js('jadu-borgo');
        $this->assertMatchesRegularExpression('/if \(bad\) say\(.*\n\s+else if \(okLine/', $jadu);

        // টাকা গোনো: the how-to no longer promises "small to large"
        $this->assertStringNotContainsString('ছোট থেকে বড়', implode(' ', $this->detail('taka-gono')['how']));

        // the star marks written in the how-to are the ones the games use
        $this->assertStringContainsString('৭, ১৩ আর ১৯', implode(' ', $this->detail('dosh-melao')['how']));
        $this->assertStringContainsString('const MARKS = { sohoj: [12, 22, 32], majhari: [10, 18, 26], kothin: [7, 13, 19] }', $js('dosh-melao'));
        $this->assertStringContainsString('৮, ১৫ আর ২২', implode(' ', $this->detail('guner-chhok')['how']));
        $this->assertStringContainsString('const MARKS = { sohoj: [15, 30, 45], majhari: [10, 20, 30], kothin: [8, 15, 22] }', $js('guner-chhok'));
        $this->assertStringContainsString('const MARKS = { sohoj: [5, 10, 15], majhari: [3, 5, 7], kothin: [1, 2, 3] }', $jadu);
        $this->assertStringContainsString('৫, ১০ আর ১৫', implode(' ', $this->detail('jadu-borgo')['how']));
    }
}
