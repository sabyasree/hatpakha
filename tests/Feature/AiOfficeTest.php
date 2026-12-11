<?php

namespace Tests\Feature;

use App\Ai\Team;
use App\Enums\Role;
use App\Filament\Pages\AiOffice;
use App\Models\AiUsage;
use App\Models\TeamRequest;
use App\Models\User;
use App\Support\TeamOffice;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** D414: the AI team's office shows only what the records say: who worked just now, what waits, what it cost and on what. */
class AiOfficeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'UTC'));
        config(['ai.enabled' => true]);
    }

    private function member(array $snap, string $key): array
    {
        return collect($snap['members'])->firstWhere('key', $key);
    }

    public function test_every_member_has_one_seat_and_an_empty_office_shows_no_work_and_no_money(): void
    {
        $seated = collect(TeamOffice::ROOMS)->flatMap(fn ($r) => $r[1])->all();
        $this->assertEqualsCanonicalizing(array_keys(Team::AGENTS), $seated);
        $this->assertSame(count($seated), count(array_unique($seated)));

        $snap = TeamOffice::snapshot();
        $this->assertCount(count(Team::AGENTS), $snap['members']);
        $this->assertSame(0, $snap['team']['working']);
        $this->assertSame(0, $snap['team']['needs']);
        $this->assertEquals(0, $snap['team']['month']);
        foreach ($snap['members'] as $m) {
            $this->assertNotSame('working', $m['state'], $m['key']);
            $this->assertSame([], $m['jobs'], $m['key']);
            $this->assertEquals(0, $m['cost']['month']['usd'], $m['key']);
        }
    }

    public function test_working_means_a_call_in_the_last_minutes_and_money_is_added_from_the_calls(): void
    {
        AiUsage::forceCreate(['purpose' => 'seo_refresh', 'provider' => 'p', 'model' => 'm', 'cost_usd' => 0.10, 'created_at' => now()->subDays(10), 'updated_at' => now()]);
        AiUsage::forceCreate(['purpose' => 'seo', 'provider' => 'p', 'model' => 'm', 'cost_usd' => 0.03, 'created_at' => now()->subDays(3), 'updated_at' => now()]);
        AiUsage::forceCreate(['purpose' => 'proof', 'provider' => 'p', 'model' => 'm', 'cost_usd' => 0.05, 'created_at' => now()->subHours(3), 'updated_at' => now()]);
        AiUsage::forceCreate(['purpose' => 'seo', 'provider' => 'p', 'model' => 'm', 'cost_usd' => 0.02, 'created_at' => now()->subMinutes(2), 'updated_at' => now()]);

        $snap = TeamOffice::snapshot();
        $seo = $this->member($snap, 'seo');
        $this->assertSame('working', $seo['state']);
        $this->assertEqualsWithDelta(0.02, $seo['cost']['today']['usd'], 0.0001);
        $this->assertEqualsWithDelta(0.05, $seo['cost']['week']['usd'], 0.0001);
        $this->assertEqualsWithDelta(0.15, $seo['cost']['month']['usd'], 0.0001);
        $this->assertSame(3, $seo['cost']['month']['jobs']);
        $this->assertSame(Team::PURPOSES['seo_refresh'], $seo['cost']['month']['by'][0]['what']);   // the dearest kind of job first
        $this->assertSame(75, (int) $seo['share']);

        $proof = $this->member($snap, 'proofreader');
        $this->assertSame('resting', $proof['state']);   // three hours ago is not "working"
        $this->assertSame(Team::PURPOSES['proof'], $proof['jobs'][0]['what']);
        $this->assertSame(1, $snap['team']['working']);
        $this->assertEqualsWithDelta(0.20, $snap['team']['month'], 0.0001);

        config(['ai.enabled' => false]);   // AI off: nobody is shown working, whatever the log says
        $this->assertSame(0, TeamOffice::snapshot()['team']['working']);
    }

    public function test_a_question_a_finished_job_and_a_paused_member_show_as_they_are(): void
    {
        TeamRequest::forceCreate(['agent' => 'marketing', 'instruction' => 'একটি পোস্ট', 'status' => 'asking']);
        TeamRequest::forceCreate(['agent' => 'designer', 'instruction' => 'একটি ছবি', 'status' => 'done']);
        TeamRequest::forceCreate(['agent' => 'designer', 'instruction' => 'দেখা হয়েছে', 'status' => 'done', 'seen_at' => now()]);
        Team::setPaused('narrator', true);

        $snap = TeamOffice::snapshot();
        $this->assertSame('asking', $this->member($snap, 'chief')['state']);   // a question comes through the chief
        $this->assertTrue($this->member($snap, 'chief')['needs']);
        $this->assertSame('ready', $this->member($snap, 'designer')['state']);
        $this->assertCount(1, $this->member($snap, 'designer')['requests']);
        $this->assertSame('paused', $this->member($snap, 'narrator')['state']);
        $this->assertSame(2, $snap['team']['needs']);
    }

    public function test_the_month_and_the_day_are_the_owners_and_the_forecast_is_never_under_what_is_spent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 06:00:00', 'Asia/Kolkata'));
        $call = fn (string $at, float $usd) => AiUsage::forceCreate(['purpose' => 'proof', 'provider' => 'p', 'model' => 'm', 'cost_usd' => $usd,
            'created_at' => Carbon::parse($at, 'Asia/Kolkata')->utc(), 'updated_at' => now()]);
        $call('2026-11-20 12:00:00', 9.00);   // November: in neither
        $call('2026-11-30 23:00:00', 1.00);   // last night, still November
        $call('2026-12-01 02:00:00', 0.40);   // today, before 05:30 (UTC would still call this November)

        $snap = TeamOffice::snapshot();
        $this->assertEqualsWithDelta(0.40, $snap['team']['today'], 0.0001);
        $this->assertEqualsWithDelta(0.40, $snap['team']['month'], 0.0001);
        $this->assertEqualsWithDelta(1.40, $snap['team']['week'], 0.0001);
        $this->assertEqualsWithDelta(0.40 + 1.40 / 7 * 30, $snap['team']['forecast'], 0.01);
        $this->assertGreaterThanOrEqual($snap['team']['month'], $snap['team']['forecast']);
    }

    public function test_an_open_alert_is_the_chief_asking_and_text_from_writers_cannot_become_markup(): void
    {
        \App\Models\EditorTask::forceCreate(['type' => 'alert', 'status' => 'open', 'title' => 'ঘড়ি থেমে আছে']);
        $bad = '"><img src=x onerror=alert(1)>';
        $post = $this->makePost(['slug' => 'office-x', 'title' => $bad]);
        AiUsage::forceCreate(['purpose' => 'proof', 'provider' => 'p', 'model' => 'm', 'cost_usd' => 0.01, 'post_id' => $post->id]);
        TeamRequest::forceCreate(['agent' => 'seo', 'instruction' => $bad, 'status' => 'queued']);

        $snap = TeamOffice::snapshot();
        $this->assertSame('asking', $this->member($snap, 'chief')['state']);
        $this->assertSame(1, $snap['team']['needs']);
        $this->assertSame($bad, $this->member($snap, 'proofreader')['jobs'][0]['title']);

        Filament::setCurrentPanel(Filament::getPanel('desk'));
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $html = Livewire::test(AiOffice::class)->html();
        $this->assertStringNotContainsString('<img src=x', $html);
        preg_match('/data-office-json="([^"]*)"/', $html, $m);
        $sent = json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
        $this->assertSame($bad, collect($sent['members'])->firstWhere('key', 'seo')['requests'][0]['text']);
        $poll = implode("\n", preg_grep('/<div wire:poll/', file(resource_path('views/filament/pages/ai-office.blade.php'))));
        $this->assertStringNotContainsString('.visible', $poll);   // the list is under the room: "visible" would stop the room refreshing
    }

    public function test_only_the_owner_opens_the_office_and_the_page_carries_the_room_and_the_list(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->assertFalse(AiOffice::canAccess());

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->assertTrue(AiOffice::canAccess());
        Livewire::test(AiOffice::class)->assertOk()
            ->assertSeeHtml('data-hp-office')->assertSeeHtml('data-office-json')->assertSeeHtml('wire:ignore')
            ->assertSee('গ্রাফিক ডিজাইনার')->assertSee('সম্পাদকীয়')->assertSee('তালিকা হিসেবে');
        $this->assertContains('resources/js/office.js', array_keys(json_decode(file_get_contents(public_path('build/manifest.json')), true)));
    }

    public function test_in_english_the_room_gets_english_words_names_and_latin_digits(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $read = function (): array {
            $html = Livewire::test(AiOffice::class)->html();
            preg_match('/data-words="([^"]*)"/', $html, $w);
            preg_match('/data-office-json="([^"]*)"/', $html, $j);
            preg_match('/data-latin="(\d)"/', $html, $l);

            return [json_decode(html_entity_decode($w[1], ENT_QUOTES), true), json_decode(html_entity_decode($j[1], ENT_QUOTES), true), $l[1]];
        };
        [$words, $office, $latin] = $read();
        $this->assertSame('পুরো ঘর', $words['wholeRoom']);
        $this->assertSame('গ্রাফিক ডিজাইনার', collect($office['members'])->firstWhere('key', 'designer')['name']);
        $this->assertSame('0', $latin);
        // every word the script uses is given by the page
        preg_match_all('/\bWD\.([a-zA-Z]+)/', file_get_contents(resource_path('js/office.js')), $used);
        $this->assertGreaterThan(40, count(array_unique($used[1])));
        $this->assertSame([], array_values(array_diff(array_unique($used[1]), array_keys($words))));

        app()->setLocale('en');
        \App\Support\Bn::$latin = true;
        try {
            [$words, $office, $latin] = $read();
        } finally {
            app()->setLocale('bn');
            \App\Support\Bn::$latin = false;
        }
        $this->assertSame('Whole room', $words['wholeRoom']);
        $this->assertSame('1', $latin);
        foreach ($words as $k => $v) {
            $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $v, $k);
        }
        foreach ($office['members'] as $m) {
            $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $m['name'].$m['short'].$m['word'], $m['key']);
            $this->assertNotSame(\App\Ai\Team::AGENTS[$m['key']][1], $m['role'], $m['key']);   // a role may keep a Bengali title in it
        }
        foreach ($office['rooms'] as $r) {
            $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $r['name']);
        }
        foreach (\App\Ai\Team::PURPOSES as $bn) {
            $this->assertNotSame($bn, __($bn, [], 'en'), $bn);   // the kinds of job in the cost tables
        }
    }
}
