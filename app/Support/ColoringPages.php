<?php

namespace App\Support;

use App\Models\ColoringPage;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Illustrated coloring pages in English, for parents and teachers (owner, 2026-12-22: "Add illustrated coloring", then
 * "Instead of openai, do the illustration… here"): the hub /coloring-pages/, a page per category
 * (/coloring-pages/animals/) and a page per picture (/coloring-pages/animals/elephant-coloring-page/). The pictures are
 * our own line art: one checked SVG file a picture in resources/coloring/art, named by its row in the plan
 * (resources/coloring/plan.php), published by sync(). A second way to get pictures, the image model
 * (App\Ai\ColoringArtist, proposals a person approves in /desk, D42), is kept but switched off (config ai.coloring_draw).
 * A category with fewer than MIN published pictures is not listed, says noindex and is left out of the sitemap, and so
 * is the hub while no category is listed: nothing thin or empty is offered to search.
 */
final class ColoringPages
{
    public const HUB = 'coloring-pages';

    /** Where our own line art lives: one checked SVG a picture, named by the plan row's address (tests point this elsewhere). */
    public static ?string $art = null;

    /** The plan file (tests point this at a file of their own). */
    public static ?string $planFile = null;

    /** Where the share pictures made by scripts/make-coloring-share.cjs are kept, under public/ (in git). */
    public static string $shareDir = 'images/coloring';

    /** The setting that remembers which set of art files the rows were last matched to. */
    public const SYNCED = 'coloring.art.synced';

