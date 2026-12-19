<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\GameCounts;
use App\Support\GameScores;
use App\Support\Invites;
use App\Support\WordGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** D450 (owner: "make the games engaging, people come back, bring more people, share their result"). */
class GameHabitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-22 06:00:00');   // a Tuesday, 11:30am in India
    }

    private function player(string $name, array $days): User
    {
        $u = User::factory()->create(['name' => $name, 'email_verified_at' => '2026-11-01 00:00:00']);
        foreach ($days as $day) {
            DB::table('game_scores')->insert(['user_id' => $u->id, 'game' => 'word', 'day' => $day, 'points' => 100, 'seconds' => 60, 'created_at' => $day.' 05:00:00']);
        }

        return $u;
    }

    public function test_a_games_steps_are_counted_once_a_day_per_browser_as_totals(): void
    {
        $send = fn (array $d, string $ua = 'Mozilla/5.0 (Linux; Android 14) Chrome/130') => $this->withHeaders(['User-Agent' => $ua])->post('/khela/count', $d)->assertNoContent();
        $send(['g' => 'shobdo', 'e' => 'open', 'm' => '0']);
        $send(['g' => 'shobdo', 'e' => 'open', 'm' => '0']);                       // the same browser again: not counted twice
        $send(['g' => 'shobdo', 'e' => 'finish', 'm' => '0']);
        $send(['g' => 'shobdo', 'e' => 'open', 'm' => '1'], 'Mozilla/5.0 (iPhone) Safari/17');
        $send(['g' => 'nothing', 'e' => 'open', 'm' => '0']);                      // an unknown game or step is dropped
        $send(['g' => 'shobdo', 'e' => 'hack', 'm' => '0']);
        $send(['g' => 'dhadha', 'e' => 'open', 'm' => '0'], 'Googlebot/2.1');      // a program is not a player

        $this->assertSame(3, DB::table('game_counts')->count());
        $this->assertSame(1, (int) DB::table('game_counts')->where(['game' => 'shobdo', 'event' => 'open', 'member' => false])->value('n'));
        $this->assertSame(1, GameCounts::finished('shobdo', '2026-12-22'));
        $row = GameCounts::table(7)[0];
        $this->assertEquals(['open' => 1, 'finish' => 1], $row['guest']);
        $this->assertSame(['open' => 1], $row['member']);
        $this->assertSame(['day', 'event', 'game', 'id', 'member', 'n'], collect(\Illuminate\Support\Facades\Schema::getColumnListing('game_counts'))->sort()->values()->all(), 'No person, no address');
    }

    public function test_a_bengali_piece_ends_with_todays_riddle_and_never_its_answer(): void
    {
        $post = $this->makePost(['published_at' => '2026-12-01 00:00:00', 'language' => 'bn']);
        $riddle = WordGame::riddle()['words'][0];
        $html = $this->get(parse_url($post->url(), PHP_URL_PATH))->assertOk()->assertSee('data-piece-riddle', false)->assertSee($riddle['clue'])->getContent();
        $card = (string) str($html)->after('data-piece-riddle')->before('</a>');
        $this->assertStringNotContainsString($riddle['answer'], $card);
        $this->assertStringContainsString('<a href="'.\App\Support\Url::to('/khela/dhadha').'" data-piece-riddle', $html);

        $en = $this->makePost(['published_at' => '2026-12-01 00:00:00', 'language' => 'en']);
        $this->get(parse_url($en->url(), PHP_URL_PATH))->assertOk()->assertDontSee('data-piece-riddle', false);
    }

    public function test_new_players_have_their_own_list_this_week(): void
    {
        $old = $this->player('পুরোনো খেলোয়াড়', ['2026-11-20', '2026-12-20', '2026-12-21', '2026-12-22']);
        $a = $this->player('নতুন এক', ['2026-12-20', '2026-12-21']);
        $b = $this->player('নতুন দুই', ['2026-12-21']);

        $new = GameScores::newcomers($b);
        $this->assertSame([$a->id, $b->id], array_column($new['rows'], 'user_id'));
        $this->assertSame(2, $new['mine']['rank']);
        $this->assertSame(1, GameScores::board('sweek', $old)['mine']['rank'], 'The main board is as before');

        $this->get('/khela/board/')->assertOk()->assertSee('data-newcomers', false)->assertSee('নতুন খেলোয়াড়দের সেরা');
        $this->actingAs($b)->get('/khela/aaj/')->assertOk()->assertSee('data-newcomer-line', false);
        $this->actingAs($old)->get('/khela/aaj/')->assertOk()->assertDontSee('data-newcomer-line', false);
    }

    public function test_a_shared_result_carries_the_players_invite_and_a_guest_is_offered_an_account(): void
    {
        $guest = $this->get('/khela/')->assertOk()->assertSee('data-guest-offer', false)->assertSee('আজকের এই ফল জমিয়ে রাখুন')->getContent();
        $this->assertStringNotContainsString('?b=', $guest);
        $this->assertStringContainsString('js/hp-count.js', $guest);

        $u = $this->player('খেলোয়াড়', ['2026-12-21']);
        $code = Invites::code($u);
        $this->actingAs($u)->get('/khela/')->assertOk()->assertSee('?b='.$code, false)->assertSee('data-share-credit', false);
        auth()->logout();

        $clean = \App\Support\Url::to('/khela/purono/shobdo/2026-12-20');
        $this->get('/khela/purono/shobdo/2026-12-20/?b='.$code)->assertRedirect($clean)->assertCookie(Invites::COOKIE, $code);
        $this->get('/khela/purono/shobdo/2026-12-20/?b=<script>')->assertRedirect($clean)->assertCookieMissing(Invites::COOKIE);
    }

    public function test_how_many_finished_today_is_told_only_when_it_is_many(): void
    {
        DB::table('game_counts')->insert(['day' => '2026-12-22', 'game' => 'shobdo', 'event' => 'finish', 'member' => false, 'n' => GameCounts::TELL_FROM - 1]);
        $this->get('/khela/')->assertOk()->assertDontSee('data-played-today', false);
        \Illuminate\Support\Facades\Cache::flush();
        DB::table('game_counts')->where('game', 'shobdo')->update(['n' => 40]);
        $this->get('/khela/')->assertOk()->assertSee('data-played-today', false)->assertSee('৪০ জন এই খেলা শেষ করেছেন');
    }
}
