<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\WritersRoomDesk;
use App\Models\AddaPost;
use App\Models\Author;
use App\Models\ReaderEntry;
use App\Models\User;
use App\Notifications\TemplateMail;
use App\Support\Kolom;
use App\Support\OpenAdda;
use App\Support\WritersRoom;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * D453 (owner: "build all and the public room takes /adda/ and the writers' room moves inside it. Make AI handle
 * everything… Build with kolom joined… publish kolom result on Saturday morning"): হাতপাখা আড্ডা, the open room.
 */
class OpenAddaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-21 03:30:00');   // a Monday, 9:00 in Kolkata
    }

    protected function tearDown(): void
    {
        \App\Ai\Claude::$fake = null;
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function reader(string $name): User
    {
        return User::factory()->create(['name' => $name, 'email_verified_at' => '2026-12-01 00:00:00']);
    }

    /** The AI passes every post except one holding the word given, and answers a waiting post with one fixed line. */
    private function ai(?string $bad = null): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
        \App\Ai\Claude::$fake = function ($purpose, $user) use ($bad) {
            preg_match_all('~<post id="(\d+)">(.*?)</post>~su', $user, $m, PREG_SET_ORDER);
            if ($purpose === 'adda') {
                return ['replies' => array_map(fn ($x) => ['id' => (int) $x[1], 'reply' => 'বাহ, তারপর কী হল?'], $m)];
            }

            return ['checks' => array_map(fn ($x) => ['id' => (int) $x[1], 'ok' => ! ($bad && str_contains($x[2], $bad)), 'reason' => 'কারণ'], $m)];
        };
    }

    public function test_everyone_reads_the_open_room_and_the_writers_room_is_a_locked_door_inside_it(): void
    {
        $r = $this->get('/adda/')->assertOk()->assertSee('হাতপাখা আড্ডা')->assertSee('খোলা আড্ডা')->assertSee('সাইন ইন করে লিখুন')
            ->assertSee('প্রথম কথাটি আপনার হোক।')->assertSee('লেখকের ঘর')->assertSee('হাতপাখায় আপনার লেখা প্রকাশ হলে ঢুকতে পারবেন')
            ->assertSee('/adda/niyom/', false)->assertDontSee('noindex', false)->assertDontSee('data-adda-people', false);
        $this->assertStringNotContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $this->get('/adda/niyom/')->assertOk()->assertSee('আড্ডার নিয়ম')->assertSee('কোনো কথায় আপত্তি থাকলে');
        $this->get('/adda/lekhok/')->assertOk()->assertSee('ভিতরে যেতে সাইন ইন করুন')->assertSee('noindex', false);
        $this->post('/adda', ['body' => 'অতিথির কথা'])->assertRedirect();   // to sign in
        $this->assertSame(0, AddaPost::count());

        $map = (string) $this->get('/sitemap-sections.xml')->getContent();
        $this->assertStringContainsString('/adda/</loc>', $map);
        $this->assertStringContainsString('/adda/niyom/', $map);
        $this->assertStringNotContainsString('/adda/lekhok', $map);
    }

    public function test_a_signed_in_reader_agrees_once_writes_is_screened_and_is_read_by_everyone(): void
    {
        $this->ai();
        $rina = $this->reader('রিনা দাস');
        $this->actingAs($rina)->get('/adda/')->assertSee('প্রথম কথাটি আপনার হোক।')->assertSee('পাঠান')->assertSee('আমার বয়স ১৮ বা তার বেশি');
        $this->post('/adda', ['body' => 'আজ সকালে খুব কুয়াশা।'])->assertSessionHasErrors('agree');
        $this->post('/adda', ['body' => "আজ সকালে খুব <b>কুয়াশা</b>।", 'agree' => 1])->assertRedirect()->assertSessionHas('adda', fn ($v) => $v[0] === 'ok');
        $post = AddaPost::first();
        $this->assertSame(['khola', 'shown', 'আজ সকালে খুব কুয়াশা।'], [$post->room, $post->status, $post->body]);
        $this->assertNotNull($rina->fresh()->adda_agreed_at);
        $this->get('/adda/')->assertDontSee('আমার বয়স ১৮ বা তার বেশি');

        // a second reader replies and likes; nobody likes their own words; a second press takes the like back
        $amal = $this->reader('অমল সেন');
        $this->actingAs($amal)->post('/adda/'.$post->id.'/uttor', ['body' => 'এখানেও তাই।', 'agree' => 1])->assertRedirect();
        $this->post('/adda/'.$post->id.'/bhalo')->assertRedirect();
        $this->assertSame(1, $post->fresh()->likes);
        $this->actingAs($rina)->post('/adda/'.$post->id.'/bhalo');
        $this->assertSame(1, $post->fresh()->likes);
        $this->actingAs($amal)->post('/adda/'.$post->id.'/bhalo');
        $this->assertSame(0, $post->fresh()->likes);
        $this->post('/adda/'.$post->id.'/bhalo');

        // a guest reads both, and is sent to sign in to like or write
        auth()->logout();
        $this->get('/adda/')->assertOk()->assertSee('আজ সকালে খুব কুয়াশা।')->assertSee('রিনা দাস')->assertSee('এখানেও তাই।')->assertSee('ভালো লাগল · ১');
        $this->get('/adda/'.$post->id.'/')->assertOk()->assertSee('১টি জবাব')->assertSee('অমল সেন')->assertSee('সাইন ইন করে লিখুন')
            ->assertSee('noindex', false)->assertSee('DiscussionForumPosting', false);
        // the writers' room knows nothing of it
        $this->assertSame(0, AddaPost::where('room', 'lekhok')->count());
    }

    public function test_a_doubtful_post_or_one_with_a_link_waits_for_the_owner_and_only_its_writer_sees_it(): void
    {
        $this->ai('বাজে');
        $rina = $this->reader('রিনা দাস');
        $this->actingAs($rina)->post('/adda', ['body' => 'এটা একটা বাজে কথা', 'agree' => 1])->assertSessionHas('adda', fn ($v) => $v[0] === 'wait');
        $this->post('/adda', ['body' => 'দেখুন https://example.com/x']);
        $this->assertSame(['held', 'held'], AddaPost::orderBy('id')->pluck('status')->all());
        $this->get('/adda/')->assertSee('এটা একটা বাজে কথা')->assertSee('আপনার কথা জমা হয়েছে');
        auth()->logout();
        $this->get('/adda/')->assertDontSee('এটা একটা বাজে কথা')->assertDontSee('example.com');
        $this->get('/adda/1/')->assertNotFound();

        // someone whose address is not confirmed, or who is shut out, cannot write
        $new = User::factory()->create(['email_verified_at' => null]);
        $this->assertFalse(OpenAdda::canWrite($new));
        $rina->forceFill(['adda_blocked_at' => now()])->save();
        $this->actingAs($rina->fresh())->post('/adda', ['body' => 'আবার লিখছি'])->assertForbidden();
    }

    public function test_the_desk_posts_about_a_new_piece_welcomes_a_newcomer_and_answers_a_post_nobody_answered(): void
    {
        $this->ai();
        $w = $this->reader('মিতা রায়');
        $a = Author::create(['slug' => 'mita', 'display_name' => 'মিতা রায়', 'display_name_bn' => 'মিতা রায়', 'user_id' => $w->id]);
        $piece = $this->makePost(['slug' => 'kuasha', 'title' => 'কুয়াশার সকাল', 'published_at' => '2026-12-20 23:00:00'], $a);

        // morning: once a day, fixed words about a real piece, marked as the desk's
        $this->assertSame(1, OpenAdda::morning());
        $this->assertSame(0, OpenAdda::morning(), 'Once a day');
        $m = AddaPost::where('desk', 'morning')->first();
        $this->assertSame([null, $piece->id, 'shown'], [$m->user_id, $m->post_id, $m->status]);
        $this->get('/adda/')->assertSee('কুয়াশার সকাল')->assertSee('ডেস্ক · স্বয়ংক্রিয়')->assertSee('লেখাটি পড়ুন')->assertSee('হাতপাখা ডেস্ক');

        // a newcomer's first post: answered (with a welcome) twenty minutes on; an old hand's waits four hours
        $rina = $this->reader('রিনা দাস');
        $t = OpenAdda::write($rina, 'আজ প্রথমবার এলাম।');
        $this->assertSame(0, OpenAdda::answer(), 'Not at once');
        Carbon::setTestNow('2026-12-21 04:00:00');
        $this->assertSame(1, OpenAdda::run());
        $r = $t->replies()->first();
        $this->assertSame(['answer', null, 'আড্ডায় স্বাগত! বাহ, তারপর কী হল?'], [$r->desk, $r->user_id, $r->body]);
        $t2 = OpenAdda::write($rina, 'আর একটা কথা।');
        Carbon::setTestNow('2026-12-21 05:00:00');
        $this->assertSame(0, OpenAdda::answer());
        Carbon::setTestNow('2026-12-21 08:30:00');
        $this->assertSame(1, OpenAdda::answer());
        $this->assertSame('বাহ, তারপর কী হল?', $t2->replies()->first()->body);

        // without the AI a newcomer still gets the fixed welcome; with the switches off, nothing
        config(['ai.enabled' => false]);
        $amal = $this->reader('অমল সেন');
        $t3 = AddaPost::create(['user_id' => $amal->id, 'room' => 'khola', 'body' => 'নমস্কার', 'status' => 'shown', 'last_at' => now()]);
        Carbon::setTestNow('2026-12-21 09:00:00');
        $this->assertSame(1, OpenAdda::welcome());
        $this->assertSame('welcome', $t3->replies()->first()->desk);
        OpenAdda::setJob('welcome', false);
        OpenAdda::setJob('morning', false);
        $t4 = AddaPost::create(['user_id' => $this->reader('নতুন')->id, 'room' => 'khola', 'body' => 'কেমন আছেন', 'status' => 'shown', 'last_at' => now()]);
        Carbon::setTestNow('2026-12-22 03:30:00');
        $this->assertSame(0, OpenAdda::run());
        $this->assertSame(0, $t4->replies()->count());
    }

    public function test_a_talk_is_offered_to_google_only_with_three_replies_and_a_reader_is_told_of_replies(): void
    {
        Notification::fake();
        config(['mail.off_live' => 'allow', 'mail.default' => 'smtp']);
        $this->ai();
        $rina = $this->reader('রিনা দাস');
        $amal = $this->reader('অমল সেন');
        $t = OpenAdda::write($rina, 'শীতে কী পড়ছেন?');
        OpenAdda::write($amal, 'পুরনো পূজাবার্ষিকী।', $t);
        OpenAdda::write($amal, 'আর কিছু কবিতা।', $t);
        $this->get('/adda/'.$t->id.'/')->assertSee('noindex', false);
        $this->assertStringNotContainsString('/adda/'.$t->id.'/', (string) $this->get('/sitemap-sections.xml')->getContent());
        OpenAdda::write($amal, 'আপনি?', $t);
        $html = (string) $this->get('/adda/'.$t->id.'/')->assertOk()->assertDontSee('noindex', false)->getContent();
        $this->assertStringContainsString('"@type":"DiscussionForumPosting"', $html);
        $this->assertStringContainsString('"userInteractionCount":3', $html);
        $this->assertStringContainsString('/adda/'.$t->id.'/', (string) $this->get('/sitemap-sections.xml')->getContent());

        $this->assertSame(1, WritersRoom::tell());
        Notification::assertSentTo($rina, TemplateMail::class, fn (TemplateMail $n) => $n->key === 'adda_reply' && str_contains($n->url, '/adda/'.$t->id.'/'));
        Notification::assertNotSentTo($amal, TemplateMail::class);
    }

    public function test_the_readers_column_closes_on_friday_is_published_on_saturday_and_joins_the_adda(): void
    {
        config(['ai.enabled' => false]);
        $p = Kolom::openWeek();
        $this->assertSame('2026-12-25 21:00', $p->closes_at->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'), 'Friday 9pm in India');
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->keyBy('description');
        $this->assertSame('0 21 * * 5', $events['reader entries picked']->expression);
        $this->assertSame('0 8 * * 6', $events['reader picks published']->expression);
        $this->get('/adda/')->assertSee('data-adda-kolom', false)->assertSee($p->title)->assertSee('সেরা দশটি শনিবার সকালে ছাপা হয়');
        $this->get('/kolom/')->assertSee('শনিবার সকালে সেরা দশটি লেখা এখানে')->assertDontSee('রবিবার');

        $rina = $this->reader('রিনা দাস');
        $e = ReaderEntry::create(['reader_prompt_id' => $p->id, 'user_id' => $rina->id, 'name' => 'রিনা দাস', 'body' => 'মা ছাতা নিয়ে দাঁড়িয়ে ছিল।', 'sender_hash' => 'a']);
        Kolom::pickWeek();
        Carbon::setTestNow('2026-12-26 02:30:00');   // Saturday 8:00 in Kolkata
        $this->assertTrue(Kolom::publish($p->fresh()));

        // the adda opens a talk about the picks, and its top card shows them
        $talk = AddaPost::where('reader_prompt_id', $p->id)->first();
        $this->assertSame(['kolom', 'khola', 'shown'], [$talk->desk, $talk->room, $talk->status]);
        $this->get('/adda/')->assertSee('পাঠকের কলম · এ সপ্তাহের বাছাই')->assertSee('মা ছাতা নিয়ে দাঁড়িয়ে ছিল।')->assertSee('বাছাই লেখাগুলো পড়ুন');
        $this->get($p->url())->assertSee('data-kolom-talk', false)->assertSee('শেয়ার করুন')->assertSee('data-kolom-canvas', false);

        // the entry's own page: the words, every way to share, never offered to search engines
        $url = '/kolom/'.$p->slug.'/'.$e->id.'/';
        $this->get($url)->assertOk()->assertSee('মা ছাতা নিয়ে দাঁড়িয়ে ছিল।')->assertSee('রিনা দাস')->assertSee('wa.me', false)->assertSee('facebook.com/sharer', false)
            ->assertSee('data-kolom-share', false)->assertSee('noindex', false);
        $this->get('/kolom/'.$p->slug.'/99999/')->assertNotFound();

        // "ভালো লাগল" on a picked entry: by another reader, not by its writer
        $this->actingAs($rina)->post('/kolom/bhalo/'.$e->id)->assertRedirect();
        $this->assertSame(0, $e->fresh()->likes);
        $this->actingAs($this->reader('অমল সেন'))->post('/kolom/bhalo/'.$e->id)->assertRedirect();
        $this->assertSame(1, $e->fresh()->likes);
    }

    public function test_the_owner_switches_the_desks_jobs_and_opens_a_writers_question_hour(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        Livewire::test(WritersRoomDesk::class)->assertSee('সকালের কথা')->call('toggleJob', 'answer')
            ->set('hourWriter', 'মিতা রায়')->set('hourWords', 'বুধবার সন্ধ্যায় আপনাদের প্রশ্নের উত্তর দেবেন।')->call('openHour');
        $this->assertFalse(OpenAdda::jobOn('answer'));
        $this->assertTrue(OpenAdda::jobOn('morning'));
        $hour = AddaPost::where('desk', 'hour')->first();
        $this->assertTrue($hour->pinned_until->isFuture());
        auth()->logout();
        $this->get('/adda/')->assertSee('লেখকের সঙ্গে প্রশ্নোত্তর')->assertSee('মিতা রায়');
    }

    public function test_the_menus_lead_to_the_adda_and_a_new_visitor_gets_the_welcome_card(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-welcome', $html);
        $this->assertStringContainsString('হাতপাখায় স্বাগত। এখানে যা পাবেন:', $html);
        $this->assertStringContainsString('data-news-item="adda-2026-12"', $html);
        $this->assertGreaterThanOrEqual(4, substr_count($html, '/adda/"'), 'The more sheet (twice), the desktop menu and the footer');
        $this->actingAs($this->reader('রিনা দাস'))->get('/')->assertOk()->assertDontSee('data-welcome ', false);
    }
}
