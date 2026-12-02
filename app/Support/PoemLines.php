<?php

namespace App\Support;

/**
 * Presentation only (desktop reading, 2026-12): each line of a poem becomes `<span class="ln">`, so a long line that has
 * to wrap gets a hanging indent instead of looking like a new line. Runs on the sanitised body at output time; the
 * words, their order and every tag the writer used stay exactly as they were. A paragraph whose <br> sits inside
 * another tag (e.g. <em>a<br>b</em>) is left untouched rather than risk breaking it.
 */
class PoemLines
{
    private const VOID = ['br', 'hr', 'img', 'wbr', 'source', 'col', 'embed', 'input', 'meta', 'link', 'track', 'area', 'param'];

    public static function wrap(string $html): string
    {
        return preg_replace_callback('~(<p\b[^>]*>)(.*?)(</p>)~is', function ($m) {
            $inner = $m[2];
            if (trim(strip_tags($inner, '<img><picture><iframe>')) === '' || preg_match('~<(p|div|figure|picture|iframe|ul|ol|table|blockquote|h[1-6])\b~i', $inner)) {
                return $m[0];
            }
            $parts = preg_split('~<br\s*/?>~i', $inner);
            foreach ($parts as $part) {
                if (! self::balanced($part)) {
                    return $m[0];
                }
            }
            $empty = fn (string $part) => trim(str_replace(['&nbsp;', "\u{00A0}"], ' ', strip_tags($part, '<img><picture>'))) === '';
            while ($parts && $empty($parts[0])) {
                array_shift($parts);   // a <br> at the start or the end of a stanza draws no line
            }
            while ($parts && $empty(end($parts))) {
                array_pop($parts);
            }
            $lines = [];
            foreach ($parts as $part) {
                // an empty line between two lines (<br><br>) is the writer's own gap: it stays, as one empty line
                $lines[] = $empty($part) ? '<span class="ln ln-gap" aria-hidden="true"></span>' : '<span class="ln">'.trim($part).'</span>';
            }
            // The <br> stays between lines (hidden on screen by `.ln ~ br`), so text copies, the Markdown copy for
            // AI readers and anything without our CSS still see separate lines.
            $lines = implode('<br>', $lines);

            return $lines === '' ? $m[0] : $m[1].$lines.$m[3];
        }, $html) ?? $html;
    }

    private static function balanced(string $fragment): bool
    {
        preg_match_all('~<(/?)([a-zA-Z][a-zA-Z0-9]*)\b[^>]*?(/?)>~', $fragment, $tags, PREG_SET_ORDER);
        $stack = [];
        foreach ($tags as $t) {
            $name = strtolower($t[2]);
            if (in_array($name, self::VOID, true) || $t[3] === '/') {
                continue;
            }
            if ($t[1] === '') {
                $stack[] = $name;
            } elseif (array_pop($stack) !== $name) {
                return false;
            }
        }

        return $stack === [];
    }
}
