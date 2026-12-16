<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Serial;
use Illuminate\Support\Facades\Cache;

/**
 * D435 (owner, 2026-12-16: "build proper genre pages for found in search"): one page per kind of story people type
 * into Google ("প্রেমের গল্প", "ভূতের গল্প", "গোয়েন্দা গল্প"…), each at its own top-level address like the tools (D376).
 * A page lists the serials of that kind (serials.genre), their newest episodes and single stories from the archive.
 * The words here (names, titles, introductions, questions) are the only place they are written. A page is offered in
 * menus, the sitemap and Google only while it has something to read (live()); with nothing it still opens, noindex.
 */
final class Genres
{
    /** How many single stories a page shows. */
    public const STORIES = 12;

    /** How many newest episodes a page shows. */
    public const EPISODES = 8;

    /** Sections whose pieces are stories (a mood or tag alone must not bring in a poem or an essay). */
    private const STORY_SECTIONS = ['short-stories', 'anugolpo'];

    /**
     * slug => [
     *   name: the Bengali name (links, breadcrumbs), h1, title (Google; "| হাতপাখা" is added), description,
     *   intro: paragraphs under the heading,
     *   genres: words that place a serial here when its genre holds one (the desk's own values first),
     *   topics: Topics slugs whose stories belong here (the archivist's or the desk's sorting, D293),
     *   moods / tags: mood slugs, tag slugs and tag names that place a story (stories sections only) here,
     *   phrases: what people type that this page answers (structured-data keywords; the words are also in the intro),
     * ]
     */
    public const LIST = [
        'premer-golpo' => [
            'name' => 'প্রেমের গল্প',
            'h1' => 'প্রেমের গল্প',
            'kicker' => 'রোমান্টিক গল্প, পর্বে পর্বে',
            'title' => 'প্রেমের গল্প: রোমান্টিক ও ভালোবাসার ধারাবাহিক গল্প',
            'description' => 'বাংলা প্রেমের গল্প (Premer Golpo) ও রোমান্টিক ধারাবাহিক, পুরো লেখা পর্ব ১ থেকে: প্রথম দেখা, না-বলা কথা আর ফিরে আসার ভালোবাসার গল্প। বিনামূল্যে পড়ুন।',
            'intro' => [
                'প্রথম দেখা, না-বলা কথা, অভিমান, দূরে যাওয়া আর ফিরে আসা: এই পাতায় হাতপাখার বাংলা প্রেমের গল্প আর রোমান্টিক ধারাবাহিক গল্প। প্রতিটি ধারাবাহিকের পুরো লেখা পর্ব ১ থেকে পরপর সাজানো।',
                'পড়তে টাকা লাগে না। ধারাবাহিকের নতুন পর্ব নিয়ম করে আসে; কোন গল্পের পর্ব কবে, তা গল্পের নামের পাশেই লেখা।',
            ],
            'genres' => ['প্রেম', 'রোমান্টিক', 'রোমান্স', 'ভালোবাসা', 'ভালবাসা'],
            'topics' => ['premer-golpo'],
            'moods' => ['prem'],
            'tags' => ['prem', 'premer-golpo', 'love', 'love-story', 'romantic', 'প্রেম', 'প্রেমের গল্প', 'ভালোবাসা', 'ভালোবাসার গল্প', 'রোমান্টিক'],
            'phrases' => ['প্রেমের গল্প', 'রোমান্টিক গল্প', 'রোমান্টিক ধারাবাহিক গল্প', 'ভালোবাসার গল্প', 'রোমান্টিক উপন্যাস', 'romantic golpo', 'bangla love story golpo'],
        ],
        'samajik-golpo' => [
            'name' => 'সামাজিক গল্প',
            'h1' => 'সামাজিক গল্প',
            'kicker' => 'সংসার আর সম্পর্কের গল্প',
            'title' => 'সামাজিক গল্প: সংসার ও সম্পর্কের ধারাবাহিক গল্প',
            'description' => 'বাংলা সামাজিক গল্প ও ধারাবাহিক, পুরো লেখা পর্ব ১ থেকে: সংসারের গল্প, সম্পর্কের টানাপোড়েন, কষ্ট আর ঘুরে দাঁড়ানোর গল্প। বিনামূল্যে পড়ুন হাতপাখায়।',
            'intro' => [
                'শ্বশুরবাড়ি, বাপের বাড়ি, ভাইবোন, স্বামী-স্ত্রী, পাড়া-প্রতিবেশী: ঘরের ভেতরের কথা নিয়ে হাতপাখার বাংলা সামাজিক গল্প আর সংসারের গল্প। কষ্টের গল্পও আছে, ঘুরে দাঁড়ানোর গল্পও। প্রতিটি ধারাবাহিকের পুরো লেখা পর্ব ১ থেকে পরপর সাজানো।',
                'পড়তে টাকা লাগে না। ধারাবাহিকের নতুন পর্ব নিয়ম করে আসে; কোন গল্পের পর্ব কবে, তা গল্পের নামের পাশেই লেখা।',
            ],
            'genres' => ['সম্পর্ক', 'সামাজিক', 'সংসার', 'পারিবারিক', 'পরিবার'],
            'topics' => [],
            'moods' => [],
            'tags' => ['samajik', 'samajik-golpo', 'songsar', 'sangsar', 'poribar', 'paribar', 'family', 'somporko', 'samparka', 'সামাজিক', 'সামাজিক গল্প', 'সংসার', 'পরিবার', 'পারিবারিক', 'সম্পর্ক'],
            'phrases' => ['সামাজিক গল্প', 'সামাজিক রোমান্টিক গল্প', 'সংসারের গল্প', 'কষ্টের গল্প', 'samajik golpo'],
        ],
        'bhuter-golpo' => [
            'name' => 'ভূতের গল্প',
            'h1' => 'ভূতের গল্প',
            'kicker' => 'গা ছমছমে গল্প, পর্বে পর্বে',
            'title' => 'ভূতের গল্প: বাংলা ভূতের ধারাবাহিক ও ছোটগল্প',
            'description' => 'বাংলা ভূতের গল্প (Bhuter Golpo), পুরো লেখা পর্ব ১ থেকে: ভয়ংকর ভূতের ধারাবাহিক, হরর গল্প, তান্ত্রিক ও অলৌকিক গল্প। বিনামূল্যে পড়ুন হাতপাখায়।',
            'intro' => [
                'পোড়ো বাড়ি, শ্মশানের ধার, লোডশেডিংয়ের রাত, তান্ত্রিকের আসন: এই পাতায় হাতপাখার বাংলা ভূতের গল্প, হরর গল্প আর অলৌকিক ধারাবাহিক। প্রতিটি ধারাবাহিকের পুরো লেখা পর্ব ১ থেকে পরপর সাজানো।',
                'পড়তে টাকা লাগে না। ধারাবাহিকের নতুন পর্ব নিয়ম করে আসে; কোন গল্পের পর্ব কবে, তা গল্পের নামের পাশেই লেখা।',
            ],
            'genres' => ['অলৌকিক', 'ভূত', 'ভুত', 'ভৌতিক', 'হরর', 'তান্ত্রিক'],
            'topics' => ['bhuter-golpo'],
            'moods' => ['bhoy'],
            'tags' => ['bhut', 'bhuter-golpo', 'bhoutik', 'horror', 'ghost', 'ghost-story', 'aloukik', 'ভূত', 'ভূতের গল্প', 'ভুতের গল্প', 'ভৌতিক', 'ভৌতিক গল্প', 'অলৌকিক', 'হরর'],
            'phrases' => ['ভূতের গল্প', 'ভুতের গল্প', 'হরর গল্প', 'তান্ত্রিক গল্প', 'ভূতের গল্প ভয়ংকর', 'bhuter golpo', 'vuter golpo bangla lekha', 'horror golpo'],
        ],
        'rahasya-golpo' => [
            'name' => 'রহস্য ও থ্রিলার গল্প',
            'h1' => 'রহস্য গল্প ও থ্রিলার গল্প',
            'kicker' => 'শেষ পর্ব পর্যন্ত টানটান',
            'title' => 'রহস্য গল্প ও থ্রিলার গল্প: বাংলা ধারাবাহিক',
            'description' => 'বাংলা রহস্য গল্প ও থ্রিলার গল্প (Rahasya Golpo), পুরো লেখা পর্ব ১ থেকে: রহস্য ধারাবাহিক, রোমান্টিক থ্রিলার আর টানটান কাহিনি। বিনামূল্যে পড়ুন হাতপাখায়।',
            'intro' => [
                'একটা হারানো মানুষ, একটা অদ্ভুত চিঠি, একটা মিথ্যে যা কেউ ধরতে পারছে না: এই পাতায় হাতপাখার বাংলা রহস্য গল্প আর থ্রিলার গল্প, ধারাবাহিক আকারে। প্রতিটি ধারাবাহিকের পুরো লেখা পর্ব ১ থেকে পরপর সাজানো।',
                'পড়তে টাকা লাগে না। ধারাবাহিকের নতুন পর্ব নিয়ম করে আসে; কোন গল্পের পর্ব কবে, তা গল্পের নামের পাশেই লেখা।',
            ],
            'genres' => ['রহস্য', 'থ্রিলার'],
            'topics' => ['rohosyo-golpo'],
            'moods' => [],
            'tags' => ['rohosyo', 'rahasya', 'rohosyo-golpo', 'rahasya-golpo', 'thriller', 'mystery', 'রহস্য', 'রহস্য গল্প', 'থ্রিলার'],
            'phrases' => ['রহস্য গল্প', 'থ্রিলার গল্প', 'রোমান্টিক থ্রিলার গল্প', 'থ্রিলার উপন্যাস', 'rahasya golpo', 'thriller golpo bangla'],
        ],
        'goyenda-golpo' => [
            'name' => 'গোয়েন্দা গল্প',
            'h1' => 'গোয়েন্দা গল্প',
            'kicker' => 'সূত্র মিলিয়ে দেখুন',
            'title' => 'গোয়েন্দা গল্প: বাংলা গোয়েন্দা ধারাবাহিক ও কেস',
            'description' => 'বাংলা গোয়েন্দা গল্প (Goyenda Golpo), পুরো লেখা পর্ব ১ থেকে: নতুন গোয়েন্দা ধারাবাহিক, কেস ধরে ধরে। সূত্র মিলিয়ে ভাবুন, অপরাধী কে। বিনামূল্যে পড়ুন।',
            'intro' => [
                'একটা কেস, কয়েকজন সন্দেহভাজন, আর একজন গোয়েন্দা যিনি ছোট ছোট সূত্র জোড়া দেন: এই পাতায় হাতপাখার বাংলা গোয়েন্দা গল্প, ধারাবাহিক আকারে। প্রতিটি ধারাবাহিকের পুরো লেখা পর্ব ১ থেকে পরপর সাজানো; পড়তে পড়তে নিজেও ভাবুন, অপরাধী কে।',
                'পড়তে টাকা লাগে না। ধারাবাহিকের নতুন পর্ব নিয়ম করে আসে; কোন গল্পের পর্ব কবে, তা গল্পের নামের পাশেই লেখা।',
            ],
            // both spellings of য় (one letter, or য + nukta): a writer's keyboard may give either
            'genres' => ['গোয়েন্দা', 'গোয়েন্দা', 'ডিটেকটিভ'],
            'topics' => ['rohosyo-golpo'],
            'moods' => [],
            'tags' => ['goyenda', 'goyenda-golpo', 'detective', 'গোয়েন্দা', 'গোয়েন্দা', 'গোয়েন্দা গল্প', 'গোয়েন্দা গল্প'],
            'phrases' => ['গোয়েন্দা গল্প', 'গোয়েন্দা গল্প সমগ্র', 'goyenda golpo'],
        ],
    ];

