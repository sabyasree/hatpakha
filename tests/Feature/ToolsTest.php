<?php

namespace Tests\Feature;

use App\Support\BengaliBasics;
use App\Support\Tools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** D376: বাংলা টুলস: a page per tool, found by search, easy to use, ads only after the tool. */
class ToolsTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_every_tool_has_its_own_findable_page(): void
    {
        config(['services.adsense.slots' => ['list' => '6'], 'services.adsense.force' => true]);
        foreach (array_keys(Tools::LIST) as $slug) {
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            // the questions on the page are the questions in the FAQPage data, word for word
            foreach (Tools::faq($slug) as [$q, $a]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP), $html, $q);
            }
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $slug);
            $this->assertStringContainsString('"@type":"WebApplication"', $html, $slug);
            $this->assertStringContainsString('"name":"বাংলা টুলস"', $html, $slug.': breadcrumb through the tools page');
            if ($slug !== 'bangla-typing') {   // the typing page teaches with its letter table instead
                $this->assertStringContainsString('কীভাবে ব্যবহার করবেন', $html, $slug);
            }
            // the first ad comes after the tool (the invitation to send writing comes first)
            $this->assertGreaterThan(strpos($html, 'লেখা পাঠান →'), strpos($html, 'data-ad-slot="6"'), $slug);
            // every other tool is linked from the foot
            foreach (array_keys(Tools::others($slug)) as $o) {
                $this->assertStringContainsString('href="'.url('/'.$o).'/"', $html, $slug.' → '.$o);
            }
        }
        $hub = $this->get('/tools/')->assertOk()->getContent();
        foreach (array_keys(Tools::LIST) as $slug) {
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $hub);
        }
        $sitemap = $this->get('/sitemap-pages.xml')->getContent();
        foreach (['tools', 'bijoy-converter', 'bangla-number-to-words', 'bangla-word-counter', 'bangla-date-converter'] as $p) {
            $this->assertStringContainsString('<loc>'.url('/'.$p).'/</loc>', $sitemap, $p);
        }
        $home = $this->get('/')->getContent();
        $this->assertStringContainsString('href="'.url('/bijoy-converter').'/"', $home, 'footer link');
        $this->assertStringContainsString('href="'.url('/tools').'/"', $home, 'footer and menu link');
    }

    public function test_the_bijoy_converter_takes_files_and_says_nothing_is_uploaded(): void
    {
        $html = $this->get('/bijoy-converter/')->getContent();
        $this->assertStringContainsString('data-tool="bijoy"', $html);
        $this->assertStringContainsString('accept=".docx,.txt,.srt', $html);
        $this->assertStringContainsString('data-save="docx"', $html);
        $this->assertStringContainsString('আপনার লেখা বা ফাইল আমাদের কাছে আসে না', $html);
        $this->assertStringContainsString('unicode2ascii (MIT লাইসেন্স)', $html, 'the free software is credited');
        $this->assertStringNotContainsString('<form', substr($html, strpos($html, 'data-tool="bijoy"'), 6000), 'nothing is posted to the server');
        // the typing page no longer has the Bijoy tabs, it points here
        $typing = $this->get('/bangla-typing/')->getContent();
        $this->assertStringNotContainsString('data-typing-mode="bijoy"', $typing);
        $this->assertStringContainsString('href="'.url('/bijoy-converter').'/"', $typing);
    }

    public function test_number_words_come_from_the_checked_list_and_the_1_to_100_table_is_on_the_page(): void
    {
        $html = $this->get('/bangla-number-to-words/')->getContent();
        $this->assertStringContainsString('চোদ্দো<span class="text-sm text-ink2"> / চৌদ্দ</span>', $html);
        $this->assertStringContainsString('নিরানব্বই', $html);
        preg_match('~<script type="application/json" data-ones>(.*?)</script>~s', $html, $m);
        $lists = json_decode($m[1], true);
        $this->assertSame(['শূন্য', 'এক'], array_slice($lists['wb'], 0, 2));
        $this->assertSame(['চোদ্দো', 'চৌদ্দ', 'কুড়ি', 'বিশ'], [$lists['wb'][14], $lists['bd'][14], $lists['wb'][20], $lists['bd'][20]]);
        $this->assertCount(100, $lists['bd'], '0 to 99');
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow"', $this->get('/bangla-number-to-words/?n=500')->getContent(), 'a filled-in copy is not indexed');
        // a Facebook or campaign visit is the same page and stays indexable (SEO review)
        $this->assertStringContainsString('index, follow', $this->get('/bangla-number-to-words/?fbclid=x&utm_source=fb')->getContent());
        $this->assertStringNotContainsString('noindex', $this->get('/bangla-date-converter/?fbclid=x')->getContent());
    }

    public function test_the_date_converter_works_without_javascript_both_ways(): void
    {
        $html = $this->get('/bangla-date-converter/')->getContent();
        $this->assertStringContainsString('১৯ অগ্রহায়ণ ১৪৩৩', $html, 'today in Bangladesh');
        $this->assertStringContainsString('৪ ডিসেম্বর ২০২৬, শুক্রবার', $html);
        $this->assertStringContainsString('হেমন্তকাল', $html);
        $this->assertStringContainsString('data-wb-none', $html, 'West Bengal is not guessed when the month is not checked');
        $this->assertStringContainsString('index, follow', $html);

        $page = $this->get('/bangla-date-converter/?date=2026-04-14')->getContent();
        $this->assertStringContainsString('১ বৈশাখ ১৪৩৩', $page);
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow"', $page);
        $this->assertStringContainsString('বোঝা গেল না', $this->get('/bangla-date-converter/?date=2026-02-30')->getContent());
        $this->assertStringContainsString('১৪ এপ্রিল ২০১৯ থেকে', $this->get('/bangla-date-converter/?date=2001-01-01')->getContent());

        $back = $this->get('/bangla-date-converter/?din=১৯&mas=8&sal=১৪৩৩&where=bd')->getContent();
        $this->assertMatchesRegularExpression('~data-reverse>৪ ডিসেম্বর ২০২৬, শুক্রবার<~u', $back);
        $this->assertStringContainsString('মাসে ৩০ দিন', $this->get('/bangla-date-converter/?din=31&mas=8&sal=1433&where=bd')->getContent());
        $this->assertStringContainsString('এখনও পঞ্জিকার সঙ্গে মেলানো হয়নি', $this->get('/bangla-date-converter/?din=1&mas=1&sal=1440&where=wb')->getContent());
    }

    public function test_a_piece_cannot_take_a_tool_page_address(): void
    {
        $post = $this->makePost(['slug' => 'bijoy-converter']);
        $this->assertSame('bijoy-converter-2', $post->slug);
    }

    public function test_the_tools_themselves(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $wb = array_values([0 => 'শূন্য'] + array_slice(BengaliBasics::NUMBERS, 0, 99, true));
        $bd = $wb;
        foreach (BengaliBasics::NUMBERS_BD as $n => $w) {
            if ($n < 100) {
                $bd[$n] = $w;
            }
        }
        foreach ([['docx'], ['tools', json_encode([$wb, $bd], JSON_UNESCAPED_UNICODE)]] as $args) {
            $p = new Process([$node, base_path('tests/js/'.$args[0].'.check.mjs'), ...array_slice($args, 1)], base_path());
            $p->run();
            $this->assertSame('ok', trim($p->getOutput()), $args[0].': '.$p->getOutput().$p->getErrorOutput());
        }
    }
}
