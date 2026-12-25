<?php

/**
 * D494: সেতু বাঁধো (Build Bridges), daily: islands with numbers; join them with straight bridges (one or two between
 * a pair, never crossing) so that every island has exactly its number of bridges and all islands hang together.
 *
 * A puzzle is made here from a seed by BUILDING it: islands are added one by one, each joined to an island already
 * there by one or two bridges, and a few more bridges are laid between islands that see each other. The numbers are
 * then counted off the bridges. `count` then counts the ways the numbers alone can be met (all islands joined,
 * nothing crossing), stopping at two; a puzzle is kept only when there is exactly ONE.
 * The game itself: resources/js/arcade/games/setu-bandho.js.
 */

/** [columns, rows, fewest islands, most islands] */
$rules = ['sohoj' => [5, 5, 5, 6], 'majhari' => [7, 7, 8, 10], 'kothin' => [7, 9, 12, 15]];

/**
 * The pairs of islands that see each other along a row or a column with no island between, and which pairs cross.
 *
 * @param  list<array{0: int, 1: int, 2: int}>  $isles  [x, y, number]
 * @return array{0: list<array{0: int, 1: int}>, 1: array<int, list<int>>} edges as [island, island], and for each edge the edges it crosses
 */
$sight = static function (array $isles): array {
    $at = [];
    foreach ($isles as $i => [$x, $y]) {
        $at[$x.','.$y] = $i;
    }
    $edges = [];
    $spans = [];
    foreach ($isles as $i => [$x, $y]) {
        foreach ([[1, 0], [0, 1]] as [$dx, $dy]) {
            for ($k = 1; $k < 12; $k++) {
                $key = ($x + $dx * $k).','.($y + $dy * $k);
                if (isset($at[$key])) {
                    $edges[] = [$i, $at[$key]];
                    $spans[] = [$x, $y, $dx, $k];
                    break;
                }
            }
        }
    }
    $cross = array_fill(0, count($edges), []);
    foreach ($spans as $a => [$ax, $ay, $adx, $ak]) {
        foreach ($spans as $b => [$bx, $by, $bdx, $bk]) {
            // a goes across, b goes down: they cross when b's column is strictly inside a and a's row strictly inside b
            if ($adx === 1 && $bdx === 0 && $bx > $ax && $bx < $ax + $ak && $ay > $by && $ay < $by + $bk) {
                $cross[$a][] = $b;
                $cross[$b][] = $a;
            }
        }
    }

    return [$edges, $cross];
};

/** In how many ways can the numbers be met, counted up to $limit? */
$count = static function (array $isles, int $limit = 2) use ($sight): int {
    [$edges, $cross] = $sight($isles);
    $n = count($isles);
    $need = array_column($isles, 2);
    $open = array_fill(0, $n, 0);       // edges of the island not yet decided
    foreach ($edges as [$a, $b]) {
        $open[$a]++;
        $open[$b]++;
    }
    $val = array_fill(0, count($edges), 0);
    $found = 0;
    $walk = static function (int $e) use (&$walk, &$val, &$need, &$open, &$found, $edges, $cross, $n, $limit): void {
        if ($found >= $limit) {
            return;
        }
        if ($e === count($edges)) {
            if (array_sum($need) !== 0) {
                return;
            }
            // all islands must hang together
            $seen = [0 => true];
            $stack = [0];
            while ($stack) {
                $i = array_pop($stack);
                foreach ($edges as $k => [$a, $b]) {
                    if ($val[$k] && ($a === $i || $b === $i)) {
                        $j = $a === $i ? $b : $a;
                        if (! isset($seen[$j])) {
                            $seen[$j] = true;
                            $stack[] = $j;
                        }
                    }
                }
            }
            if (count($seen) === $n) {
                $found++;
            }

            return;
        }
        [$a, $b] = $edges[$e];
        $open[$a]--;
        $open[$b]--;
        $blocked = false;
        foreach ($cross[$e] as $c) {
            if ($c < $e && $val[$c]) {
                $blocked = true;
            }
        }
        for ($v = 0; $v <= ($blocked ? 0 : 2); $v++) {
            // never more than the island wants; and what is still wanted must fit on the undecided edges (two each)
            if ($v > $need[$a] || $v > $need[$b] || $need[$a] - $v > 2 * $open[$a] || $need[$b] - $v > 2 * $open[$b]) {
                continue;
            }
            $val[$e] = $v;
            $need[$a] -= $v;
            $need[$b] -= $v;
            $walk($e + 1);
            $need[$a] += $v;
            $need[$b] += $v;
        }
        $val[$e] = 0;
        $open[$a]++;
        $open[$b]++;
    };
    $walk(0);

    return $found;
};

