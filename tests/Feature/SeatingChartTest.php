<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * D432: the classroom seating chart maker, with its random name picker and group maker. The rules (layouts, mixing with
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
        $this->assertStringContainsString('Classroom Seating Chart Maker</h1>', $html);
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<title>Classroom Seating Chart Maker: Free, Printable, Random', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.self::SLUG).'/"', $html);
        $this->assertStringContainsString('data-tool="seating" lang="en"', $html);
        foreach (['"@type":"FAQPage"', '"@type":"BreadcrumbList"', '"@type":"WebApplication"'] as $ld) {
            $this->assertStringContainsString($ld, $html, $ld);
        }
        $words = require resource_path('printables/'.self::SLUG.'.php');
        $this->assertLessThanOrEqual(60, mb_strlen($words['title']));
        $this->assertLessThanOrEqual(160, mb_strlen($words['description']));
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
        foreach (['data-st-list', 'data-st-class', 'data-st-add', 'data-st-mix', 'data-st-alpha', 'data-st-kind="rows"', 'data-st-kind="groups"',
            'data-st-kind="ushape"', 'data-st-check="pairs"', 'data-st-check="aisle"', 'data-st-check="inner"', 'data-st-teacher="center"',
            'data-st-lock', 'data-st-apart-add', 'data-st-view="teacher"', 'data-st-view="student"', 'data-st-paper="letter"',
            'data-st-paper="a4"', 'data-st-print', 'data-pk-go', 'data-pk-reset', 'data-gr-by="size"', 'data-gr-by="count"', 'data-gr-print'] as $c) {
            $this->assertStringContainsString($c, $html, $c);
        }
        $this->assertStringContainsString('Nothing you type is sent to us or anyone else', $html);
        $start = strpos($html, 'data-tool="seating"');
        $this->assertStringNotContainsString('<form', substr($html, $start, strpos($html, '</article>', $start) - $start), 'no form posts the class list');
        // sample names are only a placeholder, never a list that could be printed as someone's class
        $this->assertMatchesRegularExpression('/data-st-list[^>]*placeholder="Ava/', $html);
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
}
