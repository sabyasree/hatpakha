<?php

namespace App\Support;

/**
 * The English side's own navigation (owner, 2026-12-22: "the top menu is not looking good… the footer is not matching
 * with the normal one"): the bar under the site header on every English printable page, and the columns of the English
 * footer. One place, so the bar and the footer never disagree. Every link is a page that exists (a test opens each).
 *
 * The bar has at most seven top items (BAR_MAX); an item is a plain link or a small menu of links.
 */
final class EnglishMenu
{
    /** The most top-level items the bar may hold: more than this does not fit a 1024px screen in one line. */
    public const BAR_MAX = 7;

    /**
     * The children's landing page (App\Support\KidsHub): the "Kids" menu opens with a link to it, and the bar's Kids item
     * leads there in a browser without JavaScript. Null would take the link away again.
     */
    public const KIDS_HOME = '/kids';

    /**
     * The Kids menu after "Everything for kids", strongest entry points first: [name, path]. A page that does not open
     * today is left out (live()), and the menu is cut at KIDS_MAX links, so the later ones are stand-ins.
     */
    private const KIDS_LINKS = [
        ['Coloring pages', '/coloring-pages'], ['Alphabet tracing', '/alphabet-tracing-worksheets'], ['Number tracing', '/number-tracing-worksheets'],
        ['Preschool worksheets', '/preschool-worksheets'], ['Kindergarten worksheets', '/kindergarten-worksheets'], ['Math worksheets', '/math-worksheets-for-kids'],
        ['Reward charts', '/reward-chart-printable'], ['Dot to dot', '/dot-to-dot-printables'], ['Activity packs', '/printable-activities'],
        ['Color by number', '/color-by-number'], ['Printable mazes', '/printable-mazes'], ['Name tracing worksheets', '/name-tracing-worksheet'],
    ];

    private const KIDS_MAX = 10;

    /**
     * The footer's "Kids and classroom" column after "Everything for kids" (UX review 2026-12-22: the families a parent
     * looks for by name, in the order of the Kids menu; before this the column had five and left out tracing, maths and
     * charts). The column holds KIDS_FOOT_MAX links at most; a page that does not open today is left out, so the last
     * ones are stand-ins.
     */
    private const KIDS_FOOT = [
        ['Coloring pages', '/coloring-pages'], ['Tracing worksheets', '/tracing-worksheets'], ['Math worksheets', '/math-worksheets-for-kids'],
        ['Reward charts', '/reward-chart-printable'], ['Activity packs', '/printable-activities'], ['Preschool worksheets', '/preschool-worksheets'],
        ['Printable mazes', '/printable-mazes'], ['Color by number', '/color-by-number'],   // these two keep their place on every English page (PuzzlePagesTest)
        ['Kindergarten worksheets', '/kindergarten-worksheets'], ['Teacher printables', '/teacher-printables'], ['Name tracing worksheets', '/name-tracing-worksheet'],
    ];

    /** The most links the footer's Kids column may hold, "Everything for kids" counted. */
    public const KIDS_FOOT_MAX = 9;

    /**
     * Where English writing lives. The front door is the English home page /english/ (App\Support\EnglishHome, owner
     * 2026-12-22: "Build the English home page with poems, stories, essays… I am planning to put more sections for
     * English"). "english" is the section every English piece is listed in (/category/english/, "All English writing");
     * the others are its kinds, each with its own page. Every link to "the English pages" and every "is this an English
     * section?" question goes through here: a new English section is a slug added to ENGLISH_SECTIONS (and to
     * EnglishHome::KINDS when the home page gets a block for it).
     */
    public const ENGLISH_SECTIONS = ['english', 'english-poems', 'english-stories', 'english-essays'];

    public const ENGLISH_HOME = '/english';

    /** The address of the English pages' front door (see ENGLISH_HOME). */
    public static function englishHome(): string
    {
        return Url::to(self::ENGLISH_HOME);
    }

    /** Is this section's writing English? */
    public static function isEnglishSection(?string $slug): bool
    {
        return $slug !== null && in_array($slug, self::ENGLISH_SECTIONS, true);
    }

    /** Does this path open a page of its own today? A hub of the children's section is a page only once it has enough in it. */
    public static function live(string $path): bool
    {
        $slug = trim($path, '/');

        return (bool) rescue(fn () => isset(KidsHub::HUBS[$slug]) ? KidsHub::hub($slug) !== null : KidsHub::live(Url::to($path)), false, false);
    }

