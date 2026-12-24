<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The second round of themed bingo pages: South Asian occasions (mehndi, sangeet, Indian wedding, Holi, Eid, desi baby
 * shower) and the seasons ahead (Valentine's, Easter, St. Patrick's Day, New Year's Eve, football, road trip). Each is
 * its own page with its own words (D432); ThemedBingoTest checks what every theme shares, this one what these add.
 */
class BingoThemesTest extends TestCase
{
    use RefreshDatabase;

    private const SOUTH_ASIAN = ['mehndi-bingo', 'sangeet-bingo', 'indian-wedding-bingo', 'holi-bingo', 'eid-bingo', 'desi-baby-shower-bingo'];

    private const SEASONS = ['valentines-bingo', 'easter-bingo', 'st-patricks-day-bingo', 'new-years-eve-bingo', 'football-bingo', 'road-trip-bingo'];

    /** D457: the year's seasons, parties and gatherings, classroom bingo. */
    private const LIBRARY = ['winter-bingo', '100-days-of-school-bingo', 'lunar-new-year-bingo', 'mardi-gras-bingo', 'spring-bingo', 'earth-day-bingo', 'mothers-day-bingo', 'cinco-de-mayo-bingo', 'graduation-bingo', 'fathers-day-bingo', 'fourth-of-july-bingo', 'summer-bingo', 'fall-bingo', 'halloween-bingo', 'thanksgiving-bingo', 'ramadan-bingo', 'navratri-bingo', 'haldi-bingo', 'human-bingo', 'office-party-bingo', 'birthday-bingo', 'family-reunion-bingo', 'retirement-party-bingo', 'bachelorette-bingo', 'gender-reveal-bingo', 'wedding-bingo', 'housewarming-bingo', 'anniversary-bingo', 'bible-bingo', 'senior-bingo', 'fundraiser-bingo', 'camping-bingo', 'movie-night-bingo', 'conference-call-bingo', 'travel-bingo', 'nature-walk-bingo', 'back-to-school-bingo', 'reading-bingo', 'sight-word-bingo', 'alphabet-bingo', 'multiplication-bingo', 'addition-bingo', 'vocabulary-bingo', 'kindness-bingo', 'animal-bingo', 'science-bingo', 'us-states-bingo', 'music-class-bingo', 'esl-bingo', 'spanish-bingo', 'end-of-year-bingo', 'summer-reading-bingo'];

    private const ADDED = [...self::SOUTH_ASIAN, ...self::SEASONS, ...self::LIBRARY];

    /** Trademarked names that must not appear on any themed page. */
    private const FORBIDDEN = ['Super Bowl', 'Superbowl', 'NFL', 'National Football League', 'Lombardi', 'Peeps', 'Gatorade'];

    public function test_the_themes_are_all_there(): void
    {
        $this->assertCount(71, Printables::BINGO_THEMES);
        $this->assertSame(count(Printables::BINGO_THEMES), count(array_unique(Printables::BINGO_THEMES)));
        foreach (self::ADDED as $slug) {
            $this->assertContains($slug, Printables::BINGO_THEMES);
            $this->assertContains($slug, Printables::OWN_WORDS);
            $this->assertContains($slug, Printables::reservedSlugs(), $slug.' could be taken by a piece');
            $this->assertArrayHasKey($slug, Printables::LIST);
            $this->assertFileExists(resource_path('printables/'.$slug.'.php'));
        }
    }

    public function test_each_page_answers_with_its_own_title_heading_and_address(): void
    {
        $titles = $h1s = $descriptions = [];
        foreach (Printables::BINGO_THEMES as $slug) {
            $w = Printables::content($slug)['words'];
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString('<title>'.e($this->titleEn($w['title'])).'</title>', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertMatchesRegularExpression('/<h1[^>]*>'.preg_quote(e($w['h1']), '/').'<\/h1>/', $html, $slug);
            $this->assertSame(1, substr_count($html, '<link rel="canonical"'), $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $slug);
            $titles[] = $w['title'];
            $h1s[] = $w['h1'];
            $descriptions[] = $w['description'];
        }
        $this->assertSame(count($titles), count(array_unique($titles)), 'Two themes share a title');
        $this->assertSame(count($h1s), count(array_unique($h1s)), 'Two themes share an h1');
        $this->assertSame(count($descriptions), count(array_unique($descriptions)), 'Two themes share a description');
    }

    public function test_the_added_pages_lead_with_the_keyword_and_fit_the_search_result(): void
    {
        foreach (self::ADDED as $slug) {
            $w = Printables::content($slug)['words'];
            $name = Printables::LIST[$slug]['name'];
            // the search words come first in the title ("Valentine's Day Bingo" is searched as "Valentine's Bingo")
            $lead = $slug === 'valentines-bingo' ? 'Valentine\'s Bingo' : $name;
            $this->assertStringStartsWith($lead.':', $w['title'], $slug);
            $this->assertLessThanOrEqual(60, mb_strlen($w['title'].' | Hatpakha'), $slug);
            $this->assertGreaterThanOrEqual(120, mb_strlen($w['description']), $slug);
            $this->assertLessThanOrEqual(155, mb_strlen($w['description']), $slug);
            $this->assertStringContainsString('Bingo', $w['h1'], $slug);
            $this->assertGreaterThanOrEqual(4, count($w['faq']), $slug);
            $this->assertLessThanOrEqual(6, count($w['faq']), $slug);
            $this->assertGreaterThanOrEqual(2, count($w['guide']), $slug);
        }
    }

    /** A 5 × 5 card takes 24 words; with 40 or more in the box the cards differ in their words, not only in their order. */
    public function test_the_list_a_page_opens_with_has_at_least_forty_different_words(): void
    {
        foreach (self::ADDED as $slug) {
            $w = Printables::content($slug)['words'];
            $start = $w['lists'][$w['start']][1];
            $distinct = array_unique(array_map(fn ($x) => mb_strtolower(trim($x)), $start));
            $this->assertSame(count($start), count($distinct), $slug.' repeats a word');
            $this->assertGreaterThanOrEqual(40, count($distinct), $slug);
            // the number the page's lead promises is the number in the box
            if (preg_match('/: (\d+) /', $w['lead'], $m)) {
                $this->assertSame((int) $m[1], count($start), $slug.' lead');
            }
        }
    }

    /** No doorway pages: no paragraph, list line, step or answer is used by two themes. */
    public function test_no_two_themes_share_a_guide_paragraph(): void
    {
        $seen = [];
        foreach (Printables::BINGO_THEMES as $slug) {
            $w = Printables::content($slug)['words'];
            $texts = [$w['description'], $w['lead'], ...array_column($w['faq'], 1)];
            foreach ($w['guide'] as [$heading, $paras, $items]) {
                array_push($texts, $heading, ...$paras, ...array_column($items, 1));
            }
            foreach ($texts as $t) {
                $key = mb_strtolower(trim($t));
                $this->assertArrayNotHasKey($key, $seen, $slug.' repeats '.($seen[$key] ?? '').': '.$t);
                $seen[$key] = $slug;
            }
        }
    }

    public function test_no_trademarked_name_is_on_a_page_or_in_its_words(): void
    {
        foreach (Printables::BINGO_THEMES as $slug) {
            $file = (string) file_get_contents(resource_path('printables/'.$slug.'.php'));
            $html = $this->get('/'.$slug.'/')->getContent();
            foreach (self::FORBIDDEN as $word) {
                $this->assertDoesNotMatchRegularExpression('/\b'.preg_quote($word, '/').'\b/i', $file, $slug.' has "'.$word.'" in its words file');   // whole words: "Sunflower" is not "NFL"
                $this->assertDoesNotMatchRegularExpression('/\b'.preg_quote($word, '/').'\b/i', $html, $slug.' shows "'.$word.'"');
            }
        }
        $list = (string) json_encode(Printables::LIST);
        foreach (self::FORBIDDEN as $word) {
            $this->assertFalse(stripos($list, $word), $word);
        }
    }

    public function test_the_south_asian_pages_link_to_each_other(): void
    {
        $family = [...self::SOUTH_ASIAN, 'diwali-bingo', 'durga-puja-bingo'];
        foreach ($family as $slug) {
            $this->assertSame('South Asian celebrations', Printables::LIST[$slug]['group'], $slug);
            $html = $this->get('/'.$slug.'/')->getContent();
            foreach (array_diff($family, [$slug]) as $other) {
                $this->assertStringContainsString('href="'.url('/'.$other).'/"', $html, $slug.' → '.$other);
            }
        }
        foreach (self::SOUTH_ASIAN as $slug) {
            $this->assertContains('diwali-bingo', Printables::RELATED[$slug], $slug);
            $this->assertContains('durga-puja-bingo', Printables::RELATED[$slug], $slug);
        }
        foreach (Printables::RELATED as $slug => $list) {
            foreach ($list as $other) {
                $this->assertArrayHasKey($other, Printables::LIST, $slug.' → '.$other);
                $this->assertNotSame($slug, $other);
            }
        }
    }

    public function test_every_theme_is_on_the_hub_in_its_group_and_in_the_sitemap(): void
    {
        $hub = $this->get('/free-printables/')->assertOk()->getContent();
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (Printables::BINGO_THEMES as $slug) {
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $hub, $slug);
            $this->assertSame(1, substr_count($xml, '<loc>'.url('/'.$slug).'/</loc>'), $slug);
        }
        foreach (['South Asian celebrations' => 11, 'Holidays and seasons' => 22, 'Parties and gatherings' => 18, 'Classroom bingo' => 16] as $group => $n) {
            $id = 'g-'.\Illuminate\Support\Str::slug($group);
            $this->assertSame($n, collect(Printables::LIST)->where('group', $group)->count(), $group);
            // D484: each group is a named list that folds (open in the HTML; a phone closes it by script)
            $this->assertSame(1, preg_match('/<details class="lf-fold" id="'.$id.'" open data-lf-fold>.*?<\/details>/s', $hub, $m), $group);
            $this->assertStringContainsString('<h3>'.$group.'</h3>', $m[0]);
            $this->assertSame($n, substr_count($m[0], 'data-tl-item'), $group);
            foreach (collect(Printables::LIST)->where('group', $group)->keys() as $slug) {
                $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $m[0], $slug);
            }
        }
        $this->assertSame(1, substr_count($hub, '<h1'));
    }
}
