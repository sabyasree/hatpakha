<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Post;
use App\Support\Arcade;
use App\Support\ArcadeDeal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D494, the কুইজ shelf: আগে-পরে, বেশি না কম, কার লেখা? (ready), পার্বণ কুইজ and মানচিত্র (held back, with the reason
 * in their detail files). The rounds are made on the server from the checked lists; these tests prove every question
 * has one answer and that কার লেখা? asks only about pieces it may ask about.
 */
class ArcadeQuizTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-25 10:00:00');
        Cache::flush();
    }

    private function detail(string $slug): array
    {
        return require database_path('arcade/'.$slug.'.php');
    }

    public function test_the_ready_quiz_games_have_their_pages(): void
    {
        foreach (['age-pore' => 'কোনটা আগে ঘটেছিল', 'beshi-na-kom' => 'তিনটে ভুল হলে খেলা শেষ'] as $slug => $text) {
            $g = Arcade::find($slug);
            $this->assertNotNull($g, $slug);
            $this->assertNull($this->detail($slug)['fun'] ?? null, 'the play-tester sets the mark (in the registry, Arcade::FUN), not the author');
            $this->assertSame(Arcade::FUN[$slug], $g['fun'], $slug.': the page carries the play-tester\'s mark from the registry, whatever it is today');
            foreach (['how', 'qa', 'score', 'pool', 'data'] as $key) {
                $this->assertArrayHasKey($key, $g, $slug.' '.$key);
            }
            $this->get('/khela/'.$slug.'/')->assertOk()->assertSee(e($g['how'][0]), false)->assertSee($text, false);
        }
        $this->assertSame(['sohoj', 'majhari', 'kothin'], Arcade::levels(Arcade::find('age-pore')));
        $this->assertSame([''], Arcade::levels(Arcade::find('beshi-na-kom')), 'an endless run: one ramp, no levels');
    }

    /** D496: the two fact quizzes (festivals, the map) could not be vouched for and left the plan; they have no file and no page. */
    public function test_the_two_quizzes_that_could_not_be_vouched_for_are_gone(): void
    {
        foreach (['parbon-quiz', 'manchitro'] as $slug) {
            $this->assertArrayNotHasKey($slug, Arcade::all());
            $this->assertFileDoesNotExist(database_path('arcade/'.$slug.'.php'));
            $this->get('/khela/'.$slug.'/')->assertNotFound();
        }
    }

    public function test_before_or_after_rounds_have_one_answer_and_keep_the_level_rule(): void
    {
        $data = Arcade::find('age-pore')['data'];
        $gaps = ['sohoj' => [100, 9999], 'majhari' => [20, 99], 'kothin' => [2, 19]];
        $shuffled = 0;
        foreach ($gaps as $level => [$min, $max]) {
            $seenLately = [];
            for ($i = 0; $i < 45; $i++) {
                $day = Carbon::parse('2026-12-25')->addDays($i)->toDateString();
                $round = json_decode(base64_decode($data($day, $level)['q']), true);
                $this->assertCount(6, $round['pairs'], "$level $day");
                $this->assertCount(4, $round['order'], "$level $day");
                $texts = [];
                foreach ($round['pairs'] as [$a, $ya, $b, $yb]) {
                    $gap = abs($ya - $yb);
                    $this->assertTrue($gap >= $min && $gap <= $max, "$level $day: $a / $b are $gap years apart");
                    array_push($texts, $a, $b);
                }
                $years = array_column($round['order'], 1);
                $this->assertCount(4, array_unique($years), "$level $day: one true order");
                $sorted = $years;
                sort($sorted);
                $shuffled += $sorted === $years ? 0 : 1;
                $texts = [...$texts, ...array_column($round['order'], 0)];
                $this->assertCount(16, array_unique($texts), "$level $day: no event twice in a round");
                if ($level === 'kothin') {
                    // Hard's four to order are as tight as its pairs, and no event with a soft date is asked there
                    $this->assertLessThanOrEqual(45, max($years) - min($years), "$level $day");
                    $this->assertSame([], array_intersect($texts, ['জোব চার্নকের সুতানুটিতে কুঠি পাতা', 'বঙ্গভঙ্গ রদ']), "$level $day");
                }
                // an event rests: nothing of today was asked in the last three days
                foreach (array_slice($seenLately, -4) as $earlier) {
                    $this->assertLessThanOrEqual(2, count(array_intersect($texts, $earlier)), "$level $day: too much of a recent round again");
                }
                $seenLately[] = $texts;
            }
        }
        $this->assertGreaterThan(100, $shuffled, 'the four to put in order are not handed over in order');
        // a day's round is the same when it is made again later, with newer days in the ledger
        $again = $this->detail('age-pore')['data'];
        $this->assertSame($data('2027-01-03', 'kothin'), $again('2027-01-03', 'kothin'));
    }

    /** After the play-test: an event must name one year; the পথ gives three kinds of stage from the same checked list. */
    public function test_before_or_after_names_one_year_and_has_a_path(): void
    {
        $file = require database_path('content/arcade/quiz-before-after.php');
        $names = array_column($file, 0);
        $this->assertNotContains('ভারত শাসন আইন', $names, 'there were Acts of 1858, 1919 and 1935');
        $this->assertNotContains('জার্মানির একীকরণ', $names, '1871 or 1990');
        $this->assertContains('বিসমার্কের আমলে জার্মানির একীকরণ', $names);
        $this->assertContains('ঢাকায় একুশে ফেব্রুয়ারির ভাষা আন্দোলন', $names);
        $g = Arcade::find('age-pore');
        $this->assertSame(60, $g['path']);
        $easy = ($g['data'])('2026-12-25', 'sohoj');
        $this->assertArrayNotHasKey('ev', ($g['data'])('2026-12-25', 'kothin'), 'the list travels once');
        // the events of the পথ: every event of the file with its year; the texts are not in order of time
        $years = json_decode(base64_decode($easy['ev']['y']), true);
        $this->assertCount(count($file), $easy['ev']['t']);
        $want = array_column($file, 1, 0);
        $soft = 0;
        foreach ($easy['ev']['t'] as $i => $text) {
            $this->assertSame($want[$text], abs($years[$i]), $text);
            $soft += $years[$i] < 0 ? 1 : 0;
        }
        $this->assertSame(2, $soft, 'two events are kept out of Hard');
        $sorted = array_map('abs', $years);
        sort($sorted);
        $this->assertNotSame($sorted, array_map('abs', $years));
        $this->assertStringNotContainsString('1947', json_encode($easy['ev']['t']).$easy['ev']['y'], 'no year to read in the page source');
        $js = file_get_contents(resource_path('js/arcade/games/age-pore.js'));
        $this->assertStringContainsString('Math.ceil(full * .72)', $js, 'five pairs and two placed (74) is two stars');
        $this->assertStringContainsString("kothin: [2, 19, 3, 45]", $js, 'the পথ keeps the level rule of the day\'s round');
        $this->assertStringContainsString("ctx.store.set('t' + ctx.level + ctx.stage, tries + 1)", $js, 'a stage played again asks new questions');
        $this->get('/khela/age-pore/')->assertOk()->assertSee('data-mode="path"', false);
    }

    public function test_more_or_less_deals_a_mixed_slice_of_clear_pairs(): void
    {
        $g = Arcade::find('beshi-na-kom');
        $this->assertGreaterThanOrEqual(ArcadeDeal::MIN_ENDLESS_ITEMS, ($g['pool'])(''));
        $one = ($g['data'])('2026-12-25', '');
        $two = ($g['data'])('2026-12-26', '');
        $this->assertSame($one, ($g['data'])('2026-12-25', ''), 'the same slice all day');
        $this->assertNotSame($one['p'], $two['p'], 'another slice the next day');
        // three tiers of pairs, then the "more than double?" questions that the top of the ramp alternates with
        $this->assertSame([90, 70, 40, 40], array_map('count', $one['p']));
        $this->assertLessThan(30000, strlen(gzencode(json_encode($one))), 'a slice, not the list');
        $file = require database_path('content/arcade/quiz-higher-lower.php');
        $cats = array_keys($file['categories']);
        $value = [];
        foreach ($file['pairs'] as $rows) {
            foreach ($rows as [$cat, $a, $va, $b, $vb]) {
                $value[$cat][$a] = $va;
                $value[$cat][$b] = $vb;
            }
        }
        foreach ($one['p'] as $tier => $rows) {
            $per = [];
            foreach ($rows as $row) {
                [$c, $a, $figA, $b, $figB, $bMore] = $row;
                $this->assertArrayHasKey($c, $one['c']);
                $cat = $cats[$c];
                $this->assertNotSame($a, $b);
                $va = $value[$cat][$a];
                $vb = $value[$cat][$b];
                $this->assertSame($vb > $va ? 1 : 0, $bMore, "$a / $b");
                // what the player reads after answering must show the difference: two figures that read the same
                // would make a right answer look like a coin flip
                $this->assertNotSame($figA, $figB, "$a / $b read the same: $figA");
                $ratio = max($va, $vb) / min($va, $vb);
                // D506 (re-test C): a close pair with a give-away side is asked in the middle tier, never as "কঠিন": the
                // largest of its kind in the list (Jupiter, uranium, Everest), K2, or a plain unit beside a figure in it
                $given = in_array(array_search(max($value[$cat]), $value[$cat], true), [$a, $b], true) || in_array('কে-টু', [$a, $b], true)
                    || (in_array($cat, ['len', 'wt'], true) && array_intersect([$a, $b], ['এক সেন্টিমিটার', 'এক মিটার', 'এক কিলোমিটার', 'এক গ্রাম', 'এক কিলোগ্রাম', 'এক কুইন্টাল', 'এক টন']) !== []);
                if ($tier === 2) {
                    $this->assertFalse($given, "$a / $b is a give-away, not a hard pair");
                }
                if ($tier < 3) {
                    $this->assertTrue([$ratio >= 2, ($ratio >= 1.3 && $ratio < 2) || ($given && $ratio > 1), $ratio < 1.3 && $ratio > 1][$tier], "$a / $b in tier $tier");
                } else {
                    // "more than double?": far from the line either way
                    $this->assertSame($ratio > 2 ? 1 : 0, $row[6], "$a / $b");
                    $this->assertTrue($ratio >= 2.5 || $ratio <= 1.6, "$a / $b: $ratio is too near double");
                    $this->assertSame(1, $bMore, 'the larger one is the lower card');
                }
                // after the play-test: no coin flips. Atomic numbers that are neighbours are not asked (gold 79, platinum 78)
                if ($cat === 'atom') {
                    $this->assertGreaterThanOrEqual(8, abs($va - $vb), "$a / $b");
                }
                $per[$cat] = ($per[$cat] ?? 0) + 1;
            }
            $this->assertLessThanOrEqual(intdiv(count($rows), 3) + 1, max($per), 'a run is a mix of subjects');
            if ($tier < 3) {
                $this->assertLessThanOrEqual(intdiv(count($rows), 5) + 1, $per['atom'] ?? 0, 'the top of the ramp is not a table of elements');
            }
        }
        // the four the tester named are never in the hard tier, on any of thirty days
        foreach (range(0, 29) as $i) {
            foreach (($g['data'])(Carbon::parse('2026-12-25')->addDays($i)->toDateString(), '')['p'][2] as $row) {
                $pair = [$row[1], $row[3]];
                sort($pair);
                foreach ([['আকোঙ্কাগুয়া', 'কে-টু'], ['বৃহস্পতি', 'শনি'], ['ইউরেনিয়াম', 'সোনা'], ['এক গজ', 'এক মিটার']] as $named) {
                    sort($named);
                    $this->assertNotSame($named, $pair);
                }
            }
        }
        // D500: no thing twice in a run. The day's slice lets a run go on for 40 questions with two new things each time
        $used = [];
        for ($n = 0; $n < 40; $n++) {
            $want = $n < 8 ? 0 : ($n < 18 ? 1 : ($n % 2 ? 3 : 2));
            $row = null;
            foreach (array_unique([$want, 2, 1, 3, 0]) as $tier) {
                foreach ($one['p'][$tier] as $r) {
                    if (! isset($used[$r[1]]) && ! isset($used[$r[3]])) {
                        $row = $r;
                        break 2;
                    }
                }
            }
            $this->assertNotNull($row, 'question '.($n + 1).': the day has a pair of two new things');
            $used[$row[1]] = $used[$row[3]] = true;
        }
        $js = (string) file_get_contents(resource_path('js/arcade/games/beshi-na-kom.js'));
        $this->assertStringContainsString('!things.has(r[1]) && !things.has(r[3])', $js, 'the game takes only pairs of two things new to the run');
        $this->assertStringNotContainsString('কাছাকাছি', $js, 'measured pairs are 10% or more apart: no tier is called close');
        // two figures of one pair are written the same way (never "১০.৫ হাজার" beside ৭,০৯৬)
        foreach (array_merge(...$one['p'], ...$two['p']) as $row) {
            if (str_contains($row[2], 'বর্গকিমি')) {
                $this->assertStringNotContainsString('হাজার', $row[2].$row[4]);
                $short = fn (string $f): bool => str_contains($f, 'লক্ষ') || str_contains($f, 'কোটি');
                $this->assertTrue($short($row[2]) === $short($row[4]) || str_contains($row[2].$row[4], 'কোটি'), $row[2].' / '.$row[4]);
            }
        }
        // Neptune's year: one round figure (two NASA figures differ by under 1%), cited in the file
        $this->assertStringContainsString('neptunefact.html', $file['categories']['pyear'][3]);
        foreach ($file['pairs'] as $rows) {
            foreach ($rows as $r) {
                if ($r[0] === 'pyear' && in_array('নেপচুন', [$r[1], $r[3]], true)) {
                    $this->assertContains(60000, [$r[2], $r[4]]);
                    $this->assertGreaterThanOrEqual(1.9, max($r[2], $r[4]) / min($r[2], $r[4]), 'no pair turns on the disagreement');
                }
            }
        }
        $this->assertFalse(($g['fair'])(['atom', 'সোনা', 79, 'প্ল্যাটিনাম', 78]));
        $this->assertTrue(($g['fair'])(['atom', 'লোহা', 26, 'সোনা', 79]));
        // the headline and the buttons ask the same thing: the measure above, "more or less" on the card
        $js = file_get_contents(resource_path('js/arcade/games/beshi-na-kom.js'));
        $this->assertStringContainsString('বেশি, না কম?', $js);
        $this->assertStringContainsString('দ্বিগুণের বেশি', $js);
        foreach ($one['c'] as [$headline, $noun]) {
            $this->assertStringNotContainsString('?', $headline, 'the headline names the measure; the card asks');
            $this->assertNotSame('', $noun);
        }
    }

    private function piece(Author $author, int $n, array $with = []): Post
    {
        $post = new Post;
        $post->forceFill($with + [
            'slug' => 'kl-'.$author->id.'-'.$n, 'title' => 'লেখার নাম '.$author->id.'-'.$n,
            'body_html' => '<p>'.'এই লেখার প্রথম লাইন, নম্বর '.$author->id.'-'.$n.' বেশ লম্বা করে লেখা।</p><p>দ্বিতীয় লাইন।</p>',
            'format' => 'prose', 'language' => 'bn', 'status' => 'published', 'published_at' => Carbon::parse('2026-11-01 08:00:00')->addDays($n),
        ])->save();
        $post->authors()->attach($author->id, ['position' => 0]);

        return $post;
    }

    private function writer(int $n, array $with = []): Author
    {
        return Author::create($with + ['slug' => 'kl-writer-'.$n, 'display_name' => 'Writer '.$n, 'display_name_bn' => 'লেখক নম্বর '.$n, 'is_guest' => true, 'is_desk' => false]);
    }

    public function test_who_wrote_it_hides_itself_until_there_are_enough_pieces(): void
    {
        $this->assertNull(Arcade::find('kar-lekha'), 'no pieces: no game');
        $this->get('/khela/kar-lekha/')->assertNotFound();
        // 39 pieces by 8 writers: still closed
        $writers = array_map(fn (int $n) => $this->writer($n), range(1, 8));
        foreach (range(0, 38) as $i) {
            $this->piece($writers[$i % 8], $i);
        }
        Cache::flush();
        $this->assertArrayNotHasKey('ready', $this->detail('kar-lekha'));
        // the 40th opens it
        $this->piece($writers[7], 39);
        Cache::flush();
        $this->assertTrue($this->detail('kar-lekha')['ready']);
    }

    public function test_who_wrote_it_asks_only_about_real_bylines_and_gives_one_right_name(): void
    {
        $writers = array_map(fn (int $n) => $this->writer($n), range(1, 9));
        foreach (range(0, 44) as $i) {
            $this->piece($writers[$i % 9], $i);
        }
        // pieces that must never be asked
        $desk = $this->writer(50, ['is_desk' => true, 'display_name_bn' => 'হাতপাখা ডেস্ক']);
        $optedOut = $this->writer(51, ['social_tag_opt_out' => true, 'display_name_bn' => 'আড়ালের লেখক']);
        $mail = $this->writer(52, ['display_name' => 'someone@example.com', 'display_name_bn' => null]);
        $never = [
            $this->piece($desk, 1), $this->piece($optedOut, 1), $this->piece($mail, 1),
            $this->piece($writers[0], 100, ['status' => 'draft']), $this->piece($writers[0], 101, ['noindex' => true]),
            $this->piece($writers[0], 102, ['ai_drafted_at' => now()]), $this->piece($writers[0], 103, ['language' => 'en']),
            $this->piece($writers[0], 104, ['published_at' => Carbon::parse('2027-01-05')]),
        ];
        $two = $this->piece($writers[1], 105);
        $two->authors()->attach($writers[2]->id, ['position' => 1]);
        $never[] = $two;
        Cache::flush();
        Arcade::flush();
        $d = $this->detail('kar-lekha');
        $this->assertTrue($d['ready']);
        $this->assertSame(45, ($d['pool'])('sohoj'));
        $banned = array_map(fn (Post $p) => $p->title, $never);
        $names = Author::whereIn('id', array_map(fn ($w) => $w->id, $writers))->get()->map->publicName()->all();
        $asked = [];
        foreach (range(0, 11) as $i) {
            $day = Carbon::parse('2026-12-25')->addDays($i)->toDateString();
            foreach (['sohoj' => 4, 'majhari' => 4, 'kothin' => 6] as $level => $options) {
                $round = json_decode(base64_decode((($d['data'])($day, $level))['q']), true);
                $this->assertCount(5, $round, "$day $level");
                foreach ($round as $q) {
                    $this->assertNotContains($q['title'], $banned);
                    $this->assertCount($options, $q['options']);
                    $this->assertCount($options, array_unique($q['options']));
                    $this->assertEmpty(array_diff($q['options'], $names), 'only real bylines are offered');
                    $post = Post::where('title', $q['title'])->firstOrFail();
                    $this->assertSame($post->authors->first()->publicName(), $q['options'][$q['right']]);
                    $this->assertSame($level !== 'sohoj', $q['line']);
                    $this->assertSame($level === 'sohoj' ? $post->title : 'এই লেখার প্রথম লাইন, নম্বর '.substr($post->slug, 3).' বেশ লম্বা করে লেখা।', $q['clue']);
                    $this->assertStringEndsWith('/', $q['url']);
                    $asked[$level][] = $q['title'];
                }
            }
        }
        // nine days of five use every piece once before any comes back
        $this->assertCount(45, array_unique(array_slice($asked['sohoj'], 0, 45)));
        $this->get('/khela/kar-lekha/')->assertOk()->assertSee('লেখককে বেছে নিন', false);
    }

    public function test_the_quiz_files_are_clean(): void
    {
        foreach (['age-pore', 'beshi-na-kom', 'kar-lekha'] as $slug) {
            $text = file_get_contents(database_path('arcade/'.$slug.'.php'));
            $this->assertSame($text, \Normalizer::normalize($text, \Normalizer::FORM_C), $slug.' is NFC');
        }
        foreach (['age-pore', 'beshi-na-kom', 'kar-lekha'] as $slug) {
            $js = file_get_contents(resource_path('js/arcade/games/'.$slug.'.js'));
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", $js);
            $this->assertStringContainsString('short:', $js, $slug.' has a short round for পাঁচমিশালি');
            // the shell's listeners and timers only, so a round always stops (docs/ARCADE.md 6)
            foreach (['setInterval(', 'requestAnimationFrame(', 'addEventListener(', 'localStorage'] as $bare) {
                $this->assertStringNotContainsString($bare, $js, $slug.' uses the shell for '.$bare);
            }
            $this->assertDoesNotMatchRegularExpression('/#[0-9a-fA-F]{6}\b/', $js, $slug.': colours come from the palette variables');
        }
    }
}
