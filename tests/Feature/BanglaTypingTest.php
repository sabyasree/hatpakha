<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** D360: বাংলা টাইপিং: the page, and the typing rules themselves (run with node, the same code the browser runs). */
class BanglaTypingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_has_the_desk_the_invitation_and_ads_only_after_the_tool(): void
    {
        config(['services.adsense.slots' => ['list' => '6', 'article_2' => '4'], 'services.adsense.force' => true]);
        $html = $this->get('/bangla-typing/')->assertOk()->getContent();
        $this->assertStringContainsString('data-typing-in', $html);
        $this->assertStringContainsString('autocapitalize="off"', $html, 'A phone must not turn t (ত) into T (ট)');
        $this->assertStringContainsString('href="'.url('/').'/submit/"', $html, 'Writers are invited to send their piece');
        $this->assertGreaterThan(strpos($html, 'data-typing-out'), strpos($html, 'data-ad-slot="6"'), 'The first ad comes after the tool');
        $this->assertStringContainsString('আপনার লেখা আমাদের কাছে আসে না', $html);
        $this->assertStringContainsString('data-typing-mode="bijoy"', $html, 'The Bijoy converter tabs');
        $this->assertStringContainsString('unicode2ascii (MIT লাইসেন্স)', $html, 'The free software is credited');
    }

    public function test_the_typing_rules(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        foreach (['bangla-phonetic', 'bijoy'] as $check) {   // the typing rules, and the Bijoy ↔ Unicode converter (25 round-trips and a known example)
            $p = new Process([$node, base_path('tests/js/'.$check.'.check.mjs')], base_path());
            $p->run();
            $this->assertSame('ok', trim($p->getOutput()), $check.': '.$p->getOutput().$p->getErrorOutput());
        }
    }
}
