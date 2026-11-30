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
}