    /**
     * The plan and the art folder → the rows. Safe to run again and again (`hatpakha:coloring load`, the seeder on every
     * deploy, and ensureSynced() below). Every planned page gets its row; a row whose slug has a valid art file is
     * published with that picture (source 'art'), unless an admin has hidden it in /desk; an 'art' row whose file has
     * gone or no longer passes the check is taken off the site. A row's subject (the sentence under the picture) follows
     * the plan, so a corrected line in the plan reaches the page; a picture from the image model keeps the subject it
     * was drawn from. Only the checked, re-written copy of a file is put
     * under public/ (ColoringArt::check). Pictures from the image model are not touched.
     *
     * @return array{added:int,published:int,unpublished:int,invalid:array<string,list<string>>,unplanned:list<string>}
     */
    public static function sync(): array
    {
        $out = ['added' => 0, 'published' => 0, 'unpublished' => 0, 'invalid' => [], 'unplanned' => []];
        $have = ColoringPage::get(['id', 'slug', 'subject', 'source'])->keyBy('slug');
        foreach (self::plan() as $row) {
            $p = $have[$row['slug']] ?? null;
            if (! $p) {
                ColoringPage::create($row + ['status' => 'planned']);
                $out['added']++;
            } elseif ($p->subject !== $row['subject'] && in_array($p->source, [null, 'art'], true)) {
                ColoringPage::whereKey($p->id)->update(['subject' => $row['subject']]);
            }
        }
        $planned = array_column(self::plan(), 'subject', 'slug');
        $good = [];
        foreach (ColoringArt::files() as $slug => $file) {
            if (! isset($planned[$slug])) {
                $out['unplanned'][] = $slug;

                continue;
            }
            $r = ColoringArt::check((string) file_get_contents($file));
            $r['ok'] ? $good[$slug] = $r['clean'] : $out['invalid'][$slug] = $r['errors'];
        }
        $dir = public_path(self::$dir);
        if ($good && ! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $good ? CoverImage::guardFolder() : null;
        foreach (ColoringPage::whereIn('slug', array_keys($good))->get() as $p) {
            $path = self::$dir.'/'.$p->slug.'.svg';
            $version = substr(md5($good[$p->slug]), 0, 10);
            if (! is_file(public_path($path)) || $p->version !== $version || $p->image_path !== $path) {
                file_put_contents(public_path($path), $good[$p->slug]);
            }
            $old = $p->image_path !== $path ? $p->image_path : null;
            $show = $p->status !== 'rejected';   // hidden by an admin: it stays hidden, with its picture kept up to date
            if ($show && ($p->status !== 'approved' || ! $p->isArt())) {
                $out['published']++;
            }
            $p->forceFill(['source' => 'art', 'subject' => $planned[$p->slug], 'image_path' => $path, 'version' => $version, 'width' => ColoringArt::WIDTH, 'height' => ColoringArt::HEIGHT,
                'queued_at' => null] + ($show ? ['status' => 'approved', 'approved_at' => $p->approved_at ?? now(), 'note' => null] : []));
            $p->isDirty() ? $p->save() : null;
            $old ? \App\Ai\ColoringArtist::deleteFiles($old) : null;
        }
        foreach (ColoringPage::where('source', 'art')->whereNotIn('slug', array_keys($good))->get() as $p) {
            @unlink(public_path((string) $p->image_path));
            $p->forceFill(['status' => 'planned', 'source' => null, 'image_path' => null, 'version' => null, 'width' => null, 'height' => null, 'approved_at' => null, 'approved_by' => null,
                'note' => isset($out['invalid'][$p->slug]) ? mb_substr('art: '.implode('; ', $out['invalid'][$p->slug]), 0, 200) : null])->save();
            $out['unpublished']++;
        }
        \App\Models\Setting::put(self::SYNCED, ColoringArt::signature());

        return $out;
    }

    /**
     * The public pages call this first: if the art folder is not the one the rows were matched to (a release brought new
     * pictures and nothing has loaded them yet), they are matched now. The folder's signature is cached for ten
     * minutes (a string, D18), so a normal request costs one setting lookup.
     */
    public static function ensureSynced(): void
    {
        try {
            $sig = \Illuminate\Support\Facades\Cache::remember('coloring.art.signature', 600, fn () => ColoringArt::signature());
            if (\App\Models\Setting::get(self::SYNCED) !== $sig) {
                self::sync();
            }
        } catch (\Throwable $e) {
            report($e);   // the pages still answer with what the rows say
        }
    }

    /** A category is listed (hub, sitemap, indexable) from this many approved pictures. */
    public const MIN = 4;

    public const PER_PAGE = 24;

    /** The print PNG: US Letter portrait at 300 dots an inch, with a margin all round. */
    public const SHEET = [2550, 3300];

    /** WebP copies for the screen: the grid tile and the picture's own page. */
    public const WIDTHS = [400, 900];

    /** Where the pictures are kept, under public/ (not in git; tests point this at a folder of their own). */
    public static string $dir = 'media/coloring';

    /** @return array<string, array{name:string,title:string,group:string,months:list<int>,lead:string,idea:string}> */
    public static function artDir(): string
    {
        return self::$art ?? resource_path('coloring/art');
    }

    public static function categories(): array
    {
        static $c;

        return $c ??= require resource_path('coloring/categories.php');
    }

    /**
     * Which categories are drawn first when nobody chooses (owner's search figures, 2026-12-22: Valentine's Day and
     * winter are next in the year; animals and dinosaurs are the most searched; then unicorns, cute, vehicles, spring).
     * The rest follow in the order of the categories file.
     */
    public const DRAW_FIRST = ['valentines-day', 'winter', 'animals', 'dinosaurs', 'unicorns', 'cute', 'vehicles', 'easter', 'flowers-and-garden'];

    /** A category's place in the drawing order. */
    public static function drawRank(string $category): int
    {
        $at = array_search($category, self::DRAW_FIRST, true);

        return $at !== false ? $at : count(self::DRAW_FIRST) + (int) array_search($category, array_keys(self::categories()), true);
    }

    /** The next planned rows to draw, in the drawing order (or of one category), at most $limit. */
    public static function nextToDraw(int $limit, ?string $category = null): Collection
    {
        return ColoringPage::drawable()->whereNull('queued_at')->when($category, fn ($q) => $q->where('category', $category))->orderBy('id')->get()
            ->sortBy(fn (ColoringPage $p) => [self::drawRank($p->category), $p->id])->take($limit)->values();
    }

    /** Every planned page: [slug, title, category, subject, age_band], in the order of the plan file. */
    public static function plan(): array
    {
        $out = [];
        foreach (require (self::$planFile ?? resource_path('coloring/plan.php')) as $category => $rows) {
            foreach ($rows as [$name, $subject, $age]) {
                $out[] = ['slug' => Str::slug(str_replace("'", '', $name)).'-coloring-page', 'title' => $name.' Coloring Page', 'category' => $category, 'subject' => $subject, 'age_band' => $age];
            }
        }

        return $out;
    }

    /** Every top-level address these pages own, so a piece can never take it (Post::saving). */
    public static function reservedSlugs(): array
    {
        return [self::HUB];
    }

    public static function url(?string $category = null, ?string $slug = null, int $page = 1): string
    {
        $url = Url::to('/'.self::HUB.($category ? '/'.$category : '').($category && $slug ? '/'.$slug : ''));

        return $page > 1 ? $url.'?page='.$page : $url;
    }

    /** media/coloring/x.png → media/coloring/x.w400.webp (pictures from the image model only) */
    public static function variant(string $path, int $width): string
    {
        return (string) preg_replace('/\.png$/', '.w'.$width.'.webp', $path);
    }

    /** Approved pictures per category, for every category that has any: slug => count, in the hub's order. */
    public static function counts(): array
    {
        $n = ColoringPage::approved()->selectRaw('category, count(*) as n')->groupBy('category')->pluck('n', 'category')->all();

        return array_filter(array_map(fn ($slug) => (int) ($n[$slug] ?? 0), array_combine(array_keys(self::categories()), array_keys(self::categories()))));
    }

    /** The categories readers and search engines are shown: MIN approved pictures or more. slug => count. */
    public static function listed(): array
    {
        return array_filter(self::counts(), fn (int $n) => $n >= self::MIN);
    }

    public static function isListed(string $category): bool
    {
        return isset(self::listed()[$category]);
    }

    /** Listed categories in season this month or next (the hub's strip), this month's first. */
    public static function seasonal(?CarbonInterface $now = null): array
    {
        $now ??= now('America/New_York');
        $this_ = (int) $now->month;
        $next = $this_ % 12 + 1;
        $listed = self::listed();
        $out = [[], []];
        foreach (self::categories() as $slug => $c) {
            if (isset($listed[$slug]) && (in_array($this_, $c['months'], true) || in_array($next, $c['months'], true))) {
                $out[in_array($this_, $c['months'], true) ? 0 : 1][] = $slug;
            }
        }

        return array_merge(...$out);
    }

    /**
     * Pictures in the order a reader expects: by address, with numbers counted as numbers (Number 1, 2, … 10, not
     * 1, 10, 2; UX review 2026-12-22). The letters A to Z come out in the plan's order by the same rule. Done in PHP,
     * so MySQL and SQLite cannot disagree.
     */
    public static function inOrder(Collection $pictures): Collection
    {
        return $pictures->sort(fn (ColoringPage $a, ColoringPage $b) => strnatcmp($a->slug, $b->slug))->values();
    }

    /** Every published picture of a category, in the reader's order (inOrder). */
    public static function ordered(string $category): Collection
    {
        return self::inOrder(ColoringPage::approved()->inCategory($category)->get());
    }

    /** The picture a category's tile shows: its first approved one (by address, so it does not change from day to day). */
    public static function covers(array $categories): Collection
    {
        return ColoringPage::approved()->whereIn('category', $categories)->get()->groupBy('category')->map(fn (Collection $set) => self::inOrder($set)->first());
    }

    /** The categories the hub groups under each heading: group => [slug, ...], only listed ones. */
    public static function groups(): array
    {
        $out = [];
        foreach (array_keys(self::listed()) as $slug) {
            $out[self::categories()[$slug]['group']][] = $slug;
        }

        return $out;
    }

    /**
     * For the sitemap: the hub (once a category is listed), each listed category and every approved picture of a listed
     * category, with the picture for the image sitemap. A thin category and its pictures are left out.
     *
     * @return list<array{loc:string,lastmod:mixed,image:?string}>
     */
    public static function sitemap(): array
    {
        self::ensureSynced();
        $listed = self::listed();
        if ($listed === []) {
            return [];
        }
        $pics = ColoringPage::approved()->whereIn('category', array_keys($listed))->get()
            ->sort(fn (ColoringPage $a, ColoringPage $b) => strcmp($a->category, $b->category) ?: strnatcmp($a->slug, $b->slug))->values();
        $out = [['loc' => self::url(), 'lastmod' => $pics->max('approved_at'), 'image' => null]];
        foreach (array_keys($listed) as $slug) {
            $out[] = ['loc' => self::url($slug), 'lastmod' => $pics->where('category', $slug)->max('approved_at'), 'image' => null];
        }
        foreach ($pics as $p) {
            $out[] = ['loc' => $p->url(), 'lastmod' => $p->approved_at, 'image' => $p->shareImage('pin') ?? $p->png()];
        }

        return $out;
    }

    /**
     * The catalogue for the children's landing page: the hub and every listed category (nothing while no picture is
     * approved except the hub, which then shows the site's code-drawn coloring sheets). 'thumb' is the address of a
     * stored picture, or null for the hub before any picture exists.
     *
     * @return list<array{slug:string,url:string,title:string,blurb:string,group:string,ages:string,country:string,thumb:?string}>
     */
    public static function pages(): array
    {
        self::ensureSynced();
        $listed = self::listed();
        $covers = self::covers(array_keys($listed));
        $out = [['slug' => self::HUB, 'url' => self::url(), 'title' => 'Coloring pages', 'blurb' => $listed ? 'Black-and-white coloring sheets to print, by theme and holiday.' : 'Color by number and letters to color, to print in black and white.',
            'group' => 'Coloring', 'ages' => '2-10', 'country' => 'both', 'thumb' => $covers->first()?->webp(400)]];
        foreach ($listed as $slug => $n) {
            $c = self::categories()[$slug];
            $out[] = ['slug' => self::HUB.'/'.$slug, 'url' => self::url($slug), 'title' => $c['title'], 'blurb' => $c['lead'], 'group' => 'Coloring', 'ages' => '2-10',
                'country' => in_array($slug, ['holi', 'diwali', 'durga-puja', 'india-national-days'], true) ? 'in' : (in_array($slug, ['fourth-of-july', 'thanksgiving'], true) ? 'us' : 'both'),
                'thumb' => $covers[$slug]?->webp(400)];
        }

        return $out;
    }

    /**
     * A page description that ends on a whole sentence within the 155 letters search results show (docs/SEO.md §2):
     * the sentences are added in order while they fit, a later one that does not fit is left out, and a first one that
     * is too long by itself is ended at its last comma. Before this the text was cut mid-sentence ("… Print or").
     *
     * @param  list<string>  $sentences  the first is always kept; the rest in order of importance
     */
    public static function describe(array $sentences, int $max = 155): string
    {
        $out = trim((string) array_shift($sentences));
        if (mb_strlen($out) > $max) {
            $head = mb_substr($out, 0, $max);
            $at = max((int) mb_strrpos($head, ','), (int) mb_strrpos($head, ';'), (int) mb_strrpos($head, ':'));
            $out = rtrim(mb_substr($head, 0, $at > $max / 2 ? $at : (int) mb_strrpos($head, ' ')), ' ,;:').'.';
        }
        foreach ($sentences as $next) {
            $next = trim($next);
            if ($next !== '' && mb_strlen($out.' '.$next) <= $max) {
                $out .= ' '.$next;
            }
        }

        return $out;
    }

    /** What the lines are like for an age band, in the words of the picture's page. */
    public const LINES = [
        '2-4' => 'very thick outlines and a few large shapes, for small hands and fat crayons',
        '4-6' => 'thick outlines and large areas, with a little to fill in the background',
        '6-8' => 'medium outlines and more parts to color, for a child who stays inside the lines',
        '8-10' => 'finer outlines and smaller spaces, for colored pencils or thin markers',
        '10+' => 'fine outlines and many small spaces, for sharp colored pencils or fine-tip markers',
    ];

    /**
     * The short text under a picture, written only from what is stored about it (title, subject, age band): nothing is
     * claimed that the row does not say. Each paragraph names the picture, so no two pages share one (D432).
     *
     * @return list<string>
     */
    public static function about(ColoringPage $p): array
    {
        $name = $p->name();
        $cat = self::categories()[$p->category]['name'] ?? '';

        return [
            'This '.$name.' coloring page shows '.rtrim($p->subject, '. ').'. It is a black outline drawing on white, with no shading, so every part is the child\'s to color.',
            'The '.$name.' sheet is drawn with '.self::LINES[$p->age_band].'. We file it under '.strtolower($p->ageLabel()).'; older and younger children are welcome to it.',
            'Press Print for the '.$name.' picture alone on a US Letter or A4 page, or Download to keep the image for later. It is free for home, classroom, day care and library use'.($cat !== '' ? ', like the rest of the '.$cat.' set' : '').'.',
        ];
    }
}
