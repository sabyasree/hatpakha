<?php

namespace App\Support;

use App\Seo\JsonLd;
use App\Seo\Seo;
use Carbon\CarbonImmutable;

/**
 * D488: the kids door for a visitor who arrives from a search (a US or Indian parent, a teacher, a daycare).
 * One place for the things every English printable, coloring and kids page says the same way:
 *  - where "Hatpakha" leads in the trail of an English printable page (root(): the English home, never the Bengali one);
 *  - the trust line under the intro and the page it links to (TRUST, TERMS: "About these printables");
 *  - the small facts under a sheet's intro (facts(): ages, grade, skill, paper), taken only from what the page's own
 *    catalogue entry says (App\Support\KidsHub); a fact that is not known is left out, never guessed;
 *  - the page's LearningResource data (built in App\Seo\JsonLd::printable, from the same facts);
 *  - the rows of the children's landing page that a searcher looks for: by skill, by season or holiday, for teachers
 *    and daycare; and the five tiles on top of the Bengali children's section.
 * Nothing here is stored and nothing is a new page except the terms page; every link is to a page that opens today.
 */
final class KidsDoor
{
    /** "About these printables": who makes them and how they may be used. English, indexable. */
    public const TERMS = '/about-these-printables';

    /** The line under the intro of every English printable, coloring and kids page. Every sentence is true of all of them. */
    public const TRUST = 'Free for home, classroom and daycare use, with your e-mail. Ads never print on the sheet. Made by Hatpakha, publishing since 2012.';

    /** The request attribute a controller sets through mark(); the tool head reads it. */
    public const MARK = 'hp.kids-door';

    /**
     * The usual US level and Indian class of a child of a whole-year age, as the section's own hubs place them
     * (KidsHub::HUBS: preschool 3-4, pre-K 4-5, kindergarten 5-6, first grade 6-7; nursery, LKG, UKG, class 1).
     */
    private const LEVEL_US = [2 => 'Toddler', 3 => 'Preschool', 4 => 'Pre-K', 5 => 'Kindergarten', 6 => 'Grade 1', 7 => 'Grade 2', 8 => 'Grade 3', 9 => 'Grade 4', 10 => 'Grade 5', 11 => 'Grade 6', 12 => 'Grade 7'];

    private const LEVEL_IN = [3 => 'Nursery', 4 => 'LKG', 5 => 'UKG', 6 => 'Class 1', 7 => 'Class 2', 8 => 'Class 3', 9 => 'Class 4', 10 => 'Class 5', 11 => 'Class 6', 12 => 'Class 7'];

    /** Printables that are not sheets for a child or a class (calculators, a photo tool, a game, study guides): no trust line about sheets. */
    public const NOT_SHEETS = ['high-school-gpa-calculator', 'college-gpa-calculator', 'final-grade-calculator', 'passport-photo-2x2', 'first-lines', 'classic-poems-and-stories'];

    public static function termsUrl(): string
    {
        return Url::to(self::TERMS);
    }

    /** The first step of an English printable page's trail: the English home page, which says in English what Hatpakha is. */
    public static function root(): array
    {
        return ['Hatpakha', EnglishMenu::englishHome()];
    }

    /** Is this an English printable, coloring or kids page (a controller marked it)? */
    public static function on(): bool
    {
        return request()->attributes->has(self::MARK);
    }

    /**
     * The six doors in English as an English printable, coloring or kids page lists them (the "All" sheet, the header's
     * "All of Hatpakha" panel, the band above the footer): Kids and Make & print first, and "Play" last under a name
     * that cannot be read as children's games (it leads to a book puzzle for grown-ups). Other pages: the list unchanged.
     * $doors: Doors::list('en') or DoorsMenu::english() (the same rows, with their links).
     */
    public static function doors(array $doors): array
    {
        if (! self::on()) {
            return $doors;
        }
        $by = array_column($doors, null, 'key');
        if (isset($by['play'])) {
            $by['play']['name'] = 'Word games & puzzles';
            $by['play']['line'] = 'For grown-ups: a daily book puzzle';
        }
        $out = [];
        foreach (['kids', 'make', 'read', 'write', 'learn', 'play'] as $key) {
            if (isset($by[$key])) {
                $out[] = $by[$key];
            }
        }

        return $out;
    }

