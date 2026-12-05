<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * D377: an age as forms ask for it: whole years, then whole months, then days. A month is counted from the birth day
 * each time (31 January + 1 month = the last day of February), so the sum never drifts. A 29 February birthday falls
 * on 28 February in other years.
 */
final class Age
{
    /** @return array{y:int, m:int, d:int, days:int} */
    public static function between(CarbonImmutable $born, CarbonImmutable $on): array
    {
        $months = ($on->year - $born->year) * 12 + ($on->month - $born->month);
        if ($months > 0 && $born->addMonthsNoOverflow($months)->gt($on)) {
            $months--;
        }
        $months = max(0, $months);
        $d = (int) $born->addMonthsNoOverflow($months)->diffInDays($on);

        return ['y' => intdiv($months, 12), 'm' => $months % 12, 'd' => $d, 'days' => (int) $born->diffInDays($on)];
    }

    /** The next birthday on or after $on (today's, if it is today). */
    public static function nextBirthday(CarbonImmutable $born, CarbonImmutable $on): CarbonImmutable
    {
        $years = max(0, $on->year - $born->year);
        $next = $born->addYearsNoOverflow($years);
        if ($next->lt($on)) {
            $next = $born->addYearsNoOverflow($years + 1);
        }

        return $next;
    }
}
