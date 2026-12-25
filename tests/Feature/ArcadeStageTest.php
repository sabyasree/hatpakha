<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Arcade;
use App\Support\ArcadeScores;
use App\Support\ArcadeStage;
use App\Support\GameTitles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** D495: সেরাদের মঞ্চ (/khela/board/), each game's own week, and a winner's own page. */
class ArcadeStageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->at('2026-12-09 10:00');   // a Wednesday; the week began on Sunday the 6th
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Arcade::$detailUsing = null;
        Arcade::flush();
        Carbon::setTestNow();
        @array_map('unlink', glob(public_path('media/og/bijoyi-*.jpg')) ?: []);
        parent::tearDown();
    }

    private function at(string $when): void
    {
        Carbon::setTestNow(Carbon::parse($when, 'Asia/Kolkata'));
        Cache::flush();
    }

    private function player(string $name, array $with = []): User
    {
        return User::factory()->create($with + ['name' => $name, 'email_verified_at' => now()]);
    }

    private function league(User $u, string $day, int $points, string $game = 'banan', int $seconds = 60): void
    {
        DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => $game, 'day' => $day, 'points' => $points, 'seconds' => $seconds, 'created_at' => $day.' 10:00:00']);
    }

    private function arcade(User $u, string $slug, string $day, int $score, string $level = ''): void
    {
        DB::table('arcade_scores')->insert(['user_id' => $u->id, 'slug' => $slug, 'level' => $level, 'day' => $day, 'week' => \App\Support\WeeklyQuiz::week($day),
            'score' => $score, 'rank_score' => $score, 'seconds' => 60, 'plays' => 1, 'created_at' => $day.' 10:00:00', 'updated_at' => $day.' 10:00:00']);
    }

    public function test_the_stage_opens_on_the_league_players_know_with_the_podium_on_top(): void
    {
        $a = $this->player('অমল');
        $b = $this->player('বিমল');
        $c = $this->player('কমল');
        $d = $this->player('দীপা');
        foreach (['2026-12-07', '2026-12-08'] as $day) {
            $this->league($a, $day, 100);
            $this->league($b, $day, 80);
            $this->league($c, $day, 60);
            $this->league($d, $day, 40);
        }
        $page = $this->get('/khela/board/')->assertOk();
        $page->assertSee('সেরাদের মঞ্চ')->assertSee('data-stage-podium', false)->assertSee('সেরাদের তালিকা');
        // the tabs, the anchors and the lists players know are all still there
        foreach (['data-tab="today"', 'data-tab="sweek"', 'data-tab="month"', 'data-tab="year"', 'data-tab="hall"', 'data-panel="hall"', 'id="hall"', 'data-board-tabs'] as $piece) {
            $page->assertSee($piece, false);
        }
        $page->assertSeeInOrder(['data-stage-podium', 'অমল', 'বিমল', 'কমল', 'id="talika"', 'অমল', 'বিমল', 'কমল', 'দীপা', 'id="khela-dhore"'], false);
        $html = $page->getContent();
        $podium = substr($html, strpos($html, 'data-stage-podium'), strpos($html, '</ol>', strpos($html, 'data-stage-podium')) - strpos($html, 'data-stage-podium'));
        $this->assertStringNotContainsString('দীপা', $podium, 'only the first three stand on the podium');
        $this->assertStringContainsString('২০০ পয়েন্ট', $podium);
        // the same numbers as the league's own board
        $this->assertSame([200, 160, 120, 80], array_column(\App\Support\GameScores::board('sweek')['rows'], 'points'));
        // a signed-in player's own line stays in sight
        $this->actingAs($d)->get('/khela/board/')->assertOk()->assertSee('এ মাসে আপনি');
    }

    public function test_an_empty_week_says_so_and_the_page_still_stands(): void
    {
        $this->get('/khela/board/')->assertOk()->assertSee('এ সপ্তাহে এখনও কেউ নেই')->assertDontSee('data-stage-podium', false)->assertSee('এখনও কোনো সপ্তাহ শেষ হয়নি');
    }

    public function test_every_game_has_its_own_week_and_older_games_count_from_their_own_scores(): void
    {
        $a = $this->player('অমল');
        $b = $this->player('বিমল');
        $hidden = $this->player('লুকোনো নাম', ['board_hidden' => true]);
        $blocked = $this->player('বাদ পড়া', ['game_blocked_at' => now()]);
        $spam = $this->player('স্প্যাম নাম', ['spam_reason' => 'bot']);
        // the older শব্দ-খেলা, from game_scores: today's players are on it from the first day
        $this->league($a, '2026-12-07', 90, 'word');
        $this->league($b, '2026-12-07', 100, 'word');
        $this->league($hidden, '2026-12-07', 100, 'word', 10);
        // a new endless game, from arcade_scores
        $this->arcade($a, 'aam-kuro', '2026-12-08', 70);
        $this->arcade($blocked, 'aam-kuro', '2026-12-08', 300);
        $this->arcade($spam, 'aam-kuro', '2026-12-08', 400);
        $this->arcade($hidden, 'aam-kuro', '2026-12-08', 500);

        $all = ArcadeScores::rankings();
        $this->assertSame(['বিমল', 'অমল'], array_column(ArcadeScores::board(Arcade::find('shobdo'), null, null, 10, $all['shobdo'])['rows'], 'name'));
        // the stage's one read gives the same rows, in the same order, as each game's own board
        foreach (['shobdo', 'aam-kuro'] as $slug) {
            Cache::flush();
            $one = ArcadeScores::ranking(Arcade::find($slug));
            $this->assertSame(array_column($one, 'user_id'), array_column(ArcadeScores::rankings()[$slug], 'user_id'), $slug);
            $this->assertSame(array_column($one, 'score'), array_column(ArcadeScores::rankings()[$slug], 'score'), $slug);
        }

        $page = $this->get('/khela/board/')->assertOk()->assertSee('প্রতিটি খেলার সেরা');
        $page->assertSee('data-stage-game="shobdo"', false)->assertSee('data-stage-game="aam-kuro"', false);
        foreach (['লুকোনো নাম', 'বাদ পড়া', 'স্প্যাম নাম'] as $never) {
            $page->assertDontSee($never);
        }
        // a hidden player still sees their own line, and nobody else sees them
        $this->actingAs($hidden)->get('/khela/board/')->assertOk()->assertSee('আপনার নাম তালিকায় লুকোনো');
        // a game nobody played this week is one link, not an empty table
        $page->assertDontSee('data-stage-game="pakha-shobdo"', false)->assertSee('প্রথম নামটা আপনার হোক');
    }

    public function test_childrens_and_two_player_games_have_no_board(): void
    {
        $kid = collect(Arcade::all())->first(fn ($g) => $g['kids'] && ! $g['classic'])['slug'];
        $duo = collect(Arcade::all())->first(fn ($g) => $g['kind'] === 'versus')['slug'];
        Arcade::$detailUsing = fn (string $slug, array $real) => in_array($slug, [$kid, $duo], true) ? Arcade::fakeDetail($slug, $real) : $real;
        Arcade::flush();
        $this->assertNotNull(Arcade::find($kid));
        $this->assertFalse(Arcade::hasBoard(Arcade::find($kid)));
        $this->assertFalse(Arcade::hasBoard(Arcade::find($duo)));
        $u = $this->player('ছোট খেলোয়াড়');
        // even if a row were written by mistake, no board shows it
        $this->arcade($u, $kid, '2026-12-08', 50);
        $this->arcade($u, $duo, '2026-12-08', 50);
        $this->assertArrayNotHasKey($kid, ArcadeScores::rankings());
        $this->assertArrayNotHasKey($duo, ArcadeScores::rankings());
        $this->get('/khela/board/')->assertOk()->assertDontSee('ছোট খেলোয়াড়')->assertDontSee('data-stage-game="'.$kid.'"', false)->assertDontSee(Arcade::find($kid)['url'], false);
        $this->assertSame([], ArcadeStage::places($u));
    }

    public function test_the_stage_reads_all_games_in_a_fixed_number_of_queries(): void
    {
        Arcade::$detailUsing = fn (string $slug, array $real) => Arcade::fakeDetail($slug, $real);
        Arcade::flush();
        $this->assertCount(100, Arcade::ready());
        $u = $this->player('অমল');
        foreach (array_slice(array_keys(Arcade::playable()), 0, 40) as $slug) {
            $this->arcade($u, $slug, '2026-12-08', 50);
        }
        Cache::flush();
        DB::enableQueryLog();
        $stage = ArcadeStage::games();
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(8, $n, 'two weeks of every game: a handful of reads, not one per game');
        $this->assertGreaterThanOrEqual(6, count($stage), 'shelf by shelf');
        DB::enableQueryLog();
        $this->get('/khela/board/')->assertOk();
        // the page's own reads (the site's menus read their own tables on a cold cache)
        $own = array_filter(DB::getQueryLog(), fn ($q) => preg_match('/arcade_|game_scores|game_titles|"users"|"authors"/', $q['query']));
        $this->assertLessThanOrEqual(22, count($own), 'the whole page with a hundred games');
        DB::disableQueryLog();
    }

    public function test_time_is_shown_beside_level_scores_and_never_changes_the_order(): void
    {
        $slow = $this->player('ধীর');
        $fast = $this->player('দ্রুত');
        $third = $this->player('তৃতীয়');
        // level on points, days and games; the slower one began first: D330's order keeps them first
        DB::table('game_scores')->insert(['user_id' => $slow->id, 'game' => 'banan', 'day' => '2026-12-07', 'points' => 100, 'seconds' => 200, 'created_at' => '2026-12-07 08:00:00']);
        DB::table('game_scores')->insert(['user_id' => $fast->id, 'game' => 'banan', 'day' => '2026-12-07', 'points' => 100, 'seconds' => 65, 'created_at' => '2026-12-07 09:00:00']);
        $this->league($third, '2026-12-07', 50);
        $rows = \App\Support\GameScores::board('sweek')['rows'];
        $this->assertSame(['ধীর', 'দ্রুত', 'তৃতীয়'], array_column($rows, 'name'), 'the order that gives the titles is not changed by the time');
        $page = $this->get('/khela/board/')->assertOk();
        $page->assertSee('data-tie-time', false)->assertSee('৩:২০')->assertSee('১:০৫')->assertSee('data-tie-note', false);
        $html = $page->getContent();
        $this->assertSame(2 * 3, substr_count($html, 'data-tie-time'), 'only the two level scores carry a time (today, week, month)');
    }

    public function test_a_winner_has_a_page_of_their_own_and_the_title_notice_opens_it(): void
    {
        Notification::fake();
        $this->at('2026-12-05 12:00');
        $a = $this->player('অমল');
        $b = $this->player('বিমল');
        foreach (['2026-11-30', '2026-12-01', '2026-12-02'] as $day) {
            $this->league($a, $day, 300);
            $this->league($b, $day, 200);
        }
        $this->at('2026-12-06 00:20');
        GameTitles::award();
        $id = (int) DB::table('game_titles')->where('user_id', $a->id)->where('kind', 'week')->value('id');
        $url = ArcadeStage::titleUrl($a->id, 'week', '2026-11-29');
        $this->assertSame(ArcadeStage::url(ArcadeStage::titleToken($id)), $url);
        $path = parse_url($url, PHP_URL_PATH);
        $this->assertMatchesRegularExpression('#^/khela/bijoyi/t[a-z0-9]+-[a-f0-9]{20}/$#', $path, 'a number and a signature, with the closing slash');
        $this->assertStringNotContainsString((string) $a->email, $url);
        $this->assertStringNotContainsString('অমল', urldecode($url));

        $page = $this->get($path)->assertOk();
        $page->assertSee('অমল')->assertSee('সপ্তাহের সেরা')->assertSee('৩০০ পয়েন্ট')->assertSee('প্রথম হয়েছেন')->assertSee('data-winner-save', false)->assertSee('data-winner-share', false);
        $page->assertSee('<meta name="robots" content="noindex', false);
        $page->assertDontSee((string) $a->email)->assertDontSee('arcade.winner.picture')->assertDontSee('/picture', false);
        // the winner sees it as their own, and their browser may send the picture
        $this->actingAs($a)->get($path)->assertOk()->assertSee('এই পাতাটা আপনার')->assertSee('/picture', false);
        // second place has a page too
        $this->get(parse_url(ArcadeStage::titleUrl($b->id, 'week', '2026-11-29'), PHP_URL_PATH))->assertOk()->assertSee('বিমল')->assertSee('সপ্তাহের সেরা তিনে')->assertSee('দ্বিতীয়');
        // the stage shows the winner the way to it; nobody else gets that link
        $this->actingAs($a)->get('/khela/board/')->assertOk()->assertSee($path, false)->assertSee('আপনার বিজয়ীর পাতা');
        auth()->logout();
        $this->get('/khela/board/')->assertOk()->assertDontSee('/khela/bijoyi/', false);
        // not in the sitemap
        $this->assertStringNotContainsString('bijoyi', $this->get('/sitemap.xml')->getContent().$this->get('/sitemap-sections.xml')->getContent());

        // a changed token, another title's signature, a made-up number: not found
        $this->get('/khela/bijoyi/t'.base_convert((string) ($id + 500), 10, 36).'-'.substr($path, -21, 20).'/')->assertNotFound();
        // the last two letters of the signature become something they are not (the key differs on every machine)
        $this->get(substr($path, 0, -3).(substr($path, -3, 2) === '00' ? '11' : '00').'/')->assertNotFound();
        $this->get('/khela/bijoyi/tzz-'.str_repeat('a', 20).'/')->assertNotFound();
        // a winner who hides their name has no page, and is not on the roll of honour
        $a->forceFill(['board_hidden' => true])->save();
        Cache::flush();
        $this->get($path)->assertNotFound();
        $this->get('/khela/board/')->assertOk()->assertDontSee('অমল');
    }

    public function test_the_title_letter_and_phone_notice_open_the_winners_page(): void
    {
        Notification::fake();
        $this->at('2026-12-20 12:00');
        $a = $this->player('অমল');
        for ($d = 1; $d <= 12; $d++) {
            $this->league($a, sprintf('2026-12-%02d', $d), 300);
        }
        $this->at('2027-01-01 00:20');
        GameTitles::award();
        $url = ArcadeStage::titleUrl($a->id, 'month', '2026-12');
        $this->assertNotNull($url);
        Notification::assertSentTo($a, \App\Notifications\TemplateMail::class, fn ($n) => $n->key === 'game_title' && (string) $n->toMail($a)->actionUrl === $url);
        $this->get(parse_url($url, PHP_URL_PATH))->assertOk()->assertSee('মাসের সেরা')->assertSee('ডিসেম্বর ২০২৬');
    }

    public function test_one_games_weekly_first_gets_a_page_and_no_message(): void
    {
        Notification::fake();
        $a = $this->player('অমল');
        $b = $this->player('বিমল');
        $this->arcade($a, 'aam-kuro', '2026-12-01', 120);   // last week
        $this->arcade($b, 'aam-kuro', '2026-12-01', 80);
        $token = ArcadeStage::gameToken('aam-kuro', '2026-11-29', $a->id);
        $this->get('/khela/bijoyi/'.$token.'/')->assertOk()->assertSee('অমল')->assertSee('“আম কুড়োও” খেলায় সপ্তাহের সেরা')->assertSee('২৯ নভেম্বর–৫ ডিসেম্বরের সপ্তাহে')->assertSee('<meta name="robots" content="noindex', false);
        // only the real first of a finished week
        $this->get('/khela/bijoyi/'.ArcadeStage::gameToken('aam-kuro', '2026-11-29', $b->id).'/')->assertNotFound();
        $this->get('/khela/bijoyi/'.ArcadeStage::gameToken('aam-kuro', '2026-12-06', $a->id).'/')->assertNotFound();
        $this->get('/khela/bijoyi/'.ArcadeStage::gameToken('aam-kuro', '2026-11-30', $a->id).'/')->assertNotFound();
        // the stage names last week's first, and gives the link to the winner only
        $this->get('/khela/board/')->assertOk()->assertSee('গত সপ্তাহের সেরা')->assertDontSee('/khela/bijoyi/', false);
        $this->actingAs($a)->get('/khela/board/')->assertOk()->assertSee('/khela/bijoyi/'.$token.'/', false);
        Notification::assertNothingSent();
    }

    public function test_only_the_winner_may_send_the_share_picture_and_only_a_real_one(): void
    {
        $a = $this->player('অমল');
        $b = $this->player('বিমল');
        $this->arcade($a, 'aam-kuro', '2026-12-01', 120);
        $token = ArcadeStage::gameToken('aam-kuro', '2026-11-29', $a->id);
        $img = imagecreatetruecolor(1200, 630);
        ob_start();
        imagepng($img);
        $png = 'data:image/png;base64,'.base64_encode(ob_get_clean());
        $this->postJson('/khela/bijoyi/'.$token.'/picture', ['png' => $png])->assertStatus(401);
        $this->actingAs($b)->postJson('/khela/bijoyi/'.$token.'/picture', ['png' => $png])->assertForbidden();
        $this->actingAs($a)->postJson('/khela/bijoyi/'.$token.'/picture', ['png' => 'data:image/png;base64,'.base64_encode('not a picture')])->assertStatus(422);
        $small = imagecreatetruecolor(600, 600);
        ob_start();
        imagepng($small);
        $this->actingAs($a)->postJson('/khela/bijoyi/'.$token.'/picture', ['png' => 'data:image/png;base64,'.base64_encode(ob_get_clean())])->assertStatus(422);
        $this->assertNull(ArcadeStage::pictureUrl($token));
        $this->actingAs($a)->postJson('/khela/bijoyi/'.$token.'/picture', ['png' => $png])->assertOk();
        $this->assertNotNull(ArcadeStage::pictureUrl($token));
        $this->assertStringNotContainsString($token, ArcadeStage::picturePath($token));
        auth()->logout();
        $this->get('/khela/bijoyi/'.$token.'/')->assertOk()->assertSee('media/og/bijoyi-', false);
    }
}
