<?php

namespace Tests\Feature;

use App\Ai\Claude;
use App\Ai\SearchReport;
use App\Models\EditorTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** D333: the weekly Google search report on আজকের কাজ, with drafted titles that wait for the owner. */
class SearchReportTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Claude::$fake = null;
        parent::tearDown();
    }

    private function account(): string
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $pem);

        return base64_encode(json_encode(['client_email' => 'reader@hatpakha.iam.gserviceaccount.com', 'private_key' => $pem]));
    }

    private function row(string $q, string $page, int $clicks, int $shown, float $pos): array
    {
        return ['query' => $q, 'page' => $page, 'clicks' => $clicks, 'impressions' => $shown, 'ctr' => round($clicks / max(1, $shown) * 100, 1), 'position' => $pos];
    }

    public function test_searches_are_sorted_into_the_right_groups(): void
    {
        $u = 'https://hatpakha.com/';
        $days = [];
        foreach (range(1, 14) as $i) {
            $days[] = ['date' => sprintf('2026-11-%02d', $i), 'clicks' => $i <= 7 ? 1 : 3, 'impressions' => $i <= 7 ? 10 : 20];
        }
        $r = SearchReport::analyse([
            $this->row('bangla kobita', $u.'category/poetry/', 40, 900, 5.2),
            $this->row('bhuter golpo', $u.'bhoy/', 2, 300, 14.0),              // page 2: almost there
            $this->row('bhuter golpo', $u.'category/short-stories/', 0, 50, 22.0),   // the same search, a worse page
            $this->row('shobdojobdo', $u.'khela/shobdojobdo/', 0, 200, 3.1),   // first page, nobody opens
            $this->row('bangla news', $u, 0, 40, 55.0),                         // no fitting page
            $this->row('rare search', $u.'x/', 0, 2, 60.0),                     // too few to count
        ], $days);

        $this->assertSame(['clicks' => 21, 'impressions' => 140, 'clicks_before' => 7, 'impressions_before' => 70], $r['week']);
        $this->assertSame('bangla kobita', $r['top'][0]['query']);
        $this->assertSame(['bhuter golpo'], array_column($r['near'], 'query'));
        $this->assertSame($u.'bhoy/', $r['near'][0]['page'], 'The best page for a search');
        $this->assertSame(350, $r['near'][0]['impressions'], 'Showings of a search are added up');
        $this->assertSame(['shobdojobdo'], array_column($r['unclicked'], 'query'));
        $this->assertSame(['bangla news'], array_column($r['missing'], 'query'));
    }

    public function test_nothing_runs_without_search_console(): void
    {
        Http::fake();
        $this->assertNull(SearchReport::weekly());
        Http::assertNothingSent();
        $this->assertSame(0, EditorTask::count());
    }

    public function test_the_weekly_report_drafts_titles_that_wait_for_the_owner(): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k', 'services.google.service_account' => $this->account(),
            'services.google.search_console_site' => 'sc-domain:hatpakha.com']);
        Cache::flush();
        $post = $this->makePost(['slug' => 'bhoy', 'title' => 'ভয়ের রাত', 'seo_title' => 'ভয়ের রাত']);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            'www.googleapis.com/webmasters/*' => fn (Request $r) => Http::response(['rows' => $r['dimensions'] === ['date']
                ? [['keys' => ['2026-11-20'], 'clicks' => 5, 'impressions' => 100, 'ctr' => 0.05, 'position' => 9]]
                : [['keys' => ['bhuter golpo', 'https://hatpakha.com/bhoy/'], 'clicks' => 1, 'impressions' => 300, 'ctr' => 0.003, 'position' => 12.4],
                    ['keys' => ['bangla khela', 'https://hatpakha.com/khela/aaj/'], 'clicks' => 0, 'impressions' => 80, 'ctr' => 0, 'position' => 18]]]),
        ]);
        $asked = null;
        Claude::$fake = function ($purpose, $user) use (&$asked) {
            $asked = $user;

            return ['seo_title' => 'ভয়ের রাত: ভূতের গল্প', 'seo_description' => 'এক গ্রামের রাতের ভূতের গল্প।', 'keyphrase' => 'ভূতের গল্প',
                'tags' => [], 'image_alt' => '', 'share_text' => 'পড়ুন।', 'related_ids' => []];
        };

        $task = SearchReport::weekly();

        $this->assertNotNull($task);
        $this->assertSame('search_report', $task->type);
        $this->assertStringContainsString('bhuter golpo', (string) $asked, 'The SEO expert is told what people searched');
        $post->refresh();
        $this->assertSame('ভয়ের রাত', $post->seo_title, 'Never applied by itself');
        $this->assertSame('ভয়ের রাত: ভূতের গল্প', $post->seo_proposal['seo_title']);
        $this->assertSame([$post->id], array_column($task->payload['drafted'], 'post'));
        $this->assertSame(['bhuter golpo', 'bangla khela'], array_column($task->payload['near'], 'query'), 'Site pages are listed too');

        // next week's report replaces this one
        $post->forceFill(['seo_proposal' => null])->saveQuietly();
        SearchReport::weekly();
        $this->assertSame(1, EditorTask::where('type', 'search_report')->where('status', 'open')->count());

        // the owner reads it on আজকের কাজ
        $html = view('filament.editor-task', ['task' => EditorTask::where('type', 'search_report')->where('status', 'open')->first()])->render();
        $this->assertStringContainsString('bhuter golpo', $html);
        $this->assertStringContainsString('ভয়ের রাত', $html);
    }
}
