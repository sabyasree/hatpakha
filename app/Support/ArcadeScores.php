<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * D494: the scores of the খেলাঘর games. A round begins with a run token the server signs (game, level, player, the
 * second it began, a one-time number); the score that comes back must carry that token, be sent once, have taken at
 * least as long as the game's rule says, and stay under the game's ceilings (docs/SECURITY.md §4, docs/ARCADE.md).
 * An endless game cannot rest on the player's honour as the daily word games do.
 *
 * Only signed-in players have rows. Guests keep their bests in their own browser and are counted as totals (count()).
 *
 * PLAN 2 (A): three kinds of standing, nothing of the old reset. (1) The league (সেরাদের তালিকা) (GameScores, 300 a day) stays as
 * it is; a finished DAILY game here adds league points through GameScores::recordArcade. (2) Endless and two-player
 * games never feed the league. (3) Every game, old and new, has its own weekly board (ranking()): the older games'
 * from game_scores, the new ones' from arcade_scores, weighted by level.
 */
final class ArcadeScores
{
    /** A run token is good for this long: nobody plays one round for three hours. */
    public const TOKEN_SECONDS = 10800;

    /** Rows a weekly board shows. */
    public const TOP = 10;

    public static function day(?Carbon $at = null): string
    {
        return ($at ?? now())->copy()->setTimezone('Asia/Kolkata')->toDateString();
    }

    private static function sign(string $body): string
    {
        return hash_hmac('sha256', 'arcade-run|'.$body, (string) config('app.key'));
    }

    /** The token a round begins with. */
    public static function issue(User $user, array $game, string $level = ''): string
    {
        $body = rtrim(strtr(base64_encode(json_encode(['s' => $game['slug'], 'l' => $level, 'u' => $user->id, 't' => now()->getTimestamp(), 'n' => bin2hex(random_bytes(8))])), '+/', '-_'), '=');

        return $body.'.'.self::sign($body);
    }

    /** @return array{s:string,l:string,u:int,t:int,n:string}|null */
    public static function read(string $token): ?array
    {
        if (strlen($token) > 400 || ! str_contains($token, '.')) {
            return null;
        }
        [$body, $mac] = explode('.', $token, 2);
        if (! hash_equals(self::sign($body), $mac)) {
            return null;
        }
        $data = json_decode((string) base64_decode(strtr($body, '-_', '+/'), true), true);

        return is_array($data) && isset($data['s'], $data['l'], $data['u'], $data['t'], $data['n']) ? $data : null;
    }

    /**
     * Is this score believable for this game after this many seconds? Null when it is; else the reason (for the
     * tests and the log, never told to the player in detail).
     */
    public static function refuse(array $game, int $score, int $elapsed): ?string
    {
        $rule = $game['score'];
        if ($game['classic'] || ! Arcade::hasBoard($game)) {
            return 'no-scores';
        }
        if ($score < (int) ($rule['min'] ?? 0) || $score > (int) $rule['max']) {
            return 'range';
        }
        if ($elapsed < (int) ($rule['min_secs'] ?? 3)) {
            return 'too-fast';
        }
        // so many points a second at most, over a small head start (a puzzle's points for finishing)
        if (isset($rule['per_sec']) && $score > (int) ($rule['base'] ?? 0) + (float) $rule['per_sec'] * ($elapsed + 2)) {
            return 'rate';
        }
        // a game scored by its time: nobody finishes faster than the server saw the round last
        if (($rule['timed'] ?? false) && $score < $elapsed - 15) {
            return 'clock';
        }

        return null;
    }

    public static function low(array $game): bool
    {
        return ($game['score']['dir'] ?? 'high') === 'low';
    }

    private static function better(array $game, int $a, int $b): bool
    {
        return self::low($game) ? $a < $b : $a > $b;
    }

    /** A score as its board counts it: weighted by level, hard most (PLAN 2, C). A "lower is better" game is not weighted. */
    public static function rankScore(array $game, string $level, int $score): int
    {
        return self::low($game) || $level === '' ? $score : (int) round($score * Arcade::LEVELS[$level][3]);
    }

