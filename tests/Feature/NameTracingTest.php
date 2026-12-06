<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D393: the name tracing worksheet maker (/name-tracing-worksheet/). The drawing itself is checked by tests/js/name-tracing.check.mjs. */
class NameTracingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_is_in_english_at_its_own_address(): void
    {
        $html = $this->get('/name-tracing-worksheet/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/name-tracing-worksheet').'/">', $html);
        $this->assertStringContainsString('data-tool="name-tracing" lang="en"', $html);
        $this->assertStringContainsString('<title>Name Tracing Worksheet Maker: Free Printable | Hatpakha</title>', $html);
        $this->get('/name-tracing-worksheet')->assertRedirect(url('/name-tracing-worksheet').'/');
    }

    public function test_the_tool_has_its_choices(): void
    {
        $html = $this->get('/name-tracing-worksheet/')->getContent();
        foreach (['data-nt-names', 'data-nt-case="cap"', 'data-nt-case="upper"', 'data-nt-case="lower"', 'data-nt-size="large"', 'data-nt-size="medium"',
            'data-nt-size="small"', 'data-nt-rows', 'data-nt-blank', 'data-nt-header', 'data-nt-paper="letter"', 'data-nt-paper="a4"', 'data-nt-print', 'data-nt-pages'] as $hook) {
            $this->assertStringContainsString($hook, $html, $hook);
        }
        // Letter first, for the USA; no cursive (the site has no cursive font)
        $this->assertMatchesRegularExpression('/data-nt-paper="letter" aria-pressed="true"/', $html);
        $this->assertStringNotContainsString('data-nt-style', $html);
    }

    public function test_the_questions_are_on_the_page_and_in_its_data(): void
    {
        $html = $this->get('/name-tracing-worksheet/')->getContent();
        $faq = Printables::content('name-tracing-worksheet')['faq'];
        $this->assertGreaterThanOrEqual(6, count($faq));
        $this->assertLessThanOrEqual(8, count($faq));
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        foreach ($faq as [$q, $a]) {
            $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
            $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
            $this->assertStringContainsString(json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
        }
        $this->assertStringContainsString('How do I make a name tracing worksheet?', $html);
    }

    public function test_the_size_table_matches_the_drawing(): void
    {
        // the same writing spaces and row counts as SIZES in resources/js/tools/name-tracing.js (checked there too)
        $html = $this->get('/name-tracing-worksheet/')->getContent();
        foreach (['24 mm (about 0.94 in)</td><td class="border-2 border-rule px-3 py-2">5</td><td class="border-2 border-rule px-3 py-2">6',
            '18 mm (about 0.71 in)</td><td class="border-2 border-rule px-3 py-2">7</td><td class="border-2 border-rule px-3 py-2">8',
            '13 mm (about 0.51 in)</td><td class="border-2 border-rule px-3 py-2">10</td><td class="border-2 border-rule px-3 py-2">11'] as $row) {
            $this->assertStringContainsString($row, $html);
        }
        $js = file_get_contents(resource_path('js/tools/name-tracing.js'));
        $this->assertStringContainsString('SIZES = { large: 24, medium: 18, small: 13 }', $js);
    }
}
