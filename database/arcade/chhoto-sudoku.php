<?php

/**
 * D494: ছোট সুডোকু (Mini Sudoku), daily: a 4×4 board (boxes of 2×2) or a 6×6 board (boxes of two rows by three columns).
 * A puzzle is made here from a seed: a full board is filled, then numbers are taken away one by one for as long as the
 * puzzle keeps EXACTLY ONE solution (`count` counts solutions, stopping at two). At সহজ and মাঝারি the puzzle must also
 * give way to the two beginner's steps alone (`singles`): a cell where only one number fits, or a number that has only
 * one place left in its row, column or box. The game itself: resources/js/arcade/games/chhoto-sudoku.js.
 */

/** [size, box height, box width, most givens (first stage of the পথ), fewest givens, must the two simple steps be enough] */
$rules = ['sohoj' => [4, 2, 2, 8, 6, true], 'majhari' => [6, 2, 3, 20, 15, true], 'kothin' => [6, 2, 3, 13, 10, false]];

/** the cells that see cell $i (same row, column or box), per board shape */
$peers = static function (int $n, int $bh, int $bw): array {
    static $kept = [];
    if (isset($kept[$n])) {
        return $kept[$n];
    }
    $out = [];
    for ($i = 0; $i < $n * $n; $i++) {
        $r = intdiv($i, $n);
        $c = $i % $n;
        $set = [];
        for ($j = 0; $j < $n * $n; $j++) {
            $r2 = intdiv($j, $n);
            $c2 = $j % $n;
            if ($j !== $i && ($r2 === $r || $c2 === $c || (intdiv($r2, $bh) === intdiv($r, $bh) && intdiv($c2, $bw) === intdiv($c, $bw)))) {
                $set[] = $j;
            }
        }
        $out[$i] = $set;
    }

    return $kept[$n] = $out;
};

/** the numbers that may still go into cell $i */
$fits = static function (array $g, int $i, int $n, array $peers): array {
    $used = [];
    foreach ($peers[$i] as $j) {
        $used[$g[$j]] = true;
    }
    $out = [];
    for ($v = 1; $v <= $n; $v++) {
        if (! isset($used[$v])) {
            $out[] = $v;
        }
    }

    return $out;
};

/** How many solutions, counted up to $limit. @param list<int> $g 0 = empty */
$count = static function (array $g, int $n, int $bh, int $bw, int $limit = 2) use ($peers, $fits): int {
    $p = $peers($n, $bh, $bw);
    $walk = static function (array $g) use (&$walk, $p, $n, $fits, $limit): int {
        $best = -1;
        $opts = [];
        foreach ($g as $i => $v) {
            if ($v === 0) {
                $o = $fits($g, $i, $n, $p);
                if ($best < 0 || count($o) < count($opts)) {
                    $best = $i;
                    $opts = $o;
                    if (count($o) < 2) {
                        break;
                    }
                }
            }
        }
        if ($best < 0) {
            return 1;
        }
        $found = 0;
        foreach ($opts as $v) {
            $g[$best] = $v;
            $found += $walk($g);
            if ($found >= $limit) {
                break;
            }
        }

        return $found;
    };

    return $walk($g);
};

/** Does the puzzle give way to the two simple steps alone? */
$singles = static function (array $g, int $n, int $bh, int $bw) use ($peers, $fits): bool {
    $p = $peers($n, $bh, $bw);
    $units = [];
    for ($k = 0; $k < $n; $k++) {
        $units[] = range($k * $n, $k * $n + $n - 1);
        $units[] = range($k, $n * $n - 1, $n);
    }
    for ($br = 0; $br < $n; $br += $bh) {
        for ($bc = 0; $bc < $n; $bc += $bw) {
            $u = [];
            for ($r = $br; $r < $br + $bh; $r++) {
                for ($c = $bc; $c < $bc + $bw; $c++) {
                    $u[] = $r * $n + $c;
                }
            }
            $units[] = $u;
        }
    }
    do {
        $moved = false;
        foreach ($g as $i => $v) {
            if ($v === 0 && count($o = $fits($g, $i, $n, $p)) === 1) {
                $g[$i] = $o[0];
                $moved = true;
            }
        }
        foreach ($units as $u) {
            for ($v = 1; $v <= $n; $v++) {
                $places = [];
                foreach ($u as $i) {
                    if ($g[$i] === $v) {
                        continue 2;
                    }
                    if ($g[$i] === 0 && in_array($v, $fits($g, $i, $n, $p), true)) {
                        $places[] = $i;
                    }
                }
                if (count($places) === 1) {
                    $g[$places[0]] = $v;
                    $moved = true;
                }
            }
        }
    } while ($moved);

    return ! in_array(0, $g, true);
};

