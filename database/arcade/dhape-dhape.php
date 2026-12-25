<?php

/**
 * D494: ধাপে ধাপে (Number Path). One unbroken path through every cell of the grid, from 1 to the last number,
 * meeting the numbered cells in order. Made here from a seed: a path that fills the grid is drawn first, some of its
 * cells get numbers, and numbers are added until a search over ALL paths finds exactly one that fits (count() stops
 * at two). The game: resources/js/arcade/games/dhape-dhape.js. Cells are numbered row by row from 0.
 */
$near = function (int $i, int $n): array {
    $out = [];
    if ($i >= $n) {
        $out[] = $i - $n;
    }
    if ($i < $n * ($n - 1)) {
        $out[] = $i + $n;
    }
    if ($i % $n) {
        $out[] = $i - 1;
    }
    if ($i % $n < $n - 1) {
        $out[] = $i + 1;
    }

    return $out;
};

/** How many paths fill the grid from the first mark to the last, meeting the marks in order; counted up to $stop. */
$count = function (int $n, array $marks, int $stop = 2) use ($near): int {
    $total = $n * $n;
    $order = array_flip($marks);          // cell → which mark (0…)
    $last = count($marks) - 1;
    $seen = array_fill(0, $total, false);
    $seen[$marks[0]] = true;
    $found = 0;
    $adj = array_map(fn ($i) => $near($i, $n), range(0, $total - 1));
    $go = function (int $at, int $done, int $next) use (&$go, &$seen, &$found, $adj, $order, $last, $total, $marks, $stop): void {
        if ($found >= $stop) {
            return;
        }
        if ($done === $total) {
            $found += $next > $last ? 1 : 0;

            return;
        }
        // every cell not yet walked must still be reachable from here, and a dead-end cell (one way in, no way out)
        // can only be the last cell
        $stack = [$at];
        $reach = [$at => true];
        while ($stack) {
            $c = array_pop($stack);
            foreach ($adj[$c] as $d) {
                if (! $seen[$d] && ! isset($reach[$d])) {
                    $reach[$d] = true;
                    $stack[] = $d;
                }
            }
        }
        if (count($reach) - 1 !== $total - $done) {
            return;
        }
        foreach ($reach as $c => $_) {
            if ($c === $at || $c === $marks[$last]) {
                continue;
            }
            $ways = 0;
            foreach ($adj[$c] as $d) {
                if (! $seen[$d] || $d === $at) {
                    $ways++;
                }
            }
            if ($ways < 2) {
                return;      // one way in and no way out, and it is not the last cell
            }
        }
        foreach ($adj[$at] as $d) {
            if ($seen[$d]) {
                continue;
            }
            $mark = $order[$d] ?? null;
            if ($mark !== null && ($mark !== $next || ($mark === $last && $done !== $total - 1))) {
                continue;
            }
            $seen[$d] = true;
            $go($d, $done + 1, $mark === null ? $next : $next + 1);
            $seen[$d] = false;
        }
    };
    $go($marks[0], 1, 1);

    return $found;
};

