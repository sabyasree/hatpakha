<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\PostVersion;
use App\Models\Section;
use App\Models\SentLetter;
use App\Models\User;
use App\Notifications\FormReceived;
use App\Notifications\SubmissionDecision;
use App\Support\DeskInbox;
use App\Support\Handover;
use App\Support\Reselect;
use App\Support\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * D478 (owner, 2026-12-24): a piece selected on 13 December for the 24th was taken back by its writer on the 14th for
 * one comma and sent again on the 16th. It came in as a new piece, she was told "2–3 weeks", the desk was told nothing
 * and the day passed. The times here are written out; nothing depends on the day the tests run.
 */
class ResentSelectedPieceTest extends TestCase
{
    use RefreshDatabase;

    private const BODY = "আকাশ ভরা মেঘ\nভিজে গেছে মাঠ\n\nতোমার কথা মনে পড়ে\nসারা দুপুর";

    private const CHANGED = "আকাশ ভরা মেঘ\nভিজে গেছে মাঠ, ঘাট\n\nতোমার কথা মনে পড়ে\nসারা দুপুর";

    /** 24 December 00:15 in India, still the 23rd in UTC. */
    private const DAY = '2026-12-23 18:45:00';

    private User $writer;

    private User $owner;

    private Section $poetry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->writer = User::factory()->create(['name' => 'রিনা দাস', 'role' => Role::Writer]);
        $this->owner = User::factory()->create(['role' => Role::Admin]);
        $this->poetry = Section::firstOrCreate(['slug' => 'poetry'], ['name_bn' => 'কবিতা', 'name_en' => 'Poetry', 'format' => 'poem', 'sort' => 1]);
    }

    private function at(string $india): void
    {
        Carbon::setTestNow(Carbon::parse($india, 'Asia/Kolkata'));
    }

    private function poem(array $extra = []): array
    {
        return array_merge(['title' => 'বৃষ্টির দিন', 'section_id' => $this->poetry->id, 'body' => self::BODY, 'original' => '1', 'action' => 'submit'], $extra);
    }

    /** Sent on the 12th, selected on the 13th for the 24th (India), taken back on the 14th. */
    private function selectedThenTakenBack(): Post
    {
        $this->at('2026-12-12 10:00');
        $this->actingAs($this->writer)->post('/submit/', $this->poem());
        $post = Post::where('submitted_by', $this->writer->id)->firstOrFail();
        $this->at('2026-12-13 10:00');
        Review::approve($post, $this->owner, Carbon::parse(self::DAY, 'UTC'), 'brishtir-din', 'ভালো লেগেছে।');
        $this->at('2026-12-14 09:00');
        $this->actingAs($this->writer)->post('/submit/'.$post->id.'/withdraw/', ['sure' => 1]);

        return $post->fresh();
    }

    private function desk(): void
    {
        $this->actingAs($this->owner);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
    }

    public function test_an_ordinary_first_piece_is_unchanged(): void
    {
        Notification::fake();
        $this->at('2026-12-12 10:00');
        $this->actingAs($this->writer)->post('/submit/', $this->poem())->assertSessionHas('status', fn ($m) => str_contains($m, Review::REPLY_TEXT));
        $post = Post::where('submitted_by', $this->writer->id)->firstOrFail();

        Notification::assertSentTo($this->writer, FormReceived::class, fn (FormReceived $n) => $n->kind === 'submission');
        $this->assertNull(Reselect::waiting($post));
        $this->assertNull(Reselect::line($post));
        $this->assertNotSame(__('আগে মনোনীত লেখা, লেখক ফিরিয়ে নিয়ে আবার পাঠিয়েছেন: আপনি দেখবেন'), Handover::hold($post));
        $this->get('/account/')->assertOk()->assertSee('সিদ্ধান্ত হলে ই-মেলে জানাব।')->assertDontSee('আগে বাছাই হয়েছিল');
        $this->get('/submit/'.$post->id.'/')->assertOk()->assertSee(Review::REPLY_TEXT)->assertDontSee('name="sure"', false);
        // taking back a piece that only waits needs no tick, and remembers no day
        $this->post('/submit/'.$post->id.'/withdraw/');
        $this->assertSame('draft', $post->fresh()->status);
        $this->post('/submit/'.$post->id.'/', $this->poem(['body' => self::CHANGED]));
        $this->assertNull(Reselect::waiting($post->fresh()));
        Notification::assertSentToTimes($this->writer, FormReceived::class, 2);
        Notification::assertNotSentTo($this->writer, FormReceived::class, fn (FormReceived $n) => $n->kind === 'submission_again');

        $this->desk();
        $line = DeskInbox::items()->firstWhere('key', 'p'.$post->id);
        $this->assertStringStartsWith(__('নতুন লেখা'), $line['title']);
        \Livewire\Livewire::test(EditPost::class, ['record' => $post->id])->assertOk()->assertActionHidden('keepDecision');
    }

    /** The writer said her account showed the 23rd while the mail said the 24th: every place gives the day in India. */
    public function test_the_planned_day_is_the_india_day_everywhere_the_writer_sees_it(): void
    {
        Notification::fake();
        $this->at('2026-12-12 10:00');
        $this->actingAs($this->writer)->post('/submit/', $this->poem());
        $post = Post::where('submitted_by', $this->writer->id)->firstOrFail();
        $this->at('2026-12-13 10:00');
        Review::approve($post, $this->owner, Carbon::parse(self::DAY, 'UTC'), 'brishtir-din', null);

        $this->assertSame('২৪ ডিসেম্বর ২০২৬', \App\Support\Bn::date($post->fresh()->published_at));
        foreach (['/account/', '/account/writings/', '/submit/'.$post->id.'/'] as $page) {
            $this->actingAs($this->writer)->get($page)->assertOk()->assertSee('২৪ ডিসেম্বর ২০২৬')->assertDontSee('২৩ ডিসেম্বর');
        }
        $mail = (new SubmissionDecision($post->fresh(), 'approved'))->toMail($this->writer);
        $text = implode("\n", array_map('strval', $mail->introLines));
        $this->assertStringContainsString('প্রকাশের তারিখ: ২৪ ডিসেম্বর ২০২৬', $text);
        $this->assertStringNotContainsString('২৩ ডিসেম্বর', $text);
    }

    public function test_taking_back_a_selected_piece_names_the_day_needs_a_tick_and_remembers_the_day(): void
    {
        Notification::fake();
        $this->at('2026-12-12 10:00');
        $this->actingAs($this->writer)->post('/submit/', $this->poem());
        $post = Post::where('submitted_by', $this->writer->id)->firstOrFail();
        $this->at('2026-12-13 10:00');
        Review::approve($post, $this->owner, Carbon::parse(self::DAY, 'UTC'), 'brishtir-din', null);
        $this->at('2026-12-14 09:00');

        $this->actingAs($this->writer)->get('/submit/'.$post->id.'/')->assertOk()
            ->assertSee('প্রকাশের দিন: ২৪ ডিসেম্বর ২০২৬')->assertSee('ফিরিয়ে আনলে ২৪ ডিসেম্বর ২০২৬ তারিখের প্রকাশ বাতিল হবে।')
            ->assertSee('name="sure" value="1" required', false)
            ->assertSee('/account/change/'.$post->id.'/', false);   // the smaller way: write to the editor, keep the day

        // without the tick nothing happens (checked on the server, not only in the browser)
        $this->post('/submit/'.$post->id.'/withdraw/')->assertSessionHasErrors('sure');
        $this->assertSame('scheduled', $post->fresh()->status);
        $this->assertNotNull($post->fresh()->published_at);

        $this->post('/submit/'.$post->id.'/withdraw/', ['sure' => 1])->assertRedirect(url('/submit/'.$post->id).'/');
        $this->assertSame(['draft', null], [$post->fresh()->status, $post->fresh()->published_at]);
        $log = AuditLog::where('action', 'submission.withdrawn')->where('subject_id', $post->id)->sole();
        $this->assertSame('scheduled', $log->meta['was']);
        $this->assertTrue(Carbon::parse($log->meta['at'])->equalTo(Carbon::parse(self::DAY, 'UTC')));
        $this->assertTrue(Reselect::earlier($post->fresh())['at']->equalTo(Carbon::parse(self::DAY, 'UTC')));
        $this->assertNull(Reselect::waiting($post->fresh()), 'still a draft with the writer: nothing for the desk yet');

        // the writer deletes the draft: the earlier selection is over
        $this->post('/submit/'.$post->id.'/delete/');
        $this->assertNull(Reselect::earlier(Post::withTrashed()->findOrFail($post->id)));
    }

    public function test_sent_again_it_is_first_on_the_desk_with_the_day_and_the_writer_gets_the_other_letter(): void
    {
        Notification::fake();
        $post = $this->selectedThenTakenBack();
        $this->at('2026-12-16 11:00');
        $this->actingAs($this->writer)->post('/submit/'.$post->id.'/', $this->poem(['body' => self::CHANGED]))
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'আগে বাছাই হয়েছিল') && ! str_contains($m, Review::REPLY_TEXT));
        $post->refresh();
        $this->assertSame(['pending', null], [$post->status, $post->published_at], 'Nothing is selected or published by itself');

        // the writer: the short letter, not "2–3 weeks"; the account says what is happening
        Notification::assertSentTo($this->writer, FormReceived::class, fn (FormReceived $n) => $n->kind === 'submission_again');
        Notification::assertSentToTimes($this->writer, FormReceived::class, 2);   // the first sending and this one
        $mail = (new FormReceived('submission_again', $post->title))->toMail($this->writer);
        $text = $mail->subject."\n".implode("\n", array_map('strval', $mail->introLines));
        $this->assertStringContainsString('আবার', $mail->subject);
        $this->assertStringContainsString('আগে বাছাই হয়েছিল', $text);
        $this->assertStringContainsString('আগের জানানো দিনটি আর থাকছে না', $text);
        $this->assertStringNotContainsString('সপ্তাহ', $text);
        $this->assertDoesNotMatchRegularExpression('/[০-৯]+ ডিসেম্বর/u', $text, 'No day is promised');
        $this->get('/account/')->assertOk()->assertSee('আগে বাছাই হয়েছিল; বদলটুকু সম্পাদক দেখছেন, প্রকাশের দিন ই-মেলে জানাব।')->assertDontSee('সিদ্ধান্ত হলে ই-মেলে জানাব।');
        $this->get('/account/writings/')->assertOk()->assertSee('আগে বাছাই হয়েছিল');
        $this->get('/submit/'.$post->id.'/')->assertOk()->assertSee('আগে বাছাই হয়েছিল')->assertDontSee(Review::REPLY_TEXT.' ই-মেলে জানাই');

        // the desk: first line of আজকের কাজ, with the earlier day and what changed
        $this->desk();
        $items = DeskInbox::items();
        $this->assertSame('p'.$post->id, $items->first()['key']);
        $line = $items->first();
        $this->assertSame('today', $line['group']);
        $this->assertStringContainsString('আগে মনোনীত লেখা আবার এসেছে', $line['title']);
        $this->assertStringContainsString('আগে মনোনীত · প্রকাশের দিন ছিল ২৪ ডিসেম্বর ২০২৬ · লেখক ফিরিয়ে নিয়ে আবার পাঠিয়েছেন (+২ শব্দ, −১ শব্দ)', $line['sub']);
        \Livewire\Livewire::test(\App\Filament\Pages\Dashboard::class)->assertOk()->assertSee('আগে মনোনীত লেখা আবার এসেছে');
        \Livewire\Livewire::test(\App\Filament\Resources\Posts\Pages\ListPosts::class)->assertOk()->assertSee('প্রকাশের দিন ছিল ২৪ ডিসেম্বর ২০২৬');
        \Livewire\Livewire::test(EditPost::class, ['record' => $post->id])->assertOk()->assertSee('প্রকাশের দিন ছিল ২৪ ডিসেম্বর ২০২৬')
            ->assertActionVisible('keepDecision')->assertActionVisible('approve')->assertActionVisible('requestChanges')->assertActionVisible('reject')
            ->mountAction('keepDecision')->assertOk()->assertMountedActionModalSee('এখন যে দিনে প্রকাশ হবে')->assertMountedActionModalSee('আগের দিনটি এখনও সামনে')->assertMountedActionModalSee('ঘাট');
        $this->assertSame([], \App\Filament\Support\Safe::$failed);

        // no job selects it a second time by itself
        $this->assertSame(__('আগে মনোনীত লেখা, লেখক ফিরিয়ে নিয়ে আবার পাঠিয়েছেন: আপনি দেখবেন'), Handover::hold($post));
        Handover::publish();
        $this->assertSame('pending', $post->fresh()->status);
        $this->assertNull($post->fresh()->auto_publish_at);
    }

    public function test_keeping_the_earlier_decision_gives_the_earlier_day_while_it_is_ahead_and_one_selected_letter(): void
    {
        Notification::fake();
        $post = $this->selectedThenTakenBack();
        $this->at('2026-12-16 11:00');
        $this->actingAs($this->writer)->post('/submit/'.$post->id.'/', $this->poem(['body' => self::CHANGED]));

        Notification::fake();   // from here on: only what the owner's click sends
        $this->at('2026-12-17 08:00');
        $this->desk();
        \Livewire\Livewire::test(EditPost::class, ['record' => $post->id])->callAction('keepDecision')->assertHasNoActionErrors();

        $post->refresh();
        $this->assertSame('scheduled', $post->status);
        $this->assertTrue($post->published_at->equalTo(Carbon::parse(self::DAY, 'UTC')), 'The earlier day, to the minute');
        $this->assertSame('brishtir-din', $post->slug);
        $this->assertStringContainsString('ঘাট', $post->body_html);
        Notification::assertSentToTimes($this->writer, SubmissionDecision::class, 1);
        Notification::assertSentTo($this->writer, SubmissionDecision::class, fn (SubmissionDecision $n) => $n->decision === 'approved'
            && str_contains(implode("\n", array_map('strval', $n->toMail($this->writer)->introLines)), 'প্রকাশের তারিখ: ২৪ ডিসেম্বর ২০২৬'));
        $this->assertSame(1, AuditLog::where('action', 'submission.reselected')->where('subject_id', $post->id)->count());

        // selected again: it is an ordinary selected piece from here on
        $this->assertNull(Reselect::earlier($post));
        $this->assertNull(DeskInbox::items()->firstWhere('key', 'p'.$post->id));
        // …and if the writer takes it back once more, the day is remembered once more
        $this->actingAs($this->writer)->post('/submit/'.$post->id.'/withdraw/', ['sure' => 1]);
        $this->assertTrue(Reselect::earlier($post->fresh())['at']->equalTo(Carbon::parse(self::DAY, 'UTC')));
    }

    public function test_keeping_the_earlier_decision_after_the_day_has_passed_gives_the_next_free_time(): void
    {
        Notification::fake();
        $post = $this->selectedThenTakenBack();
        $this->at('2026-12-16 11:00');
        $this->actingAs($this->writer)->post('/submit/'.$post->id.'/', $this->poem(['body' => self::CHANGED]));

        Notification::fake();
        $this->at('2026-12-26 10:00');   // the 24th has gone by
        $this->desk();
        $this->assertStringContainsString('প্রকাশের দিন ছিল ২৪ ডিসেম্বর ২০২৬', (string) Reselect::line($post->fresh()));
        \Livewire\Livewire::test(EditPost::class, ['record' => $post->id])->mountAction('keepDecision')->assertMountedActionModalSee('আগের দিনটি আর ব্যবহার করা যাচ্ছে না')
            ->callMountedAction()->assertHasNoActionErrors();

        $post->refresh();
        $this->assertSame('scheduled', $post->status);
        // the desk's own rhythm (App\Support\Schedule): the next free slot at least an hour ahead, here 12:30 the same day
        $this->assertTrue($post->published_at->equalTo(Carbon::parse('2026-12-26 12:30', 'Asia/Kolkata')), (string) $post->published_at);
        Notification::assertSentToTimes($this->writer, SubmissionDecision::class, 1);
        Notification::assertSentTo($this->writer, SubmissionDecision::class, fn (SubmissionDecision $n) => str_contains(implode("\n", array_map('strval', $n->toMail($this->writer)->introLines)), 'প্রকাশের তারিখ: ২৬ ডিসেম্বর ২০২৬'));
    }

    /** The real piece was sent again before this fix: only the history says what happened. No data is changed by hand. */
    public function test_a_piece_sent_again_before_the_fix_is_recognised_from_its_history(): void
    {
        Notification::fake();
        $this->at('2026-12-13 10:00');
        $post = $this->makePost(['title' => 'পুরনো ঘটনা', 'slug' => 'purono-ghotona', 'status' => 'pending', 'published_at' => null, 'body_html' => '<p>ভিজে গেছে মাঠ, ঘাট</p>'],
            \App\Models\Author::create(['slug' => 'rina-das', 'display_name' => 'রিনা দাস', 'user_id' => $this->writer->id]));
        $post->forceFill(['submitted_by' => $this->writer->id, 'submitted_at' => Carbon::parse('2026-12-16 05:30', 'UTC'), 'review_note' => 'ভালো লেগেছে।'])->saveQuietly();
        $entry = fn (string $action, string $when, array $meta = []) => AuditLog::record($action, $post, $meta)->forceFill(['created_at' => Carbon::parse($when, 'UTC')])->save();
        $version = fn (string $kind, string $body, string $when) => PostVersion::create(['post_id' => $post->id, 'kind' => $kind, 'title' => $post->title, 'body_html' => $body, 'created_at' => Carbon::parse($when, 'UTC')]);

        $version('submitted', '<p>ভিজে গেছে মাঠ</p>', '2026-12-12 04:30');
        $entry('submission.received', '2026-12-12 04:30');
        $entry('submission.approved', '2026-12-13 04:30', ['by' => $this->owner->id]);
        // the letter she got then is the only place the day was kept
        SentLetter::create(['kind' => 'decision_approved', 'to_email' => $this->writer->email, 'user_id' => $this->writer->id, 'post_id' => $post->id, 'subject' => 'মনোনীত',
            'html' => '<p>আপনার লেখা মনোনীত হয়েছে।</p><p>প্রকাশের তারিখ: ২৪ ডিসেম্বর ২০২৬</p>', 'sent_at' => Carbon::parse('2026-12-13 04:30', 'UTC')]);
        $version('withdrawn', '<p>ভিজে গেছে মাঠ</p>', '2026-12-14 03:30');
        $entry('submission.withdrawn', '2026-12-14 03:30', ['was' => 'scheduled']);   // as it was written before D478: no time
        $version('submitted', '<p>ভিজে গেছে মাঠ, ঘাট</p>', '2026-12-16 05:30');
        $entry('submission.received', '2026-12-16 05:30');

        $this->at('2026-12-26 10:00');
        $post->refresh();
        $earlier = Reselect::waiting($post);
        $this->assertNotNull($earlier);
        $this->assertNull($earlier['at']);
        $this->assertSame('আগে মনোনীত · প্রকাশের দিন ছিল ২৪ ডিসেম্বর ২০২৬ · লেখক ফিরিয়ে নিয়ে আবার পাঠিয়েছেন (+২ শব্দ, −১ শব্দ)', Reselect::line($post));
        $this->actingAs($this->writer)->get('/account/')->assertOk()->assertSee('আগে বাছাই হয়েছিল');

        $this->desk();
        $this->assertSame('p'.$post->id, DeskInbox::items()->first()['key']);
        \Livewire\Livewire::test(EditPost::class, ['record' => $post->id])->assertOk()->assertActionVisible('keepDecision')->callAction('keepDecision')->assertHasNoActionErrors();
        $post->refresh();
        $this->assertSame(['scheduled', 'purono-ghotona'], [$post->status, $post->slug]);
        $this->assertTrue($post->published_at->equalTo(Carbon::parse('2026-12-26 12:30', 'Asia/Kolkata')));
        Notification::assertSentToTimes($this->writer, SubmissionDecision::class, 1);
        $this->assertNull(Reselect::earlier($post));

        // history that does NOT mean "selected earlier"
        $plain = $this->makePost(['slug' => 'shudhu-opekkha', 'status' => 'pending', 'published_at' => null]);
        $plain->forceFill(['submitted_by' => $this->writer->id, 'submitted_at' => now()])->saveQuietly();
        AuditLog::record('submission.withdrawn', $plain, ['was' => 'pending']);
        $this->assertNull(Reselect::waiting($plain->fresh()), 'taken back while it only waited');
        // taken back twice (first while selected, then again while it waited): still known
        AuditLog::record('submission.withdrawn', $plain, ['was' => 'scheduled', 'at' => '2026-12-30T03:30:00+00:00']);
        AuditLog::record('submission.withdrawn', $plain, ['was' => 'pending']);
        $this->assertTrue(Reselect::waiting($plain->fresh())['at']->equalTo(Carbon::parse('2026-12-30 03:30', 'UTC')));
        // declined since: over
        AuditLog::record('submission.rejected', $plain, ['by' => $this->owner->id]);
        $this->assertNull(Reselect::waiting($plain->fresh()));
    }
}
