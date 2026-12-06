<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D393: the US school calculators (high school GPA, college GPA, final grade). The sums are checked in tests/js/us-gpa.check.mjs. */
class UsGpaTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['high-school-gpa-calculator' => 'hs', 'college-gpa-calculator' => 'college', 'final-grade-calculator' => 'final'];

    private function page(string $slug): string
    {
        return $this->get('/'.$slug.'/')->assertOk()->getContent();
    }

    /** the page as plain text, a space where each tag was */
    private function flat(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(preg_replace('/<[^>]+>/', ' ', $html), ENT_QUOTES)));
    }

    public function test_each_page_is_an_english_tool_page_with_its_questions(): void
    {
        foreach (self::PAGES as $slug => $kind) {
            $html = $this->page($slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertStringContainsString('<html lang="en">', $html, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertStringContainsString('data-tool="us-gpa" data-gpa-kind="'.$kind.'"', $html, $slug);
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $slug);
            $faq = Printables::content($slug)['faq'];
            $this->assertGreaterThanOrEqual(6, count($faq), $slug);
            $this->assertLessThanOrEqual(8, count($faq), $slug);
            foreach ($faq as [$q]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
            }
            $this->assertNotEmpty(Printables::content($slug)['steps'], $slug);
            $this->assertStringContainsString('Copy result', $html, $slug);
            $this->assertStringContainsString('Clear all', $html, $slug);
            $this->get('/'.$slug)->assertRedirect(url('/'.$slug).'/');
        }
    }

    public function test_the_high_school_scale_is_the_common_4_0_conversion(): void
    {
        $html = $this->page('high-school-gpa-calculator');
        $flat = $this->flat($html);
        foreach ([['A+', '97–100', '4.0'], ['A', '93–96', '4.0'], ['A-', '90–92', '3.7'], ['B+', '87–89', '3.3'], ['B', '83–86', '3.0'], ['B-', '80–82', '2.7'],
            ['C+', '77–79', '2.3'], ['C', '73–76', '2.0'], ['C-', '70–72', '1.7'], ['D+', '67–69', '1.3'], ['D', '65–66', '1.0'], ['F', 'Below 65', '0.0']] as [$l, $p, $g]) {
            $this->assertStringContainsString("$l $p $g", $flat, $l);
        }
        // honest about weighting and A+
        $this->assertStringContainsString('0.5 for an honors class and 1.0 for an AP, IB or dual enrollment class', $flat);
        $this->assertStringContainsString('some count an A+ as 4.3', $flat);
        $this->assertStringContainsString('The 5.0 scale', $flat);
        foreach (['Regular', 'Honors', 'AP', 'IB', 'Dual enrollment'] as $type) {
            $this->assertStringContainsString('>'.$type.'</option>', $html, $type);
        }
    }

    public function test_the_college_page_lists_the_grades_and_leaves_out_pass_fail_and_withdrawn(): void
    {
        $html = $this->page('college-gpa-calculator');
        foreach (['A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'F'] as $g) {
            $this->assertStringContainsString('<option value="'.$g.'">'.$g.'</option>', $html, $g);
        }
        $this->assertStringContainsString('<option value="P">P (pass)</option>', $html);
        $this->assertStringContainsString('<option value="W">W (withdrawn)</option>', $html);
        $flat = $this->flat($html);
        $this->assertStringContainsString('30.7 quality points over 10 credits, a GPA of 3.07', $flat);   // 9.9 + 14.8 + 6.0
        $this->assertStringContainsString('Target GPA', $flat);
    }

    public function test_the_final_grade_page_explains_the_formula_with_a_right_example(): void
    {
        $flat = $this->flat($this->page('final-grade-calculator'));
        $this->assertStringContainsString('needed = (desired − current × (1 − w)) ÷ w', $flat);
        // 85% now, final 20%, want 80%: (80 − 68) / 0.2 = 60; want 90%: (90 − 68) / 0.2 = 110
        $this->assertStringContainsString('You need a 60% on the final', $flat);
        $this->assertStringContainsString('(90 − 68) ÷ 0.2 = 110%', $flat);
        foreach (['A (90%)', 'B (80%)', 'C (70%)', 'D (60%)'] as $row) {
            $this->assertStringContainsString($row, $flat);
        }
    }

    public function test_the_bangladesh_gpa_calculator_is_untouched(): void
    {
        $this->get('/gpa-calculator/')->assertOk()->assertSee('data-tool="gpa"', false);
    }
}
