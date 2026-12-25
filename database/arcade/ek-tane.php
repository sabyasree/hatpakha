<?php

/**
 * D494: এক টানে (One Stroke), daily: start from the marked cell and pass through every open cell once, moving up,
 * down, left or right, without lifting the finger.
 *
 * A puzzle is made here from a seed by WALKING it: a path is walked over the grid from a chance cell until it has the
 * length wanted; the cells it passed are the open cells, the others are walls. So the walk itself is a solution
 * (`make` returns it as its third value for the tests; it is never sent to the page). `solve` is a separate searcher
 * that finds a path from the puzzle alone; the test runs both.
 * The game itself: resources/js/arcade/games/ek-tane.js.
 */

/** [columns, rows, fewest walls, most walls] */
$rules = ['sohoj' => [4, 4, 1, 3], 'majhari' => [5, 5, 2, 4], 'kothin' => [6, 6, 2, 5]];

/** the cells beside cell $i */
$beside = static function (int $i, int $w, int $h): array {
    $out = [];
    if ($i >= $w) {
        $out[] = $i - $w;
    }
    if ($i < $w * ($h - 1)) {
        $out[] = $i + $w;
    }
    if ($i % $w) {
        $out[] = $i - 1;
    }
    if ($i % $w < $w - 1) {
        $out[] = $i + 1;
    }

    return $out;
};

/** @return array{0: array{w: int, h: int, walls: list<int>, start: int}, 1: string, 2: list<int>} the puzzle, its signature, the walk */
$make = static function (int $seed, string $level) use ($rules, $beside): array {
    [$w, $h, $least, $most] = $rules[$level];
    $r = new \App\Arcade\Rand($seed);
    for ($try = 0; $try < 500; $try++) {
        $need = $w * $h - $r->between($least, $most);
        $path = [$r->int($w * $h)];
        $seen = [$path[0] => true];
        $budget = 6000;
        $careful = $r->int(10) < 3;     // now and then: go first where there is least room left (a tidier walk, walls in a corner)
        $go = static function () use (&$go, &$path, &$seen, &$budget, $need, $w, $h, $beside, $r, $careful): bool {
            if (count($path) === $need) {
                return true;
            }
            if (--$budget < 0) {
                return false;
            }
            $free = fn (int $i) => array_values(array_filter($beside($i, $w, $h), fn ($j) => ! isset($seen[$j])));
            $next = $r->shuffle($free($path[count($path) - 1]));
            if ($careful) {
                usort($next, fn ($a, $b) => count($free($a)) <=> count($free($b)));
            }
            foreach ($next as $j) {
                $path[] = $j;
                $seen[$j] = true;
                if ($go()) {
                    return true;
                }
                array_pop($path);
                unset($seen[$j]);
            }

            return false;
        };
        if (! $go()) {
            continue;
        }
        $walls = array_values(array_diff(range(0, $w * $h - 1), $path));
        // every row and every column keeps at least two open cells: no board that is mostly wall on one side
        for ($k = 0; $k < max($w, $h); $k++) {
            if (count(array_filter($walls, fn ($i) => intdiv($i, $w) === $k)) > $w - 2 || count(array_filter($walls, fn ($i) => $i % $w === $k)) > $h - 2) {
                continue 2;
            }
        }

        return [['w' => $w, 'h' => $h, 'walls' => $walls, 'start' => $path[0]], $w.'x'.$h.'|'.$path[0].'|'.implode(',', $walls), $path];
    }
    throw new \RuntimeException('এক টানে: no puzzle for seed '.$seed.' at '.$level);
};