    /** The links of a list that open today, as the bar's links: [name, address, slug]. */
    private static function open(array $list, int $max): array
    {
        $out = [];
        foreach ($list as [$name, $path]) {
            if (count($out) < $max && self::live($path)) {
                $out[] = [$name, Url::to($path), trim($path, '/')];
            }
        }

        return $out;
    }

    /**
     * The bar: [key => ['label', 'href' (where the item leads as a plain link), 'links' => [[name, address, slug|null], …]]].
     * An item without 'links' is a plain link. 'slug' is the page's own slug, so the bar can mark where the reader is.
     */
    public static function bar(): array
    {
        $P = Printables::class;
        $tool = fn (string $slug, ?string $name = null) => [$name ?? $P::LIST[$slug]['short'], $P::link($slug), $slug];
        $hub = fn (string $group) => $P::url().'#g-'.\Illuminate\Support\Str::slug($group);
        $home = self::KIDS_HOME && self::live(self::KIDS_HOME) ? Url::to(self::KIDS_HOME) : null;
        $kids = [...($home ? [['Everything for kids', $home, trim(self::KIDS_HOME, '/')]] : []), ...self::open(self::KIDS_LINKS, self::KIDS_MAX - ($home ? 1 : 0))];
        $teachers = self::open([['Teacher printables', '/teacher-printables']], 1);

        return [
            'all' => ['label' => 'All printables', 'href' => $P::url(), 'slug' => null],
            'bingo' => ['label' => 'Bingo', 'href' => $P::link('bingo-card-generator'), 'links' => [
                $tool('bingo-card-generator', 'Bingo card generator'), $tool('bridal-shower-bingo'), $tool('baby-shower-bingo'), $tool('christmas-bingo'),
                $tool('classroom-bingo'), $tool('music-bingo'), $tool('human-bingo'),
                ['Holiday bingo: all themes', $hub('Holidays and seasons'), null], ['Party bingo: all themes', $hub('Parties and gatherings'), null],
                ['South Asian celebrations', $hub('South Asian celebrations'), null],
            ]],
            'kids' => ['label' => 'Kids', 'href' => $home ?? ActivityPacks::url(), 'links' => $kids],
            'events' => ['label' => 'Events & everyday', 'href' => $hub('Events'), 'links' => [
                $tool('raffle-ticket-generator', 'Raffle tickets'), $tool('seating-chart-maker', 'Seating chart maker'), $tool('passport-photo-2x2'),
            ]],
            'calendars' => ['label' => 'Calendars', 'href' => $P::link('printable-calendar'), 'links' => [
                $tool('printable-calendar'),
                ...array_map(fn ($y) => [$y.' calendar', $P::url('printable-calendar-'.$y), 'printable-calendar-'.$y], $P::YEARS),
                [$P::calendarYear().' federal holidays', $P::link('federal-holidays'), 'federal-holidays'],
            ]],
            'school' => ['label' => 'School', 'href' => $hub('School'), 'links' => [
                $tool('high-school-gpa-calculator'), $tool('college-gpa-calculator'), $tool('final-grade-calculator', 'Final grade calculator'),
                ...$teachers, $tool('classic-poems-and-stories', 'Classic poems and stories'), ['Tagore\'s Gitanjali', Gitanjali::url(), null],
            ]],
            'first-lines' => ['label' => 'First Lines', 'href' => $P::link('first-lines'), 'slug' => 'first-lines'],
        ];
    }

    /**
     * Where a page sits in the bar: [the top item's key, the slug of the link to mark]. A themed bingo page lights Bingo,
     * an activity pack lights Kids → Activity packs, a study page lights School → Classic poems and stories. Every page
     * of the children's section lights Kids (its own link too, when the menu has it); the teachers' forms light School.
     */
    public static function place(?string $slug): array
    {
        if ($slug === null) {
            return ['all', null];
        }
        $mark = match (true) {
            in_array($slug, ActivityPacks::slugs(), true) => ActivityPacks::HUB,
            in_array($slug, Classics::slugs(), true) => 'classic-poems-and-stories',
            default => $slug,
        };
        foreach (self::bar() as $key => $item) {
            if (($item['slug'] ?? false) === $mark || in_array($mark, array_column($item['links'] ?? [], 2), true)) {
                return [$key, $mark];
            }
        }
        if (in_array($slug, Printables::BINGO_THEMES, true)) {
            return ['bingo', null];
        }
        if (in_array($slug, self::schoolSlugs(), true)) {
            return ['school', in_array('teacher-printables', array_column(self::bar()['school']['links'], 2), true) ? 'teacher-printables' : null];
        }
        if (in_array($slug, self::kidsSlugs(), true)) {
            return ['kids', null];
        }

        return [str_contains($slug, 'calendar') ? 'calendars' : null, null];   // a month page (/january-2027-calendar/)
    }

