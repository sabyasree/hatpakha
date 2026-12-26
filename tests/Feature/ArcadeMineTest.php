<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Arcade;
use App\Support\ArcadeMine;
use App\Support\Badges;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** D495: "আমার খেলা" on the account page: the collection, its medals, the first-day mark, the calendar, bests, places. */
class ArcadeMineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2027-01-13 10:00:00', 'Asia/Kolkata'));   // a Wednesday
        config(['arcade.opened' => '2026-12-26']);
        Cache::flush();
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Arcade::$detailUsing = null;
        Arcade::flush();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function league(User $u, string $day, string $game = 'word', int $points = 80): void
    {
        DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => $game, 'day' => $day, 'points' => $points, 'seconds' => 60, 'created_at' => $day.' 10:00:00']);
    }

    private function best(User $u, string $slug, int $best, string $level = '', string $day = '2027-01-12'): void
    {
        DB::table('arcade_bests')->insert(['user_id' => $u->id, 'slug' => $slug, 'level' => $level, 'best' => $best, 'best_day' => $day, 'plays' => 3, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('arcade_scores')->insert(['user_id' => $u->id, 'slug' => $slug, 'level' => $level, 'day' => $day, 'week' => \App\Support\WeeklyQuiz::week($day), 'score' => $best, 'rank_score' => $best,
            'seconds' => 60, 'plays' => 1, 'created_at' => $day.' 10:00:00', 'updated_at' => $day.' 10:00:00']);
    }

    public function test_the_collection_counts_the_older_games_already_played(): void
    {
        $u = User::factory()->create(['email_verified_at' => now()]);
        $this->league($u, '2026-12-01', 'word');
        $this->league($u, '2026-12-01', 'riddle2');   // the hard riddle is the same tile as the riddle
        $this->league($u, '2026-12-02', 'riddle');
        $this->league($u, '2026-12-02', 'cross3');
        $this->best($u, 'aam-kuro', 77);
        $col = ArcadeMine::collection($u);
        $this->assertSame(4, $col['tried'], 'অক্ষর সাজাও, ধাঁধা, শব্দজব্দ and one new game');
        $this->assertSame(count(Arcade::ready()), $col['total'], 'of the games that can be played now, never of the planned hundred');
        $this->assertSame(10, $col['next']);
        $this->assertSame(6, $col['left']);

        $page = $this->actingAs($u)->get('/account/profile/')->assertOk();
        $page->assertSee('খেলার সংগ্রহ')->assertSee('data-my-games', false)->assertSee('<b>৪</b> টি খেলেছেন, '.\App\Support\Bn::num((string) $col['total']).'-এর মধ্যে', false)
            ->assertSee('আর ৬টি নতুন খেলা খেললে ১০-এর পদক')->assertSee('১০-এর পদক')->assertSee('নিজের সেরা')->assertSee('৭৭ পয়েন্ট')->assertSee('টানা খেলার খাতা');
        // a planned game is not on the page
        $planned = collect(Arcade::all())->first(fn ($g) => ! $g['ready']);
        $page->assertDontSee($planned['url'], false);
    }

    public function test_medals_come_at_ten_twenty_five_and_fifty_through_the_badges(): void
    {
        Arcade::$detailUsing = fn (string $slug, array $real) => Arcade::fakeDetail($slug, $real);
        Arcade::flush();
        $u = User::factory()->create(['email_verified_at' => now()]);
        $badge = fn () => collect(Badges::for($u))->firstWhere('key', 'collector');
        $this->assertSame(0, $badge()['tier']);
        $slugs = array_keys(Arcade::playable());
        foreach (array_slice($slugs, 0, 9) as $slug) {
            $this->best($u, $slug, 10);
        }
        $this->assertSame(0, $badge()['tier']);
        $this->league($u, '2027-01-11', 'word');   // the tenth: an older game
        $this->assertSame([1, 10], [$badge()['tier'], $badge()['count']]);
        foreach (array_slice($slugs, 9, 15) as $slug) {
            $this->best($u, $slug, 10);
        }
        $this->assertSame(2, $badge()['tier']);
        foreach (array_slice($slugs, 24, 25) as $slug) {
            $this->best($u, $slug, 10);
        }
        $this->assertSame([3, 50], [$badge()['tier'], $badge()['count']]);
        $this->assertStringContainsString('<svg', Badges::medalSvg('collector', 3, 200));
        $this->actingAs($u)->get('/account/profile/')->assertOk()->assertSee('সংগ্রাহক')->assertSee('৫০টি খেলা খেলেছেন');
    }

    public function test_the_first_day_mark_is_for_accounts_that_played_before_the_opening_and_is_never_messaged(): void
    {
        Notification::fake();
        $old = User::factory()->create(['email_verified_at' => now()]);
        $new = User::factory()->create(['email_verified_at' => now()]);
        $this->league($old, '2026-12-25');
        $this->league($new, '2026-12-26');   // the opening day itself is not "before"
        $this->assertTrue(ArcadeMine::firstDay($old));
        $this->assertFalse(ArcadeMine::firstDay($new));
        $this->assertSame([$old->id => true], ArcadeMine::firstDayOf([$old->id, $new->id]));
        $this->actingAs($old)->get('/account/profile/')->assertOk()->assertSee('প্রথম দিনের খেলোয়াড়');
        $this->actingAs($new)->get('/account/profile/')->assertOk()->assertDontSee('data-first-day', false);
        config(['arcade.opened' => '']);
        $this->assertFalse(ArcadeMine::firstDay($old), 'no opening day set, no mark');
        Notification::assertNothingSent();
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'like', '%first%')->count());
    }

    public function test_the_calendar_shows_played_days_today_and_the_forgiven_day(): void
    {
        $u = User::factory()->create(['email_verified_at' => now()]);
        foreach (['2027-01-08', '2027-01-09', '2027-01-11', '2027-01-12', '2027-01-13'] as $day) {   // the 10th missed: the week's rest day
            $this->league($u, $day);
        }
        $cal = ArcadeMine::calendar($u);
        $state = fn (int $d) => $cal['days'][$d - 1]['state'];
        $this->assertSame(['played', 'played', 'rest', 'played', 'played', 'played', 'ahead', 'missed'], [$state(8), $state(9), $state(10), $state(11), $state(12), $state(13), $state(14), $state(7)]);
        $this->assertTrue($cal['days'][12]['today']);
        $this->assertSame(5, $cal['streak'], 'the rest day keeps the run (five days played)');
        $this->assertSame(5, $cal['lead'], '1 January 2027 is a Friday');
        $this->actingAs($u)->get('/account/profile/')->assertOk()->assertSee('জানুয়ারি ২০২৭')->assertSee('৫ দিন টানা')->assertSee('ছাড়ের দিন');
    }

    public function test_this_weeks_places_are_shown_and_a_hidden_player_sees_only_their_own(): void
    {
        $a = User::factory()->create(['name' => 'অমল', 'email_verified_at' => now()]);
        $b = User::factory()->create(['name' => 'বিমল', 'email_verified_at' => now(), 'board_hidden' => true]);
        $this->league($a, '2027-01-11', 'word', 60);
        $this->league($b, '2027-01-11', 'word', 90);
        $this->best($a, 'aam-kuro', 50);
        $this->best($b, 'aam-kuro', 90);
        $places = collect(\App\Support\ArcadeStage::places($a))->keyBy('name');
        $this->assertSame(1, $places['সব খেলা মিলিয়ে']['rank'], 'the hidden player is not counted ahead of anyone');
        $this->assertSame(1, $places['আম ধরো']['rank']);
        $this->assertSame(1, $places['অক্ষর সাজাও']['rank']);
        $this->actingAs($a)->get('/account/profile/')->assertOk()->assertSee('এ সপ্তাহে কোথায় আছেন')->assertSee('সবার আগে আছেন')->assertDontSee('বিমল');
        $this->actingAs($b)->get('/account/profile/')->assertOk()->assertSee('নাম লুকোনো আছে')->assertDontSee('অমল');
    }
}
