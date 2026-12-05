<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * D359: Bengali festivals in English (/festivals/), for Bengalis abroad and anyone curious. The dates and times are the
 * same checked ones as the Bengali pages (D302/D308; nothing new is calculated or invented); this class only gives the
 * English words: each event's name, a short description of the festival, and the cities.
 */
final class FestivalEnglish
{
    /** The checked events (stored under their Bengali label) in English. */
    public const LABELS = [
        'পঞ্চমী তিথি' => 'Panchami tithi', 'চতুর্দশী তিথি' => 'Chaturdashi tithi', 'পূর্ণিমা তিথি' => 'Purnima (full moon) tithi',
        'পয়লা বৈশাখ (পশ্চিমবঙ্গ)' => 'Poila Boishakh (West Bengal)', 'ষষ্ঠী তিথি' => 'Shashthi tithi', 'বিশ্বকর্মা পুজোর দিন' => 'Vishwakarma Puja (West Bengal)',
        'মহালয়া (অমাবস্যা)' => 'Mahalaya (new moon)', 'ষষ্ঠী' => 'Maha Shashthi', 'মহাসপ্তমী' => 'Maha Saptami', 'মহাষ্টমী' => 'Maha Ashtami',
        'সন্ধিপুজো' => 'Sandhi Puja', 'মহানবমী' => 'Maha Navami', 'বিজয়া দশমী' => 'Vijaya Dashami', 'অমাবস্যা তিথি' => 'Amavasya (new moon) tithi',
        'দ্বিতীয়া তিথি' => 'Dwitiya tithi',
    ];

    /** A few plain sentences on each festival: what it is and how Bengalis keep it (well-known facts only). */
    public const ABOUT = [
        'saraswati' => 'Saraswati Puja honours Saraswati, the goddess of learning, music and the arts. Bengali homes, schools and colleges keep it on Vasant Panchami, the fifth day of the bright fortnight of the month of Magh. Students place their books before the goddess, and many small children write their first letters that day (hate khori).',
        'shiboratri' => 'Shivaratri, the great night of Shiva, falls on the fourteenth night of the dark fortnight of Phalgun. Many people fast through the day and keep watch at night, offering water, milk and bel leaves to Shiva.',
        'dol' => 'Dol Jatra (Dol Purnima) is Bengal\'s festival of colours, on the full moon of Phalgun, the same time as Holi. Krishna and Radha are placed on a swing (dol), and people smear each other with coloured powder (abir). In Santiniketan it is kept as Basanta Utsav, the spring festival Rabindranath Tagore began.',
        'boishakh' => 'Poila Boishakh is the first day of the Bengali year. Shops open new account books (haal khata), families wear new clothes, and there are songs, fairs and festive food. West Bengal follows the traditional almanac for the date; Bangladesh keeps it on 14 April.',
        'jamai' => 'Jamai Shashthi is the day Bengali families honour their sons-in-law (jamai). The mother-in-law keeps a fast for the family\'s well-being and then serves the son-in-law a feast. It falls on the sixth day of the bright fortnight of Jyeshtha.',
        'bishwokarma' => 'Vishwakarma Puja honours Vishwakarma, the divine architect and patron of craftsmen. In West Bengal it is kept on the last day of the month of Bhadra: factories, workshops and offices worship their tools and machines, and kites fill the sky.',
        'durga' => 'Durga Puja is the greatest festival of Bengal: five days, from Shashthi to Vijaya Dashami, celebrating the goddess Durga\'s victory over the demon Mahishasura and her yearly visit home. Mahalaya, a week earlier, marks the start of the festive fortnight. In 2021 UNESCO added Durga Puja in Kolkata to its list of the Intangible Cultural Heritage of Humanity.',
        'kojagori' => 'Kojagori Lakshmi Puja is held on the full moon after Durga Puja. Bengali homes worship Lakshmi, the goddess of wealth and good fortune. The name comes from "ko jagarti?", "who is awake?", the question Lakshmi is said to ask on that night.',
        'kali' => 'Kali Puja (Shyama Puja) is held on the new-moon night of the month of Kartik, the same night as Diwali in much of India. In Bengal the goddess Kali is worshipped through the night, with lamps and fireworks.',
        'bhaiphonta' => 'Bhai Phonta is the Bengali festival of brothers and sisters, two days after Kali Puja. Sisters put a mark (phonta) of sandalwood paste on their brothers\' foreheads and pray for their long life, and brothers give gifts in return. It is Bengal\'s form of Bhai Dooj.',
    ];