    /** Which page a serial's own link goes to when its genre fits more than one: the narrowest kind first. */
    private const ORDER = ['goyenda-golpo', 'bhuter-golpo', 'rahasya-golpo', 'premer-golpo', 'samajik-golpo'];

    public static function exists(string $slug): bool
    {
        return isset(self::LIST[$slug]);
    }

    /** One genre with its slug and address added, or null. */
    public static function get(string $slug): ?array
    {
        return isset(self::LIST[$slug]) ? self::LIST[$slug] + ['slug' => $slug, 'url' => self::url($slug)] : null;
    }

    public static function name(string $slug): string
    {
        return self::LIST[$slug]['name'] ?? $slug;
    }

    public static function url(string $slug): string
    {
        return Url::to('/'.$slug);
    }

    /** Every top-level address these pages own, so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return array_keys(self::LIST);
    }

    /** The other genres, in the registry's order. @return array<string, string> slug => name */
    public static function others(string $slug): array
    {
        return array_map(fn ($g) => $g['name'], array_diff_key(self::LIST, [$slug => true]));
    }

    /** Does a serial's genre (the desk's value or a writer's own words) belong to this page? */
    public static function fits(string $slug, ?string $genre): bool
    {
        $genre = trim((string) $genre);
        if ($genre === '' || ! isset(self::LIST[$slug])) {
            return false;
        }
        foreach (self::LIST[$slug]['genres'] as $word) {
            if (mb_stripos($genre, $word) !== false) {
                return true;
            }
        }

        return false;
    }