/** @return array{0: array{n: int, bh: int, bw: int, g: string}, 1: string} the puzzle and its signature */
$make = static function (int $seed, string $level, int $stage = 0) use ($rules, $peers, $fits, $count, $singles): array {
    [$n, $bh, $bw, $most, $least, $simple] = $rules[$level];
    $r = new \App\Arcade\Rand($seed);
    $p = $peers($n, $bh, $bw);
    // the day's puzzle: the level's fewest givens, or one or two more; a stage of the পথ climbs from most to fewest
    $want = $stage ? $most - intdiv(($stage - 1) * ($most - $least + 1), 60) : $least + $r->int(2);
    for ($try = 0; $try < 300; $try++) {
        // a full board: fill cell by cell with the numbers in a shuffled order, stepping back when stuck
        $full = array_fill(0, $n * $n, 0);
        $fill = static function (int $i) use (&$fill, &$full, $n, $p, $fits, $r): bool {
            if ($i === $n * $n) {
                return true;
            }
            foreach ($r->shuffle($fits($full, $i, $n, $p)) as $v) {
                $full[$i] = $v;
                if ($fill($i + 1)) {
                    return true;
                }
            }
            $full[$i] = 0;

            return false;
        };
        $fill(0);
        $g = $full;
        $givens = $n * $n;
        foreach ($r->shuffle(range(0, $n * $n - 1)) as $i) {
            if ($givens <= $want) {
                break;
            }
            $was = $g[$i];
            $g[$i] = 0;
            if ($count($g, $n, $bh, $bw) !== 1 || ($simple && ! $singles($g, $n, $bh, $bw))) {
                $g[$i] = $was;
            } else {
                $givens--;
            }
        }
        if ($givens === $want) {
            return [['n' => $n, 'bh' => $bh, 'bw' => $bw, 'g' => implode('', $g)], implode('', $g)];
        }
    }
    throw new \RuntimeException('ছোট সুডোকু: no puzzle for seed '.$seed.' at '.$level);
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'ফাঁকা ঘরগুলো সংখ্যা দিয়ে ভরতে হবে, এমন করে যাতে কোনো সারিতে, কোনো স্তম্ভে আর মোটা দাগে ঘেরা কোনো খোপে একই সংখ্যা দু\'বার না আসে।',
        'একটা ফাঁকা ঘরে টোকা দিন, তারপর নিচের সংখ্যায়। ভুল মনে হলে অন্য সংখ্যা বসান বা "মুছুন" টিপুন। গাঢ় রঙের ঘরের সংখ্যাগুলো দেওয়া আছে, বদলায় না।',
        'একই সারি, স্তম্ভ বা খোপে একই সংখ্যা দু\'বার বসলে ঘর দুটোয় দাগ পড়ে আর একটা "হোঁচট" গোনা হয়।',
        'একটাও হোঁচট বা ইশারা ছাড়া শেষ করলে ১০০ পয়েন্ট আর তিনটে তারা। প্রতি হোঁচটে ১০ আর প্রতি ইশারায় ১৫ পয়েন্ট কমে (৩০-এর নিচে নামে না); হোঁচট আর ইশারা মিলিয়ে দুটো পর্যন্ত হলে দুটো তারা, তার বেশি হলে একটা।',
        '"ইশারা" বেছে রাখা ফাঁকা ঘরে ঠিক সংখ্যাটা বসিয়ে দেয়। রোজকার ছকের পরে "পথ" খুলুন: প্রতি স্তরে ষাটটা ছক।',
    ],
    'levels' => [
        'sohoj' => '৪×৪ ছক, সংখ্যা ১ থেকে ৪; ছ\'টা বা সাতটা সংখ্যা দেওয়া থাকে।',
        'majhari' => '৬×৬ ছক, সংখ্যা ১ থেকে ৬; পনেরো-ষোলোটা সংখ্যা দেওয়া থাকে, আর "এই ঘরে একটাই সংখ্যা বসে" ধরে এগোলেই মেলে।',
        'kothin' => '৬×৬ ছক, মাত্র দশ-এগারোটা সংখ্যা দেওয়া থাকে; কয়েক ধাপ আগে থেকে ভাবতে হয়।',
    ],
    'qa' => [
        ['প্রতিটা ছকের কি একটাই উত্তর?', 'হ্যাঁ। ছক বানানোর সময় কম্পিউটার গুনে দেখে ক\'টা উত্তর হয়; ঠিক একটা না হলে সেই ছক দেখানো হয় না। তাই আন্দাজে ভরার দরকার পড়ে না।'],
        ['ইংরেজি সংখ্যায় খেলা যায়?', 'যায়। খেলার উপরে "123" বোতামে টোকা দিলে বাংলা সংখ্যার বদলে ইংরেজি সংখ্যা দেখায়; আবার টোকা দিলে বাংলায় ফেরে। কম্পিউটারে কি-বোর্ডের সংখ্যা আর তীর-চিহ্নের বোতামও চলে।'],
        ['বড় ৯×৯ সুডোকু নেই কেন?', 'ফোনের পর্দায় আর দু-চার মিনিটের ফাঁকে ছোট ছকই আরাম দেয়। নিয়ম একই; ৬×৬ ছকের খোপ দু\'সারি আর তিন স্তম্ভের।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 4],
    'pool' => 'generated',
    'stages' => fn (string $level) => array_map(fn (int $k) => $make(crc32('sudoku-path|'.$level.'|'.$k) % 2147483647, $level, $k)[0], range(1, 60)),
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('chhoto-sudoku', $level, $day, fn (int $seed) => $make($seed, $level)),
    // for the tests
    'make' => $make,
    'count' => $count,
    'singles' => $singles,
];
