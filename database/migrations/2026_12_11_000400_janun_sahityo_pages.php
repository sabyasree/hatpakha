<?php

use App\Models\AuditLog;
use App\Models\JanunPage;
use App\Support\JanunPlan;
use Illuminate\Database\Migrations\Migration;

/**
 * D411 (owner, 2026-12-11: "The guide pages, you write here with fact check and do a migration there. No need to use
 * AI there to write the pages."). The সাহিত্যের পাঠ pages of D407 were written and checked on the web in the coding
 * session; each is a JSON file in database/data/janun-sahityo/. They are published here, at once (owner: "merge all
 * 27 guides"), without waiting for the desk's ten-minute run or its switch, and the search engines are told (IndexNow,
 * live site only). A page already live is not touched (it may have been edited since); a key not in the plan is
 * skipped. The tests call load() themselves; a test database is otherwise left empty.
 */
return new class extends Migration
{
    public const DIR = 'data/janun-sahityo';

    public function up(): void
    {
        if (! app()->runningUnitTests()) {
            $this->load();
        }
    }

    public function load(): int
    {
        $urls = [];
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
                'body' => $body, 'status' => 'published', 'publish_at' => now(), 'checked_at' => now(),
                'check' => ['by' => 'written and checked in the coding session (D411)', 'claims' => $checked, 'problems' => [], 'removed' => 0],
            ])->save();
            $urls[] = $p->url();
        }
        if ($urls) {
            cache()->forget('janun:any');
            rescue(fn () => \App\Support\IndexNow::ping([...$urls, \App\Support\Url::to('/janun/sahityo'), \App\Support\Url::to('/janun')]), null, false);
            AuditLog::record('janun.sahityo_loaded', null, ['count' => count($urls)]);
        }

        return count($urls);
    }

    public function down(): void {}
};