    /** The same cities as the Bengali pages, in English. */
    public const CITIES = [
        'Asia/Kolkata' => 'Kolkata', 'Asia/Dhaka' => 'Dhaka', 'Europe/London' => 'London', 'America/New_York' => 'New York',
        'America/Toronto' => 'Toronto', 'America/Los_Angeles' => 'California', 'Australia/Sydney' => 'Sydney', 'Asia/Dubai' => 'Dubai',
    ];

    /**
     * US readers (docs/US-READERS-PLAN.md item 2): the four mainland US time zones, each with the cities named on the
     * page. PHP's zone rules give each date its own daylight-saving offset (EDT in October, EST in February); never a
     * fixed offset.
     */
    public const USA = [
        'America/New_York' => ['Eastern', 'New York, New Jersey'], 'America/Chicago' => ['Central', 'Chicago, Houston'],
        'America/Denver' => ['Mountain', 'Denver'], 'America/Los_Angeles' => ['Pacific', 'Los Angeles, Bay Area'],
    ];

    /** Durga Puja's Mahalaya is a week before the puja: a summary of the puja's dates starts after it. */
    private const BEFORE = ['মহালয়া (অমাবস্যা)'];

    /** The festival page's title (at most 60 characters before " | হাতপাখা"): "USA" in it when there are US times to show. */
    public static function title(string $key, int $year, bool $timed): string
    {
        $name = FestivalPlan::PAGES[$key][1].' '.$year;
        if (! $timed) {   // a day, not a tithi time (Poila Boishakh, Vishwakarma Puja): the title it had (D359), when it fits
            $old = $name.' Date & Time: When Is '.FestivalPlan::PAGES[$key][1].' in '.$year.'?';

            return mb_strlen($old) <= 60 ? $old : $name.' Date & Time';
        }
        $what = count(FestivalPlan::FESTIVALS[$key][2]) > 1 ? 'Dates & Times' : 'Date & Time';

        return $name.' '.$what.' in USA and India';
    }

    /** "Wed 6 Oct 2027, 4:34 pm EDT": a moment in a US zone, with that date's own abbreviation (EDT/EST, CDT/CST…). */
    public static function us(CarbonInterface $t, string $zone = 'America/New_York'): string
    {
        $t = CarbonImmutable::instance($t)->setTimezone($zone);

        return $t->format('D j M Y, g:i a T');
    }

    /**
     * The festival pages for the US hub: this year's and next year's, in date order (FestivalPlan::livePages()).
     * Each has its Kolkata day and, for tithi festivals, the first start and last end of its main times (UTC moments).
     *
     * @return Collection<int, array{key: string, year: int, name: string, day: ?CarbonImmutable, from: ?CarbonInterface, to: ?CarbonInterface, url: string}>
     */
    public static function usaPages(): Collection
    {
        $live = FestivalPlan::livePages();
        $years = [(int) now()->year, (int) now()->year + 1];
        if (! $live->contains(fn ($p) => in_array($p[1], $years, true)) && $live->isNotEmpty()) {
            $years = [(int) $live->max(1)];   // between years with nothing checked yet: the latest year shown, so the page never disappears
        }

        return $live->filter(fn ($p) => in_array($p[1], $years, true))->values()->map(function ($p) {
            $rows = FestivalPlan::yearRows($p[0], $p[1]);
            $timed = $rows->filter(fn ($t) => $t->starts_at && $t->ends_at);
            $main = $timed->reject(fn ($t) => in_array($t->label, self::BEFORE, true));
            $main = $main->isNotEmpty() ? $main : $timed;
            // the puja's own first day, not Mahalaya's (a week before)
            $day = ($main->isNotEmpty() ? $main : $rows)->pluck('day')->filter()->min();

            return ['key' => $p[0], 'year' => $p[1], 'name' => FestivalPlan::PAGES[$p[0]][1], 'day' => $day ? CarbonImmutable::parse($day->toDateString()) : null,
                'from' => $main->min('starts_at'), 'to' => $main->max('ends_at'), 'url' => self::url($p[0], $p[1])];
        });
    }

    public static function url(?string $key = null, ?int $year = null): string
    {
        return Url::to('/festivals'.($key ? '/'.FestivalPlan::PAGES[$key][0].'-'.$year : ''));
    }

    public static function label(string $bn): string
    {
        return self::LABELS[$bn] ?? $bn;
    }

    /** "Sat 13 Feb 2027" or "Sat 13 Feb 2027, 5:12 am", in the given zone. */
    public static function show(CarbonInterface $t, bool $withTime = true, string $zone = 'Asia/Kolkata'): string
    {
        $t = CarbonImmutable::instance($t)->setTimezone($zone);

        return $t->format('D j M Y').($withTime ? ', '.$t->format('g:i a') : '');
    }
}
