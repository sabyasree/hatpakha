<?php

namespace App\Support;

/**
 * D393: study pages for poems and short stories taught in American schools, all published before 1931 and so in the
 * public domain in the USA. Each page's words are in resources/classics/{slug}.php (the shape is documented in
 * self::load()). The text is copied from a named public-domain source; tests/Feature/ClassicsTest.php checks every text
 * against tests/fixtures/classics/{slug}.txt letter for letter, and every quoted line against the text.
 *
 * One change to the texts: a racial slur in To Build a Fire is shown as [slur], in the text and its fixture, with a note.
 *
 * Commentary rules, as for Gitanjali: only what is in the text, or a well-known fact about it. Nothing invented.
 */
final class Classics
{
    /** When the pages' words last changed (the sitemap's lastmod; never the clock). */
    public const VERSION = '2026-12-06';

    /** address => [title, author, year first published, 'poem' | 'story'] */
    public const LIST = [
        'the-road-not-taken-analysis' => ['The Road Not Taken', 'Robert Frost', 1916, 'poem'],
        'stopping-by-woods-analysis' => ['Stopping by Woods on a Snowy Evening', 'Robert Frost', 1923, 'poem'],
        'nothing-gold-can-stay-analysis' => ['Nothing Gold Can Stay', 'Robert Frost', 1923, 'poem'],
        'the-raven-analysis' => ['The Raven', 'Edgar Allan Poe', 1845, 'poem'],
        'annabel-lee-analysis' => ['Annabel Lee', 'Edgar Allan Poe', 1849, 'poem'],
        'the-tell-tale-heart-analysis' => ['The Tell-Tale Heart', 'Edgar Allan Poe', 1843, 'story'],
        'the-story-of-an-hour-analysis' => ['The Story of an Hour', 'Kate Chopin', 1894, 'story'],
        'the-gift-of-the-magi-analysis' => ['The Gift of the Magi', 'O. Henry', 1905, 'story'],
        'to-build-a-fire-analysis' => ['To Build a Fire', 'Jack London', 1908, 'story'],
        'the-most-dangerous-game-analysis' => ['The Most Dangerous Game', 'Richard Connell', 1924, 'story'],
    ];

    /** The pages that are written (a data file exists), in list order. */
    public static function slugs(): array
    {
        return array_values(array_filter(array_keys(self::LIST), fn ($s) => is_file(self::file($s))));
    }

    public static function file(string $slug): string
    {
        return resource_path('classics/'.$slug.'.php');
    }

    /**
     * One page's words:
     *  text      the full text, stanzas (poem) or paragraphs (story) separated by a blank line, exactly as the source
     *  source    where the text was copied from, e.g. 'Project Gutenberg eBook #1064'
     *  about     one paragraph: what it is, who wrote it, when
     *  summary   list of paragraphs
     *  lines     list of [quoted line or passage, its meaning] (each quote is in the text)
     *  characters list of [name, who they are] (stories; may be empty for poems)
     *  themes    list of [theme, explanation]
     *  devices   list of [device, example and explanation]
     *  qa        list of [question, answer] (the page's FAQPage data, word for word)
     *  quiz      list of [question, [four choices], index of the right choice, why]
     */
    public static function load(string $slug): ?array
    {
        if (! isset(self::LIST[$slug]) || ! is_file(self::file($slug))) {
            return null;
        }
        [$title, $author, $year, $kind] = self::LIST[$slug];

        return ['slug' => $slug, 'title' => $title, 'author' => $author, 'year' => $year, 'kind' => $kind] + require self::file($slug);
    }

    /** The text in blocks (stanzas or paragraphs); a poem keeps its line breaks inside a stanza. */
    public static function blocks(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', str_replace("\r", '', $text)))));
    }

    public static function url(string $slug): string
    {
        return Url::to('/'.$slug);
    }
}
