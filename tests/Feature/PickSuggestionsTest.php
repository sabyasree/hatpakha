<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Dashboard;
use App\Models\AiReview;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** D428 (owner: "it should suggest which one to select also"): the editor's pick dialog proposes pieces, with reasons. */
class PickSuggestionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 12:00', 'Asia/Kolkata'));
    }

    private function piece(string $slug, string $title, int $score, int $reads = 0, array $attrs = []): Post
    {
        $p = $this->makePost(array_merge(['slug' => $slug, 'title' => $title, 'status' => 'published', 'published_at' => now()->subDays(3)], $attrs));
        AiReview::create(['post_id' => $p->id, 'provider' => 'anthropic', 'model' => 'm', 'status' => 'done', 'score' => $score, 'report' => []]);
        if ($reads) {
            DB::table('post_views')->insert(['post_id' => $p->id, 'day' => now()->subDay()->toDateString(), 'views' => $reads]);
        }

        return $p;
    }

    public function test_the_dialog_suggests_strong_recent_pieces_and_one_tap_fills_the_piece_and_its_note(): void
    {
        $best = $this->piece('sera', 'সবচেয়ে ভালো', 9, 40, ['excerpt' => 'নদীর ধারে একটা বিকেল।']);
        $read = $this->piece('pora', 'অনেকে পড়েছেন', 8, 300);
        $quiet = $this->piece('chup', 'কম পড়া', 8, 2);
        $now = $this->piece('ekhon', 'এখন যেটা আছে', 10);
        $used = $this->piece('age', 'গত মাসে ছিল', 10);
        $old = $this->piece('purono', 'পুরনো লেখা', 10, 0, ['published_at' => now()->subDays(90)]);
        Setting::put('home.pick', json_encode(['post_id' => $now->id, 'note' => null]));
        AuditLog::record('home.pick_set', $used);

        $s = Dashboard::pickSuggestions();
        $this->assertSame([$best->id, $read->id, $quiet->id], array_keys($s), 'by score, then by reads; never the current, a recent or an old pick');
        $this->assertStringContainsString('৯/১০', $s[$best->id]['why']);
        $this->assertStringContainsString('৪০', $s[$best->id]['why']);

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        Livewire::test(Dashboard::class)->mountAction('changePick')
            ->fillForm(['suggest' => $best->id])->assertSchemaStateSet(['post_id' => $best->id, 'note' => 'নদীর ধারে একটা বিকেল।'])
            ->callMountedAction();
        $this->assertSame($best->id, json_decode(Setting::get('home.pick'), true)['post_id']);
    }
}
