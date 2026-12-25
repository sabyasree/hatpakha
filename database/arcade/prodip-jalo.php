<?php

/**
 * D494: প্রদীপ জ্বালো (Light the Lamps), a daily lights puzzle: a tap flips a lamp and the lamps beside it; light them all.
 * The puzzle is made here from a seed (a fully lit board, then some taps) and SOLVED here before it is shown: `solve`
 * tries every way of tapping the top row and "chases" the rest down the board, which finds every solution, so `par` is
 * truly the fewest taps. The game itself: resources/js/arcade/games/prodip-jalo.js.
 */

/** the cells a tap flips: itself and the lamps above, below, left and right */
$flip = static function (int $n, int $i): array {
    $r = intdiv($i, $n);
    $c = $i % $n;
    $out = [$i];
    if ($r > 0) {
        $out[] = $i - $n;
    }
    if ($r < $n - 1) {
        $out[] = $i + $n;
    }
    if ($c > 0) {
        $out[] = $i - 1;
    }
    if ($c < $n - 1) {
        $out[] = $i + 1;
    }

    return $out;
};

/** The shortest list of taps that lights every lamp, or null when there is none. @param list<int> $lit 1 = burning */
$solve = static function (int $n, array $lit) use ($flip): ?array {
    $best = null;
    for ($mask = 0; $mask < (1 << $n); $mask++) {
        $s = $lit;
        $taps = [];
        for ($i = 0; $i < $n * $n; $i++) {
            // the top row as the mask says; below it, a tap exactly where the lamp above is still dark
            if ($i < $n ? ($mask >> $i) & 1 : ! $s[$i - $n]) {
                $taps[] = $i;
                foreach ($flip($n, $i) as $j) {
                    $s[$j] ^= 1;
                }
            }
        }
        if (array_sum($s) === $n * $n && ($best === null || count($taps) < count($best))) {
            $best = $taps;
        }
    }

    return $best;
};

/** size of the board and the fewest taps a puzzle needs, from the first stage of the পথ to the last */
$rules = ['sohoj' => [3, 2, 4], 'majhari' => [4, 4, 6], 'kothin' => [5, 6, 10]];
/** the পথ climbs further than the day's puzzle: the most taps its last stages need */
$pathTop = ['sohoj' => 6, 'majhari' => 7, 'kothin' => 12];

/** @return array{0: array{n: int, lit: string, par: int}, 1: string} the puzzle and its signature */
$make = static function (int $seed, string $level, int $stage = 0) use ($flip, $solve, $rules, $pathTop): array {
    [$n, $lo, $hi] = $rules[$level];
    $hi = $stage ? $pathTop[$level] : $hi;
    $r = new \App\Arcade\Rand($seed);
    // the day's puzzle: anywhere in the level's range; a stage of the পথ: the range is climbed step by step
    // (the first stage is the level's easiest board, the second already one tap deeper: no run of two-tap boards)
    $want = $stage ? ($stage === 1 ? $lo : min($hi, $lo + 1 + intdiv(($stage - 2) * ($hi - $lo), 59))) : null;
    for ($try = 0; $try < 2000; $try++) {
        $s = array_fill(0, $n * $n, 1);
        foreach (array_slice($r->shuffle(range(0, $n * $n - 1)), 0, $want ?? $r->between($lo, $hi)) as $i) {
            foreach ($flip($n, $i) as $j) {
                $s[$j] ^= 1;
            }
        }
        $par = count($solve($n, $s) ?? []);
        if ($par >= $lo && $par <= $hi && ($want === null || $par === $want)) {
            return [['n' => $n, 'lit' => implode('', $s), 'par' => $par], $n.':'.implode('', $s)];
        }
    }
    throw new \RuntimeException('প্রদীপ জ্বালো: no puzzle for seed '.$seed.' at '.$level);
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'সব প্রদীপ জ্বালাতে হবে। একটা প্রদীপে টোকা দিলে সেটা আর তার উপরে, নিচে, ডাইনে, বাঁয়ের প্রদীপ উল্টে যায়: জ্বলন্তটা নেভে, নেভাটা জ্বলে।',
        'উপরে লেখা থাকে সবচেয়ে কম ক\'টা টোকায় হয়। ঠিক ততগুলো টোকায় মেলালে ১০০ পয়েন্ট আর তিনটে তারা।',
        'বেশি টোকা লাগলে প্রতি বাড়তি টোকায় ৫ পয়েন্ট কমে (৪০-এর নিচে নামে না); দুটো পর্যন্ত বাড়তি টোকায় দুটো তারা, তার বেশি হলে একটা।',
        'আটকে গেলে "ইশারা" টিপুন: কোন প্রদীপে টোকা দিলে কাজ এগোবে, দেখিয়ে দেবে। প্রতি ইশারায় ১০ পয়েন্ট কমে আর তিন তারা আর মেলে না। "গোড়া থেকে" টিপলে ছক আগের মতো হয়, টোকার হিসেবও নতুন করে শুরু।',
        'রোজকার ধাঁধার পরে "পথ" খুলুন: প্রতি স্তরে ষাটটা ধাপ। দ্বিতীয় ধাপ থেকেই টোকা বাড়তে থাকে, আর শেষের ধাপগুলো রোজকার ধাঁধার চেয়েও গভীর (সহজে ৬, মাঝারিতে ৭, কঠিনে ১২ টোকা পর্যন্ত)।',
    ],
    'levels' => [
        'sohoj' => '৩×৩ ছক, ন\'টা প্রদীপ; ২ থেকে ৪ টোকায় মেলে।',
        'majhari' => '৪×৪ ছক, ষোলোটা প্রদীপ; ৪ থেকে ৬ টোকা লাগে।',
        'kothin' => '৫×৫ ছক, পঁচিশটা প্রদীপ; ৬ থেকে ১০ টোকা লাগে।',
    ],
    'qa' => [
        ['সব ধাঁধাই কি মেলানো যায়?', 'হ্যাঁ। প্রতিটা ছক বানানোর পর কম্পিউটার নিজে সেটা মিলিয়ে দেখে আর সবচেয়ে কম ক\'টা টোকায় হয়, তা গুনে রাখে। যে ছক মেলে না, সেটা দেখানো হয় না।'],
        ['একই প্রদীপে দু\'বার টোকা দিলে কী হয়?', 'কিছুই বদলায় না: দ্বিতীয় টোকায় প্রথমটার কাজ মুছে যায়। তাই কোনও প্রদীপে একবারের বেশি টোকা দেওয়ার দরকার পড়ে না, আর কোনটা আগে কোনটা পরে, তাতে কিছু আসে যায় না।'],
        ['সবাই কি একই ধাঁধা পান?', 'হ্যাঁ। প্রতিটা স্তরে রোজ একটা করে ছক, সবার জন্য একই। নতুন ছক আসে রাত বারোটায় (ভারতের সময়)।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 1],
    'pool' => 'generated',
    // the পথ: sixty stages a level, no board twice (a small board has few easy puzzles: the next seed is tried)
    'stages' => function (string $level) use ($make) {
        $out = [];
        for ($n = 1; $n <= 60; $n++) {
            for ($try = 0; ; $try++) {
                [$p, $sig] = $make(crc32('prodip-path|'.$level.'|'.$n.'|'.$try) % 2147483647, $level, $n);
                if (! isset($out[$sig]) || $try > 200) {
                    $out[$sig] = $p;
                    break;
                }
            }
        }

        return array_values($out);
    },
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('prodip-jalo', $level, $day, fn (int $seed) => $make($seed, $level)),
    // for the tests: the generator and the solver
    'make' => $make,
    'solve' => $solve,
];