    /** "Preschool to Grade 2" for ages 3 to 7; one name when both ends are the same; null for ages outside the table. */
    public static function levels(int $from, int $to, string $country = 'us'): ?string
    {
        $map = $country === 'in' ? self::LEVEL_IN : self::LEVEL_US;
        $from = max($from, array_key_first($map));
        $to = min($to, array_key_last($map));
        if ($from > $to) {
            return null;
        }

        return $from === $to ? $map[$from] : $map[$from].' to '.$map[$to];
    }

    /** Each level's own name, for structured data: ['Preschool', 'Pre-K', …]. */
    public static function levelList(int $from, int $to, string $country = 'us'): array
    {
        $map = $country === 'in' ? self::LEVEL_IN : self::LEVEL_US;

        return array_values(array_intersect_key($map, array_flip(range(max($from, array_key_first($map)), max(min($to, array_key_last($map)), max($from, array_key_first($map)))))));
    }

    /**
     * What is known about a sheet, from its catalogue entry (KidsHub::item) or from $own (a coloring picture's stored
     * age band): ['from', 'to', 'country', 'skills' => headings, 'adults' => bool, 'paper' => bool, 'pages' => int|null].
     * Null when the page has no entry and $own gives no ages: such a page shows the trust line only.
     */
    public static function known(?string $key, array $own = []): ?array
    {
        $it = $key !== null ? (collect(rescue(fn () => KidsHub::catalogue(), [], false))->firstWhere('key', $key)) : null;
        if (! $it && array_diff_key($own, array_flip(['type', 'name', 'teaches', 'image'])) === []) {
            return null;
        }
        $skills = array_values(array_filter(array_map(fn ($s) => KidsHub::SKILLS[$s] ?? null, $own['skills'] ?? $it['skills'] ?? [])));

        return [
            'from' => $own['from'] ?? $it['from'] ?? null,
            'to' => $own['to'] ?? $it['to'] ?? null,
            'country' => $own['country'] ?? $it['country'] ?? 'both',
            'skills' => $skills,
            'adults' => $own['adults'] ?? (($it['from'] ?? null) === null),
            'paper' => $own['paper'] ?? true,
            'pages' => $own['pages'] ?? null,
        ];
    }

    /** The facts strip under the intro: [[label, value], …], only what is known. */
    public static function facts(?array $k): array
    {
        if (! $k) {
            return [];
        }
        $out = [];
        if ($k['from'] !== null && $k['to'] !== null) {
            $out[] = ['Ages', $k['from'].'–'.$k['to']];
            $us = self::levels($k['from'], $k['to']);
            $in = self::levels($k['from'], $k['to'], 'in');
            if ($k['country'] === 'in' && $in) {
                $out[] = ['Class', $in];
            } elseif ($us) {
                $out[] = ['Grade', $us.($k['country'] === 'both' && $in ? ' (India: '.$in.')' : '')];
            }
        } elseif ($k['adults']) {
            $out[] = ['For', 'Teachers, daycare and preschool staff'];
        }
        if ($k['skills']) {
            $out[] = ['Skill', implode(', ', $k['skills'])];
        }
        if ($k['pages']) {
            $out[] = ['Pages', (string) $k['pages']];
        }
        if ($k['paper']) {
            $out[] = ['Paper', 'US Letter or A4'];
        }

        return $out;
    }

