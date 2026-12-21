<?php

namespace App\Support;

/**
 * D455: the English page of a Bengali tool, at /{tool}/en/. People search "bijoy to unicode converter" or "bangla typing
 * test" in English letters; this page answers in English, with the same tool on it. Each entry is written from what the
 * tool really does (a faithful English telling of the tool's own Bengali steps and questions), never invented.
 */
final class ToolsEnglish
{
    /** The tools that have an English page, in the order of Tools::LIST. Each one's words are in resources/tools-en/{slug}.php. */
    public const SLUGS = [
        'bijoy-converter', 'bangla-typing', 'bangla-typing-test', 'bangla-text-on-photo', 'bangla-text-fixer',
        'bangla-number-to-words', 'bangla-word-counter', 'bangla-date-converter', 'bangla-handwriting-sheet',
        'bangla-age-calculator', 'unicode-to-bijoy', 'bangla-calendar-pdf', 'photo-signature-resizer',
        'land-measurement-converter', 'gpa-calculator', 'bangla-invitation-card',
    ];

    private static ?array $pages = null;

    /**
     * slug => ['method' => ToolsController method, 'title', 'description', 'h1', 'lead',
     *          'steps' => [[heading|null, [step, …]], …], 'faq' => [[question, answer], …]]
     */
    public static function pages(): array
    {
        if (self::$pages === null) {
            self::$pages = [];
            foreach (self::SLUGS as $slug) {
                self::$pages[$slug] = require resource_path('tools-en/'.$slug.'.php');
            }
        }

        return self::$pages;
    }

    public static function has(string $slug): bool
    {
        return in_array($slug, self::SLUGS, true);
    }

    /** The ToolsController method that draws this tool. */
    public static function method(string $slug): string
    {
        return self::pages()[$slug]['method'];
    }

    public static function url(string $slug): string
    {
        return Url::to('/'.$slug.'/en');
    }

    /** The variant ToolPage draws. */
    public static function variant(string $slug): array
    {
        $p = self::pages()[$slug];

        return ['url' => self::url($slug), 'lang' => 'en', 'alternates' => ['bn' => Tools::url($slug)]]
            + array_intersect_key($p, array_flip(['title', 'description', 'h1', 'lead', 'steps', 'faq', 'body']));
    }
}