    /** The genre page of a serial (for the "আরও …" link on its page and its episodes), or null when its genre fits none. */
    public static function forSerial(?Serial $serial): ?array
    {
        if (! $serial || blank($serial->genre)) {
            return null;
        }
        foreach (self::ORDER as $slug) {
            if (self::fits($slug, $serial->genre)) {
                return self::get($slug);
            }
        }

        return null;
    }

    /** Live serials of a genre, the newest episode first (Serial::live() with the genre's words). */
    public static function serials(string $slug)
    {
        $words = self::LIST[$slug]['genres'];

        return Serial::live()->where(function ($q) use ($words) {
            foreach ($words as $w) {
                $q->orWhere('genre', 'like', '%'.$w.'%');
            }
        });
    }

    /**
     * Single stories of a genre from the archive: pieces sorted into the genre's topic (D293), or stories carrying one
     * of its moods or tags. Never an episode, never a piece kept out of Google. Liked most first, then the newest.
     */
    public static function stories(string $slug)
    {
        $g = self::LIST[$slug];

        return Post::published()->where('noindex', false)->whereNull('serial_id')
            ->where(function ($q) use ($g) {
                $q->whereRaw('1 = 0');
                foreach ($g['topics'] as $topic) {
                    $q->orWhereJsonContains('topics', $topic);
                }
                if ($g['moods'] || $g['tags']) {
                    $q->orWhere(fn ($s) => $s->whereHas('section', fn ($x) => $x->whereIn('slug', self::STORY_SECTIONS))
                        ->where(function ($m) use ($g) {
                            $m->whereRaw('1 = 0');
                            if ($g['moods']) {
                                $m->orWhereHas('moods', fn ($x) => $x->whereIn('slug', $g['moods']));
                            }
                            if ($g['tags']) {
                                $m->orWhereHas('tags', fn ($x) => $x->whereIn('slug', $g['tags'])->orWhereIn('name', $g['tags']));
                            }
                        }));
                }
            })
            ->orderByDesc('likes_count')->orderByDesc('published_at');
    }

