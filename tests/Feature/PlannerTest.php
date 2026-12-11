<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Planner;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\AiReview;
use App\Models\AuditLog;
use App\Models\Issue;
use App\Models\Serial;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** D404: the publishing planner (/desk/planner). Clock fixed: Wednesday 9 December 2026, 09:30 India time. */
class PlannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-09 04:00:00', 'UTC'));
        Filament::setCurrentPanel(Filament::getPanel('desk'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function editor(): User
    {
        $u = User::factory()->create(['role' => Role::Editor]);
        $this->actingAs($u);

        return $u;
    }

    /** India time → UTC. */
    private function ist(string $at): Carbon
    {
        return Carbon::parse($at, 'Asia/Kolkata')->utc();
    }

    public function test_editor_sees_the_week_with_pieces_in_their_slots_and_a_plain_user_cannot(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Writer]));
        Livewire::test(Planner::class)->assertForbidden();

        $this->editor();
        $this->makePost(['title' => 'শীতের নদী', 'status' => 'scheduled', 'published_at' => $this->ist('2026-12-10 12:30')]);
        $this->makePost(['title' => 'সম্মতির কবিতা', 'status' => 'confirm', 'published_at' => null, 'pending_edits' => ['at' => $this->ist('2026-12-11 16:00')->toIso8601String()]]);
        $this->makePost(['title' => 'বেরিয়ে গেছে', 'status' => 'published', 'published_at' => $this->ist('2026-12-08 09:00')]);
        $this->makePost(['title' => 'রাতের লেখা', 'status' => 'scheduled', 'published_at' => $this->ist('2026-12-10 22:15')]);
        $this->makePost(['title' => 'পরের সপ্তাহে', 'status' => 'scheduled', 'published_at' => $this->ist('2026-12-15 09:00')]);
        Issue::create(['slug' => '2026-12', 'title' => 'পৌষ সংখ্যা', 'kind' => 'monthly', 'status' => 'scheduled', 'published_at' => $this->ist('2026-12-12 09:00')]);

        $page = Livewire::test(Planner::class)->assertOk()
            ->assertSee('শীতের নদী')->assertSee('সম্মতির কবিতা')->assertSee('সম্মতির অপেক্ষায়')->assertSee('বেরিয়ে গেছে')
            ->assertSee('সংখ্যা: পৌষ সংখ্যা')->assertSee('ধারাবাহিক')->assertSee('অন্য সময়')->assertDontSee('পরের সপ্তাহে');

        $days = collect($page->instance()->days())->keyBy('date');
        $this->assertSame('শীতের নদী', $days['2026-12-10']['slots'][1]['items'][0]['title']);
        $this->assertSame('রাতের লেখা', $days['2026-12-10']['other'][0]['title']);
        $this->assertSame([], $days['2026-12-10']['slots'][0]['items'], 'an item at another time is not also put in the first slot');
        $this->assertSame('confirm', $days['2026-12-11']['slots'][2]['items'][0]['kind']);
        $this->assertSame('published', $days['2026-12-08']['slots'][0]['items'][0]['kind']);
        $this->assertFalse($days['2026-12-08']['slots'][0]['items'][0]['movable']);
        $this->assertStringContainsString('খালি', $days['2026-12-13']['slots'][0]['aria']);

        // the next week, from the URL
        Livewire::withQueryParams(['from' => '2026-12-14'])->test(Planner::class)->assertSee('পরের সপ্তাহে')->assertDontSee('শীতের নদী');
    }

    public function test_month_view_renders_with_more_than_four_in_a_day(): void
    {
        $this->editor();
        foreach (['09:00', '09:10', '12:30', '16:00', '19:30'] as $i => $t) {
            $this->makePost(["title" => "লেখা ".\App\Support\Bn::num((string) $i), 'status' => 'scheduled', 'published_at' => $this->ist("2026-12-17 {$t}")]);
        }
        Livewire::withQueryParams(['view' => 'month'])->test(Planner::class)->assertOk()
            ->assertSee('লেখা ০')->assertSee('দিনে ৪টির বেশি')->assertSee('+১')
            ->call('shift', 1)->assertSet('from', '2027-01-01')->assertDontSee('লেখা ০')
            ->call('goToday')->call('setMode', 'week')->assertSet('mode', 'week')->assertSet('from', '2026-12-07');
    }

    public function test_moving_a_scheduled_piece_saves_only_the_time_and_is_logged(): void
    {
        $this->editor();
        $post = $this->makePost(['title' => 'সরবে', 'status' => 'scheduled', 'published_at' => $this->ist('2026-12-10 09:00')]);
        $to = $this->ist('2026-12-11 19:30');

        Livewire::test(Planner::class)->mountAction('move', ['id' => $post->id, 'to' => $to->toIso8601String()])
            ->assertMountedActionModalSee('পুরনো:')->callMountedAction()->assertHasNoActionErrors();

        $this->assertTrue($post->fresh()->published_at->equalTo($to));
        $this->assertSame('scheduled', $post->fresh()->status);
        $log = AuditLog::where('action', 'post.rescheduled')->sole();
        $this->assertSame($to->toIso8601String(), $log->meta['to']);

        // a piece waiting for the writer's OK keeps its time with the word changes
        $c = $this->makePost(['status' => 'confirm', 'published_at' => null, 'pending_edits' => ['edits' => [], 'at' => $this->ist('2026-12-10 12:30')->toIso8601String()]]);
        $this->assertTrue(Livewire::test(Planner::class)->instance()->move($c->id, $this->ist('2026-12-14 16:00')->toIso8601String()));
        $this->assertSame($this->ist('2026-12-14 16:00')->toIso8601String(), $c->fresh()->pending_edits['at']);
        $this->assertNull($c->fresh()->published_at);

        // the keyboard way: সময় বদলান with a slot
        Livewire::test(Planner::class)->callAction('reschedule', ['day' => '2026-12-16', 'slot' => '12:30'], ['id' => $post->id])->assertHasNoActionErrors();
        $this->assertTrue($post->fresh()->published_at->equalTo($this->ist('2026-12-16 12:30')));
    }

    public function test_move_refuses_the_past_published_pieces_and_a_serial_off_saturday(): void
    {
        $this->editor();
        $post = $this->makePost(['status' => 'scheduled', 'published_at' => $this->ist('2026-12-10 09:00')]);
        $page = Livewire::test(Planner::class)->instance();
        $this->assertFalse($page->move($post->id, $this->ist('2026-12-08 09:00')->toIso8601String()));
        $this->assertTrue($post->fresh()->published_at->equalTo($this->ist('2026-12-10 09:00')));

        $out = $this->makePost(['status' => 'published', 'published_at' => $this->ist('2026-12-08 09:00')]);
        $this->assertFalse($page->move($out->id, $this->ist('2026-12-14 09:00')->toIso8601String()));

        $serial = Serial::create(['title' => 'লাল কাচ', 'slug' => 'lal-kach', 'status' => 'active', 'day' => 6]);
        $ep = $this->makePost(['status' => 'scheduled', 'published_at' => $this->ist('2026-12-12 09:00'), 'serial_id' => $serial->id, 'episode_no' => 2]);
        $this->assertFalse($page->move($ep->id, $this->ist('2026-12-14 09:00')->toIso8601String()));
        $this->assertSame(\App\Support\SerialDay::MESSAGE, $page->announce);
        $this->assertTrue($page->move($ep->id, $this->ist('2026-12-19 12:30')->toIso8601String()));   // another Saturday
        $this->assertSame(1, AuditLog::where('action', 'post.rescheduled')->count());

        // a non-serial on an issue day: allowed, with a warning
        Issue::create(['slug' => '2026-12', 'title' => 'পৌষ সংখ্যা', 'kind' => 'monthly', 'status' => 'scheduled', 'published_at' => $this->ist('2026-12-14 09:00')]);
        $this->assertStringContainsString('পৌষ সংখ্যা', implode(' ', $page->warnings($post, $this->ist('2026-12-14 12:30'))));
        $this->assertTrue($page->move($post->id, $this->ist('2026-12-14 12:30')->toIso8601String()));
    }

    public function test_a_waiting_piece_is_never_scheduled_here_only_carried_to_the_approve_dialog(): void
    {
        $this->editor();
        $writer = User::factory()->create();
        $p = $this->makePost(['title' => 'অপেক্ষার গল্প', 'status' => 'pending', 'published_at' => null, 'submitted_at' => now()->subDays(3)]);
        $p->forceFill(['submitted_by' => $writer->id])->save();
        $q = $this->makePost(['title' => 'এআই-এর পছন্দ', 'status' => 'pending', 'published_at' => null, 'submitted_at' => now()->subDay()]);
        $q->forceFill(['submitted_by' => $writer->id])->save();
        AiReview::create(['post_id' => $q->id, 'provider' => 'anthropic', 'model' => 'm', 'status' => 'done', 'score' => 8, 'report' => ['decision' => 'publish']]);

        $page = Livewire::test(Planner::class)->assertSee('অপেক্ষায় (২)')->assertSee('এআই পড়েনি')->assertSee('৩ দিন');
        $this->assertSame(['এআই-এর পছন্দ', 'অপেক্ষার গল্প'], array_column($page->instance()->waiting(), 'title'));
        $page->set('waitAi', 'publish')->assertDontSee('অপেক্ষার গল্প');

        $at = $this->ist('2026-12-14 12:30');
        Livewire::test(Planner::class)->callAction('fill', ['post' => $p->id], ['at' => $at->toIso8601String()])
            ->assertRedirect(Planner::approveUrl($p));
        $this->assertSame('pending', $p->fresh()->status);
        $this->assertNull($p->fresh()->published_at);
        $this->assertSame(0, AuditLog::where('action', 'post.rescheduled')->count());

        // the approve dialog opens with the planner's time (once), not the next free slot
        $list = Livewire::test(ListPosts::class)->mountTableAction('approve', $p);
        $this->assertTrue(Carbon::parse($list->get('mountedActions.0.data.at'), 'Asia/Kolkata')->equalTo($at));
        $this->assertNull(session('planner.at.'.$p->id));
        $this->assertSame('pending', $p->fresh()->status);

        // a past time is refused before anything is kept
        Livewire::test(Planner::class)->call('place', $p->id, $this->ist('2026-12-08 09:00')->toIso8601String())->assertNoRedirect();
        $this->assertNull(session('planner.at.'.$p->id));
    }

    public function test_a_piece_card_opens_with_its_links(): void
    {
        $this->editor();
        $post = $this->makePost(['title' => 'কার্ডের লেখা', 'status' => 'scheduled', 'published_at' => $this->ist('2026-12-10 09:00')]);
        Livewire::test(Planner::class)->mountAction('detail', ['key' => 'post-'.$post->id])
            ->assertMountedActionModalSee('কার্ডের লেখা')->assertMountedActionModalSee('সময় বদলান')->assertMountedActionModalSee('সম্পাদনা');
        Livewire::withQueryParams(['view' => 'month'])->test(Planner::class)->mountAction('day', ['date' => '2026-12-10'])->assertMountedActionModalSee('কার্ডের লেখা');
    }
}
