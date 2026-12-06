<?php

namespace Tests\Feature;

use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** D393: the US passport photo 2x2 maker: the page, its rules and questions, and the crop geometry. */
class PassportPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-06 10:00:00', 'America/New_York'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_page_is_english_with_one_heading_and_its_own_address(): void
    {
        $this->get('/passport-photo-2x2')->assertRedirect(url('/passport-photo-2x2').'/');
        $html = $this->get('/passport-photo-2x2/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<link rel="canonical" href="'.Printables::url('passport-photo-2x2').'"', $html);
        $this->assertStringContainsString('data-tool="passport"', $html);
        $this->assertStringContainsString('<title>US Passport Photo 2x2 Maker: Free, Print on 4x6 | Hatpakha</title>', $html);
    }

    public function test_the_questions_are_on_the_page_and_in_the_structured_data(): void
    {
        $html = $this->get('/passport-photo-2x2/')->getContent();
        $faq = Printables::content('passport-photo-2x2')['faq'];
        $this->assertGreaterThanOrEqual(5, count($faq));
        preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
        $ld = implode("\n", $m[1]);
        foreach ($faq as [$q, $a]) {
            $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html);
            $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $ld, $q);
            $this->assertStringContainsString(json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $ld, $q);
        }
        foreach (['Can I take my own passport photo?', 'What size is a US passport photo in pixels?', 'Can I print a passport photo at CVS or Walgreens?', 'Can I smile in a passport photo?', 'Can I wear glasses in a passport photo?'] as $q) {
            $this->assertContains($q, array_column($faq, 0));
        }
    }

    public function test_the_rules_and_the_honest_note_are_right(): void
    {
        $html = $this->get('/passport-photo-2x2/')->getContent();
        // the State Department's numbers (sources in passport.js and the view)
        foreach (['2 x 2 inches (51 x 51 mm)', '1 to 1 3/8 inches (25 to 35 mm)', '50% to 69%', '56% to 69%', '600 x 600 to 1200 x 1200 pixels',
            'Plain white or off-white', 'Taken in the last 6 months', 'Take your glasses off', 'neutral expression or a natural smile, with both eyes open',
            'signed statement', 'no filters'] as $rule) {
            $this->assertStringContainsString($rule, $html, $rule);
        }
        // the note that the tool cannot promise acceptance, near the top, and the privacy promise
        $this->assertMatchesRegularExpression('#data-pp-disclaimer>.*cannot check every rule.*the U\.S\. Department of State decides whether a photo is accepted#s', $html);
        $this->assertLessThan(strpos($html, 'data-pp-file'), strpos($html, 'data-pp-disclaimer'));
        $this->assertStringContainsString('it is not uploaded, sent or kept anywhere', $html);
        // the photo is picked from the device (camera on phones), never sent: no form posts it
        $this->assertStringContainsString('accept="image/*"', $html);
        $this->assertDoesNotMatchRegularExpression('#<form[^>]*enctype#', $html);
    }

    public function test_the_page_script_sends_nothing(): void
    {
        foreach (['passport-page.js', 'passport.js'] as $f) {
            $js = file_get_contents(resource_path('js/tools/'.$f));
            foreach (['fetch(', 'XMLHttpRequest', 'sendBeacon', 'WebSocket', 'innerHTML'] as $bad) {
                $this->assertStringNotContainsString($bad, $js, $f.': '.$bad);
            }
        }
    }

    public function test_the_geometry_check_passes(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $p = new Process([$node, base_path('tests/js/passport.check.mjs')], base_path());
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }
}
