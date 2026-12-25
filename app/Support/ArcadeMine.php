<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * D495: "আমার খেলা" on the account page (PLAN 2, B): what a signed-in player has in the খেলাঘর. Everything is counted
 * fresh from the records (as the badges are, D178), so nothing can be handed out or lost by mistake, and nothing
 * here sends a message to anyone.
 */
final class ArcadeMine
{
    /** The collection's steps: the "সংগ্রাহক" badge (Badges) has the same three. */
    public const STEPS = [10, 25, 50];

    /**
     * Was this account playing before the খেলাঘর opened? One game_scores row dated before config('arcade.opened') is
     * enough. Computed, never stored and never messaged: the one-time badge "প্রথম দিনের খেলোয়াড়".
     */
    public static function firstDay(User $user): bool
    {
        $opened = (string) config('arcade.opened');

        return $opened !== '' && DB::table('game_scores')->where('user_id', $user->id)->where('day', '<', $opened)->exists();
    }

    /** Which of these players were here before the opening (for a mark beside a name). @return array<int, true> */
    public static function firstDayOf(array $userIds): array
    {
        $opened = (string) config('arcade.opened');
        if ($opened === '' || ! $userIds) {
            return [];
        }

        return DB::table('game_scores')->whereIn('user_id', $userIds)->where('day', '<', $opened)->distinct()->pluck('user_id')->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }

    /**
     * The collection: the games that can be played now, each marked tried or not. The older games count from
     * game_scores, so today's players do not start at zero.
     *
     * @return array{tried:int,total:int,games:list<array{game:array,tried:bool}>,next:?int,left:int}
     */
    public static function collection(User $user): array
    {
        $tried = array_flip(ArcadeScores::tried($user));
        $games = [];
        foreach (Arcade::ready() as $slug => $g) {
            $games[] = ['game' => $g, 'tried' => isset($tried[$slug])];
        }
        $n = count(array_filter($games, fn ($x) => $x['tried']));
        $total = count($games);
        $next = null;
        foreach (self::STEPS as $step) {
            if ($n < $step && $step <= $total) {
                $next = $step;
                break;
            }
        }

        return ['tried' => $n, 'total' => $total, 'games' => $games, 'next' => $next, 'left' => $next ? $next - $n : max(0, $total - $n)];
    }

    /**
     * A player's best in each game they tried. A new game: its best score by level (arcade_bests). An older game: the
     * best day's points and how many days it was played (game_scores).
     *
     * @return list<array{game:array,say:string,note:string,day:string,plays:int}>
     */
    public static function bests(User $user): array
    {
        $out = [];
        $bests = ArcadeScores::bests($user);
        $slugOf = [];
        foreach (Arcade::CLASSIC_KEYS as $slug => $keys) {
            $slugOf += array_fill_keys($keys, $slug);
        }
        $classic = [];
        foreach (DB::table('game_scores')->where('user_id', $user->id)->whereIn('game', array_keys($slugOf))->groupBy('game')
            ->selectRaw('game, max(points) as best, count(*) as n, max(day) as last')->get() as $r) {
            $slug = $slugOf[$r->game];
            $c = $classic[$slug] ?? ['best' => 0, 'n' => 0, 'last' => ''];
            $classic[$slug] = ['best' => max($c['best'], (int) $r->best), 'n' => $c['n'] + (int) $r->n, 'last' => max($c['last'], substr((string) $r->last, 0, 10))];
        }
        foreach (Arcade::ready() as $slug => $g) {
            if ($g['classic'] && isset($classic[$slug])) {
                $c = $classic[$slug];
                $out[] = ['game' => $g, 'say' => Bn::num((string) $c['best']).' পয়েন্ট', 'note' => 'এক দিনে সেরা · '.Bn::num((string) $c['n']).' বার খেলেছেন', 'day' => $c['last'], 'plays' => $c['n']];
            } elseif (! $g['classic'] && isset($bests[$slug])) {
                $levels = $bests[$slug];
                // the hardest level played is the one shown
                $level = collect(array_keys(Arcade::LEVELS))->reverse()->first(fn ($l) => isset($levels[$l])) ?? array_key_first($levels);
                $b = $levels[$level];
                $out[] = ['game' => $g, 'say' => ArcadeScores::say($g, $b['best']), 'note' => ($level !== '' && isset(Arcade::LEVELS[$level]) ? Arcade::LEVELS[$level][0].' · ' : '').Bn::date(Carbon::parse($b['day'])),
                    'day' => $b['day'], 'plays' => array_sum(array_column($levels, 'plays'))];
            }
        }
        usort($out, fn ($a, $b) => [$b['day'], $b['plays']] <=> [$a['day'], $a['plays']]);

        return $out;
    }

    /**
     * This month as a calendar: the days played (any daily game, old or new: one streak for the whole খেলাঘর), the
     * forgiven rest day of a week (D243) and the days made up (D330), and today.
     *
     * @return array{label:string,lead:int,days:list<array{n:int,state:string}>,streak:int,best:int}
     */
    public static function calendar(User $user): array
    {
        $now = now('Asia/Kolkata');
        $from = $now->copy()->startOfMonth();
        $played = DB::table('game_scores')->where('user_id', $user->id)->whereBetween('day', [$from->toDateString(), $now->copy()->endOfMonth()->toDateString()])
            ->distinct()->pluck('day')->map(fn ($d) => substr((string) $d, 0, 10))->flip();
        $streak = GameScores::streak($user);
        $rest = array_flip(array_merge($streak['rest'] ?? [], $streak['mended'] ?? []));
        $days = [];
        for ($d = 1; $d <= $now->daysInMonth; $d++) {
            $day = $from->copy()->day($d)->toDateString();
            $state = isset($played[$day]) ? 'played' : (isset($rest[$day]) ? 'rest' : ($d > $now->day ? 'ahead' : 'missed'));
            $days[] = ['n' => $d, 'state' => $state, 'today' => $d === $now->day];
        }

        return ['label' => Bn::MONTHS[$now->month - 1].' '.Bn::year($now->year), 'lead' => (int) $from->dayOfWeek, 'days' => $days, 'streak' => (int) $streak['now'], 'best' => (int) $streak['best']];
    }

    /** PLAN 3 (5): the seasons (months) a player took part in: any game finished in that month. Newest first. @return list<string> "2026-12" */
    public static function seasons(User $user): array
    {
        $months = [];
        foreach ([['game_scores', 'day'], ['arcade_scores', 'day']] as [$table, $col]) {
            foreach (DB::table($table)->where('user_id', $user->id)->distinct()->pluck($col) as $d) {
                $months[substr((string) $d, 0, 7)] = true;
            }
        }
        krsort($months);

        return array_values(array_filter(array_keys($months), fn ($m) => $m >= substr((string) config('arcade.opened') ?: '9999', 0, 7)));
    }
}
