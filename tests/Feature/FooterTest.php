<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D375: the shorter footer (outside proposal, UX and accessibility review). */
class FooterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-05 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function footer(string $html): string
    {
        $f = substr($html, strrpos($html, '<footer class="mt-16'));

        return substr($f, 0, strpos($f, '</footer>'));
    }

    public function test_one_footer_whose_groups_fold_on_a_phone_and_every_link_is_there_once(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<footer'), 'one footer');
        $f = $this->footer($html);

        // four groups, each a <details> whose <summary> holds the heading; sent open, so without JavaScript nothing is hidden
        $this->assertSame(4, substr_count($f, '<details data-foot-sec open'));
        foreach (['পড়ুন', 'লিখুন', 'আরও', 'হাতপাখা'] as $h) {
            $this->assertMatchesRegularExpression('~<summary[^>]*>\s*<h2[^>]*>'.$h.'</h2>~u', $f, $h);
        }
        $this->assertStringContainsString('[&::-webkit-details-marker]:hidden', $f);
        $this->assertStringContainsString('<script nonce=', $f, 'the folding script carries the CSP nonce');

        // no link twice (search engines and screen readers see each once)
        preg_match_all('~<a href="([^"#]+)"~', $f, $m);
        $this->assertSame(array_unique($m[1]), $m[1], 'a footer link appears twice');
        foreach ($m[1] as $href) {
            if (str_starts_with($href, url('/'))) {
                $this->assertStringEndsWith('/', $href, $href);
            }
        }
        foreach (['/submit', '/lekhar-dak', '/khela/purono', '/archive', '/privacy-policy', '/terms-conditions', '/feed'] as $p) {
            $this->assertStringContainsString('href="'.url($p).'/"', $f, $p);
        }
        $this->assertStringNotContainsString('bg-[#', $f, 'logo palette only');
    }

    public function test_social_links_have_names_and_the_year_comes_from_the_clock(): void
    {
        $f = $this->footer($this->get('/')->getContent());
        $this->assertStringContainsString('href="https://www.facebook.com/Hatpakhaonline" rel="noopener me" target="_blank"', $f);
        $this->assertStringContainsString('<span class="sr-only">হাতপাখা ফেসবুকে (নতুন ট্যাবে)</span>', $f);
        $this->assertStringContainsString('হাতপাখা ইনস্টাগ্রামে', $f);
        $this->assertStringContainsString('হোয়াটসঅ্যাপ চ্যানেল', $f);
        $this->assertStringContainsString('© ২০১২–২০২৭ হাতপাখা', $f);
        $this->assertStringContainsString('data-app-badges', $f);
    }

    public function test_the_bottom_bar_room_sits_inside_the_navy_footer(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('<footer class="mt-16 bg-navy text-paper pb-[calc(5.5rem+env(safe-area-inset-bottom))] md:pb-0">', $html);
        preg_match('~<body class="([^"]*)"~', $html, $b);
        $this->assertStringNotContainsString('pb-[calc', $b[1]);
    }
}
