<?php

namespace Tests\Feature;

use App\Ai\Claude;
use App\Ai\WhyNote;
use App\Enums\Role;
use App\Filament\Pages\EditorNotes;
use App\Models\Author;
use App\Models\Post;
use App\Models\Serial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * D442: "সম্পাদকের টীকা", a line under a writer's piece saying why it was taken. The desk drafts, the owner approves
 * (D42), and a draft that reads like a machine's is never kept (owner: "it should not look AI written").
 */
class EditorNoteTest extends TestCase
{
    use RefreshDatabase;

    private const BODY = '<p>মা বলত, বৃষ্টি এলে জানালা বন্ধ করিস না। ভিজে হাওয়াটা ঘরে ঢুকুক।</p><p>আজ মা নেই, জানালাটা খোলা। টেবিলের ওপর পুরনো চিঠিগুলো ভিজে যাচ্ছে, আমি সরাচ্ছি না। উঠোনের শিউলি গাছটা এ বছরও ফুল দিয়েছে।</p>';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 04:00:00');
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
    }

    protected function tearDown(): void
    {
        Claude::$fake = null;
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function piece(array $attrs = [], ?Author $author = null): Post
    {
        return $this->makePost(array_merge(['title' => 'খোলা জানালা', 'body_html' => self::BODY, 'format' => 'prose', 'published_at' => '2026-12-18 04:00:00'], $attrs), $author);
    }

    public function test_a_plain_note_about_something_in_the_piece_is_kept_as_a_draft_and_readers_see_nothing_until_the_owner_approves(): void
    {
        $note = 'ভিজে চিঠিগুলো সরানো হচ্ছে না, ওইখানে এসে থেমে গিয়েছিলাম।';
        Claude::$fake = fn () => ['note' => $note];
        $post = $this->piece();

        $this->assertSame($note, WhyNote::draft($post));
        $this->assertSame($note, $post->fresh()->why_draft);
        $this->assertNull($post->fresh()->why_note);
        $this->get($post->url())->assertOk()->assertDontSee('data-why-note', false)->assertDontSee('সম্পাদকের টীকা');

        WhyNote::approve($post, $note);
        $this->get($post->url())->assertOk()->assertSee('data-why-note', false)->assertSee('সম্পাদকের টীকা')->assertSee($note);

        WhyNote::approve($post, '');
        $this->get($post->url())->assertOk()->assertDontSee('data-why-note', false);
    }

    public function test_a_note_that_reads_like_a_machine_is_asked_for_again_and_dropped_if_the_second_is_no_better(): void
    {
        $asked = [];
        $answers = ['এই গল্প মায়ের স্মৃতির এক অসাধারণ প্রতিচ্ছবি।', 'জানালাটা খোলাই থাকল, চিঠিগুলো ভিজল। ওই না-সরানোটুকুর জন্যই রাখলাম।'];
        Claude::$fake = function ($purpose, $user) use (&$asked, &$answers) {
            $asked[] = $user;

            return ['note' => array_shift($answers)];
        };
        $post = $this->piece();

        $this->assertSame('জানালাটা খোলাই থাকল, চিঠিগুলো ভিজল। ওই না-সরানোটুকুর জন্যই রাখলাম।', WhyNote::draft($post));
        $this->assertCount(2, $asked);
        $this->assertStringContainsString('not usable', $asked[1]);

        Claude::$fake = fn () => ['note' => 'মর্মস্পর্শী এক লেখা।'];
        $other = $this->piece(['slug' => 'onno']);
        $this->assertNull(WhyNote::draft($other));
        $this->assertNull($other->fresh()->why_draft);
    }

    public function test_what_gives_a_machine_away_is_refused_and_a_persons_note_is_not(): void
    {
        $piece = WhyNote::plain($this->piece());
        foreach ([
            'লেখাটি পড়ে মন ভরে গেল।',                                   // the usual opening
            'চিঠি ভিজছে — কেউ সরাচ্ছে না।',                              // a dash
            'চিঠি ভিজছে: কেউ সরাচ্ছে না!',                               // colon, exclamation mark
            'জানালা, চিঠি ও শিউলি নিয়ে লেখা।',                            // a list of three
            '“বৃষ্টি এলে দরজা বন্ধ করিস না” কথাটা মনে থেকে গেল।',            // quoted words that are not in the piece
            'Nostalgia খুব চেনা, তবু রাখলাম।',                           // English
            'স্মৃতি আর বর্তমানের মেলবন্ধন।',                                // a stock word
            '',
        ] as $bad) {
            $this->assertNotNull(WhyNote::machineLike($bad, $piece), $bad);
        }
        foreach ([
            '“জানালা বন্ধ করিস না” কথাটা মায়ের, শেষে এসে সেটা আর কথা থাকে না।',
            'শিউলি গাছটা এ বছরও ফুল দিয়েছে। কেন জানি না, ওই লাইনটাই বেশি লাগল।',
        ] as $good) {
            $this->assertNull(WhyNote::machineLike($good, $piece), $good);
        }
    }

    public function test_the_desks_own_pieces_serial_episodes_and_english_pieces_get_no_note(): void
    {
        $called = 0;
        Claude::$fake = function () use (&$called) {
            $called++;

            return ['note' => 'চিঠিগুলো ভিজছে, কেউ সরাচ্ছে না।'];
        };
        $desk = $this->piece(['slug' => 'desk-er'], Author::create(['slug' => 'hatpakha-desk-t', 'display_name' => 'হাতপাখা ডেস্ক', 'is_desk' => true]));
        $serial = Serial::create(['slug' => 'kuasha', 'title' => 'কুয়াশার শহর', 'status' => 'active', 'day' => 6, 'genre' => 'রহস্য', 'logline' => 'এক শহর।']);
        $episode = $this->piece(['slug' => 'porbo', 'serial_id' => $serial->id, 'episode_no' => 2]);
        $english = $this->piece(['slug' => 'eng', 'language' => 'en']);
        $draft = $this->piece(['slug' => 'khosra', 'status' => 'draft']);

        foreach ([$desk, $episode, $english, $draft] as $p) {
            $this->assertNull(WhyNote::draft($p->fresh()));
        }
        $this->assertSame(0, $called);
    }

    public function test_the_morning_job_drafts_only_for_new_pieces_without_a_note_and_leaves_a_skipped_piece_alone(): void
    {
        $called = 0;
        Claude::$fake = function () use (&$called) {
            $called++;

            return ['note' => 'চিঠিগুলো ভিজছে, কেউ সরাচ্ছে না।'];
        };
        $new = $this->piece(['slug' => 'notun']);
        $skipped = $this->piece(['slug' => 'bad']);
        $skipped->forceFill(['why_draft' => ''])->saveQuietly();
        $noted = $this->piece(['slug' => 'achhe']);
        WhyNote::approve($noted, 'আগের টীকা।');
        $old = $this->piece(['slug' => 'purono', 'published_at' => '2026-11-01 04:00:00']);

        $this->assertSame(1, WhyNote::daily());
        $this->assertSame(1, $called);
        $this->assertNotEmpty($new->fresh()->why_draft);
        $this->assertSame('', $skipped->fresh()->why_draft);
        $this->assertNull($old->fresh()->why_draft);

        config(['ai.enabled' => false]);
        $this->piece(['slug' => 'aro']);
        $this->assertSame(0, WhyNote::daily());
        $this->assertSame(1, $called);
    }

    public function test_the_owner_changes_approves_skips_and_removes_notes_in_the_desk_and_their_own_words_lead_the_examples(): void
    {
        Claude::$fake = fn () => ['note' => 'চিঠিগুলো ভিজছে, কেউ সরাচ্ছে না।'];
        $a = $this->piece(['slug' => 'ek']);
        $b = $this->piece(['slug' => 'dui']);
        $c = $this->piece(['slug' => 'tin']);
        foreach ([$a, $b, $c] as $p) {
            WhyNote::draft($p);
        }
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->assertFalse(EditorNotes::canAccess());
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->assertSame('3', EditorNotes::getNavigationBadge());

        Livewire::test(EditorNotes::class)
            ->assertSee('খোলা জানালা')
            ->call('approve', $a->id)                                      // taken as drafted
            ->set('text.'.$b->id, 'মায়ের কথাটা শেষে এসে অন্য মানে পায়। তাই রাখা।')
            ->call('approve', $b->id)                                      // the owner's own words
            ->call('skip', $c->id);

        $this->assertSame('চিঠিগুলো ভিজছে, কেউ সরাচ্ছে না।', $a->fresh()->why_note);
        $this->assertSame('মায়ের কথাটা শেষে এসে অন্য মানে পায়। তাই রাখা।', $b->fresh()->why_note);
        $this->assertNull($c->fresh()->why_note);
        $this->assertSame('', $c->fresh()->why_draft);
        $this->assertNull(EditorNotes::getNavigationBadge());
        $this->assertSame('মায়ের কথাটা শেষে এসে অন্য মানে পায়। তাই রাখা।', WhyNote::examples()[0]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'why_note.approved']);

        Livewire::test(EditorNotes::class)->set('text.'.$a->id, '   ')->call('remove', $a->id);
        $this->assertNull($a->fresh()->why_note);
    }

    /** D466 (owner: "All places have থেমে গেলাম. All notes look AI written"). */
    public function test_a_note_may_not_make_the_move_the_last_notes_made(): void
    {
        $stopped = ['“জলমাপ চুম্বন” পড়ে থেমে গেলাম।', '“ওষুধের পাতার মধ্যে বন্দি” পড়ে আমি থামলাম।', '“আপনি তাদের কণ্ঠ খুঁজে দেন” শুনে আরহানের সঙ্গে আমিও থমকে গেলাম।'];
        foreach ($stopped as $n) {
            $this->assertContains('stopped', WhyNote::moves($n), $n);
            $this->assertTrue(WhyNote::worn($n));
        }
        $this->assertNotNull(WhyNote::repeats('জানালার কথায় এসে থমকে যাই।', [$stopped[0]]));
        $this->assertNotNull(WhyNote::repeats('“ভিজে হাওয়াটা” দিয়ে শুরু, আর কিছু লাগে না।', [$stopped[0], $stopped[1]]), 'A third note that opens with a quotation');
        $this->assertNull(WhyNote::repeats('জানালাটা কেউ বন্ধ করে না কেন?', $stopped));
        $this->assertFalse(WhyNote::worn('জানালাটা কেউ বন্ধ করে না কেন?'));

        // a draft that repeats the page is asked for again with the reason, and the second, different one is kept
        $first = $this->piece(['slug' => 'ek']);
        WhyNote::approve($first, 'ভিজে চিঠির কথায় এসে থেমে গেলাম।');
        $asked = [];
        Claude::$fake = function (...$args) use (&$asked) {
            $asked[] = (string) ($args[1] ?? "");

            return ['note' => count($asked) === 1 ? 'জানালার কথায় আমিও থেমে গেলাম।' : 'জানালাটা কেউ বন্ধ করে না কেন?'];
        };
        $second = $this->piece(['slug' => 'dui']);
        $this->assertSame('জানালাটা কেউ বন্ধ করে না কেন?', WhyNote::draft($second));
        $this->assertCount(2, $asked);
        $this->assertStringContainsString('The way in for this note: ', $asked[0]);
        $this->assertStringContainsString('ভিজে চিঠির কথায় এসে থেমে গেলাম।', $asked[0], 'The page so far is shown, so it is not repeated');
        $this->assertStringContainsString('the same move as a recent note (stopped)', $asked[1]);

        // two drafts in a row get two different ways in
        $a = WhyNote::angle(1);
        $this->assertNotSame($a, WhyNote::angle(1));
    }

    public function test_the_owner_can_have_the_worn_notes_written_again_and_reads_the_new_ones_first(): void
    {
        $a = $this->piece(['slug' => 'ek']);
        $b = $this->piece(['slug' => 'dui']);
        $c = $this->piece(['slug' => 'tin']);
        WhyNote::approve($a, '“ভিজে হাওয়াটা ঘরে ঢুকুক” পড়ে থেমে গেলাম।');
        WhyNote::approve($b, 'মায়ের কথাটা শেষে এসে অন্য মানে পায়।');
        $c->forceFill(['why_draft' => 'জানালার কথায় থমকে গেলাম।'])->saveQuietly();
        Claude::$fake = fn () => ['note' => 'জানালাটা কেউ বন্ধ করে না কেন?'];
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));

        Livewire::test(EditorNotes::class)->assertSee('একই ছাঁচের টীকা নতুন করে লিখুন')->call('redoWorn');

        $this->assertNull($a->fresh()->why_note, 'The worn note is off the piece until the owner approves the new one');
        $this->assertNotSame('', (string) $a->fresh()->why_draft);
        $this->assertFalse(WhyNote::worn((string) $a->fresh()->why_draft));
        $this->assertSame('মায়ের কথাটা শেষে এসে অন্য মানে পায়।', $b->fresh()->why_note, 'A note that is not worn is left alone');
        $this->assertFalse(WhyNote::worn((string) $c->fresh()->why_draft));
        Livewire::test(EditorNotes::class)->assertDontSee('একই ছাঁচের টীকা নতুন করে লিখুন');
    }
    public function test_one_note_is_written_again_at_the_owners_click_and_the_old_one_is_told_to_the_writer_of_the_new(): void
    {
        $notes = ['চিঠিগুলো ভিজছে, কেউ সরাচ্ছে না।', 'শেষ লাইনে মা একবারও মুখ তোলেন না।', 'জানালার কাচে আঙুলের দাগটাই গল্প।'];
        $asked = [];
        Claude::$fake = function (...$args) use (&$notes, &$asked) {
            $asked[] = (string) $args[1];

            return ['note' => array_shift($notes)];
        };
        $a = $this->piece(['slug' => 'ek']);
        $b = $this->piece(['slug' => 'dui']);
        WhyNote::draft($a);
        WhyNote::draft($b);
        WhyNote::approve($b, 'শেষ লাইনে মা একবারও মুখ তোলেন না।');
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));

        // a shown note: it comes down, the new draft waits for the owner
        Livewire::test(EditorNotes::class)->call('redo', $b->id)->assertSet('text.'.$b->id, 'জানালার কাচে আঙুলের দাগটাই গল্প।');
        $this->assertNull($b->fresh()->why_note);
        $this->assertSame('জানালার কাচে আঙুলের দাগটাই গল্প।', $b->fresh()->why_draft);
        $this->assertStringContainsString('শেষ লাইনে মা একবারও মুখ তোলেন না।', end($asked));   // the old words are named as not to be repeated

        // no new draft comes (the AI is off): the old draft stays as it was
        config(['ai.enabled' => false]);
        Livewire::test(EditorNotes::class)->call('redo', $a->id);
        $this->assertSame('চিঠিগুলো ভিজছে, কেউ সরাচ্ছে না।', $a->fresh()->why_draft);
    }
}
