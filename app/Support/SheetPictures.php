<?php

namespace App\Support;

/**
 * Pictures of the sheets a printable page draws in the reader's browser (D527, owner, 2026-12-27: "We need to rank high
 * for script drawn sheets too. The pages need to rank high"). A page about addition worksheets showed a search engine
 * one picture, or none. scripts/make-sheet-pictures.cjs opens each page, goes through its kinds of sheet and saves
 * each as it prints; resources/sheets.json holds the label of each, in the page's own words. The pictures are shown in
 * the page's reading part (partials/kids-preview, packs/show) and named in the image sitemap.
 */
final class SheetPictures
{
    public const DIR = 'images/kids/sheets';

    /** How many kinds of sheet a page shows; the one-letter and one-number pages, which are many, show fewer. */
    public const MAX = 6;

    public const MAX_ONE = 3;

    /** The puzzle makers that draw their sheets (the packs and the kids' families are read from their own classes). */
    private const PUZZLES = ['printable-mazes', 'color-by-number', 'word-scramble-maker'];

    /** Pages whose first choice is not a kind of sheet (a caption, a number of blank rows): the page's arrows are followed. */
    private const ARROWS = ['republic-day-drawing', 'independence-day-drawing', 'pre-writing-worksheets'];

    /** Pages whose choices all look alike (which day a week starts on, how many rows): their one sheet picture is enough. */
    private const ALIKE = ['chore-chart-printable', 'behavior-chart-printable', 'weekly-planner-for-kids', 'study-timetable-printable', 'attendance-sheet-printable', 'daycare-sign-in-sheet', 'report-card-remarks'];

    /** Labels in full words, where the page's own choice is only a number or a letter pattern: page => labels in order. */
    private const NAMES = [
        'addition-worksheets' => ['Addition within 5', 'Addition within 10', 'Addition within 20', 'Addition within 100'],
        'subtraction-worksheets' => ['Subtraction within 5', 'Subtraction within 10', 'Subtraction within 20', 'Subtraction within 100'],
        'skip-counting-worksheets' => ['Skip counting by 2s', 'Skip counting by 5s', 'Skip counting by 10s', 'Mixed skip counting'],
        'multiplication-chart' => ['Multiplication chart 1 to 10', 'Multiplication chart 1 to 12', 'Multiplication chart 1 to 20'],
        'visual-schedule-cards' => ['6 large cards on a page', '8 cards on a page', '12 small cards on a page'],
        'alphabet-tracing-worksheets' => ['Capital and small letters', 'Capital letters', 'Small letters'],
        'number-tracing-worksheets' => ['Numbers 1 to 10', 'Numbers 11 to 20', 'Numbers 1 to 20'],
        'daily-routine-chart-for-kids' => ['Morning routine', 'After-school routine', 'Bedtime routine', 'All three on one chart'],
        'dot-to-dot-printables' => ['All the pictures', 'Easy dot to dot', 'Medium dot to dot', 'Hard dot to dot'],
        'printable-mazes' => ['Easy maze', 'Medium maze', 'Hard maze'],
        'daycare-daily-report-template' => ['Infant daily report', 'Toddler daily report', 'Preschool daily report'],
    ];

    private static ?array $labels = null;

    /** What the script makes: page => ['max' => n], or for a pack ['sheets' => [key => label]]. */
    public static function plan(): array
    {
        $out = [];
        foreach (ActivityPacks::slugs() as $slug) {
            $out[$slug] = ['sheets' => array_map(fn ($s) => $s[0], ActivityPacks::SHEETS)];
            if (empty(ActivityPacks::load($slug)['picture'])) {
                unset($out[$slug]['sheets']['color']);
            }
        }
        foreach ([ChartMakers::class, KidsLearning::class, KidsPlay::class, DotsAndDays::class, TracingSheets::class] as $class) {
            foreach ($class::pages() as $p) {
                if (! in_array($p['slug'], self::ALIKE, true)) {
                    $one = (bool) preg_match('/^(letter-[a-z]-tracing|number-\d+)-worksheet$/', $p['slug']);
                    $out[$p['slug']] = ['max' => $one ? self::MAX_ONE : self::MAX, 'arrows' => $one || in_array($p['slug'], self::ARROWS, true), 'names' => self::NAMES[$p['slug']] ?? null];
                }
            }
        }
        foreach (self::PUZZLES as $slug) {
            $out[$slug] = ['max' => self::MAX, 'arrows' => false, 'names' => self::NAMES[$slug] ?? null];
        }

        return $out;
    }

    /** The pictures of a page: key => [address, width, height, label]. Only files that are there. */
    public static function for(string $slug): array
    {
        self::$labels ??= is_file($f = resource_path('sheets.json')) ? (array) json_decode((string) file_get_contents($f), true) : [];
        $out = [];
        foreach ((array) (self::$labels[$slug] ?? []) as $key => $label) {
            $file = self::DIR.'/'.$slug.'-'.$key.'.png';
            $size = is_file(public_path($file)) ? getimagesize(public_path($file)) : false;
            if ($size) {
                $out[$key] = [asset($file), $size[0], $size[1], (string) $label];
            }
        }

        return $out;
    }

    /** For the image sitemap: the addresses of a page's pictures. @return list<string> */
    public static function urls(string $loc): array
    {
        return array_values(array_column(self::for(trim((string) parse_url($loc, PHP_URL_PATH), '/')), 0));
    }
}
