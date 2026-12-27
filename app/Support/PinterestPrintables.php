<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Setting;

/**
 * D394: one pin a day of the English printables (D393) to the "free-printable" board, through Buffer (owner, 2026-12-06:
 * "Can all printables auto post to Pinterest?", then "Do everything"). Each page has its own tall picture
 * (public/images/pins/{key}.jpg, 1000 x 1500, drawn by scripts/make-pins.cjs). The page in season comes first (calendars
 * from October, GPA near exams, classics in the school year), then the one pinned longest ago; a page is pinned again
 * only after 45 days, as a fresh pin. Only from the live site; the switch is in /desk → মার্কেটিং. The children's
 * printables (D461) and the coloring pictures (D462) wait in the same queue: still one pin a day.
 */
final class PinterestPrintables
{
    public const AUTO = 'pinterest.printables_auto';

    public const LOG = 'pinterest.printables_log';

    public const GAP_DAYS = 45;

    /** The months a themed bingo page is pinned first (two months ahead of its day, through the day itself). */
    public const BINGO_SEASON = [
        'christmas-bingo' => [10, 11, 12], 'winter-bingo' => [11, 12, 1], 'new-years-eve-bingo' => [11, 12],
        'valentines-bingo' => [12, 1, 2], '100-days-of-school-bingo' => [12, 1, 2], 'lunar-new-year-bingo' => [12, 1, 2], 'mardi-gras-bingo' => [12, 1, 2],
        'football-bingo' => [12, 1, 2, 9, 10], 'kindness-bingo' => [12, 1, 2], 'ramadan-bingo' => [12, 1, 2],
        'st-patricks-day-bingo' => [1, 2, 3], 'holi-bingo' => [1, 2, 3], 'eid-bingo' => [1, 2, 3],
        'easter-bingo' => [2, 3, 4], 'spring-bingo' => [2, 3, 4], 'earth-day-bingo' => [2, 3, 4],
        'mothers-day-bingo' => [3, 4, 5], 'cinco-de-mayo-bingo' => [3, 4, 5], 'bridal-shower-bingo' => [3, 4, 5],
        'graduation-bingo' => [4, 5, 6], 'fathers-day-bingo' => [4, 5, 6], 'end-of-year-bingo' => [4, 5, 6], 'summer-reading-bingo' => [4, 5, 6],
        'fourth-of-july-bingo' => [5, 6, 7], 'summer-bingo' => [5, 6, 7], 'road-trip-bingo' => [5, 6, 7], 'camping-bingo' => [5, 6, 7], 'family-reunion-bingo' => [5, 6, 7],
        'back-to-school-bingo' => [6, 7, 8], 'fall-bingo' => [8, 9, 10], 'halloween-bingo' => [8, 9, 10], 'durga-puja-bingo' => [8, 9, 10], 'navratri-bingo' => [8, 9, 10],
        'diwali-bingo' => [9, 10, 11], 'thanksgiving-bingo' => [9, 10, 11],
    ];

    /** The months an activity pack is pinned first (two months ahead of its occasion, through the occasion itself). */
    public const PACK_SEASON = [
        'winter-activities' => [11, 12, 1], '100th-day-of-school-activities' => [12, 1, 2], 'valentines-day-activities' => [12, 1, 2],
        'st-patricks-day-activities' => [1, 2, 3], 'spring-activities' => [2, 3, 4], 'easter-activities' => [2, 3, 4], 'earth-day-activities' => [2, 3, 4],
        'mothers-day-activities' => [3, 4, 5], 'end-of-school-year-activities' => [4, 5, 6],
        'summer-activities' => [5, 6, 7], 'fourth-of-july-activities' => [5, 6, 7], 'back-to-school-activities' => [6, 7, 8],
        'fall-activities' => [8, 9, 10], 'halloween-activities' => [8, 9, 10], 'thanksgiving-activities' => [9, 10, 11], 'christmas-activities' => [10, 11, 12],
    ];

