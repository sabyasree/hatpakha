<?php

namespace Tests\Feature;

use App\Ai\JanunDesk;
use App\Models\JanunPage;
use App\Support\JanunPlan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** D411: the সাহিত্যের পাঠ pages, written and checked in the coding session, arrive by migration and go live on the next run. */
class JanunSahityoTest extends TestCase
{
    use RefreshDatabase;

    private function files(): array
    {
        $out = [];
        foreach (glob(database_path('data/janun-sahityo/*.json')) as $f) {
            $out[basename($f, '.json')] = json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
        }

        return $out;
    }

    public function test_every_planned_page_has_a_well_formed_file(): void
    {
        $planned = collect(JanunPlan::PAGES)->filter(fn ($p) => $p[0] === 'sahityo')->keys()->sort()->values()->all();
        $files = $this->files();
        $this->assertSame($planned, collect($files)->keys()->sort()->values()->all());

        foreach ($files as $key => $d) {
            $this->assertSame($key, $d['key']);
            $this->assertSame([], array_diff(['key', 'description', 'intro', 'facts', 'sections', 'faq', 'sources', 'checked'], array_keys($d)), $key);
            $this->assertLessThanOrEqual(160, mb_strlen($d['description']), $key);
            $this->assertGreaterThanOrEqual(70, mb_strlen($d['description']), $key);
            $this->assertGreaterThanOrEqual(4, count($d['sections']), $key);
            $this->assertGreaterThanOrEqual(3, count($d['faq']), $key);
            $this->assertNotEmpty($d['sources'], $key);
            $this->assertNotEmpty($d['checked'], $key);
            $this->assertFalse(JanunDesk::thin(new JanunPage(['kind' => 'guide', 'title' => JanunPlan::PAGES[$key][3]]), $d), $key);
            foreach ($d['sections'] as $s) {
                $this->assertSame([], $s['mantras'] ?? [], $key);
                $this->assertTrue(filled($s['heading']) && (! empty($s['paragraphs']) || ! empty($s['steps'])), $key.': '.$s['heading']);
            }
            $text = json_encode(array_diff_key($d, ['checked' => 1, 'sources' => 1]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->assertDoesNotMatchRegularExpression('~<[a-z/]|\*\*|\[[^\]]*\]\(|https?://~i', $text, $key.': plain text only');
            $this->assertDoesNotMatchRegularExpression('/\bAI\b|কৃত্রিম বুদ্ধিমত্তা/u', $text, $key);
            if (str_contains(JanunPlan::PAGES[$key][5], 'hatpakha.com/submit')) {
                $this->assertStringContainsString('hatpakha.com/submit', $text, $key.': ends with the way to send writing');
            }
        }
    }

    public function test_the_migration_publishes_them_and_leaves_a_live_page_alone(): void
    {
        Http::fake();
        Carbon::setTestNow('2026-12-11 12:00:00');
        JanunDesk::seed();
        $live = JanunPage::where('key', 'charyapad')->first();
        $live->forceFill(['status' => 'published', 'publish_at' => now()->subDay(), 'body' => ['intro' => 'আগের লেখা', 'sections' => []]])->save();

        $m = require database_path('migrations/2026_12_11_000400_janun_sahityo_pages.php');
        $m->up();
        $this->assertSame(0, JanunPage::where('section', 'sahityo')->where('status', 'published')->where('key', '!=', 'charyapad')->count(), 'a test database is left alone');
        $this->assertSame(25, $m->load());
        $this->assertSame(0, $m->load(), 'twice is harmless');

        $this->assertSame('আগের লেখা', $live->fresh()->body['intro'], 'a live page is left alone');
        $p = JanunPage::where('key', 'chhondo')->first();
        $this->assertSame('published', $p->status);
        $this->assertArrayNotHasKey('checked', $p->body);
        $this->assertNotEmpty($p->check['claims']);
        $this->assertSame(0, JanunPage::where('section', 'sahityo')->where('status', 'planned')->count(), 'nothing is left for the AI desk to write');
        $this->assertSame('', \App\Filament\Pages\JanunBoard::reason($p), 'the desk board can explain these pages (nothing removed, nothing held)');

        $this->get('/janun/sahityo/')->assertOk()->assertSee($p->title);
        $this->get($p->url())->assertOk()->assertSee($p->body['intro'])->assertSee($p->body['sections'][0]['heading']);
        $this->get('/janun/')->assertOk()->assertSee('সাহিত্যের পাঠ: সব ২৬টি পাতা');
    }
}
