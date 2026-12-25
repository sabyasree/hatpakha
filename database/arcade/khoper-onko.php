<?php

/**
 * D494: খোপের অঙ্ক (Cage Sums). A square grid: each row and each column holds every number once; the grid is cut into
 * cages (খোপ), and the numbers in a cage must make the cage's number with its sign. Made here from a seed: a full
 * grid is drawn first, cut into cages, and the puzzle is kept only when a search over ALL fillings finds exactly one
 * (count() below stops at two). The game: resources/js/arcade/games/khoper-onko.js.
 */

/** Does a complete cage make its number? */
$holds = function (string $op, int $want, array $vals): bool {
    return match ($op) {
        '=' => $vals[0] === $want,
        '+' => array_sum($vals) === $want,
        '*' => array_product($vals) === $want,
        '-' => count($vals) === 2 && abs($vals[0] - $vals[1]) === $want,
        '/' => count($vals) === 2 && min($vals) > 0 && max($vals) === $want * min($vals),
        default => false,
    };
};

/** How many fillings the puzzle has, counted up to $stop. */
$count = function (array $p, int $stop = 2) use ($holds): int {
    $n = $p['n'];
    $cageOf = [];
    foreach ($p['cages'] as $k => $cage) {
        foreach ($cage['cells'] as $i) {
            $cageOf[$i] = $k;
        }
    }
    $grid = array_fill(0, $n * $n, 0);
    $found = 0;
    $go = function (int $i) use (&$go, &$grid, &$found, $n, $p, $cageOf, $holds, $stop): void {
        if ($found >= $stop) {
            return;
        }
        if ($i === $n * $n) {
            $found++;

            return;
        }
        $r = intdiv($i, $n);
        $c = $i % $n;
        $cage = $p['cages'][$cageOf[$i]];
        for ($v = 1; $v <= $n; $v++) {
            for ($k = 0; $k < $c; $k++) {
                if ($grid[$r * $n + $k] === $v) {
                    continue 2;
                }
            }
            for ($k = 0; $k < $r; $k++) {
                if ($grid[$k * $n + $c] === $v) {
                    continue 2;
                }
            }
            $grid[$i] = $v;
            $vals = [];
            $full = true;
            foreach ($cage['cells'] as $j) {
                if ($j <= $i) {
                    $vals[] = $grid[$j];
                } else {
                    $full = false;
                }
            }
            $ok = $full ? $holds($cage['op'], $cage['v'], $vals)
                : ($cage['op'] === '+' ? array_sum($vals) < $cage['v'] : ($cage['op'] === '*' ? $cage['v'] % array_product($vals) === 0 : true));
            if ($ok) {
                $go($i + 1);
            }
            $grid[$i] = 0;
        }
    };
    $go(0);

    return $found;
};

/** Do the numbers of a shuffled 0…n-1 go up by one same step all the way (counted round)? */
$even = function (array $order, int $n): bool {
    $step = (($order[1] - $order[0]) % $n + $n) % $n;
    for ($i = 2; $i < $n; $i++) {
        if ((($order[$i] - $order[$i - 1]) % $n + $n) % $n !== $step) {
            return false;
        }
    }

    return true;
};

