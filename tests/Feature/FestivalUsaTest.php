<?php

namespace Tests\Feature;

use App\Models\FestivalTime;
use App\Support\FestivalEnglish;
use App\Support\FestivalPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * US readers plan (docs/US-READERS-PLAN.md, item 2): the checked festival times in the four US zones on each English
 * festival page, the /festivals/usa/ hub and the English "puja time in your time zone" page. Held times never show.
 */
class FestivalUsaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function row(string $festival, int $cycle, int $position, string $label, ?string $day, ?string $start, ?string $end, string $status = 'verified'): void
    {
        FestivalTime::create(['festival' => $festival, 'cycle' => $cycle, 'position' => $position, 'label' => $label, 'day' => $day,
            'starts_at' => $start, 'ends_at' => $end, 'status' => $status, 'sources' => ['https://a.example/p', 'https://b.example/p']]);
    }

    /** Fixed rows (UTC): Saraswati Puja in February (standard time) and Durga Puja in October (daylight time), one held, one not found. */
    private function seedRows(): void
    {
        $this->row('saraswati', 2027, 0, 'পঞ্চমী তিথি', '2027-02-11', '2027-02-10 21:34:00', '2027-02-11 21:48:00');
        $this->row('durga', 2027, 0, 'মহালয়া (অমাবস্যা)', '2027-09-30', '2027-09-29 12:00:00', '2027-09-30 13:00:00');
        $this->row('durga', 2027, 1, 'ষষ্ঠী', '2027-10-06', '2027-10-06 10:00:00', '2027-10-07 09:30:00');
        $this->row('durga', 2027, 2, 'মহাসপ্তমী', '2027-10-07', '2027-10-07 09:30:00', '2027-10-08 08:40:00');
        $this->row('durga', 2027, 3, 'মহাষ্টমী', '2027-10-08', '2027-10-08 08:40:00', '2027-10-09 07:15:00');
        $this->row('durga', 2027, 4, 'সন্ধিপুজো', '2027-10-09', '2027-10-09 06:51:00', '2027-10-09 07:39:00', 'held');
        $this->row('durga', 2027, 5, 'মহানবমী', '2027-10-09', '2027-10-09 07:15:00', '2027-10-10 05:20:00');
        // বিজয়া দশমী: no row at all (not found yet)
        $this->row('kali', 2026, 0, 'অমাবস্যা তিথি', '2026-11-08', '2026-11-08 14:00:00', '2026-11-09 15:10:00');
        $this->row('saraswati', 2025, 0, 'পঞ্চমী তিথি', '2025-02-02', '2025-02-02 03:30:00', '2025-02-03 01:00:00');
    }

    public function test_the_us_table_uses_each_dates_own_daylight_saving_offset(): void
    {
        config(['services.adsense.slots' => ['english' => '6'], 'services.adsense.force' => true]);
        $this->seedRows();
        $html = $this->get('/festivals/saraswati-puja-2027/')->assertOk()->getContent();
        $this->assertStringContainsString('Saraswati Puja 2027 in the USA', $html);
        $this->assertStringContainsString('Wed 10 Feb 2027, 4:34 pm EST', $html, 'New York in February: standard time');
        $this->assertStringContainsString('Wed 10 Feb 2027, 3:34 pm CST', $html);
        $this->assertStringContainsString('Wed 10 Feb 2027, 2:34 pm MST', $html);
        $this->assertStringContainsString('Wed 10 Feb 2027, 1:34 pm PST', $html);
        $this->assertStringContainsString('nearest weekend', $html);
        // India first: the answer in India time comes before the US table
        $this->assertLessThan(strpos($html, 'id="usa"'), strpos($html, 'India time'));
        $this->assertStringContainsString('href="'.url('/').'/festivals/usa/"', $html);

        $durga = $this->get('/festivals/durga-puja-2027/')->assertOk()->getContent();
        $this->assertStringContainsString('Wed 6 Oct 2027, 6:00 am EDT', $durga, 'New York in October: daylight time');
        $this->assertStringContainsString('Wed 6 Oct 2027, 5:00 am CDT', $durga);
        $this->assertStringContainsString('Wed 6 Oct 2027, 4:00 am MDT', $durga);
        $this->assertStringContainsString('Wed 6 Oct 2027, 3:00 am PDT', $durga);
        // the held Sandhi Puja (06:51 UTC = 2:51 am EDT) and the missing Vijaya Dashami show no time, only "not checked yet"
        $this->assertStringNotContainsString('2:51 am EDT', $durga);
        $this->assertSame(2, substr_count($durga, 'Not checked yet'));
        $this->assertStringContainsString('Sandhi Puja', $durga);
        $this->assertStringContainsString('Vijaya Dashami', $durga);
        $this->assertMatchesRegularExpression('#<title>Durga Puja 2027 Dates &amp; Times in USA and India \| হাতপাখা</title>#u', $durga);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'/festivals/durga-puja-2027/">', $durga);
        $this->assertSame(2, substr_count($durga, 'data-ad-slot="6"'), 'ads as before: after the first table and at the end');
        $this->assertGreaterThan(strpos($durga, 'id="usa"'), strpos($durga, 'data-ad-slot="6"'), 'never before the first table');
    }

    /** 2026-12-19 (owner's search report): a past year's page says so and points to the next year; a coming one does not. */
    public function test_a_past_years_page_points_to_the_next_year_in_both_languages(): void
    {
        $this->seedRows();
        $this->get('/festivals/saraswati-puja-2025/')->assertOk()->assertSee('data-next-year', false)->assertSee('Saraswati Puja 2025 is over')
            ->assertSee('href="'.url('/festivals/saraswati-puja-2027').'/"', false)->assertSee('Saraswati Puja 2027: date and time');
        $this->get('/janun/puja/saraswati-puja-2025/')->assertOk()->assertSee('data-next-year', false)->assertSee('হয়ে গেছে')
            ->assertSee('href="'.url('/janun/puja/saraswati-puja-2027').'/"', false);
        $this->get('/festivals/saraswati-puja-2027/')->assertOk()->assertDontSee('data-next-year', false)->assertSee('Nashville')->assertSee('Toronto');
        $this->get('/janun/puja/saraswati-puja-2027/')->assertOk()->assertDontSee('data-next-year', false);
        $this->get('/festivals/kali-puja-2026/')->assertOk()->assertDontSee('data-next-year', false);   // over, but no later page is live
    }

    public function test_titles_fit_and_say_usa(): void
    {
        foreach (array_keys(FestivalPlan::PAGES) as $key) {
            foreach ([true, false] as $timed) {
                $t = FestivalEnglish::title($key, 2027, $timed);
                $this->assertLessThanOrEqual(60, mb_strlen($t), $t);
                if ($timed) {
                    $this->assertStringContainsString('USA', $t);
                }
            }
        }
    }

    public function test_the_usa_hub_lists_this_and_next_years_festivals_in_order(): void
    {
        config(['services.adsense.slots' => ['english' => '6'], 'services.adsense.force' => true]);
        $this->get('/festivals/usa/')->assertNotFound();   // nothing checked: no page
        $this->seedRows();
        $html = $this->get('/festivals/usa/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<title>Bengali Festivals 2026–2027 in USA: Dates &amp; Puja Times \| হাতপাখা</title>#u', $html);
        $this->assertLessThanOrEqual(60, mb_strlen('Bengali Festivals 2026–2027 in USA: Dates & Puja Times'));
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'/festivals/usa/">', $html);
        $kali = strpos($html, '/festivals/kali-puja-2026/');
        $saraswati = strpos($html, '/festivals/saraswati-puja-2027/');
        $durga = strpos($html, '/festivals/durga-puja-2027/');
        $this->assertNotFalse($kali);
        $this->assertTrue($kali < $saraswati && $saraswati < $durga, 'date order');
        $this->assertStringNotContainsString('/festivals/saraswati-puja-2025/', $html, 'only this year and next');
        $this->assertStringContainsString('US Eastern: Wed 10 Feb 2027, 4:34 pm EST to Thu 11 Feb 2027, 4:48 pm EST', $html);
        // Durga Puja: from Shashthi (Mahalaya is a week before), in daylight time
        $this->assertStringContainsString('US Eastern: Wed 6 Oct 2027, 6:00 am EDT', $html);
        $this->assertStringContainsString('In Kolkata: Wed 6 Oct 2027', $html, 'the puja\'s first day, not Mahalaya\'s');
        $this->assertSame(2, substr_count($html, 'data-ad-slot="6"'));
        $this->get('/festivals/usa')->assertRedirect(url('/').'/festivals/usa/');
        $this->get('/festivals/')->assertOk()->assertSee('/festivals/usa/', false)->assertSee('/festivals/puja-time/', false);

        // between years with nothing checked yet, the page stays with the latest year shown
        Carbon::setTestNow(Carbon::parse('2031-01-05 10:00:00', 'UTC'));
        $this->get('/festivals/usa/')->assertOk()->assertSee('/festivals/durga-puja-2027/', false);
    }

    public function test_the_english_time_zone_page_and_its_bengali_twin(): void
    {
        $this->seedRows();
        $html = $this->get('/festivals/puja-time/')->assertOk()->getContent();
        $this->assertStringContainsString('data-tz-lang="en"', $html);
        $this->assertStringContainsString('data-utc="2027-02-10T21:34:00+00:00"', $html);
        $this->assertStringContainsString('js/hp-tz.js', $html);
        $this->assertStringNotContainsString('2027-10-09T06:51:00', $html, 'the held time is not shown');
        $this->assertStringContainsString('hreflang="bn" href="'.url('/').'/janun/puja/pujor-somoy/"', $html);
        $bn = $this->get('/janun/puja/pujor-somoy/')->assertOk()->getContent();
        $this->assertStringContainsString('hreflang="en" href="'.url('/').'/festivals/puja-time/"', $bn);
        $this->assertMatchesRegularExpression('#<title>[^<]{1,60} \| হাতপাখা</title>#u', $html);
        $js = file_get_contents(public_path('js/hp-tz.js'));
        $this->assertStringContainsString("box.dataset.tzLang === 'en'", $js);
    }

    public function test_the_sitemap_lists_the_new_pages(): void
    {
        $this->assertStringNotContainsString('/festivals/usa/', $this->get('/sitemap-pages.xml')->getContent());
        $this->seedRows();
        $xml = $this->get('/sitemap-pages.xml')->getContent();
        $this->assertStringContainsString('/festivals/usa/</loc>', $xml);
        $this->assertStringContainsString('/festivals/puja-time/</loc>', $xml);
    }
}
