<?php

namespace App\Support;

/**
 * Free printable activity packs in English, for parents and teachers in the USA (D393: direct addresses; D457: for every
 * US reader). One page per occasion (/valentines-day-activities/), each a set of black-and-white sheets a child does
 * with a pencil and crayons: a word search, a maze, a color by number, a secret code, a word scramble, "how many words"
 * and big letters to color. Every sheet is drawn in the reader's browser (resources/js/tools/pack-page.js), so nothing is
 * a stored picture and "New puzzles" makes a fresh set. A pack's own words live in resources/packs/{slug}.php: its word
 * lists, messages, picture, guide and questions. No paragraph is shared between packs (D432).
 */
final class ActivityPacks
{
    public const HUB = 'printable-activities';

    /** The packs by time of year, in the order of the school year's calendar: group => [slug, ...]. */
    public const SEASONS = [
        'Winter' => ['winter-activities', '100th-day-of-school-activities', 'valentines-day-activities'],
        'Spring' => ['st-patricks-day-activities', 'spring-activities', 'easter-activities', 'earth-day-activities', 'mothers-day-activities', 'end-of-school-year-activities'],
        'Summer' => ['summer-activities', 'fourth-of-july-activities', 'back-to-school-activities'],
        'Fall' => ['fall-activities', 'halloween-activities', 'thanksgiving-activities'],
        'December' => ['christmas-activities'],
    ];

    /** The sheets of a pack, in the order they print: key => [name on the page, what it is]. */
    public const SHEETS = [
        'wordsearch' => ['Word search', 'the occasion\'s words hidden in a grid, with a word bank'],
        'maze' => ['Maze', 'one way through, from the top to the bottom'],
        'color' => ['Color by number', 'a picture that appears as the squares are colored'],
        'code' => ['Crack the code', 'a short message written in signs, with the key at the top'],
        'scramble' => ['Word scramble', 'mixed-up words to put right'],
        'makewords' => ['How many words?', 'small words made from the letters of a long one'],
        'letters' => ['Letters to color', 'a greeting in big hollow letters with a border'],
    ];

