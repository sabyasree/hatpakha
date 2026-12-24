<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fast pages for everyone who isn't signed in (D65). A guest's first visit (no session cookie) to a public
 * page gets no cookies and a short shared-cache lifetime, so Cloudflare can serve the same page from near
 * the reader. Forms on these pages fetch their security token only when used (/csrf-token, never cached).
 * Signed-in readers, writers and editors carry a session cookie, so their pages are never shared.
 * Runs outermost, after the session middleware has added its cookies.
 */
class GuestPageCache
{
    /** Never shared: the desk, accounts, sign-in, writing, search, newsletter links, chat, beacons. */
    public const PRIVATE = ['desk', 'desk/*', 'certificate/*', 'livewire*', 'filament/*', 'account*', 'login*', 'logout', 'register*', 'forgot-password*',
        'reset-password*', 'email/*', 'submit*', 'search*', 'newsletter/*', 'csrf-token', 'chat', 'v/*', 'like/*', 'save/*', 'follow/*', 'up', 'issue-print/*', 'issue-preview/*', 'collection-preview/*',
        'khela/lorai*', 'lekhok-mot/*',
        'printables/*', 'coloring-pages/*/all',
        'pay/*', 'sponsor/*', 'printable-bundles/mine', 'printable-bundles/pdf/*'];   // D473: checkout answers, a buyer's own bundles   // D469: a subscriber's own pack and library   // D328: each player sees their own scores on a challenge link

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // D436: an episode after the free three has two faces (the opening for guests, the whole text for signed-in
        // readers and proved search crawlers), so no shared cache may keep any of them. A first-time guest still leaves
        // without a session cookie, so the rest of the site stays fast for them.
        if ($request->attributes->get('hp.gated')) {
            if (! $request->cookies->has(config('session.cookie')) && ! $request->user()) {
                foreach ($response->headers->getCookies() as $c) {
                    $response->headers->removeCookie($c->getName(), $c->getPath(), $c->getDomain());
                }
            }
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->remove('CDN-Cache-Control');

            return $response;
        }

        if (! $request->isMethodCacheable() || $response->getStatusCode() !== 200 || $request->is(...self::PRIVATE)
            || $request->cookies->has(config('session.cookie')) || $request->user()
            || str_contains((string) $response->headers->get('Cache-Control'), 'no-store')) {
            return $response;
        }
        foreach ($response->headers->getCookies() as $c) {
            $response->headers->removeCookie($c->getName(), $c->getPath(), $c->getDomain());
        }
        // Browsers re-check every time and never show a stale copy (must-revalidate: a reader who has just signed in
        // must not get the guest page they or the app saw a moment ago); Cloudflare may keep it 10 minutes (home and
        // lists 5) and serve it a minute longer while it fetches a new one (CDN-Cache-Control is for Cloudflare only).
        // When the server is down (host maintenance, 521/522 on 2026-11-12), Cloudflare may keep showing its last copy
        // for up to a day instead of an error page (stale-if-error).
        $edge = $request->is('/', 'category/*', 'tag/*', 'archive*', 'aaj', 'english') ? 300 : 600;
        $response->headers->set('Cache-Control', "public, max-age=0, must-revalidate, s-maxage={$edge}");
        // D348 (SEO crawl: uncached pages took ~1.2 s, Google crawls mostly uncached ones): after the 5–10 minutes,
        // Cloudflare answers at once with the copy it has and fetches a fresh one behind it (a piece for a day, lists
        // for an hour), so readers and Google rarely wait for the server; content is still at most one visit behind.
        $swr = $edge === 300 ? 3600 : 86400;
        $response->headers->set('CDN-Cache-Control', "max-age={$edge}, stale-while-revalidate={$swr}, stale-if-error=86400");
        $response->headers->set('Vary', 'Accept-Encoding');

        return $response;
    }
}
