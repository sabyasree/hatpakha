<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Printables;
use App\Support\UsHolidays;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D393: the English printables for the USA: direct addresses, one hub, and the US holidays worked out from the rules. */
class PrintablesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-06 10:00:00', 'America/New_York'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_hub_lists_every_tool_in_english(): void
    {
        $html = $this->get('/free-printables/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<title>Free Printables &amp; Calculators: Calendars, GPA, Worksheets | Hatpakha</title>', $html);
        $this->assertStringContainsString('content="en_US"', $html);
        foreach (array_keys(Printables::LIST) as $slug) {
            $this->assertStringContainsString($slug === 'federal-holidays' ? url('/federal-holidays-2027').'/' : url('/'.$slug).'/', $html, $slug);
        }
        $this->get('/free-printables')->assertRedirect(url('/free-printables').'/');
    }

    public function test_a_piece_cannot_take_a_printables_address(): void
    {
        $this->assertContains('printable-calendar-2027', Printables::reservedSlugs());
        $this->assertContains('free-printables', Printables::reservedSlugs());
        $post = Post::create(['title' => 'W', 'slug' => 'word-search-maker', 'status' => 'draft', 'body_html' => '<p>x</p>']);
        $this->assertSame('word-search-maker-2', $post->slug);
    }

    public function test_the_calendar_opens_on_next_year_from_november(): void
    {
        $this->assertSame(2027, Printables::calendarYear(Carbon::parse('2026-11-01 00:00', 'America/New_York')));
        $this->assertSame(2026, Printables::calendarYear(Carbon::parse('2026-10-31 23:00', 'America/New_York')));
        $this->assertSame(2028, Printables::calendarYear(Carbon::parse('2028-12-01', 'America/New_York')));   // never past the last year with a page
        $this->get('/federal-holidays/')->assertRedirect(url('/federal-holidays-2027').'/');
    }

    public function test_federal_holidays_and_their_observed_days(): void
    {
        $obs = fn (int $y) => collect(UsHolidays::federal($y))->mapWithKeys(fn ($h) => [$h['key'] => $h['date']->toDateString().'/'.$h['observed']->toDateString()])->all();
        // 2027, checked against OPM's published list: Juneteenth, July 4 and Christmas fall on weekends
        $this->assertSame([
            'new-year' => '2027-01-01/2027-01-01', 'mlk' => '2027-01-18/2027-01-18', 'washington' => '2027-02-15/2027-02-15',
            'memorial' => '2027-05-31/2027-05-31', 'juneteenth' => '2027-06-19/2027-06-18', 'independence' => '2027-07-04/2027-07-05',
            'labor' => '2027-09-06/2027-09-06', 'columbus' => '2027-10-11/2027-10-11', 'veterans' => '2027-11-11/2027-11-11',
            'thanksgiving' => '2027-11-25/2027-11-25', 'christmas' => '2027-12-25/2027-12-24',
        ], $obs(2027));
        $this->assertSame('2026-07-04/2026-07-03', $obs(2026)['independence']);
        $this->assertSame('2026-11-26/2026-11-26', $obs(2026)['thanksgiving']);
        // New Year's Day 2028 is a Saturday: the day off is Friday 31 December 2027, on the 2027 calendar
        $this->assertSame('2028-01-01/2027-12-31', $obs(2028)['new-year']);
        $this->assertSame([["New Year's Day 2028 (observed)", 'observed']], UsHolidays::byDay(2027)['2027-12-31'] ? array_values(array_filter(UsHolidays::byDay(2027)['2027-12-31'], fn ($d) => $d[1] === 'observed')) : []);
        $this->assertSame(['2026-04-05', '2027-03-28', '2028-04-16'], array_map(fn ($y) => UsHolidays::easter($y)->toDateString(), [2026, 2027, 2028]));
        $this->assertSame('2027-05-09', UsHolidays::date('mother', 2027)->toDateString());
        $this->assertSame('2027-06-20', UsHolidays::date('father', 2027)->toDateString());
    }

    public function test_an_unwritten_classic_or_a_year_without_a_page_is_not_found(): void
    {
        $this->get('/printable-calendar-2031/')->assertNotFound();
        $this->get('/federal-holidays-2019/')->assertNotFound();
    }

    /**
     * Owner, 2026-12-22: the year calendar printed from an iPhone had an empty band above the sheet and ran on to a
     * second page. Safari and phones ignore the paper, direction and margins a page asks for with @page, so the print
     * must not lean on them: the copy stands first in the page, nothing else keeps any room, and a calendar page takes
     * its size from the room it really has on the paper (checked on paper with Playwright; these are the rules that
     * must stay).
     */
    public function test_a_printed_sheet_does_not_lean_on_the_paper_the_page_asked_for(): void
    {
        $js = file_get_contents(resource_path('js/tools.js'));
        // the copy is the first thing in <body>: whatever fails to hide can no longer stand above it
        $this->assertStringContainsString('document.body.prepend(copyNode)', $js);
        $this->assertStringNotContainsString('document.body.append(copyNode)', $js);
        preg_match('/const PRINT_ALONE = `(.*?)`;/s', $js, $m);
        $this->assertNotEmpty($m, 'printOnly keeps its print rules in PRINT_ALONE');
        foreach (['display: none !important', 'position: absolute !important', 'max-height: 0 !important', 'overflow: hidden !important'] as $rule) {
            $this->assertStringContainsString($rule, $m[1], 'the rest of the page keeps no room on paper: '.$rule);
        }
        $this->assertMatchesRegularExpression('/html\.hp-printing, html\.hp-printing body \{[^}]*margin: 0 !important; padding: 0 !important;[^}]*min-height: 0 !important/', $m[1]);

        // the calendar: a sheet per page, sized by the room the sheet really has (container units), never taller than
        // Letter or A4 can carry at that width; a sideways page stands up on upright paper
        $page = file_get_contents(resource_path('js/tools/us-calendar-page.js'));
        $this->assertStringContainsString("el('div', 'ucp-sheet')", $page);
        $css = file_get_contents(resource_path('css/tools/us-calendar.css'));
        $print = substr($css, strpos($css, '@media print {'));
        $this->assertStringContainsString('.ucp-sheet { container: ucp / inline-size; break-inside: avoid; }', $print);
        $this->assertStringContainsString('.ucp-sheet + .ucp-sheet { break-before: page; }', $print);
        $this->assertStringContainsString('.ucp-sheet > .ucp-page { width: 100% !important; max-width: 192mm; height: min(254mm, 100cqw + 61mm) !important;', $print);
        $this->assertStringContainsString('.ucp-sheet > .ucp-page.is-land { max-width: 254mm; height: min(186mm, 100cqw - 88mm) !important; }', $print);
        $this->assertStringContainsString('@container ucp (max-width: 222mm)', $print);
        $this->assertStringContainsString('@container ucp (min-width: 222.1mm)', $print);
        // upright: width + 61 mm fits Letter (width + 63.5) and A4 (width + 87); sideways: width - 88 mm fits both
        preg_match_all('/100cqw ([+-]) (\d+)mm/', $print, $all, PREG_SET_ORDER);
        $this->assertNotEmpty($all);
        foreach ($all as [, $sign, $mm]) {
            $this->assertTrue($sign === '+' ? (int) $mm <= 86 : (int) $mm >= 65, 'a page height no paper can carry: 100cqw '.$sign.' '.$mm.'mm');
        }

        // the Bengali calendar PDF tool: the same, a sheet per page, no taller than the paper it really got
        $this->assertStringContainsString("sheet.className = 'pc-sheet'", $js);
        $bn = $this->get('/bangla-calendar-pdf/')->assertOk()->getContent();
        $this->assertStringContainsString('.pc-sheet { container: pcsheet / inline-size; break-inside: avoid; break-after: page;', $bn);
        $this->assertStringContainsString('.pc-sheet > .pc-page { height: min(256mm, 100cqw + 61mm); }', str_replace(', .pc-doc[data-paper="letter"] .pc-sheet > .pc-page', '', $bn));
        $this->assertStringContainsString('.pc-doc[data-paper="a4"] .pc-sheet > .pc-page { height: min(274mm, 100cqw + 86mm); }', $bn);

        // what floats over the screen is never printed, on any page of the site; the Bengali calendar pages print the
        // calendar without the site around it, a month's grid in one piece, its colour marks kept
        $app = file_get_contents(resource_path('css/app.css'));
        foreach (['[data-dnav-compact]', '[data-bottom-nav]', '[data-install]', '[data-welcome]', '[data-push-ask]', '[data-later]'] as $floating) {
            $this->assertMatchesRegularExpression('/@media print \{[^}]*'.preg_quote($floating, '/').'[^}]*display: none !important/', $app, $floating.' is hidden on paper');
        }
        // a tool page printed before its script has loaded: the site around it is hidden by a rule that needs no script
        $this->assertStringContainsString('body:has(.tl-page) > header, body:has(.tl-page) > footer, body:has(.tl-page) .tl-bar { display: none !important; }', $app);
        $this->get('/printable-calendar-2027/')->assertOk()->assertSee('<article class="tl-page"', false);
        $this->assertStringContainsString('body:has([data-cal-page]) > header, body:has([data-cal-page]) > footer', $app);
        $this->assertStringContainsString('[data-cal] [role="table"] { break-inside: avoid; }', $app);
        $this->assertStringContainsString('[data-cal-page] { -webkit-print-color-adjust: exact; print-color-adjust: exact; }', $app);
        foreach (['index', 'year', 'month'] as $view) {
            $this->assertStringContainsString('<article data-cal-page ', file_get_contents(resource_path('views/janun/calendar/'.$view.'.blade.php')), $view);
        }
        $grid = file_get_contents(resource_path('views/janun/calendar/grids.blade.php'));
        foreach (['<div data-cal ', 'data-cal-tabs', 'data-cal-panel=', 'role="table"'] as $hook) {
            $this->assertStringContainsString($hook, $grid, 'the print rules hang on '.$hook);
        }
        $layout = file_get_contents(resource_path('views/components/layouts/app.blade.php')).file_get_contents(resource_path('views/partials/desk-nav/header.blade.php'));
        foreach (['data-dnav-compact', 'data-bottom-nav', 'data-install', 'data-welcome', 'data-push-ask', 'data-later'] as $hook) {
            $this->assertStringContainsString($hook, $layout);
        }
    }

    public function test_the_calendar_pages_show_the_year_with_its_holidays(): void
    {
        config(['services.adsense.slots' => ['list' => '6'], 'services.adsense.force' => true]);
        $html = $this->get('/printable-calendar-2027/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/printable-calendar-2027').'/"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('2027 Printable Calendar with US Holidays', $html);
        $this->assertStringContainsString('Friday, June 18, 2027', $html);   // Juneteenth's day off
        $this->assertStringContainsString('Monday, July 5, 2027', $html);
        $this->assertStringContainsString('data-tool="us-calendar"', $html);
        $this->assertStringContainsString('"2027-12-31":[["New Year\'s Day 2028 (observed)","observed"],["New Year\'s Eve","other"]]', $html);
        foreach (\App\Support\Printables::content('printable-calendar')['faq'] as [$q]) {
            $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
        }
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        // the site's own labels and footer are in English here
        $this->assertStringContainsString('<footer lang="en"', $html);
        $this->assertStringContainsString('Free printables and calculators. What you type stays in your browser.', $html);
        $this->assertStringNotContainsString('লেখা প্রকাশ সবসময় বিনামূল্যে', $html);
        // the address that stays the same every year opens on next year from November and names the year page as the original
        $evergreen = $this->get('/printable-calendar/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/printable-calendar-2027').'/"', $evergreen);
    }

    public function test_the_federal_holidays_page_lists_the_days_off(): void
    {
        $html = $this->get('/federal-holidays-2027/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('US Federal Holidays 2027', $html);
        $this->assertStringContainsString('Official name: Washington&#039;s Birthday', $html);
        $this->assertStringContainsString('Christmas Day falls on a Saturday, so the day off for federal employees is Friday, December 24.', $html);
        $this->assertStringContainsString('New Year&#039;s Day 2028 falls on a Saturday, so it is observed on Friday, December 31, 2027, in this year.', $html);
        $this->assertStringContainsString('Sunday, March 28', $html);   // Easter 2027
        $this->assertStringContainsString(url('/printable-calendar-2027').'/', $html);
    }

    public function test_every_printables_address_is_in_the_sitemap(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->getContent();
        foreach (['/free-printables/', '/printable-calendar-2027/', '/federal-holidays-2028/', '/word-search-maker/'] as $u) {
            $this->assertStringContainsString(url($u), $xml, $u);
        }
    }

    /** SEO review: a sitemap lists only canonical pages, and no link goes through the /federal-holidays/ redirect. */
    public function test_the_sitemap_has_only_canonical_addresses_and_links_skip_the_redirect(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->getContent();
        $this->assertStringNotContainsString('<loc>'.url('/federal-holidays').'/</loc>', $xml);
        $this->assertStringNotContainsString('<loc>'.url('/printable-calendar').'/</loc>', $xml);
        $this->assertSame(1, substr_count($xml, '<loc>'.url('/printable-calendar-2027').'/</loc>'));
        foreach (['/printable-calendar-2027/', '/classic-poems-and-stories/', '/word-search-maker/'] as $page) {
            $this->assertStringNotContainsString('href="'.url('/federal-holidays').'/"', $this->get($page)->getContent(), $page);
        }
    }

    /** SEO review: each year page answers questions only that year has, in the page and in its FAQPage data alike. */
    public function test_year_pages_have_their_own_questions(): void
    {
        $html = $this->get('/printable-calendar-2028/')->assertOk()->getContent();
        $this->assertStringContainsString('<h3 class="text-lg">Is 2028 a leap year?</h3>', $html);
        $this->assertStringContainsString('February 29, 2028 is a Tuesday', $html);
        $this->assertStringContainsString('"name":"What day of the week does 2028 start on?"', $html);
        $this->assertStringContainsString('January 1, 2028 is a Saturday, and December 31, 2028 is a Sunday.', $html);

        $html = $this->get('/federal-holidays-2027/')->getContent();
        $this->assertStringContainsString('observed on Friday, December 31, 2027', $html);
        $html = $this->get('/federal-holidays-2026/')->getContent();
        $this->assertStringContainsString('<h3 class="text-lg">Is New Year&#039;s Day 2027 observed in 2026?</h3>', $html);
        $this->assertStringContainsString('"name":"Is New Year\'s Day 2027 observed in 2026?"', $html);
        $this->assertStringNotContainsString('New Year&#039;s Day 2028 observed in 2027', $html);
    }

    public function test_the_home_page_links_the_us_calendar_in_november_and_december_only(): void
    {
        $this->assertStringContainsString('data-home="us-calendar"', $this->get('/')->getContent());   // the test clock: 6 December 2026
        $this->assertStringContainsString(url('/printable-calendar-2027').'/', $this->get('/')->getContent());
        Carbon::setTestNow(Carbon::parse('2027-03-10 10:00:00', 'America/New_York'));
        $this->assertStringNotContainsString('data-home="us-calendar"', $this->get('/')->getContent());
    }

    public function test_the_footer_english_link_reaches_the_english_home_page(): void
    {
        // /english/ led to /category/english/ until it became the English home page (2026-12-22, EnglishHomeTest)
        $this->get('/english/')->assertOk();
        $this->assertStringContainsString('href="'.url('/english').'/"', $this->get('/free-printables/')->getContent());
        $this->assertStringContainsString('href="'.url('/english').'/"', $this->get('/tools/')->getContent());
    }

    public function test_ads_on_the_english_pages_are_labelled_in_english(): void
    {
        // D433 (UX review): the ad label follows the page's language
        config(['services.adsense.slots' => ['english' => '7', 'tool_faq' => '8', 'list' => '6'], 'services.adsense.force' => true]);
        $html = $this->get('/raffle-ticket-generator/')->assertOk()->getContent();
        $this->assertStringContainsString('aria-label="Advertisement">', $html);
        $this->assertStringContainsString('>Advertisement</div>', $html);
        $this->assertStringNotContainsString('বিজ্ঞাপন</div>', $html);
        $bn = $this->get('/bijoy-converter/')->assertOk()->getContent();
        $this->assertStringContainsString('>বিজ্ঞাপন</div>', $bn);
        $this->assertStringNotContainsString('Advertisement', $bn);
    }

    public function test_the_free_tools_are_on_the_home_page_and_first_in_the_more_menu(): void
    {
        // D433 (UX review): a light strip of tools on the home page; বাংলা টুলস and Free printables near the top of আরও
        $html = $this->get('/')->assertOk()->getContent();
        $at = strpos($html, 'data-home="tools"');
        $strip = substr($html, $at, strpos($html, '</section>', $at) - $at);
        foreach (['bangla-application-letter', 'bijoy-converter', 'bangla-typing', 'bangla-invitation-card'] as $s) {
            $this->assertStringContainsString(url('/'.$s).'/', $strip, $s);
        }
        $this->assertStringContainsString('href="'.url('/free-printables').'/" lang="en"', $strip);
        $more = substr($html, strpos($html, 'id="more-sheet"'));
        $this->assertLessThan(strpos($more, 'পড়ুন ও খুঁজুন'), strpos($more, 'data-more-tools'), 'before the long lists');
        $this->assertStringContainsString(url('/tools').'/', substr($more, strpos($more, 'data-more-tools'), 1500));
    }

    /** D468 (owner: the bear coloring sheet printed Google's "Do Not Sell…" line and ran to a second page). */
    public function test_nothing_google_adds_to_a_page_is_printed_on_any_page(): void
    {
        $guard = file_get_contents(resource_path('js/print-guard.js'));
        $this->assertStringContainsString("import './print-guard';", file_get_contents(resource_path('js/app.js')), 'The guard is on every page, not only the tools');
        $this->assertStringContainsString("addEventListener('beforeprint', before)", $guard);
        $this->assertStringContainsString("addEventListener('afterprint', after)", $guard);
        $this->assertStringContainsString("setProperty(prop, value, 'important')", $guard, "An inline !important is the only thing that beats Google's own inline !important");
        $this->assertStringContainsString('Do Not Sell or Share', $guard);
        $this->assertStringContainsString('!OWN.has(el)', $guard, 'Whatever was not in the page when it arrived is not printed');
        $this->assertStringContainsString('html > *:not(head):not(body)', file_get_contents(resource_path('css/app.css')));
    }
}
