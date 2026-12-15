<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D393: the word search maker. Placement (every word really in the grid where it says) is checked in tests/js/word-search.check.mjs. */
class WordSearchTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'word-search-maker';

    public function test_it_is_an_english_tool_page_with_its_questions(): void
    {
        $html = $this->get('/'.self::SLUG.'/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.self::SLUG).'/"', $html);
        $this->assertStringContainsString('data-tool="word-search" lang="en"', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $faq = Printables::content(self::SLUG)['faq'];
        $this->assertGreaterThanOrEqual(6, count($faq));
        $this->assertLessThanOrEqual(8, count($faq));
        foreach ($faq as [$q]) {
            $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
            $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
        }
        $this->get('/'.self::SLUG)->assertRedirect(url('/'.self::SLUG).'/');
    }

    public function test_the_controls_offer_sizes_10_to_20_three_levels_and_both_papers(): void
    {
        $html = $this->get('/'.self::SLUG.'/')->getContent();
        for ($n = 10; $n <= 20; $n++) {
            $this->assertStringContainsString('<option value="'.$n.'"', $html, (string) $n);
        }
        $this->assertStringNotContainsString('<option value="9"', $html);
        $this->assertStringNotContainsString('<option value="21"', $html);
        $this->assertSame(1, substr_count($html, 'class="tl-print"'));
        // every ready-made list is offered in the list box, with its words
        foreach ((require resource_path('printables/'.self::SLUG.'.php'))['lists'] as $k => [$name, $words]) {
            $this->assertStringContainsString('<option value="'.$k.'"', $html, $k);
            $this->assertStringContainsString(implode('|', $words), $html, $k);
        }
        // D433: level and paper are segmented controls (real radios named ws-level and ws-paper)
        foreach (['name="ws-level" value="easy"', 'name="ws-level" value="medium"', 'name="ws-level" value="hard"', 'name="ws-paper" value="letter"', 'name="ws-paper" value="a4"', 'data-ws-key', 'data-ws-new', 'data-ws-lists', 'data-ws-use'] as $c) {
            $this->assertStringContainsString($c, $html, $c);
        }
    }

    public function test_the_ready_made_lists_are_letters_that_fit_a_15_grid(): void
    {
        $lists = (require resource_path('printables/'.self::SLUG.'.php'))['lists'];
        $this->assertSame(['thanksgiving', 'christmas', 'winter', 'animals', 'space', 'states'], array_keys($lists));
        foreach ($lists as $k => [$name, $words]) {
            $this->assertSame(count($words), count(array_unique($words)), $k);
            foreach ($words as $w) {
                $this->assertMatchesRegularExpression('/^[A-Z ]+$/', $w, $k);
                $this->assertLessThanOrEqual(15, strlen(str_replace(' ', '', $w)), $w);
            }
        }
        // the states are real state names
        $states = ['Alabama', 'Alaska', 'Arizona', 'Arkansas', 'California', 'Colorado', 'Connecticut', 'Delaware', 'Florida', 'Georgia', 'Hawaii',
            'Idaho', 'Illinois', 'Indiana', 'Iowa', 'Kansas', 'Kentucky', 'Louisiana', 'Maine', 'Maryland', 'Massachusetts', 'Michigan', 'Minnesota',
            'Mississippi', 'Missouri', 'Montana', 'Nebraska', 'Nevada', 'New Hampshire', 'New Jersey', 'New Mexico', 'New York', 'North Carolina',
            'North Dakota', 'Ohio', 'Oklahoma', 'Oregon', 'Pennsylvania', 'Rhode Island', 'South Carolina', 'South Dakota', 'Tennessee', 'Texas',
            'Utah', 'Vermont', 'Virginia', 'Washington', 'West Virginia', 'Wisconsin', 'Wyoming'];
        $this->assertCount(50, $states);
        foreach ($lists['states'][1] as $s) {
            $this->assertContains($s, array_map('strtoupper', $states), $s);
        }
    }
}