    /**
     * Writes a checked score down. A daily puzzle keeps the first result of its day (per level); an endless game the
     * day's best.
     *
     * @return array{saved:bool,best:int,record:bool,first:bool,league:int}
     */
    public static function record(User $user, array $game, string $level, string $day, int $score, int $seconds, array $meta = [], float $quality = 1.0): array
    {
        $slug = $game['slug'];
        $daily = $game['kind'] === 'daily';
        $key = ['user_id' => $user->id, 'slug' => $slug, 'level' => $level];

        $out = DB::transaction(function () use ($user, $game, $key, $level, $day, $score, $seconds, $meta, $daily) {
            $row = DB::table('arcade_scores')->where($key + ['day' => $day])->lockForUpdate()->first();
            $saved = false;
            $set = ['score' => $score, 'rank_score' => self::rankScore($game, $level, $score), 'seconds' => $seconds, 'meta' => $meta ? json_encode($meta) : null];
            if (! $row) {
                DB::table('arcade_scores')->insert($key + ['day' => $day, 'week' => WeeklyQuiz::week($day), 'plays' => 1, 'created_at' => now(), 'updated_at' => now()] + $set);
                $saved = true;
            } elseif (! $daily) {
                $saved = self::better($game, $score, (int) $row->score);
                DB::table('arcade_scores')->where('id', $row->id)->update(['plays' => min(65000, (int) $row->plays + 1), 'updated_at' => now()] + ($saved ? $set : []));
            }
            $best = DB::table('arcade_bests')->where($key)->lockForUpdate()->first();
            $record = false;
            if (! $best) {
                DB::table('arcade_bests')->insert($key + ['best' => $score, 'best_day' => $day, 'plays' => 1, 'created_at' => now(), 'updated_at' => now()]);
            } elseif ($saved || ! $daily) {
                $record = $saved && self::better($game, $score, (int) $best->best);
                DB::table('arcade_bests')->where('id', $best->id)->update(['plays' => (int) $best->plays + 1, 'updated_at' => now()] + ($record ? ['best' => $score, 'best_day' => $day] : []));
            }

            return ['saved' => $saved, 'best' => $record || ! $best ? $score : (int) $best->best, 'record' => $record, 'first' => ! $best];
        });
        Cache::forget('hp.arcade.board.'.$slug.'.'.WeeklyQuiz::week($day));
        // the league: a finished daily game, once a day and level (PLAN 2, A2)
        $out['league'] = $daily && $out['saved'] ? GameScores::recordArcade($user, $game, $level, $day, $quality, $seconds) : 0;

        return $out;
    }

    /**
     * Everyone's week in one game, best first, as plain numbers and names (D18).
     * A new daily puzzle: the week's days and levels added up (weighted). A new endless game: the week's best round.
     * An older game: its league points of the week from game_scores, then less time (PLAN 2, A4), so today's players
     * are on these boards from the first day.
     *
     * @return list<array{user_id:int,name:string,hidden:bool,score:int,level:string,days:int}>
     */
    public static function ranking(array $game, ?string $week = null): array
    {
        $week ??= WeeklyQuiz::week();
        if (! Arcade::hasBoard($game)) {
            return [];
        }
        $low = self::low($game);
        $daily = $game['classic'] || $game['kind'] === 'daily';

        return Cache::remember('hp.arcade.board.'.$game['slug'].'.'.$week, $week === WeeklyQuiz::week() ? 120 : 86400, function () use ($game, $week, $low, $daily) {
            $level = [];
            if ($game['classic']) {
                $rows = DB::table('game_scores')->whereIn('game', Arcade::CLASSIC_KEYS[$game['slug']])
                    ->whereBetween('day', [$week, Carbon::parse($week)->addDays(6)->toDateString()])->groupBy('user_id')
                    ->selectRaw('user_id, sum(points) as total, count(distinct day) as days, sum(seconds) as secs, min(created_at) as at')->get();
            } else {
                $agg = $daily ? 'sum(rank_score)' : ($low ? 'min(rank_score)' : 'max(rank_score)');
                $rows = DB::table('arcade_scores')->where('slug', $game['slug'])->where('week', $week)->groupBy('user_id')
                    ->selectRaw('user_id, '.$agg.' as total, count(distinct day) as days, sum(seconds) as secs, min(updated_at) as at')->get();
                if (! $daily && count(Arcade::levels($game)) > 1) {
                    // the level the best round was played at, shown beside the score
                    foreach (DB::table('arcade_scores')->where('slug', $game['slug'])->where('week', $week)->orderBy('rank_score', $low ? 'desc' : 'asc')->get(['user_id', 'level']) as $r) {
                        $level[$r->user_id] = (string) $r->level;
                    }
                }
            }
            if ($rows->isEmpty()) {
                return [];
            }
            return self::order($game, self::named($rows->map(fn ($r) => ['user_id' => (int) $r->user_id, 'score' => (int) $r->total, 'level' => $level[$r->user_id] ?? '',
                'days' => (int) $r->days, 'secs' => (int) $r->secs, 'at' => (string) $r->at])->all()));
        });
    }