    /**
     * The months a children's page is pinned first (owner's research, 2026-12-22: tracing and school sheets peak at back
     * to school, routine and reward charts in January, the two national-day kits before their days). No season: its turn.
     */
    public const KIDS_SEASON = [
        'alphabet-tracing-worksheets' => [7, 8, 9, 1], 'number-tracing-worksheets' => [7, 8, 9, 1], 'pre-writing-worksheets' => [7, 8, 9], 'cutting-practice-worksheets' => [7, 8, 9],
        'reward-chart-printable' => [12, 1, 2], 'potty-training-chart-printable' => [12, 1, 2], 'daily-routine-chart-for-kids' => [12, 1, 8, 9], 'chore-chart-printable' => [12, 1, 5, 6],
        'behavior-chart-printable' => [12, 1, 8, 9], 'weekly-planner-for-kids' => [12, 1, 8], 'study-timetable-printable' => [12, 1, 8],
        'certificate-maker-for-kids' => [4, 5, 6], 'first-day-of-school-sign' => [6, 7, 8, 9], 'name-tags-printable' => [7, 8, 9], 'classroom-labels-printable' => [7, 8, 9], 'book-labels-for-school' => [7, 8, 9],
        'kindergarten-math-worksheets' => [8, 9, 10, 1], 'multiplication-chart' => [8, 9, 10, 1], 'addition-worksheets' => [8, 9, 10], 'subtraction-worksheets' => [8, 9, 10],
        'daycare-daily-report-template' => [7, 8, 9], 'daycare-sign-in-sheet' => [7, 8, 9], 'attendance-sheet-printable' => [7, 8, 9], 'preschool-lesson-plan-template' => [7, 8, 9],
        'circle-time-calendar-printable' => [7, 8, 9], 'classroom-job-chart' => [7, 8, 9], 'visual-schedule-cards' => [7, 8, 9], 'weekly-newsletter-template-for-teachers' => [7, 8, 9],
        'republic-day-drawing' => [12, 1], 'independence-day-drawing' => [6, 7, 8],
        'preschool-worksheets' => [7, 8, 9], 'pre-k-worksheets' => [7, 8, 9], 'kindergarten-worksheets' => [7, 8, 9], 'first-grade-worksheets' => [7, 8, 9], 'teacher-printables' => [7, 8, 9],
    ];

