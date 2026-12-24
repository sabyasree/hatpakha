<?php

namespace Tests\Feature;

use App\Models\JanunPage;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The জেনে রাখুন hub redesign (2026-12-11, UX panel): counts from the database, five rows a part, a search without JavaScript. */
class JanunHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-11 12:00:00');
    }

    private function page(string $key, string $section, string $title, string $at): JanunPage
    {
        return JanunPage::create(['key' => $key, 'section' => $section, 'kind' => 'guide', 'slug' => $key, 'title' => $title,
            'status' => 'published', 'publish_at' => Carbon::parse($at), 'body' => ['intro' => 'ক', 'sections' => []]]);
    }

    public function test_each_part_shows_its_real_count_five_rows_and_a_way_to_all(): void
    {
        foreach (range(1, 7) as $i) {
            $this->page("s{$i}", 'sahityo', "সাহিত্যের পাতা {$i}", '2026-11-01 10:00');
        }
        $this->page('b1', 'bhasha', 'বাগধারার অর্থ', '2026-11-01 10:00');
        $this->page('x1', 'sahityo', 'ভবিষ্যতের পাতা', '2026-12-20 10:00');   // not live yet: never shown or counted

        $r = $this->get('/janun/')->assertOk();
        $r->assertSee('এখন ৮টি পাতা')->assertSee('৭টি পাতা')->assertSee('সাহিত্যের পাঠ: সব ৭টি পাতা')->assertSee('ভাষার ভাণ্ডার: পুরো বিভাগ');
        $r->assertSee('href="#s-sahityo"', false)->assertSee('id="s-sahityo"', false);
        $this->assertSame(5, substr_count(preg_replace('#<script type="application/ld\+json".*?</script>#s', '', $r->getContent()), 'সাহিত্যের পাতা '));   // the rows shown (the structured data names every page, D482)
        $r->assertDontSee('ভবিষ্যতের পাতা');
        $r->assertDontSee('এ সপ্তাহে নতুন');   // nothing new this week
        $r->assertSee('name="robots" content="index, follow', false);
    }

    public function test_new_this_week_only_when_it_adds_something(): void
    {
        foreach (range(1, 3) as $i) {
            $this->page("s{$i}", 'sahityo', "ছন্দের পাতা {$i}", '2026-12-10 10:00');
        }
        $this->get('/janun/')->assertDontSee('এ সপ্তাহে নতুন');   // one part only: it would repeat that part's rows
        $this->page('b1', 'bhasha', 'প্রবাদের অর্থ', '2026-12-09 10:00');
        $this->get('/janun/')->assertSee('এ সপ্তাহে নতুন');
    }

    public function test_search_finds_pages_and_tools_and_is_not_indexed(): void
    {
        $this->page('chhondo', 'sahityo', 'ছন্দ কাকে বলে: প্রকার ও উদাহরণ', '2026-11-01 10:00');
        $this->page('bagdhara', 'bhasha', 'বাগধারা ও তার অর্থ', '2026-11-01 10:00');

        $r = $this->get('/janun/?q='.urlencode('ছন্দ'))->assertOk();
        $r->assertSee('‘ছন্দ’: ১টি পাওয়া গেছে', false)->assertSee('name="robots" content="noindex, follow"', false);
        $r->assertSee('<link rel="canonical" href="'.\App\Support\Url::to('/janun').'"', false);
        $this->get('/janun/?q='.urlencode('যুক্তাক্ষর'))->assertSee('বাংলা শিখি · বিনা পয়সায়: কার, ফলা, যুক্তাক্ষর');   // tools too
        $this->get('/janun/?q='.urlencode('<b>নেই'))->assertSee('কিছু পাওয়া যায়নি')->assertDontSee('<b>নেই', false);   // escaped
    }

    /** D413: the site search finds reference pages; the home row goes straight to ভাষার ভাণ্ডার once it has a page. */
    public function test_site_search_and_the_home_row_reach_the_reference_pages(): void
    {
        $this->get('/')->assertOk()->assertDontSee('/janun/bhasha/', false);
        $this->page('chhondo', 'sahityo', 'ছন্দ কাকে বলে: প্রকার ও উদাহরণ', '2026-11-01 10:00');
        $p = $this->page('bagdhara', 'bhasha', 'বাগধারা ও তার অর্থ', '2026-11-01 10:00');
        $this->page('later', 'bhasha', 'বাগধারা পরে আসবে', '2026-12-25 10:00');
        cache()->flush();

        $this->get('/search/?q='.urlencode('বাগধারা'))->assertOk()->assertSee($p->url(), false)->assertDontSee('বাগধারা পরে আসবে')->assertDontSee('ছন্দ কাকে বলে');
        $this->get('/search/?q='.urlencode('নেইনেই'))->assertOk()->assertDontSee('/janun/bhasha/bagdhara', false);
        $this->get('/')->assertOk()->assertSee(\App\Support\Url::to('/janun/bhasha'), false);
    }
}
