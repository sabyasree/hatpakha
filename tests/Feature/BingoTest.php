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
        foreach (['data-bg-mode="classic"', 'data-bg-mode="words"', 'data-bg-size="3"', 'data-bg-size="4"', 'data-bg-size="5"',
            'data-bg-per="1"', 'data-bg-per="2"', 'data-bg-per="4"', 'data-bg-paper="letter"', 'max="100"', 'data-bg-free', 'data-bg-print-caller'] as $c) {
            $this->assertStringContainsString($c, $html, $c);
        }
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
