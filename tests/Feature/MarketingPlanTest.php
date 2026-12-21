<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\FacebookPage;
use App\Support\InstagramPage;
use App\Support\MarketingPlan;
use App\Support\MarketingStats;
use App\Support\Studio;
use App\Support\WordGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** D182: the automatic marketing plan (docs/MARKETING.md): planned posts, drawn media, formats, caps, answers, numbers. */
class MarketingPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.facebook_page.id' => '111', 'services.facebook_page.token' => 'tok', 'services.facebook_page.app_secret' => null,
            'services.facebook_page.instagram_id' => '222', 'mail.off_live' => 'allow']);
        Carbon::setTestNow(Carbon::parse('2026-11-19 18:00', 'Asia/Kolkata'));   // a Thursday, after the games began
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        array_map(fn ($d) => array_map('unlink', glob($d.'/*')) && rmdir($d), glob(storage_path(Studio::INBOX).'/*', GLOB_ONLYDIR) ?: []);
        parent::tearDown();
    }

    private static function social(array $a): SocialPost
    {
        return tap((new SocialPost)->forceFill($a))->save();
    }

    public function test_a_day_is_planned_once_with_real_riddles_and_no_spoiler(): void
    {
        $friday = Carbon::parse('2026-11-20', 'Asia/Kolkata');
        $this->assertSame(2, MarketingPlan::plan($friday));
        $this->assertSame(0, MarketingPlan::plan($friday), 'Planning the same day again makes nothing new');

        $today = WordGame::riddle($friday)['words'][0];
        $before = WordGame::riddle($friday->copy()->subDay())['words'][0];
        $card = SocialPost::where('plan_key', '2026-11-20:riddle')->firstOrFail();
        $this->assertSame('card', $card->format);
        $this->assertStringContainsString($today['clue'], $card->texts['facebook']);
        $this->assertStringNotContainsString($today['answer'], str_replace($today['clue'], '', $card->texts['facebook']), 'Today\'s answer is not in the post');
        $this->assertStringContainsString('গতকালের উত্তর: '.$before['answer'], $card->texts['facebook']);
        $this->assertStringContainsString($today['answer'], $card->comment);
        $this->assertSame('2026-11-21 08:30', $card->comment_at->timezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $this->assertSame('09:05', $card->slot_at->timezone('Asia/Kolkata')->format('H:i'));
        $this->assertSame('', $card->texts['instagram']);

        $reel = SocialPost::where('plan_key', '2026-11-20:reel')->firstOrFail();
        $this->assertSame('reel', $reel->format);
        $this->assertSame($before['clue'], $reel->design['reel']['clue'], 'The reel that shows an answer uses yesterday\'s riddle');
        $this->assertSame(WordGame::letters($before['answer']), $reel->design['reel']['letters']);

        // Wednesday: a word from the word game. The first day of the games: nothing from "yesterday".
        MarketingPlan::plan(Carbon::parse('2026-11-25', 'Asia/Kolkata'));
        $this->assertSame('word', SocialPost::where('plan_key', '2026-11-25:word')->firstOrFail()->kind);
        MarketingPlan::plan(Carbon::parse(WordGame::START, 'Asia/Kolkata'));
        $first = SocialPost::where('plan_key', WordGame::START.':riddle')->firstOrFail();
        $this->assertStringNotContainsString('গতকালের উত্তর', $first->texts['facebook']);
        $this->assertFalse(SocialPost::where('plan_key', WordGame::START.':reel')->exists());
    }

    public function test_the_studio_lists_work_and_takes_in_only_real_pictures_and_videos(): void
    {
        MarketingPlan::plan(Carbon::parse('2026-11-20', 'Asia/Kolkata'));
        $jobs = Studio::pending();
        $this->assertCount(2, $jobs);
        $this->artisan('hatpakha:studio', ['what' => 'list'])->assertSuccessful();
        $card = SocialPost::where('plan_key', '2026-11-20:riddle')->firstOrFail();
        $reel = SocialPost::where('plan_key', '2026-11-20:reel')->firstOrFail();

        $in = storage_path(Studio::INBOX);
        @mkdir($in.'/'.$card->id, 0775, true);
        @mkdir($in.'/'.$reel->id, 0775, true);
        @mkdir($in.'/999999', 0775, true);
        $img = imagecreatetruecolor(1080, 1350);
        imagejpeg($img, $in.'/'.$card->id.'/1.jpg');
        file_put_contents($in.'/'.$reel->id.'/reel.mp4', '<?php echo "not a video";');   // a wrong file is refused
        file_put_contents($in.'/999999/1.jpg', 'x');

        $this->assertSame(1, Studio::take());
        $card->refresh();
        $this->assertCount(1, $card->media['images']);
        $this->assertFileExists(public_path($card->media['images'][0]));
        $this->assertStringStartsWith('media/cards/', $card->media['images'][0]);
        $this->assertNull($reel->fresh()->media);
        $this->assertSame([], glob($in.'/*'), 'The inbox is emptied');
        @unlink(public_path($card->media['images'][0]));
    }

    public function test_a_reel_on_this_server_is_handed_to_facebook_itself_and_a_refusal_keeps_facebooks_words(): void
    {
        // A reel whose file is on this server is handed over itself; a refusal is recorded with Facebook's own words.
        @mkdir(public_path('media/cards'), 0775, true);
        file_put_contents(public_path('media/cards/t-reel.mp4'), 'video-bytes');
        try {
            $r2 = SocialPost::forceCreate(['title' => 'রিল', 'kind' => 'reel', 'format' => 'reel', 'status' => 'ready', 'texts' => ['facebook' => 'রিল'], 'media' => ['video' => 'media/cards/t-reel.mp4']]);
            Http::fake(['graph.facebook.com/*/111/video_reels' => Http::sequence()->push(['video_id' => 'v2'])->push(['video_id' => 'v3'])->push(['success' => true]),
                'rupload.facebook.com/*' => Http::sequence()->push(['debug_info' => ['message' => 'Video too short']], 422)->push(['debug_info' => ['message' => 'Video too short']], 422)->push(['success' => true])]);
            [$ok, $why] = \App\Support\FacebookPage::send($r2);
            $this->assertFalse($ok);
            $this->assertSame('Video too short', $why);
            Http::assertSent(fn ($r) => str_contains($r->url(), 'rupload.facebook.com/video-upload') && str_ends_with($r->url(), '/v2') && ($r->header('file_size')[0] ?? '') === '11' && $r->body() === 'video-bytes');

            // The owner tries again from the schedule table: only the side that failed is sent.
            $this->assertSame('Video too short', $r2->fresh()->fb_error);
            $r2->forceFill(['slot_at' => now()])->save();
            $this->actingAs(User::factory()->create(['role' => \App\Enums\Role::Admin]));
            \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
            \Livewire\Livewire::test(\App\Filament\Pages\Marketing::class)->assertSee('আবার পাঠান')->call('sendAgain', $r2->id);
            $this->assertSame(['v3', null], [$r2->fresh()->fb_post_id, $r2->fresh()->fb_error]);
        } finally {
            @unlink(public_path('media/cards/t-reel.mp4'));
        }
    }

    public function test_due_posts_go_out_in_their_format_wait_for_their_picture_and_keep_to_the_cap(): void
    {
        Http::fake([
            'graph.facebook.com/*/111/photos' => Http::response(['id' => 'ph1', 'post_id' => '111_9']),
            'graph.facebook.com/*/111/feed' => Http::response(['id' => '111_8']),
            'graph.facebook.com/*/111_9/comments' => Http::response(['id' => 'c1']),
            'graph.facebook.com/*/111/video_reels' => Http::sequence()->push(['video_id' => 'v1', 'upload_url' => 'x'])->push(['success' => true]),
            'rupload.facebook.com/*' => Http::response(['success' => true]),
            'graph.facebook.com/*/222/media' => Http::response(['id' => 'cont1']),
            'graph.facebook.com/*/cont1*' => Http::response(['status_code' => 'FINISHED']),
            'graph.facebook.com/*/222/media_publish' => Http::response(['id' => 'ig1']),
            'graph.facebook.com/*' => Http::response(['permalink' => 'https://www.instagram.com/reel/x/']),
        ]);
        MarketingPlan::plan(Carbon::parse('2026-11-20', 'Asia/Kolkata'));
        $card = SocialPost::where('plan_key', '2026-11-20:riddle')->firstOrFail();
        $reel = SocialPost::where('plan_key', '2026-11-20:reel')->firstOrFail();

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:10', 'Asia/Kolkata'));
        $this->assertSame(0, MarketingPlan::run(), 'Its picture is not drawn yet: it waits');
        $card->forceFill(['media' => ['images' => ['media/cards/x.jpg']]])->save();
        $this->assertSame(1, MarketingPlan::run());
        $this->assertSame('111_9', $card->fresh()->fb_post_id);
        $this->assertSame('posted', $card->fresh()->status);
        // D405: the picture without the link; the link in our first comment at once
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/111/photos') && str_contains($r['url'], 'media/cards/x.jpg') && str_contains($r['caption'], 'আজকের ধাঁধা')
            && ! str_contains($r['caption'], 'http') && str_contains($r['caption'], 'অক্ষর সাজিয়ে খেলুন: প্রথম কমেন্টে'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/111_9/comments') && str_starts_with($r['message'], 'অক্ষর সাজিয়ে খেলুন: http') && str_contains($r['message'], 'utm_source=facebook'));
        $this->assertSame('c1', $card->fresh()->texts['fb_link_comment']);
        $this->assertSame(0, MarketingPlan::run(), 'Never twice');

        // The reel: Instagram only (D405: Facebook showed our reels to almost nobody), after it has processed the video.
        Carbon::setTestNow(Carbon::parse('2026-11-20 13:35', 'Asia/Kolkata'));
        $reel->forceFill(['media' => ['video' => 'media/cards/r.mp4', 'cover' => 'media/cards/c.jpg']])->save();
        $this->assertSame(1, MarketingPlan::run());
        $this->assertNull($reel->fresh()->fb_post_id);
        $this->assertSame('reel', $reel->fresh()->texts['fb_skip']);
        $this->assertSame('cont1', $reel->fresh()->ig_container);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'rupload.facebook.com'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/222/media') && $r['media_type'] === 'REELS');
        MarketingPlan::run();
        $this->assertSame('ig1', $reel->fresh()->ig_media_id);

        // Next morning: the promised answer, as our comment.
        Carbon::setTestNow(Carbon::parse('2026-11-21 08:35', 'Asia/Kolkata'));
        MarketingPlan::run();
        $this->assertSame('c1', $card->fresh()->fb_comment_id);

        // The cap, and the owner's switch.
        Carbon::setTestNow(Carbon::parse('2026-11-22 12:00', 'Asia/Kolkata'));
        foreach (range(1, 6) as $i) {
            self::social(['kind' => 'custom', 'title' => 'p'.$i, 'texts' => ['facebook' => 'লেখা '.$i, 'instagram' => ''], 'slot_at' => now()->subMinutes(30 - $i)]);
        }
        MarketingPlan::run();
        MarketingPlan::run();
        MarketingPlan::run();
        $this->assertSame(MarketingPlan::FB_CAP, SocialPost::where('title', 'like', 'p%')->whereNotNull('fb_post_id')->count());
        Setting::put(FacebookPage::AUTO, '0');
        SocialPost::where('title', 'like', 'p%')->update(['fb_post_id' => null, 'status' => 'ready']);
        $this->assertSame(0, MarketingPlan::run(), 'Switched off: nothing goes by itself');
    }

    public function test_facebook_gets_one_piece_and_one_other_post_a_day_and_news_always(): void
    {
        // D405 (owner, after the Page's numbers: six automatic posts a day, each seen by about two people)
        Http::fake(['graph.facebook.com/*/111/feed' => Http::sequence()->push(['id' => '111_1'])->push(['id' => '111_2'])->push(['id' => '111_3'])->push(['id' => '111_4']),
            'graph.facebook.com/*' => Http::response([])]);
        Carbon::setTestNow(Carbon::parse('2026-11-22 20:00', 'Asia/Kolkata'));
        $make = fn (string $kind, string $title, int $ago) => self::social(['kind' => $kind, 'format' => 'link', 'title' => $title, 'slot_at' => now()->subMinutes($ago),
            'texts' => ['facebook' => $title.' https://hatpakha.com/', 'instagram' => '']]);
        $riddle = $make('riddle', 'ধাঁধা', 50);
        $piece1 = $make('piece', 'লেখা এক', 40);
        $kolom = $make('kolom', 'পাঠকের কলম', 30);
        $piece2 = $make('piece', 'লেখা দুই', 20);
        $issue = $make('issue', 'নতুন সংখ্যা', 10);
        foreach (range(1, 4) as $i) {
            MarketingPlan::run();
        }
        $this->assertNotNull($riddle->fresh()->fb_post_id);
        $this->assertNotNull($piece1->fresh()->fb_post_id);
        $this->assertNotNull($issue->fresh()->fb_post_id, 'News always goes');
        foreach ([$kolom, $piece2] as $skipped) {
            $this->assertNull($skipped->fresh()->fb_post_id);
            $this->assertSame('day', $skipped->fresh()->texts['fb_skip']);
            $this->assertSame('posted', $skipped->fresh()->status, 'Nothing left waiting: it is done for Facebook');
        }
        $this->assertSame(3, SocialPost::whereNotNull('fb_post_id')->count());

        // Tomorrow the day starts again.
        Carbon::setTestNow(Carbon::parse('2026-11-23 20:00', 'Asia/Kolkata'));
        $this->assertNull(MarketingPlan::facebookSkip($make('piece', 'লেখা তিন', 5)));
    }

    public function test_the_desk_shows_how_each_kind_of_post_did(): void
    {
        self::social(['kind' => 'riddle', 'format' => 'card', 'title' => 'ধাঁধা ১', 'fb_post_id' => '111_1', 'posted_at' => now(),
            'texts' => ['facebook' => 'x'], 'metrics' => ['fb' => ['reach' => 4, 'reactions' => 1, 'comments' => 2, 'shares' => 0]]]);
        self::social(['kind' => 'riddle', 'format' => 'card', 'title' => 'ধাঁধা ২', 'fb_post_id' => '111_2', 'posted_at' => now(),
            'texts' => ['facebook' => 'x'], 'metrics' => ['fb' => ['reach' => 2, 'reactions' => 0, 'comments' => 0, 'shares' => 0], 'ig' => ['reach' => 30, 'reactions' => 3]]]);
        $panel = MarketingStats::panel();
        $this->assertSame(['what' => 'ধাঁধা · ছবি', 'net' => 'Facebook', 'posts' => 2, 'reach' => 3.0, 'reactions' => 0.5, 'comments' => 1.0, 'shares' => 0.0], $panel['rows'][0]);
        $this->assertSame('Instagram', $panel['rows'][1]['net']);
        $this->assertCount(2, $panel['recent']);

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Pages\Marketing::class)->assertSee('কোন পোস্ট কেমন চলছে (২৮ দিন)')->assertSee('ধাঁধা · ছবি')->assertSee('ফেসবুকের শেষ পোস্টগুলো');
    }

    public function test_a_card_never_drawn_goes_as_text_and_an_old_post_is_put_away(): void
    {
        Http::fake(['graph.facebook.com/*/111/feed' => Http::response(['id' => '111_8']), 'graph.facebook.com/*' => Http::response([])]);
        MarketingPlan::plan(Carbon::parse('2026-11-20', 'Asia/Kolkata'));
        Carbon::setTestNow(Carbon::parse('2026-11-20 12:10', 'Asia/Kolkata'));   // three hours after the morning card's time
        MarketingPlan::run();
        $card = SocialPost::where('plan_key', '2026-11-20:riddle')->firstOrFail();
        $this->assertSame('111_8', $card->fb_post_id);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/111/feed') && str_contains($r['link'], '/khela/dhadha/?utm_source=facebook'));

        Carbon::setTestNow(Carbon::parse('2026-11-20 17:00', 'Asia/Kolkata'));   // the reel was never drawn: dropped, not posted as text
        MarketingPlan::run();
        $reel = SocialPost::where('plan_key', '2026-11-20:reel')->firstOrFail();
        $this->assertSame('dismissed', $reel->status);
        $this->assertNull($reel->fb_post_id);
    }

    public function test_piece_posts_get_a_card_or_slides_and_an_evening_time(): void
    {
        $post = $this->makePost(['slug' => 'kobita', 'title' => 'শীতের সকাল', 'body_html' => '<p>কুয়াশার চাদর গায়ে মাঠ ঘুমিয়ে আছে।</p>']);
        $s = MarketingPlan::dress(self::social(['kind' => 'piece', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => $post->title,
            'texts' => ['facebook' => 'ক', 'instagram' => 'খ', 'whatsapp' => 'গ', 'quote' => 'কুয়াশার চাদর গায়ে মাঠ ঘুমিয়ে আছে।']]));
        $this->assertSame('card', $s->format);
        $this->assertSame('line', $s->design['slides'][0]['t']);
        $this->assertSame('19:35', $s->slot_at->timezone('Asia/Kolkata')->format('H:i'));

        $poem = MarketingPlan::dress(self::social(['kind' => 'piece', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => $post->title,
            'texts' => ['facebook' => 'ক', 'instagram' => 'খ', 'whatsapp' => 'গ', 'quote' => '', 'slides' => ["এক\nদুই", "তিন\nচার"]]]));
        $this->assertSame('carousel', $poem->format);
        $this->assertSame(['title', 'stanza', 'stanza', 'end'], array_column($poem->design['slides'], 't'));
        $this->assertSame('21:15', $poem->slot_at->timezone('Asia/Kolkata')->format('H:i'), 'The second evening post takes the later time');

        // A reel from the piece's line, on a Tuesday, Thursday or Saturday.
        MarketingPlan::plan(Carbon::parse('2026-11-21', 'Asia/Kolkata'));
        $reel = SocialPost::where('plan_key', '2026-11-21:reel')->firstOrFail();
        $this->assertSame('line', $reel->design['reel']['t']);
        $this->assertSame('কুয়াশার চাদর গায়ে মাঠ ঘুমিয়ে আছে।', $reel->design['reel']['quote']);
        $this->assertStringContainsString($post->url(), $reel->texts['facebook']);
    }

    public function test_numbers_are_read_back_and_shown(): void
    {
        Http::fake([
            'graph.facebook.com/*/111_9/insights*' => Http::response(['data' => [['values' => [['value' => 900]]]]]),
            'graph.facebook.com/*/111_9*' => Http::response(['shares' => ['count' => 4], 'comments' => ['summary' => ['total_count' => 12]], 'reactions' => ['summary' => ['total_count' => 30]]]),
        ]);
        $s = self::social(['kind' => 'riddle', 'format' => 'card', 'title' => 'ধাঁধা', 'texts' => ['facebook' => 'ক'], 'fb_post_id' => '111_9', 'status' => 'posted', 'slot_at' => now()->subHours(3)]);
        $this->assertSame(1, MarketingStats::collect());
        $this->assertSame(['reach' => 900, 'talk' => 16], MarketingStats::sum($s->fresh()));
        $this->assertSame('riddle / card', MarketingStats::table()[0]['what']);

        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Pages\Marketing::class)->assertSee('আজ ও কালের পোস্ট')->assertSee('আজকের হোয়াটসঅ্যাপ চ্যানেলের বার্তা')->assertSee('৯০০')->assertSee('নিজে থেকে পোস্ট: চালু');
    }

    public function test_streak_reminder_goes_once_only_to_those_who_asked_and_have_not_played(): void
    {
        config(['services.webpush.public' => 'x', 'services.webpush.private' => 'y']);
        $keeps = User::factory()->create();
        $played = User::factory()->create();
        foreach ([$keeps, $played] as $u) {
            foreach ([2, 1] as $ago) {
                DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => 'word', 'day' => now('Asia/Kolkata')->subDays($ago)->toDateString(), 'points' => 50, 'seconds' => 60, 'created_at' => now()]);
            }
        }
        DB::table('game_scores')->insert(['user_id' => $played->id, 'game' => 'word', 'day' => now('Asia/Kolkata')->toDateString(), 'points' => 50, 'seconds' => 60, 'created_at' => now()]);
        $this->actingAs($keeps)->postJson('/push/', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => rtrim(strtr(base64_encode(str_repeat('a', 65)), '+/', '-_'), '='), 'auth' => rtrim(strtr(base64_encode(str_repeat('b', 16)), '+/', '-_'), '=')], 'add' => ['games']])->assertOk();
        $this->assertSame($keeps->id, PushSubscription::firstOrFail()->user_id);
        $this->assertSame(2, \App\Support\GameScores::streak($keeps)['now']);
        if (\App\Support\WebPush::configured()) {
            Http::fake(['*' => Http::response('', 201)]);
            $this->assertLessThanOrEqual(1, \App\Support\PushNotifier::streakSaver());
        }
        auth()->logout();
        $this->postJson('/push/', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/def', 'keys' => ['p256dh' => rtrim(strtr(base64_encode(str_repeat('a', 65)), '+/', '-_'), '='), 'auth' => rtrim(strtr(base64_encode(str_repeat('b', 16)), '+/', '-_'), '=')], 'add' => ['games']])->assertStatus(422);
    }

    /** D183: links carry a tag for Google Analytics, and the weekly review changes the plan by fixed rules. */
    public function test_links_are_tagged_and_the_weekly_review_tunes_the_plan_from_the_numbers(): void
    {
        $s = self::social(['kind' => 'riddle', 'format' => 'card', 'title' => 'ধাঁধা', 'texts' => ['facebook' => "ধাঁধা\n\n".url('/khela/dhadha').'/']]);
        $tagged = \App\Support\MarketingAnalyst::tag($s->texts['facebook'], $s, 'facebook');
        $this->assertStringEndsWith('/khela/dhadha/?utm_source=facebook&utm_medium=social&utm_campaign=riddle&utm_content=sp'.$s->id, $tagged);
        $this->assertSame('hatpakha.com/khela', \App\Support\MarketingAnalyst::tag('hatpakha.com/khela', $s, 'facebook'), 'Only real links are touched');

        $this->assertSame(\App\Support\MarketingAnalyst::DEFAULTS, \App\Support\MarketingAnalyst::tuning());
        $hours = [];
        foreach (range(0, 23) as $h) {
            $hours[] = ['hour' => (string) $h, 'sessions' => $h === 8 ? 300 : ($h === 21 ? 400 : 20)];   // readers come at 8 and at 21
        }
        $card = ['ga' => ['hours' => $hours], 'social' => ['by_kind' => [
            ['what' => 'riddle / reel', 'posts' => 4, 'reach' => 2000, 'talk' => 40.0], ['what' => 'piece / reel', 'posts' => 3, 'reach' => 500, 'talk' => 5.0]]]];
        [$new, $why] = \App\Support\MarketingAnalyst::tune($card);
        $this->assertSame(['morning' => '08:05', 'evening' => '20:35', 'midday' => 'riddle'], $new);
        $this->assertCount(3, $why);
        $this->assertSame($new, \App\Support\MarketingAnalyst::tuning());
        [, $again] = \App\Support\MarketingAnalyst::tune($card);
        $this->assertSame([], $again, 'Nothing changes twice');
        [$few] = \App\Support\MarketingAnalyst::tune(['ga' => ['hours' => [['hour' => '3', 'sessions' => 5]]], 'social' => ['by_kind' => []]]);
        $this->assertSame($new, $few, 'Too few numbers change nothing');

        // The plan follows: morning card at 08:05, a line reel only on Tuesday and Saturday.
        MarketingPlan::plan(Carbon::parse('2026-11-26', 'Asia/Kolkata'));   // a Thursday
        $this->assertSame('08:05', SocialPost::where('plan_key', '2026-11-26:riddle')->firstOrFail()->slot_at->timezone('Asia/Kolkata')->format('H:i'));
        $this->assertSame('riddle', SocialPost::where('plan_key', '2026-11-26:reel')->firstOrFail()->design['reel']['t']);
        $this->assertSame('20:35', MarketingPlan::evening()->timezone('Asia/Kolkata')->format('H:i'));

        // The review runs without Google or AI set up, keeps the site's own counts, and shows on the page.
        User::factory()->count(2)->create();
        $data = \App\Support\MarketingAnalyst::review();
        $this->assertGreaterThanOrEqual(2, $data['card']['site']['signups']['now']);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Pages\Marketing::class)->assertSee('সপ্তাহের হিসাব')->assertSee('নতুন সদস্য')->assertSee('০৮:০৫');
    }

    /** D184: invite links and the বন্ধু medal, the Friday leaderboard post, and the weekly letter's come-back blocks. */
    public function test_invites_count_only_friends_who_read_or_play_and_earn_the_friend_medal(): void
    {
        $me = User::factory()->create();
        $code = \App\Support\Invites::code($me);
        $this->assertSame($code, \App\Support\Invites::code($me->fresh()), 'One link for good');
        $this->get('/bondhu/'.$code.'/')->assertRedirect()->assertCookie(\App\Support\Invites::COOKIE, $code);
        $this->get('/bondhu/'.str_repeat('Z', 8).'/')->assertRedirect()->assertCookie(\App\Support\Invites::COOKIE, '');

        $friend = User::factory()->create();
        $request = \Illuminate\Http\Request::create('/register', 'POST');
        $request->cookies->set(\App\Support\Invites::COOKIE, $code);
        \App\Support\Invites::claim($friend, $request);
        \App\Support\Invites::claim($me, $request);
        $this->assertSame($me->id, $friend->fresh()->invited_by);
        $this->assertNull($me->fresh()->invited_by, 'Nobody invites themselves');
        $this->assertSame(0, \App\Support\Invites::count($me), 'Signing up alone is not enough');
        DB::table('game_scores')->insert(['user_id' => $friend->id, 'game' => 'word', 'day' => now('Asia/Kolkata')->toDateString(), 'points' => 50, 'seconds' => 60, 'created_at' => now()]);
        $this->assertSame(1, \App\Support\Invites::count($me));
        $badge = collect(\App\Support\Badges::for($me))->firstWhere('key', 'friend');
        $this->assertSame(1, $badge['tier']);
        $this->assertStringContainsString('<svg', \App\Support\Badges::medalSvg('friend', 1, 200));

        $this->actingAs($me)->get('/account/profile/')->assertOk()->assertSee('বন্ধুকে হাতপাখায় আনুন')->assertSee('/bondhu/'.$code.'/')->assertSee('https://wa.me/?text=', false);
    }

    public function test_friday_names_the_top_three_only_when_three_show_their_names(): void
    {
        $friday = Carbon::parse('2026-11-20', 'Asia/Kolkata');
        $users = User::factory()->count(3)->create();
        foreach ($users as $i => $u) {
            DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => 'word', 'day' => now('Asia/Kolkata')->toDateString(), 'points' => 100 - $i * 10, 'seconds' => 60, 'created_at' => now()]);
        }
        $users[2]->forceFill(['board_hidden' => true])->save();
        MarketingPlan::plan($friday);
        $this->assertFalse(SocialPost::where('plan_key', '2026-11-20:board')->exists(), 'Two names are not a top three');
        $users[2]->forceFill(['board_hidden' => false])->save();
        \App\Support\GameScores::forget();   // the boards are kept for two minutes (D243); the settings page clears them the same way
        MarketingPlan::plan($friday);
        $board = SocialPost::where('plan_key', '2026-11-20:board')->firstOrFail();
        $this->assertSame('17:00', $board->slot_at->timezone('Asia/Kolkata')->format('H:i'));
        $this->assertCount(3, $board->design['slides'][0]['rows']);
        $this->assertStringContainsString($users[0]->name, $board->texts['facebook']);
    }

    public function test_the_weekly_letter_carries_come_back_blocks_with_their_own_links(): void
    {
        $blocks = \App\Ai\EditorJobs::comeBack();
        $this->assertSame('আজকের ধাঁধা', $blocks[0]['title']);
        $n = \App\Models\Newsletter::create(['subject' => 'চিঠি', 'intro' => 'ক', 'closing' => 'খ', 'audience' => 'readers', 'source' => 'ai_weekly', 'status' => 'draft', 'items' => []]);
        $n->forceFill(['extras' => $blocks])->save();
        $this->assertStringContainsString('/khela/dhadha/?utm_source=hatpakha-chithi', \App\Support\NewsletterLinks::target($n->fresh(), 'x0'));
        $html = view('emails.newsletter', ['newsletter' => $n->fresh(), 'deliveryId' => null, 'unsubscribeUrl' => url('/')])->render();
        $this->assertStringContainsString('এ সপ্তাহে আরও', $html);
        $this->assertStringContainsString(e($blocks[0]['line']), $html);

        // Owner (2026-11-14): a weekend letter must not invite readers to a theme that closes the same day.
        Carbon::setTestNow(Carbon::parse('2026-11-16 06:10', 'Asia/Kolkata'));   // Monday
        $open = \App\Support\Kolom::openWeek();
        $this->assertSame('2026-11-20 21:00', $open->closes_at->timezone('Asia/Kolkata')->format('Y-m-d H:i'), 'Closes when the picking really happens: Friday 9pm (D453)');
        $kolom = fn () => collect(\App\Ai\EditorJobs::comeBack())->first(fn ($b) => str_starts_with($b['title'], 'পাঠকের কলম'));
        Carbon::setTestNow(Carbon::parse('2026-11-17 10:00', 'Asia/Kolkata'));
        $this->assertSame('পাঠকের কলম: '.$open->title, $kolom()['title'], 'Early in the week: the open theme');
        Carbon::setTestNow(Carbon::parse('2026-11-21 17:00', 'Asia/Kolkata'));   // Saturday, the letter is drafted
        [, $next] = \App\Support\Kolom::nextTheme();
        $this->assertNotSame($open->title, $next);
        $this->assertStringContainsString('সোমবার থেকে নতুন বিষয় "'.$next.'"', $kolom()['title']);
        $this->assertStringEndsWith('/kolom/', $kolom()['url']);
        Carbon::setTestNow(Carbon::parse('2026-11-23 06:10', 'Asia/Kolkata'));
        $this->assertSame($next, \App\Support\Kolom::openWeek()->title, 'And that is the theme that opens on Monday');
    }

    /** D185: nothing from the children's section goes out by itself; an old story is shared every day. */
    public function test_kids_pieces_are_left_out_and_old_stories_are_shared(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['id' => '111_8'])]);
        $kids = \App\Models\Section::firstOrCreate(['slug' => \App\Models\Section::KIDS], ['name_bn' => 'ছোটদের হাতপাখা', 'name_en' => 'Kids', 'format' => 'prose']);
        $piece = $this->makePost(['slug' => 'chhoto', 'title' => 'টুনটুনির গল্প']);
        $piece->forceFill(['section_id' => $kids->id])->saveQuietly();
        $this->assertTrue(\App\Ai\Marketer::kids($piece->fresh()));
        $this->assertNull(\App\Ai\Marketer::forPiece($piece->fresh()), 'Not made by itself');

        $s = self::social(['kind' => 'piece', 'subject_type' => $piece->getMorphClass(), 'subject_id' => $piece->id, 'title' => $piece->title,
            'texts' => ['facebook' => 'ক', 'instagram' => '', 'quote' => 'খ'], 'slot_at' => now()->subMinutes(5)]);
        $this->assertSame(0, MarketingPlan::run());
        $this->assertNull($s->fresh()->fb_post_id);
        $this->assertNull($s->fresh()->slot_at, 'Taken out of the queue; still there for the owner to post by hand');
        $this->assertSame(0, MarketingPlan::run(), 'And not put back');
        MarketingPlan::plan(Carbon::parse('2026-11-21', 'Asia/Kolkata'));
        $this->assertNotSame('line', SocialPost::where('plan_key', '2026-11-21:reel')->first()?->design['reel']['t'] ?? null, 'No reel from a children\'s piece');
    }

    /** Owner, 2026-11-14: stop or delete a planned post; see where it went or why not; old posts never pile up on one evening. */
    public function test_planned_posts_can_be_stopped_and_show_what_happened_on_each_network(): void
    {
        Http::fake(['graph.facebook.com/*/v1*' => Http::response(['status' => ['video_status' => 'ready'], 'permalink_url' => '/reel/777/']), 'graph.facebook.com/*' => Http::response([])]);
        $wait = self::social(['kind' => 'riddle', 'format' => 'card', 'title' => 'ধাঁধা', 'texts' => ['facebook' => 'ক', 'instagram' => ''], 'slot_at' => now()->addHours(3), 'media' => ['images' => ['media/cards/x.jpg']]]);
        $bad = self::social(['kind' => 'piece', 'format' => 'reel', 'title' => 'রিল', 'texts' => ['facebook' => 'ক', 'instagram' => 'খ'], 'slot_at' => now()->addHours(4), 'media' => ['video' => 'media/cards/r.mp4'],
            'fb_post_id' => 'v1', 'ig_error' => 'Media upload has failed']);
        \App\Models\AuditLog::record('marketing.facebook', null, ['social_post' => $bad->id, 'fb' => 'v1']);

        $where = collect(\App\Filament\Pages\Marketing::where($bad))->keyBy('net');
        $this->assertStringContainsString('ভিডিও তৈরি করছে', $where['Facebook']['text'], 'Accepted is not yet on the Page');
        $this->assertStringContainsString('নিজে থেকে', $where['Facebook']['text']);
        $this->assertTrue($where['Instagram']['bad']);
        $this->assertStringContainsString('Media upload has failed', $where['Instagram']['text']);
        $this->assertSame(1, FacebookPage::checkReels());
        $where = collect(\App\Filament\Pages\Marketing::where($bad->fresh()))->keyBy('net');
        $this->assertSame('https://www.facebook.com/reel/777/', $where['Facebook']['link']);
        $this->assertSame('এখানে যাবে না', collect(\App\Filament\Pages\Marketing::where($wait))->keyBy('net')['Instagram']['text']);

        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        $page = \Livewire\Livewire::test(\App\Filament\Pages\Marketing::class)->assertSee('থামান')->assertSee('খুলে দেখুন')->assertSee('Media upload has failed');
        $page->call('dismiss', $wait->id)->assertSee('থামানো আছে')->assertSee('আবার চালু');
        Carbon::setTestNow(now()->addHours(4));
        $this->assertSame(0, MarketingPlan::run(), 'A stopped post does not go out');
        $page->call('deleteSocial', $wait->id);
        $this->assertNull(SocialPost::find($wait->id));
    }

    public function test_older_posts_wait_their_turn_one_an_evening(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response([])]);
        foreach (range(1, 8) as $i) {
            tap(self::social(['kind' => 'custom', 'title' => 'old'.$i, 'texts' => ['facebook' => 'ক', 'instagram' => '']]))->forceFill(['created_at' => now()->subDays(5)])->save();
        }
        MarketingPlan::run();
        MarketingPlan::run();
        $slots = SocialPost::whereNull('plan_key')->whereNotNull('slot_at')   // the seeded announcement is an older post too
            ->pluck('slot_at')->map(fn ($t) => $t->timezone('Asia/Kolkata')->format('d H:i'))->sort()->values()->all();
        $this->assertSame(['19 21:15', '20 21:15', '21 21:15'], $slots, 'Three evenings ahead, one older post each; the rest wait');
        $fresh = MarketingPlan::dress(self::social(['kind' => 'custom', 'title' => 'new', 'texts' => ['facebook' => 'ক', 'instagram' => '']]));
        $this->assertSame('19 19:35', $fresh->slot_at->timezone('Asia/Kolkata')->format('d H:i'), 'Today\'s own post still gets the first evening time');
    }

    /** D187: the plan lives on Kolkata time, whatever the server's or Google's clock says, and is quiet at night there. */
    public function test_everything_follows_kolkata_time_and_nothing_goes_out_at_night(): void
    {
        Http::fake(['graph.facebook.com/*/111/feed' => Http::response(['id' => '111_8']), 'graph.facebook.com/*' => Http::response([])]);
        $this->assertSame('UTC', config('app.timezone'), 'The server keeps UTC; the plan converts');
        $s = self::social(['kind' => 'custom', 'title' => 'রাত', 'texts' => ['facebook' => 'ক', 'instagram' => ''], 'slot_at' => Carbon::parse('2026-11-19 21:15', 'Asia/Kolkata')->utc()]);
        Carbon::setTestNow(Carbon::parse('2026-11-19 23:10', 'Asia/Kolkata'));
        $this->assertSame(0, MarketingPlan::run(), 'Late at night in Bengal: it waits');
        Carbon::setTestNow(Carbon::parse('2026-11-20 06:40', 'Asia/Kolkata'));
        $this->assertSame(0, MarketingPlan::run());
        Carbon::setTestNow(Carbon::parse('2026-11-20 07:05', 'Asia/Kolkata'));
        $this->assertSame(1, MarketingPlan::run(), 'In the morning it goes');
        $this->assertNotNull($s->fresh()->fb_post_id);

        // Google counts hours in the Analytics account's zone. A peak at 15:00 UTC is 20:30 in Kolkata.
        Setting::put('analytics.timezone', 'UTC');
        $hours = array_map(fn ($h) => ['hour' => (string) $h, 'sessions' => $h === 15 ? 500 : ($h === 3 ? 300 : 10)], range(0, 23));
        [$new] = \App\Support\MarketingAnalyst::tune(['ga' => ['hours' => $hours], 'social' => ['by_kind' => []]]);
        $this->assertSame('20:35', $new['evening']);
        $this->assertSame('09:05', $new['morning'], '03:00 UTC is 08:30 in Kolkata');
    }

    /** Live log, 2026-11-13: signing up for the letter twice within minutes crashed (the time was read as plain text). */
    public function test_a_second_newsletter_sign_up_within_minutes_does_not_crash(): void
    {
        $sub = \App\Models\NewsletterSubscriber::create(['email' => 'pathok@example.com', 'status' => 'pending', 'source' => 'form']);
        $sub->forceFill(['confirm_sent_at' => now()->subMinutes(2)])->save();
        $this->assertTrue($sub->fresh()->confirm_sent_at->gt(now()->subMinutes(10)));
    }

    /** Owner, 2026-11-14: the desk's piece list has its own tab for pieces with a publishing time set. */
    public function test_the_piece_list_has_a_scheduled_tab(): void
    {
        $this->makePost(['slug' => 'pore', 'title' => 'পরের লেখা', 'status' => 'scheduled', 'published_at' => now()->addDays(2)]);
        $this->makePost(['slug' => 'aage', 'title' => 'বেরিয়ে গেছে']);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Resources\Posts\Pages\ListPosts::class)->assertSee('সময় ঠিক করা')
            ->set('activeTab', 'scheduled')->assertSee('পরের লেখা')->assertDontSee('বেরিয়ে গেছে')->assertSee('ভারতীয় সময়')
            ->set('activeTab', 'published')->assertSee('বেরিয়ে গেছে')->assertDontSee('পরের লেখা');
    }

    /** Owner, 2026-11-14: the weekly review has its own section with a "now" button; Facebook's permissions can be checked. */
    public function test_the_review_can_be_made_now_and_facebook_permissions_are_shown(): void
    {
        Http::fake([
            'graph.facebook.com/*/debug_token*' => Http::response(['data' => ['is_valid' => true, 'expires_at' => 0, 'scopes' => ['pages_manage_posts', 'pages_read_engagement', 'instagram_content_publish']]]),
            'graph.facebook.com/*' => Http::response([]),
        ]);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Pages\Marketing::class)
            ->assertSee('এখনই হিসাব করুন')->assertSee('প্রথম হিসাব আসবে এই রবিবার রাতে')
            ->call('reviewNow')->assertSee('নতুন সদস্য')->assertDontSee('প্রথম হিসাব আসবে এই রবিবার রাতে')
            ->call('checkFacebook')->assertSee('✓ ফেসবুকে পোস্ট, ছবি ও রিল দেওয়া')->assertSee('✗ ধাঁধার উত্তর আমাদের পোস্টের নিচে কমেন্ট করা')->assertSee('চাবির মেয়াদ শেষ হয় না');
    }

    /** D215 (owner: "the marketing team needs to promote this series properly"; "check how people are reacting… and based on that change the serials"). */
    public function test_the_detective_series_gets_its_own_posts_and_the_writer_is_told_how_readers_reacted(): void
    {
        $case = \App\Models\Serial::create(['title' => 'পাকড়াশীর প্রুফ: হারানো ফর্মা', 'logline' => 'ষোলো পাতা উধাও।', 'writer' => 'serial_detective', 'genre' => 'গোয়েন্দা', 'status' => 'active', 'slug' => 'harano-forma', 'day' => 6,
            'bible' => ['characters' => [['name' => 'নীলিমা সেন', 'role' => 'ক'], ['name' => 'অবনী দত্ত', 'role' => 'খ'], ['name' => 'সুধাময় কর', 'role' => 'গ']],
                'episodes' => array_fill(0, 5, ['title' => 'ক', 'beat' => 'খ']), 'solution' => ['culprit_name' => 'অবনী দত্ত']]]);
        $episode = function (int $no, string $when, ?string $teaser = null) use ($case) {
            $p = $this->makePost(['slug' => 'pp-'.$no, 'title' => 'পাকড়াশীর প্রুফ: হারানো ফর্মা (পর্ব '.$no.'): নাম', 'status' => 'published', 'published_at' => Carbon::parse($when, 'Asia/Kolkata')]);
            $p->forceFill(['serial_id' => $case->id, 'episode_no' => $no, 'episode_teaser' => $teaser])->saveQuietly();

            return $p;
        };
        $e1 = $episode(1, '2026-11-14 09:00', 'ট্রাঙ্কের তালাটা ভেতর থেকে বন্ধ।');
        Carbon::setTestNow(Carbon::parse('2026-11-17 22:00', 'Asia/Kolkata'));

        // Wednesday: who did it? Friday: tomorrow's episode. Made from the case itself, nothing invented.
        MarketingPlan::plan(Carbon::parse('2026-11-18', 'Asia/Kolkata'));
        $who = SocialPost::where('plan_key', '2026-11-18:case-who-'.$case->id)->firstOrFail();
        $this->assertSame(['নীলিমা সেন', 'অবনী দত্ত', 'সুধাময় কর'], array_column($who->design['slides'][0]['rows'], 0));
        $this->assertStringContainsString('কে করেছে বলে মনে হয়?', $who->texts['facebook']);
        $this->assertStringContainsString('/dharabahik/harano-forma/', $who->texts['facebook']);
        MarketingPlan::plan(Carbon::parse('2026-11-20', 'Asia/Kolkata'));
        $next = SocialPost::where('plan_key', '2026-11-20:case-next-'.$case->id)->firstOrFail();
        $this->assertSame(['reel', 'ট্রাঙ্কের তালাটা ভেতর থেকে বন্ধ।'], [$next->format, $next->design['reel']['quote']], 'A reel, since reels are seen most');
        $this->assertSame('20:15', $next->slot_at->timezone('Asia/Kolkata')->format('H:i'));
        MarketingPlan::plan(Carbon::parse('2026-11-19', 'Asia/Kolkata'));
        $this->assertSame(2, SocialPost::where('kind', 'serial')->count(), 'Nothing on other days');

        // What readers did reaches the writer, with plain conclusions.
        \Illuminate\Support\Facades\DB::table('post_views')->insert(['post_id' => $e1->id, 'day' => '2026-11-14', 'views' => 200]);
        $e1->forceFill(['likes_count' => 12])->saveQuietly();
        $e2 = $episode(2, '2026-11-17 09:00');
        \Illuminate\Support\Facades\DB::table('post_views')->insert(['post_id' => $e2->id, 'day' => '2026-11-17', 'views' => 60]);
        foreach (range(1, 12) as $i) {
            \Illuminate\Support\Facades\DB::table('case_guesses')->insert(['serial_id' => $case->id, 'user_id' => User::factory()->create()->id, 'suspect' => $i <= 9 ? 'অবনী দত্ত' : 'নীলিমা সেন', 'show_name' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $signals = \App\Support\SerialSignals::forEpisode($case->fresh());
        $this->assertStringContainsString('episode 1: opened 200, read to the end 0, likes 12', $signals);
        $this->assertStringContainsString('Far fewer readers opened episode 2', $signals);
        $this->assertStringContainsString('already suspect the real culprit', $signals);
        $this->assertStringContainsString('Never change the plan', $signals);
        $this->assertStringContainsString('first episode opened 200', \App\Support\SerialSignals::forPlan('serial_detective'));
        $this->assertSame('', \App\Support\SerialSignals::forPlan('serial_ghost'));

        // The case ends: the next day, how the guesses went.
        $episode(5, '2026-11-21 09:00');
        Carbon::setTestNow(Carbon::parse('2026-11-21 22:00', 'Asia/Kolkata'));
        MarketingPlan::plan(Carbon::parse('2026-11-22', 'Asia/Kolkata'));
        $result = SocialPost::where('plan_key', '2026-11-22:case-result-'.$case->id)->firstOrFail();
        $this->assertStringContainsString('১২ জন অনুমান পাঠিয়েছিলেন। ঠিক ধরেছিলেন ৯ জন।', $result->texts['facebook']);
    }

    public function test_the_desk_shows_how_many_people_are_on_the_site_now(): void
    {
        $this->assertSame([null, 'not set up'], \App\Support\GoogleData::realtime(), 'Without Analytics nothing is shown, and nothing breaks');
    }

    /** D221 (owner: "reels have more views than posts. Can we make more reels than posts"). */
    public function test_every_day_has_a_second_reel_in_the_evening_of_the_other_kind(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 22:00', 'Asia/Kolkata'));
        MarketingPlan::plan(Carbon::parse('2026-11-23', 'Asia/Kolkata'));   // a Monday: the midday reel is yesterday's riddle
        $this->assertSame('riddle', SocialPost::where('plan_key', '2026-11-23:reel')->firstOrFail()->design['reel']['t']);
        $this->assertNull(SocialPost::where('plan_key', '2026-11-23:reel2')->first(), 'No line to quote yet: no second reel is invented');

        $piece = $this->makePost(['slug' => 'megh', 'title' => 'মেঘ', 'body_html' => '<p>মেঘ এসে দাঁড়াল জানলার ধারে।</p>']);
        SocialPost::forceCreate(['title' => 'মেঘ', 'kind' => 'piece', 'format' => 'link', 'status' => 'ready', 'subject_type' => $piece->getMorphClass(), 'subject_id' => $piece->id,
            'texts' => ['facebook' => 'ক', 'quote' => 'মেঘ এসে দাঁড়াল জানলার ধারে।']]);
        MarketingPlan::plan(Carbon::parse('2026-11-25', 'Asia/Kolkata'));   // Wednesday: midday riddle, evening a line from a piece
        $second = SocialPost::where('plan_key', '2026-11-25:reel2')->firstOrFail();
        $this->assertSame(['reel', 'line', '19:10'], [$second->format, $second->design['reel']['t'], $second->slot_at->timezone('Asia/Kolkata')->format('H:i')]);
        $this->assertGreaterThanOrEqual(2, SocialPost::where('plan_key', 'like', '2026-11-25:%')->where('format', 'reel')->count());
    }
}
