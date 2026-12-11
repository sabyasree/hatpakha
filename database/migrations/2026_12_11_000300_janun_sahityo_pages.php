<?php

use App\Models\AuditLog;
use App\Models\JanunPage;
use App\Support\JanunPlan;
use Illuminate\Database\Migrations\Migration;

/**
 * D411 (owner, 2026-12-11: "The guide pages, you write here with fact check and do a migration there. No need to use
 * AI there to write the pages."). The সাহিত্যের পাঠ pages of D407 were written and checked on the web in the coding
 * session; each is a JSON file in database/data/janun-sahityo/. They get the status "scheduled" for now, so the
 * five-minute run publishes them, tells the search engines (IndexNow) and opens /janun/sahityo/, as for every page.
 * A page already live is not touched (it may have been edited since); a key not in the plan is skipped.
 */
return new class extends Migration
{
    public const DIR = 'data/janun-sahityo';

    public function up(): void
    {
        if (! JanunPage::query()->exists()) {
            return;
        }
        \App\Ai\JanunDesk::seed();
        foreach (glob(database_path(self::DIR.'/*.json')) ?: [] as $file) {
            $d = json_decode((string) file_get_contents($file), true);
            $key = (string) ($d['key'] ?? '');
            if (! is_array($d) || ! isset(JanunPlan::PAGES[$key])) {
                continue;
            }
            [$section, $kind, $slug, $title, $seoTitle] = JanunPlan::PAGES[$key];
            $p = JanunPage::firstOrNew(['key' => $key]);
            if ($p->exists && $p->status === 'published') {
                continue;
            }
            $checked = (array) ($d['checked'] ?? []);
            $body = array_diff_key($d, array_flip(['key', 'checked']));
            $p->forceFill([
                'section' => $section, 'kind' => $kind, 'slug' => $slug, 'title' => $title, 'seo_title' => $seoTitle,
                'seo_description' => JanunPlan::clip((string) ($d['description'] ?? '')) ?: null,
                'body' => $body, 'status' => 'scheduled', 'publish_at' => now(), 'checked_at' => now(),
                'check' => ['by' => 'written and checked in the coding session (D411)', 'claims' => $checked, 'problems' => [], 'removed' => 0],
            ])->save();
        }
        cache()->forget('janun:any');
        AuditLog::record('janun.sahityo_loaded', null, ['count' => JanunPage::where('section', 'sahityo')->where('status', 'scheduled')->count()]);
    }

    public function down(): void {}
};
