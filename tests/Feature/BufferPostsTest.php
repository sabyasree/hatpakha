<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Marketing;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\BufferPosts;
use App\Support\LinkedInPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** D358: posting to X and LinkedIn through Buffer's free plan: a switch each, one a weekday, only from the live site. */
class BufferPostsTest extends TestCase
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
        config(['services.buffer.key' => 'buf-key', 'services.buffer.x_channel' => null, 'services.buffer.linkedin_channel' => null,
            'services.linkedin.client_id' => null, 'mail.off_live' => $live ? 'allow' : null]);
    }

    /** Buffer's answers: the account, its channels, and a created post. */
    private function buffer(array $post = ['post' => ['id' => 'bp-1']]): void
    {
        Http::fake(function ($r) use ($post) {
            $q = (string) ($r['query'] ?? '');

            return match (true) {
                str_contains($q, 'organizations') => Http::response(['data' => ['account' => ['organizations' => [['id' => 'org1']]]]]),
                str_contains($q, 'channels') => Http::response(['data' => ['channels' => [
                    ['id' => 'ch-fb', 'service' => 'facebook', 'displayName' => 'Hatpakha'],
                    ['id' => 'ch-x', 'service' => 'twitter', 'displayName' => '@Hatpakha'],
                    ['id' => 'ch-li', 'service' => 'linkedin', 'displayName' => 'হাতপাখা'],
                ]]]),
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

    public function test_a_piece_goes_to_each_channel_once_with_its_link_last(): void
    {
        $this->keys();
        $this->buffer();
        $s = $this->social();

        [$ok, $id] = BufferPosts::publish($s, 'x');
        $this->assertTrue($ok, $id);
        $this->assertSame(['id' => 'ch-x', 'name' => '@Hatpakha'], json_decode((string) Setting::get('x.buffer_channel'), true), 'Found in the account by its service, remembered with its name');
        Http::assertSent(fn ($r) => $r->url() === 'https://api.buffer.com' && $r->hasHeader('Authorization', 'Bearer buf-key')
            && str_contains((string) $r['query'], 'createPost') && $r['variables']['input']['channelId'] === 'ch-x'
            && $r['variables']['input']['text'] === "নতুন কবিতা: নদীর গান #বাংলা\n\n".$s->subject->url().'?utm_source=x&utm_medium=social&utm_campaign=piece&utm_content=sp'.$s->id
            && $r['variables']['input']['dueAt'] === '2026-12-02T13:12:00.000Z' && ! isset($r['variables']['input']['assets']));
        $this->assertSame([false, 'আগেই X-এ পোস্ট হয়েছে'], BufferPosts::publish($s->fresh(), 'x'));

        [$ok] = BufferPosts::publish($s->fresh(), 'linkedin');
        $this->assertTrue($ok);
        Http::assertSent(fn ($r) => ($r['variables']['input']['channelId'] ?? null) === 'ch-li' && str_contains($r['variables']['input']['text'], 'utm_source=linkedin'));
        $this->assertSame('buffer:bp-1', $s->fresh()->li_post_id, 'Marked like a direct LinkedIn post, so nothing goes twice');
        $this->assertNotNull(LinkedInPage::postable($s->fresh()), 'The direct LinkedIn posting sees it as already posted');
        $this->assertNull(LinkedInPage::linkTo($s->fresh()), 'No made-up LinkedIn address');
    }

    public function test_a_long_text_is_cut_to_fit_x_at_a_sentence(): void
    {
        $long = str_repeat('এটি একটি লম্বা বাক্য, যাতে অনেক কথা আছে। ', 12);
        $s = $this->social('piece', $long."\n\n");
        [$text] = BufferPosts::text($s, 'x');
        $body = explode("\n\n", $text)[0];
        $this->assertLessThanOrEqual(280 - 23 - 2, mb_strlen($body));
        $this->assertStringEndsWith('।', $body, 'Cut at the end of a sentence');
        $this->assertStringContainsString($s->subject->url().'?utm_source=x', $text);
        [$li] = BufferPosts::text($s, 'linkedin');
        $this->assertStringContainsString(trim($long), $li, 'LinkedIn takes the whole text');
    }

    public function test_only_when_switched_on_and_never_from_staging(): void
    {
        $this->keys();
        $this->buffer();
        $this->social('riddle');
        $piece = $this->social();
        $this->assertSame($piece->id, BufferPosts::next('x')?->id, 'No riddles');
        $this->assertNull(BufferPosts::autoPost('x'), 'Off until the owner switches it on');
        BufferPosts::toggle('x');
        $this->keys(live: false);
        $this->assertNull(BufferPosts::autoPost('x'), 'Staging never posts to the real account');
        Http::assertNothingSent();

        $this->keys();
        $this->assertSame($piece->id, BufferPosts::autoPost('x')?->id);
        $this->assertNull(BufferPosts::autoPost('x'), 'One post each time');
        $this->assertNull(BufferPosts::autoPost('linkedin'), "LinkedIn's own switch is still off");
    }

    public function test_linkedin_through_buffer_stops_once_the_direct_connection_is_ready(): void
    {
        $this->keys();
        $this->assertTrue(BufferPosts::serves('linkedin'));
        config(['services.linkedin.client_id' => 'cid', 'services.linkedin.client_secret' => 's', 'services.linkedin.organization_id' => '1']);
        Setting::put(LinkedInPage::TOKEN, \Illuminate\Support\Facades\Crypt::encryptString((string) json_encode(['access' => 't', 'expires_at' => now()->addMonth()->getTimestamp()])));
        $this->assertFalse(BufferPosts::serves('linkedin'));
        $this->assertTrue(BufferPosts::serves('x'), 'X carries on through Buffer');
        $this->assertFalse(BufferPosts::publish($this->social(), 'linkedin')[0]);
    }

    public function test_a_refusal_is_kept_and_not_tried_again_by_itself(): void
    {
        $this->keys();
        $this->buffer(['message' => 'Text is required']);
        $s = $this->social();
        $this->assertSame([false, 'Text is required'], BufferPosts::publish($s, 'x'));
        $this->assertSame('Text is required', $s->fresh()->x_error);
        $this->assertNull(BufferPosts::next('x'));
        $this->assertSame($s->id, BufferPosts::next('linkedin')?->id, 'A refusal on X does not stop LinkedIn');
    }

    public function test_the_marketing_page_shows_both_rows_to_admins_with_their_switches(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(Marketing::class)->assertDontSee('Buffer দিয়ে পোস্ট (X, LinkedIn, Pinterest)');
        $this->keys();
        Livewire::test(Marketing::class)->assertSee('Buffer দিয়ে পোস্ট (X, LinkedIn, Pinterest)')->assertSee('X · নিজে থেকে পোস্ট: বন্ধ')->assertSee('LinkedIn · নিজে থেকে পোস্ট: বন্ধ')
            ->call('toggleBufferAuto', 'linkedin')->call('toggleBufferAuto', 'nonsense');
        $this->assertTrue(BufferPosts::auto('linkedin'));
        $this->assertFalse(BufferPosts::auto('x'));
    }
}
