<?php

namespace App\Support;

/**
 * Printable makers in English for parents and teachers, in the USA and in India: reward, potty, routine, chore and
 * behavior charts, a weekly planner, a study time table, a certificate maker, a first-day-of-school sign, name tags,
 * classroom labels, school book labels and bookmarks. Each has its own root address and is a page with a tool: the adult
 * types a child's name and their own rows, picks a style and prints. The sheets are drawn in the reader's browser
 * (resources/js/tools/chart-page.js, chart-sheets.js; rules in chart-rules.js, checked by tests/js/chart.check.mjs);
 * there is no form, and nothing typed reaches the server. A page's own words (title, lead, fields, ready lists, guide,
 * questions) are in resources/chart/{slug}.php; no paragraph is shared between pages (D432).
 */
final class ChartMakers
{
    public const CHARTS = 'Charts and planners';

    public const NAMED = 'Certificates, signs and labels';

    /**
     * The pages: slug => what the page script draws (kind), a short name, one line, the group, the ages it suits, the
     * country it is worded for (us, in, both) and the small drawing of it (THUMBS).
     */
    public const PAGES = [
        'reward-chart-printable' => ['kind' => 'reward', 'title' => 'Reward chart', 'blurb' => 'Star chart, sticker chart, weekly, reading and classroom charts with a name and a goal.', 'group' => self::CHARTS, 'ages' => '3-8', 'country' => 'both', 'thumb' => 'stars'],
        'potty-training-chart-printable' => ['kind' => 'potty', 'title' => 'Potty training chart', 'blurb' => 'A weekly grid, a 20-step sticker path or a simple check-off chart, with the child\'s name.', 'group' => self::CHARTS, 'ages' => '2-4', 'country' => 'us', 'thumb' => 'grid'],
        'daily-routine-chart-for-kids' => ['kind' => 'routine', 'title' => 'Daily routine chart', 'blurb' => 'Morning, after-school and bedtime lists with a time column and a check box.', 'group' => self::CHARTS, 'ages' => '3-10', 'country' => 'both', 'thumb' => 'list'],
        'chore-chart-printable' => ['kind' => 'chore', 'title' => 'Chore chart', 'blurb' => 'Your own chores down the side, the days or the children\'s names across the top.', 'group' => self::CHARTS, 'ages' => '4-12', 'country' => 'us', 'thumb' => 'grid'],
        'behavior-chart-printable' => ['kind' => 'behavior', 'title' => 'Behavior chart', 'blurb' => 'Goals in positive words by day, or a teacher\'s version by class period.', 'group' => self::CHARTS, 'ages' => '4-10', 'country' => 'us', 'thumb' => 'grid'],
        'weekly-planner-for-kids' => ['kind' => 'planner', 'title' => 'Weekly planner for kids', 'blurb' => 'The week on one sideways page, with room to write and a short to-do list.', 'group' => self::CHARTS, 'ages' => '6-12', 'country' => 'both', 'thumb' => 'planner'],
        'study-timetable-printable' => ['kind' => 'timetable', 'title' => 'Study time table', 'blurb' => 'Days down, periods across: a class or home study time table with your subjects.', 'group' => self::CHARTS, 'ages' => '6-16', 'country' => 'in', 'thumb' => 'planner'],
        'certificate-maker-for-kids' => ['kind' => 'certificate', 'title' => 'Certificate maker', 'blurb' => 'An award, a child\'s name, a reason and a date inside one of four borders.', 'group' => self::NAMED, 'ages' => '3-12', 'country' => 'both', 'thumb' => 'certificate'],
        'first-day-of-school-sign' => ['kind' => 'sign', 'title' => 'First day of school sign', 'blurb' => 'First day, last day or both, for any grade or class, with name, date and school year.', 'group' => self::NAMED, 'ages' => '3-18', 'country' => 'both', 'thumb' => 'sign'],
        'name-tags-printable' => ['kind' => 'nametags', 'title' => 'Name tags', 'blurb' => 'Paste a list of names and print 8 or 10 tags to a page.', 'group' => self::NAMED, 'ages' => '3-10', 'country' => 'both', 'thumb' => 'tags'],
        'classroom-labels-printable' => ['kind' => 'labels', 'title' => 'Classroom labels', 'blurb' => 'Labels for cubbies, bins and shelves from your own list of words, in three sizes.', 'group' => self::NAMED, 'ages' => '3-10', 'country' => 'us', 'thumb' => 'labels'],
        'book-labels-for-school' => ['kind' => 'booklabels', 'title' => 'School book labels', 'blurb' => 'Notebook labels with name, class, section, roll number and subject.', 'group' => self::NAMED, 'ages' => '5-16', 'country' => 'in', 'thumb' => 'tags'],
        'bookmark-maker-printable' => ['kind' => 'bookmarks', 'title' => 'Bookmark maker', 'blurb' => 'Four bookmarks to a page, each with a name and a short line.', 'group' => self::NAMED, 'ages' => '5-12', 'country' => 'both', 'thumb' => 'bookmarks'],
    ];

