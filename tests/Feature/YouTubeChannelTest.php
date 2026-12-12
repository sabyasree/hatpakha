<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Marketing;
use App\Filament\Pages\YouTubeConnect;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\YouTubeChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** D417: the reels go up on the YouTube channel by themselves, after one Google sign-in by an admin. */
class YouTubeChannelTest extends TestCase
{
    use RefreshDatabase;

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-12 11:25:00', 'Asia/Kolkata'));
        SocialPost::query()->delete();   // the relaunch announcement a migration adds
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $f) {
            @unlink($f);
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function keys(bool $live = true): void
    {
        config(['services.google.client_id' => 'gid', 'services.google.client_secret' => 'gsecret', 'mail.off_live' => $live ? 'allow' : null]);
    }

    private function signedIn(): void
    {
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['access_token' => 'yt-access', 'expires_in' => 3600, 'refresh_token' => 'yt-refresh'])]);
        $this->assertTrue(YouTubeChannel::exchange('the-code')[0]);
    }

    private function youtube(string $id = 'abcDEF12345'): void
    {
        // one address, two steps: the POST opens the upload, the PUT carries the file
        Http::fake(['www.googleapis.com/upload/youtube/v3/videos*' => fn ($r) => $r->method() === 'POST'
            ? Http::response('', 200, ['Location' => 'https://www.googleapis.com/upload/youtube/v3/videos?upload_id=xyz'])
            : Http::response(['id' => $id], 201)]);
    }

    private function reel(array $attrs = [], bool $drawn = true): SocialPost
    {
        $post = $this->makePost(['slug' => 'nodi-'.uniqid(), 'title' => 'নদীর গান']);
        $media = null;
        if ($drawn) {
            $path = 'media/cards/test/'.uniqid('yt').'.mp4';
            @mkdir(dirname(public_path($path)), 0775, true);
            file_put_contents($this->files[] = public_path($path), 'not really a video');
            $media = ['video' => $path];
        }

        // forceFill: the model's list of columns is read once, before the later migrations add format, design and media
        return tap((new SocialPost)->forceFill($attrs + ['kind' => 'piece', 'format' => 'reel', 'status' => 'posted', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id,
            'title' => 'রিল: নদীর গান', 'media' => $media, 'design' => ['reel' => ['t' => 'line', 'quote' => 'নদী বয়ে যায়', 'by' => 'সন্দীপ মিত্র']],
            'texts' => ['facebook' => 'x', 'instagram' => "নদী বয়ে যায় <3\n#বাংলাকবিতা"]]))->save();
    }

    public function test_the_sign_in_goes_to_google_asks_for_a_lasting_key_and_keeps_it_encrypted(): void
    {
        $this->keys();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));

        Livewire::test(YouTubeConnect::class)->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth?');
        $state = session('youtube.state');
        $this->assertNotEmpty($state);
        $url = YouTubeChannel::authorizeUrl('s');
        $this->assertStringContainsString('access_type=offline', $url);
        $this->assertStringContainsString('prompt=consent', $url);
        $this->assertStringContainsString(urlencode('https://www.googleapis.com/auth/youtube.upload'), $url);
        $this->assertStringNotContainsString('gsecret', $url);

        Http::fake(['oauth2.googleapis.com/token' => Http::response(['access_token' => 'yt-access', 'expires_in' => 3600, 'refresh_token' => 'yt-refresh'])]);
        Livewire::withQueryParams(['code' => 'abc', 'state' => 'forged'])->test(YouTubeConnect::class)->assertSet('error', 'সাইন ইন মেলেনি; আবার চেষ্টা করুন।');
        $this->assertFalse(YouTubeChannel::connected());

        session()->put('youtube.state', $state);
        Livewire::withQueryParams(['code' => 'abc', 'state' => $state])->test(YouTubeConnect::class)->assertRedirect(Marketing::getUrl());
        $this->assertTrue(YouTubeChannel::connected());
        $kept = (string) Setting::get(YouTubeChannel::TOKEN);
        $this->assertStringNotContainsString('yt-access', $kept);
        $this->assertStringNotContainsString('yt-refresh', $kept);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'oauth2.googleapis.com/token') && $r['code'] === 'abc' && $r['redirect_uri'] === url('/').'/desk/youtube-connect');

        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->assertFalse(YouTubeConnect::canAccess());
    }

    public function test_a_sign_in_without_a_lasting_key_is_refused(): void
    {
        $this->keys();
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['access_token' => 'yt-access', 'expires_in' => 3600])]);
        $this->assertFalse(YouTubeChannel::exchange('the-code')[0]);
        $this->assertFalse(YouTubeChannel::connected());
    }

    public function test_a_reel_goes_up_once_as_a_public_video_with_its_own_words(): void
    {
        $this->keys();
        $this->signedIn();
        $this->youtube();
        $s = $this->reel();

        [$ok, $id] = YouTubeChannel::publish($s);
        $this->assertTrue($ok, $id);
        $this->assertSame('abcDEF12345', $id);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && str_contains($r->url(), 'uploadType=resumable') && $r->hasHeader('Authorization', 'Bearer yt-access')
            && $r->hasHeader('X-Upload-Content-Type', 'video/mp4') && $r->hasHeader('X-Upload-Content-Length', '18')
            && $r['snippet']['title'] === 'নদীর গান | সন্দীপ মিত্র | হাতপাখা'
            && ! str_contains($r['snippet']['description'], '<') && str_contains($r['snippet']['description'], '#বাংলাকবিতা')
            && str_contains($r['snippet']['description'], $s->subject->url().'?utm_source=youtube&utm_medium=social&utm_campaign=piece&utm_content=sp'.$s->id)
            && $r['status']['privacyStatus'] === 'public' && $r['status']['selfDeclaredMadeForKids'] === false);
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_contains($r->url(), 'upload_id=xyz') && $r->body() === 'not really a video');
        $this->assertSame('https://www.youtube.com/shorts/abcDEF12345', YouTubeChannel::linkTo($s->fresh()));
        $this->assertSame([false, 'আগেই YouTube-এ দেওয়া হয়েছে'], YouTubeChannel::publish($s->fresh()));
        $this->assertSame(1, AuditLog::where('action', 'marketing.youtube')->count());
    }

    public function test_titles_fit_youtube_and_a_riddle_is_named_by_its_clue(): void
    {
        $riddle = $this->reel(['kind' => 'riddle', 'subject_type' => null, 'subject_id' => null, 'title' => 'রিল: ধাঁধা (১২ ডিসেম্বর)',
            'design' => ['reel' => ['t' => 'riddle', 'clue' => 'জল ছাড়া যে নদী']]]);
        $this->assertSame('ধাঁধা: জল ছাড়া যে নদী | হাতপাখা', YouTubeChannel::title($riddle));

        $long = $this->reel();
        $long->subject->forceFill(['title' => str_repeat('দীর্ঘ শিরোনাম ', 12)])->saveQuietly();
        $this->assertLessThanOrEqual(100, mb_strlen(YouTubeChannel::title($long->fresh())));
    }

    public function test_only_drawn_reels_of_live_pieces_go_the_newest_first(): void
    {
        $this->keys();
        $this->signedIn();
        $old = $this->reel();
        $new = $this->reel();
        $this->reel([], drawn: false);
        $this->reel(['format' => 'card']);
        $this->reel(['status' => 'dismissed']);
        $draft = $this->reel();
        $draft->subject->forceFill(['status' => 'draft'])->saveQuietly();

        $this->assertSame(3, YouTubeChannel::left(), 'Two good reels and the draft; the undrawn, the card and the dismissed are not counted');
        $this->assertSame($new->id, YouTubeChannel::next()->id);
        $this->assertNotNull(YouTubeChannel::postable($draft->fresh()));

        $this->youtube('vid00000001');
        $this->assertSame($new->id, YouTubeChannel::autoPost()->id);
        $this->assertSame($old->id, YouTubeChannel::next()->id);
    }

    public function test_nothing_goes_when_switched_off_or_from_staging_and_the_switch_is_for_admins(): void
    {
        $this->keys();
        $this->signedIn();
        $this->youtube();
        $this->reel();

        Setting::put(YouTubeChannel::AUTO, '0');
        $this->assertNull(YouTubeChannel::autoPost());

        Setting::put(YouTubeChannel::AUTO, '1');
        $this->keys(live: false);
        $this->assertNull(YouTubeChannel::autoPost());
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'upload/youtube'));

        $this->keys();
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        Livewire::test(Marketing::class)->call('toggleYouTubeAuto');
        $this->assertTrue(YouTubeChannel::auto());
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(Marketing::class)->assertSee('YouTube চ্যানেলে রিল')->call('toggleYouTubeAuto');
        $this->assertFalse(YouTubeChannel::auto());
    }

    public function test_the_hourly_key_is_renewed_and_a_refused_video_is_not_tried_again(): void
    {
        $this->keys();
        $this->signedIn();
        Carbon::setTestNow(Carbon::parse('2026-12-12 14:25:00', 'Asia/Kolkata'));   // three hours on: the hourly key is over
        Http::fake([
            'www.googleapis.com/upload/youtube/v3/videos?*' => Http::response(['error' => ['message' => 'The video title is invalid']], 400),
        ]);
        $s = $this->reel();

        [$ok, $why] = YouTubeChannel::publish($s);
        $this->assertFalse($ok);
        $this->assertSame('The video title is invalid', $why);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'oauth2.googleapis.com/token') && $r['grant_type'] === 'refresh_token' && $r['refresh_token'] === 'yt-refresh');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'uploadType=resumable') && $r->hasHeader('Authorization', 'Bearer yt-access'));
        $this->assertSame('The video title is invalid', $s->fresh()->yt_error);
        $this->assertNull(YouTubeChannel::next());
        $this->assertTrue(YouTubeChannel::connected(), 'The lasting key is kept after a renewal');
    }

    public function test_a_full_day_or_a_refused_sign_in_leaves_the_reel_waiting(): void
    {
        $this->keys();
        $this->signedIn();
        Http::fake(['www.googleapis.com/upload/youtube/v3/videos?*' => Http::response(['error' => ['message' => 'quotaExceeded']], 403)]);
        $s = $this->reel();

        $this->assertFalse(YouTubeChannel::publish($s)[0]);
        $this->assertNull($s->fresh()->yt_error);
        $this->assertSame($s->id, YouTubeChannel::next()->id);
    }

    public function test_the_channel_is_linked_from_the_footer_and_the_organisation_data(): void
    {
        $this->assertSame('https://www.youtube.com/@Hatpakha', config('services.social.youtube'));
        $this->get('/')->assertOk()->assertSee('https://www.youtube.com/@Hatpakha', false);
    }
}
