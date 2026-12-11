<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Carbon;

/**
 * Publishing rhythm: suggests the next free slot. Owner, 2026-12-11: "it is showing 1 piece in 1 day, change to 3-4
 * piece in 1 day": every day, four times (India time), one piece per slot. Only a suggestion; the editor can pick any
 * time. A slot counts as taken when a piece is scheduled or published within an hour of it, or is waiting for the
 * writer's OK with that time.
 */
final class Schedule
{
    /** Publishing days (all week since 2026-12-11; before: Monday, Wednesday, Friday). */
    public const DAYS = [Carbon::SUNDAY, Carbon::MONDAY, Carbon::TUESDAY, Carbon::WEDNESDAY, Carbon::THURSDAY, Carbon::FRIDAY, Carbon::SATURDAY];

    /** The day's slots, India time. */
    public const TIMES = ['09:00', '12:30', '16:00', '19:30'];

    public const PER_DAY = 4;

    public static function nextSlot(): Carbon
    {
        $tz = 'Asia/Kolkata';
        $day = now($tz)->startOfDay();
        $waiting = Post::where('status', 'confirm')->get()->map(fn (Post $p) => (string) ($p->pending_edits['at'] ?? ''))->filter()
            ->map(fn ($at) => Carbon::parse($at)->setTimezone($tz))->values();
        for ($i = 0; $i < 120; $i++, $day = $day->copy()->addDay()) {
            if (! in_array($day->dayOfWeek, self::DAYS, true)) {
                continue;
            }
            $times = Post::whereIn('status', ['scheduled', 'published'])
                ->whereBetween('published_at', [$day->copy()->utc(), $day->copy()->endOfDay()->utc()])->pluck('published_at')
                ->map(fn ($t) => Carbon::parse($t)->setTimezone($tz))->concat($waiting->filter(fn ($t) => $t->isSameDay($day)));
            foreach (self::slots($day) as $slot) {
                if ($slot->lt(now($tz)->addHour())) {
                    continue;
                }
                if (! $times->contains(fn ($t) => abs($t->diffInMinutes($slot, false)) < 60)) {
                    return $slot->utc();
                }
            }
        }

        return now()->addDay();
    }

    /** @return list<Carbon> the day's slots (India time) */
    public static function slots(Carbon $day): array
    {
        return array_map(fn ($t) => $day->copy()->setTimezone('Asia/Kolkata')->startOfDay()->setTimeFromTimeString($t), self::TIMES);
    }
}
