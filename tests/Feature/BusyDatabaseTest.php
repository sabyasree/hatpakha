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
}