    /** key (the page's address without slashes) => [pin title, description, months in season] */
    public static function pages(?\DateTimeInterface $now = null): array
    {
        $y = Printables::calendarYear($now);
        $all = [
            'printable-calendar-'.$y => [$y.' Printable Calendar with US Holidays', 'Free printable '.$y.' calendar: the whole year on one page or a page for every month with room to write. US federal holidays and observed days marked. Letter or A4, Sunday or Monday start.', [9, 10, 11, 12, 1]],
            'federal-holidays-'.$y => ['US Federal Holidays '.$y.' (with Observed Dates)', 'All 11 US federal holidays in '.$y.' with dates, weekdays and the observed day off when a holiday falls on a weekend. Plus Easter, Mother\'s Day and other popular days.', [10, 11, 12, 1]],
            'high-school-gpa-calculator' => ['High School GPA Calculator: Weighted & Unweighted', 'Work out your weighted and unweighted GPA with honors, AP and IB classes, on the 4.0 or 5.0 scale, plus your cumulative GPA. Free.', [11, 12, 1, 4, 5, 6]],
            'college-gpa-calculator' => ['College GPA Calculator: Semester & Cumulative', 'Semester and cumulative college GPA from your letter grades and credit hours, and what you need to reach a target GPA. Free.', [11, 12, 1, 4, 5]],
            'final-grade-calculator' => ['Final Grade Calculator: What Do I Need on My Final?', 'Find the score you need on your final exam to get the grade you want. Shows what you need for an A, B, C or D. Free.', [11, 12, 4, 5, 6]],
            'name-tracing-worksheet' => ['Free Name Tracing Worksheets (Printable)', 'Type a child\'s name and print a tracing sheet: dotted letters on handwriting lines, one page per child for a whole class. Preschool and kindergarten.', [7, 8, 9, 1]],
            'passport-photo-2x2' => ['Make a 2x2 US Passport Photo at Home (Free)', 'Crop your photo to the 2 x 2 inch US passport size with the head-size guide, then print six on one 4 x 6 photo. Your photo stays on your phone.', [1, 2, 3, 4, 5]],
            'bingo-card-generator' => ['Free Printable Bingo Cards: Make Your Own', 'Number bingo or your own words: baby shower, classroom, Christmas, Thanksgiving, Halloween or road trip bingo. Every card is different.', [10, 11, 12]],
            'word-search-maker' => ['Word Search Maker with Answer Key (Free Printable)', 'Type your words and print a word search puzzle, easy to hard, with its answer key. Ready-made lists for holidays, animals, space and US states.', []],
            'classic-poems-and-stories' => ['Classic Poems & Short Stories: Free Study Guides', 'Full text of Frost, Poe, Chopin, O. Henry and Jack London, with summaries, line-by-line meaning, questions and answers, quizzes and printable worksheets.', [9, 10, 11, 1, 2, 3, 4]],
            'free-printables' => ['Free Printables for Home & School', 'Printable calendars with US holidays, GPA calculators, name tracing worksheets, bingo cards, word searches, a passport photo maker and study guides.', []],
        ];
        // D457: every themed bingo page, pinned from about two months before its season (Pinterest's own advice); a theme
        // with no season waits its turn with the rest. Eid, Ramadan and Holi move each year: revisit their months yearly.
        foreach (Printables::BINGO_THEMES as $slug) {
            $t = Printables::LIST[$slug];
            $all[$slug] = ['Free Printable '.$t['name'].' Cards', $t['what'].' Change the words, print as many different cards as you need, with a caller\'s sheet. Free.', self::BINGO_SEASON[$slug] ?? []];
        }
        // The activity packs (App\Support\ActivityPacks), each with a picture of its own sheets, pinned from two months
        // before its occasion. The job itself is not widened: still one pin a day, from the live site, behind the same switch.
        foreach (ActivityPacks::slugs() as $slug) {
            $p = ActivityPacks::load($slug);
            $all[$slug] = ['Free Printable '.$p['h1'], $p['description'].' Easy, medium and hard, with answer pages. Free.', self::PACK_SEASON[$slug] ?? []];
        }
        foreach (Classics::slugs() as $slug) {
            $c = Classics::load($slug);
            $all[$slug] = [$c['title'].' by '.$c['author'].': Summary, Analysis & Quiz',
                'Read "'.$c['title'].'" ('.$c['year'].') in full, with a summary, '.($c['kind'] === 'poem' ? 'line-by-line meaning' : 'key passages explained').', themes, questions and answers, a quiz and a printable worksheet with answer key.',
                [9, 10, 11, 1, 2, 3, 4]];
        }

        // The children's section (D461): the sets, makers, maths sheets, forms and hubs, each with a pin of its own
        // sheet (scripts/make-kids-previews.cjs). Single letters and numbers are not pinned (KidsPreviews::catalogue).
        foreach (KidsPreviews::catalogue() as $slug => $p) {
            if ($p['pin'] && ! isset($all[$slug])) {
                $all[$slug] = [preg_match('/\bprintables?\b|^free\b/i', $p['name']) ? $p['name'] : $p['name'].' (Free Printable)',
                    rtrim($p['line'], '. ').'. '.($p['family'] === 'hub' ? 'Pick a sheet and print it.' : 'Print it or save it as a PDF.').' Free.', self::KIDS_SEASON[$slug] ?? []];
            }
        }

        return $all;
    }

    /**
     * The coloring pictures (D462), each with the pin made by scripts/make-coloring-share.cjs: key "coloring-pages/
     * {category}/{slug}". A seasonal set is pinned from two months before its months. Kept apart from pages(), whose
     * pictures are all in git: how many coloring pictures there are changes with every batch of art.
     *
     * @return array<string, array{0:string,1:string,2:list<int>}>
     */
    public static function coloring(): array
    {
        return rescue(function () {
            $cats = ColoringPages::categories();
            $out = [];
            foreach (\App\Models\ColoringPage::approved()->whereIn('category', array_keys(ColoringPages::listed()))->get(['slug', 'title', 'category', 'subject']) as $p) {
                $months = $cats[$p->category]['months'] ?? [];
                $early = $months ? array_values(array_unique(array_merge(array_map(fn ($m) => ($m + 9) % 12 + 1, $months), array_map(fn ($m) => ($m + 10) % 12 + 1, $months), $months))) : [];
                $out[ColoringPages::HUB.'/'.$p->category.'/'.$p->slug] = [$p->title.': Free Printable',
                    'Free printable '.$p->name().' coloring page: '.rtrim((string) $p->subject, '. ').'. A black-and-white outline to print or download, from our '.($cats[$p->category]['title'] ?? 'coloring pages').'. Free.', $early];
            }
            uksort($out, fn ($a, $b) => md5($a) <=> md5($b));   // the sets mixed, in an order that does not change

            return $out;
        }, [], false);
    }

