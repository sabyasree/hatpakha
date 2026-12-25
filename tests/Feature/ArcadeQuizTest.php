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

    public function test_more_or_less_deals_a_mixed_slice_of_clear_pairs(): void
    {
        $g = Arcade::find('beshi-na-kom');
        $this->assertGreaterThanOrEqual(ArcadeDeal::MIN_ENDLESS_ITEMS, ($g['pool'])(''));
        $one = ($g['data'])('2026-12-25', '');
        $two = ($g['data'])('2026-12-26', '');
        $this->assertSame($one, ($g['data'])('2026-12-25', ''), 'the same slice all day');
        $this->assertNotSame($one['p'], $two['p'], 'another slice the next day');
        $this->assertSame([60, 50, 40], array_map('count', $one['p']));
        $this->assertLessThan(30000, strlen(gzencode(json_encode($one))), 'a slice, not the list');
        foreach ($one['p'] as $tier => $rows) {
            $per = [];
            foreach ($rows as [$cat, $a, $va, $b, $vb]) {
                $this->assertArrayHasKey($cat, $one['c']);
                $this->assertNotSame($a, $b);
                $ratio = max($va, $vb) / min($va, $vb);
                $this->assertTrue([$ratio >= 2, $ratio >= 1.3 && $ratio < 2, $ratio < 1.3 && $ratio > 1][$tier], "$a / $b in tier $tier");
                $per[$cat] = ($per[$cat] ?? 0) + 1;
            }
            $this->assertLessThanOrEqual(intdiv(count($rows), 3) + 1, max($per), 'a run is a mix of subjects');
        }
        // only atomic numbers are shown without "প্রায়"
        $exact = array_values(array_filter($one['c'], fn (array $c) => $c[2] === 0));
        $this->assertCount(1, $exact);
        $this->assertSame('পারমাণবিক সংখ্যা', $exact[0][1]);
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