    /**
     * A controller calls this for an English printable, coloring or kids page, after it has built the page's Seo:
     * the page gets the trust line (and, for a sheet, the facts strip and its LearningResource data).
     * $kind: 'sheet' (a page that prints something for a child or a class) or 'hub' (a list of such pages).
     * $own: see known(); also 'type' (learningResourceType), 'teaches', 'image', 'name'.
     */
    public static function mark(Seo $seo, string $kind = 'hub', ?string $key = null, array $own = []): void
    {
        $known = $kind === 'sheet' ? self::known($key, $own) : null;
        request()->attributes->set(self::MARK, ['kind' => $kind, 'facts' => self::facts($known)]);
        if ($kind !== 'sheet' || $seo->noindex) {
            return;
        }
        // one LearningResource a page: ours replaces a plainer one the page may already carry
        $seo->jsonLd = array_values(array_filter($seo->jsonLd, fn ($n) => ! (is_array($n) && ($n['@type'] ?? null) === 'LearningResource' && str_ends_with((string) ($n['@id'] ?? ''), '#lesson'))));
        $seo->jsonLd[] = JsonLd::printable($own['name'] ?? $seo->title, (string) $seo->canonical, $seo->description, [
            'type' => $own['type'] ?? 'Worksheet',
            'ages' => $known && $known['from'] !== null ? [$known['from'], $known['to']] : null,
            'levels' => $known && $known['from'] !== null ? array_values(array_unique([
                ...($known['country'] === 'in' ? [] : self::levelList($known['from'], $known['to'])),
                ...($known['country'] === 'us' ? [] : self::levelList($known['from'], $known['to'], 'in')),
            ])) : [],
            'teaches' => $own['teaches'] ?? ($known && $known['skills'] ? implode(', ', $known['skills']) : null),
            'adults' => (bool) ($known['adults'] ?? false),
            'image' => $own['image'] ?? ($key !== null ? KidsPreviews::image($key) : null),
            'license' => self::termsUrl(),
        ]);
    }

    // ---------- the children's landing page: the rows a searcher looks for ----------

