<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * D432/D433: the classroom seating chart maker, with its random name picker and group maker. The rules (layouts, mixing with
 * locks and keep-apart pairs, groups, the picker without repeats) are checked in tests/js/seating.check.mjs.
 */
class SeatingChartTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'seating-chart-maker';

    public function test_it_is_an_english_tool_page_written_for_its_searches(): void
    {
        $html = $this->get('/'.self::SLUG.'/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        // D433: the h1 keeps its whole search phrase, the second half shown as a sub-line
        $this->assertStringContainsString('Classroom Seating Chart Maker<span class="tl-sr">: </span><span class="tl-h1-more">Free Printable Seating Charts</span></h1>', $html);
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<title>Classroom Seating Chart Maker: Free, Printable, Random', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.self::SLUG).'/"', $html);
        $this->assertStringContainsString('data-tool="seating" lang="en"', $html);
        foreach (['"@type":"FAQPage"', '"@type":"BreadcrumbList"', '"@type":"WebApplication"'] as $ld) {
            $this->assertStringContainsString($ld, $html, $ld);
        }
        $words = require resource_path('printables/'.self::SLUG.'.php');
        $this->assertLessThanOrEqual(60, mb_strlen($words['title']));
        $this->assertLessThanOrEqual(150, mb_strlen($words['description']));
        $this->assertStringContainsString('content="'.e($words['description']).'"', $html);
        // the other searches the page serves have their own headings
        $this->assertStringContainsString('Random name picker</h2>', $html);
        $this->assertStringContainsString('Random group maker</h2>', $html);
        $this->get('/'.self::SLUG)->assertRedirect(url('/'.self::SLUG).'/');
    }

    public function test_the_questions_are_on_the_page_word_for_word(): void
    {
        $html = $this->get('/'.self::SLUG.'/')->getContent();
        $c = Printables::content(self::SLUG);
        $this->assertGreaterThanOrEqual(6, count($c['faq']));
        $this->assertLessThanOrEqual(8, count($c['faq']));
        foreach ($c['faq'] as [$q, $a]) {
            $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
            $this->assertStringContainsString(e($a), $html, $q);
            $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
        }
        $this->assertNotEmpty($c['steps']);
        foreach ($c['words']['tips'] as [$head]) {
            $this->assertStringContainsString(e($head), $html);
        }
    }

    public function test_the_controls_are_there_and_nothing_is_sent(): void
    {
        $html = $this->get('/'.self::SLUG.'/')->getContent();
        foreach (['data-st-list', 'data-st-class', 'data-st-add', 'data-st-del', 'data-st-mix', 'data-st-alpha', 'name="st-kind" value="rows"',
            'name="st-kind" value="groups"', 'name="st-kind" value="ushape"', 'data-st-check="pairs"', 'data-st-check="aisle"', 'data-st-check="inner"',
            'name="st-teacher" value="center"', 'name="st-door" value="none"', 'name="st-size" value="6"', 'data-st-num="rows"', 'data-st-num="tables"',
            'data-st-lock', 'data-st-apart-add', 'name="st-view" value="teacher"', 'name="st-view" value="student"', 'name="st-paper" value="letter"',
            'name="st-paper" value="a4"', 'data-st-ink', 'data-st-teacher-name', 'data-st-print', 'data-st-chart', 'data-pk-go', 'data-pk-reset',
            'name="gr-by" value="size"', 'name="gr-by" value="count"', 'data-gr-print', 'data-gr-copy'] as $c) {
            $this->assertStringContainsString($c, $html, $c);
        }
        // every field has its label; choices are real radio groups with a name; one primary action (Print)
        preg_match_all('/<(?:input|select|textarea) id="([^"]+)"/', $html, $m);
        foreach ($m[1] as $id) {
            $this->assertStringContainsString('for="'.$id.'"', $html, $id);
        }
        foreach (['st-kind', 'st-size', 'st-teacher', 'st-door', 'st-view', 'st-paper', 'gr-by'] as $g) {
            $this->assertMatchesRegularExpression('/role="radiogroup" aria-labelledby="'.$g.'-l"/', $html, $g);
        }
        $this->assertSame(1, substr_count($html, 'class="tl-print"'));
        $this->assertStringContainsString('Nothing you type is sent to us or anyone else', $html);
        $start = strpos($html, 'data-tool="seating"');
        $this->assertStringNotContainsString('<form', substr($html, $start, strpos($html, '</article>', $start) - $start), 'no form posts the class list');
        // D433: no sample names anywhere, not even as a placeholder: the empty chart is numbered blank desks
        $this->assertMatchesRegularExpression('/data-st-list[^>]*placeholder="One name per line"/', $html);
        $script = file_get_contents(resource_path('js/tools/seating-page.js'));
        foreach (['Ava', 'Carlos', 'Fatima', 'Room 12'] as $sample) {
            $this->assertStringNotContainsString('"'.$sample, $html, $sample);
            $this->assertStringNotContainsString("'".$sample, $script, $sample);
        }
        // the printed chart uses the site fonts (D433), never Arial or Helvetica
        $this->assertDoesNotMatchRegularExpression('/Arial|Helvetica|Georgia/', $script.file_get_contents(resource_path('css/tools/seating.css')));
    }

    public function test_the_seating_rules_pass(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $p = new Process([$node, base_path('tests/js/seating.check.mjs')], base_path());
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }

    /** D433: ads sit after the tool (and its name picker and group maker), never inside it or by its buttons. */
    public function test_ads_are_after_the_tool_and_never_by_its_buttons(): void
    {
        config(['services.adsense.force' => true, 'services.adsense.slots.english' => '11', 'services.adsense.slots.tool_faq' => '12', 'services.adsense.slots.sidebar' => '13']);
        $html = $this->get('/'.self::SLUG.'/')->getContent();
        $bench = strpos($html, 'data-tl-bench');
        $benchEnd = strpos($html, 'class="tl-after');
        $this->assertGreaterThan(strpos($html, 'data-gr-print'), $benchEnd, 'the picker and group maker belong to the tool');
        $this->assertGreaterThan($benchEnd, strpos($html, 'data-ad-slot="11"'), 'the first in-content ad comes after the tool');
        $this->assertGreaterThan(strpos($html, 'Tips for a seating chart'), strpos($html, 'data-ad-slot="12"'), 'the second between the guide and the questions');
        $this->assertLessThan(strpos($html, 'id="faq"'), strpos($html, 'data-ad-slot="12"'));
        $this->assertDoesNotMatchRegularExpression('/data-ad-slot="1[12]"/', substr($html, $bench, $benchEnd - $bench), 'no ad inside the tool');
        $this->assertStringContainsString('class="tl-ad print:hidden"', $html, 'never printed');
    }
}