    /** The small drawings: line art in a 40 x 30 box (grids, lines, stars and rectangles only). */
    public const THUMBS = [
        'stars' => 'M3 3h34v24H3z M12 9.2l1.2 2.5 2.7.4-2 1.9.5 2.7-2.4-1.3-2.4 1.3.5-2.7-2-1.9 2.7-.4z M20 9.2l1.2 2.5 2.7.4-2 1.9.5 2.7-2.4-1.3-2.4 1.3.5-2.7-2-1.9 2.7-.4z M28 9.2l1.2 2.5 2.7.4-2 1.9.5 2.7-2.4-1.3-2.4 1.3.5-2.7-2-1.9 2.7-.4z M8 22h24',
        'grid' => 'M3 3h34v24H3z M3 9h34 M3 15h34 M3 21h34 M14 3v24 M20 3v24 M26 3v24 M32 3v24',
        'list' => 'M3 3h34v24H3z M3 9h34 M3 15h34 M3 21h34 M10 3v24 M31 3v24 M13 12h13 M13 18h10 M13 24h14',
        'planner' => 'M2 4h36v22H2z M2 9h36 M9 4v22 M15 4v22 M21 4v22 M27 4v22 M33 4v22 M2 17h36',
        'certificate' => 'M2 4h36v22H2z M5 7h30v16H5z M12 11h16 M9 15h22 M9 20h7 M24 20h7 M20 19.5a1.6 1.6 0 1 0 .01 0',
        'sign' => 'M7 2h26v26H7z M12 8h16 M11 12h18 M10 13.5h20 M14 20h12 M14 24h12',
        'tags' => 'M3 3h16v11H3z M21 3h16v11H21z M3 16h16v11H3z M21 16h16v11H21z M7 9h8 M25 9h8 M7 22h8 M25 22h8',
        'labels' => 'M3 4h34v6H3z M3 12h34v6H3z M3 20h34v6H3z M10 7h20 M12 15h16 M9 23h22',
        'bookmarks' => 'M4 2h6v26H4z M13 2h6v26h-6z M22 2h6v26h-6z M31 2h6v26h-6z M7 6v0.1 M16 6v0.1 M25 6v0.1 M34 6v0.1 M7 11v11 M16 11v11 M25 11v11 M34 11v11',
    ];

    /** Every page's address, in the order above. */
    public static function slugs(): array
    {
        return array_keys(self::PAGES);
    }

    /** Every top-level address these pages own, so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return self::slugs();
    }

    public static function url(string $slug): string
    {
        return Url::to('/'.$slug);
    }

    /** For the sitemap: every page. */
    public static function sitemapUrls(): array
    {
        return array_map(fn ($s) => self::url($s), self::slugs());
    }

    /**
     * The catalogue, for the children's landing page and the hubs: one entry per page with slug, url, title (short),
     * blurb (one line), group, ages ("3-8"), country (us, in, both), thumb (the drawing's name) and svg (the drawing
     * itself: an <svg> of line art, to be styled by the page that shows it).
     */
    public static function pages(): array
    {
        $out = [];
        foreach (self::PAGES as $slug => $p) {
            $out[] = ['slug' => $slug, 'url' => self::url($slug)] + $p + ['svg' => self::thumb($p['thumb'])];
        }

        return $out;
    }

    /** A page's small drawing as an <svg> element (path data from THUMBS; no reader's words). */
    public static function thumb(string $name): string
    {
        return '<svg viewBox="0 0 40 30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.self::THUMBS[$name].'"/></svg>';
    }

    /** A page's own words and fields (resources/chart/{slug}.php), with its address and what PAGES says of it. */
    public static function load(string $slug): array
    {
        return ['slug' => $slug] + self::PAGES[$slug] + require resource_path('chart/'.$slug.'.php');
    }

    /** Every field of a page, flat: id => the field. */
    public static function fields(array $p): array
    {
        $out = [];
        foreach ($p['sections'] as $sec) {
            foreach ($sec['fields'] as $f) {
                if (isset($f['id'])) {
                    $out[$f['id']] = $f;
                }
            }
        }

        return $out;
    }

    /** What the page script needs: the kind of sheet and each field's starting value. Nothing here comes from a reader. */
    public static function forScript(array $p): array
    {
        $start = [];
        foreach (self::fields($p) as $id => $f) {
            $start[$id] = $f['value'] ?? ($f['type'] === 'switch' ? false : '');
        }

        return ['slug' => $p['slug'], 'kind' => $p['kind'], 'print' => $p['print'], 'noun' => $p['title'],
            'fields' => $start + ['paper' => $p['country'] === 'in' ? 'a4' : 'letter', 'accent' => 'black']];
    }
}
