<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D393: the bingo card generator. The card rules (every card different, columns, free space) are checked in tests/js/bingo.check.mjs. */
class BingoTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'bingo-card-generator';

    private function flat(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(preg_replace('/<[^>]+>/', ' ', $html), ENT_QUOTES)));
    }

    public function test_it_is_an_english_tool_page_with_its_questions(): void
    {
        $html = $this->get('/'.self::SLUG.'/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.self::SLUG).'/"', $html);
        $this->assertStringContainsString('data-tool="bingo" lang="en"', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $faq = Printables::content(self::SLUG)['faq'];
        $this->assertGreaterThanOrEqual(6, count($faq));
        $this->assertLessThanOrEqual(8, count($faq));
        foreach ($faq as [$q]) {
            $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
            $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
        }
        $this->assertNotEmpty(Printables::content(self::SLUG)['steps']);
        $this->get('/'.self::SLUG)->assertRedirect(url('/'.self::SLUG).'/');
    }

    public function test_the_controls_and_the_column_table_are_right(): void
    {
        $html = $this->get('/'.self::SLUG.'/')->getContent();
        // D433: the choices are real radios (segmented controls), the count a stepper; one primary Print button
        foreach (['name="bg-mode" value="classic"', 'name="bg-mode" value="words"', 'name="bg-size" value="3"', 'name="bg-size" value="4"',
            'name="bg-size" value="5"', 'name="bg-per" value="1"', 'name="bg-per" value="2"', 'name="bg-per" value="4"', 'name="bg-paper" value="letter"',
            'name="bg-paper" value="a4"', 'name="bg-style" value="color"', 'name="bg-style" value="ink"', 'max="100"', 'data-bg-free', 'data-bg-print-caller',
            'data-bg-lists', 'data-bg-use'] as $c) {
            $this->assertStringContainsString($c, $html, $c);
        }
        $this->assertSame(1, substr_count($html, 'class="tl-print"'));
        // every field has its label
        preg_match_all('/<(?:input|textarea|select)[^>]*\sid="([^"]+)"/', $html, $ids);
        foreach ($ids[1] as $id) {
            if (str_starts_with($id, 'bg-')) {
                $this->assertStringContainsString('for="'.$id.'"', $html, $id);
            }
        }
        // the ads come after the tool, never between its controls and Print
        $this->assertGreaterThan(strpos($html, 'data-bg-print-caller'), strpos($html, 'class="tl-after'));
        $flat = $this->flat($html);
        foreach (['B 1–15 5 numbers', 'I 16–30 5 numbers', 'N 31–45 4 numbers and the FREE space', 'G 46–60 5 numbers', 'O 61–75 5 numbers'] as $row) {
            $this->assertStringContainsString($row, $flat, $row);
        }
    }

    public function test_the_ready_made_lists_are_long_enough_and_the_sight_words_are_dolch(): void
    {
        $lists = (require resource_path('printables/'.self::SLUG.'.php'))['lists'];
        $this->assertSame(['baby', 'christmas', 'thanksgiving', 'preprimer', 'primer', 'road', 'halloween'], array_keys($lists));
        foreach ($lists as $k => [$name, $words]) {
            $this->assertGreaterThanOrEqual(24, count($words), $k);   // enough for a 5x5 card with a free space
            $this->assertSame(count($words), count(array_unique(array_map('strtolower', $words))), $k.' has a repeat');
            $this->assertStringNotContainsString('|', implode('', $words), $k);   // the page splits the list on |
        }
        // the Dolch lists: 40 pre-primer and 52 primer words
        $this->assertCount(40, $lists['preprimer'][1]);
        $this->assertCount(52, $lists['primer'][1]);
        $this->assertContains('yellow', $lists['preprimer'][1]);
        $this->assertContains('please', $lists['primer'][1]);
        $this->assertEmpty(array_intersect($lists['preprimer'][1], $lists['primer'][1]));
        $html = $this->get('/'.self::SLUG.'/')->getContent();
        $this->assertStringContainsString('data-title="Baby Shower Bingo"', $html);
        $this->assertStringContainsString('data-title="Sight Word Bingo"', $html);
    }
}
