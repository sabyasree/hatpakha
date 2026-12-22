<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * The bingo pages' large print option and the caller on screen ("Call the game"). Both are in the one view every bingo
 * page uses, so they are on the generator and on each themed page. The rules (the large print sheet, what is called,
 * a saved game read back) are checked in tests/js/bingo.check.mjs, which this test runs.
 */
class BingoCallerTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> page address => its html */
    private function pages(): array
    {
        return [
            'bingo-card-generator' => $this->get('/bingo-card-generator/')->assertOk()->getContent(),
            'mehndi-bingo' => $this->get('/mehndi-bingo/')->assertOk()->getContent(),
        ];
    }

    public function test_large_print_is_a_labelled_switch_with_the_other_paper_options(): void
    {
        foreach ($this->pages() as $slug => $html) {
            $this->assertSame(1, preg_match('/<input id="bg-large" type="checkbox" role="switch"[^>]*data-bg-large[^>]*>/', $html, $m), $slug);
            $this->assertStringNotContainsString('checked', $m[0], $slug.': off until the reader asks for it');
            $this->assertStringContainsString('<label for="bg-large" class="tl-label">Large print</label>', $html, $slug);
            $this->assertStringContainsString('aria-describedby="bg-large-hint"', $m[0], $slug);
            $this->assertStringContainsString('data-bg-large-note', $html, $slug);
            // beside the paper options, before the reading part and its ads
            $this->assertGreaterThan(strpos($html, 'name="bg-paper"'), strpos($html, 'data-bg-large'), $slug);
            $this->assertLessThan(strpos($html, 'class="tl-after'), strpos($html, 'data-bg-large'), $slug);
        }
    }

    public function test_the_caller_is_on_the_page_after_the_print_controls_with_real_buttons(): void
    {
        foreach ($this->pages() as $slug => $html) {
            $this->assertSame(1, substr_count($html, 'data-bg-call-stage'), $slug);
            $this->assertStringContainsString('<h2 class="tl-h2" id="bg-call-h">Call the game</h2>', $html, $slug);
            foreach (['data-bg-call-next', 'data-bg-call-reset', 'data-bg-call-full'] as $b) {
                $this->assertSame(1, preg_match('/<button type="button"[^>]*'.$b.'[^>]*>([^<]+)<\/button>/', $html, $m), $slug.' '.$b);
                $this->assertNotSame('', trim($m[1]), $slug.' '.$b);
            }
            $this->assertStringContainsString('data-bg-call-reset>Start over</button>', $html, $slug);
            $this->assertStringContainsString('data-bg-call-full aria-pressed="false">Full screen</button>', $html, $slug);
            // the word on show is announced; the count and the list of those called are there
            $this->assertSame(1, preg_match('/<p class="bc-call-now" data-bg-call-now aria-live="polite" aria-atomic="true">/', $html), $slug);
            $this->assertStringContainsString('data-bg-call-count', $html, $slug);
            $this->assertStringContainsString('<ul data-bg-call-list aria-labelledby="bg-call-list-h">', $html, $slug);
            // the page still has one primary (red) button: Print
            $this->assertSame(1, substr_count($html, 'class="tl-print"'), $slug);

            // where it stands: after the tool and its Print buttons, before the reading part; no ad inside or beside it
            $start = strpos($html, '<section class="bc-caller');
            $end = strpos($html, '</section>', $start);
            $this->assertGreaterThan(strrpos($html, 'data-bg-print-caller'), $start, $slug);
            $this->assertLessThan(strpos($html, 'class="tl-after'), $end, $slug);
            $panel = substr($html, $start, $end - $start);
            foreach (['adsbygoogle', 'data-ad-', '<ins', '<script', '<a '] as $no) {
                $this->assertStringNotContainsString($no, $panel, $slug.': '.$no.' in the caller');
            }
            // it is not printed with the cards, and it says honestly where the game is kept
            $this->assertStringContainsString('class="bc-caller print:hidden"', $html, $slug);
            $this->assertStringContainsString('Nothing is sent to us.', $panel, $slug);
        }
    }

    public function test_the_button_names_what_the_page_calls(): void
    {
        $pages = $this->pages();
        $this->assertStringContainsString('data-bg-call-next>Next number</button>', $pages['bingo-card-generator']);
        $this->assertStringContainsString('data-bg-call-next>Next word</button>', $pages['mehndi-bingo']);
    }

    public function test_the_caller_is_not_a_new_address(): void
    {
        $this->get('/bingo-card-generator/call/')->assertNotFound();
        $this->get('/bingo-caller/')->assertNotFound();
    }

    public function test_the_generator_tells_readers_about_both_in_its_guide_and_answers(): void
    {
        $content = Printables::content('bingo-card-generator');
        // the questions stay at six to eight (BingoTest): the two features are told inside the answers they belong to
        $this->assertLessThanOrEqual(8, count($content['faq']));
        $answers = implode(' ', array_column($content['faq'], 1));
        $this->assertStringContainsString('turn on Large print', $answers);
        $this->assertStringContainsString('use Call the game', $answers);
        $this->assertStringContainsString('Call the game on this page', implode(' ', array_merge(...array_column($content['steps'], 1))));
        $html = $this->get('/bingo-card-generator/')->getContent();
        $this->assertStringContainsString('turn on Large print', $html);
    }

    public function test_the_card_and_caller_rules_pass(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $p = new Process([$node, base_path('tests/js/bingo.check.mjs')], base_path());
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }
}
