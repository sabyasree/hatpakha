<?php

/**
 * D455 জমির মাপ: a page per pair of units (/land-measurement-converter/katha-to-bigha/). Every number on these pages is
 * worked out here from App\Support\LandUnits, the same sizes the tool uses (ToolLandingsTest checks each one); only the
 * amounts shown as examples are chosen by hand. 'preset' => ['from', 'to', 'value']: the tool opens with that sum done.
 */

use App\Support\LandUnits;
use App\Support\ToolLandings;

$n = fn (float|int $x) => ToolLandings::num($x);
// "= ০.০৫" when the four decimals shown are the whole number, "প্রায় ১.৬৫২৯" when they are rounded
$is = fn (float|int $x) => (abs(round($x, 4) - $x) < 1e-9 ? '' : 'প্রায় ').$n($x);
$sqft = fn (string $k) => LandUnits::UNITS[$k][2];
$kathaSqft = $n($sqft('katha'));
$bighaSqft = $n($sqft('bigha'));
$bighaKatha = $n($sqft('bigha') / $sqft('katha'));
$shatakSqft = $n($sqft('shatak'));
$acreSqft = $n($sqft('acre'));
$acreShatak = $n($sqft('acre') / $sqft('shatak'));

// page-slug word => [unit key, name, "in one …" form, "of …" form, Latin name, what the tool takes it to be, the same in a few words]
$units = [
    'katha' => ['katha', 'কাঠা', 'কাঠায়', 'কাঠার', 'Katha',
        "কাঠা ধরা হয়েছে {$kathaSqft} বর্গফুট, যেভাবে বাংলাদেশ আর পশ্চিমবঙ্গের কাগজপত্রে চলে", "কাঠা {$kathaSqft} বর্গফুট"],
    'bigha' => ['bigha', 'বিঘা', 'বিঘায়', 'বিঘার', 'Bigha',
        "বিঘা ধরা হয়েছে {$bighaKatha} কাঠা, অর্থাৎ {$bighaSqft} বর্গফুট", "বিঘা {$bighaKatha} কাঠা ({$bighaSqft} বর্গফুট)"],
    'decimal' => ['shatak', 'শতক', 'শতকে', 'শতকের', 'Decimal (Shotok)',
        "শতক (ডেসিমাল) হল একরের {$acreShatak} ভাগের ১, অর্থাৎ {$shatakSqft} বর্গফুট", "শতক {$shatakSqft} বর্গফুট"],
    'acre' => ['acre', 'একর', 'একরে', 'একরের', 'Acre',
        "একর হল {$acreSqft} বর্গফুট (আন্তর্জাতিক মাপ)", "একর {$acreSqft} বর্গফুট"],
    'square-feet' => ['sqft', 'বর্গফুট', 'বর্গফুটে', 'বর্গফুটের', 'Square Feet', null, null],
];

// from, to, the amounts worked out on the page
$pairs = [
    ['katha', 'bigha', [5, 10, 20, 40]],
    ['bigha', 'katha', [1, 2, 5, 10]],
    ['katha', 'decimal', [1, 2, 5, 10]],
    ['decimal', 'katha', [1, 5, 10, 33]],
    ['bigha', 'decimal', [1, 2, 5, 10]],
    ['decimal', 'bigha', [10, 33, 50, 100]],
    ['bigha', 'acre', [1, 3, 5, 10]],
    ['acre', 'bigha', [1, 2, 5, 10]],
    ['katha', 'square-feet', [1, 2, 5, 10]],
    ['square-feet', 'katha', [720, 1000, 1800, 3600]],
    ['decimal', 'square-feet', [1, 2, 5, 10]],
    ['square-feet', 'decimal', [500, 1000, 2000, 4356]],
    ['bigha', 'square-feet', [1, 2, 3, 5]],
    ['acre', 'decimal', [1, 2, 5, 10]],
    ['decimal', 'acre', [10, 25, 50, 100]],
    ['acre', 'square-feet', [0.5, 1, 2]],
];

