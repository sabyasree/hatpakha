<?php

namespace App\Support;

/**
 * Pictures of the children's printables as they print, for image search, link previews and Pinterest (owner,
 * 2026-12-22: "on any kind of search people should find us"). The sheets are drawn in the reader's browser, so a
 * search engine sees no picture of them; scripts/make-kids-previews.cjs opens each page, takes its first sheet and
 * saves, under public/ (in git, like the pins):
 *   images/kids/{slug}.jpg      the sheet itself, 1000 px wide (1294 x 1000 for a landscape sheet)
 *   images/og/kids-{slug}.jpg   the 1200 x 630 link picture
 *   images/pins/{slug}.jpg      the 1000 x 1500 pin, for the sets, makers and hubs only (PinterestPrintables)
 * A picture is offered only when its file is there, so a page added before the script is run again simply has none.
 */
final class KidsPreviews
{
    public const DIR = 'images/kids';

    /**
     * What the script draws: address => [family, name on the picture, the page's own line, is it pinned, and for a
     * hub the pages whose sheets it shows]. Single letters and numbers get a sheet and a link picture, but no pin:
     * 36 near-alike pins would crowd the one-a-day queue.
     *
     * @return array<string, array{family:string,name:string,line:string,pin:bool,from:list<string>,lang:string}>
     */
    public static function catalogue(): array
    {
        $out = [];
        $sets = [TracingSheets::ALPHABET, TracingSheets::NUMBERS, TracingSheets::PREWRITING, TracingSheets::CUTTING, TracingSheets::HINDI, TracingSheets::BENGALI_EN, TracingSheets::BENGALI_BN];
        foreach (TracingSheets::pages() as $p) {
            $out[$p['slug']] = ['family' => 'trace', 'name' => self::heading(TracingSheets::class, $p['slug'], $p['title']), 'line' => $p['blurb'], 'pin' => in_array($p['slug'], $sets, true) && $p['slug'] !== TracingSheets::BENGALI_BN, 'from' => [], 'lang' => $p['slug'] === TracingSheets::BENGALI_BN ? 'bn' : 'en'];
        }
        foreach ([[ChartMakers::class, 'chart'], [KidsLearning::class, 'learn'], [KidsPlay::class, 'play'], [DotsAndDays::class, 'dots']] as [$class, $family]) {
            foreach ($class::pages() as $p) {
                $out[$p['slug']] = ['family' => $family, 'name' => self::heading($class, $p['slug'], $p['title']), 'line' => $p['blurb'], 'pin' => true, 'from' => [], 'lang' => 'en'];
            }
        }
        foreach (KidsHub::liveHubs() as $slug) {
            $hub = KidsHub::hub($slug);
            $from = [];
            foreach ($hub['groups'] as $g) {
                foreach ($g['items'] as $it) {
                    isset($out[$it['key']]) && $out[$it['key']]['from'] === [] ? $from[] = $it['key'] : null;
                }
            }
            // one sheet from each of the first groups, so the picture shows the hub's range
            $pick = [];
            foreach ($hub['groups'] as $g) {
                foreach ($g['items'] as $it) {
                    if (in_array($it['key'], $from, true) && ! in_array($it['key'], $pick, true)) {
                        $pick[] = $it['key'];
                        break;
                    }
                }
            }
            $pick = array_slice(array_values(array_unique([...$pick, ...$from])), 0, 3);
            $out[$slug] = ['family' => 'hub', 'name' => (string) $hub['h1'], 'line' => (string) $hub['description'], 'pin' => true, 'from' => $pick, 'lang' => 'en'];
        }
        if (KidsHub::live(KidsHub::url())) {
            $home = is_file($f = resource_path('kids/home.php')) ? (array) require $f : [];
            $out[KidsHub::HOME] = ['family' => 'hub', 'name' => (string) ($home['h1'] ?? 'Free Printables for Kids'), 'line' => (string) ($home['description'] ?? ''), 'pin' => true,
                'from' => array_values(array_filter([TracingSheets::ALPHABET, 'multiplication-chart', 'reward-chart-printable'], fn ($s) => isset($out[$s]))), 'lang' => 'en'];
        }

        return $out;
    }

    /** The page's own heading (its <h1>), which is what the picture is named; the catalogue's short name if it has none. */
    private static function heading(string $class, string $slug, string $short): string
    {
        return (string) rescue(function () use ($class, $slug, $short) {
            $p = match (true) {
                $class === TracingSheets::class && preg_match('/^letter-([a-z])-tracing-worksheet$/', $slug, $m) === 1 => TracingSheets::letterPage($m[1]),
                $class === TracingSheets::class && preg_match('/^number-(\d+)-worksheet$/', $slug, $m) === 1 => TracingSheets::numberPage((int) $m[1]),
                default => $class::load($slug),
            };

            return trim((string) ($p['h1'] ?? '')) ?: $short;
        }, $short, false);
    }

    private static function file(string $path): ?string
    {
        return is_file(public_path($path)) ? asset($path) : null;   // a plain, lasting address: image search keeps what it has indexed
    }

    /** The sheet as it prints (the picture a page shows and the image sitemap lists), or null. */
    public static function image(string $slug): ?string
    {
        return preg_match('/^[a-z0-9-]+$/', $slug) ? self::file(self::DIR.'/'.$slug.'.jpg') : null;
    }

    /** The 1200 x 630 link picture (og:image), or null: the page then keeps the site's English card. */
    public static function share(string $slug): ?string
    {
        return preg_match('/^[a-z0-9-]+$/', $slug) ? self::file('images/og/kids-'.$slug.'.jpg') : null;
    }

    /** [width, height] of the sheet picture, for the <img> (no layout shift), or null. */
    public static function size(string $slug): ?array
    {
        $at = preg_match('/^[a-z0-9-]+$/', $slug) ? @getimagesize(public_path(self::DIR.'/'.$slug.'.jpg')) : false;

        return $at ? [$at[0], $at[1]] : null;
    }

    /** The words under the picture for someone who cannot see it. */
    public static function alt(string $name): string
    {
        return 'Preview of the '.$name.' printable sheet';
    }

    /** For the sitemap: an address list → entries with each page's sheet picture. */
    public static function sitemap(array $locs): array
    {
        return array_map(fn (string $loc) => ['loc' => $loc, 'lastmod' => null, 'image' => self::image(trim((string) parse_url($loc, PHP_URL_PATH), '/')), 'images' => SheetPictures::urls($loc)], $locs);   // D527: and its other sheets
    }
}