    /**
     * The genres with something to read, and when each last changed (its newest episode, else its newest story).
     * Cached ten minutes as scalars (D18). @return array<string, ?string> slug => 'Y-m-d H:i:s' or null
     */
    public static function live(): array
    {
        return Cache::remember('genres:live:v1', 600, function () {
            $out = [];
            foreach (array_keys(self::LIST) as $slug) {
                $last = self::serials($slug)->get()->max('last_episode_at');
                if ($last === null && ($story = self::stories($slug)->reorder()->max('published_at')) === null) {
                    continue;
                }
                $out[$slug] = (string) ($last ?? $story);
            }

            return $out;
        });
    }

    /** Live genres for a row of links. @return array<string, string> slug => name */
    public static function links(?string $except = null): array
    {
        $live = rescue(fn () => self::live(), [], false);

        return collect(self::LIST)->filter(fn ($g, $slug) => isset($live[$slug]) && $slug !== $except)->map(fn ($g) => $g['name'])->all();
    }

    /** For the sitemap: the indexable genre pages with their last change. @return list<array{loc: string, lastmod: ?\Illuminate\Support\Carbon, image: null}> */
    public static function sitemapUrls(): array
    {
        return collect(self::live())->map(fn ($last, $slug) => ['loc' => self::url($slug), 'lastmod' => $last ? \Illuminate\Support\Carbon::parse($last) : null, 'image' => null])->values()->all();
    }

