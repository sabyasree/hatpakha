<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * D450 (owner: "check the numbers and tell me what to change"; only signed-in players were ever counted, so nobody
 * knew how many guests open a game, start it, finish it or share it). One total per day, game, step and
 * guest/member. No person and no address is kept. Shown in /desk → খেলা: কুইজ ও দল.
 */
final class GameCounts
{
    /** The games as their address says them, and "piece": the riddle shown under a piece. */
    public const GAMES = ['shobdo' => 'অক্ষর সাজাও', 'dhadha' => 'ধাঁধা', 'shobdojobdo' => 'শব্দজব্দ', 'probad' => 'প্রবাদ পূরণ', 'banan' => 'বানান যাচাই',
        'ek-shobde' => 'এক কথায় প্রকাশ', 'akshorjal' => 'অক্ষরজাল', 'quiz' => 'পত্রিকার কুইজ', 'lorai' => 'লড়াই', 'piece' => 'লেখার নিচের ধাঁধা'];

    /** open: the page was opened. start: the first tap in the game. finish: the result showed. share: a share button. tap: the riddle under a piece was tapped. */
    public const EVENTS = ['open', 'start', 'finish', 'share', 'tap'];

    /** "N people finished this game today" is shown to players only from this many (a small number discourages). */
    public const TELL_FROM = 25;

    public static function add(string $game, string $event, bool $member): void
    {
        if (! isset(self::GAMES[$game]) || ! in_array($event, self::EVENTS, true)) {
            return;
        }
        $key = ['day' => now('Asia/Kolkata')->toDateString(), 'game' => $game, 'event' => $event, 'member' => $member];
        DB::table('game_counts')->insertOrIgnore($key + ['n' => 0]);
        DB::table('game_counts')->where($key)->increment('n');
    }

    /**
     * The last $days days added up, per game. @return list<array{game: string, name: string, guest: array<string, int>, member: array<string, int>}>
     */
    public static function table(int $days = 7): array
    {
        $from = now('Asia/Kolkata')->subDays($days - 1)->toDateString();
        $sums = [];
        foreach (DB::table('game_counts')->where('day', '>=', $from)->get(['game', 'event', 'member', 'n']) as $r) {
            $who = $r->member ? 'member' : 'guest';
            $sums[$r->game][$who][$r->event] = ($sums[$r->game][$who][$r->event] ?? 0) + (int) $r->n;
        }
        $out = [];
        foreach (self::GAMES as $game => $name) {
            if (isset($sums[$game])) {
                $out[] = ['game' => $game, 'name' => $name, 'guest' => $sums[$game]['guest'] ?? [], 'member' => $sums[$game]['member'] ?? []];
            }
        }

        return $out;
    }

    /** How many browsers finished this game on a day (guests and members). */
    public static function finished(string $game, string $day): int
    {
        return (int) DB::table('game_counts')->where('day', $day)->where('game', $game)->where('event', 'finish')->sum('n');
    }
}
