<?php

namespace App\Support;

/**
 * D380 জমির মাপ: the units and their size in square feet. Only the fixed ones carry a number (the acre is the statute
 * acre, 43,560 sq ft; 1 শতক = 1/100 acre; the কাঠা of 720 sq ft, 16 ছটাক, 20 কাঠা = 1 বিঘা, as Bangladesh and West Bengal
 * documents use it). The বিঘা and the কানি differ from area to area, so the reader sets their own (resources/js/tools/land.js).
 * Sources (fact-checked 2026-12-05): teachers.gov.bd/blog/details/827048, legalseba.com; a chain of 100 links = 66 ft.
 */
final class LandUnits
{
    public const SQFT_PER_SQM = 10.763910416709722;   // 1 ft = 0.3048 m exactly

    /** key => [Bengali name, English name, square feet (null: set by the reader), group] */
    public const UNITS = [
        'shatak' => ['শতক (ডেসিমাল)', 'Decimal / Shatak', 435.6, 'common'],
        'katha' => ['কাঠা', 'Katha', 720, 'local'],
        'bigha' => ['বিঘা', 'Bigha', 14400, 'local'],
        'acre' => ['একর', 'Acre', 43560, 'common'],
        'sqft' => ['বর্গফুট', 'Square feet', 1, 'common'],
        'sqm' => ['বর্গমিটার', 'Square metre', self::SQFT_PER_SQM, 'common'],
        'chhatak' => ['ছটাক', 'Chhatak', 45, 'local'],
        'sqyd' => ['বর্গগজ', 'Square yard', 9, 'common'],
        'hectare' => ['হেক্টর', 'Hectare', 10000 * self::SQFT_PER_SQM, 'common'],
        'ojutangsho' => ['অযুতাংশ', 'Ojutangsho', 4.356, 'common'],
        'sqlink' => ['বর্গলিংক', 'Square link', 0.4356, 'common'],
        'kani' => ['কানি', 'Kani', null, 'kani'],
        'gonda' => ['গণ্ডা', 'Gonda', null, 'kani'],
        'kora' => ['কড়া', 'Kora', null, 'kani'],
    ];
}
