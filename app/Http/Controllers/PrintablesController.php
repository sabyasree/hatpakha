<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\Classics;
use App\Support\Printables;
use App\Support\Url;
use App\Support\UsHolidays;

/**
 * D393: free printables and calculators in English, for readers in the USA. A page per tool at its own address, one
 * hub (/free-printables/), and the classics study pages. Everything a tool does happens in the reader's browser.
 */
class PrintablesController extends Controller
{
    public function hub()
    {
        $url = Printables::url();
        $seo = new Seo(title: 'Free Printables & Calculators: Calendars, GPA, Worksheets', usa: true,
            description: 'Free printable calendars, GPA calculators, bingo cards for showers and classrooms, raffle tickets, a seating chart maker and word searches.',
            image: asset('images/og/card-english.jpg'),
            jsonLd: [JsonLd::breadcrumbs([\App\Support\KidsDoor::root(), ['Free Printables', $url]]),
                ['@type' => 'ItemList', 'itemListElement' => collect(Printables::LIST)->keys()->values()->map(fn ($s, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => Printables::url($s), 'name' => Printables::LIST[$s]['name']])->all()]]);
        $this->english();
        \App\Support\KidsDoor::mark($seo);   // D488: the trust line

        return view('printables.hub', compact('seo'));
    }

    /**
     * /printable-calendar/ opens on the year people are printing now and names that year's page (/printable-calendar-2027/)
     * as the original, so the two never compete in search; it is the address that stays the same every year.
     */
    public function calendar(?int $year = null)
    {
        $year ??= Printables::calendarYear();
        abort_unless(in_array($year, Printables::YEARS, true), 404);

        return $this->tool('printable-calendar', $year.' Printable Calendar with US Holidays (Free PDF)',
            'Free printable '.$year.' calendar with US federal holidays: the whole year on one page or a page per month. Letter or A4, Sunday or Monday start. No sign-up.',
            ['year' => $year, 'days' => UsHolidays::byDay($year), 'federal' => UsHolidays::federal($year)],
            address: 'printable-calendar-'.$year, crumb: (string) $year, faq: fn (array $faq) => [...$faq, ...self::yearFacts($year)],
            // D482: the year's twelve month pages, as the page lists them
            list: array_map(fn ($p) => ['name' => \Carbon\CarbonImmutable::create($p[0], $p[1], 1)->format('F Y').' calendar', 'url' => Printables::url($p[2])], array_values(array_filter(Printables::monthPages(), fn ($p) => $p[0] === $year))));   // /printable-calendar/ names the year page as the original
    }

    /**
     * D452: one month to a page (/january-2027-calendar/): the calendar tool opened on that month, with the month's
     * federal holidays and the checked Bengali festival days, and questions worked out from the calendar itself.
     */
    public function month(int $year, int $month)
    {
        abort_unless(in_array($year, Printables::YEARS, true) && $month >= 1 && $month <= 12, 404);
        $first = \Carbon\CarbonImmutable::create($year, $month, 1);
        $name = $first->format('F').' '.$year;
        $in = fn (\Carbon\CarbonInterface $d) => $d->year === $year && $d->month === $month;
        $federal = array_values(array_filter(UsHolidays::federal($year), fn ($h) => $in($h['date']) || $in($h['observed'])));
        $other = array_values(array_filter(UsHolidays::other($year), fn ($h) => $in($h['date'])));
        $festivals = Printables::festivalDays($year, $month);
        $days = UsHolidays::byDay($year);
        foreach ($festivals as [$day, $festival]) {
            $days[$day->toDateString()][] = [$festival, 'festival'];
        }
        $at = array_search(Printables::monthSlug($year, $month), array_column(Printables::monthPages(), 2), true);
        $pages = Printables::monthPages();

        return $this->tool('printable-calendar', $name.' Calendar Printable with Holidays (Free PDF)',
            'Free printable '.$name.' calendar: one page with room to write, US federal holidays marked. Letter or A4, Sunday or Monday start. No sign-up.',
            ['year' => $year, 'month' => $month, 'name' => $name, 'first' => $first, 'days' => $days, 'federal' => $federal, 'other' => $other, 'festivals' => $festivals,
                'prev' => $pages[$at - 1] ?? null, 'next' => $pages[$at + 1] ?? null],
            address: Printables::monthSlug($year, $month), crumb: $name, view: 'printables.month-calendar',
            faq: fn (array $faq) => self::monthFacts($first, $federal, $other, $festivals));
    }

