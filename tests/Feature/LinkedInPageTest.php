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
        array_map(fn ($f) => @unlink($f), glob(public_path('media/cards/li-test-*.jpg')) ?: []);
        array_map(fn ($d) => array_map('unlink', glob($d.'/*')) && rmdir($d), glob(storage_path(\App\Support\Studio::INBOX).'/*', GLOB_ONLYDIR) ?: []);
        parent::tearDown();
    }

    /** The day's fixed posts as the marketing plan really writes them, the cards given a drawn picture. */
    private function planned(string $date): void
    {
        \App\Support\MarketingPlan::plan(Carbon::parse($date, 'Asia/Kolkata'));
        @mkdir(public_path('media/cards'), 0775, true);
        foreach (SocialPost::where('plan_key', 'like', $date.':%')->where('format', 'card')->get() as $s) {
            file_put_contents(public_path($card = 'media/cards/li-test-'.$s->id.'.jpg'), 'jpg');
            $s->forceFill(['media' => ['images' => [$card]]])->save();
        }
    }

    private function linkedInAnswers(): void
    {
        Http::fake([
            'api.linkedin.com/rest/images*' => Http::response(['value' => ['uploadUrl' => 'https://upload.linkedin.test/put', 'image' => 'urn:li:image:9']]),
            'upload.linkedin.test/*' => Http::response([], 201),
            'api.linkedin.com/rest/posts' => Http::response([], 201, ['x-restli-id' => 'urn:li:share:55']),
        ]);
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
            && $r['author'] === 'urn:li:organization:12345' && $r['commentary'] === "নতুন কবিতা: নদীর গান \\#বাংলা\n\n\\#hatpakha \\#hatpakhamagazine"   // D520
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
        $this->assertNull(LinkedInPage::next(), 'No riddle that is not today\'s (and none on a Tuesday), no reels, unpublished pieces or posts older than a week');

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

    /** D481 (owner: "in LinkedIn, there is no post happening about games"). */
    public function test_on_monday_the_days_riddle_card_goes_once_with_the_games_link_and_no_answer(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:40:00', 'Asia/Kolkata'));   // a Monday
        $this->keys();
        $this->signedIn();
        $this->linkedInAnswers();
        $this->planned('2026-12-06');
        $this->planned('2026-12-07');
        $piece = $this->social();
        $piece->forceFill(['created_at' => now()->subDays(2)])->save();   // older than the riddle, and still it waits
        $riddle = SocialPost::where('plan_key', '2026-12-07:riddle')->firstOrFail();
        $answer = \App\Support\WordGame::riddle(Carbon::parse('2026-12-07', 'Asia/Kolkata'))['words'][0];
        $this->assertSame('card', $riddle->format);
        $this->assertStringContainsString('কাল সকালে', $riddle->texts['facebook'], 'The Facebook text promises an answer LinkedIn never gets');

        $this->assertSame($riddle->id, LinkedInPage::next()?->id);
        $this->assertNull(LinkedInPage::autoPost(), 'Off until the owner switches it on');
        Setting::put(LinkedInPage::AUTO, '1');
        $this->assertSame($riddle->id, LinkedInPage::autoPost()?->id);

        $games = \App\Support\Url::to('/khela/dhadha');
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts'
            && $r['commentary'] === LinkedInPage::escape('আজকের ধাঁধা: '.$answer['clue']." পারবেন?\n\n#hatpakha #hatpakhamagazine")
            && $r['content']['article']['source'] === $games.'?utm_source=linkedin&utm_medium=social&utm_campaign=riddle&utm_content=sp'.$riddle->id
            && $r['content']['article']['thumbnail'] === 'urn:li:image:9'
            && ! str_contains($r['commentary'], 'কাল সকালে') && ! str_contains($r['commentary'], 'উত্তর') && ! str_contains($r['commentary'], $answer['answer']));
        Http::assertSent(fn ($r) => $r->url() === 'https://upload.linkedin.test/put' && $r->body() === 'jpg');
        $this->assertSame('urn:li:share:55', $riddle->fresh()->li_post_id);

        // once: the next call sends a magazine post, never the riddle again, yesterday's riddle, a reel or the leaderboard
        $this->assertSame($piece->id, LinkedInPage::autoPost()?->id);
        $this->assertNull(LinkedInPage::autoPost());
        $this->assertSame(2, SocialPost::whereNotNull('li_post_id')->count());
    }

    public function test_on_wednesday_the_word_goes_and_a_game_post_of_another_day_a_reel_or_the_board_never(): void
    {
        $this->keys();
        $this->signedIn();
        $this->linkedInAnswers();
        Setting::put(LinkedInPage::AUTO, '1');
        foreach (['2026-12-07', '2026-12-08', '2026-12-09', '2026-12-11'] as $d) {   // Monday, Tuesday, Wednesday, Friday
            $this->planned($d);
        }
        $monday = SocialPost::where('plan_key', '2026-12-07:riddle')->firstOrFail();
        $tuesday = SocialPost::where('plan_key', '2026-12-08:riddle')->firstOrFail();
        $word = SocialPost::where('plan_key', '2026-12-09:word')->firstOrFail();
        $reel = SocialPost::where('kind', 'riddle')->where('format', 'reel')->firstOrFail();
        $board = tap((new SocialPost)->forceFill(['kind' => 'board', 'format' => 'card', 'title' => 'এ সপ্তাহের সেরা তিন', 'slot_at' => Carbon::parse('2026-12-09 17:00', 'Asia/Kolkata')->utc(),
            'texts' => ['facebook' => 'সেরা তিন', 'whatsapp' => 'সেরা তিন', 'link' => \App\Support\Url::to('/khela')]]))->save();

        Carbon::setTestNow(Carbon::parse('2026-12-08 10:40:00', 'Asia/Kolkata'));   // Tuesday: not a game day
        $this->assertNull(LinkedInPage::next(), 'Monday\'s riddle does not go a day late, and Tuesday\'s does not go at all');
        $this->assertNotNull(LinkedInPage::postable($tuesday));
        $this->assertFalse(LinkedInPage::publish($monday)[0], 'Not by hand either');

        Carbon::setTestNow(Carbon::parse('2026-12-09 10:40:00', 'Asia/Kolkata'));   // Wednesday
        $this->assertNotNull(LinkedInPage::postable($monday), 'A days-old "today\'s riddle" is refused');
        $this->assertNotNull(LinkedInPage::postable($reel));
        $this->assertNotNull(LinkedInPage::postable($board), 'The leaderboard names readers: it stays out');
        $this->assertSame($word->id, LinkedInPage::autoPost()?->id);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && str_starts_with($r['commentary'], 'আজকের শব্দ: ')
            && str_starts_with($r['content']['article']['source'], \App\Support\Url::to('/khela').'?utm_source=linkedin&utm_medium=social&utm_campaign=word'));
        $this->assertNull(LinkedInPage::autoPost(), 'With no magazine post waiting, nothing else goes');

        // a Monday with no riddle card (not planned, or already failed): a magazine post goes
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:40:00', 'Asia/Kolkata'));
        $piece = $this->social();
        $this->assertSame($piece->id, LinkedInPage::autoPost()?->id);
        $this->assertSame([$word->id, $piece->id], SocialPost::whereNotNull('li_post_id')->orderBy('id')->pluck('id')->all());
    }

    /** D481: a sign-in that cannot be renewed used to stop the posts with nothing said anywhere. */
    public function test_a_sign_in_that_cannot_be_renewed_is_recorded_and_shown_without_marking_a_post(): void
    {
        $this->keys();
        Setting::put(LinkedInPage::AUTO, '1');
        Setting::put(LinkedInPage::TOKEN, \Illuminate\Support\Facades\Crypt::encryptString((string) json_encode(['access' => 'li-token', 'expires_at' => now()->subDay()->getTimestamp(), 'refresh' => 'r-key', 'refresh_expires_at' => now()->addYear()->getTimestamp()])));
        $revoked = true;
        Http::fake(function ($r) use (&$revoked) {
            return $revoked && str_contains($r->url(), 'accessToken') ? Http::response(['error' => 'invalid_grant', 'error_description' => 'The refresh token was revoked'], 400) : null;
        });
        $s = $this->social();
        $this->assertTrue(LinkedInPage::ready(), 'By the dates it still looks connected');

        $this->assertNull(LinkedInPage::autoPost());
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'rest/posts'));
        $this->assertNull($s->fresh()->li_error, 'The post is not marked: it goes after the next sign-in');
        $this->assertSame($s->id, LinkedInPage::next()?->id);
        $log = \App\Models\AuditLog::where('action', 'marketing.linkedin_failed')->get();
        $this->assertCount(1, $log);
        $this->assertStringContainsString('The refresh token was revoked', $log[0]->meta['error']);
        $this->assertSame('The refresh token was revoked', LinkedInPage::signInError());

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(Marketing::class)->assertSee('LinkedIn-এর সাইন ইন নিজে থেকে নবায়ন হয়নি')->assertSee('The refresh token was revoked');

        // a new sign-in clears it, and the same post goes
        $revoked = false;
        $this->signedIn();
        $this->assertNull(LinkedInPage::signInError());
        Http::fake(['api.linkedin.com/rest/posts' => Http::response([], 201, ['x-restli-id' => 'urn:li:share:8'])]);
        $this->assertSame($s->id, LinkedInPage::autoPost()?->id);
    }

    public function test_the_marketing_page_shows_linkedin_to_admins(): void
    {
        $this->keys();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(Marketing::class)->assertSee('LinkedIn পেজে পোস্ট')->assertSee('LinkedIn-এ সাইন ইন করুন');
        $this->signedIn();
        Livewire::test(Marketing::class)->assertSee('নিজে থেকে পোস্ট: বন্ধ')->assertSee('সোমবার সেদিনের ধাঁধা আর বুধবার সেদিনের শব্দের খেলা যায়')
            ->assertDontSee('ধাঁধা, খেলা আর রিল LinkedIn-এ যায় না')->call('toggleLinkedInAuto');
        $this->assertTrue(LinkedInPage::auto());
    }
}
