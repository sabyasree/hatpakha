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
            // D379: the four nearest tools are linked from the foot (the hub has them all), and the next step under the tool
            foreach (array_slice(array_keys(Tools::others($slug)), 0, 4) as $o) {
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
        $this->assertStringContainsString('১৪ এপ্রিল ১৯৮৮ থেকে', $this->get('/bangla-date-converter/?date=1980-01-01')->getContent());

        $back = $this->get('/bangla-date-converter/?din=১৯&mas=8&sal=১৪৩৩&where=bd')->getContent();
        $this->assertMatchesRegularExpression('~data-reverse>৪ ডিসেম্বর ২০২৬, শুক্রবার<~u', $back);
        $this->assertStringContainsString('মাসে ৩০ দিন', $this->get('/bangla-date-converter/?din=31&mas=8&sal=1433&where=bd')->getContent());
        $this->assertStringContainsString('এখনও পঞ্জিকার সঙ্গে মেলানো হয়নি', $this->get('/bangla-date-converter/?din=1&mas=1&sal=1440&where=wb')->getContent());
    }

    public function test_bangladesh_dates_before_2019_follow_the_1987_rule(): void
    {
        // the dates the newspapers gave for the old rule (bdnews24, Prothom Alo, October 2019)
        $old = $this->get('/bangla-date-converter/?date=2018-02-21')->getContent();
        $this->assertStringContainsString('৯ ফাল্গুন ১৪২৪', $old);
        $this->assertStringContainsString('data-bd-old', $old, 'says which rule');
        $this->assertStringContainsString('২ পৌষ ১৪২৫', $this->get('/bangla-date-converter/?date=2018-12-16')->getContent());
        $this->assertStringContainsString('৩১ ফাল্গুন ১৪২২', $this->get('/bangla-date-converter/?date=2016-03-14')->getContent(), 'Falgun had 31 days in a leap year');
        // the switch: 31 আশ্বিন 1426 was 16 October 2019
        $this->assertStringContainsString('৩১ আশ্বিন ১৪২৬', $this->get('/bangla-date-converter/?date=2019-10-16')->getContent());
        $this->assertStringNotContainsString('data-bd-old', $this->get('/bangla-date-converter/?date=2019-10-16')->getContent());
        $this->assertStringContainsString('১ বৈশাখ ১৩৯৫', $this->get('/bangla-date-converter/?date=1988-04-14')->getContent());
        $back = $this->get('/bangla-date-converter/?din=9&mas=11&sal=1424&where=bd')->getContent();
        $this->assertMatchesRegularExpression('~data-reverse>২১ ফেব্রুয়ারি ২০১৮~u', $back);
        $this->assertStringContainsString('সন ১৩৯৫ থেকে', $this->get('/bangla-date-converter/?din=1&mas=1&sal=1390&where=bd')->getContent());
    }

    public function test_the_age_calculator(): void
    {
        $html = $this->get('/bangla-age-calculator/?dob=2000-01-31&on=2026-12-04')->getContent();
        $this->assertStringContainsString('data-age>২৬ বছর ১০ মাস ৪ দিন<', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow"', $html);
        $this->assertStringContainsString('বাংলাদেশ: ১৮ মাঘ ১৪০৬', $html, 'the Bengali birth date by the 1987 rule');
        $this->assertStringContainsString('৩১ জানুয়ারি ২০২৭, রবিবার', $html, 'next birthday');
        $this->assertStringContainsString('আর ৫৮ দিন বাকি (২৭ বছর হবে)', $html);
        // months are counted from the birth day: 31 January + 1 month = 29 February 2000
        $this->assertStringContainsString('data-age>০ বছর ১ মাস ১ দিন<', $this->get('/bangla-age-calculator/?dob=2000-01-31&on=2000-03-01')->getContent());
        // a 29 February birthday counts on 28 February
        $this->assertStringContainsString('data-age>২৫ বছর ০ মাস ০ দিন<', $this->get('/bangla-age-calculator/?dob=2000-02-29&on=2025-02-28')->getContent());
        // today, with no "on" date; and today's birthday
        $this->assertStringContainsString('শুভ জন্মদিন', $this->get('/bangla-age-calculator/?dob=1990-12-04')->getContent());
        $this->assertStringContainsString('জন্মতারিখ “কোন তারিখে বয়স”-এর পরে', $this->get('/bangla-age-calculator/?dob=2027-01-01')->getContent());
        $this->assertStringContainsString('বোঝা গেল না', $this->get('/bangla-age-calculator/?dob=2000-02-30')->getContent());
        $this->assertStringContainsString('আন্দাজে দিচ্ছি না', $this->get('/bangla-age-calculator/?dob=1970-05-01')->getContent(), 'before 1988 no Bengali date is guessed');
        $this->assertStringContainsString('index, follow', $this->get('/bangla-age-calculator/')->getContent());
    }

    public function test_the_typing_test_and_the_photo_maker_run_in_the_browser(): void
    {
        $html = $this->get('/bangla-typing-test/')->getContent();
        preg_match('~<script type="application/json" data-passages>(.*?)</script>~s', $html, $m);
        $passages = json_decode($m[1], true);
        $this->assertCount(count(\App\Support\TypingPassages::LIST), $passages);
        foreach ($passages as $p) {
            $this->assertGreaterThan(40, count(preg_split('/\s+/u', $p['text'])), $p['title'].': long enough for a minute');
            $this->assertMatchesRegularExpression('/।$/u', $p['text'], $p['title'].' ends with a দাঁড়ি');
        }
        $this->assertStringContainsString('data-mode="phonetic"', $html);
        $this->assertStringNotContainsString('<form', substr($html, strpos($html, 'data-tool="typing-test"'), 8000));

        $photo = $this->get('/bangla-text-on-photo/')->getContent();
        $this->assertStringContainsString('data-canvas', $photo);
        $this->assertStringContainsString('আপনার লেখা আর ছবি আমাদের কাছে আসে না', $photo);
        // only logo colours on the picture (docs/DESIGN.md)
        preg_match_all('/data-bg="(#[0-9A-F]{6})" data-fg="(#[0-9A-F]{6})"/', $photo, $c);
        $this->assertNotEmpty($c[1]);
        $palette = ['#FBEBD8', '#13212C', '#CB1B32', '#DDF1FA', '#F08D90', '#EFC08D', '#FFFFFF', '#12304A'];
        $this->assertSame([], array_diff([...$c[1], ...$c[2]], $palette));
        // white words only on red or navy
        foreach ($c[1] as $i => $bg) {
            if ($c[2][$i] === '#FFFFFF') {
                $this->assertContains($bg, ['#CB1B32', '#13212C']);
            }
        }
    }

    public function test_the_fixer_and_the_sheet_maker_run_in_the_browser(): void
    {
        $fixer = $this->get('/bangla-text-fixer/')->getContent();
        foreach (['order', 'spaces', 'lines', 'invisible', 'dari'] as $o) {
            $this->assertStringContainsString('data-opt="'.$o.'"', $fixer, 'each fix can be switched off');
        }
        $this->assertStringContainsString('আমি তোমাকে ভালোবাসি', $fixer, 'the example table (checked by tools.check.mjs)');
        $this->assertStringContainsString('href="'.url('/bijoy-converter').'/"', $fixer, 'Bijoy text is sent to the converter');

        $sheet = $this->get('/bangla-handwriting-sheet/')->getContent();
        $this->assertStringContainsString('data-preset="অ আ ই ঈ উ ঊ ঋ এ ঐ ও ঔ"', $sheet);
        $this->assertStringContainsString('data-paper="letter"', $sheet);
        $this->assertStringContainsString('href="'.url('/janun/learn-bengali/worksheets').'/"', $sheet, 'the ready-made sheets are linked');

        foreach ([$fixer, $sheet] as $html) {
            // nothing is posted, and no name the site-wide script already uses (a data-sheet once broke the menus)
            $tool = substr($html, strpos($html, 'data-tool="'), 9000);
            $this->assertStringNotContainsString('method="post"', $tool);
            $this->assertDoesNotMatchRegularExpression('/data-(sheet|share|list)[ =>]/', $tool);
        }
    }

    public function test_each_tool_has_its_own_share_picture(): void
    {
        foreach (array_keys(Tools::LIST) as $slug) {
            $this->assertFileExists(public_path('images/og/tool-'.$slug.'.jpg'), $slug.': run node scripts/make-tool-og.cjs');
            $this->assertStringContainsString('images/og/tool-'.$slug.'.jpg', $this->get('/'.$slug.'/')->getContent());
        }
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
        foreach ([['docx'], ['gpa'], ['resizer'], ['invitation'], ['land', json_encode(\App\Support\LandUnits::UNITS, JSON_UNESCAPED_UNICODE)], ['tools', json_encode([$wb, $bd], JSON_UNESCAPED_UNICODE)]] as $args) {
            $p = new Process([$node, base_path('tests/js/'.$args[0].'.check.mjs'), ...array_slice($args, 1)], base_path());
            $p->run();
            $this->assertSame('ok', trim($p->getOutput()), $args[0].': '.$p->getOutput().$p->getErrorOutput());
        }
    }

    public function test_round_four_review_fixes_hold(): void   // D379
    {
        // descriptions are never cut inside a word; titles stay short enough for Google
        $this->assertSame('এক দুই', \App\Seo\Seo::cut('এক দুই তিন', 8));
        foreach (array_keys(\App\Support\Tools::LIST) as $slug) {
            $html = $this->get(\App\Support\Tools::url($slug))->assertOk()->getContent();
            preg_match('/<title>([^<]*)<\/title>/u', $html, $t);
            $this->assertLessThanOrEqual(72, mb_strlen(html_entity_decode($t[1])), $slug.' title');
            $this->assertStringContainsString('data-tool-share', $html, $slug.' share bar');
            $this->assertStringContainsString('utm_campaign='.$slug, $html);
        }
        // the age limit: facts only
        $this->get('/bangla-age-calculator/?dob=1996-06-10&on=2026-12-05&limit=30')->assertSee('৩০ বছর পূর্ণ হয়েছে', false)->assertSee('১৭৮ দিন আগে', false);
        // D381: the biodata maker was removed; its address goes to the tools page
        $this->get('/bangla-biodata/')->assertRedirect(\App\Support\Url::to('/tools'))->assertStatus(301);
        $this->assertArrayNotHasKey('bangla-biodata', Tools::LIST);
        $this->get('/janun/learn-bengali/worksheets/')->assertSee(\App\Support\Tools::url('bangla-handwriting-sheet'), false);
    }

    public function test_round_five_tools_work(): void   // D380
    {
        // Unicode → Bijoy is its own page on the same converter, starting the other way round
        $this->get('/unicode-to-bijoy/')->assertOk()->assertSee('data-start-dir="unicode"', false);
        $this->get('/bijoy-converter/')->assertOk()->assertDontSee('data-start-dir="unicode"', false);

        // the printable calendar: 12 real month tables; a chosen year or calendar is not a second page for Google
        $html = $this->get('/bangla-calendar-pdf/')->assertOk()->assertSee('data-cal-sheet', false)->getContent();
        $this->assertSame(12, substr_count($html, 'class="cal-month'));
        $this->assertStringNotContainsString('noindex', $html);
        $this->get('/bangla-calendar-pdf/?sal=১৪৩৩&cal=wb')->assertOk()->assertSee('noindex', false);

        // D388: the printed sheets: a cover and twelve month pages, or two sheets of six; Hatpakha on every sheet
        [$one, $six] = [self::between($html, '<template data-cal-print="one">'), self::between($html, '<template data-cal-print="six">')];
        $this->assertSame(13, substr_count($one, 'class="pc-page'));
        $this->assertSame(2, substr_count($six, 'class="pc-page'));
        foreach ([$one, $six] as $sheet) {
            $this->assertSame(substr_count($sheet, 'class="pc-page'), substr_count($sheet, 'class="pc-foot"'), 'a footer on every sheet');
            $this->assertGreaterThanOrEqual(substr_count($sheet, 'class="pc-page'), substr_count($sheet, 'images/logo-wordmark.png'), 'the logo on every sheet');
            $this->assertSame(substr_count($sheet, 'class="pc-page'), substr_count($sheet, 'class="pc-qr-svg"'), 'the QR code on every sheet');
            $this->assertStringContainsString('hatpakha.com', $sheet);
        }
        // D389: West Bengal by default; Bangladesh when asked for (tools.js asks for it for a reader in Bangladesh)
        $this->assertStringContainsString('<option value="wb" selected', $html);
        $this->assertStringNotContainsString('শুক্রবার (সাপ্তাহিক ছুটি)', $html);
        $bd = $this->get('/bangla-calendar-pdf/?cal=bd')->assertOk()->assertSee('noindex', false)->getContent();
        $this->assertStringContainsString('<option value="bd" selected', $bd);
        $this->assertStringContainsString('<div class="pc-wd pc-hol">শুক্রবার</div>', self::between($bd, '<template data-cal-print="one">'));   // Bangladesh: Friday is the weekly holiday

        // land units: the fixed sizes are the sourced ones, the local ones are left for the reader
        $this->assertSame(435.6, \App\Support\LandUnits::UNITS['shatak'][2]);
        $this->assertSame(720, (int) \App\Support\LandUnits::UNITS['katha'][2]);
        $this->assertSame(14400, (int) \App\Support\LandUnits::UNITS['bigha'][2]);
        $this->assertNull(\App\Support\LandUnits::UNITS['kani'][2]);
        $this->get('/land-measurement-converter/')->assertOk()->assertSee('data-land-units', false);

        foreach (['photo-signature-resizer' => 'resizer', 'gpa-calculator' => 'gpa', 'bangla-invitation-card' => 'invitation', 'land-measurement-converter' => 'land'] as $slug => $tool) {
            $this->get('/'.$slug.'/')->assertOk()->assertSee('data-tool="'.$tool.'"', false);
            $this->assertNotEmpty(Tools::RELATED[$slug] ?? [], $slug);
        }
    }

    public function test_the_invitation_card_shows_its_designs_as_pictures(): void   // D387
    {
        $html = $this->get('/bangla-invitation-card/')->assertOk()->getContent();
        preg_match_all('/data-inv-design="([a-z]+)"/', $html, $buttons);
        preg_match_all('/data-inv-thumb="([a-z]+)"/', $html, $thumbs);
        $this->assertGreaterThanOrEqual(6, count($buttons[1]));
        $this->assertSame($buttons[1], $thumbs[1], 'each design button carries a small picture of the card');
        // the same designs, and the same names, as the drawing code
        $js = file_get_contents(resource_path('js/tools/invitation-designs.js'));
        foreach ($buttons[1] as $key) {
            $this->assertMatchesRegularExpression('/\n    '.$key.": \{\n        label: '([^']+)'/u", $js, $key);
            preg_match('/\n    '.$key.": \{\n        label: '([^']+)'/u", $js, $label);
            $this->assertStringContainsString('>'.$label[1].'</span>', $html, $key.' name');
        }
        $this->assertSame(count($buttons[1]), preg_match_all("/\n    [a-z]+: \{\n        label: '/", $js), 'every design has a button');
        $this->assertStringContainsString("'hatpakha.com'", $js, 'the small credit on the card');
        // D390: the West Bengal designs and occasions
        foreach (['jora', 'shankha', 'benarasi', 'pot', 'terracotta', 'kantha', 'ghot', 'kolkata'] as $key) {
            $this->assertContains($key, $buttons[1]);
        }
        $this->assertStringContainsString('data-inv-occasion="upanayan"', $html);
        $this->assertStringContainsString('data-inv-occasion="sadh"', $html);
        $this->assertStringContainsString('data-inv-suits', $html, 'the occasion\'s own designs are marked');
    }

    /** The markup of one <template> on the page. */
    private static function between(string $html, string $open): string
    {
        $from = strpos($html, $open);
        self::assertNotFalse($from, $open);

        return substr($html, $from, strpos($html, '</template>', $from) - $from);
    }

    public function test_the_tool_pages_have_the_bengali_tools_strip_with_their_own_tool_marked(): void
    {
        // D433 (UX review): the twin of the English printables' bar
        $html = $this->get('/bangla-application-letter/')->assertOk()->getContent();
        $bar = substr($html, strpos($html, '<nav aria-label="বাংলা টুলস"'), 3000);
        $this->assertStringContainsString('class="tl-bar tl-bar-in', $bar);
        $this->assertStringContainsString(url('/bangla-application-letter').'/" aria-current="page"', $bar);
        $this->assertStringContainsString('href="'.url('/bijoy-converter').'/"', $bar);
        $this->assertLessThan(strpos($html, '<h1'), strpos($html, '<nav aria-label="বাংলা টুলস"'));
        $this->assertStringNotContainsString('class="tl-facts"', $html, 'no stat chips on a tool page');
        $hub = $this->get('/tools/')->assertOk()->getContent();
        $this->assertStringContainsString('class="tl-bar-home" aria-current="page"', $hub);
    }
}