    /**
     * Seasons and holidays, in the order of the US school year from January: [name, [month, day] it falls on or is
     * mostly kept (movable days by their usual month), [[label, path (may carry a place on the page)], …]].
     * Every path is a page or a named part of a page that exists; one that does not open today is left out.
     */
    public const SEASONS = [
        ['Winter', [1, 15], [['Activity pack', '/winter-activities'], ['Bingo', '/winter-bingo'], ['I spy', '/i-spy-printables#winter-i-spy'], ['Snowflake roll and cover', '/roll-and-cover-printables#snowflake-roll-and-cover'], ['Snowflake counting cards', '/count-and-clip-cards#snowflake-count-and-clip-cards']]],
        ['100th day of school', [2, 1], [['Activity pack', '/100th-day-of-school-activities'], ['Bingo', '/100-days-of-school-bingo'], ['Hundred chart', '/hundred-chart-printable'], ['Mystery pictures on a hundred chart', '/hundred-chart-mystery-pictures']]],
        ['Valentine\'s Day', [2, 14], [['Activity pack', '/valentines-day-activities'], ['Bingo', '/valentines-bingo'], ['I spy', '/i-spy-printables#valentines-i-spy'], ['Heart roll and cover', '/roll-and-cover-printables#heart-roll-and-cover'], ['Heart counting cards', '/count-and-clip-cards#heart-count-and-clip-cards'], ['Heart dot marker page', '/dot-marker-printables#heart-dot-marker-page']]],
        ['Read Across America', [3, 2], [['Reading bingo', '/reading-bingo'], ['Bookmarks to print', '/bookmark-maker-printable'], ['A mini-book to fold', '/printable-mini-book-template'], ['Sight word bingo', '/sight-word-bingo']]],
        ['St. Patrick\'s Day', [3, 17], [['Activity pack', '/st-patricks-day-activities'], ['Bingo', '/st-patricks-day-bingo'], ['I spy', '/i-spy-printables#st-patricks-day-i-spy'], ['Shamrock roll and cover', '/roll-and-cover-printables#shamrock-roll-and-cover'], ['Shamrock counting cards', '/count-and-clip-cards#shamrock-count-and-clip-cards']]],
        ['Easter', [4, 1], [['Activity pack', '/easter-activities'], ['Bingo', '/easter-bingo'], ['I spy', '/i-spy-printables#easter-i-spy'], ['Egg roll and cover', '/roll-and-cover-printables#egg-roll-and-cover'], ['Egg counting cards', '/count-and-clip-cards#egg-count-and-clip-cards']]],
        ['Spring', [4, 10], [['Activity pack', '/spring-activities'], ['Bingo', '/spring-bingo'], ['I spy', '/i-spy-printables#spring-i-spy'], ['Flower roll and cover', '/roll-and-cover-printables#flower-roll-and-cover']]],
        ['Earth Day', [4, 22], [['Activity pack', '/earth-day-activities'], ['Bingo', '/earth-day-bingo'], ['Leaf roll and cover', '/roll-and-cover-printables#leaf-roll-and-cover']]],
        ['Mother\'s Day', [5, 10], [['Activity pack', '/mothers-day-activities'], ['Bingo', '/mothers-day-bingo'], ['Certificates', '/certificate-maker-for-kids']]],
        ['End of the school year', [5, 25], [['Activity pack', '/end-of-school-year-activities'], ['Graduation bingo', '/graduation-bingo'], ['Certificates', '/certificate-maker-for-kids']]],
        ['Summer', [6, 21], [['Activity pack', '/summer-activities'], ['Bingo', '/summer-bingo'], ['I spy', '/i-spy-printables#summer-i-spy'], ['Sun roll and cover', '/roll-and-cover-printables#sun-roll-and-cover']]],
        ['Fourth of July', [7, 4], [['Activity pack', '/fourth-of-july-activities'], ['Bingo', '/fourth-of-july-bingo'], ['Star roll and cover', '/roll-and-cover-printables#star-roll-and-cover']]],
        ['Back to school', [8, 20], [['Activity pack', '/back-to-school-activities'], ['Bingo', '/back-to-school-bingo'], ['First day of school sign', '/first-day-of-school-sign'], ['Name tags', '/name-tags-printable'], ['Apple counting cards', '/count-and-clip-cards#apple-count-and-clip-cards']]],
        ['Fall', [9, 22], [['Activity pack', '/fall-activities'], ['Bingo', '/fall-bingo'], ['I spy', '/i-spy-printables#fall-i-spy'], ['Apple roll and cover', '/roll-and-cover-printables#apple-roll-and-cover'], ['Leaf counting cards', '/count-and-clip-cards#leaf-count-and-clip-cards']]],
        ['Halloween', [10, 31], [['Activity pack', '/halloween-activities'], ['Bingo', '/halloween-bingo'], ['I spy', '/i-spy-printables#halloween-i-spy'], ['Pumpkin roll and cover', '/roll-and-cover-printables#pumpkin-roll-and-cover'], ['Pumpkin counting cards', '/count-and-clip-cards#pumpkin-count-and-clip-cards'], ['Pumpkin dot marker page', '/dot-marker-printables#pumpkin-dot-marker-page']]],
        ['Thanksgiving', [11, 25], [['Activity pack', '/thanksgiving-activities'], ['Bingo', '/thanksgiving-bingo'], ['Pumpkin counting cards', '/count-and-clip-cards#pumpkin-count-and-clip-cards']]],
        ['Christmas', [12, 25], [['Activity pack', '/christmas-activities'], ['Bingo', '/christmas-bingo'], ['I spy', '/i-spy-printables#christmas-i-spy'], ['Tree dot marker page', '/dot-marker-printables#tree-dot-marker-page']]],
    ];

