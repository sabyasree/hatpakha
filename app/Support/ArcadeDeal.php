<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * D494, PLAN 2 (D: "no same words will come back soon"): one dealer for every DAILY game of the খেলাঘর, over one
 * ledger (arcade_used).
 *
 *  - An answer dealt by ANY word game is not dealt again by ANY word game for KEEP_AWAY days (the same for questions).
 *  - A game never deals an item twice until its own list is used up; then the items dealt least come first.
 *  - A generated puzzle (math, logic) is made from the day's seed; one whose signature was dealt in the last
 *    PUZZLE_DAYS days is made again from the next seed.
 *  - The older games' answers (অক্ষর সাজাও, ধাঁধা) are written into the same ledger, so a new word game stays away from them.
 *
 * What a day was dealt never changes: the ledger is read first. Endless games do not come here: each player has a
 * shuffled bag in their own browser (ctx.bag in resources/js/arcade/shell.js).
 */
final class ArcadeDeal
{
    public const KEEP_AWAY = 180;

    public const PUZZLE_DAYS = 365;

    /** PLAN 2 (D3): a daily game ships only with a list that lasts this many days per level; an endless word or quiz game with this many items per level. */
    public const MIN_DAILY_DAYS = 365;

    public const MIN_ENDLESS_ITEMS = 300;

    /** PLAN 2 (D4): the desk is warned when a list has fewer days left than this. */
    public const WARN_DAYS = 60;

    public const KINDS = ['word', 'question', 'puzzle'];

    public static function norm(string $item): string
    {
        $item = trim($item);

        return class_exists(\Normalizer::class) ? (\Normalizer::normalize($item, \Normalizer::FORM_C) ?: $item) : $item;
    }

    public static function hash(string $item): string
    {
        return sha1(self::norm($item));
    }

    /**
     * The day's $n items of a game and level, from its checked list.
     *
     * @param  list<mixed>  $pool  the game's list; items are strings or arrays
     * @param  callable|null  $text  the text an item is known by (its answer); default: the item itself, or its first element
     * @return list<mixed> items of $pool
     */
    public static function daily(string $slug, string $level, string $day, string $kind, array $pool, int $n = 1, ?callable $text = null): array
    {
        $text ??= fn ($item) => is_array($item) ? (string) reset($item) : (string) $item;
        $byHash = [];
        foreach ($pool as $item) {
            $byHash[self::hash($text($item))] ??= $item;
        }
        if (! $byHash || $n < 1 || ! in_array($kind, self::KINDS, true)) {
            return [];
        }
        $n = min($n, count($byHash));
        $dealt = fn () => array_values(array_filter(array_map(fn ($h) => $byHash[$h] ?? null,
            DB::table('arcade_used')->where(['game' => $slug, 'level' => $level, 'day' => $day])->orderBy('id')->pluck('hash')->all())));
        $have = $dealt();
        if (count($have) >= $n) {
            return array_slice($have, 0, $n);
        }
        if ($kind === 'word') {
            self::noteClassics($day);
        }
        // how often this game has dealt each item: the least-dealt come first (a list used up starts again)
        $mine = DB::table('arcade_used')->where(['game' => $slug, 'level' => $level])->where('day', '!=', $day)->groupBy('hash')->selectRaw('hash, count(*) as n')->pluck('n', 'hash')->all();
        // what any game of this kind dealt lately, with the day it did
        $from = Carbon::parse($day)->subDays(self::KEEP_AWAY)->toDateString();
        $lately = DB::table('arcade_used')->where('kind', $kind)->where('day', '>', $from)->whereIn('hash', array_keys($byHash))
            ->groupBy('hash')->selectRaw('hash, max(day) as last')->pluck('last', 'hash')->map(fn ($d) => substr((string) $d, 0, 10))->all();
        $taken = array_flip(array_map(fn ($item) => self::hash($text($item)), $have));
        $order = array_keys(array_diff_key($byHash, $taken));
        $seed = $slug.'|'.$level.'|'.$day;
        usort($order, fn ($a, $b) => [isset($lately[$a]) ? 1 : 0, $lately[$a] ?? '', (int) ($mine[$a] ?? 0), sha1($seed.$a)]
            <=> [isset($lately[$b]) ? 1 : 0, $lately[$b] ?? '', (int) ($mine[$b] ?? 0), sha1($seed.$b)]);
        // not lately anywhere and least dealt here first; if the list is too short for that, the longest-rested ones
        $fresh = array_values(array_filter($order, fn ($h) => ! isset($lately[$h])));
        usort($fresh, fn ($a, $b) => [(int) ($mine[$a] ?? 0), sha1($seed.$a)] <=> [(int) ($mine[$b] ?? 0), sha1($seed.$b)]);
        $pick = array_slice(array_merge($fresh, array_values(array_diff($order, $fresh))), 0, $n - count($have));
        foreach ($pick as $h) {
            DB::table('arcade_used')->insertOrIgnore(['kind' => $kind, 'game' => $slug, 'level' => $level, 'day' => $day, 'hash' => $h, 'item' => mb_substr(self::norm($text($byHash[$h])), 0, 190)]);
        }

        return array_slice($dealt(), 0, $n);
    }

