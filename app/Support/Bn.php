<?php

namespace App\Support;

/** Bengali formatting helpers. */
final class Bn
{
    /** Year as digits without a thousands separator (২০১৬, not ২,০১৬). */
    public static function year(int $y): string
    {
        return self::num((string) $y);
    }

    /** /desk in English (D45): digits stay 0-9. The public site never sets this. */
    public static bool $latin = false;

    public static function num(int|string $n): string
    {
        if (self::$latin) {
            return is_int($n) ? number_format($n) : (string) $n;
        }

        return strtr(is_int($n) ? number_format($n) : $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }

    public const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

    public static function date(?\DateTimeInterface $d): string
    {
        if (! $d) {
            return '';
        }
        // D272 (audit): the day as India sees it (stored times are UTC; 2am on the 5th in India is the 4th in UTC)
        $d = \Illuminate\Support\Carbon::instance($d)->setTimezone('Asia/Kolkata');

        return self::$latin   // D169: English pages say "12 November 2026"
            ? $d->format('j F Y')
            : self::num($d->format('j')).' '.self::MONTHS[(int) $d->format('n') - 1].' '.self::num($d->format('Y'));
    }

    /**
     * D487: a count as people say it, rounded down, for a sentence such as "দেড় হাজারের বেশি গল্প-কবিতা": below 100 the
     * number itself ("১৬টি"), then whole hundreds ("৩০০-র বেশি"), then half thousands in words up to ten thousand,
     * then whole thousands in digits. Always computed from the live count, never written by hand.
     */
    public static function moreThan(int $n): string
    {
        if ($n < 100) {
            return self::num((string) max(0, $n)).'টি';
        }
        if ($n < 1000) {
            return self::num((string) (intdiv($n, 100) * 100)).'-র বেশি';
        }
        if ($n >= 10000) {
            return self::num(intdiv($n, 1000) * 1000).'-এর বেশি';
        }
        $whole = [1 => 'এক', 2 => 'দু', 3 => 'তিন', 4 => 'চার', 5 => 'পাঁচ', 6 => 'ছয়', 7 => 'সাত', 8 => 'আট', 9 => 'নয়'];
        $t = intdiv($n, 1000);
        $half = ($n % 1000) >= 500;
        $words = match (true) {
            ! $half => $whole[$t].' হাজারের',
            $t === 1 => 'দেড় হাজারের',
            $t === 2 => 'আড়াই হাজারের',
            default => 'সাড়ে '.$whole[$t].' হাজারের',
        };

        return $words.' বেশি';
    }

    /**
     * D490: trim by whole letters. PHP's trim/rtrim/ltrim take their list byte by byte, so a list holding "।", "·"
     * or a dash also strips the last byte of ত, থ, ী, ও or ষ and leaves half a letter (an empty meta description).
     * Use these whenever the list holds anything outside ASCII.
     */
    public static function rtrim(string $s, string $chars): string
    {
        return (string) (preg_replace('/['.preg_quote($chars, '/').']+$/Du', '', $s) ?? $s);
    }

    public static function ltrim(string $s, string $chars): string
    {
        return (string) (preg_replace('/^['.preg_quote($chars, '/').']+/u', '', $s) ?? $s);
    }

    public static function trim(string $s, string $chars): string
    {
        return self::ltrim(self::rtrim($s, $chars), $chars);
    }
}
