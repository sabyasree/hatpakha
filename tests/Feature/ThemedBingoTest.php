<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * D432: the themed bingo pages. Each is the bingo card generator opened on its own word list, at its own address, with
 * its own title, guide and questions (FAQPage data word for word), linked from the plain generator and from each other.
 */
class ThemedBingoTest extends TestCase
{
    use RefreshDatabase;

    private const THEMES = ['bridal-shower-bingo', 'baby-shower-bingo', 'christmas-bingo', 'classroom-bingo'];

    public function test_each_theme_is_its_own_page_with_its_words_and_questions(): void
    {
        $titles = [];
        foreach (self::THEMES as $slug) {
            $w = Printables::content($slug)['words'];
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertStringContainsString('<title>'.e($w['title']).' | Hatpakha</title>', $html, $slug);
            $this->assertStringContainsString('<meta name="description" content="'.e($w['description']).'"', $html, $slug);
            $this->assertLessThanOrEqual(155, mb_strlen($w['description']), $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertMatchesRegularExpression('/<h1[^>]*>'.preg_quote(e($w['h1']), '/').'<\/h1>/', $html, $slug);
            $this->assertStringContainsString('<html lang="en">', $html);
            $this->assertStringContainsString('data-tool="bingo" lang="en"', $html, $slug);
            $this->assertStringContainsString('data-bg-theme="'.$slug.'"', $html, $slug);

            // the questions: 5 to 7, each on the page and in the FAQPage data
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $slug);
            $this->assertGreaterThanOrEqual(5, count($w['faq']), $slug);
            $this->assertLessThanOrEqual(7, count($w['faq']), $slug);
            foreach ($w['faq'] as [$q]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
            }
            $this->assertNotEmpty($w['steps'], $slug);
            foreach ($w['guide'] as [$heading]) {
                $this->assertStringContainsString(e($heading), $html, $slug);
            }

            // opens in "My own words" with the start list in the box and its title on the cards
            $start = $w['lists'][$w['start']] ?? (require resource_path('printables/bingo-card-generator.php'))['lists'][$w['start']];
            $this->assertGreaterThanOrEqual(24, count($start[1]), $slug);   // a 5x5 card with the free space
            $this->assertStringContainsString('data-bg-start="'.$w['start'].'"', $html, $slug);
            $this->assertMatchesRegularExpression('/name="bg-mode" value="words"[^>]*\schecked/', $html, $slug);
            $this->assertMatchesRegularExpression('/<textarea[^>]*data-bg-in[^>]*>'.preg_quote(e(implode("\n", $start[1])), '/').'<\/textarea>/', $html, $slug);
            $this->assertStringContainsString('data-bg-list="'.$w['start'].'"', $html, $slug);
            // the theme's own lists are offered, before the generator's
            foreach (array_keys($w['lists'] ?? []) as $k) {
                $this->assertLessThan(strpos($html, 'data-bg-list="halloween"'), strpos($html, 'data-bg-list="'.$k.'"'), $slug.' '.$k);
            }

            // links to the other themes and to the plain generator; not to itself in the theme row
            foreach (array_diff(self::THEMES, [$slug]) as $other) {
                $this->assertStringContainsString('href="'.url('/'.$other).'/"', $html, $slug.' → '.$other);
            }
            $this->assertStringContainsString('href="'.url('/bingo-card-generator').'/"', $html, $slug);
            $this->get('/'.$slug)->assertRedirect(url('/'.$slug).'/');
            $titles[] = $w['title'];
            $titles[] = $w['h1'];
        }
        $this->assertSame(count($titles), count(array_unique($titles)));   // no two pages share a title
    }

    /** No doorway pages: the guides and questions of two themes share no paragraph or question. */
    public function test_the_themes_do_not_share_their_text(): void
    {
        $seen = [];
        foreach (self::THEMES as $slug) {
            $w = Printables::content($slug)['words'];
            $texts = [$w['lead'], ...array_column($w['faq'], 0), ...array_column($w['faq'], 1)];
            foreach ($w['guide'] as [$h, $paras, $items]) {
                array_push($texts, $h, ...$paras, ...array_column($items, 1));
            }
            foreach ($texts as $t) {
                $this->assertArrayNotHasKey($t, $seen, $slug.' repeats '.($seen[$t] ?? '').': '.$t);
                $seen[$t] = $slug;
            }
        }
    }

    public function test_the_word_lists_are_sound(): void
    {
        $generic = (require resource_path('printables/bingo-card-generator.php'))['lists'];
        foreach (self::THEMES as $slug) {
            $w = Printables::content($slug)['words'];
            $this->assertTrue(isset($w['lists'][$w['start']]) || isset($generic[$w['start']]), $slug);
            foreach ($w['first'] ?? [] as $k) {
                $this->assertArrayHasKey($k, $generic, $slug);
            }
            foreach ($w['lists'] ?? [] as $k => [$name, $words]) {
                $this->assertArrayNotHasKey($k, $generic, $slug.' '.$k);   // one key, one button
                $this->assertGreaterThanOrEqual(24, count($words), $k);
                $this->assertSame(count($words), count(array_unique(array_map('strtolower', $words))), $k.' has a repeat');
                $this->assertStringNotContainsString('|', implode('', $words), $k);
                foreach ($words as $word) {
                    $this->assertLessThanOrEqual(40, mb_strlen($word), $word);   // the page cuts longer words
                }
            }
        }
        $classroom = Printables::content('classroom-bingo')['words']['lists'];
        // Dolch: first grade 41 words, second grade 46, none on the pre-primer or primer lists
        $this->assertCount(41, $classroom['first'][1]);
        $this->assertCount(46, $classroom['second'][1]);
        $this->assertEmpty(array_intersect($classroom['first'][1], $classroom['second'][1], $generic['preprimer'][1], $generic['primer'][1]));
        $this->assertEmpty(array_intersect($classroom['first'][1], [...$generic['preprimer'][1], ...$generic['primer'][1]]));
        // every different answer in the 1-10 times tables
        $this->assertCount(42, $classroom['times'][1]);
        foreach (['1', '42', '63', '100'] as $n) {
            $this->assertContains($n, $classroom['times'][1]);
        }
        $this->assertNotContains('11', $classroom['times'][1]);
    }

    public function test_the_plain_generator_links_the_themes_and_stays_as_it_was(): void
    {
        $html = $this->get('/bingo-card-generator/')->assertOk()->getContent();
        $this->assertStringContainsString('Ready-made themes', $html);
        foreach (self::THEMES as $slug) {
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $html, $slug);
        }
        $this->assertStringNotContainsString('data-bg-theme', $html);
        $this->assertMatchesRegularExpression('/name="bg-mode" value="classic"[^>]*\schecked/', $html);
        $this->assertDoesNotMatchRegularExpression('/name="bg-mode" value="words"[^>]*\schecked/', $html);
        $this->assertMatchesRegularExpression('/<div data-bg-words\s+hidden/', $html);
        $this->assertMatchesRegularExpression('/<textarea[^>]*data-bg-in[^>]*><\/textarea>/', $html);
        $this->assertStringContainsString('The numbers on a classic bingo card', $html);
        $this->assertStringNotContainsString('data-bg-list="bridal-gifts"', $html);
    }

    public function test_the_themes_are_in_the_sitemap_and_on_the_hub(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->getContent();
        $hub = $this->get('/free-printables/')->getContent();
        foreach (self::THEMES as $slug) {
            $this->assertSame(1, substr_count($xml, '<loc>'.url('/'.$slug).'/</loc>'), $slug);
            $this->assertStringContainsString(url('/'.$slug).'/', $hub, $slug);
        }
    }
}
