<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\WritersRoomDesk;
use App\Models\AddaPost;
use App\Models\Author;
use App\Models\EditorTask;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\TemplateMail;
use App\Support\WritersRoom;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** D420 (owner: "writers-only room… build Part 1 with the recommended choices"): লেখকের আড্ডা at /adda/. */
class WritersRoomTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 06:00:00');   // 11:30 in Kolkata
    }

    protected function tearDown(): void
    {
        \App\Ai\Claude::$fake = null;
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function writer(string $name, string $slug): User
    {
        $u = User::factory()->create(['name' => $name]);
        $a = Author::create(['slug' => $slug, 'display_name' => $name, 'display_name_bn' => $name, 'user_id' => $u->id]);
        $this->makePost(['slug' => 'piece-'.$slug, 'title' => 'লেখা '.$slug, 'published_at' => '2026-10-01 05:00:00'], $a);
        $a->refreshCount();

        return $u;
    }

    /** The AI says every post is fine, except one holding the word given. */
    private function ai(?string $bad = null): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
        \App\Ai\Claude::$fake = function ($purpose, $user) use ($bad) {
            preg_match_all('~<post id="(\d+)">(.*?)</post>~su', $user, $m, PREG_SET_ORDER);

            return ['checks' => array_map(fn ($x) => ['id' => (int) $x[1], 'ok' => ! ($bad && str_contains($x[2], $bad)), 'reason' => 'কারণ'], $m)];
        };
    }

    public function test_the_door_is_all_that_someone_who_is_not_a_published_writer_sees(): void
    {
        $r = $this->get('/adda/lekhok/')->assertOk()->assertSee('ভিতরে যেতে সাইন ইন করুন')->assertSee('noindex', false)->assertDontSee('কী বলতে চান?');
        $this->assertStringContainsString('noindex', (string) $r->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));

        $reader = User::factory()->create();
        $this->actingAs($reader)->get('/adda/lekhok/')->assertOk()->assertSee('আপনার প্রথম লেখা প্রকাশিত হলেই দরজা খুলবে')->assertDontSee('কী বলতে চান?');
        $this->post('/adda/lekhok', ['body' => 'আমি ঢুকতে চাই', 'topic' => 'alap'])->assertForbidden();
        $this->assertSame(0, AddaPost::count());

        // a piece sent but not published is not the key
        $a = Author::create(['slug' => 'notun', 'display_name' => 'নতুন', 'user_id' => $reader->id]);
        $this->makePost(['slug' => 'wait', 'status' => 'pending', 'published_at' => null], $a);
        $this->get('/adda/lekhok/')->assertSee('দরজা খুলবে');

        $this->assertStringNotContainsString('/adda/lekhok', (string) $this->get('/sitemap-pages.xml')->getContent(), 'The writers\' room is never in the sitemap');
    }

    public function test_a_writer_writes_and_a_clearly_fine_post_shows_at_once_to_the_other_writers(): void
    {
        $this->ai();
        $rina = $this->writer('রিনা দাস', 'rina');
        $amal = $this->writer('অমল সেন', 'amal');

        $this->actingAs($rina)->get('/adda/lekhok/')->assertOk()->assertSee('কী বলতে চান?')->assertSee('স্বাগত! আড্ডায় আপনার প্রথম দিন')->assertSee('আড্ডা সবে খুলেছে');
        $this->post('/adda/lekhok', ['body' => "ছোটগল্পের শেষ লাইন কীভাবে ভাবেন?\n\n<b>জানতে</b> চাই।", 'topic' => 'proshno'])->assertRedirect()->assertSessionHas('adda', fn ($v) => $v[0] === 'ok');
        $post = AddaPost::first();
        $this->assertSame('shown', $post->status);
        $this->assertSame("ছোটগল্পের শেষ লাইন কীভাবে ভাবেন?\n\nজানতে চাই।", $post->body, 'Plain text only');

        $this->actingAs($amal)->get('/adda/lekhok/')->assertSee('ছোটগল্পের শেষ লাইন কীভাবে ভাবেন?')->assertSee('রিনা দাস')->assertSee('লেখার প্রশ্ন')->assertSee('উত্তর দিন');
        $this->get('/adda/lekhok/?bishoy=khobor')->assertDontSee('ছোটগল্পের শেষ লাইন')->assertSee('এই বিষয়ে এখনও কেউ লেখেননি');
        $this->assertNotNull($amal->fresh()->adda_seen_at);
        $this->get('/adda/lekhok/')->assertDontSee('স্বাগত! আড্ডায় আপনার প্রথম দিন');

        // a reply, shown under the thread; the thread says how many
        $this->post('/adda/'.$post->id.'/uttor', ['body' => 'আমি শেষটা আগে লিখি।'])->assertRedirect();
        $this->assertSame(1, $post->replies()->where('status', 'shown')->count());
        $this->actingAs($rina)->get('/adda/'.$post->id.'/')->assertOk()->assertSee('আমি শেষটা আগে লিখি।')->assertSee('১টি উত্তর')->assertSee('অমল সেন');
        $this->get('/adda/lekhok/')->assertSee('১টি উত্তর পড়ুন');
    }

    public function test_a_doubtful_post_or_one_with_a_link_or_phone_number_waits_for_the_owner_and_only_its_writer_sees_it(): void
    {
        $this->ai('বাজে');
        $rina = $this->writer('রিনা দাস', 'rina');
        $amal = $this->writer('অমল সেন', 'amal');

        $this->actingAs($rina)->post('/adda/lekhok', ['body' => 'এটা একটা বাজে কথা', 'topic' => 'alap'])->assertSessionHas('adda', fn ($v) => $v[0] === 'wait');
        $this->post('/adda/lekhok', ['body' => 'আমার বইয়ের খবর: https://example.com/boi', 'topic' => 'khobor']);
        $this->post('/adda/lekhok', ['body' => 'ফোন করুন ৯৮৩০০১২৩৪৫ নম্বরে', 'topic' => 'alap']);
        $this->assertSame(['held', 'held', 'held'], AddaPost::orderBy('id')->pluck('status')->all());
        $this->assertSame('লিংক, ফোন নম্বর বা ই-মেল আছে', AddaPost::find(2)->reason);

        $this->get('/adda/lekhok/')->assertSee('এটা একটা বাজে কথা')->assertSee('আপনার কথা জমা হয়েছে');
        $this->actingAs($amal)->get('/adda/lekhok/')->assertDontSee('এটা একটা বাজে কথা')->assertDontSee('example.com');
        $this->get('/adda/1/')->assertNotFound();
        $this->post('/adda/1/uttor', ['body' => 'উত্তর'])->assertNotFound();

        // the owner hears of it in আজকের কাজ, and the note goes when nothing waits
        WritersRoom::watch();
        $this->assertSame(1, EditorTask::where('key', 'handover.adda')->where('status', 'open')->count());
        AddaPost::query()->update(['status' => 'removed']);
        WritersRoom::watch();
        $this->assertSame(0, EditorTask::where('key', 'handover.adda')->where('status', 'open')->count());
    }

    public function test_with_the_switch_off_every_post_waits_and_without_the_ai_a_post_waits_to_be_read(): void
    {
        $rina = $this->writer('রিনা দাস', 'rina');
        config(['ai.enabled' => false]);
        $this->actingAs($rina)->post('/adda/lekhok', ['body' => 'নমস্কার সবাইকে', 'topic' => 'alap'])->assertSessionHas('adda', fn ($v) => $v[0] === 'wait');
        $this->assertSame('new', AddaPost::first()->status);

        $this->ai();
        Setting::put(WritersRoom::AUTO, '0');
        $this->assertSame(1, WritersRoom::screen());
        $this->assertSame('held', AddaPost::first()->status, 'The owner chose to see every post first');
    }

    public function test_the_days_limit_taking_back_ones_own_words_and_two_reports_hiding_a_post(): void
    {
        $this->ai();
        $rina = $this->writer('রিনা দাস', 'rina');
        $amal = $this->writer('অমল সেন', 'amal');
        $mita = $this->writer('মিতা রায়', 'mita');

        $this->actingAs($rina);
        foreach (range(1, WritersRoom::POSTS_PER_DAY) as $i) {
            $this->post('/adda/lekhok', ['body' => 'কথা নম্বর '.$i, 'topic' => 'alap']);
        }
        $this->post('/adda/lekhok', ['body' => 'আরও একটা', 'topic' => 'alap'])->assertSessionHas('adda', fn ($v) => $v[0] === 'warn');
        $this->assertSame(WritersRoom::POSTS_PER_DAY, AddaPost::count());
        $this->get('/adda/lekhok/')->assertSee('আজ পাঁচটা কথা শুরু করেছেন');

        // her own words: she can take them back; another writer cannot
        $this->actingAs($amal)->post('/adda/1/muchhun')->assertNotFound();
        $this->actingAs($rina)->post('/adda/1/muchhun')->assertRedirect();
        $this->assertSame('removed', AddaPost::find(1)->status);
        $this->get('/adda/lekhok/')->assertDontSee('কথা নম্বর ১');

        // one report: still there, the owner hears; a second member: out of sight until the owner looks
        $this->actingAs($amal)->post('/adda/2/janan')->assertRedirect();
        $this->post('/adda/2/janan');   // the same member twice counts once
        $this->assertSame(['shown', 1], [AddaPost::find(2)->status, AddaPost::find(2)->reports]);
        $this->get('/adda/2/')->assertSee('সম্পাদককে জানানো হয়েছে');
        $this->actingAs($rina)->post('/adda/2/janan');   // nobody reports their own
        $this->assertSame(1, AddaPost::find(2)->reports);
        $this->actingAs($mita)->post('/adda/2/janan');
        $this->assertSame('held', AddaPost::find(2)->status);
    }

    public function test_the_writer_of_a_thread_is_told_of_replies_once_an_hour_and_not_with_the_switch_off(): void
    {
        Notification::fake();
        config(['mail.off_live' => 'allow', 'mail.default' => 'smtp']);
        $this->ai();
        $rina = $this->writer('রিনা দাস', 'rina');
        $amal = $this->writer('অমল সেন', 'amal');
        $thread = WritersRoom::write($rina, 'শেষ লাইন কীভাবে ভাবেন?', 'proshno');
        WritersRoom::write($amal, 'আমি শেষটা আগে লিখি। {নাম} [বোতাম]', null, $thread);
        WritersRoom::write($rina, 'ধন্যবাদ', null, $thread);   // her own reply: not told

        $this->assertSame(1, WritersRoom::tell());
        Notification::assertSentToTimes($rina, TemplateMail::class, 1);
        Notification::assertSentTo($rina, TemplateMail::class, function (TemplateMail $n) use ($rina, $thread) {
            $html = (string) $n->toMail($rina)->render();

            return $n->key === 'adda_reply' && str_contains($html, 'আমি শেষটা আগে লিখি।') && str_contains($html, 'অমল সেন') && ! str_contains($html, 'ধন্যবাদ”')
                && str_contains($n->url, '/adda/'.$thread->id.'/') && ! str_contains($n->values['{উত্তর}'], '[বোতাম]');
        });
        Notification::assertNotSentTo($amal, TemplateMail::class);
        $this->assertSame(0, WritersRoom::tell(), 'Told once');

        // another reply within the hour waits; after the hour it goes
        WritersRoom::write($amal, 'আর একটা কথা মনে পড়ল।', null, $thread);
        $this->assertSame(0, WritersRoom::tell());
        Carbon::setTestNow('2026-12-14 07:05:00');
        $this->assertSame(1, WritersRoom::tell());

        // the off switch in settings
        $this->actingAs($rina)->get('/account/settings/')->assertSee('আড্ডায় উত্তর এলে ই-মেল');
        $this->post('/account/adda-mail', ['on' => 0])->assertRedirect();
        $this->assertTrue($rina->fresh()->adda_mail_off);
        Carbon::setTestNow('2026-12-14 09:00:00');
        WritersRoom::write($amal, 'তৃতীয় উত্তর', null, $thread);
        $this->assertSame(0, WritersRoom::tell());
        $this->assertSame(0, AddaPost::whereNotNull('parent_id')->whereNull('reply_told_at')->count(), 'Nothing is held over for someone who switched it off');
    }

    public function test_the_desk_shows_what_waits_and_the_owner_shows_removes_and_shuts_a_writer_out(): void
    {
        $this->ai('বাজে');
        $rina = $this->writer('রিনা দাস', 'rina');
        $held = WritersRoom::write($rina, 'এটা একটা বাজে কথা', 'alap');
        $fine = WritersRoom::write($rina, 'নমস্কার সবাইকে', 'alap');
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        $this->assertSame('1', WritersRoomDesk::getNavigationBadge());

        Livewire::test(WritersRoomDesk::class)->assertSee('এটা একটা বাজে কথা')->assertSee('নমস্কার সবাইকে')
            ->call('showPost', $held->id)->call('removePost', $fine->id)->call('block', $rina->id);
        $this->assertSame(['shown', 'removed'], [$held->fresh()->status, $fine->fresh()->status]);
        $this->assertNotNull($rina->fresh()->adda_blocked_at);
        $this->assertNull(WritersRoomDesk::getNavigationBadge());

        // the desk may enter the room; the writer shut out sees the door and cannot write
        $this->get('/adda/lekhok/')->assertOk()->assertSee('কী বলতে চান?')->assertSee('এটা একটা বাজে কথা');
        $this->actingAs($rina->fresh())->get('/adda/lekhok/')->assertSee('আড্ডা আপনার জন্য আপাতত বন্ধ')->assertDontSee('কী বলতে চান?');
        $this->post('/adda/lekhok', ['body' => 'আবার লিখছি', 'topic' => 'alap'])->assertForbidden();

        $this->actingAs($admin);
        Livewire::test(WritersRoomDesk::class)->call('block', $rina->id, false)->call('toggleAuto');
        $this->assertNull($rina->fresh()->adda_blocked_at);
        $this->assertFalse(WritersRoom::auto());
        $this->actingAs(User::factory()->create())->get('/desk/adda')->assertForbidden();
    }

    public function test_a_published_writer_finds_the_room_from_their_account_and_new_writers_of_the_month_are_named(): void
    {
        $this->ai();
        $rina = $this->writer('রিনা দাস', 'rina');
        $new = User::factory()->create(['name' => 'তিতাস নন্দী']);
        $a = Author::create(['slug' => 'titas', 'display_name' => 'তিতাস নন্দী', 'display_name_bn' => 'তিতাস নন্দী', 'user_id' => $new->id]);
        $this->makePost(['slug' => 'first-piece', 'published_at' => '2026-12-05 05:00:00'], $a);
        $a->refreshCount();

        $this->actingAs($rina)->get('/account/')->assertOk()->assertSee('data-adda-link', false);
        $this->get('/adda/lekhok/')->assertSee('এ মাসে নতুন লেখক')->assertSee('তিতাস নন্দী')->assertSee('লেখার ডাক');
        $this->actingAs(User::factory()->create())->get('/account/reading/')->assertOk()->assertDontSee('data-adda-link', false);
    }
}
