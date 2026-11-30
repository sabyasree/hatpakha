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
