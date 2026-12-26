<?php

namespace App\Support;

use App\Models\Post;

/**
 * D520 (owner: "when share any thing, try to add hashtags. specially #hatpakha #hatpakhamagazine, and others as
 * required"): the one place that decides the hashtags a share carries. Always the two of the magazine, first; then at
 * most three that fit what is shared. Views ask line()/add()/whatsapp()/facebook()/telegram()/x(); scripts get the
 * line from the page (partials/share-tags: window.hpTag). Tags go into what is sent, never into the page's own text,
 * its address, its OG tags or its structured data.
 */
final class ShareTags
{
    /** Always there, always first. */
    public const BASE = ['#hatpakha', '#hatpakhamagazine'];

    /** How many more a share may carry. */
    public const MORE = 3;

    /** X counts a link as 23 letters whatever its length, and a post holds 280. */
    private const X_MAX = 280;

    private const X_LINK = 23;

    /** What fits each kind of thing. Bengali for the Bengali pages, English for the English ones. */
    private const KINDS = [
        'piece' => ['#বাংলাসাহিত্য'],
        'poem' => ['#কবিতা', '#বাংলাকবিতা', '#বাংলাসাহিত্য'],
        'story' => ['#গল্প', '#বাংলাগল্প', '#বাংলাসাহিত্য'],
        'serial' => ['#ধারাবাহিক', '#বাংলাগল্প', '#বাংলাসাহিত্য'],
        'piece-en' => ['#bengaliliterature'],
        'kolom' => ['#পাঠকেরকলম', '#বাংলাসাহিত্য'],
        'game' => ['#শব্দেরখেলা', '#বাংলা'],
        'riddle' => ['#ধাঁধা', '#বাংলা'],
        'quiz' => ['#কুইজ', '#বাংলাসাহিত্য'],
        'game-en' => ['#wordgames', '#puzzles'],
        'greeting' => ['#শুভেচ্ছা', '#বাংলা'],
        'printable' => ['#printables', '#kidsactivities'],
        'coloring' => ['#coloringpages', '#kidsactivities'],
        'learn' => ['#বাংলাশিখি', '#বাংলা'],
        'learn-en' => ['#learnbengali', '#bengali'],
        'tool' => ['#বাংলা'],
        'tool-en' => ['#freetools'],
        'certificate' => ['#হাতপাখা', '#শংসাপত্র', '#বাংলাসাহিত্য'],
        'writer' => ['#বাংলাসাহিত্য', '#লেখক'],
        'reader' => ['#বাংলাসাহিত্য', '#পাঠক'],
        'collection' => ['#সংকলন', '#বাংলাসাহিত্য'],
    ];

    /** One hashtag from a word or a name: letters, digits and "_" only, no spaces; null when nothing is left. */
    public static function tag(string $word): ?string
    {
        $t = (string) preg_replace('/[^\p{L}\p{M}\p{N}_]+/u', '', $word);

        return $t === '' || preg_match('/^[\p{N}_]+$/u', $t) ? null : '#'.$t;
    }

    /**
     * The tags for a kind of thing (a key of KINDS, or a piece), with any extra words the page adds.
     *
     * @param  list<string>  $extra  @return list<string>
     */
    public static function tags(Post|string|null $for = null, array $extra = []): array
    {
        $more = $for instanceof Post ? self::piece($for) : (self::KINDS[(string) $for] ?? []);
        $out = [];
        foreach ([...$extra, ...$more] as $word) {
            $t = self::tag((string) $word);
            $key = $t === null ? '' : mb_strtolower($t);
            if ($t !== null && ! isset($out[$key]) && ! in_array($key, self::BASE, true) && count($out) < self::MORE) {
                $out[$key] = $t;
            }
        }

        return [...self::BASE, ...array_values($out)];
    }

    /** "#hatpakha #hatpakhamagazine #…" */
    public static function line(Post|string|null $for = null, array $extra = []): string
    {
        return implode(' ', self::tags($for, $extra));
    }

    /** The text with its tags as the last line. Tags the text carries already are not said twice. */
    public static function add(string $text, Post|string|null $for = null, array $extra = []): string
    {
        $missing = self::missing($text, self::tags($for, $extra));
        $text = (string) preg_replace('/\s+$/u', '', $text);
        if (! $missing) {
            return $text;
        }

        return $text === '' ? implode(' ', $missing) : $text."\n\n".implode(' ', $missing);
    }

    public static function whatsapp(string $text, Post|string|null $for = null, array $extra = []): string
    {
        return 'https://wa.me/?text='.rawurlencode(self::add($text, $for, $extra));
    }