    /**
     * The small shapes drawn by code (the mark at a maze's start and finish, the border of the coloring page, the hub's
     * tiles): path data in a 100 x 100 box, drawn as a black outline. Simple things only; no people, animals or characters.
     */
    public const SHAPES = [
        'heart' => 'M50 88 C20 64 8 47 8 31 C8 17 19 8 30 8 C39 8 46 13 50 22 C54 13 61 8 70 8 C81 8 92 17 92 31 C92 47 80 64 50 88 Z',
        'star' => 'M50 6 L61.2 36.6 L93.7 37.8 L68.1 57.9 L77 89.2 L50 71 L23 89.2 L31.9 57.9 L6.3 37.8 L38.8 36.6 Z',
        'leaf' => 'M50 6 C82 26 86 60 50 86 C14 60 18 26 50 6 Z M50 24 L50 97 M50 44 L64 34 M50 44 L36 34 M50 62 L66 50 M50 62 L34 50',
        'egg' => 'M50 6 C72 6 88 40 88 60 C88 80 72 94 50 94 C28 94 12 80 12 60 C12 40 28 6 50 6 Z M15 44 L27 36 L39 44 L50 36 L61 44 L73 36 L85 44 M12 64 L25 72 L38 64 L50 72 L62 64 L75 72 L88 64',
        'shamrock' => 'M50 54 C34 46 24 34 30 22 C35 12 46 14 50 24 C54 14 65 12 70 22 C76 34 66 46 50 54 Z M50 54 C64.9 44.1 80.3 41.5 87.7 52.7 C93.9 62 86.6 70.5 76 69 C82.6 77.5 78.9 88 67.7 87.3 C54.3 86.5 48.9 71.9 50 54 Z M50 54 C51.1 71.9 45.7 86.5 32.3 87.3 C21.1 88 17.4 77.5 24 69 C13.4 70.5 6.1 62 12.3 52.7 C19.7 41.5 35.1 44.1 50 54 Z M50 62 C50 76 54 88 62 97',
        'flower' => 'M64 25 A14 14 0 1 1 36 25 A14 14 0 1 1 64 25 Z M87.8 42.3 A14 14 0 1 1 59.8 42.3 A14 14 0 1 1 87.8 42.3 Z M78.7 70.2 A14 14 0 1 1 50.7 70.2 A14 14 0 1 1 78.7 70.2 Z M49.3 70.2 A14 14 0 1 1 21.3 70.2 A14 14 0 1 1 49.3 70.2 Z M40.2 42.3 A14 14 0 1 1 12.2 42.3 A14 14 0 1 1 40.2 42.3 Z M61 50 A11 11 0 1 1 39 50 A11 11 0 1 1 61 50 Z',
        'tulip' => 'M28 14 L39 30 L50 10 L61 30 L72 14 L72 42 C72 62 28 62 28 42 Z M50 57 L50 96 M50 84 C40 84 30 76 28 64 C40 66 48 74 50 84 Z M50 84 C60 84 70 76 72 64 C60 66 52 74 50 84 Z',
        'sun' => 'M74 50 A24 24 0 1 1 26 50 A24 24 0 1 1 74 50 Z M81 50 L95 50 M71.9 71.9 L81.8 81.8 M50 81 L50 95 M28.1 71.9 L18.2 81.8 M19 50 L5 50 M28.1 28.1 L18.2 18.2 M50 19 L50 5 M71.9 28.1 L81.8 18.2',
        'pumpkin' => 'M50 30 C22 22 6 40 6 60 C6 80 24 94 50 90 C76 94 94 80 94 60 C94 40 78 22 50 30 Z M50 30 C36 40 36 80 50 90 M50 30 C64 40 64 80 50 90 M44 29 L42 12 L56 10 L56 29',
        'snowflake' => 'M50 50 L94 50 M78 50 L85.2 60.8 M78 50 L85.2 39.2 M50 50 L72 88.1 M64 74.2 L58.3 85.9 M64 74.2 L77 75.1 M50 50 L28 88.1 M36 74.2 L23 75.1 M36 74.2 L41.7 85.9 M50 50 L6 50 M22 50 L14.8 39.2 M22 50 L14.8 60.8 M50 50 L28 11.9 M36 25.8 L41.7 14.1 M36 25.8 L23 24.9 M50 50 L72 11.9 M64 25.8 L77 24.9 M64 25.8 L58.3 14.1',
        'apple' => 'M50 30 C40 20 14 22 12 50 C10 76 32 96 50 88 C68 96 90 76 88 50 C86 22 60 20 50 30 Z M50 30 C50 20 53 12 58 6 M54 20 C62 8 76 8 82 12 C76 22 64 24 54 20 Z',
        'tree' => 'M50 5 L72 34 L61 34 L80 60 L66 60 L88 88 L12 88 L34 60 L20 60 L39 34 L28 34 Z M43 88 L43 98 L57 98 L57 88',
        'acorn' => 'M18 46 C18 22 82 22 82 46 Z M24 46 C24 74 42 94 50 94 C58 94 76 74 76 46 M50 28 L50 12 L58 8',
    ];

    /** Every pack's address, in the order of SEASONS. */
    public static function slugs(): array
    {
        return array_merge(...array_values(self::SEASONS));
    }

    /** Every top-level address these pages own, so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return [self::HUB, ...self::slugs()];
    }

    public static function url(?string $slug = null): string
    {
        return Url::to('/'.($slug ?? self::HUB));
    }

    /** A pack's own words (resources/packs/{slug}.php), with its address. */
    public static function load(string $slug): array
    {
        return ['slug' => $slug] + require resource_path('packs/'.$slug.'.php');
    }

    /** A pack's share picture (1200 x 630, public/images/og/pack-{slug}.jpg, drawn by scripts/make-pins.cjs), or the English card. */
    public static function shareImage(string $slug): string
    {
        $file = 'images/og/pack-'.$slug.'.jpg';

        return asset(is_file(public_path($file)) ? $file : 'images/og/card-english.jpg');
    }

    /** For the sitemap: the hub and every pack. */
    public static function sitemapUrls(): array
    {
        return array_map(fn ($s) => self::url($s), self::reservedSlugs());
    }

    /** What the page script needs to draw a pack's sheets; nothing here comes from a reader. */
    public static function forScript(array $p): array
    {
        return [
            'name' => $p['name'],
            'shape' => self::SHAPES[$p['shape']],
            'shapeName' => $p['shape'],
            'words' => $p['words'],
            'scramble' => $p['scramble'],
            'make' => $p['make'],
            'messages' => $p['messages'],
            'greeting' => $p['greeting'],
            'picture' => $p['picture'],
        ];
    }
}
