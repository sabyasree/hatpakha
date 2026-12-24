<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * The children's section: the landing page /kids/ and its hub pages (/preschool-worksheets/, /lkg-worksheets/,
 * /tracing-worksheets/ and the rest). Nothing is drawn or stored here: the hubs are catalogues of the printable pages
 * the site already has (tracing sheets, chart makers, maths sheets, teachers' forms, dot-to-dot, coloring, activity
 * packs, puzzles, the English printables and the Bengali learning pages), read from each builder's own catalogue.
 *
 * Three rules hold everything together:
 *  - an item is listed only if its address opens today (live()), so the hubs work with whatever subset exists;
 *  - a hub with fewer than MIN items is not a page: it answers 404, is left out of the sitemap and is never linked;
 *  - a hub's own words (title, lead, guide, questions, the note over each group) are in resources/kids/{slug}.php,
 *    written for that page alone: an Indian hub is not a US hub renamed.
 *
 * The pages are written for adults (parents, teachers, daycare and preschool staff), so they carry normal ads.
 */
final class KidsHub
{
    /** The landing page's address. */
    public const HOME = 'kids';

    /** A hub needs this many real items to exist. */
    public const MIN = 6;

    /**
     * The age bands of the landing page's first row, youngest first: key => [label for both countries, ages in whole
     * years (from, to), the US hub, the India hub]. A hub that does not exist yet is simply not linked.
     */
    public const BANDS = [
        'toddler' => ['Toddler', [2, 3], 'toddler-activities-printable', null],
        'preschool' => ['Preschool / Nursery', [3, 4], 'preschool-worksheets', 'nursery-worksheets'],
        'prek' => ['Pre-K / LKG', [4, 5], 'pre-k-worksheets', 'lkg-worksheets'],
        'kinder' => ['Kindergarten / UKG', [5, 6], 'kindergarten-worksheets', 'ukg-worksheets'],
        'grade12' => ['Grade 1-2 / Class 1-2', [6, 8], 'first-grade-worksheets', 'class-1-worksheets'],
        'grade35' => ['Grade 3-5 / Class 3-5', [8, 10], 'math-worksheets-for-kids', null],
    ];

    /**
     * The hubs: address => [kind, the short name used in links, the country its words are for, ages (from, to) or null].
     * kind: 'age' (items that fit the ages and the country), 'tracing', 'math' or 'teacher' (items of that sort).
     */
    public const HUBS = [
        'toddler-activities-printable' => ['age', 'Toddler activities', 'us', [2, 3]],
        'preschool-worksheets' => ['age', 'Preschool worksheets', 'us', [3, 4]],
        'pre-k-worksheets' => ['age', 'Pre-K worksheets', 'us', [4, 5]],
        'kindergarten-worksheets' => ['age', 'Kindergarten worksheets', 'us', [5, 6]],
        'first-grade-worksheets' => ['age', 'First grade worksheets', 'us', [6, 7]],
        'nursery-worksheets' => ['age', 'Nursery worksheets', 'in', [3, 4]],
        'lkg-worksheets' => ['age', 'LKG worksheets', 'in', [4, 5]],
        'ukg-worksheets' => ['age', 'UKG worksheets', 'in', [5, 6]],
        'class-1-worksheets' => ['age', 'Class 1 worksheets', 'in', [6, 7]],
        'tracing-worksheets' => ['tracing', 'Tracing worksheets', 'both', null],
        'math-worksheets-for-kids' => ['math', 'Math worksheets', 'both', null],
        'teacher-printables' => ['teacher', 'Teacher printables', 'both', null],
    ];

    /** The skills of the landing page, in order: key => heading. */
    public const SKILLS = [
        'letters' => 'Letters and handwriting',
        'numbers' => 'Numbers and maths',
        'strokes' => 'Pre-writing and fine motor',
        'shapes' => 'Shapes and colors',
        'reading' => 'Reading and words',
        'scripts' => 'Hindi and Bengali',
    ];