/** @return array{0: array{n: int, cages: list<array{cells: list<int>, op: string, v: int}>}, 1: string} */
$make = function (int $seed, string $level) use ($count, $even): array {
    $rand = new \App\Arcade\Rand($seed);
    // size, the largest cage, the signs for a cage of two, how many single cells (given numbers) at most
    [$n, $big, $ops, $singles] = ['sohoj' => [3, 3, ['+', '-'], 2], 'majhari' => [4, 3, ['+', '-', '*'], 2], 'kothin' => [5, 4, ['+', '-', '*', '/'], 1]][$level] ?? [3, 2, ['+'], 2];
    for ($try = 0; $try < 900; $try++) {
        // a full grid: the cyclic square with its rows, columns and numbers shuffled
        $rows = $rand->shuffle(range(0, $n - 1));
        $cols = $rand->shuffle(range(0, $n - 1));
        $sym = $rand->shuffle(range(1, $n));
        // not a give-away: a square whose rows (or columns) are each the one before moved along by the same step
        // (12345 / 51234 / 45123 …) is read off at a glance. A 3×3 is always of that kind, so the rule starts at 4.
        if ($n >= 4 && ($even($rows, $n) || $even($cols, $n))) {
            continue;
        }
        $grid = [];
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                $grid[] = $sym[($rows[$r] + $cols[$c]) % $n];
            }
        }
        // cut into cages: each grows from a free cell through free neighbours
        $cageOf = array_fill(0, $n * $n, -1);
        $cages = [];
        foreach ($rand->shuffle(range(0, $n * $n - 1)) as $start) {
            if ($cageOf[$start] >= 0) {
                continue;
            }
            $cells = [$start];
            $cageOf[$start] = count($cages);
            $size = $rand->between(2, $big);
            while (count($cells) < $size) {
                $near = [];
                foreach ($cells as $i) {
                    foreach ([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$dr, $dc]) {
                        $r = intdiv($i, $n) + $dr;
                        $c = $i % $n + $dc;
                        if ($r >= 0 && $r < $n && $c >= 0 && $c < $n && $cageOf[$r * $n + $c] < 0) {
                            $near[] = $r * $n + $c;
                        }
                    }
                }
                if (! $near) {
                    break;
                }
                $next = $rand->pick($near);
                $cageOf[$next] = count($cages);
                $cells[] = $next;
            }
            sort($cells);
            $cages[] = $cells;
        }
        if (count(array_filter($cages, fn ($c) => count($c) === 1)) > $singles) {
            continue;
        }
        $out = [];
        foreach ($cages as $cells) {
            $vals = array_map(fn ($i) => $grid[$i], $cells);
            if (count($cells) === 1) {
                $op = '=';
            } elseif (count($cells) === 2) {
                $can = array_values(array_filter($ops, fn ($o) => $o !== '/' || max($vals) % min($vals) === 0));
                // a division that works is kept more often than chance: it is the rarest sign
                $op = in_array('/', $can, true) && $rand->int(2) === 0 ? '/' : $rand->pick($can);
            } else {
                $op = in_array('*', $ops, true) && $rand->int(3) === 0 ? '*' : '+';
            }
            $v = match ($op) {
                '=' => $vals[0], '+' => array_sum($vals), '*' => array_product($vals), '-' => abs($vals[0] - $vals[1]), '/' => intdiv(max($vals), min($vals)),
            };
            $out[] = ['cells' => $cells, 'op' => $op, 'v' => $v];
        }
        usort($out, fn ($a, $b) => $a['cells'][0] <=> $b['cells'][0]);
        $p = ['n' => $n, 'cages' => $out];
        if ($count($p) === 1) {
            return [$p, json_encode($out)];
        }
    }

    throw new \RuntimeException('no cage puzzle for seed '.$seed);
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'ছকের প্রতিটা সারিতে আর প্রতিটা কলামে প্রতিটা সংখ্যা ঠিক একবার বসবে: ৩×৩ ছকে ১, ২, ৩; ৪×৪ ছকে ১ থেকে ৪; ৫×৫ ছকে ১ থেকে ৫।',
        'ছকটা কয়েকটা খোপে ভাগ করা। খোপের কোণে একটা সংখ্যা আর একটা চিহ্ন লেখা: খোপের ঘরগুলোর সংখ্যা দিয়ে সেই হিসেবে ওই ফল হতে হবে। যেমন "৭+" মানে খোপের সংখ্যাগুলোর যোগফল ৭।',
        '"−" আর "÷" খোপে সব সময় দুটো ঘর: বড়টা থেকে ছোটটা বিয়োগ, বা বড়টাকে ছোটটা দিয়ে ভাগ। এক ঘরের খোপে সংখ্যাটা আগে থেকেই বসানো থাকে।',
        'ঘরে টোকা দিন, তারপর নিচের বোতাম থেকে সংখ্যা। একই সারি বা কলামে একই সংখ্যা দু\'বার বসলে দুটোর নিচেই লাল ঢেউ-দাগ পড়ে; খোপ ভরে হিসেব মিললে খোপের লেখায় ✓ পড়ে, না মিললে লেখাটা লাল হয়।',
        'প্রতিটা খোপ মোটা দাগে ঘেরা একটা টুকরো: ভেতরের ঘরগুলো গায়ে গায়ে লাগা, মাঝে শুধু সরু ফুটকি-দাগ; দুটো খোপের মাঝে ফাঁক থাকে।',
        'পয়েন্ট সময় ধরে: সহজে ১ মিনিট, মাঝারিতে ৩ মিনিট, কঠিনে ৭ মিনিটের মধ্যে মেলালে ১০০ পয়েন্ট আর তিনটে তারা; তার দ্বিগুণ সময়ের মধ্যে দুটো তারা, আরও দেরিতে একটা। পয়েন্ট ৪০-এর নিচে নামে না। পথে একবারও লাল দাগ না পড়লে শেষে লেখা থাকে "নিখুঁত ছক"।',
        'রোজকার ধাঁধার পরে "পথ" খুলুন: প্রতি ধাপে ষাটটা করে ছক।',
    ],
    'levels' => [
        'sohoj' => '৩×৩ ছক, সংখ্যা ১ থেকে ৩; খোপে শুধু যোগ আর বিয়োগ, দু-একটা সংখ্যা আগে থেকে বসানো।',
        'majhari' => '৪×৪ ছক, সংখ্যা ১ থেকে ৪; যোগ, বিয়োগের সঙ্গে গুণও, খোপ তিন ঘর পর্যন্ত।',
        'kothin' => '৫×৫ ছক, সংখ্যা ১ থেকে ৫; যোগ, বিয়োগ, গুণ, ভাগ চার রকমই, খোপ চার ঘর পর্যন্ত, আগে থেকে বসানো সংখ্যা বড়জোর একটা।',
    ],
    'qa' => [
        ['প্রতিটা ছকের কি একটাই সমাধান?', 'হ্যাঁ। ছক বানানোর পর কম্পিউটার সম্ভাব্য সব ভরাট খুঁজে দেখে; ঠিক একটা পাওয়া গেলে তবেই ছকটা রাখা হয়। তাই আন্দাজ লাগে না, যুক্তি দিয়েই পুরোটা হয়।'],
        ['একটা খোপে কি একই সংখ্যা দু\'বার বসতে পারে?', 'পারে, যদি ঘর দুটো একই সারিতে বা একই কলামে না থাকে। বাঁকা (কোণ-ঘোরা) খোপে এমন হতে পারে।'],
        ['কোথা থেকে শুরু করব?', 'আগে থেকে বসানো সংখ্যা আর ছোট খোপ দিয়ে। যেমন ৩×৩ ছকে "৫+" খোপে ২ আর ৩ ছাড়া কিছু বসে না; ৪×৪ ছকে "৪÷"-তে শুধু ১ আর ৪।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 4],
    'pool' => 'generated',
    'make' => $make,
    'even' => $even,
    'count' => $count,
    'stages' => fn (string $level) => array_map(fn (int $n) => $make(crc32('khop-path|'.$level.'|'.$n) % 2147483647, $level)[0], range(1, 60)),
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('khoper-onko', $level, $day, fn (int $seed) => $make($seed, $level)),
];