    /** "প্রতিদিন", "প্রতি শনিবার" (Serial::cadenceShort, D434), "বিরতিতে" or "সম্পূর্ণ": the line beside a serial's name. */
    public static function rhythm(Serial $serial): string
    {
        if ($serial->status === 'finished') {
            return 'সম্পূর্ণ';
        }
        if ($serial->status === 'paused') {
            return 'বিরতিতে';
        }

        return $serial->cadenceShort();
    }

    /**
     * The questions under every genre page, word for word what the structured data says (JsonLd::faq). Only what is
     * true on the site: free reading, the free sign-in from the fourth episode (SerialGate, D436), the follow button
     * and the phone notice on a serial's page, and writers' own serials through the submit page (D193).
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function faq(string $slug): array
    {
        $name = self::name($slug);
        $free = SerialGate::FREE === 3 ? 'তিন' : Bn::num((string) SerialGate::FREE);

        return [
            ["হাতপাখায় {$name} পড়তে কি টাকা লাগে?", "না। এই পাতার সব গল্প আর ধারাবাহিক বিনামূল্যে পড়া যায়। ধারাবাহিকের প্রথম {$free} পর্ব সবার জন্য খোলা; পরের পর্ব পড়তে বিনামূল্যে সাইন ইন (লগইন) করতে হয়।"],
            ['ধারাবাহিকের নতুন পর্ব কবে আসে?', 'ধারাবাহিক ভেদে আলাদা: কোনো গল্পের নতুন পর্ব রোজ আসে, কোনোটির সপ্তাহে একদিন। কোন গল্পের পর্ব কবে, তা এই পাতায় গল্পের নামের পাশে আর গল্পের নিজের পাতায় লেখা থাকে।'],
            ['নতুন পর্ব এলে জানব কী করে?', 'ধারাবাহিকের পাতায় "নতুন পর্ব এলে জানান" বোতাম ছুঁয়ে সাইন ইন করলে নতুন পর্ব বেরোলেই ই-মেল পাবেন। "ফোনে জানান" বোতাম ছুঁলে অ্যাকাউন্ট ছাড়াই এই ফোনে খবর আসবে।'],
            ['আমি কি এখানে নিজের ধারাবাহিক লিখতে পারি?', 'হ্যাঁ। "লেখা পাঠান" পাতায় প্রথম পর্বের সঙ্গে ধারাবাহিকের নাম আর পুরো গল্পটা কয়েক লাইনে লিখে পাঠান। সম্পাদক পড়ে জানাবেন; গল্প শুরু হলে পরের পর্বগুলো একই জায়গা থেকে পাঠাবেন।'],
        ];
    }

    public static function forget(): void
    {
        Cache::forget('genres:live:v1');
    }
}