    /**
     * Puts the names on a board's rows and leaves out the accounts closed as spam. The same people stay off as on
     * the league (GameScores::ranking): hidden by choice, kept off by the desk, the site's admin: marked `hidden`.
     */
    private static function named(array $rows): array
    {
        $ids = array_values(array_unique(array_column($rows, 'user_id')));
        if (! $ids) {
            return [];
        }
        $users = DB::table('users')->whereIn('id', $ids)->get(['id', 'name', 'role', 'board_hidden', 'game_blocked_at', 'spam_reason'])->keyBy('id');
        $names = \App\Models\Author::whereIn('user_id', $ids)->whereNotNull('display_name_bn')->pluck('display_name_bn', 'user_id');
        $out = [];
        foreach ($rows as $r) {
            $u = $users[$r['user_id']] ?? null;
            if (! $u || $u->spam_reason !== null) {
                continue;
            }
            $out[] = $r + ['name' => (string) ($names[$r['user_id']] ?? $u->name), 'hidden' => $u->board_hidden || $u->game_blocked_at || $u->role === \App\Enums\Role::Admin->value];
        }

        return $out;
    }

    /** A game's rows, best first. */
    private static function order(array $game, array $out): array
    {
        $low = self::low($game);
        $daily = $game['classic'] || $game['kind'] === 'daily';
        usort($out, fn ($a, $b) => match (true) {
            $game['classic'] => [$b['score'], $a['secs'], $a['at'], $a['user_id']] <=> [$a['score'], $b['secs'], $b['at'], $b['user_id']],
            // a daily puzzle scored "lower is better": more days first, a week of puzzles beats one fast day
            $daily && $low => [$b['days'], $a['score'], $a['at'], $a['user_id']] <=> [$a['days'], $b['score'], $b['at'], $b['user_id']],
            $low => [$a['score'], $a['at'], $a['user_id']] <=> [$b['score'], $b['at'], $b['user_id']],
            default => [$b['score'], $a['at'], $a['user_id']] <=> [$a['score'], $b['at'], $b['user_id']],
        });

        return $out;
    }

    /**
     * D495 (the board page, সেরাদের তালিকা): every game's week at once, for the page that shows them all: two reads of the scores (the
     * older games' and the new ones'), two of the people, whatever the number of games; kept two minutes like every
     * board. The same rows and the same order as ranking() gives game by game. Games nobody played are left out.
     *
     * @return array<string, list<array{user_id:int,name:string,hidden:bool,score:int,level:string,days:int}>>
     */
    public static function rankings(?string $week = null): array
    {
        $week ??= WeeklyQuiz::week();

        return Cache::remember('hp.arcade.boards.'.$week, $week === WeeklyQuiz::week() ? 120 : 86400, function () use ($week) {
            $games = array_filter(Arcade::ready(), fn ($g) => Arcade::hasBoard($g));
            $acc = [];   // slug => user => [total, days, secs, at, best, level]
            $add = function (string $slug, int $user, int $n, string $day, int $secs, string $at, string $level = '', string $how = 'sum') use (&$acc) {
                $a = $acc[$slug][$user] ?? ['total' => null, 'days' => [], 'secs' => 0, 'at' => '9999', 'level' => ''];
                $better = $a['total'] === null || ($how === 'min' ? $n < $a['total'] : $n > $a['total']);
                if ($how === 'sum') {
                    $a['total'] = (int) $a['total'] + $n;
                } elseif ($better) {
                    $a['total'] = $n;
                    $a['level'] = $level;
                }
                $a['days'][$day] = true;
                $a['secs'] += $secs;
                $a['at'] = min($a['at'], $at);
                $acc[$slug][$user] = $a;
            };
            $slugOf = [];
            foreach (Arcade::CLASSIC_KEYS as $slug => $keys) {
                if (isset($games[$slug])) {
                    $slugOf += array_fill_keys($keys, $slug);
                }
            }
            if ($slugOf) {
                foreach (DB::table('game_scores')->whereIn('game', array_keys($slugOf))->whereBetween('day', [$week, Carbon::parse($week)->addDays(6)->toDateString()])
                    ->get(['user_id', 'game', 'day', 'points', 'seconds', 'created_at']) as $r) {
                    $add($slugOf[$r->game], (int) $r->user_id, (int) $r->points, substr((string) $r->day, 0, 10), (int) $r->seconds, (string) $r->created_at);
                }
            }
            foreach (DB::table('arcade_scores')->where('week', $week)->get(['user_id', 'slug', 'level', 'day', 'rank_score', 'seconds', 'updated_at']) as $r) {
                $g = $games[$r->slug] ?? null;
                if ($g && ! $g['classic']) {
                    $multi = count(Arcade::levels($g)) > 1;
                    $add($r->slug, (int) $r->user_id, (int) $r->rank_score, substr((string) $r->day, 0, 10), (int) $r->seconds, (string) $r->updated_at,
                        $multi ? (string) $r->level : '', $g['kind'] === 'daily' ? 'sum' : (self::low($g) ? 'min' : 'max'));
                }
            }
            $flat = [];
            foreach ($acc as $slug => $users) {
                foreach ($users as $user => $a) {
                    $flat[] = ['slug' => $slug, 'user_id' => $user, 'score' => (int) $a['total'], 'level' => $a['level'], 'days' => count($a['days']), 'secs' => $a['secs'], 'at' => $a['at']];
                }
            }
            $out = [];
            foreach (self::named($flat) as $r) {
                $out[$r['slug']][] = array_diff_key($r, ['slug' => 1]);
            }
            foreach ($out as $slug => $rows) {
                $out[$slug] = self::order($games[$slug], $rows);
            }

            return $out;
        });
    }