/** @return array{0: array{n: int, marks: list<int>}, 1: string} */
$make = function (int $seed, string $level) use ($near, $count): array {
    $rand = new \App\Arcade\Rand($seed);
    [$n, $few, $most] = ['sohoj' => [4, 4, 7], 'majhari' => [5, 6, 9], 'kothin' => [6, 8, 12]][$level] ?? [4, 4, 7];
    $total = $n * $n;
    for ($try = 0; $try < 200; $try++) {
        // a snake through the grid, then shuffled by "backbite" turns: the path's end bites a neighbour and the tail flips
        $path = [];
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                $path[] = $r * $n + ($r % 2 ? $n - 1 - $c : $c);
            }
        }
        for ($k = 0; $k < $total * 12; $k++) {
            if ($rand->int(2)) {
                $path = array_reverse($path);
            }
            $end = $path[$total - 1];
            $to = $rand->pick($near($end, $n));
            $j = array_search($to, $path, true);
            if ($j < $total - 2) {
                $path = array_merge(array_slice($path, 0, $j + 1), array_reverse(array_slice($path, $j + 1)));
            }
        }
        // the two ends, and marks spread along the path; more are added (never next to another) until one path is left
        $at = [0, $total - 1];
        for ($k = 1; $k < $few - 1; $k++) {
            $at[] = (int) round($k * ($total - 1) / ($few - 1)) + $rand->between(-1, 1);
        }
        $at = array_values(array_unique($at));
        sort($at);
        while (true) {
            $marks = array_map(fn ($k) => $path[$k], $at);
            if ($count($n, $marks) === 1) {
                return [['n' => $n, 'marks' => $marks], json_encode($marks)];
            }
            if (count($at) >= $most) {
                break;
            }
            $free = array_values(array_filter(range(2, $total - 3), fn ($k) => ! in_array($k, $at, true) && ! in_array($k - 1, $at, true) && ! in_array($k + 1, $at, true)));
            if (! $free) {
                break;
            }
            $at[] = $rand->pick($free);
            sort($at);
        }
    }

    throw new \RuntimeException('no number path for seed '.$seed);
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'ছকের ১ লেখা ঘর থেকে শুরু করে একটানা একটা পথ টানুন, যেটা প্রতিটা ঘর ঠিক একবার ছুঁয়ে শেষ সংখ্যার ঘরে গিয়ে থামে।',
        'পথটা সংখ্যাগুলো পরপর ছুঁয়ে যাবে: ১, তারপর ২, তারপর ৩… পথ শুধু পাশের ঘরে যায় (উপর, নিচে, ডাইনে, বাঁয়ে), কোনাকুনি নয়।',
        'আঙুল টেনে পথ আঁকুন, বা পরের ঘরে টোকা দিন; একই সারিতে দূরের ঘরে টোকা দিলে পথ সোজা সেখান পর্যন্ত যায়। কম্পিউটারে তীর-চিহ্নের বোতাম।',
        'ভুল হলে পথের আগের কোনো ঘরে টোকা দিন: পথ সেখান পর্যন্ত গুটিয়ে আসবে। "এক ধাপ পিছোন" আর "গোড়া থেকে" বোতামও আছে।',
        'পয়েন্ট সময় ধরে: সহজে ৩০ সেকেন্ড, মাঝারিতে ৭৫ সেকেন্ড, কঠিনে আড়াই মিনিটের মধ্যে মেলালে ১০০ পয়েন্ট আর তিনটে তারা; তার দ্বিগুণ সময়ের মধ্যে দুটো তারা, আরও দেরিতে একটা। পয়েন্ট ৪০-এর নিচে নামে না।',
        'একবারও না পিছিয়ে পুরো পথ টানলে শেষে লেখা থাকে "এক টানে পথ": না হলে বলে দেওয়া হয় ক\'বার পিছিয়েছেন।',
        'রোজকার ধাঁধার পরে "পথ" খুলুন: প্রতি ধাপে ষাটটা করে ছক।',
    ],
    'levels' => [
        'sohoj' => '৪×৪ ছক, ষোলোটা ঘর; সংখ্যা ঘন ঘন বসানো, তাই পথ সহজে ধরা যায়।',
        'majhari' => '৫×৫ ছক, পঁচিশটা ঘর; দুটো সংখ্যার মাঝে পথ লম্বা, আগে থেকে ভেবে এগোতে হয়।',
        'kothin' => '৬×৬ ছক, ছত্রিশটা ঘর; কোণ আর কানাগলি আগে থেকে না ভাবলে পথ আটকে যায়।',
    ],
    'qa' => [
        ['প্রতিটা ছকের কি সমাধান আছে? একটাই?', 'আছে, আর ঠিক একটাই। ছক বানানোর সময় আগে একটা পুরো পথ আঁকা হয়, তারপর সংখ্যা বসিয়ে কম্পিউটার সব রকম পথ খুঁজে দেখে; ঠিক একটা পথ মিললে তবেই ছকটা রাখা হয়।'],
        ['কোথা থেকে ভাবা শুরু করব?', 'কোণের ঘর আর ধারের ঘর থেকে। কোণের ঘরে ঢোকার আর বেরোনোর রাস্তা মাত্র দুটো, তাই সেখানে পথ কোন দিকে যাবে প্রায় ঠিক করাই থাকে। কোনো ঘর যেন একা পড়ে না থাকে, খেয়াল রাখুন।'],
        ['সবাই কি একই ছক পান?', 'হ্যাঁ। প্রতিটা ধাপে রোজ একটা করে ছক, সবার জন্য একই। নতুন ছক আসে রাত বারোটায় (ভারতের সময়)।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 3],
    'pool' => 'generated',
    'make' => $make,
    'count' => $count,
    'stages' => fn (string $level) => array_map(fn (int $n) => $make(crc32('dhap-path|'.$level.'|'.$n) % 2147483647, $level)[0], range(1, 60)),
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('dhape-dhape', $level, $day, fn (int $seed) => $make($seed, $level)),
];
