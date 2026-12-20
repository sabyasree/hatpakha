<?php

namespace Tests\Feature;

use App\Models\FestivalTime;
use App\Support\Printables;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * D452: a printable page for each month (/january-2027-calendar/): the calendar tool opened on that month, with the
 * month's federal holidays, the checked Bengali festival days, and questions worked out from the calendar.
 */
class MonthCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 12, 0, 0, 'America/New_York'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_month_page_has_its_own_address_title_holidays_and_questions(): void
    {
        $html = $this->get('/july-2027-calendar/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/july-2027-calendar').'/"', $html);
        $this->assertStringContainsString('<title>July 2027 Calendar Printable with Holidays (Free PDF) | Hatpakha</title>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('data-tool="us-calendar" data-uc-month="7"', $html);
        $this->assertStringContainsString('"year":2027,"month":7,', $html);   // the script draws this month alone
        // 4 July 2027 is a Sunday: the day off is Monday 5 July
        $this->assertStringContainsString('Independence Day', $html);
        $this->assertStringContainsString('(day off: Monday, July 5, 2027)', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('July 1, 2027 is a Thursday. The month has 31 days and ends on a Saturday.', $html);
        $this->assertStringContainsString('July 2027 has 22 weekdays (Monday to Friday). With 1 federal holiday off, that leaves 21 working days for federal offices.', $html);
        // its neighbours, the year, and every month of the year
        $this->assertStringContainsString('href="'.url('/june-2027-calendar').'/"', $html);
        $this->assertStringContainsString('href="'.url('/august-2027-calendar').'/"', $html);
        $this->assertStringContainsString('href="'.url('/printable-calendar-2027').'/"', $html);
        $this->assertStringContainsString('href="'.url('/december-2027-calendar').'/"', $html);
        $this->assertStringContainsString('"name":"July 2027"', $html);   // the last breadcrumb
        $this->get('/july-2027-calendar')->assertRedirect(url('/july-2027-calendar').'/');

        // a month with no federal holiday says so
        $this->get('/august-2027-calendar/')->assertOk()->assertSee('There is no US federal holiday in August 2027.');
        // every month of every year answers; the year before and after the offered years do not
        foreach (Printables::monthPages() as [, , $slug]) {
            $this->get('/'.$slug.'/')->assertOk();
        }
        $this->assertCount(36, Printables::monthPages());
        $this->get('/january-2025-calendar/')->assertNotFound();
        $this->get('/january-2029-calendar/')->assertNotFound();
    }

    public function test_checked_festival_days_are_on_the_month_and_unchecked_ones_are_not(): void
    {
        $row = ['festival' => 'saraswati', 'cycle' => 2027, 'label' => 'পঞ্চমী তিথি', 'day' => '2027-02-11', 'starts_at' => '2027-02-10 21:34:00',
            'ends_at' => '2027-02-11 21:48:00', 'sources' => ['https://a.org/p']];
        FestivalTime::create($row + ['status' => 'verified']);
        FestivalTime::create(['festival' => 'shiboratri', 'cycle' => 2027, 'label' => 'চতুর্দশী তিথি', 'day' => '2027-02-20', 'status' => 'pending'] + $row);

        $html = $this->get('/february-2027-calendar/')->assertOk()->getContent();
        $this->assertStringContainsString('"2027-02-11":[["Saraswati Puja","festival"]]', $html);
        $this->assertStringContainsString('href="'.url('/festivals/saraswati-puja-2027').'/"', $html);
        $this->assertStringContainsString('Bengali festival (the day in Kolkata)', $html);
        $this->assertStringContainsString('Which Bengali festivals are in February 2027?', $html);
        $this->assertStringContainsString('Saraswati Puja on Thursday, February 11', $html);
        $this->assertStringNotContainsString('Shivaratri', $html);
        $this->get(url('/festivals/saraswati-puja-2027').'/')->assertOk();   // the page the month links to exists

        $this->assertStringNotContainsString('Bengali festival', $this->get('/march-2027-calendar/')->getContent());
    }

    public function test_the_year_page_links_the_months_and_the_sitemap_lists_only_months_still_to_come(): void
    {
        $year = $this->get('/printable-calendar-2027/')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.url('/march-2027-calendar').'/"', $year);

        $urls = Printables::sitemapUrls();
        $this->assertContains(url('/december-2026-calendar').'/', $urls);
        $this->assertContains(url('/january-2027-calendar').'/', $urls);
        $this->assertNotContains(url('/november-2026-calendar').'/', $urls);
        // a piece can never take a month's address
        $this->assertContains('january-2027-calendar', Printables::reservedSlugs());
    }
}
