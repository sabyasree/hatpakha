<?php

namespace Tests\Feature;

use App\Support\Dorkhasto;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** D432 দরখাস্ত ও চিঠি: the main page, a page per purpose with its own sample in both styles, and one template source. */
class ApplicationLetterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private const JSON = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;

    public function test_the_main_page_teaches_the_parts_and_links_every_purpose(): void
    {
        $html = $this->get('/bangla-application-letter/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/bangla-application-letter').'/"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('data-tool="application"', $html);
        $this->assertStringContainsString('দরখাস্ত লেখার নিয়ম</h2>', $html);
        foreach (['বরাবর', 'সমীপেষু', 'বিনীত নিবেদক', 'আপনার একান্ত অনুগত'] as $w) {
            $this->assertStringContainsString($w, $html, 'the table of parts, both styles');
        }
        foreach (Dorkhasto::FAQ as [$q]) {
            $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
            $this->assertStringContainsString(json_encode($q, self::JSON), $html, $q);
        }
        foreach (Dorkhasto::slugs() as $s) {
            $this->assertStringContainsString('href="'.url('/bangla-application-letter/'.$s).'/"', $html, $s);
        }
        $this->assertStringContainsString('কীভাবে ব্যবহার করবেন', $html);
        $this->assertStringContainsString('"@type":"WebApplication"', $html);
        // the tool starts with the most searched purpose; nothing is posted
        preg_match('~<script type="application/json" data-dk-data>(.*?)</script>~s', $html, $m);
        $this->assertSame(Dorkhasto::FIRST, json_decode($m[1], true)['slug']);
        $this->assertStringNotContainsString('<form', substr($html, strpos($html, 'data-tool="application"'), 20000));
        $this->assertStringContainsString('আমাদের কাছে আসে না', $html);
    }

    public function test_every_purpose_has_its_own_page_sample_rules_and_questions(): void
    {
        config(['services.adsense.slots' => ['list' => '6'], 'services.adsense.force' => true]);
        $titles = [];
        foreach (Dorkhasto::PURPOSES as $slug => $p) {
            $url = url('/bangla-application-letter/'.$slug).'/';
            $html = $this->get('/bangla-application-letter/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString('<link rel="canonical" href="'.$url.'"', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            // D433: the h1 keeps the whole phrase ("…: নিয়ম ও নমুনা"); the second half is its sub-line
            $this->assertStringContainsString('>'.e($p['name']).'<span class="tl-sr">: </span><span class="tl-h1-more">নিয়ম ও নমুনা</span></h1>', $html, $slug);
            preg_match('/<title>([^<]*)<\/title>/u', $html, $t);
            $this->assertLessThanOrEqual(72, mb_strlen(html_entity_decode($t[1])), $slug.' title');
            $titles[] = $t[1];
            // breadcrumb through the tools page and the main page, as on the page
            $this->assertStringContainsString('"name":"বাংলা টুলস"', $html, $slug);
            $this->assertStringContainsString('"item":"'.url('/bangla-application-letter').'/"', $html, $slug);
            $this->assertStringContainsString('"item":"'.$url.'"', $html, $slug);
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $slug);
            $this->assertGreaterThanOrEqual(2, count($p['faq']), $slug);
            foreach ($p['faq'] as [$q]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
                $this->assertStringContainsString(json_encode($q, self::JSON), $html, $q);
            }
            foreach ($p['guide'] as $g) {
                $this->assertStringContainsString(e($g), $html, $slug.' guide');
            }
            // D432 review: questions of its own; the general how-to only once, on the main page (linked)
            $this->assertGreaterThanOrEqual(4, count($p['faq']), $slug);
            $this->assertStringNotContainsString('কীভাবে ব্যবহার করবেন', $html, $slug);
            $this->assertStringContainsString('দরখাস্ত লেখার নিয়ম, ধাপে ধাপে →', $html, $slug);
            // a date range warns about an end before its start
            $this->assertSame(array_key_exists('from', $p['fields']), str_contains($html, 'data-dk-warn'), $slug.' date warning');
            // the tool here writes this purpose; both samples are on the page, whole
            preg_match('~<script type="application/json" data-dk-data>(.*?)</script>~s', $html, $m);
            $this->assertSame($slug, json_decode($m[1], true)['slug']);
            $words = strip_tags($html);   // D433: the sample's example names are marked (<span class="dk-eg">) inside a line
            foreach (['bd', 'wb'] as $style) {
                $text = Dorkhasto::text(Dorkhasto::sample($slug, $style, CarbonImmutable::create(2026, 12, 15)));
                $this->assertDoesNotMatchRegularExpression('/[{}]|\(\(|\)\)|\[\[|\]\]|……/u', $text, "$slug $style: no template marks or gaps");
                foreach (explode("\n", $text) as $line) {
                    if ($line !== '') {
                        $this->assertStringContainsString(e($line), $words, "$slug $style: $line");
                    }
                }
            }
            $this->assertStringContainsString('বাংলাদেশের নিয়মে', $html);
            $this->assertStringContainsString('পশ্চিমবঙ্গের নিয়মে', $html);
            $this->assertStringContainsString('aria-current="page"', $html);
            $this->assertGreaterThan(strpos($html, 'লেখা পাঠান →'), strpos($html, 'data-ad-slot'), $slug.': the first ad after the tool');
        }
        $this->assertCount(count($titles), array_unique($titles), 'every purpose page has its own title');
        // D432 review: descriptions fit Google's snippet whole
        $this->assertLessThanOrEqual(150, mb_strlen(Dorkhasto::DESCRIPTION));
        foreach (Dorkhasto::PURPOSES as $slug => $p) {
            $this->assertLessThanOrEqual(150, mb_strlen($p['description']), $slug.' description');
        }
        $this->assertCount(count(Dorkhasto::PURPOSES), array_unique(array_column(Dorkhasto::PURPOSES, 'description')));

        $this->get('/bangla-application-letter/no-such-letter/')->assertNotFound();
        $this->get('/bangla-application-letter/chhutir-dorkhasto')->assertStatus(301);
    }

    public function test_the_two_styles_follow_their_own_conventions(): void
    {
        $day = CarbonImmutable::create(2026, 12, 15);
        $bd = Dorkhasto::text(Dorkhasto::sample('chhutir-dorkhasto', 'bd', $day));
        $wb = Dorkhasto::text(Dorkhasto::sample('chhutir-dorkhasto', 'wb', $day));
        $this->assertStringStartsWith("বরাবর\nপ্রধান শিক্ষক\nক খ গ উচ্চ বিদ্যালয়\nঢাকা।", $bd);
        $this->assertStringContainsString("জনাব,\n\nবিনীত নিবেদন এই যে,", $bd);
        $this->assertStringContainsString("বিনীত নিবেদক\nআপনার একান্ত বাধ্যগত ছাত্র\nক খ গ\nশ্রেণি: সপ্তম\nশাখা: ক\nরোল: ১২\n\nতারিখ: ১৫ ডিসেম্বর ২০২৬", $bd);
        $this->assertStringStartsWith("মাননীয় প্রধান শিক্ষক মহাশয় সমীপেষু,\nক খ গ উচ্চ বিদ্যালয়,\nকলকাতা।", $wb);
        $this->assertStringContainsString("মহাশয়,\n\nসবিনয় নিবেদন এই যে,", $wb);
        $this->assertStringContainsString("বিনীত\nআপনার একান্ত অনুগত ছাত্র", $wb);
        $this->assertStringEndsWith("তারিখ: ১৫ ডিসেম্বর ২০২৬\nস্থান: কলকাতা", $wb);
        // days counted from the dates, in Bengali digits and words (Bangladesh: চৌদ্দ, West Bengal: চোদ্দো)
        $this->assertStringContainsString('১৫ থেকে ১৭ ডিসেম্বর ২০২৬ পর্যন্ত', $bd);
        $this->assertStringContainsString('উক্ত ৩ (তিন) দিনের ছুটি', $bd);
        $this->assertSame(['চৌদ্দ', 'চোদ্দো'], [Dorkhasto::words('bd')[14], Dorkhasto::words('wb')[14]]);
        $this->assertSame('৩০ ডিসেম্বর ২০২৬ থেকে ২ জানুয়ারি ২০২৭ পর্যন্ত', Dorkhasto::range(CarbonImmutable::create(2026, 12, 30), CarbonImmutable::create(2027, 1, 2)));
        $this->assertSame('১৫ ডিসেম্বর ২০২৬ তারিখে', Dorkhasto::range($day, $day));
        // the words of each country
        $this->assertStringContainsString('ট্রান্সফার সার্টিফিকেট', Dorkhasto::text(Dorkhasto::sample('chharpotro-tc', 'wb', $day)));
        $this->assertStringContainsString('জাতীয় পরিচয়পত্রের ফটোকপি', Dorkhasto::text(Dorkhasto::sample('bank-hisab-khola', 'bd', $day)));
        $this->assertStringContainsString('আধার কার্ড', Dorkhasto::text(Dorkhasto::sample('bank-hisab-khola', 'wb', $day)));
        // an optional part with no value is left out
        $this->assertSame('আমি রমা।', Dorkhasto::fillLine('আমি {name}।(( শাখা {section}।))', ['name' => 'রমা', 'section' => '']));
    }

    public function test_every_template_word_has_a_field_and_every_purpose_is_complete(): void
    {
        $computed = ['student', 'days', 'range'];
        foreach (Dorkhasto::PURPOSES as $slug => $p) {
            $this->assertArrayHasKey($p['group'], Dorkhasto::GROUPS, $slug);
            foreach (['name', 'title', 'description', 'lead'] as $k) {
                $this->assertNotEmpty($p[$k], "$slug $k");
            }
            $this->assertGreaterThanOrEqual(3, count($p['guide']), $slug);
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $slug);
            foreach (['bd', 'wb'] as $style) {
                $fields = Dorkhasto::fields($slug, $style);
                $json = json_encode(Dorkhasto::layout($slug, $style), JSON_UNESCAPED_UNICODE);
                preg_match_all('/\{(\w+)\}/', $json, $m);
                foreach (array_unique($m[1]) as $k) {
                    $this->assertTrue(isset($fields[$k]) || in_array($k, $computed, true), "$slug $style: {{$k}} has no field");
                }
                foreach ($fields as $k => $f) {
                    $this->assertNotSame('', $f['label'], "$slug $k label");
                    $used = str_contains($json, '{'.$k.'}') || ($k === 'gender' && str_contains($json, '{student}')) || (in_array($k, ['from', 'to'], true) && preg_match('/\{(days|range)\}/', $json));
                    $this->assertTrue((bool) $used, "$slug $style: the field $k is never used");
                    if (! $f['optional'] && $f['type'] !== 'date') {
                        $this->assertNotSame('', (string) $f['sample'], "$slug $k: a required field has a sample");
                    }
                }
                $this->assertStringNotContainsString('[[', $json, "$slug $style: styles resolved");
            }
        }
        $this->assertCount(count(Dorkhasto::PURPOSES), Dorkhasto::sitemapUrls());
    }

    public function test_the_page_copy_speaks_to_the_reader_as_apni(): void   // D432 review
    {
        $copy = [Dorkhasto::DESCRIPTION, ...array_merge(...Dorkhasto::FAQ), ...array_merge(...array_column(Dorkhasto::STEPS, 1))];
        foreach (Dorkhasto::PURPOSES as $slug => $p) {
            $copy = [...$copy, $p['lead'], $p['description'], ...$p['guide'], ...array_merge(...$p['faq'])];
            foreach (['bd', 'wb'] as $style) {
                foreach (Dorkhasto::fields($slug, $style) as $f) {
                    $copy[] = $f['label'].' '.$f['hint'];
                }
            }
        }
        foreach ($copy as $text) {
            $plain = preg_replace('/“[^”]*”/u', '', $text);   // quoted letter words keep their own তুমি
            $this->assertDoesNotMatchRegularExpression('/(^|\s)(তুমি|তোমার|তোমাকে|লেখো|দাও|নাও|করো|বলো|পারো|চাও)([\s।,?]|$)/u', $plain, $text);
        }
    }

    public function test_the_browser_fills_every_sample_exactly_as_the_server_does(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $day = CarbonImmutable::create(2026, 12, 15);
        $all = ['today' => '2026-12-15', 'pages' => [], 'expected' => []];
        foreach (Dorkhasto::slugs() as $s) {
            $all['pages'][] = Dorkhasto::forPage($s);
            foreach (['bd', 'wb'] as $style) {
                $all['expected'][$s][$style] = Dorkhasto::text(Dorkhasto::sample($s, $style, $day));
            }
        }
        $file = tempnam(sys_get_temp_dir(), 'dk');
        file_put_contents($file, json_encode($all, JSON_UNESCAPED_UNICODE));
        $p = new Process([$node, base_path('tests/js/application.check.mjs'), $file], base_path());
        $p->run();
        unlink($file);
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }
}
