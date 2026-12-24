<?php

namespace App\Support;

/** Absolute URL with the site's trailing-slash policy (docs/SEO.md §1). Laravel's url() strips it. */
final class Url
{
    /**
     * The canonical address of page N of a list (SEO audit, 2026-11-30): the path with its trailing slash and only
     * ?page=N. The whole request address kept other query words (utm_…) and lacked the slash, so it pointed at a redirect.
     */
    public static function page(\Illuminate\Http\Request $request, int $page): string
    {
        return self::to($request->getPathInfo()).'?page='.$page;
    }

    /**
     * What a cache may keep of an address (D482): the path with its query and fragment, never the host. A cached menu that
     * kept whole addresses showed the host of whichever request filled it on every page. Read back with here().
     */
    public static function path(string $url): string
    {
        $p = parse_url($url);
        $path = '/'.ltrim((string) ($p['path'] ?? '/'), '/');

        return $path.(isset($p['query']) ? '?'.$p['query'] : '').(isset($p['fragment']) ? '#'.$p['fragment'] : '');
    }

    /** A cached path (or an address cached before D482) as an address on the host of this request. */
    public static function here(string $cached): string
    {
        return self::to(self::path($cached));
    }

    public static function to(string $path): string
    {
        // A query or fragment stays after the slash: /a/print?size=letter → /a/print/?size=letter
        if (preg_match('/^([^?#]*)([?#].*)$/s', $path, $m)) {
            return self::to($m[1]).$m[2];
        }
        $u = rtrim(url($path), '/');
        // A file (sitemap.xml, feed.rss…) keeps no slash; only the path is checked, so "hatpakha.com" itself gets "/" too.
        $p = (string) parse_url($u, PHP_URL_PATH);

        return preg_match('/\.[a-z0-9]{2,5}$/i', $p) ? $u : $u.'/';
    }
}
