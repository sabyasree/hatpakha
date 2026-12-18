<?php

namespace App\Database;

use Illuminate\Database\Connectors\MySqlConnector;
use Throwable;

/**
 * 2026-12-18 (owner sent the live log: "Operation not permitted", "Too many connections" and "Resource temporarily
 * unavailable" about 4,400 times in five weeks, always in bursts of a few minutes while crawlers opened many pages at
 * once). The host allows only so many connections at a time; a moment later there is room again. So a refused
 * connection is tried twice more after a short wait before the page gives up.
 */
class PatientMySqlConnector extends MySqlConnector
{
    /** Waits before the second and third try, in thousandths of a second. */
    public const WAITS = [250, 600];

    public function createConnection($dsn, array $config, array $options)
    {
        $try = 0;
        while (true) {
            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (Throwable $e) {
                if (! self::busy($e) || ! isset(self::WAITS[$try])) {
                    throw $e;
                }
                usleep(self::WAITS[$try++] * 1000);
            }
        }
    }

    /** The server is there but has no room, or is restarting: worth a second try. A wrong password is not. */
    public static function busy(Throwable $e): bool
    {
        $m = $e->getMessage();

        return str_contains($m, '[2002]') || str_contains($m, '[1040]') || str_contains($m, 'Too many connections')
            || str_contains($m, '[1203]') || str_contains($m, 'max_user_connections');
    }
}
