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
    ) {
        $this->canonical ??= Url::to(request()->getPathInfo());
        $this->description = self::cut(trim(preg_replace('/\s+/u', ' ', $this->description)), 155);
    }

    /** At most $max characters, never ending inside a word: cut back to the last space, দাঁড়ি or comma. */
    public static function cut(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $head = mb_substr($text, 0, $max + 1);
        $at = max(mb_strrpos($head, ' ') ?: 0, (mb_strrpos($head, '।') ?: -1) + 1, (mb_strrpos($head, ',') ?: -1) + 1);

        return rtrim(mb_substr($text, 0, $at > $max / 2 ? $at : $max), " ,:;·");
    }

    public function fullTitle(): string
    {
        return str_contains($this->title, 'হাতপাখা') ? $this->title : $this->title.' | হাতপাখা';
    }

    public function robots(): string
    {
        return $this->noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large';
    }

    public function ogImage(): string
    {
        return $this->image ?? asset('images/og/card-default.jpg');
    }
}
