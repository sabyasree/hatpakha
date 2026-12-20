<?php

namespace App\Support;

/**
 * D393: free printables and calculators in English, for readers in the USA (owner, 2026-12-06: "I want to target all USA
 * people"; direct addresses, not /en/). Each tool has its own top-level address, like the Bengali tools (D376), and one
 * English hub (/free-printables/). A tool's steps and questions live in resources/printables/{slug}.php, so each tool's
 * words sit beside nothing else's. Everything a tool does with what the reader types or chooses happens in their browser.
 */
final class Printables
{
    public const HUB = 'free-printables';

    /** The calendar years with their own pages (/printable-calendar-2027/, /federal-holidays-2027/). */
    public const YEARS = [2026, 2027, 2028];

    /** slug => [name, short name, one line, group, the view's data-tool name] */
    public const LIST = [
        'printable-calendar' => [
            'name' => 'Printable Calendar with US Holidays',
            'short' => 'Printable calendar',
            'what' => 'A free calendar to print: the whole year on one page or a page per month, with US federal holidays and their observed days.',
            'group' => 'Calendars',
        ],
        'federal-holidays' => [
            'name' => 'US Federal Holidays',
            'short' => 'Federal holidays',
            'what' => 'Every US federal holiday with its date, weekday and the day it is observed when it falls on a weekend.',
            'group' => 'Calendars',
        ],
        'high-school-gpa-calculator' => [
            'name' => 'High School GPA Calculator',
            'short' => 'High school GPA',
            'what' => 'Weighted and unweighted GPA for honors, AP and IB classes, on the 4.0 or 5.0 scale, with your cumulative GPA.',
            'group' => 'School',
        ],
        'college-gpa-calculator' => [
            'name' => 'College GPA Calculator',
            'short' => 'College GPA',
            'what' => 'Semester and cumulative college GPA from your letter grades and credit hours, with plus and minus grades.',
            'group' => 'School',
        ],
        'final-grade-calculator' => [
            'name' => 'Final Grade Calculator',
            'short' => 'Final grade',
            'what' => 'What you need on the final exam to get the grade you want, from your current grade and the final\'s weight.',
            'group' => 'School',
        ],
        'name-tracing-worksheet' => [
            'name' => 'Name Tracing Worksheet Maker',
            'short' => 'Name tracing',
            'what' => 'Type a child\'s name and print a tracing sheet: dotted letters on handwriting lines, one page per name for a class.',
            'group' => 'Kids',
        ],
        'passport-photo-2x2' => [
            'name' => 'US Passport Photo Maker (2x2)',
            'short' => 'Passport photo 2x2',
            'what' => 'Crop your photo to the 2 x 2 inch US passport size and print six on one 4 x 6 photo. Your photo never leaves your phone.',
            'group' => 'Everyday',
        ],
        'bingo-card-generator' => [
            'name' => 'Bingo Card Generator',
            'short' => 'Bingo cards',
            'what' => 'Print bingo cards with numbers or your own words: baby shower, classroom, holiday or party bingo, every card different.',
            'group' => 'Games',
        ],
        'word-search-maker' => [
            'name' => 'Word Search Maker',
            'short' => 'Word search',
            'what' => 'Type your words and print a word search puzzle, easy to hard, with its answer key.',
            'group' => 'Games',
        ],
        // D432 (owner, after the Keyword Planner check of 15 Dec 2026): themed bingo pages, raffle tickets, seating charts
        'bridal-shower-bingo' => [
            'name' => 'Bridal Shower Bingo',
            'short' => 'Bridal shower bingo',
            'what' => 'Printable bridal shower bingo cards with gift words, ready to print or change, every card different.',
            'group' => 'Games',
        ],
        'baby-shower-bingo' => [
            'name' => 'Baby Shower Bingo',
            'short' => 'Baby shower bingo',
            'what' => 'Printable baby shower bingo cards with baby gift words, ready to print or change, every card different.',
            'group' => 'Games',
        ],
        'christmas-bingo' => [
            'name' => 'Christmas Bingo',
            'short' => 'Christmas bingo',
            'what' => 'Printable Christmas bingo cards with holiday words for a class, family or office party, every card different.',
            'group' => 'Games',
        ],
        'classroom-bingo' => [
            'name' => 'Classroom Bingo',
            'short' => 'Classroom bingo',
            'what' => 'Printable bingo for the classroom: sight words, math facts or your own vocabulary, one different card per student.',
            'group' => 'Games',
        ],
        // D452: three more themes; the two festival ones are not offered by the big bingo sites
        'music-bingo' => [
            'name' => 'Music Bingo',
            'short' => 'Music bingo',
            'what' => 'Printable music bingo cards with 50 well-known song titles, or your own playlist, every card different.',
            'group' => 'Games',
        ],
        'diwali-bingo' => [
            'name' => 'Diwali Bingo',
            'short' => 'Diwali bingo',
            'what' => 'Printable Diwali bingo cards with festival words: diyas, rangoli, sweets and more, for a class, family or party.',
            'group' => 'Games',
        ],
        'durga-puja-bingo' => [
            'name' => 'Durga Puja Bingo',
            'short' => 'Durga Puja bingo',
            'what' => 'Printable Durga Puja bingo cards with the words of the festival, from dhak to bhog, for a puja association or family.',
            'group' => 'Games',
        ],
        'raffle-ticket-generator' => [
            'name' => 'Raffle Ticket Generator',
            'short' => 'Raffle tickets',
            'what' => 'Printable raffle tickets with numbers: your event, prize and price on each ticket, a numbered stub to keep, cut lines.',
            'group' => 'Events',
        ],
        'seating-chart-maker' => [
            'name' => 'Seating Chart Maker',
            'short' => 'Seating chart',
            'what' => 'Make a classroom seating chart from your class list: rows or groups, mix seats at random, print. With a name picker and group maker.',
            'group' => 'School',
        ],
        'classic-poems-and-stories' => [
            'name' => 'Classic Poems and Short Stories',
            'short' => 'Classics study guides',
            'what' => 'The full text of poems and stories taught in American schools, with summary, line-by-line meaning, questions and answers, and a quiz.',
            'group' => 'Reading',
        ],
    ];

