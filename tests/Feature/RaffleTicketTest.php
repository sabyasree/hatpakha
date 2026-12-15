<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D432: the raffle ticket generator. The numbering, paging and date rules are checked in tests/js/raffle.check.mjs. */
class RaffleTicketTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'raffle-ticket-generator';

    public function test_it_is_an_english_tool_page_with_its_questions(): void
    {
        $html = $this->get('/'.self::SLUG.'/')->assertOk()->getContent();
        $words = Printables::content(self::SLUG)['words'];
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.self::SLUG).'/"', $html);
        $this->assertStringContainsString('<title>'.e($words['title']).' | Hatpakha</title>', $html);
        $this->assertLessThanOrEqual(60, mb_strlen($words['title']));
        $this->assertLessThanOrEqual(155, mb_strlen($words['description']));
        $this->assertStringContainsString('content="'.e($words['description']).'"', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $faq = Printables::content(self::SLUG)['faq'];
        $this->assertGreaterThanOrEqual(6, count($faq));
        $this->assertLessThanOrEqual(8, count($faq));
        foreach ($faq as [$q, $a]) {
            $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
            $this->assertStringContainsString(e($a), $html, $q);
            $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
        }
        $this->assertNotEmpty(Printables::content(self::SLUG)['steps']);
        $this->get('/'.self::SLUG)->assertRedirect(url('/'.self::SLUG).'/');
    }

    public function test_the_tool_and_its_controls_are_on_the_page(): void
    {
        $html = $this->get('/'.self::SLUG.'/')->getContent();
        $this->assertStringContainsString('data-tool="raffle" lang="en"', $html);
        foreach (['data-rf="event"', 'data-rf="prize"', 'data-rf="date"', 'data-rf="time"', 'data-rf="place"', 'data-rf="currency"', 'data-rf="price"',
            'data-rf="org"', 'data-rf="small"', 'data-rf="prefix"', 'data-rf-start', 'max="1000"', 'data-rf-pad="4"', 'data-rf-line="name"',
            'data-rf-line="phone"', 'data-rf-line="email"', 'data-rf-style="classic"', 'data-rf-style="minimal"', 'data-rf-per="8"', 'data-rf-per="10"',
            'data-rf-paper="a4"', 'data-rf-slips', 'data-rf-stack', 'data-rf-back', 'data-rf-preview', 'data-rf-print', 'data-rf-print-slips'] as $c) {
            $this->assertStringContainsString($c, $html, $c);
        }
        // every field has its label
        preg_match_all('/<input id="([^"]+)"/', $html, $m);
        foreach ($m[1] as $id) {
            $this->assertStringContainsString('for="'.$id.'"', $html, $id);
        }
        // the guide and the neutral note on local rules
        foreach (Printables::content(self::SLUG)['words']['guide'] as [$heading]) {
            $this->assertStringContainsString(e($heading), $html);
        }
        $this->assertStringContainsString('Check the rules where you live', $html);
        // a long event name fits (the ticket wraps it), and the first view says the ticket is a sample
        $this->assertMatchesRegularExpression('/id="rf-event"[^>]*maxlength="70"/', $html);
        $this->assertStringContainsString('data-rf-label>Sample — type your details below</p>', $html);
        $this->assertSame(2, substr_count($html, 'data-rf-print '));   // above the form on a wide screen, after it on a phone
    }
}
