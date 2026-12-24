<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\ActivityPacks;
use App\Support\Printables;
use App\Support\Tools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * The free printable activity packs in English (App\Support\ActivityPacks): one page per occasion and a hub. The sheets
 * are drawn in the browser; their rules (a maze always has a way through, a scramble is the same letters, the code reads
 * back, the pictures are sound grids) are checked in tests/js/pack.check.mjs, which this test runs on every pack's data.
 */
class ActivityPacksTest extends TestCase
{
    use RefreshDatabase;

    /** Brand, character, film and league names that must never be on a pack (whole words). */
    private const FORBIDDEN = ['Disney', 'Pixar', 'Marvel', 'Pokemon', 'Pokémon', 'Barbie', 'Lego', 'Crayola', 'Mickey', 'Elsa', 'Frozen', 'Grinch', 'Rudolph', 'Frosty',
        'Elf on the Shelf', 'Peeps', 'Hershey', 'Snoopy', 'Peanuts', 'Minecraft', 'Roblox', 'Bluey', 'Super Bowl', 'NFL', 'Sesame', 'Hallmark', 'Sharpie', 'Play-Doh'];

    private const SLUGS = ['valentines-day-activities', '100th-day-of-school-activities', 'st-patricks-day-activities', 'easter-activities', 'spring-activities',
        'earth-day-activities', 'mothers-day-activities', 'end-of-school-year-activities', 'summer-activities', 'fourth-of-july-activities', 'back-to-school-activities',
        'fall-activities', 'halloween-activities', 'thanksgiving-activities', 'christmas-activities', 'winter-activities'];

    public function test_the_sixteen_packs_are_the_ones_planned(): void
    {
        $slugs = ActivityPacks::slugs();
        $this->assertEqualsCanonicalizing(self::SLUGS, $slugs);
        $this->assertSame(count($slugs), count(array_unique($slugs)));
        $this->assertSame(['Winter', 'Spring', 'Summer', 'Fall', 'December'], array_keys(ActivityPacks::SEASONS));
    }

    public function test_every_pack_opens_with_the_slash_and_redirects_without(): void
    {
        $titles = [];
        $heads = [];
        foreach (ActivityPacks::slugs() as $slug) {
            $p = ActivityPacks::load($slug);
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->get('/'.$slug)->assertRedirect(url('/'.$slug).'/');
            $this->assertStringContainsString('<html lang="en">', $html, $slug);
            $this->assertStringContainsString('content="en_US"', $html, $slug);
            $this->assertStringContainsString('<title>'.e($p['title']).' | Hatpakha</title>', $html, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertStringContainsString(e($p['h1']), $html, $slug);
            $this->assertStringContainsString('data-tool="pack" lang="en"', $html, $slug);
            $this->assertSame(1, substr_count($html, 'class="tl-print"'), $slug);
            $titles[] = $p['title'];
            $heads[] = $p['h1'];
            // the words the page script draws from are the pack's own, sent as data (never run as a script)
            $this->assertMatchesRegularExpression('/<script type="application\/json" data-pk-data>(.*?)<\/script>/s', $html, $slug);
            preg_match('/<script type="application\/json" data-pk-data>(.*?)<\/script>/s', $html, $m);
            $data = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame($p['words'], $data['words'], $slug);
            $this->assertSame($p['picture']['rows'], $data['picture']['rows'], $slug);
            $this->assertSame(ActivityPacks::SHAPES[$p['shape']], $data['shape'], $slug);
            // the questions, word for word, on the page and in its FAQPage data
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $slug);
            $this->assertStringContainsString('"@type":"BreadcrumbList"', $html, $slug);
            foreach ($p['faq'] as [$q]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
            }
            // the matching bingo page and the two tools are linked; the pack's own hub too
            foreach ([$p['bingo'], 'word-search-maker', 'name-tracing-worksheet', ActivityPacks::HUB] as $to) {
                $this->assertStringContainsString('href="'.url('/'.$to).'/"', $html, $slug.' → '.$to);
            }
        }
        $this->assertSame(count($titles), count(array_unique($titles)), 'every pack has its own title');
        $this->assertSame(count($heads), count(array_unique($heads)), 'every pack has its own h1');
    }

