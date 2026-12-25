<?php

namespace App\Seo;

use App\Support\Url;

/**
 * Everything a page needs in <head> (docs/SEO.md §2). Every controller builds one;
 * the layout renders it via <x-seo>. Defaults are safe (canonical = current URL).
 */
final class Seo
{
    public string $siteName = 'হাতপাখা · Hatpakha';

    public function __construct(
        public string $title,
        public string $description = '',
        public ?string $canonical = null,
        public bool $noindex = false,
        public ?string $image = null,
        public string $type = 'website',
        public string $lang = 'bn',
        /** @var array<int,array> */
        public array $jsonLd = [],
        public ?string $publishedAt = null,
        /** What social previews show as the title (defaults to the page title). */
        public ?string $shareTitle = null,
        public ?string $imageAlt = null,
        /** D359: the same page in other languages, language code => address (hreflang). */
        public array $alternates = [],
        /** D393: a page made for readers in the USA, and (D482) any page for English readers at large: English, og:locale en_US. */
        public bool $usa = false,
        /** D482: a Bengali tool page titled in both languages ("বাংলা · English"): over 60 characters the <title> keeps the Bengali part. */
        public bool $oneLanguage = false,
    ) {
        if ($this->usa) {
            $this->lang = 'en';
        }
        $this->canonical ??= Url::to(request()->getPathInfo());
        $this->description = self::cut(trim(preg_replace('/\s+/u', ' ', $this->description)), 155);
    }

    /**
     * At most $max characters, ending where a reader would stop (D482): at the last whole sentence that fits when it lies
     * in the second half, else at the last clause (comma, colon, dash), else at the last whole word, never on a dangling
     * "and", "or", "No" or "ও". Text that fits is returned as it is.
     */
    public static function cut(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $head = mb_substr($text, 0, $max + 1);
        // whole words only: back to the last space (the character after the limit may be that space)
        $space = mb_strrpos($head, ' ');
        $head = $space !== false && $space > $max / 2 ? mb_substr($head, 0, $space) : mb_substr($text, 0, $max);
        $half = intdiv($max, 2);

        // 1. the last sentence end (. ! ? ।, with a closing quote or bracket) that is followed by a space or the end
        if (preg_match_all('/[.!?।]["”’\')\]]*(?=\s|$)/u', $head, $m, PREG_OFFSET_CAPTURE)) {
            $last = end($m[0]);
            $end = mb_strlen(substr($head, 0, $last[1])) + mb_strlen($last[0]);
            if ($end > $half) {
                return mb_substr($head, 0, $end);
            }
        }
        // 2. the last clause: the words before a comma, semicolon, colon, middle dot or dash
        if (preg_match_all('/[,;:·—–](?=\s)|\s-(?=\s)/u', $head, $m, PREG_OFFSET_CAPTURE)) {
            $last = end($m[0]);
            $end = mb_strlen(substr($head, 0, $last[1]));
            if ($end > $half) {
                return \App\Support\Bn::rtrim(mb_substr($head, 0, $end), ' ,:;·—–-');
            }
        }
        // 3. whole words, without a connective left hanging at the end
        $out = \App\Support\Bn::rtrim($head, ' ,:;·—–-');
        while (preg_match('/^(.+)\s(?:and|or|the|a|an|of|to|in|on|for|with|by|at|from|no|not|is|are|as|that|your|our|ও|আর|এবং|বা|কিংবা|যে|না|এই|সেই|থেকে|দিয়ে|জন্য)$/iu', $out, $w) && mb_strlen($w[1]) > $half) {
            $out = \App\Support\Bn::rtrim($w[1], ' ,:;·—–-');
        }

        return $out;
    }

    /** The longest a <title> should be (docs/SEO.md §2). */
    public const TITLE_MAX = 60;

    /**
     * The <title>. The site's name follows the page's own words while the whole stays within 60 characters (D482);
     * the h1 and the share title are never changed here.
     * English pages (D393, D455, D482): the name is "Hatpakha"; over 60 it is left off, and a title that is still over 60
     * loses a closing ": Free Printable"-type tail. Bengali pages keep the name; a Bengali tool page ($oneLanguage)
     * whose title is over 60 and written in both languages ("বাংলা · English") keeps its Bengali part. Other Bengali
     * pages that put English words first on purpose (the calendar, festival and holiday pages) are left as written.
     */
    public function fullTitle(): string
    {
        $title = trim($this->title);

        if ($this->usa || $this->lang === 'en') {
            if (str_ends_with($title, ' | Hatpakha')) {   // D455: a page that adds the site's name itself is measured like the others
                $title = mb_substr($title, 0, -11);
            }
            if (str_contains($title, 'Hatpakha') || str_contains($title, 'হাতপাখা')) {   // the name is part of the page's own words
                return $title;
            }
            if (mb_strlen($title) > self::TITLE_MAX) {
                $short = preg_replace('/(?:: Free Printable| \(Free PDF\)|: Free PDF|, Free to Print)$/u', '', $title);
                $title = mb_strlen($short) >= 25 ? $short : $title;
            }

            return mb_strlen($title.' | Hatpakha') <= self::TITLE_MAX ? $title.' | Hatpakha' : $title;
        }

        if (str_contains($title, 'হাতপাখা')) {
            return $title;
        }
        if ($this->oneLanguage && mb_strlen($title.' | হাতপাখা') > self::TITLE_MAX && str_contains($title, ' · ')) {
            $parts = explode(' · ', $title);
            $bengali = array_values(array_filter($parts, fn (string $part) => preg_match('/[\x{0980}-\x{09FF}]/u', $part) === 1));
            if ($bengali && count($bengali) < count($parts)) {
                $title = implode(' · ', $bengali);
            }
        }

        return $title.' | হাতপাখা';
    }

    public function robots(): string
    {
        // staging: the tag says what the X-Robots-Tag header says
        return ! config('seo.indexable') ? 'noindex, nofollow' : ($this->noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large');
    }

    public function ogImage(): string
    {
        return $this->image ?? asset('images/og/card-default.jpg');
    }
}
