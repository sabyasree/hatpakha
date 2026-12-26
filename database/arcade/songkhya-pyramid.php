<?php

/**
 * D494: সংখ্যার পিরামিড (Number Pyramid). Every brick is the sum of the two bricks under it; some bricks are given,
 * the player fills the rest. Made here from a seed and proved before it is kept:
 *  - সহজ and মাঝারি: the pyramid can be finished one brick at a time (two known bricks of a three always give the third);
 *  - কঠিন: that step-by-step way gets stuck, yet the given bricks still allow exactly one pyramid (the bricks are
 *    whole-number sums of the bottom row, and the given ones pin every bottom brick: full rank).
 * The game: resources/js/arcade/games/songkhya-pyramid.js. Rows are listed from the top; null is an empty brick.
 */
$binom = fn (int $n, int $k): int => $k < 0 || $k > $n ? 0 : (int) round(array_product(range(1, max(1, $n))) / (array_product(range(1, max(1, $k))) * array_product(range(1, max(1, $n - $k)))));

/** Fill what follows one brick at a time. @return list<list<?int>> */
$steps = function (array $rows): array {
    do {
        $moved = false;
        for ($r = 0; $r < count($rows) - 1; $r++) {
            for ($c = 0; $c <= $r; $c++) {
                $top = $rows[$r][$c];
                $a = $rows[$r + 1][$c];
                $b = $rows[$r + 1][$c + 1];
                if ($top === null && $a !== null && $b !== null) {
                    $rows[$r][$c] = $a + $b;
                    $moved = true;
                } elseif ($top !== null && $a === null && $b !== null) {
                    $rows[$r + 1][$c] = $top - $b;
                    $moved = true;
                } elseif ($top !== null && $a !== null && $b === null) {
                    $rows[$r + 1][$c + 1] = $top - $a;
                    $moved = true;
                }
            }
        }
    } while ($moved);

    return $rows;
};

/** How many bottom bricks the given bricks pin down (the rank of their sums over the bottom row). */
$rank = function (array $rows) use ($binom): int {
    $n = count($rows);
    $m = [];
    foreach ($rows as $r => $line) {
        foreach ($line as $c => $v) {
            if ($v !== null) {
                $height = $n - 1 - $r;   // 0 at the bottom
                $m[] = array_map(fn ($j) => $binom($height, $j - $c), range(0, $n - 1));
            }
        }
    }
    $rank = 0;
    for ($col = 0; $col < $n; $col++) {
        $pivot = null;
        for ($i = $rank; $i < count($m); $i++) {
            if ($m[$i][$col] !== 0) {
                $pivot = $i;
                break;
            }
        }
        if ($pivot === null) {
            continue;
        }
        [$m[$rank], $m[$pivot]] = [$m[$pivot], $m[$rank]];
        for ($i = $rank + 1; $i < count($m); $i++) {
            if ($m[$i][$col] !== 0) {
                $f = $m[$i][$col];
                $g = $m[$rank][$col];
                foreach ($m[$i] as $j => $x) {
                    $m[$i][$j] = $x * $g - $m[$rank][$j] * $f;   // fraction-free: whole numbers only
                }
            }
        }
        $rank++;
    }

    return $rank;
};

$full = fn (array $rows): bool => ! in_array(null, array_merge(...$rows), true);