    /**
     * The week's board of one game as a page shows it: hidden players left out (a hidden player still sees their own line).
     *
     * @return array{rows: list<array{rank:int,user_id:int,name:string,score:int,level:string,me:bool}>, mine: ?array, count:int}
     */
    public static function board(array $game, ?User $me = null, ?string $week = null, int $top = self::TOP, ?array $ranking = null): array
    {
        $rows = [];
        $mine = null;
        $rank = 0;
        $above = null;
        foreach ($ranking ?? self::ranking($game, $week) as $r) {
            $isMe = $r['user_id'] === $me?->id;
            $row = ['rank' => 0, 'user_id' => $r['user_id'], 'name' => $r['name'], 'score' => $r['score'], 'level' => $r['level'], 'me' => $isMe];
            if ($r['hidden']) {
                if ($isMe) {
                    $mine = $row + ['gap' => null];
                }

                continue;
            }
            $row['rank'] = ++$rank;
            if ($isMe) {
                // only the next step up is told, never who is behind
                $mine = $row + ['gap' => $above !== null ? max(1, abs($above - $r['score']) + 1) : null];
            }
            $above = $r['score'];
            if (count($rows) < $top) {
                $rows[] = $row;
            }
        }

        return ['rows' => $rows, 'mine' => $mine, 'count' => $rank];
    }

    /** The leader of each game with a board, for a week. @return list<array{game: array, name: string, score: int, user_id: int}> */
    public static function champions(?string $week = null): array
    {
        $out = [];
        $all = self::rankings($week);
        foreach (Arcade::ready() as $g) {
            $first = isset($all[$g['slug']]) ? (self::board($g, null, $week, 1, $all[$g['slug']])['rows'][0] ?? null) : null;
            if ($first) {
                $out[] = ['game' => $g, 'name' => $first['name'], 'score' => $first['score'], 'user_id' => $first['user_id']];
            }
        }

        return $out;
    }

    /** A player's best in every new game they tried, by level. @return array<string, array<string, array{best:int,plays:int,day:string}>> */
    public static function bests(User $user): array
    {
        $out = [];
        foreach (DB::table('arcade_bests')->where('user_id', $user->id)->get(['slug', 'level', 'best', 'plays', 'best_day']) as $r) {
            $out[$r->slug][(string) $r->level] = ['best' => (int) $r->best, 'plays' => (int) $r->plays, 'day' => substr((string) $r->best_day, 0, 10)];
        }

        return $out;
    }

    /**
     * PLAN 2 (B): the games a player has tried, old and new: the collection "N of total". The older games count from
     * game_scores, so today's players do not start at zero. @return list<string> slugs
     */
    public static function tried(User $user): array
    {
        $keys = DB::table('game_scores')->where('user_id', $user->id)->distinct()->pluck('game')->all();
        $byKey = [];
        foreach (Arcade::CLASSIC_KEYS as $slug => $list) {
            $byKey += array_fill_keys($list, $slug);
        }
        $slugs = [];
        foreach ($keys as $k) {
            $slugs[] = $byKey[$k] ?? strtok((string) $k, '.');
        }
        $slugs = array_merge($slugs, DB::table('arcade_bests')->where('user_id', $user->id)->distinct()->pluck('slug')->all());

        return array_values(array_intersect(array_keys(Arcade::all()), array_unique($slugs)));
    }

