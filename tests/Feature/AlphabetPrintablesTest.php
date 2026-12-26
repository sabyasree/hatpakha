<?php

namespace Tests\Feature;

use App\Http\Controllers\LearnController;
use App\Support\LearnCourse;
use App\Support\Url;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** US readers plan, item 1: the Bengali alphabet chart and flashcards in English, to print on US Letter or A4. */
class AlphabetPrintablesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        'alphabet-chart' => 'Bengali Alphabet Chart with English Pronunciation (Free PDF)',
        'flashcards' => 'Bengali Alphabet Flashcards: Printable PDF',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00', 'Asia/Kolkata'));
        config(['services.adsense.slots' => ['list' => '6', 'sidebar' => '5'], 'services.adsense.force' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_both_pages_are_english_pages_with_a_short_title_a_canonical_slash_and_structured_data(): void
    {
        foreach (self::PAGES as $slug => $title) {
            $url = '/janun/learn-bengali/'.$slug.'/';
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertLessThanOrEqual(60, mb_strlen($title), $slug);
            $this->assertMatchesRegularExpression('/<html[^>]*lang="en"/', $html, $slug);
            $this->assertStringContainsString('<title>'.e($this->titleEn($title)).'</title>', $html, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.Url::to($url).'"', $html, $slug);
            $this->assertStringContainsString('"LearningResource"', $html, $slug);
            $this->assertStringContainsString('"BreadcrumbList"', $html, $slug);
            $this->assertStringContainsString('data-ad-slot="6"', $html, "$slug: the english spot");
            $this->assertStringContainsString('href="'.LearnCourse::url('pdf/chart-'.($slug === 'flashcards' ? 'flashcards' : 'alphabet-english').'-letter').'"', $html, "$slug: US Letter PDF");
            $this->assertStringContainsString('href="'.LearnCourse::url('pdf/chart-'.($slug === 'flashcards' ? 'flashcards' : 'alphabet-english').'-a4').'"', $html, "$slug: A4 PDF");
            foreach (['worksheets', 'english', 'numbers', 'words', $slug === 'flashcards' ? 'alphabet-chart' : 'flashcards'] as $link) {
                $this->assertStringContainsString('href="'.LearnCourse::url($link).'"', $html, "$slug links to $link");
            }
            $this->get('/janun/learn-bengali/'.$slug)->assertStatus(301);
        }
    }

    public function test_the_chart_page_has_every_letter_with_its_reading_and_the_vowel_signs(): void
    {
        $html = $this->get('/janun/learn-bengali/alphabet-chart/')->assertOk()->getContent();
        $sounds = LearnCourse::data()['sounds_en'];
        $this->assertCount(11, $sounds['vowels']);
        $this->assertGreaterThanOrEqual(35, count($sounds['consonants']));
        foreach (['vowels', 'consonants', 'signs'] as $g) {
            foreach ($sounds[$g] as $letter => [$roman, $hint]) {
                $this->assertStringContainsString('lang="bn">'.e($letter).'</span><b class="text-xl">'.e($roman).'</b>', $html, "$g: $letter");
                $this->assertStringContainsString(e($hint), $html, "$letter: the sound hint");
            }
        }
        $this->assertStringContainsString('স্বরবর্ণ', $html);
        $this->assertStringContainsString('ব্যঞ্জনবর্ণ', $html);
        foreach (LearnController::karRows() as $row) {
            $this->assertStringContainsString('>'.e($row[4]).'</th>', $html, 'kar: '.$row[3]);
        }
        $this->assertSame(['কা', 'ka'], array_slice(LearnController::karRows()[0], 4, 2));
        $this->assertSame(['কৃ', 'kri'], array_slice(LearnController::karRows()[5], 4, 2));
        $this->assertStringContainsString('href="'.LearnCourse::url('pdf/chart-alphabet-english-bw-letter').'"', $html, 'black and white');
    }

    public function test_flashcards_use_only_words_and_pictures_from_the_course(): void
    {
        $course = collect(LearnCourse::words())->keyBy(fn ($w) => LearnCourse::nfc($w[0]));
        $cards = LearnCourse::flashcards();
        $sounds = LearnCourse::data()['sounds_en'];
        $this->assertCount(count($sounds['vowels']) + count($sounds['consonants']) + count($sounds['signs']), $cards);
        foreach ($cards as $c) {
            $this->assertNotNull($c['word'], $c['letter'].': every letter has a word from the lessons');
            $w = $c['word'];
            $this->assertSame($course[LearnCourse::nfc($w[0])], $w, $w[0].' is the course\'s own word, picture and meaning');
            $this->assertStringContainsString(LearnCourse::nfc($c['letter']), LearnCourse::nfc($w[0]), $c['letter']);
        }
        $by = collect($cards)->keyBy('letter');
        $this->assertSame('আম', $by['আ']['word'][0], 'a word that starts with the letter, with a picture');
        $this->assertMatchesRegularExpression('/ড(?!\x{09BC})/u', LearnCourse::nfc($by['ড']['word'][0]), 'ড is not found inside ড়');
        $this->assertMatchesRegularExpression('/য(?!\x{09BC})/u', LearnCourse::nfc($by['য']['word'][0]), 'য is not found inside য়');
        $this->assertSame('ব্যাঙ', $by['ঙ']['word'][0], 'the page names this example');
        $this->assertSame('রং', $by['ং']['word'][0], 'the page names this example');

        foreach (['/janun/learn-bengali/flashcards/', '/janun/learn-bengali/charts/flashcards/print/?size=letter'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            foreach ($cards as $c) {
                $this->assertStringContainsString('lang="bn">'.e($c['letter']).'</span>', $html, "$url: ".$c['letter']);
                $this->assertStringContainsString(e($c['word'][1]).' · '.e($c['word'][2]), $html, "$url: ".$c['word'][0]);
            }
        }
    }

    public function test_the_print_pages_offer_letter_and_a4_and_never_carry_ads(): void
    {
        foreach (['alphabet-english', 'flashcards'] as $chart) {
            $letter = $this->get('/janun/learn-bengali/charts/'.$chart.'/print/?size=letter')->assertOk()->getContent();
            $a4 = $this->get('/janun/learn-bengali/charts/'.$chart.'/print/?size=a4')->assertOk()->getContent();
            $this->assertStringContainsString('@page { size: letter;', $letter, $chart);
            $this->assertStringContainsString('@page { size: A4;', $a4, $chart);
            foreach ([$letter, $a4] as $html) {
                $this->assertStringContainsString('data-paper="letter"', $html);
                $this->assertStringContainsString('data-paper="a4"', $html);
                $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
                $this->assertMatchesRegularExpression('/<html[^>]*lang="en"/', $html);
                $this->assertStringNotContainsString('data-ad-slot', $html, "$chart: no ads on the printed copy");
                $this->assertStringNotContainsString('adsbygoogle', $html);
            }
        }
    }

    public function test_ads_on_the_pages_stay_outside_the_chart_and_are_hidden_in_print(): void
    {
        $html = $this->get('/janun/learn-bengali/alphabet-chart/')->getContent();
        preg_match_all('/<(ul|table) data-chart="[a-z]+".*?<\/\1>/s', $html, $m);
        $this->assertCount(4, $m[0], 'vowels, consonants, signs and the vowel signs');
        foreach ($m[0] as $part) {
            $this->assertStringNotContainsString('data-ad-slot', $part, 'no ad inside the chart');
        }
        $this->assertStringContainsString('</ul><div class="print:hidden"><aside class="hp-ad', preg_replace('/>\s+</', '><', $html), 'the ad comes after the vowels, not inside');
        foreach (['alphabet-chart', 'flashcards'] as $slug) {
            $page = $this->get('/janun/learn-bengali/'.$slug.'/')->getContent();
            $this->assertSame(substr_count($page, 'data-ad-slot="6"'), substr_count($page, '<div class="print:hidden"><aside class="hp-ad'), "$slug: every in-page ad is hidden in print");
            $first = strpos($page, 'data-ad-slot="6"');
            $this->assertGreaterThan(strpos($page, $slug === 'flashcards' ? 'data-cards' : 'data-chart'), $first, "$slug: no ad on the first screen");
        }
    }

    public function test_the_pdfs_exist_for_both_papers_and_the_letter_ones_stay_letter(): void
    {
        $pdfs = LearnController::pdfs();
        foreach (['chart-alphabet-english', 'chart-alphabet-english-bw', 'chart-flashcards'] as $f) {
            $this->assertStringEndsWith('?size=letter'.(str_contains($f, '-bw') ? '&ink=bw' : ''), $pdfs[$f.'-letter']);
            $this->assertStringEndsWith('?size=a4'.(str_contains($f, '-bw') ? '&ink=bw' : ''), $pdfs[$f.'-a4']);
            $this->assertStringEndsWith('/print/?size=letter'.(str_contains($f, '-bw') ? '&ink=bw' : ''), (string) $this->get('/janun/learn-bengali/pdf/'.$f.'-letter/', ['Referer' => url('/janun/learn-bengali/worksheets/')])->assertRedirect()->headers->get('Location'));
        }
        $bw = $this->get('/janun/learn-bengali/charts/alphabet-english/print/?size=letter&ink=bw')->getContent();
        $this->assertStringContainsString('--accent: #13212C;', $bw);
        $this->assertStringContainsString('--accent: #CB1B32', $this->get('/janun/learn-bengali/charts/alphabet-english/print/?size=letter')->getContent());
    }

    public function test_the_worksheets_page_speaks_english_too_and_everything_links_the_new_pages(): void
    {
        $html = $this->get('/janun/learn-bengali/worksheets/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<title>[^<]*Bengali Alphabet Worksheet PDF[^<]*<\/title>/', $html);
        $this->assertLessThanOrEqual(60, mb_strlen('বাংলা ওয়ার্কশিট · Bengali Alphabet Worksheet PDF (Free)'));
        $this->assertStringContainsString('Bengali alphabet worksheet PDFs and practice sheets', $html);
        $this->assertStringContainsString('practice sheet', strtolower(html_entity_decode((string) preg_replace('/.*<meta name="description" content="([^"]*)".*/s', '$1', $html))));
        foreach (['worksheets', 'english', 'words', ''] as $page) {
            $out = $this->get('/janun/learn-bengali/'.($page ? $page.'/' : ''))->assertOk()->getContent();
            $this->assertStringContainsString('href="'.LearnCourse::url('alphabet-chart').'"', $out, "$page links the chart");
            $this->assertStringContainsString('href="'.LearnCourse::url('flashcards').'"', $out, "$page links the flashcards");
        }
    }

    public function test_the_sitemap_lists_both_pages(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->getContent();
        $this->assertStringContainsString('<loc>'.LearnCourse::url('alphabet-chart').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.LearnCourse::url('flashcards').'</loc>', $xml);
    }
}