    public function test_the_controls_come_before_the_first_ad_and_no_script_is_inline(): void
    {
        $html = $this->get('/halloween-activities/')->getContent();
        foreach (['name="pk-level" value="easy"', 'name="pk-level" value="medium"', 'name="pk-level" value="hard"', 'name="pk-paper" value="letter"', 'name="pk-paper" value="a4"',
            'data-pk-new', 'data-pk-print', 'data-pk-answers', 'data-pk-step="-1"', 'data-pk-step="1"'] as $c) {
            $this->assertStringContainsString($c, $html, $c);
        }
        foreach (array_keys(ActivityPacks::SHEETS) as $k) {
            $this->assertStringContainsString('data-pk-sheet="'.$k.'"', $html, $k);
        }
        // ads only after the tool and its controls (D433)
        $after = strpos($html, 'class="tl-after');
        $this->assertNotFalse($after);
        $this->assertLessThan($after, strrpos($html, 'data-pk-sheet='));
        $this->assertLessThan($after, strrpos($html, 'data-pk-new'));
        $this->assertFalse(strpos(substr($html, strpos($html, 'data-tl-bench'), $after - strpos($html, 'data-tl-bench')), 'class="tl-ad'), 'no ad inside the bench');
        $this->assertGreaterThan($after, strpos($html, 'class="tl-ad'));
        // CSP: no inline event handlers; the only script without a nonce or src in the tool is the JSON data block
        $this->assertDoesNotMatchRegularExpression('/\son(click|change|input|load)=/i', $html);
        $tool = substr($html, strpos($html, 'data-tool="pack"'), $after - strpos($html, 'data-tool="pack"'));
        $this->assertSame(1, substr_count($tool, '<script'));
        $this->assertStringContainsString('<script type="application/json" data-pk-data>', $tool);
    }

    public function test_the_hub_lists_every_pack_by_time_of_year(): void
    {
        $html = $this->get('/'.ActivityPacks::HUB.'/')->assertOk()->getContent();
        $this->get('/'.ActivityPacks::HUB)->assertRedirect(url('/'.ActivityPacks::HUB).'/');
        $this->assertStringContainsString('<title>Printable Activity Sheets for Kids: Free Packs | Hatpakha</title>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('"@type":"ItemList"', $html);
        // D484: the season we are in comes first, then the year in its order from there
        $names = array_keys(ActivityPacks::SEASONS);
        $month = (int) now('America/New_York')->format('n');
        $first = $month === 12 ? 'December' : ($month <= 2 ? 'Winter' : ($month <= 5 ? 'Spring' : ($month <= 8 ? 'Summer' : 'Fall')));
        $from = array_search($first, $names, true);
        $at = 0;
        foreach ([...array_slice($names, $from), ...array_slice($names, 0, $from)] as $season) {
            $list = ActivityPacks::SEASONS[$season];
            $next = strpos($html, 'id="s-'.strtolower($season).'"');
            $this->assertGreaterThan($at, $next, $season.' comes in the order of the year, from the season we are in');
            $at = $next;
            foreach ($list as $slug) {
                $this->assertGreaterThan($at, strpos($html, 'href="'.url('/'.$slug).'/"', $at), $slug.' is under '.$season);
                $this->assertStringContainsString(e(ActivityPacks::load($slug)['h1']), $html, $slug);
            }
        }
    }

    public function test_the_packs_are_on_the_printables_hub_and_in_the_sitemap(): void
    {
        $hub = $this->get('/free-printables/')->assertOk()->getContent();
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $this->assertStringContainsString('Activity packs', $hub);
        foreach (ActivityPacks::reservedSlugs() as $slug) {
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $hub, $slug.' on /free-printables/');
            $this->assertSame(1, substr_count($xml, '<loc>'.url('/'.$slug).'/</loc>'), $slug.' in the sitemap, once');
        }
    }

