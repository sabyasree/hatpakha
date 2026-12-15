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
        // D433: the choices are real radios (segmented controls) named nt-case, nt-size, nt-blank and nt-paper
        foreach (['data-nt-names', 'name="nt-case" value="cap"', 'name="nt-case" value="upper"', 'name="nt-case" value="lower"', 'name="nt-size" value="large"',
            'name="nt-size" value="medium"', 'name="nt-size" value="small"', 'data-nt-rows', 'data-nt-blank', 'data-nt-header', 'name="nt-paper" value="letter"',
            'name="nt-paper" value="a4"', 'data-nt-print', 'data-nt-pages', 'data-nt-start'] as $hook) {
            $this->assertStringContainsString($hook, $html, $hook);
        }
        $this->assertSame(1, substr_count($html, 'class="tl-print"'));
        // Letter first, for the USA; no cursive (the site has no cursive font)
        $this->assertMatchesRegularExpression('/name="nt-paper" value="letter"[^>]*checked>/', $html);
        // no invented sample name on the page or in its script (D433: an empty sheet is practice paper)
        $this->assertStringNotContainsString('Emma', file_get_contents(resource_path('js/tools/name-tracing-page.js')));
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
        $td = '<td class="border-b border-rule py-3 pr-3 align-top tabular-nums">';
        foreach (['24 mm (about 0.94 in)</td>'.$td.'5</td>'.$td.'6', '18 mm (about 0.71 in)</td>'.$td.'7</td>'.$td.'8', '13 mm (about 0.51 in)</td>'.$td.'10</td>'.$td.'11'] as $row) {
            $this->assertStringContainsString($row, $html);
        }
        $js = file_get_contents(resource_path('js/tools/name-tracing.js'));
        $this->assertStringContainsString('SIZES = { large: 24, medium: 18, small: 13 }', $js);
    }
}
