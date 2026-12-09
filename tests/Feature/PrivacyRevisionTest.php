<?php

namespace Tests\Feature;

use App\Console\Commands\BackupDatabase;
use App\Models\EditorTask;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** D400 (owner, 2026-12-09): the privacy policy in 16 sections, the terms to match, and what the policy promises to delete. */
class PrivacyRevisionTest extends TestCase
{
    use RefreshDatabase;

    private function run2(): void
    {
        (require base_path('database/migrations/2026_12_10_000200_privacy_policy_revised.php'))->up();
    }

    public function test_the_approved_text_replaces_the_privacy_page_even_after_a_desk_edit(): void
    {
        $page = Page::updateOrCreate(['slug' => 'privacy-policy'], ['title' => 'গোপনীয়তা নীতি', 'status' => 'published', 'body_html' => '<p>পুরনো কথা।</p>']);
        $page->forceFill(['edited_in_desk_at' => now()])->save();
        $this->run2();
        $html = (string) $page->fresh()->body_html;
        $this->assertStringNotContainsString('পুরনো কথা।', $html);
        $this->assertStringContainsString('১৬. অভিযোগ ও যোগাযোগ', $html);
        $this->assertNull($page->fresh()->edited_in_desk_at);
        $this->get('/privacy-policy/')->assertOk()->assertSee('সংক্ষেপে')->assertSee('অভিযোগ আধিকারিক (Grievance Officer)')
            ->assertSee('<table>', false)->assertSee('সর্বশেষ সংশোধন ও কার্যকর:', false);
    }

    public function test_the_terms_get_the_account_and_complaint_lines_and_a_desk_edit_keeps_its_words(): void
    {
        Page::updateOrCreate(['slug' => 'terms-conditions'], ['title' => 'শর্তাবলি', 'status' => 'published', 'body_html' => '<p>পুরনো শর্ত।</p>']);
        $this->run2();
        $this->get('/terms-conditions/')->assertOk()->assertSee('১১. অভিযোগ')->assertSee('১২. শর্তে বদল ও আইন')
            ->assertSee('১৩-র কম বয়সির লেখা পাঠাবেন অভিভাবক নিজে')->assertDontSee('হালনাগাদ');

        $terms = Page::where('slug', 'terms-conditions')->firstOrFail();
        $terms->forceFill(['edited_in_desk_at' => now(), 'body_html' => '<p><em>সর্বশেষ হালনাগাদ: ১ জানুয়ারি</em></p><p>নিজের কথা।</p><h2>৫. অ্যাকাউন্ট</h2><p>সঠিক নাম দিন।</p><h2>১১. শর্তে বদল ও আইন</h2><p>ভারতের আইন।</p>'])->save();
        $this->run2();
        $html = (string) $terms->fresh()->body_html;
        $this->assertStringContainsString('নিজের কথা।', $html);
        $this->assertStringContainsString('সর্বশেষ সংশোধন: ১ জানুয়ারি', $html);
        $this->assertLessThan(strpos($html, 'অ্যাকাউন্ট খোলার সময়'), strpos($html, 'সঠিক নাম দিন।'));
        $this->assertLessThan(strpos($html, '১২. শর্তে বদল'), strpos($html, '১১. অভিযোগ'));
        $this->run2();
        $this->assertSame(1, substr_count((string) $terms->fresh()->body_html, '১১. অভিযোগ'), 'Never twice');
    }

    public function test_newsletter_clicks_and_answered_chat_questions_go_after_a_year(): void
    {
        Carbon::setTestNow('2026-12-10 03:45:00');
        $letter = DB::table('newsletters')->insertGetId(['subject' => 'চিঠি', 'created_at' => '2025-01-01 00:00:00', 'updated_at' => '2025-01-01 00:00:00']);
        DB::table('newsletter_clicks')->insert([
            ['newsletter_id' => $letter, 'delivery_id' => 1, 'link' => 'home', 'created_at' => '2025-12-01 00:00:00'],
            ['newsletter_id' => $letter, 'delivery_id' => 2, 'link' => 'home', 'created_at' => '2026-06-01 00:00:00'],
        ]);
        $old = EditorTask::create(['title' => 'প্রশ্ন', 'type' => 'question', 'status' => 'done', 'done_at' => '2025-12-01 00:00:00']);
        $recent = EditorTask::create(['title' => 'প্রশ্ন', 'type' => 'question', 'status' => 'done', 'done_at' => '2026-06-01 00:00:00']);
        $waiting = EditorTask::create(['title' => 'প্রশ্ন', 'type' => 'question', 'status' => 'open']);
        $other = EditorTask::create(['title' => 'প্রশ্ন', 'type' => 'review', 'status' => 'done', 'done_at' => '2024-01-01 00:00:00']);

        \App\Support\Retention::prune();
        $this->assertSame([2], DB::table('newsletter_clicks')->pluck('delivery_id')->all());
        $this->assertSame([$recent->id, $waiting->id, $other->id], EditorTask::orderBy('id')->pluck('id')->diff([$old->id])->values()->all());
        $this->assertNull(EditorTask::find($old->id));
    }

    public function test_backups_older_than_thirty_days_go_but_never_the_last_one(): void
    {
        Carbon::setTestNow('2026-12-10 03:00:00');
        $dir = storage_path('framework/testing/backups-'.uniqid());
        mkdir($dir, 0700, true);
        foreach (['db-20261205-024000-nightly', 'db-20261101-100000-predeploy', 'db-20261020-100000-predeploy'] as $name) {
            touch($dir.'/'.$name.'.sql.gz');
        }
        BackupDatabase::dropOld($dir);
        $this->assertSame(['db-20261205-024000-nightly.sql.gz'], array_values(array_map('basename', glob($dir.'/*.sql.gz'))));

        unlink($dir.'/db-20261205-024000-nightly.sql.gz');
        touch($dir.'/db-20261001-100000-predeploy.sql.gz');
        touch($dir.'/db-20260901-100000-nightly.sql.gz');
        BackupDatabase::dropOld($dir);
        $this->assertSame(['db-20261001-100000-predeploy.sql.gz'], array_values(array_map('basename', glob($dir.'/*.sql.gz'))), 'The newest stays');
        array_map('unlink', glob($dir.'/*'));
        rmdir($dir);
    }
}
