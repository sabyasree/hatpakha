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
        $this->assertStringContainsString('<title>'.e($this->titleEn($words['title'])).'</title>', $html);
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
            'data-rf="org"', 'data-rf="small"', 'data-rf="prefix"', 'data-rf="back"', 'data-rf-start', 'data-rf-count-in', 'max="1000"',
            'name="rf-pad" value="4"', 'data-rf-line="name"', 'data-rf-line="phone"', 'data-rf-line="email"', 'name="rf-style" value="classic"',
            'name="rf-style" value="minimal"', 'name="rf-per" value="8"', 'name="rf-per" value="10"', 'name="rf-paper" value="a4"',
            'data-rf-slips', 'data-rf-stack', 'data-rf-back', 'data-rf-front', 'data-rf-print', 'data-rf-print-slips'] as $c) {
            $this->assertStringContainsString($c, $html, $c);
        }
        // every field has its label; choices are real radio groups with a name
        preg_match_all('/<input id="([^"]+)"/', $html, $m);
        foreach ($m[1] as $id) {
            $this->assertStringContainsString('for="'.$id.'"', $html, $id);
        }
        foreach (['rf-pad', 'rf-style', 'rf-per', 'rf-paper'] as $g) {
            $this->assertMatchesRegularExpression('/role="radiogroup" aria-labelledby="'.$g.'-l"/', $html, $g);
        }
        // the guide and the neutral note on local rules
        foreach (Printables::content(self::SLUG)['words']['guide'] as [$heading]) {
            $this->assertStringContainsString(e($heading), $html);
        }
        $this->assertStringContainsString('Check the rules where you live', $html);
        $this->assertMatchesRegularExpression('/id="rf-event"[^>]*maxlength="70"/', $html);
        // D433: one primary action (Print), the h1 keeps its whole search phrase, nothing pre-filled with sample data
        $this->assertSame(1, substr_count($html, 'class="tl-print"'));
        $this->assertStringContainsString('Raffle Ticket Generator<span class="tl-sr">: </span><span class="tl-h1-more">Printable Numbered Tickets</span></h1>', $html);
        foreach (['Spring Fundraiser', 'Gift basket', 'School gym', 'Organized by the PTA'] as $sample) {
            $this->assertStringNotContainsString('value="'.$sample, $html, $sample);
            $this->assertStringNotContainsString('placeholder="'.$sample, $html, $sample);
        }
    }

    /** D433: ads sit after the tool and between the guide and the questions, never between the controls and Print. */
    public function test_ads_are_after_the_tool_and_never_by_its_buttons(): void
    {
        config(['services.adsense.force' => true, 'services.adsense.slots.english' => '11', 'services.adsense.slots.tool_faq' => '12', 'services.adsense.slots.sidebar' => '13']);
        $html = $this->get('/'.self::SLUG.'/')->getContent();
        $bench = strpos($html, 'data-tl-bench');
        $benchEnd = strpos($html, 'class="tl-after');
        $this->assertGreaterThan($benchEnd, strpos($html, 'data-ad-slot="11"'), 'the first in-content ad comes after the tool');
        $this->assertGreaterThan(strpos($html, 'How to run a raffle'), strpos($html, 'data-ad-slot="12"'), 'the second between the guide and the questions');
        $this->assertLessThan(strpos($html, 'id="faq"'), strpos($html, 'data-ad-slot="12"'));
        $this->assertDoesNotMatchRegularExpression('/data-ad-slot="1[12]"/', substr($html, $bench, $benchEnd - $bench), 'no ad inside the tool');
        $this->assertStringContainsString('class="tl-ad print:hidden"', $html, 'never printed');
    }
}
