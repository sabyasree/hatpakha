<?php

namespace Tests\Feature;

use App\Ai\Claude;
use App\Enums\Role;
use App\Models\EditorTask;
use App\Models\ReaderEntry;
use App\Models\ReaderPrompt;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\Kolom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D175 (owner): পাঠকের কলম. The agents open, promote, screen and propose; the owner publishes. */
class KolomTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Claude::$fake = null;
        parent::tearDown();
    }

    private function entry(array $extra = []): array
    {
        return $extra + ['name' => 'মিতা সেন', 'body' => 'মা ডাকলেন। আমি ফিরিনি। এখন ফিরি।', 'agree' => '1'];
    }

    public function test_monday_opens_a_theme_and_makes_the_invitation_ready_for_social(): void
    {
        $p = Kolom::openWeek();
        $this->assertSame(['open', 'six', 'ছয় শব্দে মা'], [$p->status, $p->kind, $p->title]);
        $s = SocialPost::where('kind', 'kolom')->sole();
        $this->assertStringContainsString($p->url(), $s->texts['facebook']);
        $this->assertStringContainsString('ছয় শব্দে মা', $s->texts['instagram']);
        $this->assertSame($p->url(), \App\Filament\Pages\Marketing::link($s), 'Facebook links to the week\'s page');
        $this->assertSame('ready', $s->fresh()->status, 'Waits on the marketing page; goes out by itself only with the owner\'s automatic switch');

        $this->get('/kolom/')->assertOk()->assertSee('ছয় শব্দে মা')->assertSee('name="body"', false)->assertSee('পাঠান');
        $this->get('/')->assertSee('পাঠকের কলম')->assertSee('ছয় শব্দে মা');

        $second = Kolom::openWeek();
        $this->assertSame('closed', $p->fresh()->status);
        $this->assertSame('ছোটবেলার বন্ধুকে', $second->title, 'Themes go in order');
    }

    public function test_anyone_can_send_an_entry_but_nothing_shows_until_the_owner_publishes(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\PerRouteThrottle::class);   // the 6-a-minute limit is not what this checks
        $p = Kolom::openWeek();
        $this->post('/kolom/', $this->entry())->assertRedirect(url('/kolom').'/#sent')->assertSessionHas('kolom_sent');
        $e = ReaderEntry::sole();
        $this->assertSame(['মিতা সেন', 'new', null], [$e->name, $e->status, $e->user_id]);
        $this->get('/kolom/')->assertSee('আপনার লেখা পৌঁছেছে')->assertSee('আমি ফিরিনি');   // D266: the sender sees their own words back
        $this->flushSession();
        $this->get('/kolom/')->assertDontSee('আমি ফিরিনি');   // nobody else does

        $this->post('/kolom/', $this->entry(['name' => '']))->assertSessionHasErrors('name');
        $this->post('/kolom/', $this->entry(['agree' => null]))->assertSessionHasErrors('agree');
        $this->post('/kolom/', $this->entry(['body' => 'এক দুই তিন চার পাঁচ ছয় সাত আট নয় দশ']))->assertSessionHasErrors('body');   // six words
        $this->post('/kolom/', $this->entry(['body' => 'দেখুন https://spam.example']))->assertSessionHasErrors('body');
        $this->post('/kolom/', $this->entry(['body' => '<script>alert(1)</script> মা আছেন পাশে']))->assertRedirect();
        $this->assertStringNotContainsString('<script', ReaderEntry::latest('id')->first()->body);
        $this->post('/kolom/', $this->entry(['website' => 'http://bot']))->assertRedirect();
        $this->assertSame(2, ReaderEntry::count(), 'The robot\'s entry is dropped quietly');

        $this->post('/kolom/', $this->entry(['body' => 'তৃতীয় লেখা মায়ের জন্য']))->assertRedirect();
        $this->post('/kolom/', $this->entry(['body' => 'চতুর্থ লেখা মায়ের জন্য']))->assertSessionHasErrors('body');   // three per person a week
    }

    public function test_the_ai_screens_and_proposes_ten_and_the_owner_publishes_them(): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
        $p = Kolom::openWeek();
        foreach (range(1, 12) as $i) {
            ReaderEntry::create(['reader_prompt_id' => $p->id, 'name' => 'পাঠক '.$i, 'body' => 'লেখা নম্বর '.$i, 'sender_hash' => 'h'.$i, 'anonymous' => $i === 12]);
        }
        Claude::$fake = fn ($purpose, $user) => ['entries' => ReaderEntry::all()->map(fn ($e) => ['id' => $e->id, 'ok' => $e->name !== 'পাঠক 1', 'score' => $e->name === 'পাঠক 12' ? 9 : 5, 'note' => 'ঠিক আছে'])->all()];
        $this->assertSame(12, Kolom::screen());
        $this->assertSame('flagged', ReaderEntry::where('name', 'পাঠক 1')->value('status'));

        Kolom::pickWeek();
        $this->assertSame('closed', $p->fresh()->status);
        $this->assertSame(10, $p->picked()->count());
        $this->assertSame('পাঠক 12', $p->picked()->first()->name, 'Best first');
        $this->assertSame(0, $p->entries()->where('status', 'picked')->where('name', 'পাঠক 1')->count(), 'A flagged entry is never proposed');
        $this->assertSame(1, EditorTask::open('kolom')->count());
        $this->get('/kolom/')->assertDontSee('লেখা নম্বর 12');   // not public yet (D42)
        $this->post('/kolom/', $this->entry())->assertSessionHasErrors('body');   // closed

        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Resources\ReaderEntries\Pages\ListReaderEntries::class)
            ->assertSee('লেখা নম্বর 12')->callAction('publish')->assertHasNoActionErrors();
        $this->assertSame('published', $p->fresh()->status);
        $this->assertSame(0, EditorTask::open('kolom')->count());
        $this->assertSame(2, SocialPost::where('kind', 'kolom')->count(), 'The invitation, then the results');

        auth()->logout();
        $this->get('/kolom/')->assertOk()->assertSee('লেখা নম্বর 12')->assertSee('নাম প্রকাশে অনিচ্ছুক')->assertDontSee('পাঠক 12')->assertDontSee('লেখা নম্বর 1”');
        $this->get($p->url())->assertOk()->assertSee('লেখা নম্বর 5')->assertSee('data-kolom-share', false)->assertSee('data-kolom-dialog', false);
        $this->get('/sitemap-sections.xml')->assertSee('/kolom/', false);
    }

    public function test_without_ai_the_owner_still_gets_a_proposal_and_can_change_it(): void
    {
        config(['ai.enabled' => false]);
        $p = Kolom::openWeek();
        $a = ReaderEntry::create(['reader_prompt_id' => $p->id, 'name' => 'ক', 'body' => 'প্রথম লেখা এখানে', 'sender_hash' => 'a']);
        $b = ReaderEntry::create(['reader_prompt_id' => $p->id, 'name' => 'খ', 'body' => 'দ্বিতীয় লেখা এখানে', 'sender_hash' => 'b']);
        Kolom::pickWeek();
        $this->assertSame(2, $p->picked()->count());

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Resources\ReaderEntries\Pages\ListReaderEntries::class)->callTableAction('reject', $b);
        Kolom::publish($p->fresh());
        auth()->logout();
        $this->get('/kolom/')->assertSee('প্রথম লেখা এখানে')->assertDontSee('দ্বিতীয় লেখা এখানে');
    }

    /** D265: a signed-in writer hears by e-mail that their words were chosen; a guest is offered that on the form. */
    public function test_a_chosen_signed_in_writer_is_told_by_email_once(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        config(['ai.enabled' => false]);
        $p = Kolom::openWeek();
        $this->get('/kolom/')->assertSee('বাছাই হওয়ার খবর ই-মেলে পাবেন', false)->assertSee('সাইন ইন করে লিখলে');
        $reader = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($reader)->get('/kolom/')->assertSee('বাছাই হলে শনিবার আপনাকে ই-মেলে জানিয়ে দেব');
        auth()->logout();
        $mine = ReaderEntry::create(['reader_prompt_id' => $p->id, 'user_id' => $reader->id, 'name' => 'ক', 'body' => 'আমার ছোট্ট লেখা', 'sender_hash' => 'a']);
        ReaderEntry::create(['reader_prompt_id' => $p->id, 'name' => 'খ', 'body' => 'অতিথির লেখা', 'sender_hash' => 'b']);
        Kolom::pickWeek();
        $this->assertTrue(Kolom::publish($p->fresh()));
        $this->assertFalse(Kolom::publish($p->fresh()), 'Published once');
        \Illuminate\Support\Facades\Notification::assertSentToTimes($reader, \App\Notifications\TemplateMail::class, 1);
        \Illuminate\Support\Facades\Notification::assertSentTo($reader, \App\Notifications\TemplateMail::class,
            fn ($n) => $n->key === 'kolom_picked' && $n->url === $mine->fresh()->url() && str_contains($n->values['{ফেসবুক}'], 'facebook.com/sharer') && str_contains($n->values['{লেখা}'], 'আমার ছোট্ট লেখা'));
    }

    /** D266 (owner: "why can people write so big?"): a one-line memory stays a line or two, 160 characters. */
    public function test_a_memory_stays_short_and_a_letter_may_have_paragraphs(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\PerRouteThrottle::class);
        $p = ReaderPrompt::create(['slug' => 'brishti', 'kind' => 'memory', 'title' => 'প্রথম বৃষ্টির দিন', 'ask' => 'এক-দু লাইনে।', 'max_chars' => 240, 'status' => 'open', 'opens_at' => now(), 'closes_at' => now()->addDays(3)]);
        $this->assertSame(160, $p->limit(), 'The stricter rule holds for a week opened before it');
        $this->post('/kolom/', $this->entry(['body' => "স্মৃতির পাতায় সেই বর্ষা\nবর্ষার প্রথম বৃষ্টি,\nতুমুল ঝড়ে আশ্রয় সেই স্কুলের ক্লাসরুম।"]))->assertSessionHasErrors(['body' => 'এক লাইনের স্মৃতি: এক-দুই লাইনে লিখুন।']);
        $this->post('/kolom/', $this->entry(['body' => str_repeat('বৃষ্টি ', 30)]))->assertSessionHasErrors('body');
        $this->post('/kolom/', $this->entry(['body' => "মা ছাতা নিয়ে স্টেশনে দাঁড়িয়ে ছিল।\nআমি ভিজে ভিজে হেঁটে এলাম।"]))->assertSessionHasNoErrors();

        $p->update(['status' => 'closed']);
        $letter = ReaderPrompt::create(['slug' => 'bondhu', 'kind' => 'letter', 'title' => 'ছোটবেলার বন্ধুকে', 'ask' => 'চিঠি', 'max_chars' => 600, 'status' => 'open', 'opens_at' => now(), 'closes_at' => now()->addDays(3)]);
        $this->post('/kolom/', $this->entry(['body' => "বাবলু,\n\nকতদিন তোর সাথে কথা হয় না।\n\nভালো থাকিস।\n\nইতি,\nতোর বন্ধু"]))->assertSessionHasNoErrors();
        $this->assertSame(2, ReaderEntry::count());
    }

    /** D449: between Saturday evening and Monday morning the home page's slot is not left empty. */
    public function test_the_home_page_slot_is_not_empty_between_two_themes(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-19 14:00:00');   // a Saturday, 7:30pm in India
        $this->get('/')->assertOk()->assertSee('data-kolom="between"', false)->assertSee('নতুন বিষয় সোমবার সকালে')->assertSee('এ সপ্তাহের লেখা নেওয়া শেষ');

        $old = ReaderPrompt::create(['slug' => 'purono', 'kind' => 'memory', 'title' => 'শীতের সকাল', 'ask' => 'এক-দু লাইনে।', 'max_chars' => 240, 'status' => 'published', 'opens_at' => '2026-12-07 01:00:00', 'closes_at' => '2026-12-12 12:30:00', 'published_at' => '2026-12-13 02:30:00']);
        ReaderEntry::create(['reader_prompt_id' => $old->id, 'name' => 'ক', 'body' => 'কুয়াশায় ঢাকা মাঠ', 'sender_hash' => 'a', 'status' => 'picked']);
        ReaderEntry::create(['reader_prompt_id' => $old->id, 'name' => 'খ', 'body' => 'বাদ পড়া লেখা', 'sender_hash' => 'b', 'status' => 'rejected']);
        $this->get('/')->assertOk()->assertSee('data-kolom="between"', false)->assertSee('কুয়াশায় ঢাকা মাঠ')->assertSee($old->url(), false)->assertDontSee('বাদ পড়া লেখা');

        ReaderPrompt::create(['slug' => 'notun', 'kind' => 'memory', 'title' => 'প্রথম বৃষ্টির দিন', 'ask' => 'এক-দু লাইনে।', 'max_chars' => 240, 'status' => 'open', 'opens_at' => '2026-12-19 13:00:00', 'closes_at' => '2026-12-24 12:30:00']);
        $this->get('/')->assertOk()->assertDontSee('data-kolom="between"', false)->assertSee('প্রথম বৃষ্টির দিন');
    }

    /** D472 (owner: a writer sent two entries, saw nothing and asked where they went). */
    public function test_a_signed_in_sender_sees_their_own_entries_and_where_they_stand_and_nobody_else_does(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\PerRouteThrottle::class);
        $p = Kolom::openWeek();
        $me = \App\Models\User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($me)->post('/kolom/', $this->entry(['body' => 'ট্রেন ছাড়ল। বাড়ি তবু দূরে রইল।']))->assertSessionHas('kolom_sent');
        $this->flushSession();
        $this->actingAs($me)->get('/kolom/')->assertOk()->assertSee('আপনার পাঠানো লেখা')->assertSee('বাড়ি তবু দূরে রইল')->assertSee('শনিবার সকালে ফল');
        $this->actingAs(\App\Models\User::factory()->create(['email_verified_at' => now()]))->get('/kolom/')->assertDontSee('আপনার পাঠানো লেখা')->assertDontSee('বাড়ি তবু দূরে রইল');
        auth()->logout();
        $this->flushSession();
        $this->get('/kolom/')->assertDontSee('বাড়ি তবু দূরে রইল');

        $e = ReaderEntry::where('user_id', $me->id)->sole();
        $e->forceFill(['status' => 'picked'])->save();
        $p->forceFill(['status' => 'published', 'published_at' => now()])->save();
        $this->actingAs($me)->get('/kolom/')->assertSee('বাছাই হয়েছে')->assertSee($e->fresh()->url(), false);
    }
}