    public function test_a_piece_cannot_take_a_packs_address(): void
    {
        $this->assertSame([ActivityPacks::HUB, ...ActivityPacks::slugs()], ActivityPacks::reservedSlugs());
        foreach (['printable-activities', 'halloween-activities', '100th-day-of-school-activities'] as $slug) {
            $post = Post::create(['title' => 'W', 'slug' => $slug, 'status' => 'draft', 'body_html' => '<p>x</p>']);
            $this->assertSame($slug.'-2', $post->slug);
        }
        // and no pack's address is one another page already owns
        $this->assertSame([], array_values(array_intersect(ActivityPacks::reservedSlugs(), [...Printables::reservedSlugs(), ...Tools::reservedSlugs()])));
    }

    public function test_every_pack_has_its_own_words_in_the_right_shape(): void
    {
        foreach (ActivityPacks::slugs() as $slug) {
            $p = ActivityPacks::load($slug);
            foreach (['title', 'description', 'name', 'h1', 'h1More', 'lead', 'what', 'when', 'shape', 'bingo', 'words', 'scramble', 'make', 'messages', 'greeting', 'picture', 'ideas', 'faq'] as $key) {
                $this->assertNotEmpty($p[$key] ?? null, $slug.' '.$key);
            }
            // the lengths the other English pages keep (BingoThemesTest)
            $this->assertLessThanOrEqual(60, mb_strlen($p['title'].' | Hatpakha'), $slug);
            $this->assertGreaterThanOrEqual(120, mb_strlen($p['description']), $slug);
            $this->assertLessThanOrEqual(155, mb_strlen($p['description']), $slug);
            $this->assertStringContainsString('Free Printable', $p['title'], $slug);
            $this->assertArrayHasKey($p['shape'], ActivityPacks::SHAPES, $slug);
            $this->assertContains($p['bingo'], Printables::BINGO_THEMES, $slug);
            // words: 16 for the word search, 8 to scramble, capital letters only, none twice
            $this->assertCount(16, $p['words'], $slug);
            $this->assertCount(8, $p['scramble'], $slug);
            foreach ([...$p['words'], ...$p['scramble']] as $w) {
                $this->assertMatchesRegularExpression('/^[A-Z]{2,12}$/', $w, $slug.' '.$w);
            }
            $this->assertSame(16, count(array_unique($p['words'])), $slug);
            $this->assertSame(8, count(array_unique($p['scramble'])), $slug);
            $this->assertMatchesRegularExpression('/^[A-Z]+( [A-Z]+)*$/', $p['make'], $slug);
            $this->assertLessThanOrEqual(20, strlen($p['make']), $slug);
            $this->assertGreaterThanOrEqual(1, count($p['messages']), $slug);
            foreach ($p['messages'] as $msg) {
                $this->assertMatchesRegularExpression('/^[A-Z]+( [A-Z]+)*$/', $msg, $slug);
                $this->assertLessThanOrEqual(46, strlen($msg), $slug.': a message fits the sheet');
            }
            $this->assertLessThanOrEqual(3, count($p['greeting']), $slug);
            // the picture: a key of color names and rows of its digits, all the same length
            $pic = $p['picture'];
            $this->assertNotEmpty($pic['name'], $slug);
            $this->assertLessThanOrEqual(9, count($pic['key']), $slug);
            $width = strlen($pic['rows'][0]);
            foreach ($pic['rows'] as $row) {
                $this->assertSame($width, strlen($row), $slug);
                $this->assertSame('', trim($row, implode('', array_keys($pic['key']))), $slug.': only digits the key names');
            }
            $this->assertCount(3, $p['ideas'], $slug);
            $this->assertGreaterThanOrEqual(5, count($p['faq']), $slug);
            $this->assertLessThanOrEqual(6, count($p['faq']), $slug);
        }
    }