    /** Facebook's share window takes an address and one hashtag, nothing else. */
    public static function facebook(string $url): string
    {
        return 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url).'&hashtag='.rawurlencode(self::BASE[0]);
    }

    public static function telegram(string $url, string $text, Post|string|null $for = null, array $extra = []): string
    {
        return 'https://t.me/share/url?url='.rawurlencode($url).'&text='.rawurlencode(self::add($text, $for, $extra));
    }

    /** An X post: the words and the link whole, and as many tags (from the front) as still fit in 280. */
    public static function x(string $text, string $url, Post|string|null $for = null, array $extra = []): string
    {
        $fit = self::fitX($text, self::missing($text, self::tags($for, $extra)));

        return 'https://twitter.com/intent/tweet?text='.rawurlencode($text).'&url='.rawurlencode($url)
            .($fit ? '&hashtags='.rawurlencode(implode(',', array_map(fn (string $t) => mb_substr($t, 1), $fit))) : '');
    }

    /** @param  list<string>  $tags  @return list<string> the tags that fit beside the words and one link */
    public static function fitX(string $text, array $tags): array
    {
        $used = self::xLength($text) + 1 + self::X_LINK;
        $fit = [];
        foreach ($tags as $t) {
            $used += 1 + self::xLength($t);
            if ($used > self::X_MAX) {
                break;
            }
            $fit[] = $t;
        }

        return $fit;
    }

    /** X's own count: Latin, Bengali and the other scripts up to U+10FF count one, the rest (emoji, CJK) two. */
    public static function xLength(string $text): int
    {
        $n = 0;
        foreach (mb_str_split($text) as $ch) {
            $c = mb_ord($ch);
            $n += ($c <= 0x10FF || ($c >= 0x2000 && $c <= 0x200D) || ($c >= 0x2010 && $c <= 0x201F) || ($c >= 0x2032 && $c <= 0x2037)) ? 1 : 2;
        }

        return $n;
    }

    /**
     * The site's own posts (Facebook, Instagram, LinkedIn, the reel captions…): whatever was written or the AI gave,
     * the two tags are there, once. They join the post's own last line of tags when it has one.
     */
    public static function ensure(string $text, bool $beforeLink = false): string
    {
        $missing = self::missing($text, self::BASE);
        if (! $missing) {
            return $text;
        }
        // Facebook's stored text ends with its link on a line of its own (and sometimes a "…:" line before it), which
        // FacebookPage moves into the first comment: the tags go in front of that, never after the link
        if ($beforeLink && preg_match('~^(.*?)((?:\n[^\n]+:)?(?:[ \t]*\n)+https?://\S+)\s*$~us', $text, $m)) {
            return $m[1] === '' ? $text : self::ensure($m[1]).(str_starts_with($m[2], "\n\n") ? '' : "\n").$m[2];
        }
        if ($beforeLink && preg_match('~https?://\S+\s*$~u', $text)) {
            return $text;   // a link at the end of a sentence: left as it is; the tags are added when it is posted
        }
        $text = (string) preg_replace('/\s+$/u', '', $text);
        if ($text === '') {
            return implode(' ', $missing);
        }
        $at = mb_strrpos($text, "\n");
        $last = $at === false ? $text : mb_substr($text, $at + 1);
        if (preg_match('/^\s*#[^\s#]+(\s+#[^\s#]+)*\s*$/u', $last)) {
            return ($at === false ? '' : mb_substr($text, 0, $at + 1)).implode(' ', $missing).' '.ltrim($last, ' ');
        }

        return $text."\n\n".implode(' ', $missing);
    }

    /** The text without the magazine's two tags (before a text is cut to a network's length; ensure() puts them back). */
    public static function without(string $text): string
    {
        $base = implode('|', array_map(fn (string $t) => preg_quote($t, '/'), self::BASE));

        return (string) preg_replace('/\s+$/u', '', (string) preg_replace('/(?<![\p{L}\p{M}\p{N}_])(?:'.$base.')(?![\p{L}\p{M}\p{N}_])[ \t]*/iu', '', $text));
    }

    /** @param  list<string>  $tags  @return list<string> those the text does not carry yet (as whole tags) */
    private static function missing(string $text, array $tags): array
    {
        preg_match_all('/#[\p{L}\p{M}\p{N}_]+/u', mb_strtolower($text), $m);

        return array_values(array_filter($tags, fn (string $t) => ! in_array(mb_strtolower($t), $m[0], true)));
    }

    /** A piece: a serial episode, an English piece, or its section as one word. @return list<string> */
    private static function piece(Post $post): array
    {
        if ($post->language === 'en') {
            return self::KINDS['piece-en'];
        }
        if ($post->serial_id) {
            return self::KINDS['serial'];
        }
        $format = $post->section?->format;
        $name = (string) $post->section?->name_bn;
        $kind = match (true) {
            $post->section?->slug === 'short-stories' => 'story',
            $format === 'poem' && $name === 'কবিতা' => 'poem',
            default => 'piece',
        };
        // the section's own name as one word (ভ্রমণ, প্রবন্ধ, শের-ও-শায়েরি → শেরওশায়েরি), when it is Bengali
        $own = preg_match('/\p{Bengali}/u', $name) ? [$name] : [];

        return [...$own, ...self::KINDS[$kind]];
    }
}