    /** The new games a player finished on a day, by level. @return array<string, array<string, int>> */
    public static function today(User $user, ?string $day = null): array
    {
        $out = [];
        foreach (DB::table('arcade_scores')->where('user_id', $user->id)->where('day', $day ?? self::day())->get(['slug', 'level', 'score']) as $r) {
            $out[$r->slug][(string) $r->level] = (int) $r->score;
        }

        return $out;
    }

    /** A score as a page says it: "১২৫ পয়েন্ট", "৪২ সেকেন্ড". */
    public static function say(array $game, int $score, string $lang = 'bn'): string
    {
        $unit = $game['classic'] ? ['পয়েন্ট', 'points'] : (array) ($game['score']['unit'] ?? ['পয়েন্ট', 'points']);
        $n = number_format($score);

        return $lang === 'en' ? $n.' '.($unit[1] ?? 'points') : Bn::num($n).' '.$unit[0];
    }

    // ---- anonymous totals -------------------------------------------------------------------------------------

    public const EVENTS = ['start', 'finish', 'share'];

    public static function count(string $slug, string $event): void
    {
        if (! Arcade::find($slug) || ! in_array($event, self::EVENTS, true)) {
            return;
        }
        $key = ['day' => self::day(), 'slug' => $slug, 'event' => $event];
        DB::table('arcade_plays')->insertOrIgnore($key + ['n' => 0]);
        DB::table('arcade_plays')->where($key)->increment('n');
    }

    /** Games started in the last $days days, per game, most first: what "জনপ্রিয়" is sorted by. @return array<string,int> */
    public static function popular(int $days = 7): array
    {
        return Cache::remember('hp.arcade.popular.'.$days.'.'.self::day(), 600, fn () => DB::table('arcade_plays')->where('event', 'start')
            ->where('day', '>=', Carbon::parse(self::day())->subDays($days - 1)->toDateString())->groupBy('slug')->selectRaw('slug, sum(n) as n')
            ->orderByDesc('n')->pluck('n', 'slug')->map(fn ($n) => (int) $n)->all());
    }

    /** Games started today, the older games and the new ones together (each browser once a game). */
    public static function startedToday(): int
    {
        $day = self::day();

        return Cache::remember('hp.arcade.today.'.$day, 300, fn () => (int) DB::table('arcade_plays')->where('day', $day)->where('event', 'start')->sum('n')
            + (int) DB::table('game_counts')->where('day', $day)->where('event', 'start')->where('game', '!=', 'piece')->sum('n'));
    }

    /**
     * PLAN 4 (3): "আপনার খেলা" on the games home. `games`: every game a player can have a history in, by the key the
     * browser and the tables know it by (the older games by their game_scores key family, the new ones by slug) →
     * [name, address]; the same for everyone, so a guest's cached page carries it. `played`: for a signed-in player,
     * how many days they played each (one indexed query each on game_scores and arcade_bests); empty for a guest,
     * whose history is read from their own browser.
     */
    public static function yours(?User $user): array
    {
        $games = ['word' => ['অক্ষর সাজাও', Url::to('/khela')], 'riddle' => ['ধাঁধা', Url::to('/khela/dhadha')], 'cross' => ['শব্দজব্দ', Url::to('/khela/shobdojobdo')],
            'probad' => ['প্রবাদ পূরণ', Url::to('/khela/probad')], 'banan' => ['বানান যাচাই', Url::to('/khela/banan')], 'ekshobde' => ['এক কথায় প্রকাশ', Url::to('/khela/ek-shobde')],
            'jal' => ['অক্ষরজাল', Url::to('/khela/akshorjal')], 'quiz' => ['পত্রিকার কুইজ', Url::to('/khela/quiz')]];
        if (! \App\Support\WordChoice::open()) {
            unset($games['banan'], $games['ekshobde'], $games['jal']);
        }
        foreach (Arcade::playable() as $slug => $g) {
            $games[$slug] = [$g['bn'], $g['url']];
        }
        $played = [];
        if ($user) {
            $family = ['riddle2' => 'riddle', 'cross1' => 'cross', 'cross3' => 'cross'];
            foreach (DB::table('game_scores')->where('user_id', $user->id)->selectRaw('game, count(*) as n')->groupBy('game')->pluck('n', 'game') as $key => $n) {
                $k = $family[$key] ?? strtok((string) $key, '.');
                $played[$k] = ($played[$k] ?? 0) + (int) $n;
            }
            foreach (DB::table('arcade_bests')->where('user_id', $user->id)->selectRaw('slug, sum(plays) as n')->groupBy('slug')->pluck('n', 'slug') as $slug => $n) {
                $played[$slug] = ($played[$slug] ?? 0) + (int) $n;
            }
        }

        return ['games' => $games, 'played' => $played];
    }
}
