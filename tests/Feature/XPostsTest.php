<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Marketing;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\XPosts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** D358: posting to X through Buffer's free plan: the owner's switch, one a weekday, only from the live site. */
class XPostsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-02 18:40:00', 'Asia/Kolkata'));
        SocialPost::query()->delete();   // the relaunch announcement a migration adds
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function keys(bool $live = true): void
    {
        config(['services.buffer.key' => 'buf-key', 'services.buffer.x_channel' => null, 'mail.off_live' => $live ? 'allow' : null]);
    }

    /** Buffer's answers: the account, its channels, and a created post. */
    private function buffer(array $post = ['post' => ['id' => 'bp-1']]): void
    {
        Http::fake(function ($r) use ($post) {
            $q = (string) ($r['query'] ?? '');

            return match (true) {
                str_contains($q, 'organizations') => Http::response(['data' => ['account' => ['organizations' => [['id' => 'org1']]]]]),
                str_contains($q, 'channels') => Http::response(['data' => ['channels' => [['id' => 'ch-fb', 'service' => 'facebook'], ['id' => 'ch-x', 'service' => 'twitter']]]]),
                str_contains($q, 'createPost') => Http::response(['data' => ['createPost' => $post]]),
                default => Http::response([], 500),
            };
        });
    }

    private function social(string $kind = 'piece', string $text = "নতুন কবিতা: নদীর গান #বাংলা\n\n"): SocialPost
    {
        $post = $this->makePost(['slug' => 'nodi-'.uniqid(), 'title' => 'নদীর গান (কবিতা)']);

        return SocialPost::create(['kind' => $kind, 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => 'নদীর গান',
            'texts' => ['facebook' => $text.$post->url(), 'whatsapp' => 'x', 'instagram' => 'y']]);
    }

    public function test_a_piece_goes_to_the_x_channel_once_with_its_link_last(): void
    {
        $this->keys();
        $this->buffer();
        $s = $this->social();

        [$ok, $id] = XPosts::publish($s);
        $this->assertTrue($ok, $id);
        $this->assertSame('bp-1', $id);
        $this->assertSame('ch-x', Setting::get(XPosts::CHANNEL), 'The X channel is found in the account and remembered');
        Http::assertSent(fn ($r) => $r->url() === 'https://api.buffer.com' && $r->hasHeader('Authorization', 'Bearer buf-key')
            && str_contains((string) $r['query'], 'createPost') && $r['variables']['input']['channelId'] === 'ch-x'
            && $r['variables']['input']['text'] === "নতুন কবিতা: নদীর গান #বাংলা\n\n".$s->subject->url().'?utm_source=x&utm_medium=social&utm_campaign=piece&utm_content=sp'.$s->id
            && $r['variables']['input']['dueAt'] === '2026-12-02T13:12:00.000Z' && ! isset($r['variables']['input']['assets']));
        $this->assertSame([false, 'আগেই X-এ পোস্ট হয়েছে'], XPosts::publish($s->fresh()));
    }

    public function test_a_long_text_is_cut_to_fit_x_at_a_sentence(): void
    {
        $long = str_repeat('এটি একটি লম্বা বাক্য, যাতে অনেক কথা আছে। ', 12);
        $s = $this->social('piece', $long."\n\n");
        [$text] = XPosts::text($s);
        $body = explode("\n\n", $text)[0];
        $this->assertLessThanOrEqual(280 - 23 - 2, mb_strlen($body));
        $this->assertStringEndsWith('।', $body, 'Cut at the end of a sentence');
        $this->assertStringContainsString($s->subject->url().'?utm_source=x', $text);
    }

    public function test_only_when_switched_on_and_never_from_staging(): void
    {
        $this->keys();
        $this->buffer();
        $this->social('riddle');
        $piece = $this->social();
        $this->assertSame($piece->id, XPosts::next()?->id, 'No riddles');
        $this->assertNull(XPosts::autoPost(), 'Off until the owner switches it on');
        Setting::put(XPosts::AUTO, '1');
        $this->keys(live: false);
        $this->assertNull(XPosts::autoPost(), 'Staging never posts to the real account');
        Http::assertNothingSent();

        $this->keys();
        $this->assertSame($piece->id, XPosts::autoPost()?->id);
        $this->assertNull(XPosts::autoPost(), 'One post each time');
    }

    public function test_a_refusal_is_kept_and_not_tried_again_by_itself(): void
    {
        $this->keys();
        $this->buffer(['message' => 'Text is required']);
        $s = $this->social();
        $this->assertSame([false, 'Text is required'], XPosts::publish($s));
        $this->assertSame('Text is required', $s->fresh()->x_error);
        $this->assertNull(XPosts::next());
    }

    public function test_the_marketing_page_shows_x_to_admins_with_the_switch(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(Marketing::class)->assertDontSee('X-এ পোস্ট (Buffer দিয়ে)');
        $this->keys();
        Livewire::test(Marketing::class)->assertSee('X-এ পোস্ট (Buffer দিয়ে)')->assertSee('নিজে থেকে পোস্ট: বন্ধ')->call('toggleXAuto');
        $this->assertTrue(XPosts::auto());
    }
}
