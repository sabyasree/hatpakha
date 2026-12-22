<?php

namespace App\Support;

/**
 * Printable maths worksheets and teachers' forms in English, for parents, teachers, daycares and preschools in the USA
 * and India (D393: direct addresses). Two families:
 *  - MATH: worksheet generators (/addition-worksheets/, /telling-time-worksheets/ …). A sheet is made from a seed in the
 *    reader's browser (rules: resources/js/tools/learn-math.js, checked by tests/js/learn.check.mjs; drawing:
 *    learn-sheets.js), so "New sheet" gives fresh numbers and the answer key always belongs to the sheet before it.
 *  - FORMS: black-and-white forms with headings and rows the adult can change (/daycare-daily-report-template/,
 *    /attendance-sheet-printable/ …; drawing: learn-forms.js). What is typed stays in the browser.
 * A page's own words (title, lead, controls, steps, guide, questions) are in resources/learn/{slug}.php; no paragraph
 * is shared between pages (D432). The page script is resources/js/tools/learn-page.js, the view learn-sheets/show.
 */
final class KidsLearning
{
    /** The maths pages: address => the builder that draws it (learn-sheets.js BUILDERS). */
    public const MATH = [
        'kindergarten-math-worksheets' => 'kinder',
        'counting-worksheets' => 'counting',
        'addition-worksheets' => 'arith',
        'subtraction-worksheets' => 'arith',
        'multiplication-chart' => 'tables',
        'tables-2-to-20' => 'tables',
        'number-names-worksheets' => 'names',
        'before-after-between-worksheets' => 'beforeAfter',
        'hundred-chart-printable' => 'hundred',
        'telling-time-worksheets' => 'clock',
        'skip-counting-worksheets' => 'skip',
        'shapes-worksheets' => 'shapes',
    ];

    /** The forms: address => the builder that draws it (learn-forms.js BUILDERS). */
    public const FORMS = [
        'daycare-daily-report-template' => 'dailyReport',
        'daycare-sign-in-sheet' => 'signIn',
        'attendance-sheet-printable' => 'attendance',
        'preschool-lesson-plan-template' => 'lessonPlan',
        'circle-time-calendar-printable' => 'circleTime',
        'classroom-job-chart' => 'jobChart',
        'visual-schedule-cards' => 'scheduleCards',
        'parent-teacher-meeting-form' => 'ptm',
        'school-daily-diary-format' => 'diary',
        'report-card-remarks' => 'comments',
        'weekly-newsletter-template-for-teachers' => 'newsletter',
    ];

    public const GROUPS = ['math' => 'Math worksheets', 'forms' => 'For teachers and daycares'];