    /**
     * What we know of pages that have no catalogue of their own, and what to add to a builder's entry: address =>
     * [skills, activities, flags] and, for our own entries, title, blurb, ages, country and the drawing.
     * Activities: coloring, colornumber, dots, mazes, words, bingo, packs, drawing.
     */
    private const OWN = [
        // the English printables (App\Support\Printables): names and lines are Printables::LIST's own
        'name-tracing-worksheet' => ['ages' => '3-7', 'skills' => ['letters'], 'maker' => true, 'tracing' => true],
        'word-search-maker' => ['ages' => '6-12', 'skills' => ['reading'], 'acts' => ['words'], 'maker' => true, 'teacher' => true],
        'word-scramble-maker' => ['ages' => '6-12', 'skills' => ['reading'], 'acts' => ['words'], 'maker' => true],
        'printable-mazes' => ['ages' => '4-10', 'skills' => ['strokes'], 'acts' => ['mazes']],
        'color-by-number' => ['ages' => '4-9', 'skills' => ['shapes'], 'acts' => ['colornumber']],
        'classroom-bingo' => ['ages' => '5-10', 'acts' => ['bingo'], 'teacher' => true],
        'bingo-card-generator' => ['ages' => '5-12', 'acts' => ['bingo'], 'maker' => true, 'teacher' => true],
        'alphabet-bingo' => ['ages' => '4-6', 'skills' => ['letters'], 'acts' => ['bingo']],
        'sight-word-bingo' => ['ages' => '5-7', 'skills' => ['reading'], 'acts' => ['bingo']],
        'reading-bingo' => ['ages' => '6-10', 'skills' => ['reading'], 'acts' => ['bingo']],
        'addition-bingo' => ['ages' => '6-8', 'skills' => ['numbers'], 'acts' => ['bingo'], 'math' => true],
        'multiplication-bingo' => ['ages' => '8-10', 'skills' => ['numbers'], 'acts' => ['bingo'], 'math' => true],
        'seating-chart-maker' => ['ages' => 'adults', 'maker' => true, 'teacher' => true],
        'printable-calendar' => ['ages' => 'adults', 'teacher' => true],
        'classic-poems-and-stories' => ['ages' => '10-16', 'skills' => ['reading']],
    ];

    /** Pages outside the printables that the section links to (never copied): path => the entry. */
    private const LINKED = [
        '/janun/learn-bengali/alphabet-chart' => ['title' => 'Bengali alphabet chart', 'blurb' => 'Every Bengali letter with its English reading, to print on Letter or A4.', 'ages' => '4-10', 'country' => 'both', 'skills' => ['scripts'], 'kind' => 'handwriting', 'subject' => 'bengali'],
        '/janun/learn-bengali/flashcards' => ['title' => 'Bengali alphabet flashcards', 'blurb' => 'Letters to print and cut, each with a word and how to say it.', 'ages' => '4-10', 'country' => 'both', 'skills' => ['scripts'], 'kind' => 'swap', 'subject' => 'bengali'],
        '/janun/learn-bengali/english' => ['title' => 'Learn to read Bengali', 'blurb' => 'How Bengali writing works, then a step-by-step course with English instructions.', 'ages' => '6-16', 'country' => 'both', 'skills' => ['scripts'], 'kind' => 'book', 'subject' => 'bengali'],
        '/janun/learn-bengali/numbers' => ['title' => 'Bengali numbers 1 to 100', 'blurb' => 'The digit, the word and how each number sounds.', 'ages' => '5-12', 'country' => 'both', 'skills' => ['scripts'], 'kind' => 'number', 'subject' => 'bengali'],
        '/janun/learn-bengali/worksheets' => ['title' => 'বাংলা ওয়ার্কশিট', 'blurb' => 'Bengali letter, kar and conjunct practice sheets (the page is in Bengali).', 'ages' => '4-10', 'country' => 'in', 'skills' => ['scripts'], 'kind' => 'handwriting', 'subject' => 'bengali', 'lang' => 'bn'],
    ];

    /** Set by a test: the catalogue to use instead of the real one (null: the real one). */
    private static ?array $fake = null;

    /** The real catalogue, built once a request: site address => items. */
    private static ?array $built = null;

    /** @var array<string,bool> what live() found, by path */
    private static array $liveMemo = [];

    public static function url(?string $slug = null): string
    {
        return Url::to('/'.($slug ?? self::HOME));
    }

    /** Every top-level address these pages own, so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return [self::HOME, ...array_keys(self::HUBS)];
    }

    /** For the sitemap: the landing page and the hubs that exist today. */
    public static function sitemapUrls(): array
    {
        return [self::url(), ...array_map(fn ($s) => self::url($s), self::liveHubs())];
    }

    /** For a test: use this catalogue (a list of items as item() makes them), or null for the real one again. */
    public static function fake(?array $items): void
    {
        self::$fake = $items;
        self::$built = null;
    }

    /** Does this address open a page of its own today (a route other than the pieces' catch-all)? */
    public static function live(string $url): bool
    {
        $path = '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');
        if (isset(self::$liveMemo[$path])) {
            return self::$liveMemo[$path];
        }
        try {
            $route = Route::getRoutes()->match(Request::create($path));
            $ok = ! $route->isFallback && ! str_starts_with($route->uri(), '{');
        } catch (\Throwable) {
            $ok = false;
        }