    /** The teachers' and daycares' forms (App\Support\KidsLearning::FORMS): they sit under School. */
    private static function schoolSlugs(): array
    {
        return (array) rescue(fn () => array_keys(KidsLearning::FORMS), [], false);
    }

    /**
     * Every page of the children's section that is not in the Kids menu itself: the hubs, the tracing, chart, dot-to-dot,
     * coloring and maths pages, and the older kids' printables. Each family is read by itself, so one that is not
     * finished never stops the bar.
     */
    private static function kidsSlugs(): array
    {
        $out = ['printable-mazes', 'color-by-number', 'word-scramble-maker', 'word-search-maker', 'name-tracing-worksheet', ActivityPacks::HUB];
        foreach ([
            fn () => array_diff(KidsHub::reservedSlugs(), ['teacher-printables']),
            fn () => TracingSheets::reservedSlugs(),
            fn () => ChartMakers::slugs(),
            fn () => DotsAndDays::slugs(),
            fn () => [ColoringPages::HUB],
            fn () => array_keys(KidsLearning::MATH),
            fn () => KidsPlay::slugs(),   // D483: the print-and-play pages
        ] as $family) {
            $out = [...$out, ...(array) rescue($family, [], false)];
        }

        return $out;
    }

    /**
     * Is this page written in English? Its head says so (Seo::$lang), or it is the English section. The sign-in and
     * account pages are left out: they follow each person's own choice of language (D169, SiteLocale).
     */
    public static function isEnglishPage(\Illuminate\Http\Request $request, \App\Seo\Seo $seo): bool
    {
        if ($request->is(...\App\Http\Middleware\SiteLocale::OWN_PAGES)) {
            return false;
        }

        if (str_starts_with((string) $seo->lang, 'en')) {
            return true;
        }
        foreach (self::ENGLISH_SECTIONS as $slug) {
            if ($request->is('category/'.$slug, 'category/'.$slug.'/*')) {
                return true;
            }
        }

        return false;
    }

    /**
     * The small menu of the English magazine pages (the English section, Gitanjali, Learn Bengali in English, a Bengali
     * tool's English page): the same shape as bar(), [key => ['label', 'href', 'links'?, 'on' => path patterns that light it]].
     */
    public static function magazine(): array
    {
        $U = fn (string $p) => Url::to($p);
        $short = fn (string $name) => trim((string) preg_split('/[,(]/', $name)[0]);

        return [
            'english' => ['label' => 'Hatpakha in English', 'href' => self::englishHome(), 'on' => [trim(self::ENGLISH_HOME, '/'), ...array_map(fn ($s) => 'category/'.$s, self::ENGLISH_SECTIONS), ...array_map(fn ($s) => 'category/'.$s.'/*', self::ENGLISH_SECTIONS)]],
            'gitanjali' => ['label' => 'Gitanjali', 'href' => Gitanjali::url(), 'on' => ['tagore/*']],
            'classics' => ['label' => 'Classic poems and stories', 'href' => Printables::url('classic-poems-and-stories'), 'on' => []],
            'learn' => ['label' => 'Learn Bengali', 'href' => $U('/janun/learn-bengali/english'), 'on' => ['janun/learn-bengali*']],
            'name' => ['label' => 'Your name in Bengali', 'href' => $U('/your-name-in-bengali'), 'on' => ['your-name-in-bengali']],
            'tools' => ['label' => 'Bengali tools', 'href' => ToolsEnglish::url(ToolsEnglish::SLUGS[0]), 'on' => ['*/en'],
                'links' => array_map(fn ($s) => [ucfirst($short(Tools::LIST[$s]['en'])), ToolsEnglish::url($s), $s], ToolsEnglish::SLUGS)],
            // UX review 2026-12-22: the children's section had no door from the English magazine pages. An eighth top
            // item does not fit (BAR_MAX), so "Free printables" opens a short list that names it.
            'printables' => ['label' => 'Free printables', 'href' => Printables::url(), 'on' => [], 'links' => [
                ['All free printables', Printables::url(), null],
                ...(self::KIDS_HOME && self::live(self::KIDS_HOME) ? [['Kids printables', Url::to(self::KIDS_HOME), trim(self::KIDS_HOME, '/')]] : []),
                ...self::open([['Coloring pages', '/coloring-pages']], 1),
                ['Bingo cards', Printables::url('bingo-card-generator'), 'bingo-card-generator'],
                ['Printable calendar', Printables::url('printable-calendar'), 'printable-calendar'],
            ]],
        ];
    }

