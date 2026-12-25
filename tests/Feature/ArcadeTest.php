<?php

namespace Tests\Feature;

use App\Arcade\FanWords;
use App\Arcade\TargetNumber;
use App\Models\User;
use App\Support\Ads;
use App\Support\Arcade;
use App\Support\ArcadeDeal;
use App\Support\ArcadeReminders;
use App\Support\ArcadeScores;
use App\Support\GameScores;
use App\Support\Handover;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** D494: the খেলাঘর (arcade): the registry, the game page, scores, boards, dealing, and what must not change. */
class ArcadeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));   // a Monday
        Cache::flush();
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function player(array $with = []): User
    {
        return User::factory()->create($with + ['email_verified_at' => now()]);
    }

    /** Start a round and send its score after `$secs` seconds. */
    private function play(User $u, string $slug, string $level, int $score, int $secs = 60, array $more = [])
    {
        $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => $slug, 'level' => $level])->assertOk()->json('token');
        Carbon::setTestNow(now()->addSeconds($secs));

        return $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => $score, 'won' => true] + $more);
    }

    public function test_the_registry_is_exactly_one_hundred_tiles_and_sound(): void
    {
        $all = Arcade::all();
        $this->assertCount(Arcade::PLANNED, $all);
        $this->assertSame(100, Arcade::PLANNED);
        $this->assertCount(10, array_filter($all, fn ($g) => $g['classic']), 'the older games are ten tiles (levels are one tile)');
        $names = [];
        foreach ($all as $slug => $g) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug);
            $this->assertLessThanOrEqual(Arcade::SLUG_MAX, strlen($slug), $slug);
            $this->assertArrayHasKey($g['group'], Arcade::GROUPS, $slug);
            $this->assertArrayHasKey('fun', $g, $slug);
            $this->assertNotContains($g['bn'], $names, 'two games with one name: '.$g['bn']);
            $names[] = $g['bn'];
            if (! $g['classic']) {
                $this->assertNotContains($slug, Arcade::RESERVED, $slug);
                $this->assertContains($g['kind'], ['daily', 'endless', 'versus'], $slug);
                $this->assertArrayHasKey($g['colour'], Arcade::COLOURS, $slug);
                $this->assertNotSame('', trim($g['pitch']).trim($g['pitch_en']), $slug);
                if ($g['kids']) {
                    $this->assertFalse(Arcade::hasBoard($g), $slug.': a children\'s game has no board');
                    $this->assertFalse(Arcade::hasAds($g), $slug.': a children\'s game has no ads');
                }
            }
        }
        foreach (['shobdo-shikol', 'missing-vowels', 'dosh-melao', 'setu-bandho', 'ki-bodlalo', 'belun-phatao', 'rong-cheno', 'sholo-guti', 'pashar-dour'] as $named) {
            $this->assertArrayHasKey($named, $all);
        }
    }

    public function test_every_ready_game_is_complete(): void
    {
        $ready = Arcade::playable();
        $this->assertNotEmpty($ready);
        foreach ($ready as $slug => $g) {
            $this->assertFileExists(resource_path('js/arcade/games/'.$slug.'.js'), $slug);
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", file_get_contents(resource_path('js/arcade/games/'.$slug.'.js')));
            $this->assertGreaterThanOrEqual(2, count($g['how']), $slug.': how to play');
            $this->assertNotEmpty($g['qa'], $slug.': questions');
            $this->assertLessThanOrEqual(60, mb_strlen(Arcade::title($g)), $slug.': title');
            $this->assertGreaterThan(40, mb_strlen(Arcade::description($g)), $slug);
            if ($g['kind'] !== 'versus') {
                $this->assertContains($g['score']['dir'], ['high', 'low'], $slug);
                $this->assertGreaterThan(0, $g['score']['max'], $slug);
            }
            foreach (Arcade::levels($g) as $level) {
                if ($level === '') {
                    continue;
                }
                $this->assertArrayHasKey($level, Arcade::LEVELS, $slug);
                // PLAN 2 (C): each level says what changes
                $this->assertGreaterThan(10, mb_strlen((string) $g['levels'][$level]), $slug.' '.$level.': say what is different at this level');
                $this->assertLessThanOrEqual(40, strlen(Arcade::leagueKey($g, $level)), $slug);
            }
            if ($g['kids']) {
                $this->assertSame(['sohoj'], array_values(array_filter(Arcade::levels($g))), $slug.': kids play easy only');
            }
            // PLAN 2 (D): enough content for a year of days, or 300 items for an endless game
            $pool = $g['pool'] ?? null;
            if ($pool !== 'generated' && $pool !== null) {
                foreach (Arcade::levels($g) as $level) {
                    $n = (int) $pool($level === '' ? 'sohoj' : $level);
                    $this->assertGreaterThanOrEqual($g['kind'] === 'daily' ? ArcadeDeal::MIN_DAILY_DAYS : ArcadeDeal::MIN_ENDLESS_ITEMS, $n, $slug.' '.$level.': the pool is too small');
                }
            }
        }
    }

    public function test_league_points_follow_the_level_scale(): void
    {
        $g = Arcade::find('lokkho-songkhya');
        $this->assertSame([20, 30, 50], [Arcade::leagueMax($g, 'sohoj'), Arcade::leagueMax($g, 'majhari'), Arcade::leagueMax($g, 'kothin')]);
        $this->assertSame(50, Arcade::leaguePoints($g, 'kothin', 1.0));
        $this->assertSame(25, Arcade::leaguePoints($g, 'kothin', 0.5));
        $this->assertSame(0, Arcade::leagueMax(Arcade::find('aam-kuro'), ''), 'an endless game never feeds the league');
    }

    /** PLAN 4 (1): no address moved. Every page that was there before the arcade answers as before. */
    public function test_no_older_game_address_moved(): void
    {
        $paths = ['/khela/', '/khela/aaj/', '/khela/dhadha/', '/khela/shobdojobdo/', '/khela/probad/', '/khela/quiz/', '/khela/board/', '/khela/lorai/', '/khela/dol/', '/khela/dhadha/uttor/'];
        foreach ($paths as $path) {
            $r = $this->get($path);
            $this->assertContains($r->getStatusCode(), [200], $path.' answered '.$r->getStatusCode());
        }
        // every /khela/* and /first-lines route that is not the arcade's own still has its controller
        $fixed = collect(Route::getRoutes())->filter(fn ($r) => in_array('GET', $r->methods(), true) && (str_starts_with($r->uri(), 'khela') || str_starts_with($r->uri(), 'first-lines')));
        $this->assertGreaterThan(15, $fixed->count());
        foreach ($fixed as $r) {
            if ($r->getName() === 'arcade.play' || str_contains($r->uri(), '{')) {
                continue;
            }
            $match = Route::getRoutes()->match(\Illuminate\Http\Request::create('/'.$r->uri().'/', 'GET'));
            $this->assertNotSame('arcade.play', $match->getName(), '/'.$r->uri().'/ is now taken by the arcade');
        }
        // an older game's slug is never served by the new page, and an unbuilt game has no page
        foreach (['banan', 'ek-shobde', 'akshorjal', 'purono', 'aaj', 'board'] as $slug) {
            $this->assertNotSame('arcade.play', Route::getRoutes()->match(\Illuminate\Http\Request::create('/khela/'.$slug.'/', 'GET'))->getName(), $slug);
        }
        $this->get('/khela/elomelo/')->assertNotFound();
        $this->get('/khela/shobdo/')->assertNotFound();
        $this->get('/khela/Not-A-Game/')->assertNotFound();
    }

    public function test_a_game_page_has_its_seo_and_no_membership_talk(): void
    {
        $html = $this->get('/khela/lokkho-songkhya/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.Arcade::find('lokkho-songkhya')['url'].'"', $html);
        $this->assertStringEndsWith('/khela/lokkho-songkhya/', Arcade::find('lokkho-songkhya')['url']);
        $this->assertStringContainsString('"VideoGame"', $html);
        $this->assertStringContainsString('BreadcrumbList', $html);
        $this->assertStringContainsString('FAQPage', $html);
        $this->assertStringContainsString('data-arcade=', $html);
        $this->assertStringContainsString('কীভাবে খেলবেন', $html);
        $this->assertStringNotContainsString('সদস্য', $html, 'nothing about membership while the locks are off');
        $this->assertStringNotContainsString('csrf', strtolower(substr($html, (int) strpos($html, 'data-arcade='), 3000)), 'a guest\'s page carries nothing personal');
        $this->assertFalse(Arcade::locks());
        // signed in: the page can start a scored round
        $this->actingAs($this->player())->get('/khela/lokkho-songkhya/')->assertOk()->assertSee('khela/arcade/start', false);
    }

    public function test_the_score_endpoint_takes_an_honest_score_once(): void
    {
        $u = $this->player();
        $this->postJson('/khela/arcade/start/', ['slug' => 'aam-kuro', 'level' => ''])->assertUnauthorized();
        $this->postJson('/khela/arcade/score/', ['token' => 'x', 'score' => 5])->assertUnauthorized();

        $r = $this->play($u, 'aam-kuro', '', 120, 60)->assertOk();
        $this->assertTrue($r->json('ok'));
        $this->assertSame(120, $r->json('best'));
        $this->assertSame(1, $r->json('rank'));
        $this->assertEmpty($r->json('league'), 'an endless game gives no league points');
        $this->assertSame(120, (int) DB::table('arcade_bests')->where('user_id', $u->id)->where('slug', 'aam-kuro')->value('best'));
        $this->assertSame(0, DB::table('game_scores')->count());
    }

    public function test_the_score_endpoint_refuses_what_cannot_be(): void
    {
        $u = $this->player();
        $other = $this->player();
        // a made-up or altered token
        $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => 'aam-kuro', 'level' => ''])->json('token');
        $this->postJson('/khela/arcade/score/', ['token' => $token.'x', 'score' => 5])->assertStatus(422);
        $this->postJson('/khela/arcade/score/', ['token' => 'abc.def', 'score' => 5])->assertStatus(422);
        // somebody else's token
        Carbon::setTestNow(now()->addSeconds(30));
        $this->actingAs($other)->postJson('/khela/arcade/score/', ['token' => $token, 'score' => 5])->assertStatus(422);
        // used once, then never again
        $this->actingAs($u)->postJson('/khela/arcade/score/', ['token' => $token, 'score' => 5])->assertOk();
        $this->actingAs($u)->postJson('/khela/arcade/score/', ['token' => $token, 'score' => 50])->assertStatus(409);
        // too soon, too much a second, over the ceiling
        $this->assertSame('too-fast', $this->play($u, 'aam-kuro', '', 5, 1)->assertStatus(422)->json('why'));
        $this->assertSame('rate', $this->play($u, 'aam-kuro', '', 5000, 20)->assertStatus(422)->json('why'));
        $this->assertSame('range', $this->play($u, 'aam-kuro', '', 99999999, 7000)->assertStatus(422)->json('why'));
        // a level the game does not have; a game that is not built; an older game
        $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => 'aam-kuro', 'level' => 'kothin'])->assertStatus(422);
        $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => 'elomelo', 'level' => ''])->assertStatus(422);
        $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => 'shobdo', 'level' => ''])->assertStatus(422);
        // an old token
        $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => 'aam-kuro', 'level' => ''])->json('token');
        Carbon::setTestNow(now()->addSeconds(ArcadeScores::TOKEN_SECONDS + 5));
        $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => 5])->assertStatus(422);
        $this->assertSame(5, (int) DB::table('arcade_bests')->where('user_id', $u->id)->value('best'), 'only the honest score was kept');
        // a player kept off the boards is told nothing is saved
        $blocked = $this->player(['game_blocked_at' => now()]);
        $this->play($blocked, 'aam-kuro', '', 20, 60)->assertStatus(422);
        $this->assertSame(0, DB::table('arcade_scores')->where('user_id', $blocked->id)->count());
    }

    public function test_the_score_endpoint_is_throttled(): void
    {
        $u = $this->player();
        $last = null;
        for ($i = 0; $i < 42; $i++) {
            $last = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => 'aam-kuro', 'level' => '']);
        }
        $last->assertStatus(429);
    }

    public function test_a_daily_game_feeds_the_league_once_a_day_and_the_day_stays_at_300(): void
    {
        $u = $this->player();
        $r = $this->play($u, 'lokkho-songkhya', 'kothin', 100, 60, ['quality' => 1])->assertOk();
        $this->assertSame(50, $r->json('league'));
        $this->assertSame(50, (int) DB::table('game_scores')->where('user_id', $u->id)->where('game', 'lokkho-songkhya.k')->value('points'));
        // the same level again today: the first result stands
        $again = $this->play($u, 'lokkho-songkhya', 'kothin', 40, 60, ['quality' => .4])->assertOk();
        $this->assertFalse($again->json('saved'));
        $this->assertSame(1, DB::table('game_scores')->where('user_id', $u->id)->count());
        $this->play($u, 'lokkho-songkhya', 'sohoj', 100, 60, ['quality' => 1])->assertOk();
        $this->play($u, 'lokkho-songkhya', 'majhari', 100, 60, ['quality' => 1])->assertOk();
        $day = ArcadeScores::day();
        // one game is worth 100 a day at most, like every older game
        $this->assertSame(100, GameScores::today($u, $day)['total']);
        foreach (['word', 'riddle', 'cross', 'probad'] as $key) {
            DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => $key, 'day' => $day, 'points' => 100, 'seconds' => 60, 'created_at' => now()]);
        }
        Cache::flush();
        $this->assertSame(300, GameScores::today($u, $day)['total'], 'best three games, 300 a day, as before');
    }

    public function test_boards_show_only_players_who_may_be_shown(): void
    {
        $seen = $this->player(['name' => 'দেখা খেলোয়াড়']);
        $hidden = $this->player(['name' => 'লুকোনো খেলোয়াড়', 'board_hidden' => true]);
        $this->play($seen, 'aam-kuro', '', 80, 60)->assertOk();
        $this->play($hidden, 'aam-kuro', '', 200, 60)->assertOk();
        Cache::flush();
        $board = ArcadeScores::board(Arcade::find('aam-kuro'));
        $this->assertSame(['দেখা খেলোয়াড়'], array_column($board['rows'], 'name'));
        auth()->logout();
        $html = $this->get('/khela/aam-kuro/')->assertOk()->getContent();
        $this->assertStringContainsString('দেখা খেলোয়াড়', $html);
        $this->assertStringNotContainsString('লুকোনো খেলোয়াড়', $html);
        // PLAN 2 (A): an older game has its own weekly board too, from its own scores
        DB::table('game_scores')->insert(['user_id' => $seen->id, 'game' => 'word', 'day' => ArcadeScores::day(), 'points' => 90, 'seconds' => 70, 'created_at' => now()]);
        Cache::flush();
        $classic = ArcadeScores::board(Arcade::find('shobdo'));
        $this->assertSame(['দেখা খেলোয়াড়'], array_column($classic['rows'], 'name'));
    }

    public function test_target_number_puzzles_are_always_solvable(): void
    {
        foreach (array_keys(TargetNumber::LEVELS) as $level) {
            $seen = [];
            for ($seed = 1; $seed <= 200; $seed++) {
                [$p, $sig] = TargetNumber::make($seed, $level);
                $steps = TargetNumber::solve($p['numbers'], $p['target'], $p['ops']);
                $this->assertNotNull($steps, $level.' seed '.$seed.' has no solution');
                $this->assertTrue(TargetNumber::check($p['numbers'], $p['target'], $steps), $level.' seed '.$seed);
                $this->assertNotContains($p['target'], $p['numbers'], $level.' seed '.$seed.': the target is lying on the table');
                $seen[$sig] = true;
            }
            $this->assertGreaterThan(150, count($seen), $level.': the puzzles repeat too much');
        }
        $this->assertSame(TargetNumber::make(77, 'majhari'), TargetNumber::make(77, 'majhari'), 'a seed always gives the same puzzle');
        $this->assertNull(TargetNumber::apply(3, 5, '/'));
        $this->assertSame(2, TargetNumber::apply(5, 3, '-'));
        $this->assertNull(TargetNumber::apply(3, 5, '-'), 'never a negative number');
        $this->assertFalse(TargetNumber::check([1, 2, 3], 7, [[1, '+', 9, 10]]), 'a number that is not on the table cannot be used');
    }

    public function test_fan_words_are_real_words_from_the_sites_list(): void
    {
        $dict = FanWords::dictionary('2026-12-28');
        foreach (array_keys(FanWords::LEVELS) as $level) {
            $day = FanWords::day('2026-12-28', $level);
            $words = json_decode(base64_decode($day['words']), true);
            $this->assertGreaterThanOrEqual(4, count($words), $level);
            foreach ($words as $tiles) {
                $this->assertArrayHasKey(implode('', $tiles), $dict, $level.': not a word of the site\'s list');
                $this->assertSame([], array_diff($tiles, array_merge($day['tiles'], array_filter([$day['centre'] ?? null]))), $level.': a word needs a letter the fan does not have');
            }
            $this->assertSame($day, FanWords::day('2026-12-28', $level), 'the day\'s fan is the same for everyone');
        }
    }

    public function test_dealing_does_not_repeat_within_180_days(): void
    {
        $pool = array_map(fn ($i) => 'শব্দ'.$i, range(1, 400));
        $seen = [];
        $day = Carbon::parse('2026-12-28');
        for ($i = 0; $i < 180; $i++) {
            $d = $day->copy()->addDays($i)->toDateString();
            $got = ArcadeDeal::daily($i % 2 ? 'elomelo' : 'shobdo-chhok', 'sohoj', $d, 'word', $pool, 2);
            $this->assertCount(2, $got);
            foreach ($got as $item) {
                $this->assertArrayNotHasKey($item, $seen, 'the same word came back within 180 days, in another game: '.$item.' on '.$d);
                $seen[$item] = $d;
            }
            if ($i < 3) {
                $this->assertSame($got, ArcadeDeal::daily($i % 2 ? 'elomelo' : 'shobdo-chhok', 'sohoj', $d, 'word', $pool, 2), 'a day\'s deal never changes');
            }
        }
        // a generated puzzle: the same day gives the same puzzle; a signature never comes back within a year
        $make = fn (int $seed) => [['n' => $seed % 3], 'sig-'.($seed % 3)];
        $a = ArcadeDeal::puzzle('chinho-boshao', 'sohoj', '2026-12-28', $make);
        $this->assertSame($a, ArcadeDeal::puzzle('chinho-boshao', 'sohoj', '2026-12-28', $make));
        $b = ArcadeDeal::puzzle('chinho-boshao', 'sohoj', '2026-12-29', $make);
        $c = ArcadeDeal::puzzle('chinho-boshao', 'sohoj', '2026-12-30', $make);
        $this->assertCount(3, array_unique([$a['n'], $b['n'], $c['n']]));
    }

    public function test_the_hub_counts_only_ready_games_and_keeps_the_older_games_on_top(): void
    {
        $ready = count(Arcade::ready());
        $this->assertLessThan(Arcade::PLANNED, $ready);
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertStringContainsString('<h1><span>খেলাঘর</span></h1>', $html);
        $this->assertStringContainsString(\App\Support\Bn::num((string) $ready).'টি খেলা', $html);
        $this->assertStringNotContainsString('১০০টি খেলা', $html, 'the hub never counts the planned games');
        $this->assertStringNotContainsString('/khela/elomelo/', $html, 'an unbuilt game has no tile');
        // PLAN 4 (2): their games first, under their own names, before anything new
        $first = strpos($html, 'id="ajker-khela"');
        foreach (['শব্দ-খেলা', 'ধাঁধা', 'শব্দজব্দ', 'প্রবাদ পূরণ'] as $name) {
            $at = strpos($html, $name, $first);
            $this->assertNotFalse($at, $name);
            $this->assertLessThan(strpos($html, 'data-arc-daily'), $at, $name.' comes before the new daily games');
        }
        $this->assertLessThan(strpos($html, 'data-arc-hub'), strpos($html, 'data-arc-daily'));
        $this->assertStringContainsString('data-arc-yours', $html);
        $this->assertStringContainsString('/khela/lokkho-songkhya/', $html);
        $this->assertStringNotContainsString('সদস্য', strip_tags(substr($html, (int) strpos($html, 'data-arc-hub'), 20000)));
        // a guest's page reads little from the database (PLAN 5, 4)
        foreach (['/khela/lokkho-songkhya/' => 'game page', '/khela/aaj/' => 'hub'] as $path => $what) {
            $this->get($path)->assertOk();          // the day's first view deals the puzzle (the scheduler does it at night); then it is kept
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($path)->assertOk();
            $log = DB::getQueryLog();
            DB::disableQueryLog();
            file_put_contents('/tmp/claude-0/s/707051725716/scratchpad/arcade/q-'.$what.'.txt', implode("\n", array_column($log, 'query')));
            $this->assertLessThanOrEqual(8, count($log), 'a guest\'s '.$what.' ran '.count($log).' queries');
        }
    }

    public function test_the_hub_still_works_with_no_new_game_at_all(): void
    {
        config(['arcade.none' => true]);
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertStringContainsString('শব্দ-খেলা', $html);
    }

    public function test_the_menus_keep_every_older_entry_and_gain_one(): void
    {
        $play = collect(\App\Support\DoorsMenu::groups('play'))->flatMap(fn ($g) => $g[1]);
        $names = $play->pluck(0)->all();
        foreach (['আজকের খেলা', 'শব্দের খেলা', 'ধাঁধা', 'শব্দজব্দ', 'প্রবাদ পূরণ', 'সেরাদের তালিকা'] as $old) {
            $this->assertContains($old, $names, 'the খেলুন door lost "'.$old.'"');
        }
        $this->assertContains('খেলাঘর: সব খেলা', $names);
        // the strip on the older games' pages: the same games in the same order, one new first item
        $html = $this->get('/khela/board/')->assertOk()->getContent();
        $strip = substr($html, (int) strpos($html, 'aria-label="সব খেলা"'), 4000);
        $this->assertLessThan(strpos($strip, 'শব্দ-খেলা'), strpos($strip, 'খেলাঘর'));
        $this->assertLessThan(strpos($strip, 'ধাঁধা'), strpos($strip, 'শব্দ-খেলা'));
        $this->get('/khela/')->assertOk()->assertSee('আজকের খেলা')->assertSee('খেলাঘর');
    }

    public function test_the_welcome_strip_shows_for_fourteen_days_only(): void
    {
        config(['arcade.opened' => '2026-12-26']);
        $this->get('/khela/aaj/')->assertOk()->assertSee('data-arc-welcome', false)->assertSee('আপনার পয়েন্ট, ধারা আর খেতাব যেমন ছিল তেমনই আছে')->assertSee('data-arc-where', false);
        $this->get('/khela/')->assertOk()->assertSee('data-arc-welcome', false);
        Carbon::setTestNow(Carbon::parse('2027-01-09 10:00:00', 'Asia/Kolkata'));   // day 15
        $this->get('/khela/aaj/')->assertOk()->assertDontSee('data-arc-welcome', false)->assertSee('data-arc-where', false);
        Carbon::setTestNow(Carbon::parse('2027-01-26 10:00:00', 'Asia/Kolkata'));   // day 32
        $this->get('/khela/aaj/')->assertOk()->assertDontSee('data-arc-where', false);
        config(['arcade.opened' => '']);
        $this->get('/khela/aaj/')->assertOk()->assertDontSee('data-arc-welcome', false);
    }

    /** PLAN 4 (9): a player's streak, today's marks and points are the same after the release as before it. */
    public function test_a_streak_survives_the_switch(): void
    {
        $u = $this->player();
        $today = ArcadeScores::day();
        $yesterday = Carbon::parse($today)->subDay()->toDateString();
        foreach ([[$yesterday, 'word', 80], [$yesterday, 'riddle', 100], [$today, 'word', 100], [$today, 'cross', 60]] as [$day, $game, $points]) {
            DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => $game, 'day' => $day, 'points' => $points, 'seconds' => 90, 'created_at' => now()]);
        }
        $this->assertSame(2, GameScores::streak($u)['now']);
        $this->assertSame(160, GameScores::today($u, $today)['total']);
        $this->assertSame(180, GameScores::today($u, $yesterday)['total']);
        $this->assertEqualsCanonicalizing(['word', 'cross'], array_keys(GameScores::today($u, $today)['games']));
        // the hub shows the same marks, and the player's own games row knows what they play
        $html = $this->actingAs($u)->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertStringContainsString('১৬০', $html);
        $yours = ArcadeScores::yours($u);
        $this->assertSame(2, $yours['played']['word']);
        $this->assertArrayHasKey('word', $yours['games']);
        // a new game played on top changes nothing they had: the streak goes on, the older points stand
        $this->play($u, 'lokkho-songkhya', 'kothin', 100, 60, ['quality' => 1])->assertOk();
        Cache::flush();
        $this->assertSame(2, GameScores::streak($u)['now']);
        $this->assertSame(210, GameScores::today($u, $today)['total']);
        // a guest's marks live in their browser under the older games' own keys; the new shell reads them and writes only its own
        $shell = file_get_contents(resource_path('js/arcade/shell.js'));
        $this->assertStringContainsString("'hp-khela'", $shell);
        $this->assertDoesNotMatchRegularExpression("/setItem\\('hp-(khela|jobdo|probad|jal)'/", $shell.file_get_contents(resource_path('views/arcade/welcome.blade.php')).file_get_contents(resource_path('views/game-hub.blade.php')));
    }

    public function test_the_sitemap_and_llms_list_only_games_that_can_be_played(): void
    {
        $llms = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertStringContainsString('/khela/lokkho-songkhya/', $llms);
        $this->assertStringNotContainsString('/khela/elomelo/', $llms);
        $urls = array_column(array_values(Arcade::playable()), 'url');
        $this->assertNotEmpty($urls);
        foreach ($urls as $url) {
            $this->assertStringEndsWith('/', $url);
        }
        $found = false;
        foreach (['/sitemap-sections.xml'] as $path) {
            $r = $this->get($path);
            if ($r->getStatusCode() === 200 && str_contains($r->getContent(), '/khela/aam-kuro/')) {
                $found = ! str_contains($r->getContent(), '/khela/elomelo/');
                break;
            }
        }
        $this->assertTrue($found, 'the sitemap lists the ready games and only those');
    }

    public function test_ads_and_reminders_are_off_until_the_owner_says(): void
    {
        $g = Arcade::find('aam-kuro');
        $this->assertFalse(Ads::free(), 'no ad-free plan exists yet');
        $this->assertFalse(Ads::arcadeBreaks($g));
        $this->assertFalse(Ads::arcadeRewards($g));
        $this->assertFalse(config('arcade.locks'));
        $this->assertArrayHasKey('arcade_daily', Handover::NOTES);
        $this->assertFalse(Handover::sends('arcade_daily'), 'the reminder is off until the owner turns it on');
        $this->assertSame(0, ArcadeReminders::daily());
        $this->assertNull(\App\Models\Setting::get('arcade.daily_sent_on'), 'while it is off, nothing at all happens');
    }

    /** PLAN 5 (1): the arcade costs the rest of the site nothing: its code and styles are in files of their own. */
    public function test_the_arcade_adds_nothing_to_the_sites_own_css_and_js(): void
    {
        $this->assertStringNotContainsString('arcade', file_get_contents(resource_path('css/app.css')));
        $this->assertStringNotContainsString('arcade', file_get_contents(resource_path('js/app.js')));
        $this->assertStringContainsString("'resources/css/arcade.css'", file_get_contents(base_path('vite.config.js')));
        $this->get('/')->assertOk()->assertDontSee('arcade/shell', false)->assertDontSee('hp-arc-', false);
        $manifest = public_path('build/manifest.json');
        if (! is_file($manifest)) {
            $this->markTestSkipped('no build to measure');
        }
        $files = json_decode(file_get_contents($manifest), true);
        // the build before the arcade (2026-12-25): app.css 44.28 KB, app.js 21.59 KB gzipped. The arcade may add 6 KB of CSS, no JS.
        $gz = fn (string $src) => strlen(gzencode(file_get_contents(public_path('build/'.$files[$src]['file'])), 6));
        $this->assertLessThanOrEqual((44.28 + 6) * 1024, $gz('resources/css/app.css'));
        $this->assertLessThanOrEqual((21.59 + 0.5) * 1024, $gz('resources/js/app.js'));
        $this->assertLessThanOrEqual(20 * 1024, $gz('resources/js/arcade/shell.js'));
        $this->assertLessThanOrEqual(20 * 1024, $gz('resources/css/arcade.css'));
    }
}
