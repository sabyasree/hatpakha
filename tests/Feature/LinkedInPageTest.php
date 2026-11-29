<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\LinkedInConnect;
use App\Filament\Pages\Marketing;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\LinkedInPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** D342: the LinkedIn page: one admin sign-in, then one post a weekday when the owner's switch is on. */
class LinkedInPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:40:00', 'Asia/Kolkata'));
        SocialPost::query()->delete();   // the relaunch announcement a migration adds
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function keys(bool $live = true): void
    {
        config(['services.linkedin.client_id' => 'cid', 'services.linkedin.client_secret' => 'csecret', 'services.linkedin.organization_id' => '12345',
            'services.linkedin.version' => '202609', 'mail.off_live' => $live ? 'allow' : null]);
    }

    private function signedIn(int $days = 60, ?string $refresh = null): void
    {
        Http::fake(['www.linkedin.com/oauth/v2/accessToken' => Http::response(array_filter(['access_token' => 'li-token', 'expires_in' => $days * 86400,
            'refresh_token' => $refresh, 'refresh_token_expires_in' => $refresh ? 365 * 86400 : null]))]);
        $this->assertTrue(LinkedInPage::exchange('the-code')[0]);
    }

    private function social(string $kind = 'piece', array $attrs = []): SocialPost
    {
        $post = $this->makePost(['slug' => 'nodi-'.uniqid(), 'title' => 'নদীর গান (কবিতা)']);

        return SocialPost::create($attrs + ['kind' => $kind, 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => 'নদীর গান',
            'texts' => ['facebook' => "নতুন কবিতা: নদীর গান #বাংলা\n\n".$post->url(), 'whatsapp' => 'x', 'instagram' => 'y']]);
    }

    public function test_the_sign_in_goes_to_linkedin_and_keeps_the_key_encrypted(): void
    {
        $this->keys();
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);

        // opening the page sends the admin to LinkedIn, with a state to check on the way back
        Livewire::test(LinkedInConnect::class)->assertRedirectContains('https://www.linkedin.com/oauth/v2/authorization?');
        $state = session('linkedin.state');
        $this->assertNotEmpty($state);

        // a return with the wrong state is refused
        Http::fake(['www.linkedin.com/oauth/v2/accessToken' => Http::response(['access_token' => 'li-token', 'expires_in' => 5184000])]);
        Livewire::withQueryParams(['code' => 'abc', 'state' => 'forged'])->test(LinkedInConnect::class)->assertSet('error', 'সাইন ইন মেলেনি; আবার চেষ্টা করুন।');
        $this->assertFalse(LinkedInPage::connected());

        session()->put('linkedin.state', $state);
        Livewire::withQueryParams(['code' => 'abc', 'state' => $state])->test(LinkedInConnect::class)->assertRedirect(Marketing::getUrl());
        $this->assertTrue(LinkedInPage::connected());
        $this->assertStringNotContainsString('li-token', (string) Setting::get(LinkedInPage::TOKEN), 'The key is stored encrypted');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'accessToken') && $r['code'] === 'abc' && $r['redirect_uri'] === url('/').'/desk/linkedin-connect');

        // only admins
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->assertFalse(LinkedInConnect::canAccess());
    }

    public function test_a_piece_goes_up_as_a_link_card_once_with_escaped_text(): void
    {
        $this->keys();
        $this->signedIn();
        Http::fake(['api.linkedin.com/rest/posts' => Http::response([], 201, ['x-restli-id' => 'urn:li:share:777'])]);
        $s = $this->social();

        [$ok, $id] = LinkedInPage::publish($s);
        $this->assertTrue($ok, $id);
        $this->assertSame('urn:li:share:777', $id);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && $r->hasHeader('LinkedIn-Version', '202609')
            && $r['author'] === 'urn:li:organization:12345' && $r['commentary'] === 'নতুন কবিতা: নদীর গান \#বাংলা'
            && $r['content']['article']['source'] === $s->subject->url().'?utm_source=linkedin&utm_medium=social&utm_campaign=piece&utm_content=sp'.$s->id
            && $r['content']['article']['title'] === 'নদীর গান (কবিতা)' && $r['visibility'] === 'PUBLIC');
        $this->assertSame('https://www.linkedin.com/feed/update/urn:li:share:777/', LinkedInPage::linkTo($s->fresh()));
        $this->assertSame([false, 'আগেই LinkedIn-এ পোস্ট হয়েছে'], LinkedInPage::publish($s->fresh()));
    }

    public function test_only_the_magazine_goes_and_only_when_switched_on_from_the_live_site(): void
    {
        $this->keys();
        $this->signedIn();
        Http::fake(['api.linkedin.com/rest/posts' => Http::response([], 201, ['x-restli-id' => 'urn:li:share:1'])]);
        $this->social('riddle');
        $this->social('piece')->forceFill(['format' => 'reel'])->save();
        $draft = $this->social();
        $draft->subject->forceFill(['status' => 'draft'])->saveQuietly();
        $old = $this->social();
        $old->forceFill(['created_at' => now()->subDays(9)])->save();
        $this->assertNull(LinkedInPage::next(), 'No riddles, reels, unpublished pieces or posts older than a week');

        $piece = $this->social();
        $this->assertSame($piece->id, LinkedInPage::next()?->id);
        $this->assertNull(LinkedInPage::autoPost(), 'Off until the owner switches it on');
        Setting::put(LinkedInPage::AUTO, '1');
        $this->keys(live: false);
        $this->assertNull(LinkedInPage::autoPost(), 'Staging never posts to the real page');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'rest/posts'));

        $this->keys();
        $this->assertSame($piece->id, LinkedInPage::autoPost()?->id);
        $this->assertNull(LinkedInPage::autoPost(), 'One post each time');
    }

    public function test_a_refusal_is_shown_and_an_old_sign_in_asks_for_a_new_one(): void
    {
        $this->keys();
        $this->signedIn(days: 5);
        Http::fake(['api.linkedin.com/rest/posts' => Http::response(['message' => 'Not enough permissions to access: partnerApiPostsExternal.CREATE'], 403)]);
        $s = $this->social();
        $this->assertFalse(LinkedInPage::publish($s)[0]);
        $this->assertStringContainsString('Not enough permissions', (string) $s->fresh()->li_error);
        $this->assertNull(LinkedInPage::next(), 'A refused post is not tried again by itself');

        $this->assertTrue(LinkedInPage::expiringSoon());
        Setting::put(LinkedInPage::AUTO, '1');
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->assertTrue(collect(\App\Support\DeskInbox::items())->contains(fn ($i) => ($i['key'] ?? '') === 'linkedin_signin'));

        // with a refresh key LinkedIn renews it by itself
        Setting::put(LinkedInPage::TOKEN, \Illuminate\Support\Facades\Crypt::encryptString((string) json_encode(['access' => 'li-token', 'expires_at' => now()->addDays(5)->getTimestamp(), 'refresh' => 'r-key', 'refresh_expires_at' => now()->addYear()->getTimestamp()])));
        $this->assertFalse(LinkedInPage::expiringSoon());
    }

    public function test_the_marketing_page_shows_linkedin_to_admins(): void
    {
        $this->keys();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(Marketing::class)->assertSee('LinkedIn পেজে পোস্ট')->assertSee('LinkedIn-এ সাইন ইন করুন');
        $this->signedIn();
        Livewire::test(Marketing::class)->assertSee('নিজে থেকে পোস্ট: বন্ধ')->call('toggleLinkedInAuto');
        $this->assertTrue(LinkedInPage::auto());
    }
}
