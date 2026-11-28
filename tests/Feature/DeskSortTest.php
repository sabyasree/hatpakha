<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\AiReview;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Owner, 2026-11-29: "pieces: I am not able to sort by AI score, status and others" (D335). */
class DeskSortTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_pieces_list_sorts_by_ai_score_status_title_audit_and_tier(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        $a = $this->makePost(['slug' => 'a', 'title' => 'ক-লেখা', 'status' => 'published', 'audit_label' => 'keep', 'backlog_tier' => 'B']);
        $b = $this->makePost(['slug' => 'b', 'title' => 'খ-লেখা', 'status' => 'pending', 'published_at' => null, 'audit_label' => 'improve', 'backlog_tier' => 'A']);
        $c = $this->makePost(['slug' => 'c', 'title' => 'গ-লেখা', 'status' => 'draft', 'published_at' => null, 'audit_label' => 'remove', 'backlog_tier' => 'C']);
        $review = fn ($p, $score, $blind = null) => AiReview::create(['post_id' => $p->id, 'provider' => 'anthropic', 'model' => 'm', 'status' => 'done', 'score' => $score, 'blind_run' => $blind]);
        $review($a, 3);
        $review($a, 9);          // the latest report counts
        $review($b, 6);
        $review($c, 10, 'r1');   // a blind-test run never counts
        $review($c, 2);

        $list = fn (string $col, string $dir) => Livewire::test(ListPosts::class)->set('activeTab', 'all')->call('sortTable', $col, $dir);

        $list('latestAiReview.score', 'desc')->assertCanSeeTableRecords([$a, $b, $c], inOrder: true);
        $list('latestAiReview.score', 'asc')->assertCanSeeTableRecords([$c, $b, $a], inOrder: true);
        $list('status', 'asc')->assertCanSeeTableRecords([$b, $c, $a], inOrder: true);   // waiting first, published later
        $list('title', 'asc')->assertCanSeeTableRecords([$a, $b, $c], inOrder: true);
        $list('audit_label', 'asc')->assertCanSeeTableRecords([$b, $a, $c], inOrder: true);   // improve, keep, remove
        $list('backlog_tier', 'asc')->assertCanSeeTableRecords([$b, $a, $c], inOrder: true);
    }
}