    /** D432: a pack is not a copy of another with the name changed: no paragraph, question or line is shared. */
    public function test_no_paragraph_is_shared_between_packs(): void
    {
        $seen = [];
        foreach (ActivityPacks::slugs() as $slug) {
            $p = ActivityPacks::load($slug);
            $texts = [$p['title'], $p['description'], $p['h1'], $p['lead'], $p['what'], $p['when'], $p['make'], ...$p['messages'],
                ...array_merge(...$p['ideas']), ...array_merge(...$p['faq'])];
            foreach ($texts as $t) {
                $key = mb_strtolower(trim($t));
                $this->assertArrayNotHasKey($key, $seen, $slug.' repeats '.($seen[$key] ?? '').': '.$t);
                $seen[$key] = $slug;
            }
        }
        // sentences too: no full sentence of a guide or an answer appears in two packs
        $sentences = [];
        foreach (ActivityPacks::slugs() as $slug) {
            $p = ActivityPacks::load($slug);
            $body = implode(' ', [$p['lead'], ...array_column($p['ideas'], 1), ...array_column($p['faq'], 1)]);
            foreach (array_unique(preg_split('/(?<=[.!?])\s+/', $body)) as $s) {
                if (mb_strlen($s) < 40) {
                    continue;
                }
                $this->assertArrayNotHasKey($s, $sentences, $slug.' and '.($sentences[$s] ?? '').' share: '.$s);
                $sentences[$s] = $slug;
            }
        }
    }

    public function test_no_brand_or_character_name_is_on_a_pack(): void
    {
        foreach (ActivityPacks::slugs() as $slug) {
            $file = (string) file_get_contents(resource_path('packs/'.$slug.'.php'));
            $html = $this->get('/'.$slug.'/')->getContent();
            foreach (self::FORBIDDEN as $word) {
                $this->assertDoesNotMatchRegularExpression('/\b'.preg_quote($word, '/').'\b/iu', $file, $slug.' has "'.$word.'" in its words file');
                $this->assertDoesNotMatchRegularExpression('/\b'.preg_quote($word, '/').'\b/iu', $html, $slug.' shows "'.$word.'"');
            }
        }
    }

    /** A date is given only where it is a fixed rule; the occasions that move say so. */
    public function test_dates_are_given_only_where_they_are_a_rule(): void
    {
        $fixed = ['valentines-day-activities' => 'February 14', 'st-patricks-day-activities' => 'March 17', 'earth-day-activities' => 'April 22',
            'mothers-day-activities' => 'second Sunday of May', 'fourth-of-july-activities' => 'July 4', 'halloween-activities' => 'October 31',
            'thanksgiving-activities' => 'fourth Thursday of November', 'christmas-activities' => 'December 25'];
        foreach (ActivityPacks::slugs() as $slug) {
            $p = ActivityPacks::load($slug);
            if (isset($fixed[$slug])) {
                $this->assertStringContainsString($fixed[$slug], $p['when'], $slug);
            } else {
                $this->assertDoesNotMatchRegularExpression('/\b(January|February|March|April|May|June|July|August|September|October|November|December) \d/', $p['when'].' '.$p['lead'], $slug.' gives no day of a month');
            }
        }
        foreach (['easter-activities', '100th-day-of-school-activities'] as $slug) {
            $this->assertMatchesRegularExpression('/[Cc]heck (a|your school) calendar/', ActivityPacks::load($slug)['when'], $slug);
        }
        $this->assertStringNotContainsString(' 20', implode(' ', array_map(fn ($s) => ActivityPacks::load($s)['when'], ActivityPacks::slugs())), 'no year on a pack');
    }

    public function test_the_maze_scramble_code_and_picture_rules_pass_for_every_pack(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $file = tempnam(sys_get_temp_dir(), 'packs');
        file_put_contents($file, json_encode(array_map(fn ($s) => ActivityPacks::load($s), ActivityPacks::slugs())));
        $p = new Process([$node, base_path('tests/js/pack.check.mjs'), $file], base_path());
        $p->run();
        @unlink($file);
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }
}
