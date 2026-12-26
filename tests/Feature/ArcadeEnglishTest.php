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

    /** The wide accept list (english/accept-en.txt), as a set. */
    private function wide(): array
    {
        static $set = null;

        return $set ??= array_flip(file(database_path('content/arcade/english/accept-en.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
    }

    /** After the play-test: everyday words that were refused must be on the wide list; nothing rude is. */
    public function test_the_wide_accept_list_takes_everyday_words_and_is_clean(): void
    {
        $lines = file(database_path('content/arcade/english/accept-en.txt'), FILE_IGNORE_NEW_LINES);
        $this->assertGreaterThan(90000, count($lines));
        $this->assertCount(count($lines), $this->wide(), 'no word twice');
        foreach ($lines as $w) {
            if (! preg_match('/^[a-z]{3,12}$/', $w)) {
                $this->fail('accept-en.txt: not a plain word: '.$w);
            }
        }
        foreach (['bomb', 'remember', 'missile', 'seep', 'romp', 'prom', 'mope', 'peso', 'death', 'adult', 'naked', 'fatal', 'crack', 'rumor', 'rumour', 'email', 'online'] as $w) {
            $this->assertArrayHasKey($w, $this->wide(), $w.' is an everyday word and must be accepted');
        }
        // every word the games use as an answer is a word a player may also type
        $en = $this->words();
        $five = require database_path('content/arcade/five-letter-en.php');
        $this->assertSame([], array_values(array_filter(array_merge($en['sohoj'], $en['majhari'], $en['kothin'], $five['answers']), fn ($w) => strlen($w) <= 8 && ! isset($this->wide()[$w]))));
        // rude words and slurs are struck out (spelled here in pieces, so this file stays clean to search)
        foreach (['fu'.'ck', 'sh'.'it', 'cu'.'nt', 'nig'.'ger', 'wh'.'ore', 'sl'.'ut', 'fag'.'got'] as $w) {
            foreach (['', 's', 'es', 'ed', 'ing', 'er', 'y'] as $end) {
                $this->assertArrayNotHasKey($w.$end, $this->wide());
            }
        }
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
            // D506: Odd Word Out is held back for the first release (no 'ready'; why, under 'held')
            foreach ([$slug === 'odd-word-out' ? 'held' : 'ready', 'fun', 'since', 'how', 'qa', 'score', 'pool', 'data'] as $key) {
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
        // a guess: the file's own list and every five-letter word of the wide list (death, adult, fatal were refused)
        $guesses = array_values(array_unique(array_merge($five['allowed'], $five['answers'], array_filter(array_keys($this->wide()), fn ($w) => strlen((string) $w) === 5))));
        // the crude words of the first list are not guesses: what is left of it is all on the wide list or an answer
        $guesses = array_values(array_filter($guesses, fn ($w) => isset($this->wide()[$w]) || in_array($w, $five['answers'], true)));
        $this->assertLessThanOrEqual(15, count($five['allowed']) + 0 - count(array_intersect($five['allowed'], $guesses)));
        sort($guesses);
        foreach (['death', 'adult', 'naked', 'fatal', 'drunk', 'devil', 'crack', 'theft', 'fraud', 'color'] as $w) {
            $this->assertContains($w, $guesses);
        }
        $g = Arcade::all()['five-tries'];
        $seen = [];
        foreach (self::LEVELS as $level) {
            $d = ($g['data'])(self::DAY, $level);
            $answer = $this->unpack($d['w']);
            $this->assertContains($answer, $five['answers'], $level);
            $seen[] = $answer;
            $this->assertSame(count($guesses), $d['n']);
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
        $this->assertSame($guesses, $got);

        // the পথ: sixty different answers a level, none at two levels
        $all = [];
        foreach (self::LEVELS as $level) {
            $stage = array_map(fn ($s) => $this->unpack($s['w']), ($g['stages'])($level));
            $this->assertCount(60, array_unique($stage));
            $this->assertSame([], array_diff($stage, $five['answers']));
            $all = array_merge($all, $stage);
        }
        $this->assertCount(180, array_unique($all));
        // a stage that was lost has shown its word: it carries two spare words, which are no stage's own word, so the
        // next go never asks the word the sheet has just shown
        foreach (self::LEVELS as $level) {
            foreach (($g['stages'])($level) as $i => $s) {
                $spare = array_map(fn ($x) => $this->unpack($x), $s['x']);
                $this->assertCount(2, array_unique($spare), "$level $i");
                $this->assertSame([], array_diff($spare, $five['answers']));
                $this->assertSame([], array_intersect($spare, $all), "$level $i: a spare is not a stage word");
                $this->assertNotContains($this->unpack($s['w']), $spare);
                foreach ($s['us'] ?? [] as $w) {
                    $this->assertContains($this->unpack($w), [$this->unpack($s['w']), ...$spare]);
                }
            }
        }
        $js = (string) file_get_contents(Arcade::scriptPath('five-tries'));
        $this->assertStringContainsString("ctx.store.set(lostKey, lost + 1)", $js, 'a lost stage moves on to its next word');
        $this->assertStringContainsString('function refuse(', $js, 'a refused guess clears itself');
    }

    public function test_letter_fan_makes_fans_that_hold_what_they_say_for_200_seeds(): void
    {
        $g = Arcade::all()['letter-fan'];
        $en = $this->words();
        $five = require database_path('content/arcade/five-letter-en.php');
        $real = array_flip(array_merge($en['sohoj'], $en['majhari'], $en['kothin'], $five['answers']));
        // Hard is hard: only words of five letters or more count there
        $range = ['sohoj' => [3, 20, 40], 'majhari' => [4, 14, 30], 'kothin' => [5, 6, 16]];
        $wide = array_keys($this->wide());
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
                $extra = array_filter(explode(',', $this->unpack($p['extra'])));
                foreach ($extra as $w) {
                    $this->assertArrayHasKey($w, $this->wide(), $where);
                    $this->assertArrayNotHasKey($w, $real, $where.': a bonus word is not also an answer');
                    $this->assertStringContainsString($p['centre'], $w, $where);
                    $this->assertGreaterThanOrEqual($min, strlen($w), $where);
                }
                // no real word is refused: every word of the wide list that the fan can spell with its rivet letter
                // is an answer or a bonus word (checked in full for some fans; it reads the whole list each time)
                if ($seed <= 8) {
                    $set = implode('', $letters);
                    $can = array_values(array_filter($wide, fn ($w) => strlen((string) $w) >= $min && str_contains((string) $w, $p['centre']) && strspn((string) $w, $set) === strlen((string) $w)));
                    $this->assertSame([], array_values(array_diff($can, $words, $extra)), $where.': a real word would be refused');
                }
                $this->assertMatchesRegularExpression('/^[a-z]{7}\|[a-z]$/', $signature);
            }
        }
        // the fans of the play-test: BOMB and REMEMBER on o b e u p r + m, MISSILE and SEEP on l o i e m p + s
        $spell = fn (string $set, string $c) => array_values(array_filter($wide, fn ($w) => str_contains((string) $w, $c) && strspn((string) $w, $set) === strlen((string) $w)));
        $this->assertSame([], array_diff(['bomb', 'remember', 'romp', 'prom', 'mope'], $spell('obeuprm', 'm')));
        $this->assertSame([], array_diff(['missile', 'seep', 'peso'], $spell('loiemps', 's')));
        $js = (string) file_get_contents(Arcade::scriptPath('letter-fan'));
        $this->assertStringContainsString('oneOff(w, word)', $js, '"close" is said only when a missing word is one letter away');
        $this->assertStringContainsString('all ? (hinted ? 2 : 3)', $js, 'a hint costs the third star');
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
        // after the play-test: above Easy the ladder does not say how far it still is (unless a hint was taken), and a
        // stage whose way was shown comes back as another ladder
        $js = (string) file_get_contents(Arcade::scriptPath('word-ladder'));
        $this->assertStringContainsString("if (easy || hints) parts.push(el('p', { class: 'wld-gap'", $js);
        $this->assertStringContainsString('ctx.store.set(shownKey, shownTimes + 1)', $js);
        $this->assertStringContainsString("' more rung'", $js);
    }

    public function test_phrases_are_clean_and_enough(): void
    {
        $src = (string) file_get_contents(database_path('content/arcade/english/phrases-en.php'));
        $this->assertSame($src, \Normalizer::normalize($src, \Normalizer::FORM_C), 'NFC');
        $phrases = require database_path('content/arcade/english/phrases-en.php');
        $this->assertGreaterThanOrEqual(ArcadeDeal::MIN_ENDLESS_ITEMS, count($phrases));
        $this->assertCount(count($phrases), array_unique($phrases), 'no phrase twice');
        foreach ($phrases as $p) {
            $this->assertMatchesRegularExpression('/^[a-z]+(\'[a-z]+)?( [a-z]+(\'[a-z]+)?)+$/', $p, 'lower case letters, single spaces, an apostrophe inside a word: '.$p);
            $this->assertLessThanOrEqual(35, strlen($p), $p);
            $this->assertMatchesRegularExpression('/[aeiou]/', $p, $p);
            $this->assertMatchesRegularExpression('/[^aeiou ]/', $p, $p);
        }
        // after the play-test: the US form of a saying, in the words people know; British-only and altered ones are gone
        foreach (["all's well that ends well", 'a tempest in a teapot', 'a new lease on life', 'every little bit helps', 'off the beaten path', 'the last straw'] as $p) {
            $this->assertContains($p, $phrases);
        }
        foreach (['all is well that ends well', 'a storm in a teacup', 'a new lease of life', 'every little helps', 'off the beaten track', 'a change is as good as a rest',
            'as bright as a button', 'that is the last straw', 'learn it by heart', 'throw cold water on it', 'live and learn'] as $p) {
            $this->assertNotContains($p, $phrases);
        }
        // no two sayings read the same with the vowels out
        $bare = array_map(fn ($p) => preg_replace('/[aeiou]/', '', $p), $phrases);
        $this->assertCount(count($phrases), array_unique($bare), 'a phrase must have one reading');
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
        $real = $everyWord + array_flip($five['allowed']) + $this->wide();
        $byLetters = [];
        foreach (array_keys($this->wide()) as $w) {
            $c = str_split((string) $w);
            sort($c);
            $byLetters[implode('', $c)][] = (string) $w;
        }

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
                // no real word made of the same letters is refused
                $this->assertSame([], array_diff($byLetters[$sorted($twins[0])] ?? [], $twins), $row);
            }
        }
        $js = (string) file_get_contents(Arcade::scriptPath('anagram-sprint'));
        $this->assertStringContainsString('[40, 120, 220]', $js, 'three stars are not nine easy words');
        $this->assertStringContainsString('if (!hinted) run++;', $js, 'a shown first letter does not end the streak');

        // Word Chain (made again after the play-test): racks of tiles to build the next link from
        $chain = Arcade::all()['word-chain'];
        $made = ($chain['day'])(self::DAY);
        $this->assertSame($made, ($chain['day'])(self::DAY));
        $this->assertGreaterThanOrEqual(20, count($made['first']));
        foreach ($made['first'] as $w) {
            $this->assertArrayHasKey($w, $everyWord + array_flip($five['answers']), $w);
        }
        $letters = 0;
        foreach ($made['racks'] as $first => $racks) {
            $this->assertMatchesRegularExpression('/^[a-z]$/', (string) $first);
            $this->assertGreaterThanOrEqual(2, count($racks), 'letter '.$first);
            $letters++;
            foreach ($racks as $rack) {
                [$tiles, $gold, $common, $other] = explode('|', $rack);
                $this->assertSame(6, strlen($tiles), $rack);
                $have = count_chars($first.$tiles, 1);
                $spellable = function (string $w) use ($have, $first): bool {
                    foreach (count_chars($w, 1) as $c => $n) {
                        if ($n > ($have[$c] ?? 0)) {
                            return false;
                        }
                    }

                    return $w[0] === $first;
                };
                $common = explode(',', $common);
                $long = array_filter($common, fn ($w) => strlen($w) >= 4);
                $this->assertGreaterThanOrEqual(2, count($long), $rack.': two everyday words of four letters at least');
                foreach ($common as $w) {
                    $this->assertTrue($spellable($w), "$w from $first$tiles");
                    $this->assertArrayHasKey($w, $everyWord + array_flip($five['answers']), $w);
                }
                foreach (array_filter(explode(',', $other)) as $w) {
                    $this->assertTrue($spellable($w), "$w from $first$tiles");
                    $this->assertArrayHasKey($w, $this->wide(), $w);
                }
                // the gold letter can be reached with an everyday word
                $this->assertNotEmpty(array_filter($long, fn ($w) => substr($w, -1) === $gold), $rack);
                // nothing a player could spell from the tiles is refused
                $can = array_filter(array_keys($this->wide()), fn ($w) => strlen((string) $w) <= 7 && $spellable((string) $w));
                $this->assertSame([], array_values(array_diff($can, $common, explode(',', $other))), $rack);
            }
        }
        $this->assertGreaterThanOrEqual(20, $letters, 'a link can end on almost any letter and find a rack');
        // the letters words most often end on have the most racks, so the chain does not repeat itself
        foreach (['e', 's', 't', 'd', 'y', 'r', 'n'] as $c) {
            $this->assertGreaterThanOrEqual(6, count($made['racks'][$c] ?? []), 'racks for '.$c);
        }
        $this->assertNotSame($made['racks']['e'], ($chain['day'])('2026-12-29')['racks']['e'], 'another day, other racks');

        // Type Sprint: three lengths
        $sets = (Arcade::all()['type-sprint']['data'])(self::DAY, '')['sets'];
        foreach ([120, 90, 90] as $i => $n) {
            $list = explode(',', $this->unpack($sets[$i]));
            $this->assertCount($n, array_unique($list));
            $this->assertSame([], array_diff($list, array_values($en)[$i]));
            $this->assertSame([], array_intersect($list, ['beef', 'pork', 'ham', 'bacon']), 'no meats to type');
        }
        $js = (string) file_get_contents(Arcade::scriptPath('type-sprint'));
        $this->assertStringContainsString('THUMBS = [12, 22, 32]', $js, 'stars a thumb typist can reach');
        $this->assertStringContainsString('rounds++', $js, 'the field takes the focus back after Play again');

        // Bangla–English Match: the day's pairs are pairs of the file, no word twice on either side
        $file = require database_path('content/arcade/bn-en-pairs.php');
        $tiers = (Arcade::all()['bangla-english-match']['data'])(self::DAY, '')['tiers'];
        $this->assertSame([100, 60, 40], array_map('count', $tiers));
        $bn = $ens = [];
        foreach ($tiers as $i => $rows) {
            $known = array_map(fn ($r) => [$r[0], $r[1]], array_values($file)[$i]);
            foreach ($rows as $row) {
                $this->assertContains([$row[0], $row[1]], $known);
                $this->assertSame($row[0], \Normalizer::normalize($row[0], \Normalizer::FORM_C));
                $bn[] = $row[0];
                $ens[] = $row[1];
            }
        }
        $this->assertCount(200, array_unique($bn));
        $this->assertCount(200, array_unique($ens));
        // words whose meanings overlap (wind / air, house / room) are marked, so the game never puts two on one board
        $match = Arcade::all()['bangla-english-match'];
        $every = array_merge(...array_map(fn ($rows) => array_column($rows, 0), array_values($file)));
        $groupOf = [];
        foreach ($match['clash'] as $i => $set) {
            $this->assertGreaterThanOrEqual(2, count($set));
            foreach ($set as $w) {
                $this->assertContains($w, $every, 'a word of the overlap list is in the pairs file: '.$w);
                $groupOf[$w][] = $i + 1;
            }
        }
        foreach ([['হাওয়া', 'বাতাস'], ['শক্ত', 'কঠিন'], ['বাড়ি', 'ঘর'], ['বন', 'জঙ্গল'], ['ডাক্তার', 'চিকিৎসক'], ['হার', 'মালা']] as [$a, $b]) {
            $this->assertNotEmpty(array_intersect($groupOf[$a] ?? [], $groupOf[$b] ?? []), "$a / $b share a group");
        }
        for ($i = 0; $i < 12; $i++) {
            foreach (($match['data'])(Carbon::parse(self::DAY)->addDays($i)->toDateString(), '')['tiers'] as $rows) {
                foreach ($rows as $row) {
                    $this->assertSame($groupOf[$row[0]] ?? null, $row[2] ?? null, $row[0].' carries its groups');
                }
            }
        }
        $js = (string) file_get_contents(Arcade::scriptPath('bangla-english-match'));
        $this->assertStringContainsString('(row[2] || []).some((g) => groups.has(g))', $js, 'the deal skips a word whose near-twin is on the board');

        // Odd Word Out: 100 sets a level, each a set of the file with its odd one and its reason (names and single
        // letters get their capitals back on the way)
        $odd = (require database_path('content/arcade/odd-one-out.php'))['en'];
        $shown = (Arcade::all()['odd-word-out']['sets'])();
        foreach (self::LEVELS as $level) {
            $rows = json_decode($this->unpack((Arcade::all()['odd-word-out']['data'])(self::DAY, $level)['sets']), true);
            $this->assertCount(100, $rows, $level);
            $known = array_map(fn ($r) => [implode('|', $r[0]), $r[1], $r[2]], $shown[$level]);
            $inFile = array_flip(array_map(fn ($r) => implode('|', $r[0]).'>'.$r[1], $odd[$level]));
            foreach ($rows as $row) {
                $this->assertContains($row, $known, $level);
                $this->assertArrayHasKey(strtolower($row[0]).'>'.$row[1], $inFile, $level);
                $items = explode('|', $row[0]);
                $this->assertCount(4, $items);
                $this->assertContains($row[1], [0, 1, 2, 3]);
                $this->assertStringContainsString($items[$row[1]], $row[2], 'the reason names the odd one as it is shown');
                $this->assertStringNotContainsString('"', $row[2]);
            }
            $this->assertCount(100, array_unique(array_column($rows, 0)), $level);
        }
        $this->assertContains(['Paris', 'Spain', 'Kenya', 'Canada'], array_column($shown['kothin'], 0) ?: [[]]);
    }

    /**
     * After the play-test: no set with a second answer a player could defend. The data was made again from stricter
     * kinds; these are the rules it was made by, checked over every English set, and the doubtful Bengali ones named.
     */
    public function test_odd_one_out_sets_have_one_defensible_answer(): void
    {
        $data = require database_path('content/arcade/odd-one-out.php');
        $member = $against = [];
        foreach ($data['en'] as $level => $rows) {
            foreach ($rows as [$items, $odd, $why]) {
                $this->assertSame(1, preg_match('/^The other three (?:are|all mean|mean|have|can|live|grow) (.+?); /', $why, $m) ?: preg_match('/^The other three (.+?); /', $why, $m), $why);
                foreach ($items as $i => $w) {
                    if ($i === $odd) {
                        $against[$m[1]][$w] = implode(' ', $items);
                    } else {
                        $member[$m[1]][$w] = true;
                    }
                }
                // no other word stands alone by its first letter
                $multi = array_filter($items, fn ($w) => strlen($w) > 1);
                if (count($multi) === 4) {
                    $firsts = array_count_values(array_map(fn ($w) => $w[0], $items));
                    if (max($firsts) === 3) {
                        $this->assertSame(1, $firsts[$items[$odd][0]], implode(' ', $items).': another word stands alone by its first letter');
                    }
                }
            }
        }
        // a word is never both one of a kind and the odd one against that kind (the diamond that is a shape and a gem)
        foreach ($against as $kind => $odds) {
            foreach ($odds as $w => $set) {
                $this->assertArrayNotHasKey($w, $member[$kind] ?? [], "$w is odd against '$kind' in [$set] and a member of it elsewhere");
            }
        }
        // the sets the play-test named are gone
        $flat = array_merge(...array_values($data['en']));
        foreach ($flat as [$items, $odd, $why]) {
            $this->assertNotContains('corn', $items);
            $this->assertFalse(in_array('diamond', $items, true) && str_contains($why, 'shape'), implode(' ', $items));
            $this->assertFalse(in_array('knife', $items, true) && str_contains($why, 'tool'), implode(' ', $items));
            $this->assertFalse(in_array('screwdriver', $items, true) && str_contains($why, 'drink'), implode(' ', $items));
            $this->assertStringNotContainsString('rhyme', $why);
        }
        // D500, the second audit: three things that only share what they are NOT can be split another way; mercury is
        // the only liquid among metals; no reason line calls a tabla "struck or shaken"; numbers with a second odd one
        foreach ($flat as [$items, $odd, $why]) {
            $this->assertDoesNotMatchRegularExpression('/^The other three (are not|live in the sea but are not|are elements that are not) /', $why, $why);
            $this->assertFalse(in_array('mercury', $items, true) && str_starts_with($why, 'The other three are metals;'), implode(' ', $items));
            $this->assertStringNotContainsString('struck or shaken', $why);
            $this->assertStringNotContainsString('is a bone.', $why);
            $this->assertFalse(str_contains($why, 'are senses;') && str_contains($why, 'is a feeling.'), $why.': touch is a feeling too');
        }
        $num = array_flip(['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty']);
        $tests = [fn ($x) => $x % 3 === 0, fn ($x) => $x % 4 === 0, fn ($x) => $x % 5 === 0, fn ($x) => in_array($x, [2, 3, 5, 7, 11, 13, 17, 19], true), fn ($x) => in_array($x, [1, 4, 9, 16], true), fn ($x) => $x < 10];
        foreach ($flat as [$items, $odd]) {
            if (count(array_intersect_key(array_flip($items), $num)) === 4) {
                foreach ($tests as $t => $test) {
                    $hits = array_map(fn ($w) => $test($num[$w]), $items);
                    foreach ([true, false] as $want) {
                        if (count(array_keys($hits, $want, true)) === 1) {
                            $this->assertSame($odd, array_search($want, $hits, true), implode(' ', $items).': another number stands alone (rule '.$t.')');
                        }
                    }
                }
            }
        }
        foreach ($data['en'] as $level => $rows) {
            $this->assertGreaterThanOrEqual(ArcadeDeal::MIN_ENDLESS_ITEMS, count($rows), $level);
        }
        // no repeats in a run: the game keeps what it has shown (no odd word twice, no kind twice in three)
        $js = (string) file_get_contents(Arcade::scriptPath('odd-word-out'));
        $this->assertStringContainsString("kind: why.split(';')[0]", $js);
        $this->assertStringContainsString('ctx.bag', $js);
        $easy = (Arcade::all()['odd-word-out']['data'])(self::DAY, 'sohoj');
        $this->assertCount(60, json_decode($this->unpack($easy['more']), true), 'Easy mixes in sets of the next level, so it is not one glance each time');
        // Bengali: the doubtful kinds
        foreach (array_merge(...array_values($data['bn'])) as [$items, $odd, $why]) {
            $o = $items[$odd];
            $set = implode(' ', $items);
            if ((str_starts_with($why, 'বাকি তিনটি ফল;') && str_ends_with($why, ' সবজি।')) || (str_starts_with($why, 'বাকি তিনটি সবজি; ') && str_ends_with($why, 'ফল।'))) {
                $this->assertSame([], array_intersect($items, ['পেঁপে', 'কলা', 'কাঁঠাল']), $set.': a fruit that is cooked as a vegetable');
            }
            if (str_starts_with($why, 'বাকি তিনটি বড় গাছ')) {
                $this->assertNotContains($o, ['বকুল', 'চাঁপা', 'কদম', 'পলাশ', 'শিউলি'], $set.': the "flower" is a tree');
            }
            if (str_ends_with($why, 'বড় গাছ।')) {
                $this->assertNotContains($o, ['শিমুল', 'ছাতিম'], $set.': the "tree" is known by its flower');
                $this->assertLessThan(2, count(array_intersect(array_diff($items, [$o]), ['বকুল', 'চাঁপা', 'কদম', 'পলাশ', 'শিউলি'])), $set);
            }
            if (str_starts_with($why, 'বাকি তিনটি সবজি; ') && str_ends_with($why, ' মশলা।')) {
                $this->assertNotContains($o, ['মেথি', 'ধনে', 'সরষে'], $set);
            }
            if (str_contains($why, 'নদী') && str_contains($why, 'জেলা')) {
                $this->assertNotContains('হুগলি', $items, $set);
            }
            // a number that stands out by its length is the odd one, or no number does
            if (count(array_filter($items, fn ($w) => preg_match('/^[০-৯]+$/u', $w))) === 4) {
                $lens = array_count_values(array_map('mb_strlen', $items));
                if (count($lens) === 2 && min($lens) === 1) {
                    $this->assertSame(1, $lens[mb_strlen($o)], $set.': another number stands out by its length');
                }
            }
        }
        // the how-to promises only kinds that exist
        $d = Arcade::detail('odd-word-out');
        foreach (['newt' => 'reptiles', 'starfish' => 'fish', 'drum' => 'string'] as $w => $kind) {
            $this->assertStringContainsString($w, $d['levels']['kothin']);
            $this->assertNotEmpty(array_filter($data['en']['kothin'], fn ($r) => $r[0][$r[1]] === $w && str_contains($r[2], $kind)), "$w among $kind exists");
        }
        $this->assertStringNotContainsString('rhyme', implode(' ', array_merge($d['how'], $d['levels'])));
    }

    public function test_score_rules_let_an_honest_best_through_and_refuse_an_impossible_one(): void
    {
        // [slug, an honest very good run: score and seconds, an impossible one]
        $runs = [
            ['five-tries', [100, 20], [101, 20]],
            ['letter-fan', [120, 240], [1501, 240]],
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
