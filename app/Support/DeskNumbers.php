<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * D512 (owner approved): numbers the desk did not show. (1) The খেলাঘর game by game: how often each game was begun,
 * finished and shared (arcade_plays, counted for everyone, signed in or not) and how many signed-in players kept a
 * score (arcade_scores), today, in seven days and in thirty. (2) Growth: new members, and who joined, confirmed and
 * left each of the two mailing lists. Read-only; nothing here changes anything. Days are Kolkata days.
 */
final class DeskNumbers
{
    /** @return array{0:string,1:string,2:string} today, the first of the last seven days, the first of the last thirty */
    private static function days(): array
    {
        $now = now('Asia/Kolkata');

        return [$now->toDateString(), $now->copy()->subDays(6)->toDateString(), $now->copy()->subDays(29)->toDateString()];
    }

    /**
     * One row a game that was played in the last thirty days, most played first, and the totals.
     *
     * @return array{rows: list<array{slug:string,name:string,today:int,week:int,month:int,finished:int,shared:int,players:int}>,
     *     total: array{today:int,week:int,month:int,finished:int,shared:int,players:int}}
     */
    public static function arcade(): array
    {
        [$today, $week, $month] = self::days();
        $rows = [];
        $blank = ['today' => 0, 'week' => 0, 'month' => 0, 'finished' => 0, 'shared' => 0, 'players' => 0];
        foreach (DB::table('arcade_plays')->where('day', '>=', $month)->get(['day', 'slug', 'event', 'n']) as $r) {
            $day = substr((string) $r->day, 0, 10);
            $rows[$r->slug] ??= $blank;
            if ($r->event === 'start') {
                $rows[$r->slug]['month'] += (int) $r->n;
                $rows[$r->slug]['week'] += $day >= $week ? (int) $r->n : 0;
                $rows[$r->slug]['today'] += $day === $today ? (int) $r->n : 0;
            } elseif ($r->event === 'finish') {
                $rows[$r->slug]['finished'] += (int) $r->n;
            } elseif ($r->event === 'share') {
                $rows[$r->slug]['shared'] += (int) $r->n;
            }
        }
        // signed-in players who kept a score: one person counts once a game, however many days or levels
        foreach (DB::table('arcade_scores')->where('day', '>=', $month)->select('slug', 'user_id')->distinct()->get() as $r) {
            $rows[$r->slug] ??= $blank;
            $rows[$r->slug]['players']++;
        }
        $games = Arcade::all();
        $out = [];
        foreach ($rows as $slug => $row) {
            $out[] = ['slug' => (string) $slug, 'name' => isset($games[$slug]) ? Arcade::name($games[$slug], app()->getLocale() === 'en' ? 'en' : 'bn') : (string) $slug] + $row;
        }
        usort($out, fn ($a, $b) => [$b['month'], $b['players'], $a['slug']] <=> [$a['month'], $a['players'], $b['slug']]);
        $total = $blank;
        foreach ($out as $row) {
            foreach (['today', 'week', 'month', 'finished', 'shared'] as $k) {
                $total[$k] += $row[$k];
            }
        }
        $total['players'] = (int) DB::table('arcade_scores')->where('day', '>=', $month)->distinct()->count('user_id');

        return ['rows' => $out, 'total' => $total];
    }

    /**
     * New members and the two mailing lists, in seven days and in thirty: [7 days, 30 days] each.
     * "left" on the magazine's list is a row now unsubscribed or bounced that last changed in the period (the list
     * keeps no separate day for leaving); on the printables list it is the day of leaving itself.
     *
     * @return array{members: array{0:int,1:int}, letters: array<string, array{0:int,1:int}>, printables: array<string, array{0:int,1:int}>,
     *     lettersNow: int, printablesNow: int}
     */
    public static function growth(): array
    {
        $now = now('Asia/Kolkata');
        $from = [$now->copy()->subDays(6)->startOfDay()->utc(), $now->copy()->subDays(29)->startOfDay()->utc()];
        $both = fn (callable $count) => [(int) $count($from[0]), (int) $count($from[1])];

        return [
            'members' => $both(fn (Carbon $a) => DB::table('users')->where('created_at', '>=', $a)->count()),
            'letters' => [
                'joined' => $both(fn (Carbon $a) => DB::table('newsletter_subscribers')->where('created_at', '>=', $a)->count()),
                'confirmed' => $both(fn (Carbon $a) => DB::table('newsletter_subscribers')->where('consented_at', '>=', $a)->count()),
                'left' => $both(fn (Carbon $a) => DB::table('newsletter_subscribers')->whereIn('status', ['unsubscribed', 'bounced'])->where('updated_at', '>=', $a)->count()),
            ],
            'printables' => [
                'joined' => $both(fn (Carbon $a) => DB::table('printable_subscribers')->where('created_at', '>=', $a)->count()),
                'confirmed' => $both(fn (Carbon $a) => DB::table('printable_subscribers')->where('consented_at', '>=', $a)->count()),
                'left' => $both(fn (Carbon $a) => DB::table('printable_subscribers')->where('unsubscribed_at', '>=', $a)->count()),
            ],
            'lettersNow' => (int) \App\Models\NewsletterSubscriber::query()->where('suppressed', false)->whereNotNull('consented_at')->where('status', 'subscribed')->count(),
            'printablesNow' => (int) \App\Models\PrintableSubscriber::query()->where('status', 'subscribed')->whereNotNull('consented_at')->count(),
        ];
    }
}
