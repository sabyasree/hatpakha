<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * D436: is this visitor really Google's or Bing's search crawler? The name in the User-Agent is only a claim; the
 * address must answer to the engine's own domain (reverse DNS) and that name must lead back to the same address
 * (forward confirm), the check both engines publish. The answer is kept per address for a day (a scalar, D18).
 */
final class SearchCrawler
{
    /** Name in the User-Agent => the domains its addresses answer to. */
    private const ENGINES = ['googlebot' => ['.googlebot.com', '.google.com'], 'bingbot' => ['.search.msn.com']];

    /** @var (callable(string): ?string)|null  address => host name (tests replace the DNS) */
    private static $reverse = null;

    /** @var (callable(string): list<string>)|null  host name => addresses */
    private static $forward = null;

    public static function verified(Request $request): bool
    {
        $domains = self::claimed((string) $request->userAgent());
        $ip = (string) $request->ip();
        if ($domains === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        return Cache::remember('crawler.'.sha1($ip.'|'.implode(',', $domains)), 86400, fn () => self::lookUp($ip, $domains) ? 1 : 0) === 1;
    }

    /** The engine's domains when the User-Agent says it is one of the two crawlers, else null. */
    private static function claimed(string $ua): ?array
    {
        foreach (self::ENGINES as $name => $domains) {
            if (stripos($ua, $name) !== false) {
                return $domains;
            }
        }

        return null;
    }

    private static function lookUp(string $ip, array $domains): bool
    {
        $host = strtolower(rtrim((string) (self::$reverse ? (self::$reverse)($ip) : self::reverseDns($ip)), '.'));
        if ($host === '' || $host === $ip || ! array_filter($domains, fn ($d) => str_ends_with($host, $d))) {
            return false;
        }
        $back = self::$forward ? (self::$forward)($host) : self::forwardDns($host);

        return in_array(inet_pton($ip), array_filter(array_map(fn ($a) => @inet_pton((string) $a), (array) $back)), true);
    }

    private static function reverseDns(string $ip): ?string
    {
        $host = @gethostbyaddr($ip);

        return is_string($host) ? $host : null;
    }

    /** @return list<string> */
    private static function forwardDns(string $host): array
    {
        $out = (array) (@gethostbynamel($host) ?: []);
        foreach ((array) (@dns_get_record($host, DNS_AAAA) ?: []) as $r) {
            $out[] = (string) ($r['ipv6'] ?? '');
        }

        return array_values(array_filter($out));
    }

    /** Tests: answer the two lookups without the network. Call with no arguments to put the real DNS back. */
    public static function fake(?callable $reverse = null, ?callable $forward = null): void
    {
        self::$reverse = $reverse;
        self::$forward = $forward;
    }
}
