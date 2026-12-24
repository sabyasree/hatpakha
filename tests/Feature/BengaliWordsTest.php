<?php

namespace Tests\Feature;

use App\Seo\Seo;
use App\Support\BengaliWords;
use App\Support\Url;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Bengali words by topic, for English speakers (/janun/learn-bengali/words/). */
class BengaliWordsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'Asia/Kolkata'));
        config(['services.adsense.slots' => ['list' => '6', 'sidebar' => '5'], 'services.adsense.force' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_every_word_is_complete_and_real(): void
    {
        $this->assertGreaterThanOrEqual(15, count(BengaliWords::TOPICS));
        foreach (BengaliWords::TOPICS as $slug => $t) {
            $this->assertMatchesRegularExpression('/^[a-z]+(-[a-z]+)*$/', $slug);
            foreach (['name', 'title', 'h1', 'description', 'intro'] as $k) {
                $this->assertNotSame('', trim($t[$k] ?? ''), "$slug: $k");
            }
            $this->assertLessThanOrEqual(60, mb_strlen($t['title']), "$slug: title");
            $this->assertLessThanOrEqual(155, mb_strlen($t['description']), "$slug: description");
            $seen = [];
            foreach (BengaliWords::all($slug) as $row) {
                $this->assertCount(4, $row, $slug);
                [$bn, $say, $en, $note] = $row;
                $this->assertMatchesRegularExpression('/^[\x{0980}-\x{09FF}\x{200C}\x{200D} \-]+$/u', $bn, "$slug: Bengali only in the Bengali column");
                $this->assertMatchesRegularExpression('/^[a-z\' \-?]+$/', $say, "$slug: $bn sounds-like");
                $this->assertNotSame('', trim($en), "$slug: $bn meaning");
                $this->assertNotContains($bn, $seen, "$slug: $bn twice");
                $seen[] = $bn;
                foreach (array_filter([$say, $en, $note]) as $text) {
                    $this->assertDoesNotMatchRegularExpression('/[0-9\[\]{}<>]|…|\.\.\.|TODO|lorem/i', $text, "$slug: $bn has a placeholder or a digit");
                }
            }
            foreach ($t['examples'] as $ex) {
                $this->assertCount(3, $ex, $slug);
                $this->assertMatchesRegularExpression('/[\x{0980}-\x{09FF}]/u', $ex[0], $slug);
                $this->assertDoesNotMatchRegularExpression('/[0-9\[\]{}<>]|…/', implode(' ', $ex), $slug);
            }
        }
    }

    public function test_the_regional_words_people_search_for_are_there(): void
    {
        $family = collect(BengaliWords::all('family'))->keyBy(0);
        $this->assertSame('mother\'s brother', $family['মামা'][2]);
        $this->assertStringContainsString('চাচা', $family['কাকা'][3]);
        $this->assertStringContainsString('ফুফু', $family['পিসি'][3]);
        $this->assertStringContainsString('খালা', $family['মাসি'][3]);
        $this->assertStringContainsString('আপা', $family['দিদি'][3]);
        $this->assertStringContainsString('আম্মা', $family['মা'][3]);
        $this->assertStringContainsString('পানি', collect(BengaliWords::all('food-and-drink'))->keyBy(0)['জল'][3]);
        $this->assertStringContainsString('খিরা', collect(BengaliWords::all('vegetables'))->keyBy(0)['শসা'][3]);
        $this->assertCount(7, BengaliWords::TOPICS['days-of-the-week']['words']['The seven days']);
        $this->assertCount(12, BengaliWords::TOPICS['months']['words']['The Bengali months']);
        $this->assertCount(12, BengaliWords::TOPICS['months']['words']['The English months, in Bengali']);
    }

    public function test_every_topic_page_is_an_english_page_with_ads_and_a_canonical_slash(): void
    {
        foreach (array_keys(BengaliWords::TOPICS) as $slug) {
            $url = '/janun/learn-bengali/words/'.$slug.'/';
            $html = $this->get($url)->assertOk()->getContent();
            $t = BengaliWords::TOPICS[$slug];
            $this->assertMatchesRegularExpression('/<html[^>]*lang="en"/', $html, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.Url::to($url).'"', $html, $slug);
            $this->assertStringContainsString('<title>'.e($this->titleEn($t['title'])).'</title>', $html, $slug);
            $this->assertStringContainsString('data-ad-slot="6"', $html, "$slug: the english spot");
            $this->assertStringContainsString('data-ad-slot="5"', $html, "$slug: the margin ad");
            $this->assertStringContainsString('"LearningResource"', $html, $slug);
            $this->assertStringContainsString('"BreadcrumbList"', $html, $slug);
            $this->assertStringContainsString('>'.e($t['h1']).'</h1>', $html, $slug);
            foreach (BengaliWords::all($slug) as [$bn, $say]) {
                $this->assertStringContainsString(e($bn), $html, "$slug: $bn");
                $this->assertStringContainsString(e($say), $html, "$slug: $say");
            }
            $this->assertStringContainsString('href="'.url('/janun/learn-bengali/words').'/"', $html, "$slug: back to the hub");
            $this->assertStringContainsString('href="'.url('/janun/learn-bengali/phrases').'/"', $html, $slug);
            $this->assertStringContainsString('href="'.url('/janun/learn-bengali/numbers').'/"', $html, $slug);
            $this->assertStringContainsString('href="'.url('/janun/learn-bengali/english').'/"', $html, $slug);
        }
    }

    public function test_the_hub_lists_every_topic_and_is_linked(): void
    {
        $html = $this->get('/janun/learn-bengali/words/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<html[^>]*lang="en"/', $html);
        $this->assertLessThanOrEqual(60, mb_strlen(str_replace(' | হাতপাখা', '', (new Seo(title: 'Bengali Words by Topic: Free Vocabulary Lists'))->title)));
        $this->assertStringContainsString('<link rel="canonical" href="'.BengaliWords::url().'"', $html);
        $this->assertStringContainsString('data-ad-slot="6"', $html);
        foreach (BengaliWords::TOPICS as $slug => $t) {
            $this->assertStringContainsString('href="'.BengaliWords::url($slug).'"', $html);
            $this->assertStringContainsString(BengaliWords::count($slug).' words', $html);
        }
        foreach (['english', 'phrases'] as $page) {
            $this->assertStringContainsString('href="'.BengaliWords::url().'"', $this->get('/janun/learn-bengali/'.$page.'/')->getContent(), $page);
        }
    }

    public function test_an_unknown_topic_is_not_found_and_old_learn_pages_still_work(): void
    {
        $this->get('/janun/learn-bengali/words/planets/')->assertNotFound();
        $this->get('/janun/learn-bengali/words/Colours/')->assertNotFound();
        $this->assertSame(BengaliWords::url('colours'), $this->get('/janun/learn-bengali/words/colours')->assertStatus(301)->headers->get('Location'));
        $this->get('/janun/learn-bengali/numbers/')->assertOk();
        $this->get('/janun/learn-bengali/kar/')->assertOk();
    }

    public function test_the_sitemap_lists_the_hub_and_every_topic(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->getContent();
        $this->assertStringContainsString('<loc>'.BengaliWords::url().'</loc>', $xml);
        foreach (array_keys(BengaliWords::TOPICS) as $slug) {
            $this->assertStringContainsString('<loc>'.BengaliWords::url($slug).'</loc>', $xml, $slug);
        }
    }
}