    /** The tools a person using this one most likely needs next, nearest first. */
    public const RELATED = [
        'printable-calendar' => ['federal-holidays', 'bingo-card-generator', 'word-search-maker'],
        'federal-holidays' => ['printable-calendar', 'bingo-card-generator'],
        'high-school-gpa-calculator' => ['final-grade-calculator', 'college-gpa-calculator', 'classic-poems-and-stories'],
        'college-gpa-calculator' => ['final-grade-calculator', 'high-school-gpa-calculator'],
        'final-grade-calculator' => ['high-school-gpa-calculator', 'college-gpa-calculator', 'classic-poems-and-stories'],
        'name-tracing-worksheet' => ['word-search-maker', 'bingo-card-generator', 'printable-calendar'],
        'passport-photo-2x2' => ['printable-calendar', 'federal-holidays'],
        'bingo-card-generator' => ['word-search-maker', 'name-tracing-worksheet', 'printable-calendar'],
        'word-search-maker' => ['bingo-card-generator', 'name-tracing-worksheet', 'classic-poems-and-stories'],
        'classic-poems-and-stories' => ['final-grade-calculator', 'word-search-maker'],
        'bridal-shower-bingo' => ['baby-shower-bingo', 'bingo-card-generator', 'raffle-ticket-generator'],
        'baby-shower-bingo' => ['bridal-shower-bingo', 'bingo-card-generator', 'raffle-ticket-generator'],
        'christmas-bingo' => ['classroom-bingo', 'bingo-card-generator', 'word-search-maker'],
        'classroom-bingo' => ['seating-chart-maker', 'word-search-maker', 'name-tracing-worksheet'],
        'music-bingo' => ['christmas-bingo', 'bingo-card-generator', 'raffle-ticket-generator'],
        'diwali-bingo' => ['durga-puja-bingo', 'bingo-card-generator', 'printable-calendar'],
        'durga-puja-bingo' => ['diwali-bingo', 'bingo-card-generator', 'raffle-ticket-generator'],
        'raffle-ticket-generator' => ['bingo-card-generator', 'bridal-shower-bingo', 'baby-shower-bingo'],
        'seating-chart-maker' => ['classroom-bingo', 'word-search-maker', 'name-tracing-worksheet'],
    ];

    /** D432: the pages whose title and description live in their own words file (resources/printables/{slug}.php). */
    public const OWN_WORDS = [...self::BINGO_THEMES, 'raffle-ticket-generator', 'seating-chart-maker'];

    /** The themed bingo pages (D432; D452 adds music, Diwali and Durga Puja): the generator opened on the theme's own words. */
    public const BINGO_THEMES = ['bridal-shower-bingo', 'baby-shower-bingo', 'christmas-bingo', 'classroom-bingo', 'music-bingo', 'diwali-bingo', 'durga-puja-bingo'];

