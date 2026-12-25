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
 * D494: the logic games of the shelf "সংখ্যা ও বুদ্ধি" (group logicA): every puzzle a player is shown has a solution,
 * and exactly one where the kind of puzzle needs that. The server-made ones (the daily puzzles and their পথ) are
 * made and solved again here for many seeds; the browser-made ones (গুপ্ত সংকেত, সরাও, জলের নল) are run in Node.
 */
class ArcadeLogicATest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = ['prodip-jalo', 'chhoto-sudoku', 'gupto-songket', 'sorao', 'chhobi-chhok', 'ek-tane', 'setu-bandho', 'joler-nol'];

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

    /** @return list<string> the games of this group that are live */
    private function ready(): array
    {
        return array_values(array_filter(self::SLUGS, fn ($slug) => Arcade::find($slug) !== null));
    }

    public function test_each_ready_game_has_its_page_with_the_how_to(): void
    {
        $this->assertNotEmpty($this->ready());
        foreach ($this->ready() as $slug) {
            $g = Arcade::find($slug);
            $r = $this->get('/khela/'.$slug.'/')->assertOk();
            $r->assertSee($g['how'][0]);
            $r->assertSee('data-arcade=', false);
            // a daily game's page carries the day's puzzle for each level, and the same one on the next view
            if ($g['kind'] === 'daily') {
                $data = \App\Http\Controllers\ArcadeController::data($g, '2026-12-28');
                $this->assertSame(self::LEVELS, array_keys($data), $slug);
                Cache::flush();
                $this->assertSame($data, \App\Http\Controllers\ArcadeController::data($g, '2026-12-28'), $slug.': the day\'s puzzle never changes');
            }
        }
    }

    public function test_each_detail_file_is_complete(): void
    {
        foreach (self::SLUGS as $slug) {
            $d = Arcade::detail($slug);
            if (! $d) {
                continue;   // not built yet: the registry keeps it as planned
            }
            foreach (['ready', 'since', 'how', 'levels', 'qa', 'score'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.' '.$key);
            }
            $this->assertArrayHasKey('fun', $d, $slug);
            $this->assertNull($d['fun'], $slug.': the play-tester sets the mark, not the author');
            $this->assertGreaterThanOrEqual(4, count($d['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug);
            $this->assertSame(self::LEVELS, array_keys($d['levels']), $slug);
            foreach ($d['levels'] as $level => $note) {
                $this->assertGreaterThan(10, mb_strlen($note), $slug.' '.$level);
            }
            $this->assertCount(3, array_unique($d['levels']), $slug.': each level says something different');
            $this->assertContains($d['score']['dir'], ['high', 'low'], $slug);
            // a পথ of sixty stages or more a level
            $this->assertTrue(isset($d['stages']) || ($d['path'] ?? 0) >= 60, $slug.': the পথ');
            foreach (array_merge($d['how'], array_merge(...$d['qa']), array_values($d['levels'])) as $text) {
                $this->assertSame($text, \Normalizer::normalize($text, \Normalizer::FORM_C), $slug.': text is NFC');
                $this->assertDoesNotMatchRegularExpression('/[\[\]{}]|TODO/u', $text, $slug);
            }
            if (isset($d['stages'])) {
                foreach (self::LEVELS as $level) {
                    $stages = $d['stages']($level);
                    $this->assertGreaterThanOrEqual(60, count($stages), $slug.' '.$level);
                    $this->assertGreaterThan(55, count(array_unique(array_map('json_encode', $stages))), $slug.' '.$level.': the stages repeat');
                }
            }
        }
    }

    public function test_lamp_puzzles_can_be_lit_and_par_is_the_fewest_taps(): void
    {
        $d = Arcade::detail('prodip-jalo');
        $flip = function (array $s, int $n, int $i): array {
            foreach ([[0, 0], [-1, 0], [1, 0], [0, -1], [0, 1]] as [$dr, $dc]) {
                $r = intdiv($i, $n) + $dr;
                $c = $i % $n + $dc;
                if ($r >= 0 && $r < $n && $c >= 0 && $c < $n) {
                    $s[$r * $n + $c] ^= 1;
                }
            }

            return $s;
        };
        foreach (self::LEVELS as $level) {
            $seen = [];
            for ($seed = 1; $seed <= 200; $seed++) {
                [$p, $sig] = $d['make']($seed, $level, $seed % 61);
                $s = array_map('intval', str_split($p['lit']));
                $this->assertCount($p['n'] ** 2, $s);
                $this->assertContains(0, $s, $level.' '.$seed.': something must be dark');
                $way = $d['solve']($p['n'], $s);
                $this->assertNotNull($way, $level.' '.$seed);
                $this->assertCount($p['par'], $way, $level.' '.$seed);
                foreach ($way as $i) {
                    $s = $flip($s, $p['n'], $i);
                }
                $this->assertSame($p['n'] ** 2, array_sum($s), $level.' '.$seed.': the solver\'s taps light every lamp');
                $seen[$sig] = true;
            }
            $this->assertGreaterThan($level === 'sohoj' ? 80 : 150, count($seen), $level);
        }
        // par is truly the fewest: on the 3×3 board, try every set of taps
        for ($seed = 1; $seed <= 40; $seed++) {
            [$p] = $d['make']($seed, 'sohoj');
            $start = array_map('intval', str_split($p['lit']));
            $fewest = 99;
            for ($mask = 0; $mask < 512; $mask++) {
                $s = $start;
                $taps = 0;
                for ($i = 0; $i < 9; $i++) {
                    if ($mask >> $i & 1) {
                        $s = $flip($s, 3, $i);
                        $taps++;
                    }
                }
                if (array_sum($s) === 9) {
                    $fewest = min($fewest, $taps);
                }
            }
            $this->assertSame($fewest, $p['par'], 'seed '.$seed);
        }
        $this->assertSame($d['make'](77, 'kothin'), $d['make'](77, 'kothin'), 'a seed always gives the same puzzle');
    }

    public function test_sudoku_puzzles_have_exactly_one_solution(): void
    {
        $d = Arcade::detail('chhoto-sudoku');
        foreach (self::LEVELS as $level) {
            $seen = [];
            for ($seed = 1; $seed <= 200; $seed++) {
                [$p, $sig] = $d['make']($seed, $level, $seed % 61);
                $g = array_map('intval', str_split($p['g']));
                $this->assertCount($p['n'] ** 2, $g);
                $this->assertSame($p['n'], $p['bh'] * $p['bw']);
                $this->assertSame(1, $d['count']($g, $p['n'], $p['bh'], $p['bw'], 3), $level.' seed '.$seed.': exactly one solution');
                if ($level !== 'kothin') {
                    $this->assertTrue($d['singles']($g, $p['n'], $p['bh'], $p['bw']), $level.' seed '.$seed.': the simple steps are enough');
                }
                $seen[$sig] = true;
            }
            $this->assertGreaterThan(190, count($seen), $level);
        }
        // the counter itself: an empty 4×4 board has 288 solutions, and a board with a clash has none
        $this->assertSame(288, $d['count'](array_fill(0, 16, 0), 4, 2, 2, 1000));
        $this->assertSame(0, $d['count']([1, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], 4, 2, 2, 5));
        $this->assertSame($d['make'](77, 'majhari'), $d['make'](77, 'majhari'));
    }

    public function test_picture_grids_have_one_answer_and_need_no_guess(): void
    {
        $d = Arcade::detail('chhobi-chhok');
        // a second, independent count of the answers: lay the rows out one by one, drop a branch when a column can no longer fit
        $answers = function (array $rc, array $cc) use ($d): int {
            $n = count($cc);
            $layouts = fn (array $clue) => array_values(array_filter(array_map(fn ($m) => array_map(fn ($b) => ($m >> $b) & 1, range(0, $n - 1)), range(0, (1 << $n) - 1)),
                fn ($line) => $d['clues']([$line])[0][0] === $clue));
            $perRow = array_map($layouts, $rc);
            $fits = function (array $rows) use ($cc, $d, $n): bool {
                foreach ($cc as $c => $clue) {
                    $runs = $d['clues']([array_column($rows, $c)])[0][0];
                    $last = count($runs) - 1;
                    if (count($runs) > count($clue)) {
                        return false;
                    }
                    foreach ($runs as $k => $len) {
                        if ($k < $last ? $len !== $clue[$k] : $len > $clue[$k]) {
                            return false;
                        }
                    }
                    if (count($rows) === $n && $runs !== $clue) {
                        return false;
                    }
                }

                return true;
            };
            $walk = function (array $rows) use (&$walk, $perRow, $fits, $n): int {
                if (count($rows) === $n) {
                    return 1;
                }
                $found = 0;
                foreach ($perRow[count($rows)] as $line) {
                    if ($fits([...$rows, $line])) {
                        $found += $walk([...$rows, $line]);
                    }
                }

                return $found;
            };

            return $walk([]);
        };
        $sizes = ['sohoj' => 5, 'majhari' => 7, 'kothin' => 9];
        foreach (self::LEVELS as $level) {
            $pics = $d['pictures']($level);
            $this->assertCount(12, $pics, $level);
            $this->assertCount(12, array_unique(array_column($pics, 0)), $level.': a picture twice');
            foreach ($pics as [$bn, $en, $rows]) {
                $this->assertSame($bn, \Normalizer::normalize($bn, \Normalizer::FORM_C));
                $this->assertCount($sizes[$level], $rows, $en);
                foreach ($rows as $row) {
                    $this->assertCount($sizes[$level], $row, $en);
                }
                [$rc, $cc] = $d['clues']($rows);
                $this->assertSame($rows, $d['solve']($rc, $cc), $level.' '.$en.': line logic must finish the picture');
                if ($level !== 'kothin' || in_array($en, ['House', 'Fish'], true)) {
                    $this->assertSame(1, $answers($rc, $cc), $level.' '.$en.': one answer');
                }
            }
            $seen = [];
            for ($seed = 1; $seed <= ($level === 'kothin' ? 120 : 200); $seed++) {
                [$p, $sig] = $d['make']($seed, $level);
                $rows = array_map(fn ($row) => array_map('intval', str_split($row)), $p['rows']);
                $this->assertCount($sizes[$level], $rows);
                [$rc, $cc] = $d['clues']($rows);
                $this->assertSame($rows, $d['solve']($rc, $cc), $level.' seed '.$seed);
                $this->assertSame($rows, array_map('array_reverse', $rows), $level.' seed '.$seed.': a নকশা is mirrored');
                if ($level === 'sohoj' || $seed <= 12) {
                    $this->assertSame(1, $answers($rc, $cc), $level.' seed '.$seed.': one answer');
                }
                $seen[$sig] = true;
            }
            $this->assertGreaterThan($level === 'sohoj' ? 60 : 110, count($seen), $level);
            // the পথ: twelve pictures, each named
            $this->assertCount(12, array_filter($d['stages']($level), fn ($st) => $st['name'] !== null), $level);
        }
        // the solver refuses a grid with two answers (the two diagonals of a 2×2) and one with none
        $this->assertNull($d['solve']([[1], [1]], [[1], [1]]));
        $this->assertNull($d['solve']([[2], [2]], [[1], [1]]));
        $this->assertSame(2, $answers([[1], [1]], [[1], [1]]));
    }

    public function test_one_stroke_boards_always_have_a_way_through(): void
    {
        $d = Arcade::detail('ek-tane');
        $check = function (array $p, array $path, string $what): void {
            $open = array_values(array_diff(range(0, $p['w'] * $p['h'] - 1), $p['walls']));
            $this->assertSame($p['start'], $path[0], $what);
            $sorted = $path;
            sort($sorted);
            $this->assertSame($open, $sorted, $what.': every open cell once, no wall');
            for ($k = 1; $k < count($path); $k++) {
                $a = $path[$k - 1];
                $b = $path[$k];
                $this->assertSame(1, abs(intdiv($a, $p['w']) - intdiv($b, $p['w'])) + abs($a % $p['w'] - $b % $p['w']), $what.': a step goes to the cell beside');
            }
        };
        foreach (self::LEVELS as $level) {
            $seen = [];
            for ($seed = 1; $seed <= 200; $seed++) {
                [$p, $sig, $walk] = $d['make']($seed, $level);
                $this->assertArrayNotHasKey('way', $p, 'the answer is not sent to the page');
                $this->assertNotContains($p['start'], $p['walls']);
                $check($p, $walk, $level.' seed '.$seed.' (the walk it was made by)');
                $found = $d['solve']($p);
                $this->assertNotNull($found, $level.' seed '.$seed.': the searcher finds no way');
                $check($p, $found, $level.' seed '.$seed.' (the searcher)');
                $seen[$sig] = true;
            }
            $this->assertGreaterThan($level === 'sohoj' ? 130 : 180, count($seen), $level);
        }
        // the searcher says no when there is no way: a cell walled off, and a start on the wrong colour of a 3×3 board
        $this->assertNull($d['solve'](['w' => 3, 'h' => 3, 'walls' => [1, 3], 'start' => 4]));
        $this->assertNull($d['solve'](['w' => 3, 'h' => 3, 'walls' => [], 'start' => 1]));
        $check(['w' => 3, 'h' => 2, 'walls' => [], 'start' => 1], $d['solve'](['w' => 3, 'h' => 2, 'walls' => [], 'start' => 1]), '3×2');
    }

    public function test_bridge_boards_have_exactly_one_answer(): void
    {
        $d = Arcade::detail('setu-bandho');
        // a second, plain count: every way of laying 0, 1 or 2 bridges on every line of sight, checked afterwards
        $plain = function (array $isles) use ($d): int {
            [$edges, $cross] = $d['sight']($isles);
            $found = 0;
            for ($code = 0; $code < 3 ** count($edges); $code++) {
                $val = [];
                for ($k = 0, $c = $code; $k < count($edges); $k++, $c = intdiv($c, 3)) {
                    $val[$k] = $c % 3;
                }
                $have = array_fill(0, count($isles), 0);
                $links = [];
                foreach ($edges as $k => [$a, $b]) {
                    $have[$a] += $val[$k];
                    $have[$b] += $val[$k];
                    if ($val[$k]) {
                        $links[$a][] = $b;
                        $links[$b][] = $a;
                        foreach ($cross[$k] as $other) {
                            if ($val[$other]) {
                                continue 3;
                            }
                        }
                    }
                }
                if ($have !== array_column($isles, 2)) {
                    continue;
                }
                $seen = [0 => true];
                $stack = [0];
                while ($stack) {
                    foreach ($links[array_pop($stack)] ?? [] as $j) {
                        if (! isset($seen[$j])) {
                            $seen[$j] = true;
                            $stack[] = $j;
                        }
                    }
                }
                $found += count($seen) === count($isles) ? 1 : 0;
            }

            return $found;
        };
        $sizes = ['sohoj' => [5, 5, 5, 6], 'majhari' => [7, 7, 8, 10], 'kothin' => [7, 9, 12, 15]];
        foreach (self::LEVELS as $level) {
            [$w, $h, $least, $most] = $sizes[$level];
            $seen = [];
            for ($seed = 1; $seed <= 150; $seed++) {
                [$p, $sig] = $d['make']($seed, $level);
                $this->assertSame([$w, $h], [$p['w'], $p['h']]);
                $this->assertGreaterThanOrEqual($least, count($p['isles']), $level.' seed '.$seed);
                $this->assertLessThanOrEqual($most, count($p['isles']), $level.' seed '.$seed);
                $at = [];
                foreach ($p['isles'] as [$x, $y, $n]) {
                    $this->assertTrue($x >= 0 && $x < $w && $y >= 0 && $y < $h && $n >= 1 && $n <= 8, $level.' seed '.$seed);
                    $at[$x.','.$y] = true;
                }
                $this->assertCount(count($p['isles']), $at, 'two islands on one cell');
                foreach ($p['isles'] as [$x, $y]) {
                    $this->assertFalse(isset($at[($x + 1).','.$y]) || isset($at[$x.','.($y + 1)]), $level.' seed '.$seed.': islands side by side');
                }
                $this->assertSame(1, $d['count']($p['isles'], 3), $level.' seed '.$seed.': exactly one answer');
                [$edges] = $d['sight']($p['isles']);
                if (count($edges) <= 9) {
                    $this->assertSame(1, $plain($p['isles']), $level.' seed '.$seed.': the plain count agrees');
                }
                $seen[$sig] = true;
            }
            $this->assertGreaterThan(140, count($seen), $level);
        }
        // the counter itself: two islands, two bridges: one way; a square of 2s: the ring only; a square of 3s: two ways; islands that cannot be joined: none
        $this->assertSame(1, $d['count']([[0, 0, 2], [2, 0, 2]], 5));
        $this->assertSame(1, $d['count']([[0, 0, 2], [2, 0, 2], [0, 2, 2], [2, 2, 2]], 9), 'the ring; two double bridges would leave two groups');
        $this->assertSame(2, $d['count']([[0, 0, 3], [2, 0, 3], [0, 2, 3], [2, 2, 3]], 9));
        $this->assertSame($plain([[0, 0, 3], [2, 0, 3], [0, 2, 3], [2, 2, 3]]), $d['count']([[0, 0, 3], [2, 0, 3], [0, 2, 3], [2, 2, 3]], 9));
        $this->assertSame(0, $d['count']([[0, 0, 1], [2, 0, 1], [0, 2, 1], [2, 2, 1]], 9), 'two separate pairs are not an answer');
        // the small board the game keeps for a short round
        $this->assertSame(1, $d['count']([[1, 0, 1], [4, 0, 3], [0, 2, 2], [2, 2, 6], [4, 2, 4], [2, 4, 2]], 3));
        $this->assertStringContainsString('[[1, 0, 1], [4, 0, 3], [0, 2, 2], [2, 2, 6], [4, 2, 4], [2, 4, 2]]', file_get_contents(Arcade::scriptPath('setu-bandho')));
    }

    /** The browser-made games, run in Node with a stand-in for the shell. */
    public function test_the_browser_made_puzzles_are_sound(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('Node is not installed here; CI has it.');
        }
        $script = <<<'JS'
        const defs = {}; globalThis.hpArcade = { mount: (s, d) => { defs[s] = d; } };
        const rng = (seed) => { let a = (seed >>> 0) || 1; const next = () => { a |= 0; a = (a + 0x6D2B79F5) | 0; let x = Math.imul(a ^ (a >>> 15), 1 | a); x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x; return ((x ^ (x >>> 14)) >>> 0) / 4294967296; }; next.int = (n) => Math.floor(next() * n); next.pick = (l) => l[next.int(l.length)]; next.shuffle = (l) => { const o = [...l]; for (let i = o.length - 1; i > 0; i--) { const j = next.int(i + 1); [o[i], o[j]] = [o[j], o[i]]; } return o; }; return next; };
        const dir = process.argv[2], want = process.argv.slice(3), out = {};
        const must = (ok, what) => { if (!ok) { console.error('FAILED: ' + what); process.exit(1); } };
        for (const slug of want) await import('file://' + dir + '/' + slug + '.js');

        if (defs['gupto-songket']) {
            // every level: reasoning alone (always try a code that fits all the answers so far) cracks the code inside the tries
            const { RULES, code, mark } = defs['gupto-songket'];
            must(String(mark([0, 1, 2, 3], [0, 1, 2, 3])) === '4,0' && String(mark([0, 1, 2, 3], [3, 2, 1, 0])) === '0,4' && String(mark([0, 0, 1, 1], [0, 1, 0, 2])) === '1,2' && String(mark([0, 0, 0, 0], [1, 1, 1, 1])) === '0,0', 'gupto mark');
            for (const [lv, rule] of Object.entries(RULES)) {
                const all = []; const rec = (p) => { if (p.length === 4) { if (rule.repeats || new Set(p).size === 4) all.push(p); return; } for (let s = 0; s < rule.signs; s++) rec([...p, s]); }; rec([]);
                const secrets = all.length > 2000 ? [...Array(400).keys()].map((s) => code(rng(s + 1), rule)) : all;
                let worst = 0;
                for (const secret of secrets) {
                    must(secret.length === 4 && secret.every((v) => v >= 0 && v < rule.signs) && (rule.repeats || new Set(secret).size === 4), 'gupto code ' + lv);
                    let cand = all, k = 0;
                    for (;;) { const g = cand[cand.length >> 1]; k++; const fb = mark(secret, g); if (fb[0] === 4) break; cand = cand.filter((c) => { const f = mark(c, g); return f[0] === fb[0] && f[1] === fb[1]; }); must(cand.length, 'gupto: the secret fell out ' + lv); }
                    worst = Math.max(worst, k);
                }
                must(worst <= rule.tries, 'gupto ' + lv + ': a code needed ' + worst + ' tries of ' + rule.tries);
                out['gupto ' + lv] = worst;
            }
        }
        if (defs.sorao) {
            // the picture puzzle (reworked): `solve` (IDA*) against a plain breadth-first count of every 3×3 board, the
            // first move it names truly being on a shortest way, and every dealt board inside the range asked for
            const { goal, far, solve, deal, plan, N } = defs.sorao;
            const slide = (a, n, stone) => { const gap = a.indexOf(0), out = []; for (const d of [-n, n, -1, 1]) { const p = gap + d; if (p < 0 || p >= n * n || p === stone || (Math.abs(d) === 1 && Math.floor(p / n) !== Math.floor(gap / n))) continue; const b = [...a]; b[gap] = b[p]; b[p] = 0; out.push([b, p]); } return out; };
            const all = (n, stone) => { const dist = new Map([[goal(n).join(), 0]]); let edge = [goal(n)]; while (edge.length) { const next = []; for (const a of edge) for (const [b] of slide(a, n, stone)) if (!dist.has(b.join())) { dist.set(b.join(), dist.get(a.join()) + 1); next.push(b); } edge = next; } return dist; };
            const free = all(3, -1);
            must(free.size === 181440, 'sorao reach 3');
            out['sorao reach 3'] = free.size;
            for (const stone of [-1, 0, 2, 6]) {
                const dist = stone < 0 ? free : all(3, stone), keys = [...dist.keys()];
                for (let k = 0; k < 400; k++) {
                    const a = keys[Math.floor(rng(k + 1 + stone * 7)() * keys.length)].split(',').map(Number), s = solve(a, 3, stone);
                    must(s && s.len === dist.get(a.join()), 'sorao solve ' + a + ' stone ' + stone);
                    if (s.len) { const b = [...a], gap = b.indexOf(0); b[gap] = b[s.move]; b[s.move] = 0; must(dist.get(b.join()) === s.len - 1, 'sorao hint ' + a); }
                }
            }
            must(far(goal(4), 4) === 0 && solve(goal(4), 4).len === 0, 'sorao home');
            for (const level of Object.keys(N)) {
                for (const stageNo of [0, 1, 2, 3, 10, 30, 59, 60]) {
                    const [n, lo, hi, stony] = plan(level, stageNo);
                    must(n === N[level] && lo >= 4 && hi >= lo, 'sorao plan ' + level + ' ' + stageNo);
                    for (let seed = 1; seed <= (n === 4 ? 4 : 12); seed++) {
                        const z = deal(rng(seed * 31 + stageNo), n, lo, hi, stony);
                        must([...z.a].sort((x, y) => x - y).join() === [...Array(n * n).keys()].join(), 'sorao tiles');
                        must(z.opt >= lo && z.opt <= hi, 'sorao ' + level + ' stage ' + stageNo + ': ' + z.opt + ' slides, asked ' + lo + '-' + hi);
                        must(Boolean(stony) === (z.stone >= 0) && (z.stone < 0 || z.a[z.stone] === z.stone + 1), 'sorao stone at home');
                        if (n === 3) must(z.opt === (z.stone < 0 ? free : all(3, z.stone)).get(z.a.join()), 'sorao par is the fewest');
                    }
                }
            }
        }
        if (defs['tin-khunti']) {
            // every rule set of every level: the round can be finished, the count shown is the fewest (checked by a
            // separate search from the dealt position), and it lies in the level's range
            const { deal, moves, RINGS, KINDS, RANGE } = defs['tin-khunti'];
            for (const lv of Object.keys(RINGS)) for (const kind of KINDS[lv]) for (const n of [RINGS[lv], RINGS[lv] + 1]) for (let seed = 1; seed <= 12; seed++) {
                const z = deal(rng(seed), n, kind, ...RANGE[lv]), P = z.P;
                const at = z.where.reduce((sum, p, r) => sum + p * P ** r, 0), home = z.home.reduce((sum, p, r) => sum + p * P ** r, 0);
                must(z.par >= Math.min(RANGE[lv][0], 4) && z.par <= RANGE[lv][1], 'khunti ' + lv + ' par ' + z.par);
                must(z.where.filter((p) => p === 3).length <= 1, 'khunti: the short peg holds one ring');
                const seen = new Map([[at, 0]]), queue = [at];
                for (let q = 0; q < queue.length && !seen.has(home); q++) for (const [nx, ring, from, to] of moves(queue[q], n, P, z.cap, z.col, kind.alt)) { must(from !== to && ring >= 0 && ring < n, 'khunti move'); if (!seen.has(nx)) { seen.set(nx, seen.get(queue[q]) + 1); queue.push(nx); } }
                must(seen.get(home) === z.par, 'khunti ' + lv + ' ' + JSON.stringify(kind) + ': fewest is ' + seen.get(home) + ', shown ' + z.par);
            }
            out.khunti = 'ok';
        }
        if (defs.golokdhadha) {
            // every maze: the lamps asked for, a gate that has its key, and a round (all lamps, then the door) that exists
            const { make, LV } = defs.golokdhadha;
            for (const [lv, [W, H, loops, lamps, gated]] of Object.entries(LV)) for (const extra of [0, 2]) for (let seed = 1; seed <= 80; seed++) {
                const m = make(rng(seed), W, H, loops, lamps + extra, gated);
                must(m.lamps.length === lamps + extra && new Set(m.lamps).size === m.lamps.length, 'maze lamps ' + lv + ' ' + seed);
                must(!m.lamps.includes(0) && !m.lamps.includes(W * H - 1), 'maze: a lamp on the start or the door');
                must(m.shortest >= W + H - 2, 'maze ' + lv + ' ' + seed + ': no round, or shorter than the straight way');
                must(Boolean(gated) === (m.key >= 0) && (!m.gate || m.key >= 0), 'maze key ' + lv + ' ' + seed);
            }
            out.maze = 'ok';
        }
        if (defs['mil-khojo']) {
            // every scene and level: the number of differences promised, each on its own thing, none so close to another
            // that one tap could mean both, and all inside the picture
            const { SCENES, scene, differ, LV, HIT } = defs['mil-khojo'];
            let short7 = 0;
            for (let w = 0; w < SCENES.length; w++) for (const [lv, [count, , kinds, grow, shift]] of Object.entries(LV)) for (let seed = 1; seed <= 120; seed++) {
                const R = rng(seed * 13 + w), { items } = scene(R, w), d = differ(R, items, count, kinds, grow, shift);
                // seven on the hard level; a scene with few things far enough apart may hold six (the page says so, and the game counts what it drew)
                must((d.length === count || (count === 7 && d.length === 6)) && new Set(d.map((x) => x[0])).size === d.length, 'mil ' + w + ' ' + lv + ' ' + seed + ': ' + d.length + ' differences of ' + count);
                short7 += count === 7 && d.length === 6 ? 1 : 0;
                for (let i = 0; i < d.length; i++) for (let j = i + 1; j < d.length; j++) must(Math.hypot(items[d[i][0]].x - items[d[j][0]].x, items[d[i][0]].y - items[d[j][0]].y) >= 2 * HIT, 'mil: two differences under one finger');
            }
            must(HIT >= 17, 'mil: the tap circle is under 44px on a phone');
            // D499: the hard level is harder in number and time, and its changes stay large enough to see
            must(short7 <= 5, 'mil: the hard level drew six instead of seven ' + short7 + ' times in 480');
            must(LV.kothin[0] > LV.majhari[0] && LV.kothin[1] < LV.majhari[1] && LV.kothin[3] >= 1.3 && LV.kothin[4] >= 12, 'mil: the hard level');
            out.mil = 'ok';
        }
        if (defs['setu-bandho']) {
            // "একটা সেতু দেখাও": the answer found in the browser fits the small board kept in the file
            const { sight, answer } = defs['setu-bandho'];
            const isles = [[1, 0, 1], [4, 0, 3], [0, 2, 2], [2, 2, 6], [4, 2, 4], [2, 4, 2]], edges = sight(isles), val = answer(isles, edges);
            must(val && isles.every((p, i) => edges.reduce((sum, e, k) => (e.a === i || e.b === i ? sum + val[k] : sum), 0) === p[2]), 'setu answer');
            must(answer([[0, 0, 1], [2, 0, 2]], sight([[0, 0, 1], [2, 0, 2]])) === null, 'setu: an impossible board has no answer');
            out.setu = 'ok';
        }
        if (defs['joler-nol']) {
            const { SIZE, make, flow, turns } = defs['joler-nol'];
            for (const [lv, size] of Object.entries(SIZE)) {
                for (let seed = 1; seed <= 300; seed++) {
                    const p = make(rng(seed), size[0], size[1]);
                    const cells = size[0] * size[1];
                    must(p.pipes.length === cells && p.turn.length === cells, 'nol size');
                    // turned as made, some cell is dry; turned back by the answer, water reaches every cell and nothing leaks
                    must(flow(p, p.turn).wet < cells, 'nol ' + lv + ' ' + seed + ': starts solved');
                    const f = flow(p, Array(cells).fill(0));
                    must(f.wet === cells && f.leaks === 0, 'nol ' + lv + ' ' + seed + ': the answer does not carry water everywhere');
                    // a tree: one pipe-joint fewer than cells
                    must(p.pipes.reduce((s, m) => s + [1, 2, 4, 8].filter((b) => m & b).length, 0) === 2 * (cells - 1), 'nol tree');
                    must(turns(p, p.turn) > 0, 'nol par');
                }
            }
            out.nol = 'ok';
        }
        console.log(JSON.stringify(out));
        JS;
        $file = tempnam(sys_get_temp_dir(), 'hp-arc').'.mjs';
        file_put_contents($file, $script);
        $slugs = array_values(array_filter(['gupto-songket', 'sorao', 'joler-nol', 'tin-khunti', 'golokdhadha', 'mil-khojo', 'setu-bandho'], fn ($s) => is_file(Arcade::scriptPath($s))));
        $run = new Process(array_merge([$node, $file, resource_path('js/arcade/games')], $slugs));
        $run->setTimeout(120);
        $run->run();
        @unlink($file);
        $this->assertSame(0, $run->getExitCode(), $run->getErrorOutput().$run->getOutput());
        $out = json_decode(trim($run->getOutput()), true);
        $this->assertIsArray($out);
        if (in_array('joler-nol', $slugs, true)) {
            $this->assertSame('ok', $out['nol']);
        }
        if (in_array('sorao', $slugs, true)) {
            $this->assertSame(181440, $out['sorao reach 3']);
        }
        foreach (['tin-khunti' => 'khunti', 'golokdhadha' => 'maze', 'mil-khojo' => 'mil', 'setu-bandho' => 'setu'] as $slug => $key) {
            if (in_array($slug, $slugs, true)) {
                $this->assertSame('ok', $out[$key] ?? null, $slug);
            }
        }
    }
}
