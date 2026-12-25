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
        $this->assertSame(758, (Arcade::detail('somarthok-jor')['pool'])(''));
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
        $book = array_map('array_flip', require database_path('content/arcade/accept-bn.php'));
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
                // solved again here, independently of the stored list: a positive count is a word that is asked for,
                // a negative one a word that only counts as a বাড়তি শব্দ (verb forms, bookish words)
                $traced = ($d['solve'])($p['cells'], $side, $min, $n === 0 ? self::DAY : '2026-12-25');
                $found = array_filter($traced, fn ($c) => $c > 0);
                $bonus = array_diff_key($traced, $found);
                $this->assertSame($p['count'], count($found), $level.' '.$n);
                $this->assertGreaterThanOrEqual($few, $p['count']);
                $this->assertLessThanOrEqual($many, $p['count']);
                $sum = fn ($w) => substr(hash('fnv1a32', (string) $w), 0, 6);
                $sums = str_split($p['sums'], 6);
                sort($sums, SORT_STRING);
                $want = array_map($sum, array_keys($found));
                sort($want, SORT_STRING);
                $this->assertSame($want, $sums, 'the checksums are exactly the asked words that can be traced');
                $extra = $p['extra'] === '' ? [] : str_split($p['extra'], 6);
                sort($extra, SORT_STRING);
                $more = array_values(array_diff(array_map($sum, array_keys($bonus)), $want));
                sort($more, SORT_STRING);
                $this->assertSame($more, $extra, 'every other real word that can be traced counts as a bonus word');
                $this->assertCount(count($sums), array_unique($sums), 'no two words share a checksum');
                foreach (array_keys($traced) as $word) {
                    $this->assertGreaterThanOrEqual($min, count(WordGame::letters((string) $word)));
                }
                $this->assertLessThanOrEqual($p['total'], $p['full']);
                $this->assertGreaterThan(0, $p['full']);
                // the end reveal (the day's grid and the path's stages alike) lists exactly the asked words
                $words = json_decode(base64_decode($p['words']), true);
                sort($words);
                $all = array_map('strval', array_keys($found));
                sort($all);
                $this->assertSame($all, $words, 'the end reveal lists exactly the words that are asked for');
                foreach ($words as $word) {
                    $this->assertArrayHasKey($word, $book['target'], $word.' is a common dictionary word');
                    $this->assertArrayNotHasKey($word, $book['verbs'], $word.' is not a verb form');
                }
            }
        }
    }

    /** The play-test's gravest finding: everyday words were refused while verb forms were what the puzzle asked for. */
    /** D500: no word is "refused" in শব্দ-ছক and পাখা-শব্দ, and every word that counts scores by its length. */
    public function test_a_word_outside_the_list_costs_nothing_and_an_extra_word_scores_in_full(): void
    {
        $book = array_map('array_flip', require database_path('content/arcade/accept-bn.php'));
        // the words the second blind test tried: all count; the standard ones may be asked for
        foreach (['অশান্ত', 'ইমান', 'মানব', 'নিহত', 'রসনা', 'পিল', 'লন', 'কিবা', 'সরলা', 'ফরমাস'] as $word) {
            $this->assertArrayHasKey($word, $book['accept'], $word);
        }
        foreach (['অশান্ত', 'ইমান', 'মানব', 'নিহত', 'রসনা'] as $word) {
            $this->assertArrayHasKey($word, $book['target'], $word);
        }
        foreach (['shobdo-chhok', 'pakha-shobdo'] as $slug) {
            $js = (string) file_get_contents(Arcade::scriptPath($slug));
            $this->assertStringContainsString('আমাদের তালিকায় নেই', $js, $slug.': the word is not called wrong');
            $this->assertStringContainsString('const score = () => asked() + morePts();', $js, $slug.': an extra word scores by its length');
            foreach (['অভিধানে নেই', 'ভুল শব্দ', 'শব্দ নয়'] as $harsh) {
                $this->assertStringNotContainsString($harsh, $js, $slug);
            }
            $d = Arcade::detail($slug);
            $this->assertStringNotContainsString('১ পয়েন্ট', implode(' ', array_merge($d['how'], array_column($d['qa'], 1))), $slug.': no "one point only" for an extra word');
        }
        // পাখা-শব্দ: the rank is for the words asked for; three stars on hard no longer need every word and the +10
        $this->assertStringContainsString('asked() / total', (string) file_get_contents(Arcade::scriptPath('pakha-shobdo')));
    }

    public function test_everyday_words_count_and_verb_forms_are_never_asked_for(): void
    {
        $book = array_map('array_flip', require database_path('content/arcade/accept-bn.php'));
        foreach (['কবর', 'রব', 'কলার', 'ফলার', 'মার', 'নালা', 'পতন', 'তপন', 'নত', 'পর', 'পলতা', 'পাত', 'লব', 'দেবদেবী'] as $word) {
            $this->assertArrayHasKey($word, $book['accept'], $word.' was refused in the play-test');
            $this->assertArrayHasKey($word, $book['target'], $word);
        }
        foreach (['করব', 'করল', 'মারল', 'পারল', 'তাদের', 'মারব', 'বলছিল', 'খেলছিল', 'দেখেছিল', 'বলছি', 'দেখেছি'] as $word) {
            $this->assertArrayHasKey($word, $book['accept'], $word.' still counts when a player finds it');
            $this->assertArrayNotHasKey($word, $book['target'], $word.' is never what a player is asked to find');
        }
        foreach (['লেখি', 'কিকি', 'বাবার'] as $word) {
            $this->assertArrayNotHasKey($word, $book['accept'], $word);
        }
        // the list itself: plain Bengali words in NFC, no place or person names, and nothing asked for is a verb form
        foreach ($book['accept'] as $word => $x) {
            $word = (string) $word;
            $this->assertSame($word, \Normalizer::normalize($word, \Normalizer::FORM_C));
            $this->assertMatchesRegularExpression('/^[\x{0981}-\x{0983}\x{0985}-\x{09B9}\x{09BC}\x{09BE}-\x{09CE}\x{09D7}\x{09DC}-\x{09DF}]+$/u', $word);
        }
        $this->assertSame([], array_keys(array_intersect_key($book['target'], $book['verbs'])));
        $this->assertSame([], array_keys(array_intersect_key($book['accept'], $book['names'])));
        $this->assertSame([], array_keys(array_diff_key($book['target'], $book['accept'])), 'what is asked for is accepted');
        $this->assertGreaterThan(4000, count($book['target']));
        $this->assertGreaterThan(10000, count($book['accept']));

        // পাখা-শব্দ and শব্দ-ছক, thirty days at every level: at most a fifth of what is asked may be verb forms (it is none)
        $fan = Arcade::detail('pakha-shobdo');
        $grid = Arcade::detail('shobdo-chhok');
        foreach (self::LEVELS as $level) {
            for ($i = 0; $i < 30; $i++) {
                $day = Carbon::parse('2027-01-01')->addDays($i)->toDateString();
                $f = ($fan['day'])($day, $level);
                $this->assertGreaterThanOrEqual(8, count($f['list']), $day.' '.$level);
                foreach ([$f['list'], json_decode(base64_decode(($grid['data'])($day, $level)['words']), true)] as $asked) {
                    $verbs = array_filter($asked, fn ($w) => isset($book['verbs'][$w]));
                    $this->assertLessThanOrEqual(count($asked) / 5, count($verbs), $day.' '.$level.': '.implode(' ', $verbs));
                    $this->assertSame([], array_values(array_filter($asked, fn ($w) => ! isset($book['target'][$w]))), $day.' '.$level);
                }
            }
        }
    }

    public function test_the_fan_of_the_day_is_built_from_one_word_and_never_changes(): void
    {
        $d = Arcade::detail('pakha-shobdo');
        $book = array_map('array_flip', require database_path('content/arcade/accept-bn.php'));
        foreach (self::LEVELS as $level) {
            $day = ($d['day'])(self::DAY, $level);
            $this->assertSame($day, ($d['day'])(self::DAY, $level));
            $tiles = array_values(array_filter([...$day['tiles'], $day['centre']]));      // the centre letter is told apart
            $this->assertCount(['sohoj' => 5, 'majhari' => 6, 'kothin' => 7][$level], $tiles);
            $this->assertCount(count($tiles), array_unique($tiles));
            $made = fn (string $w): bool => array_diff(WordGame::letters($w), $tiles) === [];
            $root = false;
            foreach ($day['list'] as $word) {
                $this->assertTrue($made($word), $word.' can be made from the fan');
                $this->assertArrayHasKey($word, $book['target']);
                $letters = WordGame::letters($word);
                $this->assertGreaterThanOrEqual($day['min'], count($letters));
                if ($day['centre'] !== null) {
                    $this->assertContains($day['centre'], $letters, $word.' uses the centre letter');
                }
                $root = $root || substr(hash('fnv1a32', $word), 0, 6) === $day['root'];
            }
            $this->assertTrue($root, 'the word the fan was built from is one of the answers');
            $this->assertSame(count($day['list']), $day['count']);
            $this->assertLessThanOrEqual($day['total'], $day['full']);
            $this->assertGreaterThanOrEqual(365, ($d['pool'])($level), $level);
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
                $this->assertSame($level === 'kothin' ? 3 : 0, $synonymRooms, $level);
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

    /** D496: the hard board has two rooms whose words look alike and mean different things, and still one answer only. */
    public function test_the_hard_four_rooms_board_has_look_alike_rooms(): void
    {
        $d = Arcade::detail('char-ghor');
        $rooms = ($d['rooms'])();
        foreach ($d['kin'] as [$a, $b, $la, $lb]) {
            $this->assertArrayHasKey($a, $rooms);
            $this->assertArrayHasKey($b, $rooms);
            $this->assertFalse(in_array($b, $rooms[$a]['clash'], true) || in_array($a, $rooms[$b]['clash'], true), $a.' and '.$b.' may share a board');
            $this->assertSame([], array_values(array_intersect($rooms[$a]['words'], $rooms[$b]['words'])), 'no word is in both');
            $this->assertGreaterThanOrEqual(2, count(array_intersect($la, $rooms[$a]['words'])), $a);
            $this->assertGreaterThanOrEqual(2, count(array_intersect($lb, $rooms[$b]['words'])), $b);
        }
        $pairs = array_map(fn ($k) => $k[0].$k[1], $d['kin']);
        for ($i = 0; $i < 60; $i++) {
            [$puzzle, , $keys, $shown] = ($d['make'])(crc32('kin'.$i), 'kothin');
            $this->assertNotNull($puzzle);
            $this->assertTrue(($d['sound'])($keys, $shown), 'one answer only');
            $at = array_search($keys[0].$keys[1], $pairs, true);
            $this->assertNotFalse($at, 'the first two rooms are a look-alike pair');
            $this->assertGreaterThanOrEqual(2, count(array_intersect($d['kin'][$at][2], $shown[$keys[0]])));
            $this->assertGreaterThanOrEqual(2, count(array_intersect($d['kin'][$at][3], $shown[$keys[1]])));
            $this->assertCount(3, array_filter($keys, fn ($k) => str_starts_with((string) $k, '=')), 'three synonym rooms, one room of things to know');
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
                // with two spellings on the tile the wrong one is the commonest mistake, the first of the list
                $this->assertSame($right[$word][1][0], $wrong[0]);
                if ($level === 'sohoj') {
                    // what the level note says (D496: it used to promise "no conjuncts" and show স্রোত, কষ্ট)
                    $n = count(WordGame::letters($word));
                    $this->assertTrue($n <= 2 || ($n === 3 && ! str_contains($word, "\u{09CD}")), $word);
                }
            }
        }
        $this->assertStringContainsString('যুক্তাক্ষর থাকতে পারে', $d['levels']['sohoj']);
        $this->assertStringContainsString("const MARKS = [8, 16, 24]", (string) file_get_contents(resource_path('js/arcade/games/banan-dour.js')), 'three stars within a person\'s reach');
        $this->assertStringContainsString('২৪টায় তিনটে', implode(' ', $d['how']));

        // সমার্থক-জোড়: the two loose pairs of the play-test are not dealt
        foreach ((Arcade::detail('somarthok-jor')['pairs'])() as $rows) {
            foreach ($rows as [$a, $b]) {
                $this->assertNotContains([$a, $b], [['শরীর', 'অঙ্গ'], ['খুব', 'ভীষণ']]);
            }
        }
    }

    /** D496: the easy word search has false trails too, and every listed word can still be laid once. */
    public function test_the_easy_word_search_can_be_laid_with_false_trails(): void
    {
        $d = Arcade::detail('shobdo-khoj');
        $sets = array_merge([($d['data'])(self::DAY, 'sohoj')], ($d['stages'])('sohoj'));
        $js = 'let g; globalThis.hpArcade = { mount: (s, d) => { g = d; } };'
            .'await import('.json_encode('file://'.resource_path('js/arcade/games/shobdo-khoj.js')).');'
            .'const clusters = (w) => String(w).normalize("NFC").match(/[\u0995-\u09B9\u09CE\u09DC-\u09DF]\u09BC?(?:\u09CD[\u0995-\u09B9\u09CE\u09DC-\u09DF]\u09BC?)*[\u09BE-\u09CC\u09D7]*[\u0981-\u0983]*|[\u0985-\u0994][\u0981-\u0983]*|[\s\S]/gu) || [];'
            .'const rng = (seed) => { let a = seed >>> 0 || 1; const next = () => { a |= 0; a = (a + 0x6D2B79F5) | 0; let x = Math.imul(a ^ (a >>> 15), 1 | a); x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x; return ((x ^ (x >>> 14)) >>> 0) / 4294967296; }; next.int = (n) => Math.floor(next() * n); return next; };'
            .'let short = 0, own = 0, free = 0; '.json_encode($sets, JSON_UNESCAPED_UNICODE).'.forEach((set, i) => { const m = g.layout(set.words, set.side, [[0, 1], [1, 0]], rng(977 + i * 131), .5, clusters);'
            .' if (!m || m.placed.length < set.words.length) { short++; return; } const used = new Set(m.placed.flatMap((p) => p.cells)), letters = new Set(set.words.flatMap(clusters));'
            .' m.grid.forEach((c, k) => { if (!used.has(k)) { free++; if (letters.has(c)) own++; } }); }); console.log(JSON.stringify({ short, own, free }));';
        $run = new \Symfony\Component\Process\Process(['node', '--input-type=module', '-e', $js]);
        $run->run();
        $this->assertTrue($run->isSuccessful(), $run->getErrorOutput());
        $got = json_decode($run->getOutput(), true);
        $this->assertSame(0, $got['short'], 'every listed word is laid, once');
        $this->assertGreaterThan($got['free'] * .4, $got['own'], 'near half the filler cells carry a letter of the words: false trails');
        $this->assertStringContainsString('decoys: .5', (string) file_get_contents(resource_path('js/arcade/games/shobdo-khoj.js')));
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
