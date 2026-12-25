<?php

namespace Tests\Feature;

use App\Support\Akshorjal;
use App\Support\Arcade;
use App\Support\WordGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D494: the seven word games of the শব্দের খেলা shelf (group wordA): এলোমেলো, শব্দ-ছক, চার-ঘর, বানান দৌড়, সমার্থক-জোড়,
 * কার বসাও, শব্দ-খোঁজ. Their pages, their detail files, and above all what the server deals them: real words only,
 * one right answer only.
 */
class ArcadeWordATest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = ['elomelo', 'shobdo-chhok', 'char-ghor', 'banan-dour', 'somarthok-jor', 'kar-boshao', 'shobdo-khoj'];

    private const LEVELS = ['sohoj', 'majhari', 'kothin'];

    private const DAY = '2026-12-28';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse(self::DAY.' 10:00:00', 'Asia/Kolkata'));
        Cache::flush();
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function game(string $slug): array
    {
        $g = Arcade::all()[$slug];
        $this->assertNotNull($g, $slug);

        return $g;
    }

    /** every word the site knows, for "is this a real word?" */
    private function real(): array
    {
        static $real = null;
        if ($real === null) {
            $real = array_fill_keys(array_keys(Akshorjal::dictionary('2026-12-25')), true);
            foreach (require database_path('content/arcade/words-bn.php') as $rows) {
                foreach ($rows as $r) {
                    $real[\Normalizer::normalize($r[0], \Normalizer::FORM_C)] = true;
                }
            }
        }

        return $real;
    }

    private function wordsBn(): array
    {
        $out = [];
        foreach (require database_path('content/arcade/words-bn.php') as $level => $rows) {
            foreach ($rows as $r) {
                $out[\Normalizer::normalize($r[0], \Normalizer::FORM_C)] = $level;
            }
        }

        return $out;
    }

    private function assertClean(string $text, string $where): void
    {
        $this->assertSame(\Normalizer::normalize($text, \Normalizer::FORM_C), $text, $where.': NFC');
        $this->assertDoesNotMatchRegularExpression('/[\x{200B}-\x{200D}\x{FEFF}]/u', $text, $where.': no hidden joiners');
    }

    public function test_every_ready_game_has_its_page_with_the_how_to_text(): void
    {
        foreach (self::SLUGS as $slug) {
            $g = $this->game($slug);
            if (! $g['ready']) {
                $this->get('/khela/'.$slug.'/')->assertNotFound();

                continue;
            }
            $r = $this->get('/khela/'.$slug.'/');
            $r->assertOk();
            $r->assertSee($g['how'][0]);
            $r->assertSee($g['bn']);
            $this->assertFileExists(resource_path('js/arcade/games/'.$slug.'.js'));
        }
    }

    public function test_the_detail_files_are_complete_and_say_what_each_level_changes(): void
    {
        foreach (self::SLUGS as $slug) {
            $d = Arcade::detail($slug);
            foreach (['ready', 'fun', 'since', 'how', 'qa', 'score', 'pool'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.': '.$key);
            }
            $this->assertNull($d['fun'], $slug.': the play-tester sets the mark, not the author');
            $this->assertGreaterThanOrEqual(3, count($d['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug);
            foreach ($d['qa'] as $qa) {
                $this->assertCount(2, $qa, $slug);
            }
            $this->assertSame('high', $d['score']['dir'], $slug);
            foreach (array_merge($d['how'], $d['levels'] ?? [], array_merge(...$d['qa'])) as $text) {
                $this->assertClean($text, $slug);
                $this->assertDoesNotMatchRegularExpression('/[\[\]{}]|TODO|—/u', $text, $slug.': no placeholder, no long dash');
            }
            if ($slug === 'somarthok-jor') {
                $this->assertArrayNotHasKey('levels', $d, 'one pool, no levels: only the middle group alone would have 300 pairs');

                continue;
            }
            $this->assertSame(self::LEVELS, array_keys($d['levels']), $slug);
            $this->assertCount(3, array_unique($d['levels']), $slug.': each level says something different');
        }
    }

    /** PLAN 2 (D3): 300 items a level for an endless game; the daily ones are generated or have a year of days. */
    public function test_the_pools_are_big_enough(): void
    {
        foreach (['elomelo', 'banan-dour', 'kar-boshao'] as $slug) {
            foreach (self::LEVELS as $level) {
                $this->assertGreaterThanOrEqual(300, (Arcade::detail($slug)['pool'])($level), $slug.' '.$level);
            }
        }
        $this->assertSame(760, (Arcade::detail('somarthok-jor')['pool'])(''));
        foreach (self::LEVELS as $level) {
            $this->assertGreaterThanOrEqual(365, (Arcade::detail('shobdo-chhok')['pool'])($level), 'a year of day-words');
            $this->assertGreaterThanOrEqual(180, (Arcade::detail('shobdo-khoj')['days'])($level), 'a word of the word search rests half a year');
        }
        $this->assertSame('generated', Arcade::detail('char-ghor')['pool']);
        $this->assertSame('generated', Arcade::detail('shobdo-khoj')['pool']);
    }

    public function test_elomelo_deals_real_words_with_every_other_answer_and_a_safe_spare_letter(): void
    {
        $d = Arcade::detail('elomelo');
        $known = $this->wordsBn();
        $real = $this->real();
        $sorted = function (string $w): array {
            $t = WordGame::letters($w);
            sort($t);

            return $t;
        };
        foreach (self::LEVELS as $level) {
            $rows = ($d['data'])(self::DAY, $level)['words'];
            $this->assertCount(150, $rows, $level);
            $this->assertCount(150, array_unique(array_column($rows, 0)), $level.': no word twice in a day');
            foreach ($rows as $row) {
                [$word, $spare] = $row;
                $this->assertClean($word, 'elomelo');
                $this->assertSame($level, $known[$word] ?? null, $word.' comes from the checked list of its level');
                $tiles = WordGame::letters($word);
                $this->assertGreaterThanOrEqual(3, count($tiles), $word);
                foreach ($row[2] ?? [] as $alt) {
                    $this->assertArrayHasKey($alt, $real, $alt.' is a real word');
                    $this->assertSame($sorted($word), $sorted($alt), $alt.' is spelt with the same letters');
                }
                if ($spare !== '') {
                    $this->assertNotContains($spare, $tiles, $word);
                    // with the spare letter in place of any one letter, no real word may come out
                    foreach (array_keys($tiles) as $drop) {
                        $with = $tiles;
                        $with[$drop] = $spare;
                        sort($with);
                        foreach (array_keys($real) as $other) {
                            if (mb_strlen($other) <= mb_strlen($word) + 6 && $sorted($other) === $with) {
                                $this->fail($word.' + '.$spare.' also spells '.$other);
                            }
                        }
                    }
                }
            }
            // tomorrow's slice shares nothing with today's
            $next = array_column(($d['data'])('2026-12-29', $level)['words'], 0);
            $this->assertSame([], array_values(array_intersect($next, array_column($rows, 0))), $level);
        }
    }

    public function test_every_word_grid_is_solved_before_it_is_dealt(): void
    {
        $d = Arcade::detail('shobdo-chhok');
        $real = $this->real();
        $bounds = ['sohoj' => [5, 14, 3, 2], 'majhari' => [9, 24, 4, 2], 'kothin' => [6, 20, 4, 3]];
        foreach (self::LEVELS as $level) {
            [$few, $many, $side, $min] = $bounds[$level];
            $stages = ($d['stages'])($level);
            $this->assertCount(60, $stages, $level);
            $this->assertCount(60, array_unique(array_map(fn ($p) => implode('', $p['cells']), $stages)), $level.': sixty different grids');
            $day = ($d['data'])(self::DAY, $level);
            $this->assertSame($day, ($d['data'])(self::DAY, $level), 'the day\'s grid never changes');
            foreach (array_merge([$day], array_slice($stages, 0, 25)) as $n => $p) {
                $this->assertNotNull($p, $level.' '.$n);
                $this->assertCount($side * $side, $p['cells']);
                foreach ($p['cells'] as $cell) {
                    $this->assertSame([$cell], WordGame::letters($cell), 'a cell is one whole অক্ষর: '.$cell);
                }
                // solved again here, independently of the stored list
                $found = ($d['solve'])($p['cells'], $side, $min, $n === 0 ? self::DAY : '2026-12-25');
                $this->assertSame($p['count'], count($found), $level.' '.$n);
                $this->assertGreaterThanOrEqual($few, $p['count']);
                $this->assertLessThanOrEqual($many, $p['count']);
                $sums = str_split($p['sums'], 6);
                sort($sums, SORT_STRING);
                $want = array_map(fn ($w) => substr(hash('fnv1a32', (string) $w), 0, 6), array_keys($found));
                sort($want, SORT_STRING);
                $this->assertSame($want, $sums, 'the checksums are exactly the words that can be traced');
                $this->assertCount(count($sums), array_unique($sums), 'no two words share a checksum');
                foreach (array_keys($found) as $word) {
                    $this->assertGreaterThanOrEqual($min, count(WordGame::letters((string) $word)));
                }
                $this->assertLessThanOrEqual($p['total'], $p['full']);
                $this->assertGreaterThan(0, $p['full']);
                if ($n === 0) {
                    $words = json_decode(base64_decode($p['words']), true);
                    sort($words);
                    $all = array_map('strval', array_keys($found));
                    sort($all);
                    $this->assertSame($all, $words, 'the end reveal lists exactly the words that can be traced');
                    foreach ($words as $word) {
                        $this->assertTrue(isset($real[$word]) || isset(Akshorjal::dictionary(self::DAY)[$word]), $word.' is a real word');
                    }
                } else {
                    $this->assertArrayNotHasKey('words', $p, 'a stage does not carry its words');
                }
            }
        }
    }

    public function test_every_four_rooms_board_has_one_answer_only(): void
    {
        $d = Arcade::detail('char-ghor');
        $rooms = ($d['rooms'])();
        $this->assertGreaterThanOrEqual(50, count($rooms));

        // the rooms hold only words of the checked lists
        $kinds = [];
        foreach ((require database_path('content/arcade/odd-one-out.php'))['bn'] as $rows) {
            foreach ($rows as [$items]) {
                foreach ($items as $w) {
                    $kinds[\Normalizer::normalize($w, \Normalizer::FORM_C)] = true;
                }
            }
        }
        $same = [];
        foreach (require database_path('content/arcade/synonyms-bn.php') as $rows) {
            foreach ($rows as [$head, $other]) {
                $same[\Normalizer::normalize($head, \Normalizer::FORM_C)][\Normalizer::normalize($other, \Normalizer::FORM_C)] = true;
            }
        }
        foreach ($rooms as $key => $room) {
            $this->assertGreaterThanOrEqual(4, count($room['words']), $key);
            $this->assertCount(count($room['words']), array_unique($room['words']), $key);
            foreach ($room['words'] as $w) {
                $this->assertClean($w, $key);
                $this->assertLessThanOrEqual(5, count(WordGame::letters($w)), $w.' fits a tile');
                if (str_starts_with((string) $key, '=')) {
                    $this->assertArrayHasKey($w, $same[mb_substr((string) $key, 1)] ?? [], $w.' is a listed synonym of '.$key);
                } else {
                    $this->assertArrayHasKey($w, $kinds, $w.' is in the checked kinds');
                }
            }
            foreach ($room['clash'] as $other) {
                $this->assertArrayHasKey($other, $rooms, $key.' clashes with a room that exists');
            }
        }
        // a word that is in two rooms: those rooms must be marked as clashing (so they never meet)
        $in = [];
        foreach ($rooms as $key => $room) {
            foreach ($room['words'] as $w) {
                $in[$w][] = $key;
            }
        }
        foreach ($in as $w => $keys) {
            for ($i = 0; $i < count($keys); $i++) {
                for ($j = $i + 1; $j < count($keys); $j++) {
                    $this->assertTrue(in_array($keys[$j], $rooms[$keys[$i]]['clash'], true) || in_array($keys[$i], $rooms[$keys[$j]]['clash'], true), $w.' is in '.$keys[$i].' and '.$keys[$j]);
                }
            }
        }
        // the pairs that would let a word sit in two rooms are kept apart
        foreach ([['phol', 'gachh'], ['phol', 'sobji'], ['jela', 'nodi'], ['groho', 'bar'], ['poshu', '=হাতি'], ['phul', '=পদ্ম'], ['dhatu', '=সোনা'], ['groho', '=সূর্য']] as [$a, $b]) {
            $this->assertTrue(in_array($b, $rooms[$a]['clash'], true) || in_array($a, $rooms[$b]['clash'], true), $a.' and '.$b.' never share a board');
        }

        foreach (self::LEVELS as $level) {
            $seen = [];
            for ($seed = 1; $seed <= 200; $seed++) {
                [$puzzle, $signature, $keys, $shown] = ($d['make'])($seed * 7919, $level);
                $this->assertNotNull($puzzle, $level.' '.$seed);
                $this->assertTrue(($d['sound'])($keys, $shown), $level.' '.$seed.': one answer only');
                $words = array_merge(...array_column($puzzle['rooms'], 1));
                $this->assertCount(16, array_unique($words));
                // checked again here, without the generator's own check: no word of the board is a member of another of its rooms
                foreach ($keys as $a) {
                    foreach ($keys as $b) {
                        if ($a !== $b) {
                            $this->assertSame([], array_values(array_intersect($shown[$a], $rooms[$b]['words'])), $level.' '.$seed);
                            $this->assertNotContains($b, $rooms[$a]['clash'], $level.' '.$seed);
                        }
                    }
                }
                $this->assertSame($level === 'sohoj', $puzzle['named']);
                $synonymRooms = count(array_filter($keys, fn ($k) => str_starts_with((string) $k, '=')));
                $this->assertSame($level === 'kothin' ? 2 : 0, $synonymRooms, $level);
                if ($level === 'sohoj') {
                    foreach ($keys as $k) {
                        $this->assertSame(1, $rooms[$k]['tier']);
                    }
                }
                $seen[$signature] = true;
            }
            $this->assertGreaterThan(190, count($seen), $level.': the boards differ');
            $stages = ($d['stages'])($level);
            $this->assertCount(60, $stages);
            $this->assertCount(60, array_unique(array_map('json_encode', $stages)), $level.': sixty different stages');
            $day = ($d['data'])(self::DAY, $level);
            $this->assertSame($day, ($d['data'])(self::DAY, $level), 'the day\'s board never changes');
            $this->assertCount(4, json_decode(base64_decode($day['pack']), true));
        }
    }

    public function test_the_spelling_sprint_deals_one_right_spelling_among_wrong_ones(): void
    {
        $d = Arcade::detail('banan-dour');
        $list = require database_path('content/arcade/misspellings-bn.php');
        foreach (self::LEVELS as $level) {
            $right = array_column($list[$level], null, 0);
            $rows = ($d['data'])(self::DAY, $level)['words'];
            $this->assertCount(90, $rows);
            $this->assertCount(90, array_unique(array_column($rows, 0)), $level.': no word twice in a day');
            foreach ($rows as [$word, $wrong, $note]) {
                $this->assertArrayHasKey($word, $right, $word.' is in the checked spelling list of its level');
                $this->assertCount(3, $wrong);
                $this->assertNotContains($word, $wrong);
                $this->assertSame([], array_values(array_diff($wrong, $right[$word][1])), 'only the listed mistakes');
                $this->assertNotSame('', trim($note));
            }
        }
    }

    public function test_synonym_pairs_of_one_family_carry_one_number(): void
    {
        $d = Arcade::detail('somarthok-jor');
        $pairs = ($d['pairs'])();
        $family = [];
        foreach ($pairs as $rows) {
            foreach ($rows as [$a, $b, $f]) {
                $this->assertClean($a.$b, 'somarthok-jor');
                $this->assertNotSame($a, $b);
                foreach ([$a, $b] as $w) {
                    $this->assertSame($f, $family[$w] ??= $f, $w.' belongs to one family');
                }
            }
        }
        $data = ($d['data'])(self::DAY, '');
        $this->assertSame([40, 100, 70], [count($data['s']), count($data['m']), count($data['k'])]);
        foreach ($data as $rows) {
            foreach ($rows as [$a, $b, $f]) {
                $this->assertSame($f, $family[$a]);
                $this->assertSame($f, $family[$b]);
            }
        }
        // the plan of a run: a board of six pairs can always be filled from six different families
        $this->assertGreaterThanOrEqual(30, count(array_unique(array_column($data['m'], 2))));
        $this->assertGreaterThanOrEqual(20, count(array_unique(array_column($data['k'], 2))));
    }

    public function test_a_wrong_vowel_sign_never_spells_a_real_word(): void
    {
        $d = Arcade::detail('kar-boshao');
        $real = $this->real();
        $known = $this->wordsBn();
        foreach (require database_path('content/arcade/misspellings-bn.php') as $rows) {
            foreach ($rows as [$right]) {
                $real[\Normalizer::normalize($right, \Normalizer::FORM_C)] = true;
            }
        }
        $twins = ['িী', 'ীি', 'ুূ', 'ূু', 'াে', 'ো', 'াো', 'োা', 'িে', 'েি', 'ুো', 'োু', 'েৈ', 'ৈে', 'োৌ', 'ৌো'];
        $mistakes = [];
        foreach (require database_path('content/arcade/misspellings-bn.php') as $rows) {
            foreach ($rows as [, $wrong]) {
                foreach ($wrong as $w) {
                    $mistakes[\Normalizer::normalize($w, \Normalizer::FORM_C)] = true;
                }
            }
        }
        foreach (self::LEVELS as $level) {
            $rows = ($d['rows'])($level);
            $this->assertGreaterThanOrEqual(300, count($rows));
            foreach ($rows as [$word, $spots]) {
                $this->assertSame($level, $known[$word] ?? null, $word);
                $tiles = WordGame::letters($word);
                $this->assertGreaterThanOrEqual(3, count($tiles), $word);
                foreach ($spots as [$at, $wrong]) {
                    $this->assertSame(1, preg_match_all('/[\x{09BE}-\x{09CC}]/u', $tiles[$at], $m), $word.': one sign on that letter');
                    $has = $m[0][0];
                    $this->assertGreaterThanOrEqual(4, mb_strlen($wrong), $word);
                    foreach (mb_str_split($wrong) as $k) {
                        $this->assertNotSame($has, $k);
                        $made = $tiles;
                        $made[$at] = str_replace($has, $k, $tiles[$at]);
                        $spelt = implode('', $made);
                        $this->assertSame([$made[$at]], WordGame::letters($made[$at]), 'the choice is still one whole অক্ষর');
                        $this->assertArrayNotHasKey($spelt, $real, $word.' with '.$k.' spells the real word '.$spelt);
                        if (in_array($has.$k, $twins, true)) {
                            $this->assertArrayHasKey($spelt, $mistakes, $spelt.': a sign that may be a second accepted form is offered only as a listed mistake');
                        }
                    }
                }
            }
            $this->assertCount(120, ($d['data'])(self::DAY, $level)['words']);
        }
    }

    public function test_the_word_search_gets_words_that_can_be_hidden_once_each(): void
    {
        $d = Arcade::detail('shobdo-khoj');
        $known = $this->wordsBn();
        $rules = ['sohoj' => [5, 5], 'majhari' => [6, 6], 'kothin' => [7, 7]];
        $inside = function (array $a, array $b): bool {
            foreach ([$a, array_reverse($a)] as $x) {
                for ($i = 0; $i + count($x) <= count($b); $i++) {
                    if (array_slice($b, $i, count($x)) === $x) {
                        return true;
                    }
                }
            }

            return false;
        };
        foreach (self::LEVELS as $level) {
            [$n, $side] = $rules[$level];
            $sets = array_merge([($d['data'])(self::DAY, $level)], ($d['stages'])($level));
            $this->assertCount(61, $sets);
            foreach ($sets as $set) {
                $this->assertSame($side, $set['side']);
                $this->assertGreaterThanOrEqual($n - 2, count($set['words']), $level);
                $this->assertLessThanOrEqual($n, count($set['words']));
                $this->assertCount(count($set['words']), array_unique($set['words']));
                foreach ($set['words'] as $w) {
                    $this->assertArrayHasKey($w, $known, $w.' is in the checked list');
                    $tiles = WordGame::letters($w);
                    $this->assertLessThanOrEqual($side, count($tiles), $w.' fits the grid');
                    $this->assertNotSame($tiles, array_reverse($tiles), $w.' reads the same both ways: it would stand twice');
                    foreach ($set['words'] as $other) {
                        if ($other !== $w) {
                            $this->assertFalse($inside($tiles, WordGame::letters($other)), $w.' sits inside '.$other);
                        }
                    }
                }
            }
            // no word comes back before the list has gone round
            $days = ($d['days'])($level);
            $seen = [];
            for ($i = 0; $i < $days; $i++) {
                foreach (($d['data'])(Carbon::parse('2026-12-25')->addDays($i)->toDateString(), $level)['words'] as $w) {
                    $this->assertArrayNotHasKey($w, $seen, $w.' came back after '.$i.' days');
                    $seen[$w] = true;
                }
            }
        }
    }

    /** The JS files keep to the contract: the shell's helpers only, the same letter splitter, no loose timers. */
    public function test_the_game_files_keep_to_the_contract(): void
    {
        foreach (self::SLUGS as $slug) {
            $js = file_get_contents(resource_path('js/arcade/games/'.$slug.'.js'));
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", $js);
            foreach (['setInterval(', 'requestAnimationFrame(', 'addEventListener(', 'fetch(', 'localStorage', 'Intl.Segmenter', '.split(\'\')'] as $banned) {
                $this->assertStringNotContainsString($banned, $js, $slug.': '.$banned.' (use the shell\'s ctx)');
            }
            if (! in_array($slug, ['banan-dour', 'somarthok-jor', 'char-ghor'], true)) {
                $this->assertStringContainsString('ctx.clusters', $js, $slug.': letters are split with the shell\'s splitter');
            }
            $this->assertStringContainsString('ctx.finish(', $js);
            $this->assertStringContainsString('ctx.announce(', $js);
            $this->assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{6}/', preg_replace('/#(7CCBEE|EFC08D|F08D90|E39A6A|2DAAE2|FBEBD8|DDF1FA|CB1B32)/', '', $js), $slug.': logo palette only');
        }
    }
}
