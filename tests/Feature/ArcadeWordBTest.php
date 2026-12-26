<?php

namespace Tests\Feature;

use App\Support\Arcade;
use App\Support\ArcadeDeal;
use App\Support\WordGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D494: the second shelf of Bengali word games in the খেলাঘর: যুক্তাক্ষর গড়ো, শব্দশিকল, বিপরীত শব্দ, অন্ত্যমিল,
 * প্রবাদ সাজাও, এক অক্ষর বদল, বানান গোয়েন্দা. Their pages answer, their detail files are complete, and what the server
 * sends a browser is made only of the checked lists (database/content/arcade), with every puzzle proved.
 */
class ArcadeWordBTest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = ['juktakkhor-goro', 'shobdo-shikol', 'biporit-jor', 'chhondo-melao', 'bakyo-sajao', 'ek-okkhor-bodol', 'banan-goyenda'];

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

    private function detail(string $slug): array
    {
        return Arcade::detail($slug);
    }

    private function content(string $file): array
    {
        return require database_path('content/arcade/'.$file.'.php');
    }

    private function nfc(mixed $data): void
    {
        array_walk_recursive($data, function ($v) {
            if (is_string($v)) {
                $this->assertTrue(\Normalizer::isNormalized($v, \Normalizer::FORM_C), $v.' is not NFC');
            }
        });
    }

    public function test_each_ready_game_has_its_page_with_the_how_to(): void
    {
        foreach (self::SLUGS as $slug) {
            $g = Arcade::all()[$slug];
            if (! $g['ready']) {
                $this->get('/khela/'.$slug.'/')->assertNotFound();

                continue;
            }
            $this->get('/khela/'.$slug.'/')->assertOk()->assertSee($g['bn'])->assertSee($g['how'][0])->assertSee('data-arcade', false);
        }
        $this->assertNotEmpty(array_filter(self::SLUGS, fn ($s) => Arcade::all()[$s]['ready']));
    }

    public function test_the_detail_files_are_complete_and_honest_about_levels_and_pools(): void
    {
        foreach (self::SLUGS as $slug) {
            $d = $this->detail($slug);
            // D500: শব্দশিকল is held back: its file says why and has no 'ready'
            foreach ([$slug === 'shobdo-shikol' ? 'held' : 'ready', 'fun', 'since', 'how', 'qa', 'score', 'pool', 'pool_kind', 'data'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.': '.$key);
            }
            $this->assertNull($d['fun'], $slug.': the play-tester sets the mark');
            $this->assertGreaterThanOrEqual(4, count($d['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug);
            $this->assertSame('high', $d['score']['dir']);
            $this->assertTrue(is_file(resource_path('js/arcade/games/'.$slug.'.js')), $slug);
            $g = Arcade::all()[$slug];
            $need = $g['kind'] === 'daily' ? ArcadeDeal::MIN_DAILY_DAYS : ArcadeDeal::MIN_ENDLESS_ITEMS;
            foreach (Arcade::levels($g) as $level) {
                $this->assertGreaterThanOrEqual($need, $d['pool']($level === '' ? 'sohoj' : $level), $slug.' '.$level);
                if ($level !== '') {
                    $this->assertGreaterThan(20, mb_strlen($d['levels'][$level]), $slug.' '.$level);
                }
            }
        }
        // only the ladder game has levels; the lists of the others are too short to be cut in three (PLAN 2, D3)
        $this->assertSame(['sohoj', 'majhari', 'kothin'], array_keys($this->detail('ek-okkhor-bodol')['levels']));
        foreach (array_diff(self::SLUGS, ['ek-okkhor-bodol']) as $slug) {
            $this->assertArrayNotHasKey('levels', $this->detail($slug), $slug);
        }
        // the pools are what the lists really hold
        $this->assertSame(array_sum(array_map(fn ($r) => count($r[2]), $this->content('juktakkhor-bn'))), $this->detail('juktakkhor-goro')['pool'](''));
        $this->assertSame(array_sum(array_map('count', $this->content('antonyms-bn'))), $this->detail('biporit-jor')['pool'](''));
        // D500: প্রবাদ সাজাও plays the checked sayings of প্রবাদ পূরণ (three words or more, the loose ones left out)
        $bs = $this->detail('bakyo-sajao');
        $this->assertArrayNotHasKey('held', $this->detail('bakyo-sajao'));
        $this->assertSame(array_sum(array_map('count', $bs['sayings']())), $bs['pool'](''));
        $this->assertGreaterThanOrEqual(300, $bs['pool'](''), 'an endless game needs 300');
        $this->assertSame(378, $this->detail('banan-goyenda')['pool'](''));
    }

    public function test_the_days_part_moves_on_and_is_never_the_whole_list(): void
    {
        foreach (['juktakkhor-goro', 'shobdo-shikol', 'biporit-jor', 'chhondo-melao', 'bakyo-sajao'] as $slug) {
            $d = $this->detail($slug);
            $today = $d['data'](self::DAY, '');
            $this->assertSame($today, $d['data'](self::DAY, ''), $slug.': a day is the same for everyone');
            $this->assertNotSame($today, $d['data']('2026-12-29', ''), $slug.': the next day brings other items');
            $this->nfc($today);
            $this->assertLessThan(30 * 1024, strlen(gzencode(json_encode($today))), $slug.': the day\'s part is small');
        }
    }

    public function test_conjuncts_come_from_the_checked_list(): void
    {
        $known = [];
        foreach ($this->content('juktakkhor-bn') as [$c, $parts, $words]) {
            $known[$c] = $words;
            $this->assertSame($c, implode("\u{09CD}", $parts), 'the game reads the parts from the conjunct itself');
        }
        $items = $this->detail('juktakkhor-goro')['data'](self::DAY, '')['items'];
        $this->assertCount(100, $items);
        $this->assertLessThan(count($known), count($items));
        foreach ($items as $row) {
            $c = array_shift($row);
            $this->assertSame($known[$c], $row);
            foreach ($row as $word) {
                $this->assertStringContainsString($c, $word);
                $this->assertNotEmpty(array_filter(WordGame::letters($word), fn ($l) => str_contains($l, $c)), $word.': the conjunct sits inside one letter');
            }
        }
        $this->assertCount(100, array_unique(array_column($items, 0)));
    }

    public function test_the_word_chain_can_always_go_on(): void
    {
        $index = $this->content('word-chain-bn')['words'];
        $by = $this->detail('shobdo-shikol')['data'](self::DAY, '')['by'];
        $plainStarts = [];
        $all = [];
        foreach ($by as $first => $list) {
            foreach ($list as $s) {
                $bits = explode('|', $s);
                $this->assertArrayHasKey($bits[0], $index, 'only words of the checked chain list');
                $this->assertSame([$first, $bits[1]], array_slice($index[$bits[0]], 0, 2));
                $all[$bits[0]] = $bits[1];
                $letters = WordGame::letters($bits[0]);
                $plain = ! str_contains(end($letters), "\u{09CD}");
                $this->assertSame($plain, ! isset($bits[2]), $bits[0].': marked when it ends in a conjunct');
                if ($plain) {
                    $plainStarts[$first] = ($plainStarts[$first] ?? 0) + 1;
                }
            }
        }
        $this->assertGreaterThan(300, count($all));
        $this->assertLessThan(count($index), count($all));
        $this->assertArrayNotHasKey('নবদ্বীপ', $all, 'no place names (seen in the play-test)');
        $names = (require database_path('content/arcade/accept-bn.php'))['names'];
        for ($i = 0; $i < 12; $i++) {
            $json = json_encode($this->detail('shobdo-shikol')['data'](Carbon::parse('2027-01-01')->addDays($i * 9)->toDateString(), ''), JSON_UNESCAPED_UNICODE);
            foreach ($names as $name) {
                $this->assertStringNotContainsString('"'.$name.'|', $json, $name);
            }
        }
        foreach ($all as $word => $last) {
            $this->assertGreaterThanOrEqual(3, $plainStarts[$last] ?? 0, $word.': at least three partner words start with '.$last);
        }

        // the player's trump words: real words of the list that end in a letter no word of the chain list begins with
        $dead = $this->detail('shobdo-shikol')['data'](self::DAY, '')['dead'];
        $this->assertNotEmpty($dead);
        $real = [];
        foreach ($this->content('words-bn') as $rows) {
            $real += array_flip(array_column($rows, 0));
        }
        $begins = $this->content('word-chain-bn')['by_first'];
        foreach ($dead as $first => $list) {
            $this->assertArrayHasKey($first, $by);
            $this->assertLessThanOrEqual(4, count($list));
            foreach ($list as $s) {
                [$word, $last] = explode('|', $s);
                $this->assertArrayHasKey($word, $real);
                $this->assertArrayNotHasKey($word, $all);
                $this->assertArrayNotHasKey($last, $begins, $word.': nothing begins with '.$last);
                $letters = WordGame::letters($word);
                $this->assertStringStartsWith($first, $word);
                $this->assertStringContainsString($last, end($letters));
                $this->assertStringNotContainsString("\u{09CD}", end($letters));
            }
        }
    }

    public function test_opposites_rhymes_and_sentences_are_the_checked_ones(): void
    {
        // opposites: 50 + 60 + 40 pairs, each a row of the file, no word twice
        $known = [];
        foreach ($this->content('antonyms-bn') as $rows) {
            foreach ($rows as [$a, $b]) {
                $known[$a] = $b;
            }
        }
        $pairs = $this->detail('biporit-jor')['data'](self::DAY, '')['pairs'];
        $this->assertSame([50, 60, 40], array_map('count', $pairs));
        $seen = [];
        foreach (array_merge(...$pairs) as [$a, $b]) {
            $this->assertSame($known[$a] ?? null, $b);
            $seen[] = $a;
            $seen[] = $b;
        }
        $this->assertCount(300, array_unique($seen));

        // rhymes: 70 groups as stored, every word in one group only
        $groups = [];
        foreach ($this->content('rhymes-bn') as [$end, $words]) {
            $groups[$end] = $words;
        }
        $sent = $this->detail('chhondo-melao')['data'](self::DAY, '')['groups'];
        $this->assertCount(70, $sent);
        $words = [];
        foreach ($sent as $row) {
            $end = array_shift($row);
            $this->assertSame($groups[$end], $row);
            $this->assertGreaterThanOrEqual(3, count($row), 'a group can make a question');
            array_push($words, ...$row);
        }
        $this->assertSame(count($words), count(array_unique($words)));

        // D500: the lines of প্রবাদ সাজাও are sayings with one known order: every row is a row of the checked proverb list,
        // with its own meaning, sorted by length; nothing loose, nothing with a comma or a dash on a tile
        $checked = [];
        foreach (require database_path('content/proverbs.php') as [$saying, , $meaning]) {
            $checked[$saying] = $meaning;
        }
        $bs = $this->detail('bakyo-sajao');
        $all = $bs['sayings']();
        $this->assertCount(4, $all);
        foreach ($all as $tier => $rows) {
            foreach ($rows as $row) {
                [$saying, $meaning] = explode('|', $row);
                $this->assertSame($checked[$saying] ?? null, $meaning, $saying.': a saying of the checked list, with its meaning');
                $n = count(explode(' ', $saying));
                $this->assertTrue([$n === 3, $n === 4, $n === 5 || $n === 6, $n >= 7][$tier], $saying);
                $this->assertMatchesRegularExpression('/^[\x{0980}-\x{09FF} ]+$/u', $saying);
                $this->assertNotContains($saying, $bs['loose'], $saying.' is said in more than one order');
            }
        }
        foreach ($bs['loose'] as $saying) {
            $this->assertArrayHasKey($saying, $checked, 'a saying left out that is not in the list: '.$saying);
        }
        // the testers' sentences are gone with the free sentences: no line of the game is one of them
        $flat = implode("\n", array_merge(...$all));
        foreach (['খাওয়ার আগে', 'পুজোয় ঠাকুর', 'আমার বন্ধু ছবি'] as $free) {
            $this->assertStringNotContainsString($free, $flat);
        }
        $lists = $bs['data'](self::DAY, '')['lists'];
        $this->assertSame([40, 40, 40, min(40, count($all[3]))], array_map('count', $lists));
        foreach ($lists as $i => $rows) {
            $this->assertSame([], array_diff($rows, $all[$i]));
            $this->assertSame(count($rows), count(array_unique($rows)));
        }
        // the browser's reading: only the saying's own order is right, and the words in their right places are told
        $js = 'let g; globalThis.hpArcade = { mount: (s, d) => { g = d; } };'
            .'await import('.json_encode('file://'.resource_path('js/arcade/games/bakyo-sajao.js')).');'
            .'const w = ["অতি", "লোভে", "তাঁতি", "নষ্ট"]; const perms = (a) => a.length < 2 ? [a] : a.flatMap((x, i) => perms([...a.slice(0, i), ...a.slice(i + 1)]).map((r) => [x, ...r]));'
            .'let ok = 0; for (const line of perms(w)) if (g.read(w, line).ok) ok++;'
            .'const part = g.read(w, ["অতি", "তাঁতি", "লোভে", "নষ্ট"]);'
            .'const twin = g.read(["আগে", "গেলে", "বাঘে", "খায়"], ["আগে", "গেলে", "বাঘে", "খায়"]).ok;'
            .'console.log(JSON.stringify([ok, part.ok, part.at, twin, g.read(w, w.slice(0, 3)).ok]));';
        $run = new \Symfony\Component\Process\Process(['node', '--input-type=module', '-e', $js]);
        $run->run();
        $this->assertTrue($run->isSuccessful(), $run->getErrorOutput());
        $this->assertSame([1, false, [true, false, false, true], true, false], json_decode(trim($run->getOutput()), true), 'one order of 24 is right');
    }

    /** D496: a correct Bengali word order is never marked wrong. */
    public function test_a_sentence_is_right_in_every_order_its_parts_allow(): void
    {
        // D500: no game plays the free sentences now (প্রবাদ সাজাও asks for sayings); the class is kept and still tested
        $o = \App\Arcade\SentenceOrder::class;
        $partsOf = fn (array $words): ?string => ($c = $o::chunks($words)) ? $o::pack($c) : null;
        $parts = $o::chunks(['আমি', 'রোজ', 'স্কুলে', 'যাই']);
        $this->assertSame('আমি|রোজ|স্কুলে|যাই', $o::pack($parts));
        foreach (['আমি রোজ স্কুলে যাই', 'রোজ আমি স্কুলে যাই', 'স্কুলে আমি রোজ যাই'] as $ok) {
            $this->assertTrue($o::accepts($parts, explode(' ', $ok)), $ok);
        }
        $this->assertFalse($o::accepts($parts, explode(' ', 'যাই আমি রোজ স্কুলে')), 'the verb closes the sentence');

        // words that belong together stay together
        $this->assertSame('বইটা|টেবিলের উপর|আছে', $o::pack($o::chunks(['বইটা', 'টেবিলের', 'উপর', 'আছে'])));
        $this->assertSame('বাগানে|লাল গোলাপ|ফুটেছে', $o::pack($o::chunks(['বাগানে', 'লাল', 'গোলাপ', 'ফুটেছে'])));
        $this->assertSame('বৃষ্টিতে|রাস্তা|ভিজে গেছে', $o::pack($o::chunks(['বৃষ্টিতে', 'রাস্তা', 'ভিজে', 'গেছে'])));
        $red = $o::chunks(['বাগানে', 'লাল', 'গোলাপ', 'ফুটেছে']);
        $this->assertTrue($o::accepts($red, ['লাল', 'গোলাপ', 'বাগানে', 'ফুটেছে']));
        $this->assertFalse($o::accepts($red, ['গোলাপ', 'বাগানে', 'লাল', 'ফুটেছে']));

        // what the rule cannot serve is left out: a question, two clauses, a joining word, a call after the verb
        foreach (['তুমি কি চা খাবে', 'হাত ধুয়ে খেতে বসো', 'ভাই আর আমি একসঙ্গে স্কুলে যাই', 'মা আমাকে ডাকছেন এখন', 'সন্ধ্যা নামলে পাখিরা বাসায় ফেরে', 'মা বললেন আগে দুধটা খেয়ে নাও'] as $out) {
            $this->assertNull($o::chunks(explode(' ', $out)), $out);
        }

        // every sentence that is played: its stored order is right, and so is every order of the parts before the last;
        // the browser's reading (bakyo-sajao.js: read) agrees with the server's on each of them
        $cases = [];
        foreach ($this->content('sentences-bn') as $rows) {
            foreach ($rows as [, $words]) {
                if (! ($packed = $partsOf($words))) {
                    continue;
                }
                $parts = array_map(fn ($c) => explode(' ', $c), explode('|', $packed));
                $this->assertSame($words, array_merge(...$parts));
                $this->assertTrue($o::accepts($parts, $words), implode(' ', $words));
                $head = array_slice($parts, 0, -1);
                $turned = array_merge(...array_reverse($head), ...[end($parts)]);
                $this->assertTrue($o::accepts($parts, $turned), implode(' ', $turned));
                $this->assertNotContains(end($words), array_merge(...$head), 'the closing word closes the sentence');
                $front = array_merge(end($parts), ...$head);
                $cases[] = [$o::pack($parts), [[$words, true], [$turned, true], [$front, $o::accepts($parts, $front)]]];
            }
        }
        $this->assertGreaterThanOrEqual(300, count($cases));

        // the play-tester's own lines: each was a right sentence that was refused
        $bs = ['parts' => $partsOf];
        foreach ([['রাতে আকাশে তারা ফোটে', 'রাতে তারা আকাশে ফোটে'], ['চাঁদের আলোয় উঠোন ভরে গেছে', 'উঠোন চাঁদের আলোয় ভরে গেছে'],
            ['স্কুলের বাগানে আমরা নিজেরাই ফুলগাছ লাগিয়েছি', 'আমরা নিজেরাই স্কুলের বাগানে ফুলগাছ লাগিয়েছি']] as [$stored, $said]) {
            $parts = array_map(fn ($c) => explode(' ', $c), explode('|', (string) $bs['parts'](explode(' ', $stored))));
            $this->assertTrue($o::accepts($parts, explode(' ', $said)), $said);
        }
        $this->assertNull($bs['parts'](explode(' ', 'শিক্ষক বললেন কাল সবাই খাতা আনবে')), 'two clauses: left out');
        // pairs that belong together are one part, so a line that pulls them apart is not counted as right
        $this->assertCount(92, $o::OVERRIDES, 'the sentences read by hand live in the class, not in the game\'s file');
        $listed = [];
        foreach ($this->content('sentences-bn') as $rows) {
            foreach ($rows as [, $words]) {
                $listed[implode(' ', $words)] = true;
            }
        }
        foreach ($o::OVERRIDES as $key => $packed) {
            $this->assertArrayHasKey($key, $listed, 'a sentence read by hand that is not in the list: '.$key);
            $this->assertSame($packed, $bs['parts'](explode(' ', $key)));
            if ($packed !== null) {
                $this->assertSame($key, str_replace('|', ' ', $packed), 'the parts are the sentence\'s own words in their own order');
            }
        }
        $sparrow = array_map(fn ($c) => explode(' ', $c), explode('|', $bs['parts'](explode(' ', 'চড়ুই পাখি ঘরে বাসা বাঁধে'))));
        $this->assertTrue($o::accepts($sparrow, explode(' ', 'ঘরে চড়ুই পাখি বাসা বাঁধে')));
        $this->assertFalse($o::accepts($sparrow, explode(' ', 'পাখি ঘরে চড়ুই বাসা বাঁধে')));
        $this->assertCount(301, $cases);
    }

    public function test_every_ladder_is_solvable_in_exactly_the_steps_it_says(): void
    {
        // the graph again, built here on its own: two words are neighbours when one letter (অক্ষর) differs
        $letters = [];
        foreach ($this->content('words-bn') as $rows) {
            foreach ($rows as [$word]) {
                $letters[$word] = WordGame::letters($word);
            }
        }
        $ends = $letters;      // a puzzle starts and ends on a word of words-bn
        // and the short common words of the wider list are rungs too (the play-test: no দাগ, দাস, দাবি, গতি, মতি, চুরি)
        $book = require database_path('content/arcade/accept-bn.php');
        $letters = array_diff_key($letters, array_flip($book['names']));
        $verbs = array_flip($book['verbs']);
        foreach ($book['target'] as $word) {
            $this->assertArrayNotHasKey($word, $verbs);
            if (! isset($letters[$word]) && in_array(count($cl = WordGame::letters($word)), [2, 3], true)) {
                $letters[$word] = $cl;
            }
        }
        foreach (['দাগ', 'দাস', 'দাবি', 'দায়', 'গতি', 'মতি', 'জাতি', 'চুরি', 'চুনি'] as $word) {
            $this->assertArrayHasKey($word, $letters, $word.' is a rung');
        }
        $buckets = [];
        foreach ($letters as $word => $cl) {
            foreach ($cl as $i => $_) {
                $key = $cl;
                $key[$i] = '*';
                $buckets[implode('|', $key)][] = $word;
            }
        }
        $adj = [];
        foreach ($buckets as $group) {
            foreach ($group as $a) {
                foreach ($group as $b) {
                    if ($a !== $b) {
                        $adj[$a][$b] = true;
                    }
                }
            }
        }
        $far = function (string $from) use ($adj): array {
            $dist = [$from => 0];
            $queue = [$from];
            for ($i = 0; $i < count($queue); $i++) {
                foreach ($adj[$queue[$i]] as $next => $_) {
                    if (! isset($dist[$next])) {
                        $dist[$next] = $dist[$queue[$i]] + 1;
                        $queue[] = $next;
                    }
                }
            }

            return $dist;
        };
        $memo = [];
        $d = $this->detail('ek-okkhor-bodol');
        $steps = ['sohoj' => [2], 'majhari' => [3], 'kothin' => [4, 5]];
        $sentWords = explode(' ', $d['data'](self::DAY, 'sohoj')['words']);
        sort($sentWords);
        $nodes = array_keys($adj);
        sort($nodes);
        $this->assertSame($nodes, $sentWords, 'the browser gets exactly the words that have a neighbour');
        $this->assertArrayNotHasKey('words', $d['data'](self::DAY, 'kothin'), 'the words travel once');
        foreach ($steps as $level => $allowed) {
            $path = $d['stages']($level);
            $this->assertCount(60, $path, $level.': sixty stages');
            $this->assertSame(300, $d['pool']($level));
            // every puzzle of the level: the path, and the 300 the daily windows walk through
            $all = $path;
            for ($day = 0; $day < 10; $day++) {
                $slice = $d['data'](Carbon::parse(self::DAY)->addDays($day)->toDateString(), $level)['puzzles'];
                $this->assertCount(30, $slice);
                array_push($all, ...$slice);
            }
            $keys = array_map(fn ($p) => $p[0].'|'.$p[1], $all);
            $this->assertCount(360, array_unique($keys), $level.': 60 on the path and 300 others, none twice');
            foreach ($all as [$from, $to, $n]) {
                $this->assertArrayHasKey($from, $adj);
                $this->assertArrayHasKey($to, $adj);
                $this->assertArrayHasKey($from, $ends);
                $this->assertArrayHasKey($to, $ends);
                $this->assertSame(count($letters[$from]), count($letters[$to]));
                $this->assertLessThanOrEqual(5, count($letters[$from]), 'fits a phone');
                $memo[$from] ??= $far($from);
                $this->assertSame($n, $memo[$from][$to] ?? null, $from.' → '.$to.': the fewest steps');
                $this->assertContains($n, $allowed, $level);
                $this->assertGreaterThanOrEqual(5, count($adj[$from]), $from.': a start with turnings to choose from');
            }
        }
    }

    public function test_the_detective_lines_have_exactly_one_checked_misspelling(): void
    {
        $right = [];
        $first = [];
        $wrongOf = [];
        foreach ($this->content('misspellings-bn') as $rows) {
            foreach ($rows as [$r, $wrong, $note]) {
                $right[$r] = $note;
                $first[$r] = $wrong[0];
                foreach ($wrong as $w) {
                    $wrongOf[$w] = $r;
                    $this->assertArrayNotHasKey($w, $right);
                }
            }
        }
        $check = function (array $case, int $size) use ($right, $wrongOf, $first) {
            $this->assertCount($size, $case['w']);
            $this->assertCount($size, array_unique($case['w']));
            $bad = array_values(array_filter($case['w'], fn ($w) => ! isset($right[$w])));
            $this->assertCount(1, $bad, 'one word only is misspelt: '.implode(' ', $case['w']));
            $this->assertSame($bad[0], $case['w'][$case['i']]);
            $this->assertSame($wrongOf[$bad[0]] ?? null, $case['r'], 'the wrong spelling is one stored for that word');
            $this->assertSame($first[$case['r']], $bad[0], 'the culprit wears its commonest mistake: the one the reason speaks of');
            $this->assertSame($right[$case['r']], $case['n']);
            $this->assertNotContains($case['r'], $case['w'], 'the right spelling is not in the same line');

            return $case['r'];
        };
        $d = $this->detail('banan-goyenda');
        $culprits = [];
        for ($i = 0; $i < 40; $i++) {
            $day = Carbon::parse(self::DAY)->addDays($i)->toDateString();
            $cases = $d['data']($day, '')['cases'];
            $this->assertCount(3, $cases);
            foreach ($cases as $n => $case) {
                $this->assertArrayNotHasKey('i', $case, 'the day\'s answer is not in plain sight');
                $culprits[] = $check(['w' => $case['w']] + json_decode(base64_decode($case['k']), true), [5, 6, 7][$n]);
            }
            $this->assertSame($cases, $d['data']($day, '')['cases'], 'a day never changes');
        }
        $this->assertCount(120, array_unique($culprits), 'no culprit twice in forty days');

        $stages = $d['stages']('');
        $this->assertCount(60, $stages);
        $onPath = [];
        foreach ($stages as $s => $stage) {
            $this->assertCount(3, $stage['cases']);
            foreach ($stage['cases'] as $n => $case) {
                $onPath[] = $check($case, [5, 6, 7][$n] + intdiv($s, 20));
            }
        }
        $this->assertCount(180, array_unique($onPath), 'a word is the culprit once on the path');
        $this->assertLessThan(30 * 1024, strlen(gzencode(json_encode($stages))));
        $this->nfc($stages);
    }

    /** D496: a board of opposites holds few "same word with অ- in front" pairs: the browser tells them by their shared ending. */
    public function test_pairs_matched_by_eye_are_told_apart(): void
    {
        $pairs = array_merge(...array_values($this->content('antonyms-bn')));
        $js = 'let g; globalThis.hpArcade = { mount: (s, d) => { g = d; } };'
            .'await import('.json_encode('file://'.resource_path('js/arcade/games/biporit-jor.js')).');'
            .'console.log(JSON.stringify('.json_encode($pairs, JSON_UNESCAPED_UNICODE).'.filter(g.twin).map((p) => p.join("|"))));';
        $run = new \Symfony\Component\Process\Process(['node', '--input-type=module', '-e', $js]);
        $run->run();
        $this->assertTrue($run->isSuccessful(), $run->getErrorOutput());
        $twins = array_flip(json_decode($run->getOutput(), true));
        foreach (['পরিচিত|অপরিচিত', 'যোগ্য|অযোগ্য', 'শিক্ষিত|অশিক্ষিত', 'শ্রদ্ধা|অশ্রদ্ধা', 'ধর্ম|অধর্ম', 'সক্রিয়|নিষ্ক্রিয়', 'চেনা|অচেনা'] as $pair) {
            if (in_array(explode('|', $pair), $pairs, true)) {
                $this->assertArrayHasKey($pair, $twins, $pair.' is matched by eye');
            }
        }
        foreach (['ভালো|মন্দ', 'দিন|রাত', 'জন্ম|মৃত্যু', 'উদয়|অস্ত', 'আদি|অন্ত', 'গুরু|লঘু'] as $pair) {
            $this->assertContains(explode('|', $pair), $pairs);
            $this->assertArrayNotHasKey($pair, $twins, $pair.' is matched by meaning');
        }
        // enough pairs of the other kind for a day's boards
        $this->assertGreaterThan(150, count($pairs) - count($twins));
    }

    public function test_an_honest_best_run_is_taken_and_an_impossible_one_refused(): void
    {
        // [slug, level, a strong honest score, the seconds it took, a score nobody can reach in ten seconds]
        $runs = [
            ['juktakkhor-goro', '', 770, 75, 2000], ['biporit-jor', '', 900, 100, 2000],
            ['chhondo-melao', '', 1190, 80, 3000], ['bakyo-sajao', '', 1200, 120, 2000], ['ek-okkhor-bodol', 'kothin', 150, 60, 151],
            ['banan-goyenda', '', 100, 20, 101],
        ];
        foreach ($runs as [$slug, $level, $score, $secs, $never]) {
            $u = \App\Models\User::factory()->create(['email_verified_at' => now()]);
            $send = function (int $score, int $secs) use ($u, $slug, $level) {
                $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => $slug, 'level' => $level])->assertOk()->json('token');
                Carbon::setTestNow(now()->addSeconds($secs));

                return $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => $score, 'won' => true]);
            };
            $this->assertNotTrue($send($never, 10)->json('ok'), $slug.': an impossible score is refused');
            $r = $send($score, $secs)->assertOk();
            $this->assertTrue($r->json('ok'), $slug.': an honest best run is taken');
            $this->assertSame($score, $r->json('best'), $slug);
        }
    }
}