/** A path through every open cell from the start, found from the puzzle alone; null when there is none. */
$solve = static function (array $p) use ($beside): ?array {
    $w = $p['w'];
    $h = $p['h'];
    $shut = array_fill_keys($p['walls'], true);
    $open = $w * $h - count($shut);
    $path = [$p['start']];
    $seen = [$p['start'] => true];
    $go = static function () use (&$go, &$path, &$seen, $shut, $open, $w, $h, $beside): bool {
        if (count($path) === $open) {
            return true;
        }
        $head = $path[count($path) - 1];
        $free = fn (int $i) => array_values(array_filter($beside($i, $w, $h), fn ($j) => ! isset($seen[$j]) && ! isset($shut[$j])));
        // what is left must hang together, and at most one cell may be a dead end (the last cell of the path)
        $left = [];
        for ($i = 0; $i < $w * $h; $i++) {
            if (! isset($seen[$i]) && ! isset($shut[$i])) {
                $left[$i] = true;
            }
        }
        $ends = 0;
        foreach (array_keys($left) as $i) {
            $ways = count($free($i)) + (in_array($head, $beside($i, $w, $h), true) ? 1 : 0);
            if ($ways === 0 || ($ways === 1 && ++$ends > 1)) {
                return false;
            }
        }
        $next = $free($head);
        if (! $next) {
            return false;
        }
        $reach = [$next[0] => true];
        $stack = [$next[0]];
        while ($stack) {
            foreach ($free(array_pop($stack)) as $j) {
                if (! isset($reach[$j])) {
                    $reach[$j] = true;
                    $stack[] = $j;
                }
            }
        }
        if (count($reach) !== count($left)) {
            return false;
        }
        foreach ($next as $j) {
            $path[] = $j;
            $seen[$j] = true;
            if ($go()) {
                return true;
            }
            array_pop($path);
            unset($seen[$j]);
        }

        return false;
    };

    return $go() ? $path : null;
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'লাল ফোঁটা দেওয়া ঘর থেকে শুরু। সেখান থেকে আঙুল টেনে পাশের ঘরে যান: উপরে, নিচে, ডাইনে বা বাঁয়ে। কোনাকুনি যাওয়া যায় না।',
        'সব খোলা ঘর একবার করে ছুঁতে হবে। যে ঘর একবার পেরিয়েছেন সেখানে আর ফেরা যায় না, আর গাঢ় রঙের দেওয়াল-ঘরে ঢোকা যায় না।',
        'আঙুল তুললেও দাগ থেকে যায়: দাগের মাথার পাশের ঘরে টোকা দিয়ে বা টেনে আবার এগোন। ভুল পথে গেলে আঙুল পিছনে টানুন, "এক ধাপ পিছোন" টিপুন, বা দাগের আগের কোনও ঘরে টোকা দিন: দাগ সেখান পর্যন্ত গুটিয়ে আসে।',
        'প্রতিবার পিছিয়ে আসা একবার "ফেরা" বলে গোনা হয়। একবারও না ফিরে বা একবার ফিরে শেষ করলে তিনটে তারা, চারবারের মধ্যে দুটো, তার বেশি হলে একটা। পুরো পয়েন্ট ১০০; প্রতি ফেরায় ৮ কমে (৪০-এর নিচে নামে না)।',
        'রোজকার ছকের পরে "পথ" খুলুন: প্রতি স্তরে ষাটটা ছক।',
    ],
    'levels' => [
        'sohoj' => '৪×৪ ছক, একটা থেকে তিনটে দেওয়াল-ঘর।',
        'majhari' => '৫×৫ ছক, দুটো থেকে চারটে দেওয়াল-ঘর।',
        'kothin' => '৬×৬ ছক, দুটো থেকে পাঁচটা দেওয়াল-ঘর; শেষের দিকে এক ভুলে আটকে যেতে হয়।',
    ],
    'qa' => [
        ['প্রতিটা ছকে কি সত্যিই পথ আছে?', 'হ্যাঁ। ছক বানানোই হয় আগে একটা পথ হেঁটে: পথটা যে ঘরগুলো দিয়ে গেল সেগুলো খোলা ঘর, বাকিগুলো দেওয়াল। তাই অন্তত একটা পথ থাকেই; অনেক ছকে একাধিক পথ হয়, যে কোনওটা ধরলেই চলে।'],
        ['শুরুর ঘর কি বদলানো যায়?', 'না, শুরু সব সময় লাল ফোঁটা দেওয়া ঘর থেকে। শেষ কোন ঘরে হবে, সেটা আপনার পথের উপর।'],
        ['আটকে গেলে কী করব?', 'পিছিয়ে আসুন। ভাবার একটা উপায়: যে ঘরে ঢোকার রাস্তা একটাই, সেটা প্রায় সব সময় পথের একেবারে শেষ ঘর; এমন ঘর দুটো হয়ে গেলে বুঝবেন আগেই কোথাও ভুল মোড় নিয়েছেন।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 2],
    'pool' => 'generated',
    'stages' => function (string $level) use ($make) {
        $out = [];
        for ($k = 1; $k <= 60; $k++) {
            for ($try = 0; ; $try++) {
                [$p, $sig] = $make(crc32('ektane-path|'.$level.'|'.$k.'|'.$try) % 2147483647, $level);
                if (! isset($out[$sig])) {
                    $out[$sig] = $p;
                    break;
                }
            }
        }

        return array_values($out);
    },
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('ek-tane', $level, $day, fn (int $seed) => array_slice($make($seed, $level), 0, 2)),
    // for the tests
    'make' => $make,
    'solve' => $solve,
];
