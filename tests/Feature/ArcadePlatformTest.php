<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Arcade;
use App\Support\ArcadeDaily;
use App\Support\ArcadeDeal;
use App\Support\ArcadeReminders;
use App\Support\DeskInbox;
use App\Support\Handover;
use App\Support\PageSearch;
use App\Support\WordReports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * D495: the খেলাঘর's platform pieces: the games home with a few games and with all hundred, what changes each day
 * (the special, three tasks, the stamp card, the mix), search, the report control, the desk line, the weekly letter.
 */
class ArcadePlatformTest extends TestCase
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

    /** Every planned game ready (a fixture); $short: these also offer a short round for the mix. */
    private function allReady(array $with = []): void
    {
        Arcade::$detailUsing = fn (string $slug, array $real) => Arcade::fakeDetail($slug, $real) + $with;
        Arcade::flush();
        Cache::flush();
    }

    private function player(array $with = []): User
    {
        return User::factory()->create($with + ['email_verified_at' => now()]);
    }

    // ---- the games home ----------------------------------------------------------------------------------------

    public function test_the_hub_with_all_hundred_ready_has_shelves_filters_search_and_stays_light(): void
    {
        $this->allReady();
        $this->assertCount(Arcade::PLANNED, Arcade::ready());
        $this->get('/khela/aaj/')->assertOk();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $log = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(8, count($log), 'a guest\'s hub with 100 games ran '.count($log).' queries');
        $this->assertStringContainsString('সব খেলা <small>১০০টি</small>', $html);
        // every game once in the compact grid, with what the chips and the search box filter by
        $this->assertSame(100, preg_match_all('/data-arc-mini="[a-z]/', $html));
        foreach (Arcade::ready() as $g) {
            $this->assertStringContainsString('data-arc-mini="'.$g['slug'].'"', $html);
        }
        $this->assertStringContainsString('data-q="', $html);
        $this->assertStringContainsString('id="hp-arc-q"', $html);
        // filters: the kind, the level, the language, and a chip for each shelf
        foreach (['rhythm:daily', 'rhythm:endless', 'rhythm:versus', 'level:sohoj', 'level:majhari', 'level:kothin', 'lang:bn', 'lang:en'] as $filter) {
            $this->assertStringContainsString('data-filter="'.$filter.'"', $html, $filter);
        }
        foreach (array_keys(Arcade::GROUPS) as $group) {
            $this->assertStringContainsString('data-filter="group:'.$group.'"', $html);
            $this->assertStringContainsString('id="tak-'.$group.'"', $html);
        }
        // D506: the games the খেলাঘর opened with do not wear "নতুন" (every card did); a game added later does, see the next test
        $this->assertStringNotContainsString('class="hp-arc-new"', $html);
        $this->assertStringNotContainsString('<h2>নতুন <small>', $html);
        // a shelf never draws more than twelve cards: the page stays small however many games there are
        $this->assertLessThanOrEqual(12 * (count(Arcade::GROUPS) + 2) + 6 + 10 + 3, substr_count($html, 'data-arc-card="'));
        $this->assertLessThan(430_000, strlen($html), 'the hub with all 100 games is '.strlen($html).' bytes');
        $this->assertStringContainsString('is-lazy', $html);
        // only six of the new daily games sit with "today's games"; the rest are one tap away
        $this->assertStringContainsString('data-arc-show="rhythm:daily"', $html);
        // nothing about membership, and no popular shelf without real counts
        $this->assertStringNotContainsString('data-arc-popular', $html);
        $this->assertStringNotContainsString('সদস্য', strip_tags(substr($html, (int) strpos($html, 'data-arc-hub'), 60000)));
    }

    public function test_new_is_said_only_of_a_game_added_after_the_opening_and_for_thirty_days(): void
    {
        // the opening day is 2026-12-26; today is 2027-01-13
        $opened = Arcade::find('aam-kuro');
        $this->assertSame('2026-12-25', $opened['since']);
        $this->assertFalse(Arcade::isNew($opened), 'a game the খেলাঘর opened with is not "new"');
        $this->assertFalse(Arcade::isNew(['since' => '2026-12-26'] + $opened), 'the opening day itself');
        $this->assertTrue(Arcade::isNew(['since' => '2027-01-05'] + $opened), 'added after the opening');
        $this->assertFalse(Arcade::isNew(['since' => '2027-01-14'] + $opened), 'not before its day');
        $this->assertFalse(Arcade::isNew(['since' => '2027-01-05'] + $opened, '2027-02-04'), 'thirty days, then no more');
        $this->assertTrue(Arcade::isNew(['since' => '2027-01-05'] + $opened, '2027-02-03'));
        $this->assertFalse(Arcade::isNew(['since' => null] + $opened));
        // on the page: one game added later wears it and has its shelf; the others do not
        Arcade::$detailUsing = fn (string $slug, array $real) => $slug === 'dosh-melao' ? ['since' => '2027-01-05'] + $real : $real;
        Arcade::flush();
        Cache::flush();
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertStringContainsString('<h2>নতুন <small>১টি</small></h2>', $html);
        $cards = substr_count($html, 'data-arc-card="dosh-melao"');
        $this->assertGreaterThanOrEqual(2, $cards);
        $this->assertSame($cards, substr_count($html, '<span class="hp-arc-new">নতুন</span>'));
        // the page's script takes the word off a game this browser has played, and keeps six a shelf at most
        $this->assertStringContainsString("var tag = c.querySelector('.hp-arc-new'); if (tag && (Object.keys(s).length", $html);
        $this->assertStringContainsString("[].slice.call(sh.querySelectorAll('.hp-arc-new'), 6).forEach(function (t) { t.remove(); });", $html);
    }

    public function test_the_hub_with_a_few_games_draws_no_empty_shelf_and_popular_only_from_real_counts(): void
    {
        $ready = Arcade::ready();
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertSame(count($ready), preg_match_all('/data-arc-mini="[a-z]/', $html));
        $planned = collect(Arcade::all())->first(fn ($g) => ! $g['ready']);
        $this->assertStringNotContainsString('data-arc-mini="'.$planned['slug'].'"', $html);
        foreach (array_keys(Arcade::GROUPS) as $group) {
            $has = (bool) array_filter($ready, fn ($g) => $g['group'] === $group);
            $this->assertSame($has, str_contains($html, 'id="tak-'.$group.'"'), $group);
            $this->assertSame($has, str_contains($html, 'data-filter="group:'.$group.'"'), $group);
        }
        $this->assertStringNotContainsString('data-arc-popular', $html);
        $this->assertSame(ArcadeDaily::mix() !== null, str_contains($html, 'data-arc-mix'), 'the mix shows only when five ready games offer a short round');
        // real counts: three games started by enough people this week
        $slugs = array_slice(array_keys(Arcade::playable()), 0, 3);
        foreach ($slugs as $i => $slug) {
            DB::table('arcade_plays')->insert(['slug' => $slug, 'day' => '2027-01-12', 'event' => 'start', 'n' => Arcade::TELL_FROM + $i]);
        }
        Cache::flush();
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        if (count($slugs) === 3) {
            $this->assertStringContainsString('data-arc-popular', $html);
        }
    }

    // ---- what changes each day ----------------------------------------------------------------------------------

    public function test_the_days_special_turns_through_the_ready_games_and_doubles_its_stars(): void
    {
        $this->allReady();
        $seen = [];
        for ($d = 0; $d < 80; $d++) {
            $g = ArcadeDaily::special(Carbon::parse('2027-01-01')->addDays($d)->toDateString());
            $this->assertTrue($g['ready']);
            $this->assertFalse($g['kids'], 'never a children\'s game');
            $this->assertNotSame('versus', $g['kind']);
            $seen[$g['slug']] = true;
        }
        $pool = array_filter(Arcade::playable(), fn ($g) => ! $g['kids'] && $g['kind'] !== 'versus');
        $this->assertCount(min(80, count($pool)), $seen, 'no game comes back before every other had its day');
        $this->assertSame(ArcadeDaily::special('2027-01-13'), ArcadeDaily::special('2027-01-13'));

        $special = ArcadeDaily::special('2027-01-13');
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertStringContainsString('data-arc-special="'.$special['slug'].'"', $html);
        $this->assertStringContainsString('আজকের বিশেষ · আজ তারা দ্বিগুণ', $html);
        $config = fn (string $slug) => json_decode(html_entity_decode((string) preg_replace('/^.*data-arcade="([^"]+)".*$/s', '$1', $this->get('/khela/'.$slug.'/')->assertOk()->getContent())), true);
        $this->assertTrue($config($special['slug'])['special']);
        $other = collect($pool)->first(fn ($g) => $g['slug'] !== $special['slug']);
        $this->assertFalse($config($other['slug'])['special']);
        $this->assertStringContainsString('cfg.special && starGain', (string) file_get_contents(resource_path('js/arcade/shell.js')));
    }

    public function test_the_three_tasks_are_only_from_ready_games_and_never_a_childrens_game(): void
    {
        // with the games ready today
        $ready = Arcade::ready();
        $tasks = ArcadeDaily::tasks('2027-01-13');
        if (count(Arcade::playable()) < 3) {
            $this->assertSame([], $tasks);
        }
        foreach ($tasks as $task) {
            if (str_starts_with($task['key'], 'shelf:')) {
                $group = substr($task['key'], 6);
                $this->assertNotSame('kids', $group);
                $this->assertNotEmpty(array_filter($ready, fn ($g) => $g['group'] === $group && ! $g['classic']), 'a task names a shelf with a game on it');
            }
        }
        // with all hundred ready: three tasks a day for a year, never the children's shelf, never a children's game in the facts
        $this->allReady();
        $kinds = [];
        for ($d = 0; $d < 365; $d++) {
            $day = Carbon::parse('2027-01-01')->addDays($d)->toDateString();
            $tasks = ArcadeDaily::tasks($day);
            $this->assertCount(3, $tasks);
            $this->assertCount(3, array_unique(array_column($tasks, 'key')));
            foreach ($tasks as $task) {
                $this->assertNotSame('shelf:kids', $task['key']);
                $this->assertMatchesRegularExpression('/^(shelf:[a-z]+|special|daily|three|new)$/', $task['key']);
                $this->assertStringNotContainsString('বন্ধু', $task['text'], 'never an invitation');
                $kinds[strtok($task['key'], ':')] = true;
            }
        }
        $this->assertCount(5, $kinds, 'the tasks vary');
        $facts = ArcadeDaily::facts(null, '2027-01-13');
        foreach (Arcade::ready() as $g) {
            $this->assertSame(! $g['kids'], isset($facts['games'][$g['slug']]), $g['slug']);
        }
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'data-arc-task="'));
        $this->assertStringContainsString('ছাপের খাতা', $html);
        // a children's game page gets no special, no report, no reminder of any kind
        $kid = collect(Arcade::ready())->first(fn ($g) => $g['kids']);
        $page = $this->get($kid['url'])->assertOk()->getContent();
        $cfg = json_decode(html_entity_decode((string) preg_replace('/^.*data-arcade="([^"]+)".*$/s', '$1', $page)), true);
        $this->assertFalse($cfg['special']);
        $this->assertNull($cfg['report']);
        $this->assertNull($cfg['place']);
        $this->assertStringContainsString('if (!cfg.kids) {', (string) file_get_contents(resource_path('js/arcade/shell.js')), 'a children\'s game is not written in the day\'s log');
    }

    public function test_a_stamp_is_one_a_day_for_a_signed_in_player_and_the_card_is_the_months(): void
    {
        $this->allReady();
        $u = $this->player();
        $this->postJson('/khela/arcade/stamp/')->assertUnauthorized();
        $this->actingAs($u)->postJson('/khela/arcade/stamp/')->assertOk()->assertJson(['ok' => true, 'stamps' => [13]]);
        $this->actingAs($u)->postJson('/khela/arcade/stamp/')->assertOk();
        $this->assertSame(1, DB::table('arcade_stamps')->count());
        DB::table('arcade_stamps')->insert(['user_id' => $u->id, 'day' => '2026-12-30', 'created_at' => now()]);   // last month's card is over
        $this->assertSame(['count' => 1, 'days' => [13], 'today' => true, 'of' => 31], ArcadeDaily::stamps($u));
        // what the account finished today reaches the page, so the tasks tick on any device
        DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => 'riddle2', 'day' => '2027-01-13', 'points' => 60, 'seconds' => 30, 'created_at' => now()]);
        $this->assertSame(['dhadha'], ArcadeDaily::facts($u)['done']);
        $this->actingAs($u)->get('/khela/aaj/')->assertOk()->assertSee('data-stamped="1"', false);
    }

    public function test_the_mix_is_hidden_until_five_games_offer_a_short_round_and_has_its_own_weekly_board(): void
    {
        $this->allReady(['short' => false]);
        $this->assertNull(ArcadeDaily::mix(), 'no game offers a short round');
        $this->get('/khela/'.ArcadeDaily::MIX.'/')->assertNotFound();
        $this->get('/khela/aaj/')->assertOk()->assertDontSee('data-arc-mix', false);
        // a game offers one by exporting short() in its file: found by reading the file, never by guessing
        // (D496: in whatever way the file writes it, "short(stage, ctx) {", "short: play(8)" or a bare "short"; a detail file may still say 'short' => false)
        $real = array_filter(Arcade::playable(), fn ($g) => is_file(Arcade::scriptPath($g['slug'])) && ArcadeDaily::exportsShort((string) file_get_contents(Arcade::scriptPath($g['slug'])))
            && ((require Arcade::detailPath($g['slug']))['short'] ?? true) !== false);
        Arcade::$detailUsing = null;
        Arcade::flush();
        Cache::flush();
        foreach (Arcade::playable() as $g) {
            $this->assertSame(isset($real[$g['slug']]) && ! $g['kids'] && $g['kind'] !== 'versus', ArcadeDaily::hasShort($g), $g['slug']);
        }
        $this->assertSame(count(array_filter(Arcade::playable(), fn ($g) => ArcadeDaily::hasShort($g))) >= 5, ArcadeDaily::mix() !== null);
        $this->assertNull(Arcade::find(ArcadeDaily::MIX), 'the mix is not one of the hundred tiles');

        $this->allReady(['short' => true]);
        $five = ArcadeDaily::mix('2027-01-13');
        $this->assertCount(5, $five);
        $this->assertCount(5, array_unique(array_column($five, 'slug')));
        $this->assertCount(5, array_unique(array_column($five, 'group')), 'from five different shelves');
        foreach ($five as $g) {
            $this->assertFalse($g['kids']);
            $this->assertNotSame('versus', $g['kind']);
            $this->assertFalse($g['classic']);
        }
        $this->assertSame(array_column($five, 'slug'), array_column(ArcadeDaily::mix('2027-01-13'), 'slug'), 'the same five for everyone');
        $this->assertNotSame(array_column($five, 'slug'), array_column(ArcadeDaily::mix('2027-01-14'), 'slug'));
        $this->get('/khela/aaj/')->assertOk()->assertSee('data-arc-mix', false)->assertSee('পাঁচমিশালি');
        $page = $this->get('/khela/'.ArcadeDaily::MIX.'/')->assertOk()->assertSee('পাঁচমিশালি')->getContent();
        $cfg = json_decode(html_entity_decode((string) preg_replace('/^.*data-arcade="([^"]+)".*$/s', '$1', $page)), true);
        $this->assertSame(array_column($five, 'slug'), array_column($cfg['mix'], 'slug'));
        $this->assertSame('daily', $cfg['kind']);
        $this->assertSame([0], array_values($cfg['league']), 'the mix never feeds the league');

        // a signed-in player's result goes on the mix's own weekly board, once a day, and gives no league points
        $u = $this->player(['name' => 'রিনা']);
        $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => ArcadeDaily::MIX, 'level' => ''])->assertOk()->json('token');
        Carbon::setTestNow(now()->addSeconds(200));
        $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => 380, 'won' => true])->assertOk()->assertJson(['ok' => true, 'rank' => 1, 'league' => 0]);
        $this->assertSame(380, (int) DB::table('arcade_scores')->where('slug', ArcadeDaily::MIX)->value('score'));
        $this->assertSame(0, DB::table('game_scores')->count());
        $this->actingAs($u)->get('/khela/'.ArcadeDaily::MIX.'/')->assertOk()->assertSee('রিনা')->assertSee('৩৮০ পয়েন্ট');
        // more than five rounds can give is refused
        $token = $this->postJson('/khela/arcade/start/', ['slug' => ArcadeDaily::MIX, 'level' => ''])->json('token');
        Carbon::setTestNow(now()->addSeconds(200));
        $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => 501, 'won' => true])->assertStatus(422);
    }

    /** D510: a refused score is said on the sheet: a round left open too long in its own words, any other refusal in one neutral line. */
    public function test_a_refused_score_is_said_on_the_result_sheet(): void
    {
        Carbon::setTestNow('2026-12-26 10:00:00');
        $u = $this->player(['name' => 'রিনা']);
        $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => ArcadeDaily::MIX, 'level' => ''])->assertOk()->json('token');
        Carbon::setTestNow(now()->addSeconds(\App\Support\ArcadeScores::TOKEN_SECONDS + 1));
        $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => 300, 'won' => true])->assertStatus(422)->assertJson(['message' => 'expired']);
        $this->assertSame(0, DB::table('arcade_scores')->count());

        $shell = file_get_contents(resource_path('js/arcade/shell.js'));
        $this->assertStringContainsString("j.message === 'expired'", $shell);
        $this->assertStringContainsString('এই খেলাটা অনেকক্ষণ খোলা ছিল, তাই পয়েন্ট ধরা হয়নি। আর একবার খেলুন।', $shell);
        $this->assertStringContainsString('এই পয়েন্ট তালিকায় ধরা হয়নি।', $shell);
        $this->assertStringNotContainsString('(j.http === 422 || j.http === 409)) rankBox?.remove()', $shell, 'a refusal is never a silent sheet');
    }

    // ---- search, help, the welcome strip -------------------------------------------------------------------------

    public function test_site_search_finds_every_ready_game_by_both_names_and_no_planned_one(): void
    {
        foreach (Arcade::playable() as $g) {
            foreach ([$g['bn'], $g['en']] as $name) {
                $found = array_column(PageSearch::find($name, 20), 'url');
                $this->assertContains($g['url'], $found, $name);
            }
        }
        $planned = collect(Arcade::all())->first(fn ($g) => ! $g['ready']);
        $this->assertNotContains($planned['url'], array_column(PageSearch::find($planned['bn'], 20), 'url'));
        $this->assertContains(\App\Support\Url::to('/khela/board'), array_column(PageSearch::find('সেরাদের মঞ্চ', 20), 'url'));
        $g = Arcade::find('aam-kuro');
        $this->get('/search/?q='.urlencode($g['bn']))->assertOk()->assertSee($g['url'], false);
        $this->get('/search/?q='.urlencode($g['en']))->assertOk()->assertSee($g['url'], false);

        // with all hundred ready, every one is found by either name
        $this->allReady();
        PageSearch::forget();
        foreach (Arcade::playable() as $g) {
            $this->assertContains($g['url'], array_column(PageSearch::find($g['bn'], 30), 'url'), $g['bn']);
            $this->assertContains($g['url'], array_column(PageSearch::find($g['en'], 30), 'url'), $g['en']);
        }
    }

    public function test_the_help_page_counts_only_games_that_can_be_played(): void
    {
        $n = count(Arcade::playable());
        $this->get('/hatpakhay-ki-ache/')->assertOk()->assertSee('data-help-arcade', false)->assertSee('আরও '.\App\Support\Bn::num((string) $n).'টি নতুন খেলা')->assertSee('সেরাদের মঞ্চ');
    }

    public function test_the_welcome_strip_stays_closed_on_the_account(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));
        $u = $this->player();
        $this->postJson('/khela/arcade/welcomed/')->assertUnauthorized();
        $this->actingAs($u)->get('/khela/aaj/')->assertOk()->assertSee('data-arc-welcome', false);
        $this->actingAs($u)->postJson('/khela/arcade/welcomed/')->assertOk();
        $this->assertNotNull($u->fresh()->arcade_welcomed_at);
        $this->actingAs($u->fresh())->get('/khela/aaj/')->assertOk()->assertDontSee('data-arc-welcome ', false);
        $this->actingAs($u->fresh())->getJson('/khela/arcade/place/')->assertOk()->assertJson(['in' => true, 'welcomed' => true]);
    }

    // ---- "your row" for a page from the shared cache ---------------------------------------------------------------

    public function test_your_row_is_one_small_answer_and_tells_nothing_about_anyone_else(): void
    {
        $res = $this->getJson('/khela/arcade/place/?g=aam-kuro')->assertOk()->assertExactJson(['in' => false]);
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $a = $this->player(['name' => 'অমল']);
        $b = $this->player(['name' => 'বিমল']);
        foreach ([[$a, 40], [$b, 90]] as [$u, $score]) {
            DB::table('arcade_scores')->insert(['user_id' => $u->id, 'slug' => 'aam-kuro', 'level' => '', 'day' => '2027-01-12', 'week' => '2027-01-10', 'score' => $score, 'rank_score' => $score,
                'seconds' => 60, 'plays' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        $json = $this->actingAs($a)->getJson('/khela/arcade/place/?g=aam-kuro')->assertOk()->json();
        $this->assertSame(2, $json['place']['rank']);
        $this->assertSame(2, $json['place']['count']);
        $this->assertStringNotContainsString('বিমল', json_encode($json, JSON_UNESCAPED_UNICODE));
        // D506: the player's own name does travel, to its owner only (for the share card on a page from the shared
        // cache), as the boards show it; never on a children's game
        $this->assertSame('অমল', $json['name']);
        $this->assertSame(1, substr_count(json_encode($json, JSON_UNESCAPED_UNICODE), 'অমল'));
        $this->assertArrayNotHasKey('name', $this->getJson('/khela/arcade/place/?g=borno-cheno')->assertOk()->json());
        // a guest's game page carries nothing personal and no token; it names where a returning browser may ask
        $page = $this->app['auth']->forgetGuards() ?? null;
        $html = $this->get('/khela/aam-kuro/')->assertOk()->getContent();
        $cfg = json_decode(html_entity_decode((string) preg_replace('/^.*data-arcade="([^"]+)".*$/s', '$1', $html)), true);
        $this->assertArrayNotHasKey('member', $cfg);
        $this->assertArrayNotHasKey('csrf', $cfg);
        $this->assertStringContainsString('/khela/arcade/place', $cfg['place']);
        // the shell asks only in a browser that was signed in before
        $this->assertStringContainsString('all.in && cfg.place', (string) file_get_contents(resource_path('js/arcade/shell.js')));
    }

    // ---- the report control, the desk line -------------------------------------------------------------------------

    /** D498: a free-entry word game refused a word: the player may send it to the same desk list, as a request. */
    public function test_a_refused_word_can_be_sent_to_the_desk_as_a_request_to_add_it(): void
    {
        $cfg = fn (string $slug): array => json_decode(html_entity_decode((string) preg_replace('/^.*data-arcade="([^"]+)".*$/s', '$1', $this->get('/khela/'.$slug.'/')->assertOk()->getContent())), true);
        foreach (WordReports::ASK_GAMES as $slug) {
            $this->assertNotNull(Arcade::find($slug), $slug);
            $this->assertTrue($cfg($slug)['ask'], $slug);
            $this->assertStringContainsString('ctx.refused(', (string) file_get_contents(Arcade::scriptPath($slug)), $slug.': the game tells the shell which word it refused');
        }
        $this->assertFalse($cfg('banan-dour')['ask'], 'its words are picked, not typed: nothing is refused');
        $this->assertFalse($cfg('lokkho-songkhya')['ask']);
        $shell = (string) file_get_contents(resource_path('js/arcade/shell.js'));
        $this->assertStringContainsString('এই শব্দটা যোগ করতে বলুন', $shell);
        $this->assertStringContainsString('Ask us to add this word', $shell);
        $this->assertStringContainsString("reason: 'add'", (string) file_get_contents(resource_path('js/arcade/report.js')));

        // a guest's request is kept like any report (the same rule as the older control), with the game's name in front
        $this->postJson('/khela/arcade/report/', ['slug' => 'pakha-shobdo', 'word' => 'কবর', 'reason' => 'add'])->assertOk()->assertJson(['ok' => true]);
        $row = DB::table('word_reports')->first();
        $this->assertSame([WordReports::ARCADE, 'শব্দপাখা: কবর', 'add', 'new', null, null], [$row->game, $row->word, $row->reason, $row->status, $row->note, $row->user_id]);
        // the same word from the same sender is one row
        $this->postJson('/khela/arcade/report/', ['slug' => 'pakha-shobdo', 'word' => 'কবর', 'reason' => 'add'])->assertOk();
        $this->assertSame(1, DB::table('word_reports')->count());
        // an English game: one plain word, lower case; a signed-in player's request carries who asked
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->postJson('/khela/arcade/report/', ['slug' => 'five-tries', 'word' => 'CHARM', 'reason' => 'add', 'note' => 'ignored'])->assertOk();
        $row = DB::table('word_reports')->orderByDesc('id')->first();
        $this->assertSame(['পাঁচ চেষ্টা: charm', 'add', null, $user->id], [$row->word, $row->reason, $row->note, $row->user_id]);
        $this->assertContains('throttle:6,1', \Illuminate\Support\Facades\Route::getRoutes()->getByName('arcade.report')->gatherMiddleware());   // six a minute, like every report
        // not a word, the wrong script, a sentence, or a game that takes no typed words: refused
        foreach ([['pakha-shobdo', 'hello'], ['pakha-shobdo', 'দুটো শব্দ'], ['pakha-shobdo', '<b>ক</b>'], ['five-tries', 'কলম'], ['five-tries', 'two words'], ['five-tries', 'x1'],
            ['shobdo-shikol', 'কলম'], ['age-pore', 'কলম'], ['lokkho-songkhya', 'কলম'], ['shobdo', 'কলম']] as [$slug, $word]) {
            Cache::flush();   // the limiter's count: this test asks more often than a player may
            $this->postJson('/khela/arcade/report/', ['slug' => $slug, 'word' => $word, 'reason' => 'add'])->assertStatus(422);
        }
        $this->assertSame(2, DB::table('word_reports')->count());
        // the older games' own report address does not know the reason, and the hourly review leaves these rows alone
        $this->assertArrayNotHasKey('add', WordReports::REASONS);
        $this->assertSame(0, WordReports::review());
        // the desk reads the reason in Bengali, with its English beside it
        $en = json_decode((string) file_get_contents(base_path('lang/en.json')), true);
        $this->assertArrayHasKey(WordReports::ARCADE_REASONS['add'], $en);
    }

    public function test_a_word_or_quiz_game_takes_a_report_for_the_desk_and_nothing_is_changed_by_itself(): void
    {
        $g = Arcade::find('pakha-shobdo');
        $html = $this->get($g['url'])->assertOk()->getContent();
        $cfg = json_decode(html_entity_decode((string) preg_replace('/^.*data-arcade="([^"]+)".*$/s', '$1', $html)), true);
        $this->assertStringContainsString('/khela/arcade/report', $cfg['report']);
        $math = json_decode(html_entity_decode((string) preg_replace('/^.*data-arcade="([^"]+)".*$/s', '$1', $this->get('/khela/lokkho-songkhya/')->getContent())), true);
        $this->assertNull($math['report'], 'a number puzzle has no word to report');

        $this->postJson('/khela/arcade/report/', ['slug' => 'pakha-shobdo', 'word' => ' <b>কলম</b> ', 'reason' => 'spelling', 'note' => 'বানানটা দেখুন'])->assertOk()->assertJson(['ok' => true]);
        $row = DB::table('word_reports')->first();
        $this->assertSame([WordReports::ARCADE, 'শব্দপাখা: কলম', 'spelling', 'new'], [$row->game, $row->word, $row->reason, $row->status]);
        $this->postJson('/khela/arcade/report/', ['slug' => 'lokkho-songkhya', 'word' => 'x', 'reason' => 'spelling'])->assertStatus(422);
        $this->postJson('/khela/arcade/report/', ['slug' => 'shobdo-shikol', 'word' => 'x', 'reason' => 'spelling'])->assertStatus(422);   // held back: no page
        $this->postJson('/khela/arcade/report/', ['slug' => 'shobdo', 'word' => 'x', 'reason' => 'spelling'])->assertStatus(422);    // the older games keep their own
        $this->postJson('/khela/arcade/report/', ['slug' => 'pakha-shobdo', 'word' => 'x', 'reason' => 'nonsense'])->assertStatus(422);
        // the hourly AI review leaves it for a person
        $this->assertSame(0, WordReports::review());
        $this->assertSame('new', DB::table('word_reports')->value('status'));
        $this->assertSame(0, DB::table('word_fixes')->count());
    }

    public function test_the_desk_is_told_when_a_list_has_under_sixty_days_left(): void
    {
        $this->assertSame([], ArcadeDeal::low(), 'today every list lasts');
        $admin = User::factory()->create(['role' => \App\Enums\Role::Admin, 'email_verified_at' => now()]);
        $this->actingAs($admin);
        $this->assertNull(DeskInbox::items()->firstWhere('key', 'arcade_lists'));

        $g = Arcade::find('pakha-shobdo');
        $size = (int) $g['pool']('sohoj');
        $rows = [];
        for ($i = 0; $i < $size - 20; $i++) {
            $rows[] = ['game' => 'pakha-shobdo', 'level' => 'sohoj', 'kind' => 'word', 'hash' => sha1('w'.$i), 'item' => 'w'.$i, 'day' => Carbon::parse('2024-01-01')->addDays($i)->toDateString()];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('arcade_used')->insert($chunk);
        }
        Cache::flush();
        $low = ArcadeDeal::low();
        // twenty words are left, and শব্দপাখা takes two a day ('per_day' => 2 in its file): ten days, not twenty
        $this->assertSame(2, $g['per_day']);
        $this->assertSame([['slug' => 'pakha-shobdo', 'name' => 'শব্দপাখা', 'level' => 'sohoj', 'days' => 10]], $low);
        $item = DeskInbox::items()->firstWhere('key', 'arcade_lists');
        $this->assertNotNull($item);
        $this->assertStringContainsString('খেলাঘর: তালিকা ফুরিয়ে আসছে', $item['title']);
        $this->assertStringContainsString('শব্দপাখা (সহজ): ১০ দিন', $item['sub']);
        $en = json_decode((string) file_get_contents(base_path('lang/en.json')), true);
        foreach (['খেলাঘর: তালিকা ফুরিয়ে আসছে', '৬০ দিনের কম বাকি; নতুন শব্দ বা ধাঁধা যোগ করতে বলুন', 'খেলার ডেস্ক', 'খেলাঘরের সাপ্তাহিক ফলের চিঠি', 'খেলাঘরের খেলা: নিজে দেখে নিন'] as $key) {
            $this->assertArrayHasKey($key, $en, $key);
        }
    }

    // ---- the weekly letter: off until the owner says ---------------------------------------------------------------

    public function test_the_weekly_result_letter_is_off_by_default_and_goes_once_to_those_who_may_get_it(): void
    {
        config(['mail.off_live' => 'allow', 'mail.default' => 'smtp']);
        Carbon::setTestNow(Carbon::parse('2027-01-17 09:20:00', 'Asia/Kolkata'));   // a Sunday: the week of 10-16 January is over
        Notification::fake();
        $this->assertArrayHasKey('arcade_weekly', Handover::NOTES);
        $this->assertFalse(Handover::sends('arcade_weekly'));
        $a = $this->player(['name' => 'অমল']);
        $b = $this->player(['name' => 'বিমল']);
        $hidden = $this->player(['board_hidden' => true]);
        $optOut = $this->player(['mail_opt_out' => true]);
        $unverified = User::factory()->create(['email_verified_at' => null]);
        $idle = $this->player();
        foreach ([[$a, 80], [$b, 95], [$hidden, 99], [$optOut, 70], [$unverified, 60]] as [$u, $points]) {
            DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => 'word', 'day' => '2027-01-12', 'points' => $points, 'seconds' => 60, 'created_at' => '2027-01-12 10:00:00']);
        }
        $this->assertSame(0, ArcadeReminders::weekly(), 'off: nothing is sent');
        Notification::assertNothingSent();
        $this->assertSame(0, DB::table('come_back_notes')->count(), 'off: nothing is even prepared');

        Handover::setNote('arcade_weekly', true);
        $this->assertSame(2, ArcadeReminders::weekly());
        Notification::assertSentTo($a, \App\Notifications\TemplateMail::class, fn ($n) => $n->key === 'arcade_week' && $n->values['{স্থান}'] === '২' && $n->values['{পয়েন্ট}'] === '৮০' && str_contains($n->values['{বন্ধের_লিংক}'], '/newsletter/unsubscribe/k/'));
        Notification::assertSentTo($b, \App\Notifications\TemplateMail::class, fn ($n) => $n->values['{স্থান}'] === '১');
        foreach ([$hidden, $optOut, $unverified, $idle] as $u) {
            Notification::assertNotSentTo($u, \App\Notifications\TemplateMail::class);
        }
        $this->assertSame(0, ArcadeReminders::weekly(), 'one letter a week');
        Notification::assertSentToTimes($a, \App\Notifications\TemplateMail::class, 1);
    }
}
