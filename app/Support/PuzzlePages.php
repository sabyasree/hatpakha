<?php

namespace App\Support;

/**
 * The stand-alone puzzle pages in English, for parents and teachers in the USA: /printable-mazes/, /color-by-number/ and
 * /word-scramble-maker/. Each is one sheet of the activity packs (App\Support\ActivityPacks) as a tool of its own, drawn
 * in the reader's browser by the packs' own code (resources/js/tools/pack.js and pack-sheets.js; the page script is
 * puzzle-page.js). They are listed in Printables::LIST, so the hub, the sitemap and the reserved addresses know them; a
 * page's own words (title, lead, steps, guide, questions) are in resources/printables/{slug}.php. Nothing a reader types
 * on the scramble page is sent to the server.
 */
final class PuzzlePages
{
    public const MAZES = 'printable-mazes';

    public const COLOR = 'color-by-number';

    public const SCRAMBLE = 'word-scramble-maker';

    public const SLUGS = [self::MAZES, self::COLOR, self::SCRAMBLE];

    public static function url(string $slug): string
    {
        return Url::to('/'.$slug);
    }

    /**
     * Every color-by-number picture: the ones of resources/puzzles/pictures.php first, then each activity pack's own.
     * id => ['id', 'title' ("Butterfly"), 'name' ("a butterfly"), 'key', 'rows', 'pack' (the pack's address, or null)].
     */
    public static function pictures(): array
    {
        $out = [];
        foreach (require resource_path('puzzles/pictures.php') as $id => $pic) {
            $out[$id] = ['id' => $id, 'title' => self::title($pic['name']), 'pack' => null] + $pic;
        }
        foreach (ActivityPacks::slugs() as $slug) {
            $p = ActivityPacks::load($slug);
            if ($p['picture']) {
                $id = str_replace('-activities', '', $slug);
                $out[$id] = ['id' => $id, 'title' => self::title($p['picture']['name']), 'pack' => $slug] + $p['picture'];
            }
        }

        return $out;
    }

    /** "a decorated egg" → "Decorated egg" */
    private static function title(string $name): string
    {
        return ucfirst((string) preg_replace('/^(an?|the) /', '', $name));
    }

    /** The packs' own scramble words, for "start from a list" on the scramble page: [[pack name, [word, ...]], ...]. */
    public static function wordLists(): array
    {
        return array_map(function (string $slug) {
            $p = ActivityPacks::load($slug);

            return [$p['name'], $p['scramble']];
        }, ActivityPacks::slugs());
    }
}
