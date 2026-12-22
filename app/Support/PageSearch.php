<?php

namespace App\Support;

use App\Models\ColoringPage;
use Illuminate\Support\Facades\Cache;

/**
 * The site's own search box also finds the pages that are not pieces (owner, 2026-12-22: "on any kind of search people
 * should find us"): the children's section and its hubs, tracing sheets, maths sheets and forms, chart makers, dot to
 * dot, coloring pages (hub, categories and each picture), the English printables and the Bengali tools. Before this the
 * box looked only in pieces, writers and জেনে রাখুন, so "coloring" or "multiplication" found nothing.
 *
 * The list is built from the catalogues the pages themselves use, so only addresses that open today are in it, and is
 * cached as plain arrays (D18). A page is shown under its own name, in its own language, whatever the reader's menu
 * language is.
 */
final class PageSearch
{
    public const CACHE = 'search.pages.v3';

    public const SHOWN = 8;

    /**
     * Words people type that a page's own name and line do not carry. The Bengali words are for a reader who searches
     * the English pages in Bengali (UX review 2026-12-22: "ছোটদের" and "রং করা" found none of them).
     */
    private const ALSO = [
        'kids' => 'kids children child toddler preschool kindergarten printables worksheets coloring tracing ছোটদের শিশু বাচ্চা ছাপার পাতা প্রিন্ট ওয়ার্কশিট',
        'coloring-pages' => 'colouring color colour sheets pictures to color kids রং করা রং রঙ কালারিং ছবি আঁকা',
        'bingo-card-generator' => 'বিঙ্গো',
        'free-printables' => 'প্রিন্ট ছাপার পাতা',
        'tracing-worksheets' => 'হাতের লেখা বোলানো অক্ষর লেখা',
        'multiplication-chart' => 'times table tables multiplication table',
        'tables-2-to-20' => 'multiplication tables times table pahada',
        'dot-to-dot-printables' => 'connect the dots join the dots',
        'reward-chart-printable' => 'sticker chart star chart',
    ];

    /**
     * Every page the box can find: [title, line, address, folded title, folded words, weight, English?]. Weight: 3 the
     * children's landing page, 2 a hub, 1 a page, 0 one coloring picture (so a set comes before its pictures).
     *
     * @return list<array{0:string,1:string,2:string,3:string,4:string,5:int,6:bool}>
     */
    public static function index(): array
    {
        return Cache::remember(self::CACHE.'|'.url('/'), 600, fn () => rescue(fn () => self::build(), [], true));
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE.'|'.url('/'));
    }

    private static function build(): array
    {
        $rows = [];
        $add = function (string $title, string $line, string $url, int $weight, string $more = '', bool $en = true) use (&$rows) {
            $slug = trim((string) parse_url($url, PHP_URL_PATH), '/');
            if ($title === '' || isset($rows[$slug])) {
                return;
            }
            $more .= ' '.str_replace(['-', '/'], ' ', $slug).' '.(self::ALSO[$slug] ?? '');
            $rows[$slug] = [$title, $line, $url, BnSearch::key($title), BnSearch::key($title.' '.$line.' '.$more), $weight, $en];
        };

        // the children's section: its landing page, its hubs, then everything they list
        if (KidsHub::live(KidsHub::url())) {
            $home = is_file($f = resource_path('kids/home.php')) ? (array) require $f : [];
            $add((string) ($home['h1'] ?? 'Free Printables for Kids'), (string) ($home['description'] ?? 'Worksheets, coloring pages, tracing sheets and charts to print, for ages 2 to 10.'), KidsHub::url(), 3);
        }
        foreach (KidsHub::liveHubs() as $slug) {
            $w = KidsHub::words($slug) ?? [];
            $add(KidsHub::HUBS[$slug][1], (string) ($w['description'] ?? ''), KidsHub::url($slug), 2, (string) ($w['title'] ?? ''));
        }
        foreach (KidsHub::catalogue() as $it) {
            $hub = rtrim((string) parse_url($it['url'], PHP_URL_PATH), '/') === '/'.ColoringPages::HUB;
            $add($it['title'], $it['blurb'], $it['url'], $hub ? 2 : 1, KidsHub::findWords($it), ($it['lang'] ?? null) !== 'bn' && ! preg_match('/\p{Bengali}/u', $it['title']));
        }
        // each coloring picture of a listed category, found by its own name and by its set ("dinosaur coloring")
        $cats = ColoringPages::categories();
        foreach (ColoringPage::approved()->whereIn('category', array_keys(ColoringPages::listed()))->orderBy('slug')->get(['slug', 'title', 'category', 'subject']) as $p) {
            $add($p->title, ucfirst(rtrim((string) $p->subject, '. ')).'.', $p->url(), 0, ($cats[$p->category]['title'] ?? '').' '.($cats[$p->category]['name'] ?? '').' printable sheet');
        }
        // the English printables and the Bengali tools, which the box did not find either
        $add('Free Printables', 'Calendars, bingo cards, worksheets, charts and coloring pages to print, all free.', Printables::url(), 2, 'printable');
        foreach (Printables::LIST as $slug => $t) {
            KidsHub::live($url = Printables::link($slug)) ? $add($t['name'], $t['what'] ?? '', $url, 1, $t['short'] ?? '') : null;
        }
        foreach (ActivityPacks::slugs() as $slug) {
            $p = ActivityPacks::load($slug);
            $add((string) $p['h1'], (string) $p['description'], ActivityPacks::url($slug), 1);
        }
        $add('বাংলা টুলস', 'বাংলা লেখা, তারিখ, সংখ্যা আর ছাপার কাজের ফ্রি টুল।', Tools::url(), 2, 'tools bangla', false);
        foreach (Tools::LIST as $slug => $t) {
            $add($t['name'], $t['what'] ?? '', Tools::url($slug), 1, ($t['short'] ?? '').' tool', false);
        }

        return array_values($rows);
    }

    /**
     * The pages that fit what was typed, best first. Every typed word must begin a word of the page's name, line or
     * extra words ("color" finds coloring; a single letter must be a whole word, so "letter a" is the letter A page).
     *
     * @return list<array{title:string,line:string,url:string,en:bool}>
     */
    public static function find(string $q, int $limit = self::SHOWN): array
    {
        $key = BnSearch::key($q);
        $words = array_values(array_filter(explode(' ', $key), fn ($w) => $w !== ''));
        if (mb_strlen($key) < 2 || $words === []) {
            return [];
        }
        $has = fn (string $text, string $w) => (bool) preg_match('/(?<![\p{L}\p{M}\p{N}])'.preg_quote($w, '/').(mb_strlen($w) < 2 ? '(?![\p{L}\p{M}\p{N}])' : '').'/u', $text);
        $found = [];
        foreach (self::index() as $i => [$title, $line, $url, $tkey, $all, $weight, $en]) {
            foreach ($words as $w) {
                if (! $has($all, $w)) {
                    continue 2;
                }
            }
            $inTitle = count(array_filter($words, fn ($w) => $has($tkey, $w)));
            $score = ($has($tkey, $key) ? 100 : 0)            // the words as typed, in the name
                + (str_starts_with($tkey, $key) ? 30 : 0)   // the name begins with them
                + ($inTitle === count($words) ? 40 : 0) + 10 * $inTitle + 8 * $weight
                - min(20, intdiv(mb_strlen($tkey), 8));      // of two names that fit, the shorter is the closer
            $found[] = [$score, -$i, ['title' => $title, 'line' => $line, 'url' => $url, 'en' => $en]];
        }
        rsort($found);

        return array_column(array_slice($found, 0, $limit), 2);
    }
}