    /**
     * The day's generated puzzle. $make(int $seed) returns [the puzzle, its signature]; a signature dealt by this game
     * in the last year is made again from the next seed (PLAN 2, D5). The day's seed is kept, so the puzzle never changes.
     *
     * @return mixed the puzzle
     */
    public static function puzzle(string $slug, string $level, string $day, callable $make): mixed
    {
        $base = self::seed($slug, $level, $day);
        $row = DB::table('arcade_used')->where(['game' => $slug, 'level' => $level, 'day' => $day, 'kind' => 'puzzle'])->first();
        if ($row && preg_match('/^seed:(\d+)\|/', (string) $row->item, $m)) {
            return $make((int) $m[1])[0];
        }
        $from = Carbon::parse($day)->subDays(self::PUZZLE_DAYS)->toDateString();
        $puzzle = null;
        for ($try = 0; $try < 20; $try++) {
            $seed = ($base + $try * 7919) % 2147483647;
            [$puzzle, $signature] = $make($seed);
            $hash = self::hash($slug.'|'.$signature);
            if ($try === 19 || ! DB::table('arcade_used')->where(['kind' => 'puzzle', 'game' => $slug, 'hash' => $hash])->where('day', '>', $from)->exists()) {
                DB::table('arcade_used')->insertOrIgnore(['kind' => 'puzzle', 'game' => $slug, 'level' => $level, 'day' => $day, 'hash' => $hash, 'item' => 'seed:'.$seed.'|'.mb_substr((string) $signature, 0, 160)]);
                break;
            }
        }
        // two visitors at the same second: the first row written is the day's puzzle
        $row = DB::table('arcade_used')->where(['game' => $slug, 'level' => $level, 'day' => $day, 'kind' => 'puzzle'])->orderBy('id')->first();

        return $row && preg_match('/^seed:(\d+)\|/', (string) $row->item, $m) ? $make((int) $m[1])[0] : $puzzle;
    }

    /** The day's seed of a game and level: the same for everyone. */
    public static function seed(string $slug, string $level, string $day): int
    {
        return (int) (hexdec(substr(sha1('hp-arcade|'.$slug.'|'.$level.'|'.$day), 0, 8)) % 2147483647);
    }