/** @return array{0: array{w: int, h: int, isles: list<array{0: int, 1: int, 2: int}>}, 1: string} the puzzle and its signature */
$make = static function (int $seed, string $level) use ($rules, $sight, $count): array {
    [$w, $h, $least, $most] = $rules[$level];
    $r = new \App\Arcade\Rand($seed);
    for ($try = 0; $try < 3000; $try++) {
        $want = $r->between($least, $most);
        $isles = [[$r->int($w), $r->int($h)]];
        $used = [$isles[0][0].','.$isles[0][1] => 'i'];     // island cells and the cells a bridge runs over
        $bridges = [];                                       // "a-b" => 1 or 2
        for ($step = 0; $step < 400 && count($isles) < $want; $step++) {
            $from = $r->int(count($isles));
            [$x, $y] = $isles[$from];
            [$dx, $dy] = $r->pick([[1, 0], [-1, 0], [0, 1], [0, -1]]);
            $len = $r->between(2, max(2, min(4, $dx ? $w - 1 : $h - 1)));
            $tx = $x + $dx * $len;
            $ty = $y + $dy * $len;
            if ($tx < 0 || $ty < 0 || $tx >= $w || $ty >= $h) {
                continue;
            }
            $free = true;
            for ($k = 1; $k <= $len; $k++) {
                $free = $free && ! isset($used[($x + $dx * $k).','.($y + $dy * $k)]);
            }
            // no island right beside another island: there would be no room for a bridge between them
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$ex, $ey]) {
                $free = $free && ($used[($tx + $ex).','.($ty + $ey)] ?? '') !== 'i';
            }
            if (! $free) {
                continue;
            }
            for ($k = 1; $k < $len; $k++) {
                $used[($x + $dx * $k).','.($y + $dy * $k)] = 'b';
            }
            $used[$tx.','.$ty] = 'i';
            $isles[] = [$tx, $ty];
            $bridges[$from.'-'.(count($isles) - 1)] = $r->int(5) < 2 ? 2 : 1;
        }
        if (count($isles) < $least) {
            continue;
        }
        // a few more bridges between islands that see each other over free water (these make loops)
        $numbered = array_map(fn ($p) => [$p[0], $p[1], 0], $isles);
        [$edges] = $sight($numbered);
        foreach ($edges as [$a, $b]) {
            if (isset($bridges[$a.'-'.$b]) || isset($bridges[$b.'-'.$a]) || $r->int(10) >= 3) {
                continue;
            }
            [$x, $y] = $isles[$a];
            [$x2, $y2] = $isles[$b];
            $dx = $x2 <=> $x;
            $dy = $y2 <=> $y;
            $len = abs($x2 - $x) + abs($y2 - $y);
            $free = true;
            for ($k = 1; $k < $len; $k++) {
                $free = $free && ! isset($used[($x + $dx * $k).','.($y + $dy * $k)]);
            }
            if ($free && $len > 1) {
                for ($k = 1; $k < $len; $k++) {
                    $used[($x + $dx * $k).','.($y + $dy * $k)] = 'b';
                }
                $bridges[$a.'-'.$b] = $r->int(3) === 0 ? 2 : 1;
            }
        }
        foreach ($bridges as $pair => $v) {
            [$a, $b] = array_map('intval', explode('-', $pair));
            $numbered[$a][2] += $v;
            $numbered[$b][2] += $v;
        }
        // islands in reading order, so the same board always reads the same
        usort($numbered, fn ($p, $q) => [$p[1], $p[0]] <=> [$q[1], $q[0]]);
        // an honest puzzle: not every island a 1 or a 2, and exactly one way to meet the numbers
        if (max(array_column($numbered, 2)) < 3 || $count($numbered) !== 1) {
            continue;
        }

        return [['w' => $w, 'h' => $h, 'isles' => $numbered], $w.'x'.$h.'|'.implode(';', array_map(fn ($p) => implode(',', $p), $numbered))];
    }
    throw new \RuntimeException('সেতু বাঁধো: no puzzle for seed '.$seed.' at '.$level);
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'প্রতিটা দ্বীপের গায়ে একটা সংখ্যা: সেই দ্বীপে ঠিক ততগুলো সেতু এসে মিলবে।',
        'দুটো দ্বীপের মাঝের ফুটকি-দাগে টোকা দিন: একটা সেতু হবে। আবার টোকায় জোড়া সেতু, তার পরের টোকায় সেতু উঠে যায়। একটা দ্বীপে টোকা দিয়ে তারপর পাশের দ্বীপে টোকা দিলেও একই কাজ হয়।',
        'সেতু চলে সোজা: ডাইনে-বাঁয়ে বা উপর-নিচে। দুটো দ্বীপের মাঝে বড়জোর দুটো সেতু; একটা সেতু আর একটার উপর দিয়ে যেতে পারে না, দ্বীপ ডিঙিয়েও না।',
        'সব দ্বীপের সংখ্যা মিলতে হবে, আর সব দ্বীপ সেতু ধরে এক সঙ্গে জোড়া থাকতে হবে: আলাদা দুটো দল হলে চলবে না। সংখ্যা মিললে দ্বীপের রং বদলায়; বেশি সেতু হয়ে গেলে লাল হয়।',
        'সব মিললে ১০০ পয়েন্ট পর্যন্ত: উপরে লেখা সময়ের মধ্যে শেষ করলে ১০০ আর তিনটে তারা, তার দ্বিগুণ সময়ের মধ্যে ৮০ আর দুটো তারা, তার পরে ৬০ আর একটা তারা। সময় ফুরোলে খেলা থামে না। "পথ"-এ প্রতি স্তরে ষাটটা ছক।',
        'আটকে গেলে "একটা সেতু দেখাও" টিপুন: যে দাগে সেতু বেশি বসে গেছে সেটা আগে দেখানো হয়, নইলে পরের একটা ঠিক সেতু। সেতু দেখলে তিন তারা হয় না, দুটো পর্যন্ত মেলে।',
    ],
    'levels' => [
        'sohoj' => '৫×৫ ছক, পাঁচ-ছ\'টা দ্বীপ; তিন তারার সময় দেড় মিনিট।',
        'majhari' => '৭×৭ ছক, আট থেকে দশটা দ্বীপ; তিন তারার সময় তিন মিনিট।',
        'kothin' => '৭×৯ ছক, বারো থেকে পনেরোটা দ্বীপ; তিন তারার সময় পাঁচ মিনিট।',
    ],
    'qa' => [
        ['প্রতিটা ছকের কি একটাই উত্তর?', 'হ্যাঁ। ছক বানানোর পর কম্পিউটার গুনে দেখে সংখ্যাগুলো ক\'ভাবে মেলানো যায়; ঠিক এক ভাবে না হলে সেই ছক বাদ যায়। তাই প্রতিটা সেতু যুক্তি দিয়ে বার করা যায়।'],
        ['কোথা থেকে শুরু করব?', 'যে দ্বীপের উপায় কম, সেখান থেকে। কোণের দ্বীপে ৪ মানে দু\'দিকেই জোড়া সেতু; একটাই প্রতিবেশী আছে এমন দ্বীপের সব সেতু সেই দিকেই যায়; আর ১ লেখা দুটো দ্বীপ শুধু নিজেদের মধ্যে জুড়লে বাকিদের থেকে আলাদা হয়ে পড়ে, তাই সেটা প্রায় কখনও হয় না।'],
        ['সব সংখ্যা মিলেছে, তবু খেলা শেষ হচ্ছে না কেন?', 'তখন দ্বীপগুলো দুটো বা তার বেশি আলাদা দলে ভাগ হয়ে আছে। সব দ্বীপ সেতু ধরে এক সঙ্গে জোড়া না থাকলে ছক মেলে না; খেলা নিজেই সে কথা লিখে জানায়।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 3],
    'pool' => 'generated',
    'stages' => function (string $level) use ($make) {
        $out = [];
        for ($k = 1; $k <= 60; $k++) {
            for ($try = 0; ; $try++) {
                [$p, $sig] = $make(crc32('setu-path|'.$level.'|'.$k.'|'.$try) % 2147483647, $level);
                if (! isset($out[$sig])) {
                    $out[$sig] = $p;
                    break;
                }
            }
        }

        return array_values($out);
    },
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('setu-bandho', $level, $day, fn (int $seed) => $make($seed, $level)),
    // for the tests
    'make' => $make,
    'count' => $count,
    'sight' => $sight,
];