    /** Every top-level address these pages own, so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return [self::HUB, ...array_keys(self::LIST),
            ...array_map(fn ($y) => 'printable-calendar-'.$y, self::YEARS),
            ...array_map(fn ($y) => 'federal-holidays-'.$y, self::YEARS),
            ...array_map(fn ($p) => $p[2], self::monthPages()),
            ...Classics::slugs()];
    }

    public static function url(?string $slug = null): string
    {
        return Url::to('/'.($slug ?? self::HUB));
    }

    /**
     * The address a link to a tool should use: the page that is indexed. /federal-holidays/ only redirects to this year's
     * page, so links go straight there (SEO review: no internal link through a redirect).
     */
    public static function link(string $slug): string
    {
        return self::url($slug === 'federal-holidays' ? 'federal-holidays-'.self::calendarYear() : $slug);
    }

    /** The other tools, the related ones first. */
    public static function others(string $slug): array
    {
        $rest = array_diff_key(self::LIST, [$slug => true]);
        $first = [];
        foreach (self::RELATED[$slug] ?? [] as $s) {
            if (isset($rest[$s])) {
                $first[$s] = $rest[$s];
            }
        }

        return $first + $rest;
    }

    /** A tool's words: ['steps' => [[heading|null, [step, ...]], ...], 'faq' => [[question, answer], ...]]. */
    public static function content(string $slug): array
    {
        $file = resource_path('printables/'.$slug.'.php');
        $c = is_file($file) ? require $file : [];

        return ['steps' => $c['steps'] ?? [], 'faq' => $c['faq'] ?? [], 'words' => $c];
    }

    /** The year a calendar page opens on: this year, or next year from 1 November (when people print next year's). */
    public static function calendarYear(?\DateTimeInterface $now = null): int
    {
        $now = \Carbon\CarbonImmutable::instance($now ?? now('America/New_York'));
        $y = $now->month >= 11 ? $now->year + 1 : $now->year;

        return max(min($y, max(self::YEARS)), min(self::YEARS));
    }

    /**
     * For the sitemap: every indexed address, the year pages included. Not /federal-holidays/ (a redirect to this year's
     * page) nor /printable-calendar/ (it names this year's page as its canonical): a sitemap lists only canonical pages.
     */
    public static function sitemapUrls(): array
    {
        $now = now('America/New_York');
        return array_merge([self::url()], array_map(fn ($s) => self::url($s), array_diff(array_keys(self::LIST), ['federal-holidays', 'printable-calendar'])),
            array_map(fn ($y) => self::url('printable-calendar-'.$y), self::YEARS),
            array_map(fn ($y) => self::url('federal-holidays-'.$y), self::YEARS),
            array_map(fn ($p) => self::url($p[2]), array_values(array_filter(self::monthPages(), fn ($p) => sprintf('%d-%02d', $p[0], $p[1]) >= $now->format('Y-m')))),
            array_map(fn ($s) => self::url($s), Classics::slugs()));
    }

    /**
     * D452: a page for each month of each calendar year (/january-2027-calendar/): [year, month 1-12, slug]. The address
     * of a past month stays; only the sitemap leaves it out.
     */
    public static function monthPages(): array
    {
        $out = [];
        foreach (self::YEARS as $y) {
            for ($m = 1; $m <= 12; $m++) {
                $out[] = [$y, $m, self::monthSlug($y, $m)];
            }
        }

        return $out;
    }

    public static function monthSlug(int $year, int $month): string
    {
        return strtolower(\Carbon\CarbonImmutable::create($year, $month, 1)->format('F')).'-'.$year.'-calendar';
    }

    /**
     * The Bengali festival days of a month, from the checked times only (D302/D304): [[day, English name, the festival's
     * English page], ...]. The day is the day in Kolkata, as on the festival pages; a festival whose year has no page yet
     * is left out.
     */
    public static function festivalDays(int $year, int $month): array
    {
        $out = [];
        $live = [];
        $rows = \App\Models\FestivalTime::where('status', 'verified')->whereYear('day', $year)->whereMonth('day', $month)->orderBy('day')->orderBy('position')->get();
        foreach ($rows as $t) {
            if (! isset(FestivalPlan::PAGES[$t->festival])) {
                continue;
            }
            $live[$t->festival.$t->cycle] ??= FestivalPlan::yearRows($t->festival, (int) $t->cycle) !== null;
            $many = count(FestivalPlan::FESTIVALS[$t->festival][2]) > 1;
            if (! $live[$t->festival.$t->cycle] || ($many && ! isset(FestivalEnglish::LABELS[$t->label]))) {
                continue;
            }
            $name = $many ? FestivalEnglish::label($t->label) : FestivalPlan::PAGES[$t->festival][1];
            $out[$t->day->toDateString().$name] = [\Carbon\CarbonImmutable::parse($t->day->toDateString()), $name, FestivalEnglish::url($t->festival, (int) $t->cycle)];
        }

        return array_values($out);
    }
}