/** @return array{0: array{rows: list<list<?int>>}, 1: string} */
$make = function (int $seed, string $level) use ($steps, $rank, $full): array {
    $rand = new \App\Arcade\Rand($seed);
    [$n, $top, $given] = ['sohoj' => [3, 9, 3], 'majhari' => [4, 12, 5], 'kothin' => [5, 15, 7]][$level] ?? [3, 9, 3];
    for ($try = 0; $try < 3000; $try++) {
        $rows = array_fill(0, $n, []);
        for ($c = 0; $c < $n; $c++) {
            $rows[$n - 1][$c] = $rand->between(1, $top);
        }
        for ($r = $n - 2; $r >= 0; $r--) {
            for ($c = 0; $c <= $r; $c++) {
                $rows[$r][$c] = $rows[$r + 1][$c] + $rows[$r + 1][$c + 1];
            }
        }
        $cells = [];
        foreach ($rows as $r => $line) {
            foreach ($line as $c => $v) {
                $cells[] = [$r, $c];
            }
        }
        $keep = array_slice($rand->shuffle($cells), 0, $given);
        $shown = array_map(fn ($line) => array_fill(0, count($line), null), $rows);
        foreach ($keep as [$r, $c]) {
            $shown[$r][$c] = $rows[$r][$c];
        }
        $inBase = count(array_filter($shown[$n - 1], fn ($v) => $v !== null));
        $stepwise = $full($steps($shown));
        if ($level === 'kothin') {
            // stuck by single steps, but pinned all the same
            if ($stepwise || $rank($shown) !== $n) {
                continue;
            }
        } elseif (! $stepwise || ($level === 'majhari' && $inBase > 2)) {
            continue;      // মাঝারি: not just adding upwards from a full bottom row
        }

        return [['rows' => $shown], json_encode($shown)];
    }

    throw new \RuntimeException('no pyramid for seed '.$seed);
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'পিরামিডের প্রতিটা ইটের সংখ্যা তার ঠিক নিচের দুটো ইটের যোগফল। কয়েকটা ইটে সংখ্যা লেখা আছে; বাকিগুলো ভরতে হবে।',
        'ফাঁকা ইটে টোকা দিন, তারপর নিচের বোতাম থেকে সংখ্যাটা লিখুন। ভুল লিখলে "মুছুন"। কম্পিউটারে সংখ্যার বোতাম আর তীর-চিহ্নও চলে।',
        'উপরের ইট জানা থাকলে বিয়োগ করে নিচেরটা বার করা যায়: উপরে ১২, নিচে একটা ৫ হলে অন্যটা ৭।',
        'কোনো তিনটে ইটের হিসেব না মিললে উপরের ইটটা গোলাপি হয়ে যায় আর তার কোণে ≠ দাগ পড়ে, সেটা আগে থেকে দেওয়া ইট হলেও। বাছা ইটের চারপাশে লাল-সাদা বেড় থাকে। সব ইট ভরে সব হিসেব মিললে খেলা শেষ।',
        'পয়েন্ট সময় ধরে: সহজে ৪৫ সেকেন্ড, মাঝারিতে ১০০ সেকেন্ড, কঠিনে ৪ মিনিটের মধ্যে মেলালে ১০০ পয়েন্ট আর তিনটে তারা; তার দ্বিগুণ সময়ের মধ্যে দুটো তারা, আরও দেরিতে একটা। পয়েন্ট ৪০-এর নিচে নামে না।',
        'রোজকার পিরামিডের পরে "পথ" খুলুন: প্রতি স্তরে ষাটটা করে পিরামিড।',
    ],
    'levels' => [
        'sohoj' => 'তিন সারির ছোট পিরামিড (৬টা ইট), নিচের সারিতে ১ থেকে ৯; একটা একটা করে যোগ-বিয়োগেই হয়ে যায়।',
        'majhari' => 'এক সারিতে চার (১০টা ইট), নিচের সারিতে ১ থেকে ১২; নিচের সারি পুরো দেওয়া থাকে না, তাই বিয়োগও লাগে।',
        'kothin' => 'পাঁচ সারি (১৫টা ইট), নিচের সারিতে ১ থেকে ১৫; শুধু ধাপে ধাপে যোগ-বিয়োগে আটকে যাবেন, একটা ইট ধরে নিয়ে ভেবে বার করতে হয়।',
    ],
    'qa' => [
        ['পিরামিডের কি একটাই সমাধান?', 'হ্যাঁ। পিরামিড বানানোর সময় কম্পিউটার পরখ করে নেয় যে দেওয়া ইটগুলো থেকে বাকি সব ইট একটাই ভাবে ঠিক হয়; না হলে সেই পিরামিড দেখানো হয় না।'],
        ['কঠিন স্তরে আটকে গেলে কী করব?', 'নিচের সারির একটা ফাঁকা ইটকে "ক" ধরে নিন, তারপর উপরের ইটগুলো ক দিয়ে লিখে যান; কোনো জানা ইটে পৌঁছলে ক-এর মান বেরিয়ে আসবে। খাতা-কলম নিলে সুবিধে হয়।'],
        ['ঋণাত্মক সংখ্যা বা শূন্য কি থাকে?', 'না। নিচের সারির সব সংখ্যা ১ বা তার বেশি, তাই পিরামিডের কোনো ইটেই শূন্য বা ঋণাত্মক সংখ্যা নেই।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 4],
    'pool' => 'generated',
    'make' => $make,
    'steps' => $steps,
    'rank' => $rank,
    'stages' => fn (string $level) => array_map(fn (int $n) => $make(crc32('pyramid-path|'.$level.'|'.$n) % 2147483647, $level)[0], range(1, 60)),
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('songkhya-pyramid', $level, $day, fn (int $seed) => $make($seed, $level)),
];
