<?php

namespace Tests\Feature;

use App\Http\Controllers\ToolsController;
use App\Support\Tools;
use App\Support\ToolsEnglish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** D455: the English page of each Bengali tool, at /{tool}/en/: the same tool, the words in English. */
class ToolsEnglishTest extends TestCase
{
    use RefreshDatabase;

    private const BENGALI = '/[\x{0980}-\x{09FF}]/u';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-04 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_every_tool_but_the_letters_tool_has_an_english_page(): void
    {
        $this->assertSame(array_values(array_diff(array_keys(Tools::LIST), ['bangla-application-letter'])), ToolsEnglish::SLUGS);
        $this->assertSame(ToolsEnglish::SLUGS, array_keys(ToolsEnglish::pages()));
        $this->assertFalse(ToolsEnglish::has('bangla-application-letter'));
        $this->get('/bangla-application-letter/en/')->assertNotFound();
    }

    public function test_the_words_of_each_english_page(): void
    {
        foreach (ToolsEnglish::pages() as $slug => $p) {
            $this->assertTrue(method_exists(ToolsController::class, $p['method']), $slug.': the controller method');
            foreach (['title', 'description', 'h1', 'lead'] as $key) {
                $this->assertNotSame('', trim($p[$key]), $slug.': '.$key);
            }
            $this->assertDoesNotMatchRegularExpression(self::BENGALI, $p['title'], $slug.': an English title');
            $this->assertDoesNotMatchRegularExpression(self::BENGALI, $p['h1'], $slug.': an English heading');
            $this->assertLessThanOrEqual(60, mb_strlen($p['title']), $slug.': title length');
            $this->assertGreaterThanOrEqual(120, mb_strlen($p['description']), $slug.': description length');
            $this->assertLessThanOrEqual(155, mb_strlen($p['description']), $slug.': description length');

            // the same shape as the tool's own Bengali steps and questions, with one more question (the buttons) last
            $bn = Tools::steps($slug);
            $this->assertCount(count($bn), $p['steps'], $slug.': groups of steps');
            foreach ($bn as $i => [$head, $steps]) {
                $this->assertSame($head === null, $p['steps'][$i][0] === null, $slug.': heading of group '.$i);
                $this->assertCount(count($steps), $p['steps'][$i][1], $slug.': steps of group '.$i);
            }
            $this->assertCount(count(Tools::faq($slug)) + 1, $p['faq'], $slug.': questions');
            foreach ($p['faq'] as $qa) {
                $this->assertCount(2, $qa, $slug.': a question and its answer');
            }
            $this->assertStringContainsString('buttons in English?', $p['faq'][count($p['faq']) - 1][0], $slug.': the honest last question');
        }
    }

    public function test_every_english_page_opens_and_is_paired_with_the_bengali_page(): void
    {
        foreach (ToolsEnglish::pages() as $slug => $p) {
            $en = url('/'.$slug.'/en').'/';
            $bn = url('/'.$slug).'/';
            $this->assertSame($en, ToolsEnglish::url($slug));

            $html = $this->get('/'.$slug.'/en/')->assertOk()->getContent();
            $this->assertStringContainsString('<html lang="en">', $html, $slug);
            $this->assertSame(1, preg_match('/<title>(.*?)<\/title>/su', $html, $m), $slug.': a title');
            // the page's own title is English; the site's name follows it as on every page (App\Seo\Seo::fullTitle)
            $this->assertSame(e($this->titleEn($p['title'])), $m[1], $slug);
            $this->assertDoesNotMatchRegularExpression(self::BENGALI, str_replace(' | Hatpakha', '', $m[1]), $slug.': no Bengali letters in the title');
            $this->assertSame(1, preg_match('/<h1[^>]*>(.*?)<\/h1>/su', $html, $h), $slug.': one heading');
            $this->assertSame($p['h1'], trim(html_entity_decode(strip_tags($h[1]), ENT_QUOTES)), $slug.': the English heading');
            $this->assertStringContainsString('<link rel="canonical" href="'.$en.'">', $html, $slug.': canonical, trailing slash');
            $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.$en.'">', $html, $slug);
            $this->assertStringContainsString('<link rel="alternate" hreflang="bn" href="'.$bn.'">', $html, $slug);
            $this->assertStringNotContainsString('noindex', $html, $slug);
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $slug);
            if ($slug !== 'bangla-typing') {   // the typing page has its own layout: a letter table in place of the steps
                $this->assertStringContainsString('How to use it', $html, $slug);
                $this->assertStringContainsString(e($p['steps'][0][1][0]), $html, $slug.': the first step on the page');
            }
            $this->assertStringContainsString('Common questions', $html, $slug);
            $this->assertStringContainsString(e($p['faq'][0][0]), $html, $slug.': the first question on the page');
            $this->assertStringContainsString(e($p['lead']), $html, $slug.': the lead');
            $this->assertStringContainsString('class="tl-page', $html, $slug.': the tool itself is on the page');

            // without the trailing slash: 301 to the page (docs/SEO.md)
            $this->get('/'.$slug.'/en')->assertRedirect($en)->assertStatus(301);

            // the Bengali page points back, and stays Bengali
            $back = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString('<html lang="bn">', $back, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.$bn.'">', $back, $slug);
            $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.$en.'">', $back, $slug);
            $this->assertStringContainsString('<link rel="alternate" hreflang="bn" href="'.$bn.'">', $back, $slug);
        }
    }

    public function test_the_unicode_to_bijoy_page_opens_the_converter_the_other_way_round(): void
    {
        $html = $this->get('/unicode-to-bijoy/en/')->assertOk()->getContent();
        $this->assertStringContainsString('data-start-dir="unicode"', $html);
        $this->assertStringContainsString('Unicode to Bijoy Converter</h1>', $html);
        $this->assertStringNotContainsString('data-start-dir="unicode"', $this->get('/bijoy-converter/en/')->getContent());
    }

    public function test_the_english_pages_are_in_the_sitemap(): void
    {
        Cache::flush();
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (ToolsEnglish::SLUGS as $slug) {
            $this->assertStringContainsString('<loc>'.url('/'.$slug.'/en').'/</loc>', $xml, $slug);
        }
        $this->assertStringNotContainsString('/bangla-application-letter/en/', $xml);
    }
}
