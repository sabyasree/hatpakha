<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * D436 (owner, 2026-12-16: "for every serial, to read more than 3 episodes, they need to login. Payment not required"):
 * the first three episodes of every serial are open to all; from the fourth a visitor who is not signed in gets the
 * opening and a box asking them to sign in (free). The text is cut here, on the server. Search crawlers proved by DNS
 * (SearchCrawler) get the whole text, and the page's structured data says the rest needs a sign-in (JsonLd::post).
 */
final class SerialGate
{
    /** Episodes 1 to FREE are open to everybody. */
    public const FREE = 3;

    /** The CSS class around the part only signed-in readers get (named in the structured data). */
    public const CSS = 'gated';

    /** The opening a guest reads: this many paragraphs, or fewer once it has this many words. */
    private const PARAGRAPHS = 3;

    private const WORDS = 150;

    /** An opening longer than this (one huge paragraph) is replaced by its first WORDS words. */
    private const TOO_LONG = 320;

    /** Is this piece an episode after the free ones? */
    public static function inRange(Post $post): bool
    {
        return (bool) $post->serial_id && (int) $post->episode_no > self::FREE;
    }

    /** Must this visitor sign in to read the whole episode? ($crawlers false: doors a search engine never needs, like the print sheet.) */
    public static function locked(Post $post, ?User $user, Request $request, bool $crawlers = true): bool
    {
        return self::inRange($post) && ! $user && ! ($crawlers && SearchCrawler::verified($request));
    }

    /** Where the sign-in pages send the reader afterwards: this episode (a path on this site). */
    public static function next(Post $post): string
    {
        return (string) parse_url($post->url(), PHP_URL_PATH);
    }

    /**
     * The sanitised body in two parts: the opening everybody gets and the rest. Cut only between top-level blocks, so
     * neither part can hold a broken tag; a body that cannot be cut safely gives a plain-text opening and keeps the
     * whole text in the second part. @return array{0: string, 1: string}
     */
    public static function split(string $html): array
    {
        $html = trim($html);
        $at = self::cutAt($html);
        if ($at !== null) {
            $opening = substr($html, 0, $at);
            if (self::words($opening) <= self::TOO_LONG) {
                return [$opening, substr($html, $at)];
            }
        }
        $words = preg_split('/\s+/u', trim(html_entity_decode(strip_tags(preg_replace('~<(br|/p|/div|/li|/h[1-6])\b[^>]*>~i', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')), -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) <= self::WORDS) {
            return [$html, ''];   // a very short episode: nothing to hold back
        }

        return ['<p>'.e(implode(' ', array_slice($words, 0, self::WORDS))).'…</p>', $html];
    }

    /** The byte offset just after the last top-level block of the opening; null when the tags do not add up. */
    private static function cutAt(string $html): ?int
    {
        preg_match_all('#<(/?)([a-zA-Z][a-zA-Z0-9]*)\b[^>]*?(/?)>#', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $void = ['br', 'hr', 'img', 'wbr', 'source', 'col', 'embed', 'input', 'meta', 'link', 'track', 'area', 'param'];
        $depth = 0;
        $start = 0;
        $blocks = 0;
        $cut = null;
        foreach ($tags as $t) {
            if (in_array(strtolower($t[2][0]), $void, true) || $t[3][0] === '/') {
                continue;
            }
            if ($t[1][0] === '') {
                $depth++;

                continue;
            }
            if (--$depth < 0) {
                return null;
            }
            if ($depth > 0) {
                continue;
            }
            $end = $t[0][1] + strlen($t[0][0]);
            if ($cut === null && self::words(substr($html, $start, $end - $start)) > 0) {
                $blocks++;
                if ($blocks >= self::PARAGRAPHS || self::words(substr($html, 0, $end)) >= self::WORDS) {
                    $cut = $end;
                }
            }
            $start = $end;
        }
        if ($depth !== 0 || $cut === null) {
            return null;
        }

        return trim(strip_tags(substr($html, $cut), '<img><iframe>')) === '' ? null : $cut;
    }

    private static function words(string $html): int
    {
        return count(preg_split('/\s+/u', trim(html_entity_decode(strip_tags(str_replace('>', '> ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')), -1, PREG_SPLIT_NO_EMPTY));
    }
}