    /** A month page's questions, each answered from the calendar, the holiday rules and the checked festival days. */
    private static function monthFacts(\Carbon\CarbonImmutable $first, array $federal, array $other, array $festivals): array
    {
        $name = $first->format('F Y');
        $last = $first->endOfMonth();
        $weekdays = 0;
        for ($d = $first; $d->lte($last); $d = $d->addDay()) {
            $weekdays += $d->isWeekday() ? 1 : 0;
        }
        $off = array_filter($federal, fn ($h) => $h['observed']->month === $first->month && $h['observed']->year === $first->year && $h['observed']->isWeekday());
        $list = fn (array $hs) => implode('; ', array_map(fn ($h) => $h['name'].' on '.$h['date']->format('l, F j').($h['observed']->eq($h['date']) ? '' : ' (day off: '.$h['observed']->format('l, F j, Y').')'), $hs));
        $faq = [
            ['What day of the week does '.$name.' start on?', $first->format('F').' 1, '.$first->year.' is a '.$first->format('l').'. The month has '.$last->day.' days and ends on a '.$last->format('l').'.'],
            ['What are the holidays in '.$name.'?', ($federal
                ? 'Federal holiday'.(count($federal) > 1 ? 's' : '').' in '.$name.': '.$list($federal).'.'
                : 'There is no US federal holiday in '.$name.'.')
                .($other ? ' Other popular days: '.implode('; ', array_map(fn ($h) => $h['name'].' on '.$h['date']->format('l, F j'), $other)).'.' : '')],
            ['How many working days are in '.$name.'?', $name.' has '.$weekdays.' weekdays (Monday to Friday)'.($off
                ? '. With '.count($off).' federal holiday'.(count($off) > 1 ? 's' : '').' off, that leaves '.($weekdays - count($off)).' working days for federal offices.'
                : ' and no federal day off, so '.$weekdays.' working days.')],
        ];
        if ($festivals) {
            $faq[] = ['Which Bengali festivals are in '.$name.'?', implode('; ', array_map(fn ($f) => $f[1].' on '.$f[0]->format('l, F j'), $festivals))
                .'. These are the days in Kolkata, India; in the USA the puja time can begin on the evening before, so check the festival\'s page for the time in your zone.'];
        }
        $faq[] = ['How do I print the '.$name.' calendar?', 'Choose the paper (US Letter or A4) and the first day of the week, then press Print '.$first->format('F').'. The page prints sideways (landscape) at 100% scale. To keep a PDF, choose "Save as PDF" as the printer.'];

        return $faq;
    }

    public function holidays(int $year)
    {
        abort_unless(in_array($year, Printables::YEARS, true), 404);

        return $this->tool('federal-holidays', 'Federal Holidays '.$year.': US Holiday List with Observed Dates',
            'All 11 US federal holidays in '.$year.' with dates, weekdays and the observed day off for weekend holidays, plus Easter, Mother\'s Day and other popular days.',
            ['year' => $year, 'federal' => UsHolidays::federal($year), 'next' => UsHolidays::federal($year + 1), 'other' => UsHolidays::other($year)],
            address: 'federal-holidays-'.$year, crumb: (string) $year, faq: fn (array $faq) => self::newYearQuestion($faq, $year));
    }

    /** /federal-holidays/ itself: the year people are looking at now. */
    public function holidaysNow()
    {
        return redirect(Printables::url('federal-holidays-'.Printables::calendarYear()), 302);
    }

    public function highSchoolGpa()
    {
        return $this->tool('high-school-gpa-calculator', 'High School GPA Calculator: Weighted & Unweighted',
            'Free high school GPA calculator: weighted and unweighted GPA with honors, AP and IB classes, on the 4.0 or 5.0 scale, plus your cumulative GPA.');
    }

    public function collegeGpa()
    {
        return $this->tool('college-gpa-calculator', 'College GPA Calculator: Semester & Cumulative GPA',
            'Free college GPA calculator: semester and cumulative GPA from letter grades and credit hours, with plus and minus grades on the 4.0 scale.');
    }

    public function finalGrade()
    {
        return $this->tool('final-grade-calculator', 'Final Grade Calculator: What Do I Need on My Final?',
            'Find the score you need on your final exam to get the grade you want, from your current grade and how much the final counts. Free, no sign-up.');
    }

    public function nameTracing()
    {
        return $this->tool('name-tracing-worksheet', 'Name Tracing Worksheet Maker: Free Printable',
            'Make a free name tracing worksheet: type a name, print dotted letters on handwriting lines, one page per child. For preschool and kindergarten.');
    }

    public function passportPhoto()
    {
        return $this->tool('passport-photo-2x2', 'US Passport Photo 2x2 Maker: Free, Print on 4x6',
            'Make a 2 x 2 inch US passport photo free: crop your picture to the right size and print six on one 4 x 6 photo. Your photo stays on your device.');
    }