$pages = [];
foreach ($pairs as [$a, $b, $samples]) {
    [$ka, $A, $inA, $ofA, $enA, $basisA, $briefA] = $units[$a];
    [$kb, $B, $inB, $ofB, $enB, $basisB, $briefB] = $units[$b];
    $sa = LandUnits::UNITS[$ka][2];
    $sb = LandUnits::UNITS[$kb][2];
    $one = $sa / $sb;    // 1 from-unit in to-units
    $back = $sb / $sa;   // 1 to-unit in from-units
    $basis = implode('; ', array_filter([$basisA, $basisB])).'।';
    $basis = 'এই হিসাবে '.$basis;
    // a relation is said from its whole side: "১ কাঠা = ৭২০ বর্গফুট", never "১ বর্গফুট = ০.০০১৪ কাঠা"
    $small = $one < 0.01;
    $rel = $small ? "{$is($back)} {$A} = ১ {$B}" : "১ {$A} = {$is($one)} {$B}";
    $relBack = $back < 0.01 ? "{$is($one)} {$B} = ১ {$A}" : "১ {$B} = {$is($back)} {$A}";
    $ask = $small ? "কত {$inA} ১ {$B}" : "১ {$inA} কত {$B}";
    $local = in_array('bigha', [$a, $b], true) || in_array('katha', [$a, $b], true);

    $faq = [
        ["{$ask}?", "{$rel}। {$basis}"],
        ["{$B} থেকে {$A} বার করব কীভাবে?", "{$ofB} সংখ্যাকে ".($back < 0.01 ? "{$is($one)} দিয়ে ভাগ" : "{$is($back)} দিয়ে গুণ")." করুন: {$relBack}। নয়তো ওপরে {$ofB} ঘরে সংখ্যাটা লিখুন, {$ofA} ঘরে উত্তর আসবে।"],
        in_array('bigha', [$a, $b], true)
            ? ['বিঘা কি সব জায়গায় একই মাপের?', "না, বিঘার মাপ এলাকাভেদে আলাদা। এই পাতার হিসাবে ১ বিঘা = {$bighaKatha} কাঠা = {$bighaSqft} বর্গফুট। আপনার এলাকায় কত শতকে এক বিঘা ধরা হয় জানা থাকলে “১ বিঘা = কত শতক” ঘরে লিখুন; তখন হিসাব সেই মাপে হবে।"]
            : ($local
                ? ["কাঠা কি সব জায়গায় {$kathaSqft} বর্গফুট?", "এই পাতার হিসাবে ১ কাঠা = {$kathaSqft} বর্গফুট, যেভাবে বাংলাদেশ আর পশ্চিমবঙ্গের কাগজপত্রে চলে। কোনো কোনো এলাকায় কাঠা আর বিঘার মাপ আলাদা চলে। আপনার এলাকার বিঘা কত শতক জানা থাকলে “১ বিঘা = কত শতক” ঘরে লিখুন; তখন কাঠা ধরা হবে সেই বিঘার {$bighaKatha} ভাগের ১।"]
                : (! in_array('decimal', [$a, $b], true) ? null : ['শতক আর ডেসিমাল কি একই মাপ?', "হ্যাঁ, একই মাপের দুই নাম। ১ শতক = ১ ডেসিমাল = একরের {$acreShatak} ভাগের ১ = {$shatakSqft} বর্গফুট।"])),
        ['দলিলের কাজে কি এই হিসাব চলবে?', 'হিসাবটা মিলিয়ে দেখার জন্য। জমি কেনাবেচা, নামজারি বা দলিলের কাজে সরকারি জরিপ আর দলিলে লেখা মাপই চূড়ান্ত।'],
    ];

    $pages[$a.'-to-'.$b] = [
        'title' => "{$A} থেকে {$B}: {$ask} · {$enA} to {$enB} Converter",
        'description' => "{$rel}। {$ofA} ঘরে সংখ্যা লিখুন, {$B} সঙ্গে সঙ্গে আসবে। হিসাব ".implode(', ', array_filter([$briefA, $briefB])).' ধরে।',
        'h1' => "{$A} থেকে {$B}",
        'lead' => "{$rel}। {$basis} নিচে {$ofA} ঘরে নিজের সংখ্যা লিখুন, {$B} সঙ্গে সঙ্গে আসবে।",
        'crumb' => "{$A} থেকে {$B}",
        'body' => [
            ["{$A} আর {$ofB} সম্পর্ক", [
                $basis,
                $small || $back < 0.01 ? "তাই {$rel}।" : "তাই {$rel}, আর {$relBack}।",
            ]],
            ["{$A} থেকে {$B}: কয়েকটা হিসাব", [
                array_map(fn ($v) => "{$n($v)} {$A} = {$is($v * $one)} {$B}", $samples),
                "অন্য সংখ্যা হলে ওপরে {$ofA} ঘরে লিখুন। {$ofB} ঘরে উত্তর আসবে, সঙ্গে একই জমির বাকি সব মাপ।",
            ]],
        ],
        'faq' => array_values(array_filter($faq)),
        'preset' => ['from' => $ka, 'to' => $kb, 'value' => $small ? $back : 1],   // ১ কাঠা, or ৭২০ বর্গফুট: the whole side
        // for ToolLandingsTest: what was worked out, to be checked against LandUnits
        'pair' => ['from' => $ka, 'to' => $kb, 'samples' => $samples],
    ];
}

return $pages;
