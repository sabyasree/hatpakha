<?php

namespace App\Support;

use App\Models\Author;
use App\Models\Post;
use App\Models\SocialPost;

/**
 * D401 (owner: "when share post to social, how to tag the authors? ... ok, build it"): a post about a piece names its
 * writers' own accounts, taken from the links they added to their profile. Instagram, X and Telegram take an
 * "@name" in the text; Facebook does not let an app tag a person, so the desk shows the writer's Facebook link to tag
 * by hand. Never for a children's piece, the desk's own byline, or a writer who switched it off.
 */
final class SocialTags
{
    /** Where each network's link lives in Author::links, the account pattern, and addresses that are not accounts. */
    private const NETS = [
        'instagram' => ['key' => 'instagram', 'url' => '~^https://(?:www\.)?instagram\.com/([A-Za-z0-9._]{1,30})/?(?:[?#].*)?$~i', 'not' => ['p', 'reel', 'reels', 'stories', 'explore', 'accounts', 'tv', 'direct']],
        'x' => ['key' => 'x', 'url' => '~^https://(?:www\.|mobile\.)?(?:x|twitter)\.com/([A-Za-z0-9_]{1,15})/?(?:[?#].*)?$~i', 'not' => ['home', 'i', 'intent', 'share', 'search', 'explore', 'hashtag', 'settings']],
        'telegram' => ['key' => 'telegram', 'url' => '~^https://(?:www\.)?(?:t\.me|telegram\.me)/([A-Za-z][A-Za-z0-9_]{4,31})/?(?:[?#].*)?$~i', 'not' => ['joinchat', 'share', 'addstickers', 'proxy']],
    ];

    /** The writers this post may tag: a live piece's own writers, at most three. @return list<Author> */
    public static function writers(SocialPost $s): array
    {
        $post = $s->subject;
        if (! $post instanceof Post || \App\Ai\Marketer::kids($post)) {
            return [];
        }

        return $post->authors->filter(fn (Author $a) => ! $a->is_desk && ! $a->social_tag_opt_out)->take(3)->values()->all();
    }

    /** The account name in a writer's link for this network, or null. */
    public static function handle(Author $a, string $net): ?string
    {
        $n = self::NETS[$net] ?? null;
        if (! $n) {
            return null;
        }
        $url = trim((string) (((array) $a->links)[$n['key']] ?? ''));
        if ($url === '' || ! preg_match($n['url'], $url, $m) || in_array(strtolower($m[1]), $n['not'], true)) {
            return null;
        }

        return $m[1];
    }

    /** "@one @two" for the network, or ''. */
    public static function line(SocialPost $s, string $net): string
    {
        $tags = [];
        foreach (self::writers($s) as $a) {
            if ($h = self::handle($a, $net)) {
                $tags['@'.strtolower($h)] = '@'.$h;
            }
        }

        return implode(' ', $tags);
    }

    /** The text with the writers' tags at the end (unless they are in it already), cut to $max letters with the tags kept. */
    public static function add(string $text, SocialPost $s, string $net, ?int $max = null): string
    {
        $line = implode(' ', array_filter(explode(' ', self::line($s, $net)), fn ($t) => $t !== '' && mb_stripos($text, $t) === false));
        if ($line === '') {
            return $max ? mb_substr($text, 0, $max) : $text;
        }
        if ($max && mb_strlen($text) + mb_strlen($line) + 2 > $max) {
            $text = rtrim(mb_substr($text, 0, max(0, $max - mb_strlen($line) - 3))).'…';
        }

        return rtrim($text)."\n\n".$line;
    }

    /** Writers to tag on Facebook by hand: [name, their Facebook link]. @return list<array{0: string, 1: string}> */
    public static function byHand(SocialPost $s): array
    {
        $out = [];
        foreach (self::writers($s) as $a) {
            $fb = trim((string) (((array) $a->links)['facebook'] ?? ''));
            if (preg_match('~^https://(www\.|m\.)?facebook\.com/~i', $fb)) {
                $out[] = [(string) ($a->display_name_bn ?: $a->display_name), $fb];
            }
        }

        return $out;
    }
}