    public function bingo()
    {
        return $this->tool('bingo-card-generator', 'Bingo Card Generator: Free Printable Bingo Cards',
            'Make free printable bingo cards with numbers or your own words: baby shower, classroom, holiday or party bingo. Every card is different.');
    }

    public function wordSearch()
    {
        return $this->tool('word-search-maker', 'Word Search Maker: Free Printable with Answer Key',
            'Make a free word search puzzle with your own words: choose the size and difficulty, then print it with its answer key. Letter or A4, no sign-up.');
    }

    /**
     * D432: a page whose title, description and view are set in its own words file (resources/printables/{slug}.php:
     * 'title', 'description', optional 'view' when it reuses another tool's page, as the themed bingo pages do).
     */
    public function page(string $slug)
    {
        abort_unless(in_array($slug, Printables::OWN_WORDS, true), 404);
        $w = Printables::content($slug)['words'];

        return $this->tool($slug, (string) ($w['title'] ?? Printables::LIST[$slug]['name']), (string) ($w['description'] ?? Printables::LIST[$slug]['what']),
            view: $w['view'] ?? null);
    }

    public function classics()
    {
        $url = Printables::url('classic-poems-and-stories');
        $pages = array_map(fn ($s) => Classics::load($s), Classics::slugs());
        $t = Printables::LIST['classic-poems-and-stories'];
        $c = Printables::content('classic-poems-and-stories');
        $seo = new Seo(title: 'Classic Poems & Short Stories: Summaries, Analysis, Quizzes', usa: true,
            description: 'Full text and study guides for poems and stories taught in US schools: Frost, Poe, Chopin, O. Henry, Jack London. Summaries, meaning, Q&A and quizzes.',
            image: asset('images/og/card-english.jpg'),
            jsonLd: array_values(array_filter([JsonLd::breadcrumbs([\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], [$t['short'], $url]]),
                ['@type' => 'ItemList', 'itemListElement' => array_map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => Classics::url($p['slug']), 'name' => $p['title']], $pages, array_keys($pages))],
                $c['faq'] ? JsonLd::faq($c['faq']) : null])));
        $this->english();

        return view('printables.classics-index', ['seo' => $seo, 'pages' => $pages, 'tool' => $t, 'slug' => 'classic-poems-and-stories'] + $c);
    }

    public function classic(string $slug)
    {
        $p = Classics::load($slug);
        abort_unless($p, 404);
        $url = Classics::url($slug);
        $what = $p['kind'] === 'poem' ? 'poem' : 'short story';
        $meaning = $p['kind'] === 'poem' ? 'line-by-line meaning' : 'key passages explained';
        // SEO review: the search is "{title} summary" / "{title} analysis"; the longest form that fits 60 characters wins
        $seo = new Seo(title: self::fits(60, $p['title'].' by '.$p['author'].': Summary, Analysis & Quiz',
            $p['title'].' Summary & Analysis ('.$p['author'].')', $p['title'].': Summary & Analysis'), usa: true, type: 'article',
            description: self::fits(150, $p['title'].' by '.$p['author'].' ('.$p['year'].'): the full '.$what.', summary, '.$meaning.', themes, literary devices, questions and answers, and a quiz.',
                $p['title'].' by '.$p['author'].' ('.$p['year'].'): the full '.$what.', summary, '.$meaning.', themes, literary devices and a quiz.',
                $p['title'].' by '.$p['author'].': the full '.$what.', summary, '.$meaning.', themes and a quiz.'),
            image: asset('images/og/card-english.jpg'),
            jsonLd: [JsonLd::breadcrumbs([\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Classics', Printables::url('classic-poems-and-stories')], [$p['title'], $url]]),
                array_merge(JsonLd::learningResource($p['title'].' by '.$p['author'].': study guide', $url, $p['title'].' by '.$p['author'], $p['about'], 'en'),
                    ['educationalLevel' => 'High school', 'dateModified' => Classics::VERSION, 'about' => JsonLd::literaryWork($p['title'], $p['author'], $p['year'], $p['kind'])]),
                JsonLd::faq($p['qa'])]);
        $this->english();
        $all = Classics::slugs();
        $i = array_search($slug, $all, true);

        return view('printables.classic', ['seo' => $seo, 'p' => $p, 'blocks' => Classics::blocks($p['text']),
            'prev' => $i > 0 ? Classics::load($all[$i - 1]) : null, 'next' => isset($all[$i + 1]) ? Classics::load($all[$i + 1]) : null]);
    }

    /** The first text that fits $max characters (the last one if none does). */
    private static function fits(int $max, string ...$options): string
    {
        foreach ($options as $o) {
            if (mb_strlen($o) <= $max) {
                return $o;
            }
        }

        return end($options);
    }

    /**
     * SEO review: two questions only a year's calendar page answers (what day the year starts on, whether it is a leap
     * year), so the three year pages are not the same page with a different number. Worked out from the calendar itself.
     */
    private static function yearFacts(int $year): array
    {
        $first = \Carbon\CarbonImmutable::create($year, 1, 1);
        $leap = $first->isLeapYear();
        $nextLeap = $year + 1;
        while (! \Carbon\CarbonImmutable::create($nextLeap, 1, 1)->isLeapYear()) {
            $nextLeap++;
        }

        return [
            ['What day of the week does '.$year.' start on?', 'January 1, '.$year.' is a '.$first->format('l').', and December 31, '.$year.' is '.($leap ? 'a ' : 'also a ').$first->endOfYear()->format('l').'.'],
            ['Is '.$year.' a leap year?', $leap
                ? 'Yes. '.$year.' has 366 days: February has 29 days, and February 29, '.$year.' is a '.\Carbon\CarbonImmutable::create($year, 2, 29)->format('l').'.'
                : 'No. '.$year.' has 365 days and February has 28 days. The next leap year is '.$nextLeap.'.'],
        ];
    }

    /**
     * The New Year question on a federal holidays page asks about that page's year: is next New Year's Day observed in
     * this year (only when January 1 falls on a Saturday; 5 U.S.C. 6103(b), as on the page).
     */
    private static function newYearQuestion(array $faq, int $year): array
    {
        $jan1 = \Carbon\CarbonImmutable::create($year + 1, 1, 1);
        $q = ['Is New Year\'s Day '.($year + 1).' observed in '.$year.'?', $jan1->isSaturday()
            ? 'Yes. January 1, '.($year + 1).' is a Saturday, so for federal employees the holiday is observed on Friday, December 31, '.$year.'.'
            : 'No. January 1, '.($year + 1).' is a '.$jan1->format('l').', so it is observed '.($jan1->isSunday() ? 'on Monday, January 2, '.($year + 1) : 'on that day').', in '.($year + 1).'.'];

        return array_map(fn ($x) => str_starts_with($x[0], 'Is New Year\'s Day ') ? $q : $x, $faq);
    }

    /** The site's own labels (header, menus) in English on these pages, from lang/en.json (D45), an English footer, and ads. */
    private function english(): void
    {
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
    }

    /**
     * A tool page: the view printables/{slug}.blade.php with its steps, questions and the page's structured data.
     * $address is the page's own address when it differs from the tool's (a year page); $crumb its last breadcrumb.
     */
    private function tool(string $slug, string $title, string $description, array $data = [], ?string $address = null, ?string $crumb = null, ?\Closure $faq = null, ?string $view = null, array $list = [])
    {
        $t = Printables::LIST[$slug];
        $url = Printables::url($address ?? $slug);
        $c = Printables::content($slug);
        if ($faq) {
            $c['faq'] = $faq($c['faq']);   // a year page's own questions (shown and in the FAQPage data alike)
        }
        $card = 'images/og/printable-'.$slug.'.jpg';   // the tool's own share picture, when one is drawn
        // a page of the children's section (the bar lights Kids on it) says so in its trail too
        $kids = in_array($slug, ['word-search-maker', 'name-tracing-worksheet'], true) ? [['Kids', \App\Support\KidsHub::url()]] : [];
        // D482: the trail links the indexed page (this year's calendar or holiday list), never the address that redirects or names another as its original
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ...$kids, [$t['short'], Printables::link($slug)]];
        if ($crumb !== null && $url !== Printables::link($slug)) {
            $crumbs[] = [$crumb, $url];
        }
        $seo = new Seo(title: $title, description: $description, canonical: $url, usa: true,
            image: asset(is_file(public_path($card)) ? $card : 'images/og/card-english.jpg'),
            jsonLd: array_values(array_filter([
                JsonLd::breadcrumbs($crumbs),
                JsonLd::webApp($t['name'], $url, $t['what'], '', 'en'),
                $c['faq'] ? JsonLd::faq($c['faq']) : null,
                JsonLd::itemList($list, $title),
            ])));
        $this->english();
        if (! in_array($slug, \App\Support\KidsDoor::NOT_SHEETS, true)) {   // D488: the trust line on pages that print a sheet; facts and LearningResource where the children's catalogue knows the page's ages
            $kd = \App\Support\KidsDoor::known($slug);
            \App\Support\KidsDoor::mark($seo, $kd && $kd['from'] !== null ? 'sheet' : 'hub', $slug, ['name' => $t['name']]);
        }

        return view($view ?? 'printables.'.$slug, ['seo' => $seo, 'slug' => $slug, 'tool' => $t, 'crumbs' => $crumbs] + $c + $data);
    }
}
