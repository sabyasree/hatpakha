<?php

namespace Tests\Feature;

use App\Support\Arcade;
use App\Support\ArcadeDeal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D494: the English shelf of the খেলাঘর: Five Tries, Letter Fan, Anagram Sprint, Bangla–English Match, Word Ladder,
 * Missing Vowels, Word Chain, Odd Word Out, Type Sprint. Their pages, their detail files, what the server deals them,
 * and the two lists made for them (ladders, phrases).
 */
class ArcadeEnglishTest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = ['five-tries', 'letter-fan', 'anagram-sprint', 'bangla-english-match', 'word-ladder', 'missing-vowels', 'word-chain', 'odd-word-out', 'type-sprint'];

    private const LEVELS = ['sohoj', 'majhari', 'kothin'];

    /** The games with three levels; the other three climb by themselves in one run. */
    private const LEVELLED = ['five-tries', 'letter-fan', 'anagram-sprint', 'word-ladder', 'missing-vowels', 'odd-word-out'];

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

    private function words(): array
    {
        return require database_path('content/arcade/words-en.php');
    }

    private function unpack(string $packed): string
    {
        return strrev((string) base64_decode($packed, true));
    }

    /** Every word of words-en.php of one length, as a set. */
    private function book(int $len): array
    {
        return array_flip(array_filter(array_merge(...array_values($this->words())), fn ($w) => strlen($w) === $len));
    }

    /** The fewest one-letter steps from one word to another inside a set of words; null when there is no way. */
    private function steps(string $from, string $to, array $book): ?int
    {
        $dist = [$from => 0];
        $queue = [$from];
        for ($i = 0; $i < count($queue); $i++) {
            $w = $queue[$i];
            if ($w === $to) {
                return $dist[$w];
            }
            for ($p = 0; $p < strlen($w); $p++) {
                foreach (range('a', 'z') as $c) {
                    $v = $w;
                    $v[$p] = $c;
                    if (! isset($dist[$v]) && isset($book[$v])) {
                        $dist[$v] = $dist[$w] + 1;
                        $queue[] = $v;
                    }
                }
            }
        }

        return null;
    }

    public function test_every_english_game_has_its_page_in_english_with_how_to_play(): void
    {
        foreach (self::SLUGS as $slug) {
            $g = Arcade::all()[$slug];
            if (! $g['ready']) {
                $this->get('/khela/'.$slug.'/')->assertNotFound();

                continue;
            }
            $r = $this->get('/khela/'.$slug.'/');
            $r->assertOk();
            $r->assertSee($g['how'][0], true);
            $r->assertSee('lang="en"', false);
            $r->assertSee($g['en'], true);
            $this->assertSame('en', Arcade::pageLang($g), $slug);
        }
        $this->assertGreaterThanOrEqual(1, count(array_filter(self::SLUGS, fn ($s) => Arcade::all()[$s]['ready'])));
    }

    public function test_detail_files_are_complete_and_in_plain_english(): void
    {
        foreach (self::SLUGS as $slug) {
            $d = Arcade::detail($slug);
            foreach (['ready', 'fun', 'since', 'how', 'qa', 'score', 'pool', 'data'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.': '.$key);
            }
            $this->assertNull($d['fun'], $slug.': the play-tester sets the mark, not the author');
            $this->assertGreaterThanOrEqual(4, count($d['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug);
            $this->assertLessThanOrEqual(4, count($d['qa']), $slug);
            $this->assertSame(in_array($slug, self::LEVELLED, true) ? self::LEVELS : [], array_keys($d['levels'] ?? []), $slug.': levels');
            foreach ($d['levels'] ?? [] as $level => $note) {
                $this->assertGreaterThan(30, strlen($note), $slug.' '.$level.': say what is different');
            }
            $this->assertCount(count(array_unique($d['levels'] ?? [])), $d['levels'] ?? [], $slug.': each level says something different');
            // English pages: no Bengali letters in the texts a player reads
            $texts = array_merge($d['how'], array_merge(...$d['qa']), array_values($d['levels'] ?? []));
            foreach ($texts as $text) {
                $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $text, $slug.': '.$text);
                $this->assertDoesNotMatchRegularExpression('/\b(colour|favour|neighbour|centre|practise)\b/i', $text, $slug.': US spelling: '.$text);
            }
            $this->assertContains($d['score']['dir'], ['high', 'low'], $slug);
            $this->assertSame('high', $d['score']['dir'], $slug);
            $this->assertGreaterThan(0, $d['score']['max'], $slug);
            // the file's own script is there and offers what the detail file promises
            $js = (string) file_get_contents(Arcade::scriptPath($slug));
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", $js);
            $this->assertStringNotContainsString('setInterval', $js, $slug.': timers go through ctx');
            $this->assertStringNotContainsString('requestAnimationFrame', $js, $slug.': loops go through ctx');
            $this->assertStringNotContainsString('localStorage', $js, $slug.': notes go through ctx.store');
        }
    }

    public function test_pools_are_big_enough_and_the_days_data_is_small(): void
    {
        foreach (self::SLUGS as $slug) {
            $g = Arcade::all()[$slug];
            $levels = Arcade::levels($g);
            foreach ($levels as $level) {
                if ($g['pool'] !== 'generated') {
                    $n = (int) ($g['pool'])($level === '' ? 'sohoj' : $level);
                    $this->assertGreaterThanOrEqual($g['kind'] === 'daily' ? ArcadeDeal::MIN_DAILY_DAYS : ArcadeDeal::MIN_ENDLESS_ITEMS, $n, $slug.' '.$level);
                }
            }
            $data = [];
            foreach ($levels as $level) {
                $data[$level] = ($g['data'])(self::DAY, $level);
                $this->assertIsArray($data[$level], $slug);
                $this->assertSame($data[$level], ($g['data'])(self::DAY, $level), $slug.' '.$level.': a day\'s data never changes');
            }
            // PLAN 5 (3): nothing over 30 KB gzipped reaches a phone
            $this->assertLessThan(30 * 1024, strlen(gzencode(json_encode($data, JSON_UNESCAPED_UNICODE), 6)), $slug.': the day\'s data is too big');
        }
    }

    public function test_five_tries_deals_a_real_answer_and_packs_the_whole_guess_list(): void
    {
        $five = require database_path('content/arcade/five-letter-en.php');
        $g = Arcade::all()['five-tries'];
        $seen = [];
        foreach (self::LEVELS as $level) {
            $d = ($g['data'])(self::DAY, $level);
            $answer = $this->unpack($d['w']);
            $this->assertContains($answer, $five['answers'], $level);
            $seen[] = $answer;
            $this->assertSame(count($five['allowed']), $d['n']);
        }
        $this->assertCount(3, array_unique($seen), 'the three levels have three different words on a day');
        $this->assertNotSame($seen[0], $this->unpack(($g['data'])('2026-12-29', 'sohoj')['w']), 'the next day has another word');

        // unpack the guess list the way the game does and compare it with the file, word for word
        $bin = base64_decode($d['g'], true);
        $pos = 0;
        $bit = function () use ($bin, &$pos) {
            $b = (ord($bin[$pos >> 3]) >> (7 - ($pos & 7))) & 1;
            $pos++;

            return $b;
        };
        $v = -1;
        $got = [];
        for ($i = 0; $i < $d['n']; $i++) {
            $q = 0;
            while ($bit()) {
                $q++;
            }
            $r = 0;
            for ($j = 0; $j < 10; $j++) {
                $r = $r * 2 + $bit();
            }
            $v += $q * 1024 + $r + 1;
            $w = '';
            for ($n = $v, $k = 0; $k < 5; $k++, $n = intdiv($n, 26)) {
                $w = chr(97 + $n % 26).$w;
            }
            $got[] = $w;
        }
        $want = $five['allowed'];
        sort($want);
        $this->assertSame($want, $got);

        // the পথ: sixty different answers a level, none at two levels
        $all = [];
        foreach (self::LEVELS as $level) {
            $stage = array_map(fn ($s) => $this->unpack($s['w']), ($g['stages'])($level));
            $this->assertCount(60, array_unique($stage));
            $this->assertSame([], array_diff($stage, $five['answers']));
            $all = array_merge($all, $stage);
        }
        $this->assertCount(180, array_unique($all));
    }

    public function test_letter_fan_makes_fans_that_hold_what_they_say_for_200_seeds(): void
    {
        $g = Arcade::all()['letter-fan'];
        $en = $this->words();
        $five = require database_path('content/arcade/five-letter-en.php');
        $real = array_flip(array_merge($en['sohoj'], $en['majhari'], $en['kothin'], $five['answers']));
        $range = ['sohoj' => [3, 20, 40], 'majhari' => [4, 14, 30], 'kothin' => [4, 10, 18]];
        foreach (self::LEVELS as $level) {
            [$min, $lo, $hi] = $range[$level];
            for ($seed = 1; $seed <= 200; $seed++) {
                [$p, $signature] = ($g['make'])($seed * 104729 % 2147483647, $level);
                $where = 'letter-fan '.$level.' seed '.$seed;
                $letters = array_merge($p['letters'], [$p['centre']]);
                $this->assertCount(7, array_unique($letters), $where);
                $words = explode(',', $this->unpack($p['words']));
                $this->assertSame($p['count'], count($words), $where);
                $this->assertGreaterThanOrEqual($lo, count($words), $where);
                $this->assertLessThanOrEqual($hi, count($words), $where);
                $total = 0;
                foreach ($words as $w) {
                    $this->assertArrayHasKey($w, $real, $where.': '.$w.' is not on the list');
                    $this->assertGreaterThanOrEqual($min, strlen($w), $where);
                    $this->assertStringContainsString($p['centre'], $w, $where);
                    $this->assertSame(strlen($w), strspn($w, implode('', $letters)), $where.': '.$w);
                    $total += ($g['points'])($w);
                }
                $this->assertSame($total, $p['total'], $where);
                $this->assertGreaterThan(0, $p['full']);
                $this->assertLessThanOrEqual($total, $p['full'], $where.': the goal can be reached');
                foreach (array_filter(explode(',', $this->unpack($p['extra']))) as $w) {
                    $this->assertContains($w, $five['allowed'], $where);
                    $this->assertArrayNotHasKey($w, $real, $where.': a bonus word is not also an answer');
                    $this->assertStringContainsString($p['centre'], $w, $where);
                }
                $this->assertMatchesRegularExpression('/^[a-z]{7}\|[a-z]$/', $signature);
            }
        }
        // the day's fan comes through the ledger and stays the same
        $day = ($g['data'])(self::DAY, 'majhari');
        $this->assertSame($day, ($g['data'])(self::DAY, 'majhari'));
    }

    public function test_every_ladder_has_a_way_through_in_exactly_the_steps_it_says(): void
    {
        $ladders = require database_path('content/arcade/english/ladders-en.php');
        $this->assertSame(self::LEVELS, array_keys($ladders));
        $rule = ['sohoj' => [3, [3, 4]], 'majhari' => [4, [4, 5]], 'kothin' => [4, [6, 7]]];
        foreach ($ladders as $level => $rows) {
            [$len, $allowed] = $rule[$level];
            $book = $this->book($len);
            // sixty for the পথ and a year of days besides
            $this->assertGreaterThanOrEqual(60 + ArcadeDeal::MIN_DAILY_DAYS, count($rows), $level);
            $names = [];
            foreach ($rows as [$from, $to, $n]) {
                $where = $level.' '.$from.'>'.$to;
                $this->assertSame($len, strlen($from), $where);
                $this->assertSame($len, strlen($to), $where);
                $this->assertArrayHasKey($from, $book, $where);
                $this->assertArrayHasKey($to, $book, $where);
                $this->assertContains($n, $allowed, $where);
                $this->assertSame($n, $this->steps($from, $to, $book), $where.': the shortest way');
                $key = $from < $to ? $from.$to : $to.$from;
                $this->assertArrayNotHasKey($key, $names, $where.': twice');
                $names[$key] = true;
            }
        }
        // the day's ladder is one of them, with the word lists the phone needs to check a step
        $g = Arcade::all()['word-ladder'];
        foreach (self::LEVELS as $level) {
            $d = ($g['data'])(self::DAY, $level);
            $this->assertContains([$d['a'], $d['b'], $d['n']], array_slice($ladders[$level], 60), $level.': the daily pool is the part after the path');
            foreach ([3, 4] as $len) {
                $list = str_split($this->unpack($d['w'.$len]), $len);
                sort($list);
                $want = array_keys($this->book($len));
                sort($want);
                $this->assertSame($want, $list);
            }
            $stages = ($g['stages'])($level);
            $this->assertCount(60, $stages);
            $this->assertSame(array_map(fn ($r) => ['a' => $r[0], 'b' => $r[1], 'n' => $r[2]], array_slice($ladders[$level], 0, 60)), $stages);
        }
    }

    public function test_phrases_are_clean_and_enough(): void
    {
        $src = (string) file_get_contents(database_path('content/arcade/english/phrases-en.php'));
        $this->assertSame($src, \Normalizer::normalize($src, \Normalizer::FORM_C), 'NFC');
        $phrases = require database_path('content/arcade/english/phrases-en.php');
        $this->assertGreaterThanOrEqual(ArcadeDeal::MIN_ENDLESS_ITEMS, count($phrases));
        $this->assertCount(count($phrases), array_unique($phrases), 'no phrase twice');
        foreach ($phrases as $p) {
            $this->assertMatchesRegularExpression('/^[a-z]+( [a-z]+)+$/', $p, 'lower case letters and single spaces: '.$p);
            $this->assertLessThanOrEqual(35, strlen($p), $p);
            $this->assertMatchesRegularExpression('/[aeiou]/', $p, $p);
            $this->assertMatchesRegularExpression('/[^aeiou ]/', $p, $p);
        }
        // the day's slice: three lengths, every phrase from the list
        $d = (Arcade::all()['missing-vowels']['data'])(self::DAY, 'sohoj');
        $this->assertCount(3, $d['sets']);
        foreach ($d['sets'] as $i => $set) {
            $list = explode(',', $this->unpack($set));
            $this->assertCount([30, 60, 25][$i], array_unique($list));
            $this->assertSame([], array_diff($list, $phrases));
        }
        $next = (Arcade::all()['missing-vowels']['data'])('2026-12-29', 'sohoj');
        $this->assertSame([], array_intersect(explode(',', $this->unpack($d['sets'][1])), explode(',', $this->unpack($next['sets'][1]))), 'two days in a row share no phrase of a length');
    }

    public function test_the_slices_hold_only_words_of_the_checked_lists(): void
    {
        $en = $this->words();
        $everyWord = array_flip(array_merge($en['sohoj'], $en['majhari'], $en['kothin']));
        $five = require database_path('content/arcade/five-letter-en.php');
        $real = $everyWord + array_flip($five['allowed']);

        // Anagram Sprint: 150 words a level of the level's length; every twin is a real word of the same letters
        $g = Arcade::all()['anagram-sprint'];
        $sorted = function (string $w): string {
            $c = str_split($w);
            sort($c);

            return implode('', $c);
        };
        foreach (['sohoj' => [4], 'majhari' => [5], 'kothin' => [6, 7]] as $level => $lens) {
            $rows = explode(',', $this->unpack(($g['data'])(self::DAY, $level)['words']));
            $this->assertCount(150, array_unique($rows), $level);
            foreach ($rows as $row) {
                $twins = explode('|', $row);
                $this->assertContains($twins[0], $en[$level], $row);
                $this->assertContains(strlen($twins[0]), $lens, $row);
                $this->assertGreaterThan(2, count(array_unique(str_split($twins[0]))), $row.': can be mixed up');
                foreach ($twins as $t) {
                    $this->assertArrayHasKey($t, $real, $row);
                    $this->assertSame($sorted($twins[0]), $sorted($t), $row);
                }
                $this->assertCount(count($twins), array_unique($twins), $row);
            }
        }

        // Word Chain: 400 short words, and enough of them start with the letters words end in
        $rows = explode(',', $this->unpack((Arcade::all()['word-chain']['data'])(self::DAY, '')['words']));
        $this->assertCount(400, array_unique($rows));
        $starts = array_count_values(array_map(fn ($w) => $w[0], $rows));
        foreach ($rows as $w) {
            $this->assertArrayHasKey($w, $everyWord, $w);
            $this->assertLessThanOrEqual(5, strlen($w));
        }
        $usable = array_filter($rows, fn ($w) => ($starts[substr($w, -1)] ?? 0) >= 8);
        $this->assertGreaterThan(250, count($usable), 'most of the day\'s words can be a link');

        // Type Sprint: three lengths
        $sets = (Arcade::all()['type-sprint']['data'])(self::DAY, '')['sets'];
        foreach ([120, 90, 90] as $i => $n) {
            $list = explode(',', $this->unpack($sets[$i]));
            $this->assertCount($n, array_unique($list));
            $this->assertSame([], array_diff($list, array_values($en)[$i]));
        }

        // Bangla–English Match: the day's pairs are pairs of the file, no word twice on either side
        $file = require database_path('content/arcade/bn-en-pairs.php');
        $tiers = (Arcade::all()['bangla-english-match']['data'])(self::DAY, '')['tiers'];
        $this->assertSame([100, 60, 40], array_map('count', $tiers));
        $bn = $ens = [];
        foreach ($tiers as $i => $rows) {
            $known = array_map(fn ($r) => [$r[0], $r[1]], array_values($file)[$i]);
            foreach ($rows as $row) {
                $this->assertContains($row, $known);
                $this->assertSame($row[0], \Normalizer::normalize($row[0], \Normalizer::FORM_C));
                $bn[] = $row[0];
                $ens[] = $row[1];
            }
        }
        $this->assertCount(200, array_unique($bn));
        $this->assertCount(200, array_unique($ens));

        // Odd Word Out: 100 sets a level, each a set of the file with its odd one and its reason
        $odd = (require database_path('content/arcade/odd-one-out.php'))['en'];
        foreach (self::LEVELS as $level) {
            $rows = json_decode($this->unpack((Arcade::all()['odd-word-out']['data'])(self::DAY, $level)['sets']), true);
            $this->assertCount(100, $rows, $level);
            $known = array_map(fn ($r) => [implode('|', $r[0]), $r[1], $r[2]], $odd[$level]);
            foreach ($rows as $row) {
                $this->assertContains($row, $known, $level);
                $this->assertCount(4, explode('|', $row[0]));
                $this->assertContains($row[1], [0, 1, 2, 3]);
                $this->assertNotSame('', trim($row[2]));
            }
            $this->assertCount(100, array_unique(array_column($rows, 0)), $level);
        }
    }

    public function test_score_rules_let_an_honest_best_through_and_refuse_an_impossible_one(): void
    {
        // [slug, an honest very good run: score and seconds, an impossible one]
        $runs = [
            ['five-tries', [100, 20], [101, 20]],
            ['letter-fan', [120, 240], [501, 240]],
            ['anagram-sprint', [400, 60], [1600, 60]],
            ['bangla-english-match', [1200, 120], [9000, 60]],
            ['word-ladder', [100, 15], [130, 15]],
            ['missing-vowels', [320, 75], [1300, 75]],
            ['word-chain', [300, 90], [2000, 60]],
            ['odd-word-out', [650, 80], [2500, 60]],
            ['type-sprint', [95, 60], [300, 60]],
        ];
        foreach ($runs as [$slug, $good, $bad]) {
            $g = Arcade::all()[$slug];
            $this->assertNull(\App\Support\ArcadeScores::refuse($g, $good[0], $good[1]), $slug.': an honest best is kept');
            $this->assertNotNull(\App\Support\ArcadeScores::refuse($g, $bad[0], $bad[1]), $slug.': an impossible score is refused');
            $this->assertNotNull(\App\Support\ArcadeScores::refuse($g, $good[0], 1), $slug.': a score sent at once is refused');
        }
    }
}
