<?php

namespace Tests\Feature;

use App\Models\User;
use App\Rules\GameDetail;
use App\Support\Arcade;
use App\Support\ArcadeScores;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 2026-12-25 (three UX reviews, MUST 1): a signed-in player's score was refused with a server error in every game
 * that sends a `detail` with its result, because no test sent one. Here every ready game posts a result shaped as
 * its own script shapes it (read from resources/js/arcade/games/{slug}.js), and a hostile detail gets 422, never 500.
 */
class ArcadeScoreDetailTest extends TestCase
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

    /** The names a game's script gives in `detail: { … }` of its ctx.finish (every such place in the file). */
    private static function detailKeys(string $slug): array
    {
        $js = (string) file_get_contents(resource_path('js/arcade/games/'.$slug.'.js'));
        $keys = [];
        $at = 0;
        while (($at = strpos($js, 'detail:', $at)) !== false) {
            $open = strpos($js, '{', $at);
            // "detail:" must be followed by an object written out; anything else (a variable, a call) fails the test
            if ($open === false || trim(substr($js, $at + 7, $open - $at - 7)) !== '') {
                return ['?' => substr($js, $at, 60)];
            }
            // the matching brace, from the opening one
            for ($depth = 0, $i = $open; $i < strlen($js); $i++) {
                $depth += $js[$i] === '{' ? 1 : ($js[$i] === '}' ? -1 : 0);
                if ($depth === 0) {
                    break;
                }
            }
            $body = substr($js, $open + 1, $i - $open - 1);
            // top-level parts only: a comma inside a call's brackets does not split
            $part = '';
            $round = 0;
            foreach (str_split($body.',') as $ch) {
                $round += $ch === '(' || $ch === '[' || $ch === '{' ? 1 : ($ch === ')' || $ch === ']' || $ch === '}' ? -1 : 0);
                if ($ch === ',' && $round === 0) {
                    if (preg_match('/^\s*([A-Za-z_$][\w$]*)\s*(:\s*(.*))?$/s', $part, $m)) {
                        $keys[$m[1]] = trim($m[3] ?? $m[1]);
                    } elseif (trim($part) !== '') {
                        $keys['?'] = trim($part);
                    }
                    $part = '';
                } else {
                    $part .= $ch;
                }
            }
            $at = $i;
        }

        return $keys;
    }

    /** A believable result for a game: a score its own rule lets through after two minutes. */
    private static function believable(array $g): array
    {
        $rule = $g['score'];
        $secs = 120;
        if ($rule['timed'] ?? false) {
            return [max((int) ($rule['min'] ?? 0), min((int) $rule['max'], $secs)), $secs];
        }
        $score = (int) $rule['max'];
        if (isset($rule['per_sec'])) {
            $score = min($score, (int) (($rule['base'] ?? 0) + (float) $rule['per_sec'] * 60));
        }

        return [max((int) ($rule['min'] ?? 0), $score), $secs];
    }

    public function test_every_ready_game_saves_a_signed_in_score_with_the_detail_its_script_sends(): void
    {
        $games = array_filter(Arcade::playable(), fn ($g) => Arcade::hasBoard($g));
        $this->assertGreaterThanOrEqual(70, count($games));
        $withDetail = 0;
        $n = 0;
        foreach ($games as $slug => $g) {
            $keys = self::detailKeys($slug);
            $this->assertArrayNotHasKey('?', $keys, $slug.': a detail the server test cannot read: '.($keys['?'] ?? ''));
            $this->assertLessThanOrEqual(GameDetail::MAX_KEYS, count($keys), $slug);
            // the values as a browser sends them: whole numbers, and one of each other kind a script may give
            $detail = [];
            foreach (array_keys($keys) as $i => $key) {
                $this->assertMatchesRegularExpression('/^[A-Za-z][A-Za-z0-9_]{0,23}$/', $key, $slug);
                $detail[$key] = [7, 0, 12.5, true, null][$i % 5];
            }
            $withDetail += $detail ? 1 : 0;
            $name = 'খেলোয়াড় '.(++$n);
            $u = User::factory()->create(['email_verified_at' => now(), 'name' => $name]);
            $level = (string) (Arcade::levels($g)[0] ?? '');
            [$score, $secs] = self::believable($g);
            $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => $slug, 'level' => $level])->assertOk()->json('token');
            Carbon::setTestNow(now()->addSeconds($secs));
            $res = $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => $score, 'won' => true, 'quality' => 1] + ($detail ? ['detail' => $detail] : []));
            $this->assertSame(200, $res->status(), $slug.': '.$res->getContent());
            $res->assertJson(['ok' => true, 'saved' => true, 'rank' => 1, 'first' => true]);
            // the board in the answer carries the name
            $this->assertStringContainsString($name, (string) $res->json('board'), $slug);
            $row = DB::table('arcade_scores')->where(['user_id' => $u->id, 'slug' => $slug])->first();
            $this->assertNotNull($row, $slug);
            $this->assertSame($score, (int) $row->score, $slug);
            $this->assertEquals($detail ?: null, $row->meta === null ? null : json_decode($row->meta, true), $slug);
            $this->assertSame($score, (int) DB::table('arcade_bests')->where(['user_id' => $u->id, 'slug' => $slug])->value('best'), $slug);
            if ($g['kind'] === 'daily') {
                // a finished daily game gives league points, once
                $this->assertGreaterThan(0, (int) $res->json('league'), $slug);
                $this->assertSame((int) $res->json('league'), (int) DB::table('game_scores')->where('user_id', $u->id)->sum('points'), $slug);
                $this->assertSame((int) $res->json('league'), (int) $res->json('today'), $slug);
            } else {
                $this->assertSame(0, (int) $res->json('league'), $slug);
            }
            Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));
        }
        // the fault was in the games that send a detail: most of them do
        $this->assertGreaterThanOrEqual(60, $withDetail);
    }

    public function test_the_games_page_and_the_hub_show_the_saved_score(): void
    {
        $u = User::factory()->create(['email_verified_at' => now(), 'name' => 'মিতালি রায়']);
        foreach (['lokkho-songkhya' => ['tries' => 2], 'aam-kuro' => ['caught' => 31, 'secs' => 58]] as $slug => $detail) {
            $g = Arcade::find($slug);
            [$score, $secs] = self::believable($g);
            $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => $slug, 'level' => (string) (Arcade::levels($g)[0] ?? '')])->assertOk()->json('token');
            Carbon::setTestNow(now()->addSeconds($secs));
            $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => $score, 'won' => true, 'quality' => 1, 'detail' => $detail])->assertOk();
            $this->get('/khela/'.$slug.'/')->assertOk()->assertSee('মিতালি রায়');
        }
        $today = \App\Support\GameScores::today($u, ArcadeScores::day());
        $this->assertGreaterThan(0, $today['total'], 'the daily game moved today\'s points off zero');
        // the hub's "০ / ৩০০ আজকের পয়েন্ট" has moved
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        // (the member's strip under today's games: "<b>৪<i> / ৩০০</i></b><small>আজকের পয়েন্ট</small>")
        $this->assertGreaterThan(0, preg_match('~<b class="text-red">([০-৯]+)<i> / ৩০০</i></b><small>আজকের পয়েন্ট</small>~u', $hub, $shown), 'the hub shows today\'s points');
        $this->assertSame(\App\Support\Bn::num((string) $today['total']), $shown[1]);
        $this->get('/khela/board/')->assertOk()->assertSee('মিতালি রায়');
    }

    public function test_a_hostile_detail_is_refused_with_422_and_never_a_server_error(): void
    {
        $u = User::factory()->create(['email_verified_at' => now()]);
        $g = Arcade::find('aam-kuro');
        [$score, $secs] = self::believable($g);
        $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => 'aam-kuro', 'level' => (string) (Arcade::levels($g)[0] ?? '')])->assertOk()->json('token');
        Carbon::setTestNow(now()->addSeconds($secs));
        $deep = ['a' => ['b' => ['c' => ['d' => ['e' => ['f' => 1]]]]]];
        $hostile = [
            'a list inside' => ['right' => [1, 2, 3]],
            'deep nesting' => $deep,
            'a huge word' => ['note' => str_repeat('ক', 5000)],
            'a word of 61 letters' => ['note' => str_repeat('a', GameDetail::MAX_TEXT + 1)],
            'a hundred names' => array_combine(array_map(fn ($i) => 'k'.$i, range(1, 100)), range(1, 100)),
            'thirteen names' => array_combine(array_map(fn ($i) => 'k'.$i, range(1, 13)), range(1, 13)),
            'a plain list' => [1, 2, 3],
            'a long name' => [str_repeat('k', GameDetail::MAX_KEY + 1) => 1],
            'a name with signs' => ['a.b' => 1],
            'a name that is markup' => ['<script>' => 1],
            'not a list at all' => 'right=7',
            'a number' => 7,
            'an object inside a fine one' => ['right' => 7, 'more' => ['x' => 1]],
        ];
        foreach ($hostile as $what => $detail) {
            $res = $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => $score, 'won' => true, 'detail' => $detail]);
            $this->assertSame(422, $res->status(), $what.': '.substr($res->getContent(), 0, 200));
        }
        $this->assertSame(0, DB::table('arcade_scores')->count());
        // a refused detail did not use the round up: the same round's honest result is still taken
        $fine = ['caught' => 31, 'secs' => 58, 'note' => str_repeat('ক', GameDetail::MAX_TEXT), 'ok' => true, 'half' => 0.5, 'none' => null];
        $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => $score, 'won' => true, 'detail' => $fine])->assertOk()->assertJson(['ok' => true, 'saved' => true]);
        $this->assertEquals($fine, json_decode(DB::table('arcade_scores')->value('meta'), true));
        // and an empty or missing detail is fine, as before
        foreach ([[], null] as $empty) {
            $t = $this->postJson('/khela/arcade/start/', ['slug' => 'aam-kuro', 'level' => (string) (Arcade::levels($g)[0] ?? '')])->json('token');
            Carbon::setTestNow(now()->addSeconds($secs));
            $this->postJson('/khela/arcade/score/', ['token' => $t, 'score' => $score, 'won' => true, 'detail' => $empty])->assertOk();
        }
    }
}
