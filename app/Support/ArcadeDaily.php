<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * D495 (PLAN 3: "something new every day"): what changes on the games home each day, the same for everyone:
 *  - আজকের বিশেষ: one ready game, chosen by the date; its stars count double that day;
 *  - ছাপের কাজ (till 2026-12-25 "আজকের তিন কাজ", which read as the older "আজকের তিন"): three small tasks from ready games (never a children's game, never a purchase or an invitation);
 *    finishing all three is a stamp on the month's stamp card. A guest's card is kept in their browser; a signed-in
 *    player's also in `arcade_stamps`;
 *  - পাঁচমিশালি: five short rounds from five ready games that offer one (`short()` in the game's file), with one
 *    combined score and its own weekly board. Shown only when five such games are ready.
 * Children's games take no part in any of it (no tasks, no streak pressure, no board).
 */
final class ArcadeDaily
{
    /** The slug the mix's scores are kept under; it is not one of the hundred tiles. */
    public const MIX = 'panchmishali';

    public const MIX_ROUNDS = 5;

    /** The shelves whose games show "report this word or question" under a result (PLAN 2, D4). */
    public const REPORTS = ['word', 'english', 'quiz'];

    /** A whole number for a day, the same for everyone. */
    public static function dayNumber(string $day): int
    {
        return intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400);
    }

    /** The games a task or the special may name: ready, not for children. @return list<array> */
    private static function pool(): array
    {
        return array_values(array_filter(Arcade::ready(), fn ($g) => ! $g['kids']));
    }

    /** আজকের বিশেষ: a new game of the খেলাঘর, by date rotation (every ready game has its day before one comes back). */
    public static function special(?string $day = null): ?array
    {
        $day ??= ArcadeScores::day();
        $games = array_values(array_filter(self::pool(), fn ($g) => ! $g['classic'] && $g['kind'] !== 'versus'));
        if (! $games) {
            return null;
        }
        // a fixed shuffle of the list, then one a day in turn
        usort($games, fn ($a, $b) => crc32('special|'.$a['slug']) <=> crc32('special|'.$b['slug']));

        return $games[self::dayNumber($day) % count($games)];
    }

    /**
     * ছাপের কাজ. Each: key (what the browser checks), text, where to go. Only from games that can be played now.
     *  shelf:{group}  finish any game of that shelf today (a shelf with a new game on it, chosen by date)
     *  special        finish today's special game
     *  daily          finish one of today's daily puzzles
     *  three          finish three different games today
     *  new            finish a game you have not played before (only while there are plenty of games)
     *
     * @return list<array{key:string,text:string,url:string}>
     */
    public static function tasks(?string $day = null): array
    {
        $day ??= ArcadeScores::day();
        $pool = self::pool();
        $new = array_values(array_filter($pool, fn ($g) => ! $g['classic']));
        if (count($new) < 3) {
            return [];   // too few games to make three honest tasks
        }
        $n = self::dayNumber($day);
        $hub = Url::to('/khela/aaj');
        $shelves = array_values(array_unique(array_column($new, 'group')));
        $shelf = $shelves[$n % count($shelves)];
        $special = self::special($day);
        $hasDaily = (bool) array_filter($pool, fn ($g) => $g['classic'] ? $g['rhythm'] === 'daily' : $g['kind'] === 'daily');
        $tasks = [['key' => 'shelf:'.$shelf, 'text' => '"'.Arcade::GROUPS[$shelf][0].'" তাকের একটা খেলা শেষ করুন', 'url' => $hub.'#tak-'.$shelf]];
        // the special on even days, a daily puzzle on odd days (when there is one)
        $tasks[] = $special && ($n % 2 === 0 || ! $hasDaily)
            ? ['key' => 'special', 'text' => 'আজকের বিশেষ খেলা "'.$special['bn'].'" একবার খেলুন', 'url' => $special['url']]
            : ['key' => 'daily', 'text' => 'আজকের একটা দৈনিক খেলা শেষ করুন', 'url' => $hub.'#ajker-khela'];
        $tasks[] = count($new) >= 20 && $n % 3 === 0
            ? ['key' => 'new', 'text' => 'আগে খেলেননি এমন একটা খেলা চেষ্টা করুন', 'url' => $hub.'#notun']
            // (a task's link lands on games to play: the new ones, or the day's own; never on the closed list of all)
            : ['key' => 'three', 'text' => 'আজ তিনটে আলাদা খেলা শেষ করুন', 'url' => $hub.'#ajker-khela'];

        return $tasks;
    }

    /**
     * What the browser needs to tick the tasks: for each ready game (not children's) its shelf and whether it is a
     * daily one; a signed-in player's finished games of the day (the older games' are known only to the server).
     */
    public static function facts(?User $user = null, ?string $day = null): array
    {
        $day ??= ArcadeScores::day();
        $games = [];
        foreach (self::pool() as $g) {
            $games[$g['slug']] = [$g['group'], ($g['classic'] ? $g['rhythm'] : $g['kind']) === 'daily' ? 1 : 0];
        }
        $done = [];
        if ($user) {
            $slugOf = [];
            foreach (Arcade::CLASSIC_KEYS as $slug => $keys) {
                $slugOf += array_fill_keys($keys, $slug);
            }
            foreach (DB::table('game_scores')->where('user_id', $user->id)->where('day', $day)->pluck('game') as $key) {
                $done[$slugOf[$key] ?? strtok((string) $key, '.')] = 1;
            }
            foreach (DB::table('arcade_scores')->where('user_id', $user->id)->where('day', $day)->distinct()->pluck('slug') as $slug) {
                $done[$slug] = 1;
            }
            $done = array_intersect_key($done, $games);
        }

        return ['day' => $day, 'games' => $games, 'done' => array_keys($done), 'special' => self::special($day)['slug'] ?? null];
    }

    /** This month's stamps of a signed-in player. @return array{count:int,days:list<int>,today:bool,of:int} */
    public static function stamps(User $user, ?string $day = null): array
    {
        $day ??= ArcadeScores::day();
        $from = substr($day, 0, 8).'01';
        $days = DB::table('arcade_stamps')->where('user_id', $user->id)->whereBetween('day', [$from, Carbon::parse($from)->endOfMonth()->toDateString()])
            ->pluck('day')->map(fn ($d) => (int) substr((string) $d, 8, 2))->sort()->values()->all();

        return ['count' => count($days), 'days' => $days, 'today' => in_array((int) substr($day, 8, 2), $days, true), 'of' => (int) Carbon::parse($from)->daysInMonth];
    }

    /**
     * A signed-in player's stamp for today: one a day, only on a day that has tasks. Like the league's points this
     * rests on what the player's browser reports (a stamp wins nothing and is on no board).
     */
    public static function stamp(User $user): bool
    {
        if (! self::tasks()) {
            return false;
        }
        DB::table('arcade_stamps')->insertOrIgnore(['user_id' => $user->id, 'day' => ArcadeScores::day(), 'created_at' => now()]);

        return true;
    }

    // ---- পাঁচমিশালি ------------------------------------------------------------------------------------------------

    /** Does this game offer a short round for the mix? Its file says so: `short(stage, ctx) { … }` (docs/ARCADE.md). */
    public static function hasShort(array $g): bool
    {
        if ($g['classic'] || $g['kids'] || $g['kind'] === 'versus' || ! $g['ready']) {
            return false;
        }
        if (array_key_exists('short', $g)) {
            return (bool) $g['short'];   // a game's detail file may say it outright
        }
        $file = Arcade::scriptPath($g['slug']);
        if (! is_file($file)) {
            return false;
        }

        return (bool) Cache::rememberForever('hp.arcade.short3.'.$g['slug'].'.'.filemtime($file), fn () => self::exportsShort((string) file_get_contents($file)) ? 1 : 0);
    }

    /**
     * Does a game's file give `short` to hpArcade.mount: `short(stage, ctx) {`, `short: play(8)`, `short: (s, c) =>`,
     * or the bare name in the object (`{ init, short }`)? Only as a key of an object, never the word in a comment.
     */
    public static function exportsShort(string $js): bool
    {
        return (bool) preg_match('/^\s*short\s*[(:,]|[,{]\s*short\s*[(:,}]/m', $js);
    }

    /** Today's five, the same for everyone; null while fewer than five ready games offer a short round. @return ?list<array> */
    public static function mix(?string $day = null): ?array
    {
        $day ??= ArcadeScores::day();
        $games = array_values(array_filter(Arcade::ready(), fn ($g) => self::hasShort($g)));
        if (count($games) < self::MIX_ROUNDS) {
            return null;
        }
        $rand = new \App\Arcade\Rand(crc32('mix|'.$day));
        $picked = [];
        // five different games, from different shelves as far as the shelves allow
        $left = $games;
        while (count($picked) < self::MIX_ROUNDS && $left) {
            $used = array_column($picked, 'group');
            $fresh = array_values(array_filter($left, fn ($g) => ! in_array($g['group'], $used, true)));
            $from = $fresh ?: array_values($left);
            $g = $from[$rand->int(count($from))];
            $picked[] = $g;
            $left = array_filter($left, fn ($o) => $o['slug'] !== $g['slug']);
        }

        return $picked;
    }

    /**
     * The mix as a game for the score tables and its weekly board: a daily one (the day's first result counts, the
     * week adds up), 100 a round at most, and never a part of the league.
     */
    public static function mixGame(): array
    {
        return ['slug' => self::MIX, 'bn' => 'পাঁচমিশালি', 'en' => 'The Mix', 'group' => 'reflex', 'lang' => 'both', 'kind' => 'daily', 'rhythm' => 'daily', 'tier' => 'free', 'kids' => false,
            'pitch' => 'পাঁচটা খেলার পাঁচটা ছোট দান, পর পর। রোজ নতুন মিশেল, সবার একই।', 'pitch_en' => 'Five short rounds from five games, back to back. A new mix every day.',
            'colour' => 'red', 'tile' => '৫', 'minutes' => 5, 'ready' => self::mix() !== null, 'url' => Url::to('/khela/'.self::MIX), 'classic' => false, 'since' => null, 'how' => [], 'qa' => [],
            'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100 * self::MIX_ROUNDS, 'min_secs' => 30, 'per_sec' => 12, 'base' => 100], 'levels' => [], 'fun' => null, 'league' => false];
    }
}
