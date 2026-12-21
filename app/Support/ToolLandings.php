<?php

namespace App\Support;

/**
 * D455: pages under a tool for one narrow search each: an invitation card for one occasion, one pair of land units,
 * one exam's grade calculator. Each page has its own address, title, words and questions (D432: never the same page
 * under another name), and opens the same tool with that choice already made (ToolPage 'preset').
 *
 * families(): tool slug => ['method' => ToolsController method, 'pages' => [page slug => variant fields]]
 * A page's address is /{tool}/{page}/. The pages' words live in resources/tool-landings/{tool}.php (the land pages are
 * worked out there from App\Support\LandUnits, so no number is written twice).
 */
final class ToolLandings
{
    /** tool slug => its ToolsController method; the pages come from resources/tool-landings/{tool slug}.php */
    public const TOOLS = [
        'bangla-invitation-card' => 'invitation',
        'land-measurement-converter' => 'land',
        'gpa-calculator' => 'gpa',
    ];

    private static ?array $families = null;

    /** @return array<string, array{method: string, pages: array<string, array>}> */
    public static function families(): array
    {
        if (self::$families === null) {
            self::$families = [];
            foreach (self::TOOLS as $tool => $method) {
                self::$families[$tool] = ['method' => $method, 'pages' => require resource_path('tool-landings/'.$tool.'.php')];
            }
        }

        return self::$families;
    }

    /** @return array<string, array> page slug => variant fields ([] for a tool without pages) */
    public static function pages(string $tool): array
    {
        return self::families()[$tool]['pages'] ?? [];
    }

    public static function url(string $tool, string $page): string
    {
        return Url::to('/'.$tool.'/'.$page);
    }

    /** The variant ToolPage draws. */
    public static function variant(string $tool, string $page): array
    {
        return ['url' => self::url($tool, $page)] + self::pages($tool)[$page];
    }

    /**
     * The links under a tool: on its own page every page of the tool, on one of its pages the tool itself and the next
     * four pages (in the list's order, going round), so every page is linked from its neighbours.
     *
     * @return array<int, array{0: string, 1: string}> [name, address]
     */
    public static function links(string $tool, ?string $here = null): array
    {
        $pages = self::pages($tool);
        $slugs = array_keys($pages);
        if ($here !== null) {
            $at = array_search($here, $slugs, true);
            if ($at === false) {
                return [];
            }
            $slugs = array_slice(array_merge(array_slice($slugs, $at + 1), array_slice($slugs, 0, $at)), 0, 4);
        }

        return array_map(fn (string $s) => [$pages[$s]['crumb'], self::url($tool, $s)], $slugs);
    }

    /** The page slug of an address made by url(), or null. */
    public static function pageOf(string $tool, ?string $url): ?string
    {
        foreach (array_keys(self::pages($tool)) as $page) {
            if ($url === self::url($tool, $page)) {
                return $page;
            }
        }

        return null;
    }

    /**
     * A number as the land tool writes it (resources/js/tools/land.js fmt): up to four decimals, trailing zeros dropped,
     * Indian grouping (১,২৩,৪৫৬), Bengali digits.
     */
    public static function num(float|int $n, int $places = 4): string
    {
        [$i, $f] = array_pad(explode('.', rtrim(rtrim(number_format(round($n, $places), $places, '.', ''), '0'), '.')), 2, '');
        if (strlen($i) > 3) {
            $i = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($i, 0, -3)).','.substr($i, -3);
        }

        return Bn::num($i.($f !== '' ? '.'.$f : ''));
    }

    /** @return array<int, string> */
    public static function sitemapUrls(): array
    {
        $urls = [];
        foreach (self::families() as $tool => $family) {
            foreach (array_keys($family['pages']) as $page) {
                $urls[] = self::url($tool, $page);
            }
        }

        return $urls;
    }
}
