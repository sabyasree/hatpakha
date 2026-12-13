<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Serials\Pages\EditSerial;
use App\Models\Post;
use App\Models\Serial;
use App\Models\User;
use App\Notifications\SubmissionDecision;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** D425 (owner: "no way to reject the proposals… no way to convert proposal to normal piece"). */
class SerialProposalTest extends TestCase
{
    use RefreshDatabase;

    private User $writer;

    private Serial $serial;

    private Post $first;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        $this->writer = User::factory()->create();
        $this->serial = Serial::create(['title' => 'নদীর ওপারে', 'status' => 'proposed', 'day' => 6, 'user_id' => $this->writer->id, 'plan' => 'গল্পের পরিকল্পনা', 'planned_count' => 8]);
        $this->first = Post::create(['title' => 'ঘাটের কথা', 'slug' => 'ghater-kotha', 'status' => 'pending', 'body_html' => '<p>নদীর ধারে একটা গ্রাম।</p>']);
        $this->first->forceFill(['serial_id' => $this->serial->id, 'episode_no' => 1, 'submitted_by' => $this->writer->id])->save();
    }

    public function test_the_owner_declines_a_proposal_from_its_page_and_the_writer_is_told(): void
    {
        $draft = Post::create(['title' => 'দ্বিতীয় পর্ব', 'slug' => 'dwitiyo', 'status' => 'draft', 'body_html' => '<p>খসড়া</p>']);
        $draft->forceFill(['serial_id' => $this->serial->id, 'episode_no' => 2, 'submitted_by' => $this->writer->id])->save();
        Livewire::test(EditSerial::class, ['record' => $this->serial->getRouteKey()])
            ->assertActionVisible('declineProposal')->assertActionVisible('makeSingle')
            ->callAction('declineProposal', ['note' => 'এবার ধারাবাহিক হিসেবে নিতে পারছি না।'])->assertHasNoActionErrors();
        $this->assertSame('dropped', $this->serial->fresh()->status);
        $this->assertSame('rejected', $this->first->fresh()->status);
        $this->assertSame('এবার ধারাবাহিক হিসেবে নিতে পারছি না।', $this->first->fresh()->review_note);
        Notification::assertSentTo($this->writer, SubmissionDecision::class, fn ($n) => $n->decision === 'rejected' && $n->post->is($this->first));
        Notification::assertSentToTimes($this->writer, SubmissionDecision::class, 1);   // the unsent draft only leaves the serial
        $this->assertSame(['draft', null], [$draft->fresh()->status, $draft->fresh()->serial_id]);
    }

    public function test_the_first_episode_becomes_an_ordinary_piece_waiting_as_before_and_nothing_is_sent(): void
    {
        Livewire::test(EditSerial::class, ['record' => $this->serial->getRouteKey()])->callAction('makeSingle');
        $p = $this->first->fresh();
        $this->assertSame(['pending', null, null], [$p->status, $p->serial_id, $p->episode_no]);
        $this->assertSame('dropped', $this->serial->fresh()->status);
        Notification::assertNothingSent();
        Livewire::test(EditSerial::class, ['record' => $this->serial->getRouteKey()])->assertActionHidden('makeSingle')->assertActionHidden('declineProposal');
    }

    public function test_the_same_choice_from_the_piece_and_never_for_the_desks_own_serials(): void
    {
        Livewire::test(\App\Filament\Resources\Posts\Pages\EditPost::class, ['record' => $this->first->getRouteKey()])->callAction('makeSingle');
        $this->assertNull($this->first->fresh()->serial_id);

        $desk = Serial::create(['title' => 'ডেস্কের ধারাবাহিক', 'status' => 'proposed', 'day' => 6, 'writer' => 'serial_family']);
        $this->assertNull($desk->makeSingle());
        $this->assertSame(0, \App\Support\Review::rejectProposal($desk, User::first(), 'x'));
        $this->assertSame('proposed', $desk->fresh()->status);
    }
}
