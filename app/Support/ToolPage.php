<?php

namespace App\Support;

/**
 * D455: one tool, several pages. A tool's own page is drawn by ToolsController; a second page of the same tool (its
 * English page, or a page for one occasion, one unit pair, one exam) sets the variant here and then calls the same
 * controller method, so the tool itself is never copied. Each variant has its own address, title, words and questions.
 *
 * Keys of a variant (only 'url', 'title', 'description' and 'h1' are required):
 *   url, title, description, h1, lead      the page's own address and words
 *   lang        'bn' (default) or 'en'
 *   alternates  language code => address of the same page in another language (hreflang)
 *   crumb       the last breadcrumb's name (a page under the tool); the English page of a tool has none
 *   steps, faq  as Tools::steps() and Tools::faq() give them; left out, the tool's own are used
 *   body        [[heading, [paragraph, …]], …]: the page's own text, shown before the steps
 *   preset      values the tool starts with (read by the tool's view; each view says which keys it knows)
 */
final class ToolPage
{
    public static ?array $now = null;

    /** Draws $slug's tool as the given variant. $method is the ToolsController method of that tool. */
    public static function draw(string $method, array $variant)
    {
        self::$now = $variant;
        try {
            return app()->call([app(\App\Http\Controllers\ToolsController::class), $method]);
        } finally {
            self::$now = null;
        }
    }

    public static function lang(): string
    {
        return (self::$now['lang'] ?? 'bn') === 'en' ? 'en' : 'bn';
    }
}
