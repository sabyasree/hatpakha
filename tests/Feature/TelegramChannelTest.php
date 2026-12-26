<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Marketing;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\TelegramChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** D391: what has gone out on Facebook follows to the Telegram channel by itself, up to 4 a day, 2 hours apart. */
class TelegramChannelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-06 11:00:00', 'Asia/Kolkata'));
        SocialPost::query()->delete();   // the relaunch announcement a migration adds
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function keys(bool $live = true): void
    {
        config(['services.telegram.bot_token' => '123:abc', 'services.telegram.channel' => '@hatpakhaonline', 'mail.off_live' => $live ? 'allow' : null]);
    }

    private function social(array $attrs = ['fb_post_id' => 'fb1']): SocialPost
    {
        $post = $this->makePost(['slug' => 'nodi-'.uniqid(), 'title' => 'নদীর গান']);

        $s = SocialPost::create(['kind' => 'piece', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => 'নদীর গান',
            'texts' => ['facebook' => "নতুন কবিতা: নদীর গান\n\n".$post->url()]]);
        $s->forceFill($attrs)->save();

        return $s;
    }

    public function test_a_post_seen_on_facebook_goes_once_with_its_tagged_link(): void
    {
        $this->keys();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 42]])]);
        $s = $this->social();

        [$ok, $where] = TelegramChannel::publish($s);
        $this->assertTrue($ok, $where);
        $this->assertSame('https://t.me/hatpakhaonline/42', $where);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.telegram.org/bot123:abc/sendMessage' && $r['chat_id'] === '@hatpakhaonline'
            && $r['text'] === "নতুন কবিতা: নদীর গান\n\n#hatpakha #hatpakhamagazine\n\n".$s->subject->url().'?utm_source=telegram&utm_medium=social&utm_campaign=piece&utm_content=sp'.$s->id);
        $this->assertSame([false, 'আগেই টেলিগ্রামে পোস্ট হয়েছে'], TelegramChannel::publish($s->fresh()));
    }

    public function test_only_what_readers_have_seen_on_the_live_site_within_the_day_limits(): void
    {
        $this->keys();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 7]])]);
        $this->social(['fb_post_id' => null]);   // still waiting for Facebook
        $draft = $this->social();
        $draft->subject->forceFill(['status' => 'draft'])->saveQuietly();
        $this->social()->forceFill(['created_at' => now()->subDays(5)])->save();
        $this->assertNull(TelegramChannel::next(), 'Not before Facebook, never an unpublished piece, nothing older than three days');

        $a = $this->social();
        $a->forceFill(['created_at' => now()->subMinute()])->save();   // the oldest goes first
        $b = $this->social(['status' => 'posted']);
        $this->keys(live: false);
        $this->assertNull(TelegramChannel::autoPost(), 'Staging never posts to the real channel');
        $this->keys();
        Setting::put(TelegramChannel::AUTO, '0');
        $this->assertNull(TelegramChannel::autoPost(), 'The owner\'s switch');
        Setting::put(TelegramChannel::AUTO, '1');
        $this->assertSame($a->id, TelegramChannel::autoPost()?->id);
        $this->assertNull(TelegramChannel::autoPost(), 'Two hours apart');
        Carbon::setTestNow(now()->addHours(2)->addMinute());
        $this->assertSame($b->id, TelegramChannel::autoPost()?->id);
        Carbon::setTestNow(Carbon::parse('2026-12-06 23:00:00', 'Asia/Kolkata'));
        $this->social();
        $this->assertNull(TelegramChannel::autoPost(), 'Not at night');
    }

    public function test_a_refusal_is_kept_and_not_tried_again_and_the_desk_shows_the_switch(): void
    {
        $this->keys();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)]);
        $s = $this->social();
        $this->assertFalse(TelegramChannel::publish($s)[0]);
        $this->assertSame('Bad Request: chat not found', $s->fresh()->tg_error);
        $this->assertNull(TelegramChannel::next());

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(Marketing::class)->assertSee('টেলিগ্রাম চ্যানেলে পোস্ট')->assertSee('নিজে থেকে পোস্ট: চালু')->call('toggleTelegramAuto');
        $this->assertFalse(TelegramChannel::auto());
    }

    public function test_the_footer_links_the_channel_and_a_piece_can_be_sent_on_telegram(): void
    {
        $post = $this->makePost(['slug' => 'tg-share', 'title' => 'টেলিগ্রামের লেখা']);
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('href="https://t.me/hatpakhaonline"', $html);
        $this->assertStringContainsString('href="https://t.me/share/url?url='.rawurlencode($post->url()), $html);
    }
}