    /** Everything that can be pinned: the printables first, then the coloring pictures. */
    public static function all(?\DateTimeInterface $now = null): array
    {
        return self::pages($now) + self::coloring();
    }

    public static function picture(string $key): ?string
    {
        $file = str_starts_with($key, ColoringPages::HUB.'/')
            ? ColoringPages::$shareDir.'/'.basename($key).'-pin.jpg'
            : 'images/pins/'.$key.'.jpg';

        return preg_match('~^[a-z0-9/-]+$~', $key) && is_file(public_path($file)) ? asset($file) : null;
    }

    public static function auto(): bool
    {
        return Setting::get(self::AUTO) !== '0';
    }

    public static function toggle(): bool
    {
        $on = ! self::auto();
        Setting::put(self::AUTO, $on ? '1' : '0');

        return $on;
    }

    /** @return array<string, string> key => the day it was last pinned (Y-m-d) */
    public static function log(): array
    {
        return (array) (json_decode((string) Setting::get(self::LOG), true) ?: []);
    }

    /** The page to pin next, or null when every page with a picture was pinned in the last 45 days. */
    public static function next(?\DateTimeInterface $now = null): ?string
    {
        $now = \Carbon\CarbonImmutable::instance($now ?? now('America/New_York'));
        $log = self::log();
        $best = null;
        foreach (self::all($now) as $key => [$title, $desc, $months]) {
            if (! self::picture($key)) {
                continue;
            }
            $last = $log[$key] ?? null;
            if ($last && \Carbon\CarbonImmutable::parse($last)->addDays(self::GAP_DAYS)->gt($now)) {
                continue;
            }
            // in season first, then never pinned, then pinned longest ago; ties keep the list's order
            $rank = [in_array($now->month, $months, true) ? 0 : 1, $last ?? '0000-00-00'];
            if ($best === null || $rank < $best[1]) {
                $best = [$key, $rank];
            }
        }

        return $best[0] ?? null;
    }

    /** Once a day, when the switch is on: one pin. */
    public static function autoPost(): ?string
    {
        if (! BufferPosts::configured() || ! MailGuard::live() || ! self::auto() || ! ($key = self::next())) {
            return null;
        }

        return self::publish($key)[0] ? $key : null;
    }

    /** D528: the description and the link in the 500 characters Buffer allows a pin; a long description ends at a word. */
    public static function text(string $desc, string $link): string
    {
        $room = 500 - mb_strlen($link) - 2;
        if (mb_strlen($desc) > $room) {
            $desc = preg_replace('/\s+\S*$/u', '', mb_substr($desc, 0, $room - 1)).'…';
        }

        return $desc."\n\n".$link;
    }

    /** @return array{0: bool, 1: string} [pinned, Buffer's post id or the reason] */
    public static function publish(string $key, ?int $by = null): array
    {
        $page = self::all()[$key] ?? null;
        if (! $page) {
            return [false, 'Unknown page'];
        }
        if (! BufferPosts::configured()) {
            return [false, __('Buffer-এর চাবি দেওয়া নেই')];
        }
        if (! MailGuard::live()) {
            return [false, __('শুধু আসল সাইট থেকে :network-এ পোস্ট হয়', ['network' => 'Pinterest'])];
        }
        $why = null;
        if (! ($channel = BufferPosts::channel('pinterest', $why))) {
            return [false, (string) $why];
        }
        if (! ($board = BufferPosts::board($channel['id'], (string) config('services.buffer.pinterest_board'), $why))) {
            return [false, (string) $why];
        }
        [$title, $desc] = $page;
        $link = Url::to('/'.$key).'?'.http_build_query(['utm_source' => 'pinterest', 'utm_medium' => 'social', 'utm_campaign' => 'printables', 'utm_content' => $key]);
        [$ok, $result] = BufferPosts::createPin($channel['id'], $board, mb_substr($title, 0, 100), self::text($desc, $link), $link, (string) self::picture($key));
        if (! $ok) {
            AuditLog::record('marketing.pinterest_failed', null, ['page' => $key, 'error' => $result]);

            return [false, $result];
        }
        Setting::put(self::LOG, (string) json_encode([$key => now('America/New_York')->toDateString()] + self::log()));
        AuditLog::record('marketing.pinterest', null, ['page' => $key, 'buffer' => $result, 'by' => $by]);

        return [true, $result];
    }
}
