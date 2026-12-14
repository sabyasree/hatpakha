<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Issues\Pages\EditIssue;
use App\Models\Issue;
use App\Models\User;
use App\Support\DeskInbox;
use App\Support\Handover;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * D426 (owner, 2026-12-14: the ফিরে আসা সংখ্যা stayed in planning on its day while all its pieces went live):
 * a planned issue goes out on its day, the desk warns when it has not, and its page has a publish button.
 */
class IssuePublishTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 08:00', 'Asia/Kolkata'));
        $this->owner = User::factory()->create(['role' => Role::Admin]);
    }

    private function issue(): Issue
    {
        return Issue::create(['slug' => 'phire-asha', 'title' => 'ফিরে আসা সংখ্যা', 'kind' => 'special', 'status' => 'planning',
            'published_at' => Carbon::parse('2026-12-14 09:00', 'Asia/Kolkata')->utc()]);
    }

    public function test_a_planned_issue_goes_out_on_its_day_once_a_piece_of_it_is_out(): void
    {
        $issue = $this->issue();
        $this->makePost(['slug' => 'phera', 'issue_id' => $issue->id, 'status' => 'published', 'published_at' => Carbon::parse('2026-12-14 09:00', 'Asia/Kolkata')->utc()]);

        $this->assertSame(0, Handover::issues(), 'before its time nothing happens');
        $this->assertSame('planning', $issue->fresh()->status);

        Carbon::setTestNow(Carbon::parse('2026-12-14 09:10', 'Asia/Kolkata'));
        $this->assertSame(1, Handover::issues());
        $this->assertTrue($issue->fresh()->isLive());
        $this->get('/sonkha/phire-asha/')->assertOk();
        $this->assertSame(0, Handover::issues(), 'and only once');
    }

    public function test_an_issue_with_no_piece_out_or_with_the_job_off_waits_and_the_desk_says_so(): void
    {
        $issue = $this->issue();
        Carbon::setTestNow(Carbon::parse('2026-12-14 09:10', 'Asia/Kolkata'));

        $this->assertSame(0, Handover::issues());
        $this->assertSame('planning', $issue->fresh()->status);
        $this->actingAs($this->owner);
        $titles = DeskInbox::items()->pluck('title')->implode(' | ');
        $this->assertStringContainsString('প্রকাশের দিন এসে গেছে', $titles);

        $this->makePost(['slug' => 'phera', 'issue_id' => $issue->id, 'status' => 'published', 'published_at' => now()->subMinutes(5)]);
        Handover::set('issues', false);
        $this->assertSame(0, Handover::run()['issues']);
        $this->assertSame('planning', $issue->fresh()->status);
    }

    public function test_the_owner_publishes_a_planned_issue_with_one_button(): void
    {
        $issue = $this->issue();
        $this->actingAs($this->owner);
        Filament::setCurrentPanel(Filament::getPanel('desk'));

        Livewire::test(EditIssue::class, ['record' => $issue->id])
            ->assertActionVisible('publishIssue')->assertActionHidden('approveIssue')
            ->callAction('publishIssue', ['at' => '2026-12-14 08:00:00']);

        $this->assertSame('published', $issue->fresh()->status);
        Livewire::test(EditIssue::class, ['record' => $issue->id])->assertActionHidden('publishIssue');
    }
}
