<?php

namespace App\Support;

/**
 * The print-and-play pages for children, in English (D483): nine kinds of sheet that are drawn by code and state no
 * fact of ours: dice mats, a one-sheet mini-book, clip cards, dot marker pages, report frames a child fills in,
 * I-spy count-and-graph sheets, a paper fortune teller, mystery pictures on a hundred chart and a board game.
 * They work like the maths sheets (App\Support\KidsLearning) and share their view (learn-sheets/show) and page script
 * (resources/js/tools/learn-page.js, family "play"): a sheet is made from a seed in the reader's browser (rules:
 * resources/js/tools/kids-play.js, checked by tests/js/kids-play.check.mjs; drawing: kids-play-sheets.js).
 * A page's own words and controls are in resources/play/{slug}.php; no paragraph is shared between pages (D432).
 */
final class KidsPlay
{
    /** The pages: address => the builder that draws it (kids-play-sheets.js BUILDERS). */
    public const PAGES = [
        'roll-and-cover-printables' => 'roll',
        'printable-mini-book-template' => 'mini',
        'count-and-clip-cards' => 'clip',
        'dot-marker-printables' => 'dots',
        'animal-report-template' => 'report',
        'i-spy-printables' => 'spy',
        'cootie-catcher-template' => 'teller',
        'hundred-chart-mystery-pictures' => 'mystery',
        'printable-board-games' => 'board',
    ];

    public const GROUP = 'Games and things to make';

    /** Small line drawings for a list of these pages: markup inside a 100 x 100 box, drawn as a navy outline. */
    public const THUMBS = [
        'die' => '<rect x="16" y="16" width="68" height="68" rx="12"/><circle cx="34" cy="34" r="4"/><circle cx="66" cy="34" r="4"/><circle cx="50" cy="50" r="4"/><circle cx="34" cy="66" r="4"/><circle cx="66" cy="66" r="4"/>',
        'book' => '<path d="M50 24v60M50 24C40 16 24 16 12 20v60c12-4 28-4 38 4M50 24c10-8 26-8 38-4v60c-12-4-28-4-38 4"/><path d="M22 36h18M22 50h18M60 36h18M60 50h18"/>',
        'clip' => '<rect x="12" y="14" width="76" height="60" rx="6"/><circle cx="34" cy="36" r="7"/><circle cx="56" cy="36" r="7"/><path d="M22 60h14M43 60h14M64 60h14M50 66v24M44 90h12"/>',
        'dab' => '<circle cx="50" cy="16" r="9"/><circle cx="36" cy="40" r="9"/><circle cx="64" cy="40" r="9"/><circle cx="24" cy="66" r="9"/><circle cx="76" cy="66" r="9"/><circle cx="50" cy="58" r="9"/>',
        'report' => '<rect x="18" y="10" width="64" height="80"/><rect x="28" y="20" width="44" height="28"/><path d="M28 60h44M28 70h44M28 80h28"/>',
        'spy' => '<circle cx="42" cy="42" r="26"/><path d="M61 61l25 25M32 42h20M42 32v20"/>',
        'teller' => '<rect x="12" y="12" width="76" height="76"/><path d="M50 12l38 38-38 38-38-38zM12 12l76 76M88 12L12 88"/>',
        'mystery' => '<rect x="12" y="12" width="76" height="76"/><path d="M31 12v76M50 12v76M69 12v76M12 31h76M12 50h76M12 69h76"/><path d="M33 33h15v15H33zM52 33h15v15H52zM33 52h34v15H33z" fill="currentColor" stroke="none"/>',
        'board' => '<path d="M12 22h76v20H12zM68 42h20v18H68zM12 60h76v20H12z"/><path d="M31 22v20M50 22v20M69 22v20M31 60v20M50 60v20M69 60v20"/>',
    ];

    /** Every address. */
    public static function slugs(): array
    {
        return array_keys(self::PAGES);
    }

    /** Every top-level address these pages own, so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return self::slugs();
    }

    /** The page script's family: one for all nine. */
    public static function family(string $slug): string
    {
        return 'play';
    }

    /** The builder in the page script that draws this page's sheets. */
    public static function kind(string $slug): string
    {
        return self::PAGES[$slug];
    }

    public static function url(string $slug): string
    {
        return Url::to('/'.$slug);
    }

    /** A page's own words and controls (resources/play/{slug}.php), with its address. */
    public static function load(string $slug): array
    {
        return ['slug' => $slug] + require resource_path('play/'.$slug.'.php');
    }

    /** These pages have no pack of the printables list. */
    public static function packFor(string $slug): ?string
    {
        return null;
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
     * The mystery pictures (resources/play/pictures.php): id => ['title' ("Heart"), 'name' ("a heart"), 'rows' (ten
     * rows of ten letters: a color each, "." stays white)]. The colors are kids-play.js PIC_COLORS.
     */
    public static function pictures(): array
    {
        return require resource_path('play/pictures.php');
    }

    /**
     * The catalogue, for the children's landing page, the hubs and the page pictures: one entry per page.
     *
     * @return array<int, array{slug: string, url: string, title: string, blurb: string, group: string, family: string, ages: string, country: string, thumb: string, svg: string, skills: list<string>, acts: list<string>, math: bool}>
     */
    public static function pages(): array
    {
        return array_map(function (string $slug) {
            $p = self::load($slug);

            return [
                'slug' => $slug, 'url' => self::url($slug), 'title' => $p['short'], 'blurb' => $p['blurb'], 'group' => self::GROUP, 'family' => 'play',
                'ages' => $p['ages'], 'country' => $p['country'], 'thumb' => $p['thumb'], 'svg' => self::thumb($p['thumb']),
                'skills' => $p['skills'], 'acts' => $p['acts'] ?? [], 'math' => $p['math'] ?? false,
            ];
        }, self::slugs());
    }

    /**
     * What the page script needs beside the controls: the thirteen code-drawn shapes of the activity packs (every page
     * draws with them) and, for the mystery pictures, the pictures. Nothing from a reader.
     */
    public static function forScript(array $p): array
    {
        return ($p['script'] ?? []) + ['shapes' => ActivityPacks::SHAPES, 'nothing' => 'Nothing to print yet.']
            + (self::PAGES[$p['slug']] === 'mystery' ? ['pictures' => self::pictures()] : []);
    }
}
