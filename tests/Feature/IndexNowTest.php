<?php

namespace Tests\Feature;

use App\Support\IndexNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** D349: Bing and the other IndexNow engines hear of a piece the moment it is live (D312 did reference pages only). */
class IndexNowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pieces_going_live_are_announced_once(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00'));
        Http::fake(['api.indexnow.org/*' => Http::response('', 200)]);
        $this->makePost(['slug' => 'notun', 'title' => 'নতুন', 'published_at' => now()->subMinutes(5)]);
        $this->makePost(['slug' => 'puron', 'title' => 'পুরোনো', 'published_at' => now()->subYear()]);

        config(['services.indexnow.test' => false]);
        $this->assertSame(0, IndexNow::newPieces(), 'nothing is sent from a test or staging');
        Http::assertNothingSent();

        config(['app.url' => 'https://hatpakha.com', 'services.indexnow.test' => true]);
        \Illuminate\Support\Facades\URL::forceRootUrl('https://hatpakha.com');   // as on the live server
        \Illuminate\Support\Facades\URL::forceScheme('https');
        $this->assertSame(1, IndexNow::newPieces());
        Http::assertSent(fn ($r) => str_contains(json_encode($r['urlList']), 'notun') && ! str_contains(json_encode($r['urlList']), 'puron'));
        Carbon::setTestNow(now()->addMinutes(10));
        $this->assertSame(0, IndexNow::newPieces(), 'not sent twice');
        \Illuminate\Support\Facades\URL::forceRootUrl(null);
        \Illuminate\Support\Facades\URL::forceScheme(null);
    }

    /** D419: pages that are not pieces (tools, the course, calendars) are sent once, and again only when their date changes. */
    public function test_the_other_pages_are_sent_once_and_new_ones_later(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 04:10:00', 'Asia/Kolkata'));
        Http::fake(['api.indexnow.org/*' => Http::response('', 200)]);

        config(['services.indexnow.test' => false]);
        $this->assertSame(0, IndexNow::pages(), 'nothing is sent from a test or staging');
        Http::assertNothingSent();

        config(['app.url' => 'https://hatpakha.com', 'services.indexnow.test' => true]);
        \Illuminate\Support\Facades\URL::forceRootUrl('https://hatpakha.com');
        \Illuminate\Support\Facades\URL::forceScheme('https');
        $first = IndexNow::pages();
        $this->assertGreaterThan(10, $first);
        Http::assertSent(fn ($r) => in_array('https://hatpakha.com/bangla-typing/', $r['urlList'], true) && count($r['urlList']) <= 100);
        $calls = count(Http::recorded());
        $this->assertSame((int) ceil($first / 100), $calls);

        $this->assertSame(0, IndexNow::pages(), 'not sent twice');
        $this->assertCount($calls, Http::recorded());
        \Illuminate\Support\Facades\URL::forceRootUrl(null);
        \Illuminate\Support\Facades\URL::forceScheme(null);
    }
}