        return self::$liveMemo[$path] = $ok;
    }

    /**
     * One item of the catalogue, in the one shape the pages use. $art is how its small picture is drawn:
     * ['svg' => markup] (a builder's own line drawing), ['pic' => slug] or ['kind' => name] (<x-tool.picture>),
     * ['shape' => path data in a 100 x 100 box] or ['img' => address of a stored picture].
     */
    public static function item(string $key, string $url, string $title, string $blurb, array $art, string $ages = '', string $country = 'both', array $more = []): array
    {
        $adult = ! preg_match('/^(\d+)-(\d+)$/', $ages, $m);

        return $more + [
            'key' => $key, 'url' => $url, 'title' => $title, 'blurb' => $blurb, 'art' => $art,
            'from' => $adult ? null : (int) $m[1], 'to' => $adult ? null : (int) $m[2],
            'country' => in_array($country, ['us', 'in'], true) ? $country : 'both',
            'skills' => [], 'acts' => [], 'maker' => false, 'teacher' => $adult, 'tracing' => false, 'math' => false,
            'single' => null, 'subject' => null, 'lang' => null, 'source' => '',
        ];
    }

    /** Every item the section can list today: each address opens, each has a name, a line and a picture. */
    public static function catalogue(): array
    {
        if (self::$fake !== null) {
            return self::$fake;
        }

        // kept for the request, by the site's address (a test may change it between requests)
        return self::$built[url('/')] ??= array_values(array_filter(
            [...self::fromTracing(), ...self::fromLearning(), ...self::fromPlay(), ...self::fromCharts(), ...self::fromDots(), ...self::fromColoring(), ...self::fromPrintables(), ...self::fromPacks(), ...self::fromLinked()],
            fn ($it) => $it['title'] !== '' && self::live($it['url'])
        ));
    }

    /** Forget what was built (a test that changes the catalogue's sources). */
    public static function reset(): void
    {
        self::$built = null;
        self::$fake = null;
    }

    // ---------- the sources ----------

    /** Another builder's catalogue, or nothing when the class is not there yet or fails. */
    private static function pagesOf(string $class): array
    {
        if (! class_exists($class) || ! method_exists($class, 'pages')) {
            return [];
        }
        try {
            return array_values(array_filter((array) $class::pages(), fn ($p) => is_array($p) && isset($p['slug'], $p['title'])));
        } catch (\Throwable) {
            return [];
        }
    }

    /** A builder's small drawing: its own <svg> markup (static, the builder's), wherever the entry keeps it. */
    private static function svgOf(array $p): ?string
    {
        foreach (['svg', 'thumb', 'thumbnail'] as $k) {
            if (is_string($p[$k] ?? null) && str_starts_with(ltrim($p[$k]), '<svg')) {
                return $p[$k];
            }
        }

        return null;
    }

    private static function fromTracing(): array
    {
        $out = [];
        foreach (self::pagesOf(TracingSheets::class) as $p) {
            $slug = (string) $p['slug'];
            $group = (string) ($p['group'] ?? '');
            $single = preg_match('/^(Letter|Number) pages$/', $group, $m) ? strtolower($m[1]) : null;
            $skill = match (true) {
                (bool) preg_match('/hindi|varnamala|bengali|bangla|bornomala/', $slug) => 'scripts',
                (bool) preg_match('/number/', $slug) => 'numbers',
                (bool) preg_match('/pre-writing|cutting|pattern|line/', $slug) => 'strokes',
                default => 'letters',
            };
            $subject = match (true) {
                (bool) preg_match('/hindi|varnamala/', $slug) => 'hindi',
                (bool) preg_match('/bengali|bangla|bornomala/', $slug) => 'bengali',
                default => null,
            };
            $out[] = self::item($slug, Url::to('/'.$slug), (string) $p['title'], (string) ($p['blurb'] ?? ''), ['svg' => self::svgOf($p)], (string) ($p['ages'] ?? ''), (string) ($p['country'] ?? 'both'),
                ['skills' => [$skill], 'tracing' => true, 'single' => $single, 'subject' => $subject, 'source' => 'tracing',
                    'lang' => preg_match('/\p{Bengali}/u', (string) $p['title']) ? 'bn' : null]);
        }

        return $out;
    }

    /**
     * The maths sheets and the teachers' forms (App\Support\KidsLearning). Read page by page, and only pages whose words
     * file is there: the builder's own pages() opens every file at once and stops on one that is not written yet.
     */
    private static function fromLearning(): array
    {
        $class = KidsLearning::class;
        if (! class_exists($class) || ! method_exists($class, 'slugs') || ! method_exists($class, 'load')) {
            return [];
        }
        $out = [];
        foreach ($class::slugs() as $slug) {
            if (! is_file(resource_path('learn/'.$slug.'.php'))) {
                continue;
            }
            try {
                $p = $class::load($slug);
                $family = method_exists($class, 'family') ? $class::family($slug) : 'math';
                $svg = method_exists($class, 'thumb') && isset($p['thumb']) ? $class::thumb((string) $p['thumb']) : null;
            } catch (\Throwable) {
                continue;
            }
            $title = (string) ($p['short'] ?? $p['title'] ?? '');
            $ages = (string) ($p['ages'] ?? '');
            $forms = $family !== 'math';
            $out[] = self::item($slug, Url::to('/'.$slug), $title, (string) ($p['blurb'] ?? ''), ['svg' => $svg], $forms ? 'adults' : $ages, (string) ($p['country'] ?? 'both'), [
                'skills' => $forms ? [] : [str_contains($slug, 'shape') ? 'shapes' : 'numbers'], 'math' => ! $forms, 'teacher' => $forms,
                'subject' => $forms ? null : 'maths', 'source' => $forms ? 'forms' : 'math',
            ]);
        }

        return $out;
    }

    /** D483: the print-and-play pages (App\Support\KidsPlay): each says its own ages, skills and activities. */
    private static function fromPlay(): array
    {
        $out = [];
        foreach (self::pagesOf(KidsPlay::class) as $p) {
            $out[] = self::item((string) $p['slug'], (string) $p['url'], (string) $p['title'], (string) $p['blurb'], ['svg' => $p['svg']], (string) $p['ages'], (string) $p['country'], [
                'skills' => $p['skills'], 'acts' => $p['acts'], 'math' => $p['math'], 'subject' => $p['math'] ? 'maths' : null, 'source' => 'play',
            ]);
        }

        return $out;
    }

    private static function fromCharts(): array
    {
        $out = [];
        $class = ChartMakers::class;
        $named = defined($class.'::NAMED') ? $class::NAMED : 'Certificates, signs and labels';
        // the makers a teacher or a daycare uses for a whole group
        $teacher = ['behavior-chart-printable', 'certificate-maker-for-kids', 'first-day-of-school-sign', 'name-tags-printable', 'classroom-labels-printable', 'book-labels-for-school', 'study-timetable-printable', 'bookmark-maker-printable'];
        foreach (self::pagesOf($class) as $p) {
            $slug = (string) $p['slug'];
            $out[] = self::item($slug, Url::to('/'.$slug), (string) $p['title'], (string) ($p['blurb'] ?? ''), ['svg' => self::svgOf($p)], (string) ($p['ages'] ?? ''), (string) ($p['country'] ?? 'both'), [
                'maker' => true, 'teacher' => in_array($slug, $teacher, true), 'source' => ($p['group'] ?? '') === $named ? 'named' : 'charts',
            ]);
        }

        return $out;
    }

    /** Dot-to-dot and the national-day drawing pages: whichever class the builder ends up with. */
    private static function fromDots(): array
    {
        $out = [];
        foreach (['App\Support\DotsAndDays', 'App\Support\DotPages', 'App\Support\DotsPages', 'App\Support\DotToDot'] as $class) {
            foreach (self::pagesOf($class) as $p) {
                $slug = (string) $p['slug'];
                $drawing = (bool) preg_match('/drawing|republic|independence/', $slug);
                $out[] = self::item($slug, isset($p['url']) ? (string) $p['url'] : Url::to('/'.$slug), (string) $p['title'], (string) ($p['blurb'] ?? ''), ['svg' => self::svgOf($p)], (string) ($p['ages'] ?? ''), (string) ($p['country'] ?? 'both'), [
                    'skills' => $drawing ? [] : ['strokes'], 'acts' => [$drawing ? 'drawing' : 'dots'], 'source' => 'dots',
                ]);
            }
        }

        return $out;
    }

    /** Illustrated coloring pages: the hub always, a category once it has approved pictures (the builder decides). */
    private static function fromColoring(): array
    {
        $out = [];
        foreach (self::pagesOf(ColoringPages::class) as $p) {
            $slug = (string) $p['slug'];
            $img = is_string($p['thumb'] ?? null) && ! str_starts_with(ltrim($p['thumb']), '<') ? $p['thumb'] : null;
            $out[] = self::item($slug, isset($p['url']) ? (string) $p['url'] : Url::to('/'.$slug), (string) $p['title'], (string) ($p['blurb'] ?? ''),
                $img ? ['img' => $img] : (self::svgOf($p) ? ['svg' => self::svgOf($p)] : ['shape' => ActivityPacks::SHAPES['flower']]), (string) ($p['ages'] ?? '2-10'), (string) ($p['country'] ?? 'both'), [
                    'skills' => str_contains($slug, '/') ? [] : ['shapes'], 'acts' => ['coloring'], 'source' => str_contains($slug, '/') ? 'coloring-category' : 'coloring',
                ]);
        }

        return $out;
    }

    private static function fromPrintables(): array
    {
        $out = [];
        foreach (self::OWN as $slug => $o) {
            $t = Printables::LIST[$slug] ?? null;
            if (! $t) {
                continue;
            }
            $out[] = self::item($slug, Printables::link($slug), $t['short'], $t['what'], ['pic' => $slug], $o['ages'], 'both', array_diff_key($o, ['ages' => 1]) + ['source' => 'printables']);
        }

        return $out;
    }

    /** The activity packs: the hub as one item; each pack as an item of the seasonal strip and the packs' list. */
    private static function fromPacks(): array
    {
        $out = [self::item(ActivityPacks::HUB, ActivityPacks::url(), 'Activity packs', 'A word search, a maze, a picture to color by number and a code to crack, for each season and holiday.',
            ['shape' => ActivityPacks::SHAPES['star']], '5-10', 'both', ['acts' => ['packs'], 'source' => 'packs-hub'])];
        foreach (ActivityPacks::slugs() as $slug) {
            try {
                $p = ActivityPacks::load($slug);
            } catch (\Throwable) {
                continue;
            }
            $out[] = self::item($slug, ActivityPacks::url($slug), (string) ($p['name'] ?? $p['h1'] ?? ''), (string) ($p['what'] ?? ''), ['shape' => ActivityPacks::SHAPES[$p['shape'] ?? 'star'] ?? ActivityPacks::SHAPES['star']], '5-10', 'both',
                ['acts' => ['packs'], 'source' => 'pack']);
        }

        return $out;
    }

    private static function fromLinked(): array
    {
        $out = [];
        foreach (self::LINKED as $path => $o) {
            $out[] = self::item(ltrim($path, '/'), Url::to($path), $o['title'], $o['blurb'], ['kind' => $o['kind']], $o['ages'], $o['country'],
                ['skills' => $o['skills'], 'subject' => $o['subject'], 'lang' => $o['lang'] ?? null, 'source' => 'linked']);
        }

        return $out;
    }

    // ---------- choosing ----------

    /** The items that are pages in their own right for a list (not one letter's page, one pack or one coloring theme). */
    public static function sets(): array
    {
        return array_values(array_filter(self::catalogue(), fn ($it) => $it['single'] === null && ! in_array($it['source'], ['pack', 'coloring-category'], true)));
    }

    /** The single pages of a set, in order: 'letter' (A to Z) or 'number' (1 to 10). [[short label, url, title], …] */
    public static function singles(string $kind): array
    {
        $out = [];
        foreach (self::catalogue() as $it) {
            if ($it['single'] === $kind) {
                $out[] = [preg_match('/^(?:Letter|Number) (\S+)/', $it['title'], $m) ? $m[1] : $it['title'], $it['url'], $it['title']];
            }
        }

        return $out;
    }

    /** Does an item suit children of these whole-year ages? (An adult's form suits no age band.) */
    public static function fitsAges(array $it, array $ages): bool
    {
        return $it['from'] !== null && $it['from'] <= $ages[1] && $it['to'] >= $ages[0];
    }

    /** Is the item worded for this country's readers? ('both' fits everyone.) */
    public static function fitsCountry(array $it, string $country): bool
    {
        return $country === 'both' || $it['country'] === 'both' || $it['country'] === $country;
    }

    /**
     * Which of a hub's groups an item belongs to. The groups a hub may name (resources/kids/{slug}.php, 'groups'):
     * letters, numbers, strokes, shapes, reading, scripts, hindi, bengali, english (letters and reading), maths (numbers
     * and shapes), puzzles (anything to color, join, solve or play), charts, named, makers, forms, classroom.
     */
    public static function inGroup(array $it, string $group): bool
    {
        $has = fn (string $s) => in_array($s, $it['skills'], true);

        return match ($group) {
            'letters', 'numbers', 'strokes', 'shapes', 'reading', 'scripts' => $has($group),
            'hindi', 'bengali' => $it['subject'] === $group,
            'english' => ($has('letters') || $has('reading')) && $it['subject'] === null,
            'maths' => $has('numbers') || ($has('shapes') && $it['math']),
            'puzzles' => $it['acts'] !== [],
            'charts' => $it['source'] === 'charts',
            'named' => $it['source'] === 'named',
            'makers' => $it['maker'],
            'forms' => $it['source'] === 'forms',
            'classroom' => $it['teacher'] && $it['source'] !== 'forms',
            default => false,
        };
    }

    /** The items a hub may draw on, before they are put into its groups. */
    public static function pool(string $slug): array
    {
        [$kind, , $country, $ages] = self::HUBS[$slug];

        return array_values(array_filter(self::sets(), fn ($it) => match ($kind) {
            'age' => self::fitsAges($it, $ages) && self::fitsCountry($it, $country),
            'tracing' => $it['tracing'],
            'math' => $it['math'],
            'teacher' => $it['teacher'],
            default => false,
        }));
    }

    /** A hub's own words (resources/kids/{slug}.php), or null when they are not written. */
    public static function words(string $slug): ?array
    {
        $file = resource_path('kids/'.$slug.'.php');

        return isset(self::HUBS[$slug]) && is_file($file) ? require $file : null;
    }

    /**
     * A hub as its page shows it: its words and its groups filled with real items, each item once, in the hub's own
     * order; a group left empty is dropped. A group takes the items named in 'keys' and those of the sorts in 'of'
     * (see inGroup()), never one named in 'except'; 'chips' adds the single pages of a set (letter, number) under it. Null when the hub is not a page today (no words, or fewer than MIN items).
     */
    public static function hub(string $slug): ?array
    {
        $w = self::words($slug);
        if (! $w) {
            return null;
        }
        $left = self::pool($slug);
        $skip = $w['skip'] ?? [];
        $left = array_values(array_filter($left, fn ($it) => ! in_array($it['key'], $skip, true)));
        $groups = [];
        foreach ($w['groups'] as $g) {
            $mine = [];
            foreach ($left as $i => $it) {
                if (in_array($it['key'], $g['except'] ?? [], true)) {
                    continue;
                }
                $hit = in_array($it['key'], $g['keys'] ?? [], true);
                foreach ((array) ($g['of'] ?? []) as $of) {
                    $hit = $hit || self::inGroup($it, $of);
                }
                if ($hit) {
                    $mine[] = $it;
                    unset($left[$i]);
                }
            }
            if ($mine) {
                $groups[] = $g + ['items' => $mine];
            }
        }
        $count = array_sum(array_map(fn ($g) => count($g['items']), $groups));
        if ($count < self::MIN) {
            return null;
        }

        return ['slug' => $slug, 'url' => self::url($slug), 'name' => self::HUBS[$slug][1], 'country' => self::HUBS[$slug][2], 'ages' => self::HUBS[$slug][3], 'count' => $count, 'groups' => $groups] + $w;
    }

    /** The hubs that are pages today, in the order of HUBS. */
    public static function liveHubs(): array
    {
        return array_values(array_filter(array_keys(self::HUBS), fn ($s) => self::hub($s) !== null));
    }

    // ---------- the landing page ----------

    /** The age row: one card a band, with the hubs that exist. A band with no hub is left out. */
    public static function ageRow(): array
    {
        $out = [];
        foreach (self::BANDS as $key => [$label, $ages, $us, $in]) {
            $links = [];
            foreach ([[$us, 'us'], [$in, 'in']] as [$slug, $country]) {
                if ($slug && ($h = self::hub($slug))) {
                    $links[] = ['name' => $h['name'], 'url' => $h['url'], 'country' => self::HUBS[$slug][2], 'count' => $h['count']];
                }
            }
            if ($links) {
                $out[] = ['key' => $key, 'label' => $label, 'ages' => $ages, 'links' => $links];
            }
        }

        return $out;
    }

    /**
     * What is next in the calendar, month by month: each entry is [what to find, label, country, the last day of the
     * month it is still shown (or null)]. "What to find" is an item's key, or a word its key must contain (the national
     * days' drawing pages, whose addresses belong to another builder). Movable days (Easter, Holi, Diwali) are placed
     * by month only and carry no date.
     */
    public const SEASON = [
        1 => [['winter-activities', 'Winter', 'both', null], ['republic-day', 'Republic Day (26 January)', 'in', 26], ['100th-day-of-school-activities', '100th day of school', 'us', null], ['valentines-day-activities', 'Valentine\'s Day', 'both', null], ['daily-routine-chart-for-kids', 'New-year routines', 'both', null], ['reward-chart-printable', 'A fresh reward chart', 'both', null]],
        2 => [['valentines-day-activities', 'Valentine\'s Day', 'both', 14], ['100th-day-of-school-activities', '100th day of school', 'us', null], ['st-patricks-day-activities', 'St. Patrick\'s Day', 'us', null], ['report-card-remarks', 'Report card remarks', 'in', null], ['winter-activities', 'Winter', 'both', null], ['spring-activities', 'Spring', 'both', null]],
        3 => [['st-patricks-day-activities', 'St. Patrick\'s Day', 'us', 17], ['report-card-remarks', 'Report card remarks', 'in', null], ['easter-activities', 'Easter', 'both', null], ['spring-activities', 'Spring', 'both', null], ['earth-day-activities', 'Earth Day', 'both', null], ['certificate-maker-for-kids', 'Year-end certificates', 'in', null]],
        4 => [['easter-activities', 'Easter', 'both', null], ['earth-day-activities', 'Earth Day (22 April)', 'both', 22], ['first-day-of-school-sign', 'First day of the new session', 'in', null], ['book-labels-for-school', 'Labels for new notebooks', 'in', null], ['mothers-day-activities', 'Mother\'s Day', 'both', null], ['spring-activities', 'Spring', 'both', null]],
        5 => [['mothers-day-activities', 'Mother\'s Day', 'both', 14], ['end-of-school-year-activities', 'End of the school year', 'us', null], ['certificate-maker-for-kids', 'End-of-year certificates', 'us', null], ['summer-activities', 'Summer', 'both', null], ['study-timetable-printable', 'A holiday time table', 'in', null], ['weekly-planner-for-kids', 'A summer week planner', 'both', null]],
        6 => [['summer-activities', 'Summer', 'both', null], ['fourth-of-july-activities', 'Fourth of July', 'us', null], ['first-day-of-school-sign', 'First day of school', 'in', null], ['book-labels-for-school', 'Labels for new notebooks', 'in', null], ['end-of-school-year-activities', 'End of the school year', 'us', 20], ['study-timetable-printable', 'A new time table', 'in', null]],
        7 => [['fourth-of-july-activities', 'Fourth of July', 'us', 4], ['independence-day', 'Independence Day (15 August)', 'in', null], ['back-to-school-activities', 'Back to school', 'us', null], ['summer-activities', 'Summer', 'both', null], ['first-day-of-school-sign', 'First day of school sign', 'us', null], ['name-tags-printable', 'Name tags for a new class', 'us', null]],
        8 => [['back-to-school-activities', 'Back to school', 'us', null], ['independence-day', 'Independence Day (15 August)', 'in', 15], ['first-day-of-school-sign', 'First day of school sign', 'us', null], ['name-tags-printable', 'Name tags for a new class', 'both', null], ['classroom-labels-printable', 'Classroom labels', 'us', null], ['fall-activities', 'Fall', 'us', null]],
        9 => [['fall-activities', 'Fall', 'us', null], ['back-to-school-activities', 'Back to school', 'us', 15], ['halloween-activities', 'Halloween', 'us', null], ['daily-routine-chart-for-kids', 'School-day routines', 'both', null], ['behavior-chart-printable', 'A behavior chart', 'us', null], ['study-timetable-printable', 'A term time table', 'in', null]],
        10 => [['halloween-activities', 'Halloween', 'us', 31], ['fall-activities', 'Fall', 'us', null], ['thanksgiving-activities', 'Thanksgiving', 'us', null], ['study-timetable-printable', 'A term time table', 'in', null], ['reward-chart-printable', 'A reward chart', 'both', null], ['christmas-activities', 'Christmas', 'both', null]],
        11 => [['thanksgiving-activities', 'Thanksgiving', 'us', 28], ['christmas-activities', 'Christmas', 'both', null], ['winter-activities', 'Winter', 'both', null], ['fall-activities', 'Fall', 'us', null], ['certificate-maker-for-kids', 'Children\'s Day certificates', 'in', 14], ['reward-chart-printable', 'A reward chart', 'both', null]],
        12 => [['christmas-activities', 'Christmas', 'both', 25], ['winter-activities', 'Winter', 'both', null], ['republic-day', 'Republic Day (26 January)', 'in', null], ['100th-day-of-school-activities', '100th day of school', 'us', null], ['valentines-day-activities', 'Valentine\'s Day', 'both', null], ['daily-routine-chart-for-kids', 'New-year routines', 'both', null]],
    ];

    /** How many tiles the seasonal strip shows. */
    public const SEASON_MAX = 4;

    /** The seasonal strip for a day: up to SEASON_MAX items that exist, each with the strip's own label. */
    public static function seasonal(\DateTimeInterface $day): array
    {
        $day = CarbonImmutable::instance($day);
        $all = self::catalogue();
        $out = [];
        foreach (self::SEASON[$day->month] as [$find, $label, $country, $until]) {
            if ($until !== null && $day->day > $until) {
                continue;
            }
            $hit = null;
            foreach ($all as $it) {
                if ($it['key'] === $find) {
                    $hit = $it;
                    break;
                }
            }
            if (! $hit && ! str_ends_with($find, '-activities')) {
                foreach ($all as $it) {
                    if (str_contains($it['key'], $find)) {
                        $hit = $it;
                        break;
                    }
                }
            }
            if ($hit && ! isset($out[$hit['key']])) {
                $out[$hit['key']] = ['label' => $label, 'for' => $country] + $hit;
            }
            if (count($out) === self::SEASON_MAX) {
                break;
            }
        }

        return array_values($out);
    }

    /** The landing page's skills: key => [heading, items]; a skill with nothing to show is left out. */
    public static function bySkill(): array
    {
        $out = [];
        foreach (self::SKILLS as $key => $heading) {
            $items = array_values(array_filter(self::sets(), fn ($it) => in_array($key, $it['skills'], true) && $it['from'] !== null));
            if ($items) {
                $out[$key] = [$heading, $items];
            }
        }

        return $out;
    }

    /**
     * The landing page's activities, in order: [heading, item, a count line or null]. The counts are worked out from
     * the catalogues themselves (how many packs, pictures, themes), never typed in.
     */
    public static function byActivity(): array
    {
        $all = array_column(self::catalogue(), null, 'key');
        $classBingo = count(array_filter(Printables::LIST, fn ($t) => ($t['group'] ?? '') === 'Classroom bingo'));
        $pictures = method_exists(PuzzlePages::class, 'pictures') ? count(PuzzlePages::pictures()) : 0;
        $packs = count(array_filter($all, fn ($it) => $it['source'] === 'pack'));
        $themes = count(array_filter($all, fn ($it) => $it['source'] === 'coloring-category'));
        $dots = null;
        $drawing = [];
        foreach ($all as $it) {
            if ($it['source'] === 'dots') {
                in_array('dots', $it['acts'], true) ? $dots ??= $it : $drawing[] = $it;
            }
        }
        $rows = [
            ['Coloring', $all[ColoringPages::HUB] ?? null, $themes ? $themes.' '.($themes === 1 ? 'theme' : 'themes') : null],
            ['Color by number', $all['color-by-number'] ?? null, $pictures ? $pictures.' pictures' : null],
            ['Dot to dot', $dots, null],
            ['Mazes', $all['printable-mazes'] ?? null, 'Easy, medium, hard'],
            ['Word search', $all['word-search-maker'] ?? null, 'Your own words'],
            ['Word scramble', $all['word-scramble-maker'] ?? null, 'Your own words'],
            ['Bingo', $all['classroom-bingo'] ?? null, $classBingo ? $classBingo.' classroom themes' : null],
            ['Activity packs', $all[ActivityPacks::HUB] ?? null, $packs ? $packs.' packs' : null],
            ...array_map(fn ($it) => [$it['title'], $it, null], $drawing),
        ];

        return array_values(array_filter($rows, fn ($r) => $r[1] !== null));
    }

    /** "Make your own": the makers that take a name, a list or a goal, the most asked-for first. */
    public static function makers(): array
    {
        $first = ['name-tracing-worksheet', 'reward-chart-printable', 'potty-training-chart-printable', 'daily-routine-chart-for-kids', 'certificate-maker-for-kids', 'first-day-of-school-sign', 'name-tags-printable', 'classroom-labels-printable', 'word-search-maker'];
        $items = array_values(array_filter(self::sets(), fn ($it) => $it['maker'] && $it['key'] !== 'seating-chart-maker' && $it['key'] !== 'bingo-card-generator'));
        usort($items, fn ($a, $b) => (array_search($a['key'], $first, true) === false ? 99 : array_search($a['key'], $first, true)) <=> (array_search($b['key'], $first, true) === false ? 99 : array_search($b['key'], $first, true)));

        return $items;
    }

    /** "For teachers, daycare and preschool": the forms first, then the classroom makers. */
    public static function forTeachers(): array
    {
        $items = array_values(array_filter(self::sets(), fn ($it) => $it['teacher']));
        usort($items, fn ($a, $b) => ($a['source'] === 'forms' ? 0 : 1) <=> ($b['source'] === 'forms' ? 0 : 1));

        return $items;
    }

    /**
     * The site's Bengali pages for children, which stay where they are and are only linked: [name, what it is, address].
     * Two of them live in the database (the children's section and the alphabet page), so each is listed only if it is there.
     */
    public static function bengaliLinks(): array
    {
        $out = [];
        try {
            if (\App\Models\Section::where('slug', \App\Models\Section::KIDS)->exists()) {
                $out[] = ['ছোটদের হাতপাখা', 'Stories and rhymes for children, in Bengali', Url::to('/category/'.\App\Models\Section::KIDS)];
            }
            if (\App\Models\Page::published()->where('slug', 'bornomala')->exists()) {
                $out[] = ['বর্ণমালা', 'The Bengali alphabet page for small children', Url::to('/bornomala')];
            }
        } catch (\Throwable) {
            // no database: leave them out
        }
        if (self::live(FamilyPack::url())) {
            $out[] = ['পরিবার', 'A weekly pack for a family: a lesson, a poem and a story', FamilyPack::url()];
        }

        return $out;
    }

    /** The words the filter box matches for an item (lower case). */
    public static function findWords(array $it, string $more = ''): string
    {
        $ages = $it['from'] === null ? 'teacher teachers daycare classroom' : 'age '.implode(' ', range($it['from'], min($it['to'], 12)));

        return mb_strtolower(trim($it['title'].' '.$it['blurb'].' '.implode(' ', $it['skills']).' '.implode(' ', $it['acts']).' '.$ages.' '.$more));
    }
}
