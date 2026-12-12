<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * D312: tell Bing (and the engines that share IndexNow) at once when a new page goes live, instead of waiting for a
 * crawl. Free, no account, no package: one POST. The key is derived from the app key and served at /indexnow.txt, as
 * the protocol asks (it is public by design). Only on the live site; never more than 100 addresses at a time.
 */
final class IndexNow
{
    public static function key(): string
    {
        return substr(hash('sha256', 'indexnow|'.config('app.key')), 0, 32);
    }

    /**
     * D349 (owner: "yes"): literary pieces too, not only the reference pages. Every ten minutes, the pieces that went
     * live (scheduled ones go live without a save) or whose words changed since the last run, with the home page.
     */
    public static function newPieces(): int
    {
        $since = ($last = \App\Models\Setting::get('indexnow.pieces')) ? \Illuminate\Support\Carbon::parse($last) : now()->subMinutes(15);
        $now = now();
        $urls = \App\Models\Post::published()->where('noindex', false)
            ->where(fn ($q) => $q->whereBetween('published_at', [$since, $now])->orWhereBetween('content_modified_at', [$since, $now]))
            ->limit(99)->get()->reject->isTextless()->map->url()->values()->all();
        if ($urls && ! self::ping([...$urls, Url::to('/')])) {
            return 0;   // not sent (staging, or the call failed): the same window is tried again next time
        }
        \App\Models\Setting::put('indexnow.pieces', $now->toIso8601String());

        return count($urls);
    }

    /**
     * D419 (Bing Webmaster, 2026-12-12: "/bangla-typing/ was not submitted via IndexNow"): the pages that are not
     * pieces (tools, the learning course, calendars, guides, greetings…) were only sent when a desk job published one;
     * a page that came with a release was never sent. Once a day every address of sitemap-pages.xml that has not been
     * sent yet, or whose date has changed since, goes out; what was sent is remembered by a short fingerprint.
     */
    public static function pages(): int
    {
        if (! Ads::liveSite() || app()->runningUnitTests() && ! config('services.indexnow.test')) {
            return 0;
        }
        $xml = rescue(fn () => (string) app(\App\Http\Controllers\SitemapController::class)->show('pages')->getContent(), '', false);
        preg_match_all('~<url><loc>([^<]+)</loc>(?:<lastmod>([^<]*)</lastmod>)?~', $xml, $m, PREG_SET_ORDER);
        $sent = array_flip((array) json_decode((string) \App\Models\Setting::get('indexnow.pages'), true));
        $new = [];
        foreach ($m as $row) {
            $mark = substr(sha1($row[1].'|'.($row[2] ?? '')), 0, 12);
            if (! isset($sent[$mark])) {
                $new[$mark] = html_entity_decode($row[1], ENT_QUOTES | ENT_XML1);
            }
        }
        $done = 0;
        foreach (array_chunk($new, 100, true) as $chunk) {
            if (! self::ping(array_values($chunk))) {
                break;   // tried again tomorrow
            }
            $sent += array_flip(array_keys($chunk));
            $done += count($chunk);
        }
        if ($done) {
            \App\Models\Setting::put('indexnow.pages', (string) json_encode(array_slice(array_keys($sent), -3000)));
        }

        return $done;
    }

    /** @param list<string> $urls */
    public static function ping(array $urls): bool
    {
        $urls = array_values(array_unique(array_filter($urls)));
        if ($urls === [] || ! Ads::liveSite() || app()->runningUnitTests() && ! config('services.indexnow.test')) {
            return false;
        }
        $res = rescue(fn () => Http::timeout(10)->post('https://api.indexnow.org/indexnow', [
            'host' => parse_url(Url::to('/'), PHP_URL_HOST), 'key' => self::key(), 'keyLocation' => rtrim(Url::to('/'), '/').'/indexnow.txt',
            'urlList' => array_slice($urls, 0, 100),
        ]), null, false);
        \App\Models\AuditLog::record('indexnow.ping', null, ['count' => count($urls), 'status' => $res?->status()]);

        return (bool) $res?->successful();
    }
}