    /**
     * The seasons with the links that open today, starting from the one that comes next after $day (on its own day
     * a season has passed: it goes to the end), so the row is in the order a teacher plans. A season with fewer than two links is left out.
     *
     * @return list<array{name: string, links: list<array{0: string, 1: string, 2: string}>}>
     */
    public static function seasons(\DateTimeInterface $day): array
    {
        $day = CarbonImmutable::instance($day)->startOfDay();
        $rows = [];
        foreach (self::SEASONS as [$name, [$m, $d], $links]) {
            $open = [];
            foreach ($links as [$label, $path]) {
                [$bare, $at] = [...explode('#', $path, 2), null];
                if (EnglishMenu::live($bare)) {
                    // D490: the third value is the link's full name, with the season in it where the short one is the
                    // same under every season ("Christmas bingo"): the words of the link itself, for search and a screen reader
                    $open[] = [$label, Url::to($bare).($at !== null ? '#'.$at : ''), in_array($label, ['Activity pack', 'Bingo', 'I spy'], true) ? $name.' '.($label === 'I spy' ? $label : lcfirst($label)) : $label];
                }
            }
            if (count($open) < 2) {
                continue;
            }
            $on = CarbonImmutable::create($day->year, $m, $d, 0, 0, 0, $day->timezone);
            $rows[] = ['name' => $name, 'links' => $open, 'in' => ($on->lte($day) ? $on->addYear() : $on)->diffInDays($day, true)];
        }
        usort($rows, fn ($a, $b) => $a['in'] <=> $b['in']);

        return array_map(fn ($r) => ['name' => $r['name'], 'links' => $r['links']], $rows);
    }

    /** "By skill": the skills that have cards on the landing page, each a link that sets the page's own filter. [[heading, address], …] */
    public static function skills(array $cards): array
    {
        $out = [];
        foreach (KidsHub::SKILLS as $key => $heading) {
            if (collect($cards)->contains(fn ($c) => in_array($key, $c['skills'] ?? [], true))) {
                $out[] = [$heading, KidsHub::url().'#skill='.$key];
            }
        }

        return $out;
    }

    /** "For teachers and daycare": the forms a daycare or a preschool room looks for by name, then the whole list. [[name, address], …] */
    public static function daycare(): array
    {
        $want = ['daycare-daily-report-template', 'daycare-sign-in-sheet', 'daycare-incident-report-form', 'attendance-sheet-printable', 'preschool-lesson-plan-template', 'visual-schedule-cards', 'circle-time-calendar-printable', 'classroom-job-chart'];
        $all = collect(rescue(fn () => KidsHub::catalogue(), [], false))->keyBy('key');
        $out = [];
        foreach ($want as $key) {
            if (isset($all[$key])) {
                $out[] = [$all[$key]['title'], $all[$key]['url']];
            }
        }
        if ($out && KidsHub::hub('teacher-printables')) {
            $out[] = ['All teacher printables', KidsHub::url('teacher-printables')];
        }

        return $out;
    }

    // ---------- the Bengali children's section: the door's own tiles ----------

    /**
     * The five tiles on top of /category/chhotoder/: [name, line, address, picture kind, is the page in English].
     * A tile whose page does not open today is left out; the first one leads to the list on the section's own page.
     */
    public static function tiles(string $sectionUrl): array
    {
        $tiles = [
            ['গল্প ও ছড়া', 'ছোটদের জন্য লেখা, বয়স ধরে', $sectionUrl.'#lekha', 'book', false],
            ['বাংলা শিখি', 'অক্ষর থেকে গল্প, ধাপে ধাপে', Url::to('/janun/learn-bengali'), 'letters', false],
            ['বর্ণমালা লেখার পাতা', 'অ আ ক খ বোলানোর পাতা, ছাপার জন্য', TracingSheets::url(TracingSheets::BENGALI_BN), 'trace', false],
            ['রং করার ছবি', 'ছাপার মতো ছবি (ইংরেজিতে)', ColoringPages::url(), 'color', true],
            ['ছাপার পাতা', 'লেখা, অঙ্ক, চার্ট (ইংরেজিতে)', KidsHub::url(), 'sheet', true],
        ];

        return array_values(array_filter($tiles, fn ($t) => str_contains($t[2], '#') || KidsHub::live($t[2])));
    }
}
