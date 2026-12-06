<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * D393: US holidays, worked out from the rules (no list to keep up to date).
 *
 * Federal holidays: the eleven in 5 U.S.C. 6103(a). When one falls on a Saturday, federal employees have the Friday
 * before off; on a Sunday, the Monday after (5 U.S.C. 6103(b) and Executive Order 11582). That is the "observed" day.
 * New Year's Day on a Saturday is therefore observed on 31 December of the year before (OPM's rule), so a year's list
 * can include a day observed for the next year's New Year.
 *
 * Other days are popular observances printed on most US calendars; they are not days off. Easter is the Western
 * (Gregorian) date, by the anonymous Gregorian algorithm (Meeus/Jones/Butcher).
 */
final class UsHolidays
{
    /** key => [name, how it is set, the law's name when it differs] */
    public const FEDERAL = [
        'new-year' => ['New Year\'s Day', 'January 1'],
        'mlk' => ['Martin Luther King Jr. Day', 'Third Monday in January', 'Birthday of Martin Luther King, Jr.'],
        'washington' => ['Presidents\' Day', 'Third Monday in February', 'Washington\'s Birthday'],
        'memorial' => ['Memorial Day', 'Last Monday in May'],
        'juneteenth' => ['Juneteenth', 'June 19', 'Juneteenth National Independence Day'],
        'independence' => ['Independence Day', 'July 4'],
        'labor' => ['Labor Day', 'First Monday in September'],
        'columbus' => ['Columbus Day', 'Second Monday in October'],
        'veterans' => ['Veterans Day', 'November 11'],
        'thanksgiving' => ['Thanksgiving Day', 'Fourth Thursday in November'],
        'christmas' => ['Christmas Day', 'December 25'],
    ];

    /** key => [name, how it is set] */
    public const OTHER = [
        'groundhog' => ['Groundhog Day', 'February 2'],
        'valentine' => ['Valentine\'s Day', 'February 14'],
        'st-patrick' => ['St. Patrick\'s Day', 'March 17'],
        'easter' => ['Easter Sunday', 'Sunday after the first full moon of spring (church reckoning)'],
        'earth' => ['Earth Day', 'April 22'],
        'mother' => ['Mother\'s Day', 'Second Sunday in May'],
        'father' => ['Father\'s Day', 'Third Sunday in June'],
        'halloween' => ['Halloween', 'October 31'],
        'christmas-eve' => ['Christmas Eve', 'December 24'],
        'new-year-eve' => ['New Year\'s Eve', 'December 31'],
    ];

    /**
     * The federal holidays of a year, in date order.
     *
     * @return list<array{key:string, name:string, rule:string, legal:?string, date:CarbonImmutable, observed:CarbonImmutable}>
     */
    public static function federal(int $year): array
    {
        $out = [];
        foreach (self::FEDERAL as $key => $h) {
            $date = self::date($key, $year);
            $out[] = ['key' => $key, 'name' => $h[0], 'rule' => $h[1], 'legal' => $h[2] ?? null, 'date' => $date, 'observed' => self::observed($date)];
        }

        return $out;
    }

    /**
     * The other days of a year, in date order.
     *
     * @return list<array{key:string, name:string, rule:string, date:CarbonImmutable}>
     */
    public static function other(int $year): array
    {
        $out = [];
        foreach (self::OTHER as $key => $h) {
            $out[] = ['key' => $key, 'name' => $h[0], 'rule' => $h[1], 'date' => self::date($key, $year)];
        }
        usort($out, fn ($a, $b) => $a['date'] <=> $b['date']);

        return $out;
    }

    /**
     * Every marked day of a year, by 'Y-m-d': [[name, 'federal' | 'observed' | 'other'], ...]. An observed day that falls
     * in this year for next year's New Year (31 December) is included.
     */
    public static function byDay(int $year, bool $others = true): array
    {
        $days = [];
        foreach ([...self::federal($year), ...array_filter(self::federal($year + 1), fn ($h) => $h['observed']->year === $year)] as $h) {
            if ($h['date']->year === $year) {
                $days[$h['date']->toDateString()][] = [$h['name'], 'federal'];
            }
            if (! $h['observed']->eq($h['date']) && $h['observed']->year === $year) {
                $days[$h['observed']->toDateString()][] = [$h['name'].($h['date']->year !== $year ? ' '.$h['date']->year : '').' (observed)', 'observed'];
            }
        }
        if ($others) {
            foreach (self::other($year) as $h) {
                $days[$h['date']->toDateString()][] = [$h['name'], 'other'];
            }
        }
        ksort($days);

        return $days;
    }

    /** The day off: Saturday → the Friday before, Sunday → the Monday after. */
    public static function observed(CarbonImmutable $d): CarbonImmutable
    {
        return match ($d->dayOfWeek) {
            6 => $d->subDay(),
            0 => $d->addDay(),
            default => $d,
        };
    }

    public static function date(string $key, int $year): CarbonImmutable
    {
        $d = fn (int $m, int $day) => CarbonImmutable::create($year, $m, $day, 0, 0, 0, 'UTC');

        return match ($key) {
            'new-year' => $d(1, 1),
            'mlk' => self::nth($year, 1, 1, 3),
            'washington' => self::nth($year, 2, 1, 3),
            'memorial' => self::last($year, 5, 1),
            'juneteenth' => $d(6, 19),
            'independence' => $d(7, 4),
            'labor' => self::nth($year, 9, 1, 1),
            'columbus' => self::nth($year, 10, 1, 2),
            'veterans' => $d(11, 11),
            'thanksgiving' => self::nth($year, 11, 4, 4),
            'christmas' => $d(12, 25),
            'groundhog' => $d(2, 2),
            'valentine' => $d(2, 14),
            'st-patrick' => $d(3, 17),
            'easter' => self::easter($year),
            'earth' => $d(4, 22),
            'mother' => self::nth($year, 5, 0, 2),
            'father' => self::nth($year, 6, 0, 3),
            'halloween' => $d(10, 31),
            'christmas-eve' => $d(12, 24),
            'new-year-eve' => $d(12, 31),
        };
    }

    /** The n-th given weekday (0 = Sunday) of a month. */
    private static function nth(int $year, int $month, int $weekday, int $n): CarbonImmutable
    {
        $first = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'UTC');

        return $first->addDays(($weekday - $first->dayOfWeek + 7) % 7 + 7 * ($n - 1));
    }

    /** The last given weekday of a month. */
    private static function last(int $year, int $month, int $weekday): CarbonImmutable
    {
        $end = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'UTC')->endOfMonth()->startOfDay();

        return $end->subDays(($end->dayOfWeek - $weekday + 7) % 7);
    }

    /** Western Easter Sunday (the anonymous Gregorian algorithm). */
    public static function easter(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'UTC');
    }
}