    /**
     * The older word games under the same ledger: the day's অক্ষর সাজাও words and ধাঁধা answers, and on the first call
     * the KEEP_AWAY days before it, so their recent answers count from the start.
     */
    public static function noteClassics(string $day): void
    {
        if (Cache::get('hp.arcade.classics.'.$day)) {
            return;
        }
        $first = ! DB::table('arcade_used')->where('game', 'shobdo')->exists();
        try {
            for ($i = $first ? self::KEEP_AWAY : 0; $i >= 0; $i--) {
                $d = Carbon::parse($day, 'Asia/Kolkata')->subDays($i);
                $rows = [];
                foreach (WordGame::day($d)['words'] ?? [] as $w) {
                    $rows[] = ['shobdo', '', (string) ($w['answer'] ?? '')];
                }
                foreach (['easy' => 'dhadha', 'hard' => 'dhadha-kothin'] as $lv => $game) {
                    foreach (WordGame::riddle($d, $lv)['words'] ?? [] as $w) {
                        $rows[] = [$game, '', (string) ($w['answer'] ?? '')];
                    }
                }
                foreach ($rows as [$game, $level, $word]) {
                    if ($word !== '') {
                        DB::table('arcade_used')->insertOrIgnore(['kind' => 'word', 'game' => $game, 'level' => $level, 'day' => $d->toDateString(), 'hash' => self::hash($word), 'item' => mb_substr(self::norm($word), 0, 190)]);
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);   // the older games' lists are theirs: a fault there never stops a new game's deal
        }
        Cache::put('hp.arcade.classics.'.$day, 1, 90000);
    }

    /** How many days a list still lasts for a game and level that deals $perDay items a day, before any item comes back. */
    public static function daysLeft(string $slug, string $level, int $poolSize, int $perDay = 1): int
    {
        $used = (int) DB::table('arcade_used')->where(['game' => $slug, 'level' => $level])->distinct()->count('hash');

        return intdiv(max(0, $poolSize - ($used % max(1, $poolSize))), max(1, $perDay));
    }

    /**
     * D495 (PLAN 2, D4): the lists that will run out: every ready daily game that names its list ('pool' in its file)
     * and has fewer than WARN_DAYS days left at a level before an item would come back. For /desk → আজকের কাজ.
     *
     * @return list<array{slug:string,name:string,level:string,days:int}>
     */
    public static function low(): array
    {
        return Cache::remember('hp.arcade.low.'.ArcadeScores::day(), 3600, function () {
            $out = [];
            foreach (Arcade::playable() as $g) {
                if ($g['kind'] !== 'daily' || ! is_callable($g['pool'] ?? null)) {
                    continue;
                }
                foreach (Arcade::levels($g) as $level) {
                    $days = self::daysLeft($g['slug'], $level, (int) $g['pool']($level), max(1, (int) ($g['per_day'] ?? 1)));
                    if ($days < self::WARN_DAYS) {
                        $out[] = ['slug' => $g['slug'], 'name' => $g['bn'], 'level' => $level, 'days' => $days];
                    }
                }
            }

            return $out;
        });
    }

    /**
     * PLAN 5 (4): the day's dealing, done once by the scheduler just after midnight (routes/console.php) so that no
     * reader's page view has to do it: every daily game's puzzle for the day is dealt and kept, and the older games'
     * words go into the ledger. A page that is opened before this ran deals the same puzzle itself (it is seeded).
     */
    public static function nightly(?string $day = null): int
    {
        $day ??= ArcadeScores::day();
        $n = 0;
        foreach (Arcade::playable() as $g) {
            if ($g['kind'] === 'daily') {
                rescue(fn () => \App\Http\Controllers\ArcadeController::data($g, $day), null, true);
                $n++;
            }
        }
        rescue(fn () => self::noteClassics($day), null, true);
        self::warm($day);

        return $n;
    }

    /**
     * D496: nothing is made on a reader's visit that can be made before it. Every game's পথ of stages (kept for ever,
     * but a release clears the cache; ধাপে ধাপে's list takes about 2.5 seconds to make) and every game's data for
     * the day. Run by the deploy before the site comes back up (`hatpakha:arcade-warm`) and by the nightly dealing.
     * What is already kept costs one cache read. @return array{0:int,1:int} stage lists, day's data
     */
    public static function warm(?string $day = null): array
    {
        $day ??= ArcadeScores::day();
        $stages = $days = 0;
        foreach (Arcade::playable() as $g) {
            if (is_callable($g['stages'] ?? null)) {
                $stages += rescue(fn () => \App\Http\Controllers\ArcadeController::stages($g), null, true) ? 1 : 0;
            }
            if (is_callable($g['data'] ?? null)) {
                $days += rescue(fn () => \App\Http\Controllers\ArcadeController::data($g, $day), null, true) !== null ? 1 : 0;
            }
        }

        return [$stages, $days];
    }
}
