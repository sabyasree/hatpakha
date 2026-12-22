<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * D464 (owner, 2026-12-22: the host's database refused connections for twelve minutes and every page failed): a guest's
 * page is kept as a small file each time it is drawn, and when the database has no room (the 503 of bootstrap/app.php,
 * marked X-HP-Busy) the guest gets that last copy, not "back in a moment". Only pages GuestPageCache already shares with
 * every guest are kept (never a signed-in page, the desk, an account, a gated episode), so a copy holds nothing private.
 * The copy carries the security policy it was drawn with, because its scripts are signed for that policy.
 * Runs outermost in the web group: it needs neither the session nor the database.
 */
class StaleCopy
{
    /** A copy is written again when it is older than this (seconds). */
    public const REFRESH = 3 * 3600;

    /** A copy older than this is never shown (seconds); the daily clean-up removes it. */
    public const MAX_AGE = 7 * 86400;

    public const MAX_BYTES = 800_000;

    /** Query keys that do not change a page. */
    private const IGNORED = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid', 'ref'];

    /** Tests point this at a folder of their own; without it the tests keep no copies. */
    public static ?string $folder = null;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (self::$folder === null && app()->runningUnitTests()) {
            return $response;
        }
        try {
            if ($response->headers->has('X-HP-Busy')) {
                $response->headers->remove('X-HP-Busy');

                return $this->saved($request) ?? $response;
            }
            $this->keep($request, $response);
        } catch (Throwable) {
            // a copy is a help, never a reason for a page to fail
        }

        return $response;
    }

    public static function dir(): string
    {
        return self::$folder ?? storage_path('app/private/stale-copies');
    }

    /** The file of a page, or null when the address is not one that is kept. */
    public static function file(Request $request): ?string
    {
        if (! $request->isMethod('GET') || array_diff(array_keys($request->query()), self::IGNORED) !== []) {
            return null;
        }
        $key = sha1($request->getHost().'|'.$request->getPathInfo());

        return self::dir().'/'.substr($key, 0, 2).'/'.$key.'.gz';
    }

    private function keep(Request $request, Response $response): void
    {
        if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Cache-Control'), 'public')
            || ! str_contains((string) $response->headers->get('CDN-Cache-Control'), 'stale-if-error')
            || ! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            || $request->cookies->has(config('session.cookie')) || ! ($file = self::file($request))) {
            return;
        }
        if (is_file($file) && filemtime($file) > time() - self::REFRESH) {
            return;
        }
        $body = (string) $response->getContent();
        if ($body === '' || strlen($body) > self::MAX_BYTES) {
            return;
        }
        if (! is_dir(dirname($file))) {
            @mkdir(dirname($file), 0755, true);
        }
        $data = gzencode(json_encode(['csp' => $response->headers->get('Content-Security-Policy'), 'robots' => $response->headers->get('X-Robots-Tag'), 'body' => $body], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 6);
        $tmp = $file.'.'.bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $data) !== false) {
            @rename($tmp, $file);
        }
    }

    private function saved(Request $request): ?Response
    {
        if ($request->cookies->has(config('session.cookie')) || ! ($file = self::file($request)) || ! is_file($file) || filemtime($file) < time() - self::MAX_AGE) {
            return null;
        }
        $d = json_decode((string) gzdecode((string) file_get_contents($file)), true);
        if (! is_array($d) || ! is_string($d['body'] ?? null) || $d['body'] === '') {
            return null;
        }
        $headers = ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store', 'X-HP-Stale' => '1'];
        if (is_string($d['csp'] ?? null)) {
            $headers['Content-Security-Policy'] = $d['csp'];
        }
        if (is_string($d['robots'] ?? null)) {
            $headers['X-Robots-Tag'] = $d['robots'];
        }

        return new \Illuminate\Http\Response($d['body'], 200, $headers);
    }

    /** The daily clean-up: copies nobody may be shown any more. Returns how many were removed. */
    public static function prune(): int
    {
        $n = 0;
        foreach (glob(self::dir().'/*/*') ?: [] as $f) {
            if (is_file($f) && filemtime($f) < time() - self::MAX_AGE && @unlink($f)) {
                $n++;
            }
        }

        return $n;
    }
}