    /** The main page of each family of the children's section, in the order the printables' hub lists them. */
    private const KIDS_TILES = [
        'coloring-pages', 'alphabet-tracing-worksheets', 'number-tracing-worksheets', 'pre-writing-worksheets', 'cutting-practice-worksheets', 'hindi-varnamala-worksheets', 'bengali-alphabet-worksheets',
        'dot-to-dot-printables', 'kindergarten-math-worksheets', 'counting-worksheets', 'addition-worksheets', 'subtraction-worksheets', 'multiplication-chart', 'tables-2-to-20', 'telling-time-worksheets', 'hundred-chart-printable',
        'reward-chart-printable', 'chore-chart-printable', 'daily-routine-chart-for-kids', 'potty-training-chart-printable', 'certificate-maker-for-kids', 'name-tags-printable', 'republic-day-drawing', 'independence-day-drawing',
    ];

    /**
     * What the printables' hub adds to its Kids group: the way into the children's section, its hubs that are pages today
     * ([name, address]) and the main page of each family (App\Support\KidsHub::item). Everything else is on /kids/.
     * Empty when the section cannot be read, so the hub never stops on it.
     */
    public static function kidsOnHub(): array
    {
        return (array) rescue(function () {
            $all = collect(KidsHub::catalogue())->keyBy('key');

            return [
                'home' => self::KIDS_HOME && self::live(self::KIDS_HOME) ? Url::to(self::KIDS_HOME) : null,
                'hubs' => array_map(fn ($s) => [KidsHub::HUBS[$s][1], KidsHub::url($s)], KidsHub::liveHubs()),
                'tiles' => array_values(array_filter(array_map(fn ($k) => $all[$k] ?? null, self::KIDS_TILES))),
            ];
        }, ['home' => null, 'hubs' => [], 'tiles' => []], false);
    }

    /** The footer's columns: [heading => [[name, address], …]], five short lists like the main footer's. */
    public static function footer(): array
    {
        $P = Printables::class;
        $U = fn (string $p) => Url::to($p);

        return [
            'Printables' => [['All free printables', $P::url()], ['Raffle tickets', $P::url('raffle-ticket-generator')],
                ['Seating chart maker', $P::url('seating-chart-maker')], ['Passport photo 2x2', $P::url('passport-photo-2x2')], ['First Lines: daily book game', $P::url('first-lines')]],
            'Bingo and party' => [['Bingo cards', $P::url('bingo-card-generator')], ['Bridal shower bingo', $P::url('bridal-shower-bingo')], ['Baby shower bingo', $P::url('baby-shower-bingo')],
                ['Christmas bingo', $P::url('christmas-bingo')], ['Classroom bingo', $P::url('classroom-bingo')], ['Music bingo', $P::url('music-bingo')]],
            'Kids and classroom' => (function () {
                $home = self::KIDS_HOME && self::live(self::KIDS_HOME) ? [['Everything for kids', Url::to(self::KIDS_HOME)]] : [];

                return [...$home, ...array_map(fn ($l) => [$l[0], $l[1]], self::open(self::KIDS_FOOT, self::KIDS_FOOT_MAX - count($home)))];
            })(),
            'Calendars and school' => [['Printable calendar', $P::url('printable-calendar')], ['Federal holidays', $P::link('federal-holidays')], ['High school GPA', $P::url('high-school-gpa-calculator')],
                ['College GPA', $P::url('college-gpa-calculator')], ['Final grade calculator', $P::url('final-grade-calculator')], ['Classic poems and stories', $P::url('classic-poems-and-stories')]],
            'Hatpakha' => [['Hatpakha in English', self::englishHome()], ['Tagore\'s Gitanjali', Gitanjali::url()], ['Learn Bengali', $U('/janun/learn-bengali/english')],
                ['Your name in Bengali', $U('/your-name-in-bengali')], ['Bengali writing tools', Tools::url()], ['Contact us', $U('/contact-us')]],
        ];
    }
}