    /**
     * Small line drawings for a list of these pages (the landing page, "more like this"): markup inside a 100 x 100
     * box, drawn as a navy outline. Digits, lines, grids and plain shapes only.
     */
    public const THUMBS = [
        'count' => '<circle cx="24" cy="34" r="10"/><circle cx="50" cy="34" r="10"/><circle cx="76" cy="34" r="10"/><circle cx="37" cy="66" r="10"/><circle cx="63" cy="66" r="10"/>',
        'tenframe' => '<rect x="10" y="30" width="80" height="40"/><path d="M26 30v40M42 30v40M58 30v40M74 30v40M10 50h80"/><circle cx="18" cy="40" r="4"/><circle cx="34" cy="40" r="4"/><circle cx="50" cy="40" r="4"/>',
        'plus' => '<path d="M50 22v56M22 50h56"/>',
        'minus' => '<path d="M22 50h56"/>',
        'times' => '<path d="M28 28l44 44M72 28L28 72"/>',
        'names' => '<path d="M14 30h20M14 50h20M14 70h20M46 30h40M46 50h40M46 70h28"/>',
        'between' => '<rect x="8" y="36" width="24" height="28"/><rect x="38" y="36" width="24" height="28" stroke-dasharray="5 4"/><rect x="68" y="36" width="24" height="28"/>',
        'grid' => '<rect x="12" y="12" width="76" height="76"/><path d="M31 12v76M50 12v76M69 12v76M12 31h76M12 50h76M12 69h76"/>',
        'clock' => '<circle cx="50" cy="50" r="38"/><path d="M50 50V24M50 50l18 10"/>',
        'line' => '<path d="M8 60h84M20 52v16M40 52v16M60 52v16M80 52v16M20 50q10-22 20 0M40 50q10-22 20 0M60 50q10-22 20 0"/>',
        'shapes' => '<circle cx="28" cy="30" r="16"/><rect x="56" y="14" width="30" height="30"/><path d="M50 56l28 32H22z"/>',
        'report' => '<rect x="20" y="10" width="60" height="80"/><path d="M30 26h40M30 42h40M30 58h40M30 74h24"/>',
        'signin' => '<rect x="10" y="18" width="80" height="64"/><path d="M10 34h80M10 50h80M10 66h80M46 18v64M68 18v64"/>',
        'attendance' => '<rect x="8" y="20" width="84" height="60"/><path d="M8 35h84M8 50h84M8 65h84M36 20v60M50 20v60M64 20v60M78 20v60"/>',
        'plan' => '<rect x="8" y="16" width="84" height="68"/><path d="M8 32h84M30 16v68M51 16v68M72 16v68M8 58h84"/>',
        'calendar' => '<rect x="12" y="18" width="76" height="68"/><path d="M12 34h76M31 34v52M50 34v52M69 34v52M12 51h76M12 68h76M30 10v14M70 10v14"/>',
        'jobs' => '<rect x="12" y="14" width="76" height="72"/><path d="M12 32h76M12 50h76M12 68h76M50 14v72"/>',
        'cards' => '<rect x="10" y="14" width="36" height="32"/><rect x="54" y="14" width="36" height="32"/><rect x="10" y="54" width="36" height="32"/><rect x="54" y="54" width="36" height="32"/>',
        'meeting' => '<rect x="18" y="10" width="64" height="80"/><path d="M28 26h44M28 40h44M28 54h44M28 76h16M56 76h16"/>',
        'diary' => '<rect x="20" y="10" width="60" height="80"/><path d="M20 28h60M44 28v44M20 42h60M20 56h60M20 72h60"/>',
        'comments' => '<rect x="14" y="20" width="10" height="10"/><rect x="14" y="45" width="10" height="10"/><rect x="14" y="70" width="10" height="10"/><path d="M34 25h52M34 50h52M34 75h36"/>',
        'news' => '<rect x="12" y="10" width="76" height="80"/><path d="M12 28h76M12 56h76M50 56v34M22 40h56"/>',
    ];

    /** Every address, the maths pages first. */
    public static function slugs(): array
    {
        return [...array_keys(self::MATH), ...array_keys(self::FORMS)];
    }

    /** Every top-level address these pages own, so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return self::slugs();
    }

    public static function family(string $slug): string
    {
        return isset(self::MATH[$slug]) ? 'math' : 'forms';
    }

    /** The builder in the page script that draws this page's sheets. */
    public static function kind(string $slug): string
    {
        return self::MATH[$slug] ?? self::FORMS[$slug];
    }

    public static function url(string $slug): string
    {
        return Url::to('/'.$slug);
    }

    /** A page's own words and controls (resources/learn/{slug}.php), with its address. */
    public static function load(string $slug): array
    {
        return ['slug' => $slug] + require resource_path('learn/'.$slug.'.php');
    }

    /** For the sitemap. */
    public static function sitemapUrls(): array
    {
        return array_map(fn ($s) => self::url($s), self::slugs());
    }

    /** A small drawing as a complete <svg> (static markup from THUMBS, nothing from a reader). */
    public static function thumb(string $name): string
    {
        return '<svg viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">'.(self::THUMBS[$name] ?? self::THUMBS['report']).'</svg>';
    }

    /**
     * The catalogue, for the children's landing page and the hubs: one entry per page with its address, a short title,
     * a one-line blurb, its group, the ages it suits ('4-6'; 'adults' for a form the adult fills in), the country it is
     * written for ('us', 'in' or 'both') and a small code-drawn picture.
     *
     * @return array<int, array{slug: string, url: string, title: string, blurb: string, group: string, family: string, ages: string, country: string, thumb: string, svg: string}>
     */
    public static function pages(): array
    {
        return array_map(function (string $slug) {
            $p = self::load($slug);

            return [
                'slug' => $slug, 'url' => self::url($slug), 'title' => $p['short'], 'blurb' => $p['blurb'],
                'group' => self::GROUPS[self::family($slug)], 'family' => self::family($slug),
                'ages' => $p['ages'], 'country' => $p['country'], 'thumb' => $p['thumb'], 'svg' => self::thumb($p['thumb']),
            ];
        }, self::slugs());
    }

    /** What the page script needs beside the controls (a page's fixed data, e.g. the remarks bank); nothing from a reader. */
    public static function forScript(array $p): array
    {
        return ($p['script'] ?? []) + ['nothing' => $p['nothing'] ?? 'Nothing to print yet.'];
    }
}
