<?php

namespace Tests\Feature;

use App\Database\PatientMySqlConnector;
use Tests\TestCase;

/** 2026-12-18: a database with no room is tried again, and a page that still cannot be drawn says "back in a moment". */
class BusyDatabaseTest extends TestCase
{
    public function test_the_site_uses_the_patient_connector(): void
    {
        $this->assertInstanceOf(PatientMySqlConnector::class, app('db.connector.mysql'));
    }

    public function test_only_a_full_or_restarting_server_is_tried_again(): void
    {
        $this->assertTrue(PatientMySqlConnector::busy(new \PDOException('SQLSTATE[HY000] [2002] Operation not permitted')));
        $this->assertTrue(PatientMySqlConnector::busy(new \PDOException('SQLSTATE[08004] [1040] Too many connections')));
        $this->assertTrue(PatientMySqlConnector::busy(new \PDOException('SQLSTATE[HY000] [2002] Resource temporarily unavailable')));
        $this->assertFalse(PatientMySqlConnector::busy(new \PDOException("SQLSTATE[HY000] [1045] Access denied for user 'x'@'localhost'")));
        $this->assertFalse(PatientMySqlConnector::busy(new \PDOException('SQLSTATE[42000]: Syntax error or access violation: 1064')));
    }

    public function test_a_refused_connection_is_tried_three_times_and_then_given_up(): void
    {
        $c = new class extends PatientMySqlConnector
        {
            public int $calls = 0;

            public int $failures = 2;

            protected function createPdoConnection($dsn, $username, $password, $options)
            {
                if ($this->calls++ < $this->failures) {
                    throw new \PDOException('SQLSTATE[HY000] [2002] Operation not permitted');
                }

                return new \PDO('sqlite::memory:');
            }
        };
        $this->assertInstanceOf(\PDO::class, $c->createConnection('x', [], []));
        $this->assertSame(3, $c->calls);

        $c->calls = 0;
        $c->failures = 9;
        try {
            $c->createConnection('x', [], []);
            $this->fail('A server that stays full must give up.');
        } catch (\PDOException) {
            $this->assertSame(3, $c->calls);
        }
    }

    public function test_a_page_that_cannot_reach_the_database_says_back_in_a_moment(): void
    {
        $e = new \Illuminate\Database\QueryException('mysql', 'select 1', [], new \PDOException('SQLSTATE[HY000] [2002] Operation not permitted'));
        $res = app(\Illuminate\Contracts\Debug\ExceptionHandler::class)->render(\Illuminate\Http\Request::create('/kono-lekha/'), $e);
        $this->assertSame(503, $res->getStatusCode());
        $this->assertSame('30', $res->headers->get('Retry-After'));
        $this->assertStringContainsString('হাতপাখা', (string) $res->getContent());
    }

    public function test_robots_keeps_crawlers_off_the_print_sheets(): void
    {
        $this->get('/robots.txt')->assertSee('Disallow: /print/');
    }

    /** D464: a guest gets the last copy of the page while the database has no room; nobody else's page is ever kept. */
    public function test_a_guest_gets_the_last_copy_of_a_page_when_the_database_has_no_room(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-22 10:00:00');
        $dir = sys_get_temp_dir().'/hp-stale-'.bin2hex(random_bytes(4));
        \App\Http\Middleware\StaleCopy::$folder = $dir;
        try {
            $down = false;
            \Illuminate\Support\Facades\Route::middleware('web')->get('/hp-test/purono/pata/', function () use (&$down) {
                if ($down) {
                    throw new \Illuminate\Database\QueryException('mysql', 'select 1', [], new \PDOException('SQLSTATE[HY000] [2002] Operation not permitted'));
                }

                return response('<html><body><script nonce="'.\Illuminate\Support\Facades\Vite::cspNonce().'">1</script>পুরোনো পাতা</body></html>');
            });

            // nothing kept yet: "back in a moment", and the marker is not shown to the world
            $down = true;
            $this->get('/hp-test/purono/pata/')->assertStatus(503)->assertHeaderMissing('X-HP-Busy')->assertHeader('Retry-After', '30');

            $down = false;
            $first = $this->get('/hp-test/purono/pata/')->assertOk();
            $csp = $first->headers->get('Content-Security-Policy');
            $this->assertNotEmpty($csp);
            $this->get('/hp-test/purono/pata/?page=2')->assertOk();                               // an address with its own query is not kept
            $this->assertCount(1, glob($dir.'/*/*.gz'));

            $down = true;
            $copy = $this->get('/hp-test/purono/pata/?utm_source=fb')->assertOk()->assertSee('পুরোনো পাতা')->assertHeader('X-HP-Stale', '1');
            $this->assertSame($csp, $copy->headers->get('Content-Security-Policy'), 'The copy keeps the policy its scripts were signed for');
            $this->assertStringContainsString('no-store', (string) $copy->headers->get('Cache-Control'));
            $this->get('/hp-test/purono/pata/?page=2')->assertStatus(503);
            // someone with a session (signed in, or mid-form) is never given the shared copy
            $this->withUnencryptedCookie(config('session.cookie'), 'x')->get('/hp-test/purono/pata/')->assertStatus(503);

            // a page that is not shared with every guest is never kept
            $down = false;
            $this->flushHeaders();
            $this->withUnencryptedCookie(config('session.cookie'), 'x')->get('/hp-test/purono/pata/')->assertOk();
            $this->get('/login/');
            $this->assertCount(1, glob($dir.'/*/*.gz'));

            // after a week the copy is not shown and the clean-up removes it
            touch(glob($dir.'/*/*.gz')[0], time() - \App\Http\Middleware\StaleCopy::MAX_AGE - 60);
            $down = true;
            $this->withUnencryptedCookies([])->get('/hp-test/purono/pata/');
            $this->assertSame(1, \App\Http\Middleware\StaleCopy::prune());
            $this->assertCount(0, glob($dir.'/*/*.gz'));
        } finally {
            \App\Http\Middleware\StaleCopy::$folder = null;
            \Illuminate\Support\Facades\File::deleteDirectory($dir);
        }
    }
}
