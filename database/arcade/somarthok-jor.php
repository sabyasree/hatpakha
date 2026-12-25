<?php

/**
 * D494: সমার্থক-জোড় (Synonym Pairs), an endless game: a board of words, tap the two that mean the same.
 * Pairs: database/content/arcade/synonyms-bn.php only (school সমার্থক sets; nothing invented).
 *
 * One game without levels: that list has 92 everyday pairs, 387 school-book pairs and 281 literary ones, and only
 * the middle group alone would meet the 300-items rule. So the three groups are one pool of 758 (two loose pairs are left out) and the run itself
 * climbs through them: everyday pairs on the first boards, school-book words next, literary words after that.
 *
 * Words that are tied to each other anywhere in the list (জল: পানি, জল: বারি, সমুদ্র: বারিধি …) are given one family
 * number here; the game never puts two pairs of one family on a board, so a board has one way to pair it up.
 * The browser gets a day's slice (40 + 100 + 70 pairs); the slice moves on every day.
 * The game itself: resources/js/arcade/games/somarthok-jor.js.
 */
$pairs = function (): array {
    static $made = null;
    if ($made !== null) {
        return $made;
    }
    $all = require database_path('content/arcade/synonyms-bn.php');
    $nfc = fn (string $s): string => \Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s;
    // families: words joined by any pair
    $top = [];
    $find = function (string $w) use (&$top, &$find): string {
        $top[$w] ??= $w;

        return $top[$w] === $w ? $w : $top[$w] = $find($top[$w]);
    };
    foreach ($all as $rows) {
        foreach ($rows as [$a, $b]) {
            $top[$find($nfc($a))] = $find($nfc($b));
        }
    }
    $ids = [];
    $made = [];
    // D496, the play-test: অঙ্গ is a limb, not the body (দেহ = শরীর is the clean pair), and খুব = ভীষণ is loose talk only
    $loose = ['শরীর|অঙ্গ' => true, 'খুব|ভীষণ' => true];
    foreach ($all as $level => $rows) {
        foreach ($rows as [$a, $b]) {
            $a = $nfc($a);
            $b = $nfc($b);
            if (isset($loose[$a.'|'.$b])) {
                continue;
            }
            $made[$level][] = [$a, $b, $ids[$find($a)] ??= count($ids) + 1];
        }
        usort($made[$level], fn ($x, $y) => strcmp($x[0].$x[1], $y[0].$y[1]));
    }

    return $made;
};
$slices = ['sohoj' => 40, 'majhari' => 100, 'kothin' => 70];

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'ছকের শব্দগুলোর মধ্যে একই মানের দুটো শব্দ খুঁজে পরপর টোকা দিন: যেমন "রাস্তা" আর "পথ"। ঠিক হলে জোড়াটা মিলিয়ে যায়।',
        'ঘড়িতে ৬০ সেকেন্ড। গোটা ছক মিলিয়ে ফেললে সময় বাড়ে (প্রথম দুই ছকে ৫ সেকেন্ড, পরের তিনটেয় ৪, তারপর ৩) আর নতুন ছক আসে। ভুল জোড়ায় ২ সেকেন্ড কাটে।',
        'প্রতি জোড়ায় ১০ পয়েন্ট; পরপর ঠিক হলে প্রতি বার ২ করে বাড়তি (১০ পর্যন্ত)। ছক মেলালে ২০, একটাও ভুল না করে মেলালে ৪০।',
        'খেলা ধাপে ধাপে কঠিন হয়: প্রথমে তিন জোড়া রোজকার শব্দ, তারপর চার, পাঁচ, ছয় জোড়া আর বইয়ের ভাষার শব্দ; চার নম্বর ছক থেকে কবিতার ভাষার শব্দও আসে। পাঁচ নম্বর ছক থেকে একটা "একা" শব্দ থাকে, যার জোড়া নেই।',
        '১০ জোড়ায় একটা তারা, ২২ জোড়ায় দুটো, ৩৬ জোড়ায় তিনটে। এক দফায় একই শব্দ দু\'বার আসে না।',
    ],
    'qa' => [
        ['এই খেলায় সহজ-মাঝারি-কঠিন স্তর নেই কেন?', 'কারণ খেলাটা নিজেই সহজ থেকে কঠিনে ওঠে: প্রথম ছকগুলোয় রোজকার শব্দ (জল-পানি), পরে স্কুলের বইয়ের শব্দ (রাত-রজনী), তারপর কবিতার ভাষার শব্দ (সূর্য-দিবাকর)। আলাদা স্তর করলে সহজ স্তরে শব্দ কম পড়ত।'],
        ['একটা শব্দের কি দুটো জোড়া হতে পারে?', 'এক ছকে নয়। যে শব্দগুলো তালিকায় একে অন্যের সমার্থক (যেমন জল, পানি, বারি, নীর), সেই পরিবারের একটাই জোড়া এক ছকে থাকে। তাই প্রতিটা ছক মেলানোর উপায় একটাই।'],
        ['শব্দগুলো কোথা থেকে নেওয়া?', 'স্কুলের ব্যাকরণ বইয়ে যে সমার্থক শব্দ পড়ানো হয়, সেখান থেকে হাতে বাছা ৭৫৮টা জোড়া। রোজ তার একটা অংশ আসে; পুরো তালিকা ঘুরে না গেলে একই জোড়া ফেরে না।'],
    ],
    // a pair gives at most 20 and a clean board 40 more; even at a pair a second that is under 35 a second
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 20000, 'min_secs' => 5, 'per_sec' => 40, 'base' => 100],
    'pool' => fn (string $level) => array_sum(array_map('count', $pairs())),
    'pool_kind' => 'word',
    'data' => function (string $day, string $level) use ($pairs, $slices) {
        $n = max(0, (int) floor((strtotime($day) - strtotime('2026-12-25')) / 86400));
        $out = [];
        foreach ($slices as $tier => $size) {
            $list = (new \App\Arcade\Rand(crc32('somarthok|'.$tier)))->shuffle($pairs()[$tier]);
            for ($i = 0; $i < $size; $i++) {
                $out[$tier[0]][] = $list[($n * $size + $i) % count($list)];
            }
        }

        return $out;
    },
    'pairs' => $pairs,   // for the test
];
