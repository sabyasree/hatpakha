<?php

namespace Tests\Feature;

use App\Models\NamePage;
use App\Support\NameEnglish;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** US readers plan, item 3: the checked baby names (D316) in English, only from full live Bengali pages. */
class EnglishNamesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-05 06:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** $count checked names that start with $bn in Bengali and $roman in English, plus one that failed the check. */
    private function page(string $gender, string $letter, string $bn, string $roman, int $count, string $status = 'live', string $origin = 'সংস্কৃত'): NamePage
    {
        $names = [];
        for ($i = 0; $i < $count; $i++) {
            $names[] = ['bn' => $bn.'নন্দ'.str_repeat('ক', $i), 'roman' => $roman.'nando'.str_repeat('k', $i), 'meaning_bn' => 'আনন্দ', 'meaning_en' => 'joy number '.$i,
                'origin' => $i === 0 ? 'আরবি' : $origin, 'status' => 'ok', 'found' => ['accessibledictionary.gov.bd', 'bn.wiktionary.org']];
        }
        $names[] = ['bn' => $bn.'কাশকুসুম', 'roman' => $roman.'kashkusum', 'meaning_bn' => 'অসম্ভব', 'meaning_en' => 'impossible fancy', 'origin' => 'সংস্কৃত', 'status' => 'no', 'found' => []];

        return NamePage::create(['gender' => $gender, 'letter' => $letter, 'status' => $status, 'names' => $names,
            'publish_at' => '2026-12-01 04:30:00', 'checked_at' => '2026-11-30 10:00:00']);
    }

    public function test_a_full_live_page_is_shown_in_english_with_bengali_script_and_meanings(): void
    {
        $this->page('boy', 'a', 'আ', 'A', 25);
        $html = $this->get('/bengali-baby-names/boy-names-a/')->assertOk()
            ->assertSee('Bengali boy names starting with A')
            ->assertSee('Anandokkk')->assertSee('আনন্দকক')->assertSee('joy number 3')->assertSee('Sanskrit')->assertSee('Arabic (1)')
            ->assertDontSee('impossible fancy')->getContent();
        $this->assertStringContainsString('<html lang="en"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'/bengali-baby-names/boy-names-a/">', $html);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);
        $this->assertStringContainsString('"inLanguage":"en"', $html);
        $this->assertLessThan(strpos($html, 'Anandok<'), strpos($html, 'Anando<'), 'sorted by the English spelling');
        $this->assertStringContainsString('/janun/names/boy-names-a/', $html, 'links to its Bengali page');
        $this->assertStringContainsString('/bengali-baby-names/', $this->get('/sitemap-pages.xml')->getContent());
        $this->assertStringContainsString('/bengali-baby-names/boy-names-a/', $this->get('/sitemap-pages.xml')->getContent());
        $this->get('/bengali-baby-names/girl-names-a/')->assertNotFound();
        $this->get('/bengali-baby-names/boy-names-zz/')->assertNotFound();
    }

    public function test_a_page_with_24_names_gives_no_english_page_and_is_not_in_the_sitemap(): void
    {
        $this->page('boy', 'a', 'আ', 'A', 24);
        $this->get('/janun/names/boy-names-a/')->assertOk()->assertDontSee('/bengali-baby-names/', false);
        $this->get('/bengali-baby-names/boy-names-a/')->assertNotFound();
        $this->get('/bengali-baby-names/')->assertNotFound();
        $this->assertStringNotContainsString('bengali-baby-names', $this->get('/sitemap-pages.xml')->getContent());
        $this->get('/janun/names/')->assertOk()->assertDontSee('/bengali-baby-names/', false);
    }

    public function test_a_page_not_yet_live_gives_no_english_page(): void
    {
        foreach (['scheduled', 'checking', 'held'] as $i => $status) {
            $this->page('girl', ['a', 's', 'r'][$i], ['আ', 'স', 'র'][$i], ['A', 'S', 'R'][$i], 30, $status);
        }
        $this->get('/bengali-baby-names/girl-names-a/')->assertNotFound();
        $this->get('/bengali-baby-names/girl-names-s/')->assertNotFound();
        $this->get('/bengali-baby-names/')->assertNotFound();
        $this->assertTrue(NameEnglish::pages()->isEmpty());
    }

    public function test_hreflang_both_ways(): void
    {
        $bn = $this->page('girl', 'sh', 'শ', 'Sh', 26);
        $en = url('/').'/bengali-baby-names/girl-names-s/';
        $enHtml = $this->get('/bengali-baby-names/girl-names-s/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="alternate" hreflang="bn" href="'.$bn->url().'">', $enHtml);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.$en.'">', $enHtml);
        $bnHtml = $this->get('/janun/names/girl-names-sh/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.$en.'">', $bnHtml);
        $this->assertStringContainsString('In English: Bengali Girl Names Starting with S, with Meanings', $bnHtml);
        // the hub and the Bengali names index
        $hub = $this->get('/bengali-baby-names/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="alternate" hreflang="bn" href="'.url('/').'/janun/names/">', $hub);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.url('/').'/bengali-baby-names/">', $this->get('/janun/names/')->getContent());
    }

    public function test_two_bengali_letters_make_one_english_letter_and_only_the_main_one_carries_hreflang(): void
    {
        $o = $this->page('boy', 'o', 'অ', 'A', 25);   // অ names are written with A too
        $a = $this->page('boy', 'a', 'আ', 'A', 30);
        $html = $this->get('/bengali-baby-names/boy-names-a/')->assertOk()->assertSee('55 names')->getContent();
        $this->assertStringContainsString('hreflang="bn" href="'.$a->url().'"', $html, 'the page that gives most of the names');
        $this->assertStringContainsString($o->url(), $html, 'still linked');
        $this->assertStringNotContainsString('hreflang="en"', $this->get($o->url())->getContent(), 'no one-way hreflang');
        $this->get($o->url())->assertSee('In English: Bengali Boy Names Starting with A');
        $this->assertStringContainsString('hreflang="en"', $this->get($a->url())->getContent());
    }

    public function test_titles_stay_within_limits(): void
    {
        foreach (['boy', 'girl'] as $g) {
            foreach (range('a', 'z') as $l) {
                $this->assertLessThanOrEqual(60, mb_strlen(NameEnglish::title($g, $l)), $g.' '.$l);
            }
        }
        $this->page('girl', 'a', 'আ', 'A', 25);
        $html = $this->get('/bengali-baby-names/girl-names-a/')->getContent();
        $this->assertStringContainsString('<title>Bengali Girl Names Starting with A, with Meanings | Hatpakha</title>', $html);
        preg_match('/<meta name="description" content="([^"]*)"/', $html, $m);
        $this->assertLessThanOrEqual(155, mb_strlen(html_entity_decode($m[1])));
        preg_match('/<title>(.*?)<\/title>/', $this->get('/bengali-baby-names/')->getContent(), $t);
        $this->assertLessThanOrEqual(60, mb_strlen(html_entity_decode($t[1])));
        $this->assertStringNotContainsString('হাতপাখা', $t[1]);   // D482
    }

    public function test_the_hub_lists_only_live_letters_and_is_linked(): void
    {
        $this->page('boy', 'a', 'আ', 'A', 25);
        $this->page('girl', 'r', 'র', 'R', 27);
        $this->page('girl', 'm', 'ম', 'M', 20);   // too few
        $this->page('boy', 'p', 'প', 'P', 40, 'scheduled');
        $hub = $this->get('/bengali-baby-names/')->assertOk()->assertSee('Bengali baby names with meanings')->assertSee('27 names')->getContent();
        $this->assertStringContainsString('/bengali-baby-names/boy-names-a/', $hub);
        $this->assertStringContainsString('/bengali-baby-names/girl-names-r/', $hub);
        $this->assertStringNotContainsString('/bengali-baby-names/girl-names-m/', $hub);
        $this->assertStringNotContainsString('/bengali-baby-names/boy-names-p/', $hub);
        $this->assertStringNotContainsString('/bengali-baby-names/girl-names-a/', $hub);
        $sitemap = $this->get('/sitemap-pages.xml')->getContent();
        $this->assertStringNotContainsString('/bengali-baby-names/girl-names-m/', $sitemap);
        $this->assertStringContainsString('/bengali-baby-names/girl-names-r/', $sitemap);
        foreach (['/janun/names/', '/janun/learn-bengali/english/', '/your-name-in-bengali/'] as $from) {
            $this->assertStringContainsString(url('/').'/bengali-baby-names/"', $this->get($from)->assertOk()->getContent(), $from);
        }
    }
}
