<?php

/**
 * D494: চিহ্ন বসাও (Place the Signs). Five sums a day with the signs taken out; the player puts them back.
 * The puzzle is made here from a seed, and every line is kept only when exactly ONE choice of signs makes it true
 * (all choices are tried), so a line is worked out, never guessed. The game: resources/js/arcade/games/chinho-boshao.js.
 */
$ops = ['sohoj' => ['+', '-'], 'majhari' => ['+', '-', '*'], 'kothin' => ['+', '-', '*', '/']];

/** The value of n0 o0 n1 o1 n2 …, multiplying and dividing first; null when a division does not come out whole. */
$value = function (array $n, array $o): ?int {
    $terms = [$n[0]];
    $signs = [];
    foreach ($o as $i => $op) {
        $next = $n[$i + 1];
        $last = count($terms) - 1;
        if ($op === '*') {
            $terms[$last] *= $next;
        } elseif ($op === '/') {
            if ($next === 0 || $terms[$last] % $next !== 0) {
                return null;
            }
            $terms[$last] = intdiv($terms[$last], $next);
        } else {
            $signs[] = $op;
            $terms[] = $next;
        }
    }
    $sum = $terms[0];
    foreach ($signs as $i => $op) {
        $sum += $op === '+' ? $terms[$i + 1] : -$terms[$i + 1];
    }

    return $sum;
};

/** Every choice of signs that makes the line true. @return list<list<string>> */
$solve = function (array $n, int $r, array $allowed) use ($value): array {
    $found = [];
    $slots = count($n) - 1;
    $total = count($allowed) ** $slots;
    for ($c = 0; $c < $total; $c++) {
        $o = [];
        for ($i = 0, $x = $c; $i < $slots; $i++, $x = intdiv($x, count($allowed))) {
            $o[] = $allowed[$x % count($allowed)];
        }
        if ($value($n, $o) === $r) {
            $found[] = $o;
        }
    }

    return $found;
};

/** @return array{0: array{rows: list<array{n: list<int>, r: int}>, ops: list<string>}, 1: string} the puzzle and its signature */
$make = function (int $seed, string $level, int $lines = 5) use ($ops, $value, $solve): array {
    $rand = new \App\Arcade\Rand($seed);
    $allowed = $ops[$level] ?? $ops['sohoj'];
    [$count, $from, $to] = ['sohoj' => [3, 1, 9], 'majhari' => [3, 2, 9], 'kothin' => [4, 2, 12]][$level] ?? [3, 1, 9];
    $rows = [];
    $seen = [];
    for ($try = 0; count($rows) < $lines && $try < 4000; $try++) {
        $n = [];
        for ($i = 0; $i < $count; $i++) {
            $n[] = $rand->between($from, $to);
        }
        $o = [];
        for ($i = 0; $i < $count - 1; $i++) {
            $o[] = $rand->pick($allowed);
        }
        $r = $value($n, $o);
        // a whole answer from 0 to 99; at the harder levels at least one × or ÷, so the order of working matters
        if ($r === null || $r < 0 || $r > 99 || ($level !== 'sohoj' && ! array_intersect($o, ['*', '/']))) {
            continue;
        }
        if ($level === 'sohoj' && $o[0] === '-' && $n[0] < $n[1]) {
            continue;   // never below zero on the way
        }
        if ($level === 'kothin' && count(array_unique($o)) < 2) {
            continue;
        }
        $key = implode(',', $n).'='.$r;
        if (isset($seen[$key]) || count($solve($n, $r, $allowed)) !== 1) {
            continue;
        }
        $seen[$key] = true;
        $rows[] = ['n' => $n, 'r' => $r];
    }

    return [['rows' => $rows, 'ops' => $allowed], implode('|', array_keys($seen))];
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'প্রতিটা লাইনে সংখ্যাগুলো আছে, উত্তরও আছে; শুধু মাঝের চিহ্নগুলো নেই। ঠিক চিহ্ন বসিয়ে অঙ্কটা মেলাতে হবে।',
        'ফাঁকা ঘরটা বেছে নিন (প্রথমটা আগে থেকেই বাছা থাকে), তারপর নিচের বড় বোতাম থেকে একটা চিহ্নে টোকা দিন। ঘর ভরলে পরের ফাঁকা ঘরে নিজেই চলে যায়।',
        'একটা লাইনের সব ঘর ভরলেই সেটা মিলিয়ে দেখা হয়। মিললে লাইনটা বন্ধ হয়ে যায়; না মিললে বলা হয় আপনার চিহ্নে কত দাঁড়াল, আর ঘরগুলো আবার ফাঁকা হয়।',
        'মাঝারি আর কঠিনে নিয়মটা স্কুলের অঙ্কের মতো: আগে গুণ আর ভাগ, তারপর যোগ আর বিয়োগ। যেমন ২ + ৩ × ৪ = ১৪।',
        'পাঁচটা লাইন মেলালে ১০০ পয়েন্ট; প্রতিটা ভুল চেষ্টায় ৮ পয়েন্ট কমে (২০-র নিচে নামে না)। একটাও ভুল না হলে তিনটে তারা, দুটো পর্যন্ত ভুলে দুটো তারা, তার বেশি হলে একটা।',
        'রোজকার ধাঁধার পরে আরও খেলতে চাইলে "পথ" খুলুন: প্রতি ধাপে ষাটটা করে ধাঁধা।',
    ],
    'levels' => [
        'sohoj' => 'তিনটে ছোট সংখ্যা (১ থেকে ৯), শুধু যোগ আর বিয়োগ; বাঁ দিক থেকে পরপর হিসেব।',
        'majhari' => 'তিনটে সংখ্যা, যোগ-বিয়োগের সঙ্গে গুণও; আগে গুণ, তারপর যোগ-বিয়োগ।',
        'kothin' => 'চারটে সংখ্যা (২ থেকে ১২), তিনটে ফাঁকা ঘর, যোগ, বিয়োগ, গুণ, ভাগ চার রকমই।',
    ],
    'qa' => [
        ['একটা লাইনের কি একাধিক উত্তর হতে পারে?', 'না। ধাঁধা বানানোর সময় কম্পিউটার চিহ্নের সব রকম সাজানো মিলিয়ে দেখে; ঠিক একটা সাজানোয় অঙ্ক মিললে তবেই সেই লাইন রাখা হয়।'],
        ['গুণ আগে, না যোগ আগে?', 'সহজ ধাপে শুধু যোগ আর বিয়োগ, তাই বাঁ দিক থেকে পরপর করলেই হয়। মাঝারি আর কঠিনে আগে গুণ ও ভাগ, তারপর যোগ ও বিয়োগ: ২ + ৩ × ৪ মানে ২ + ১২ = ১৪।'],
        ['সবাই কি একই ধাঁধা পান?', 'হ্যাঁ। প্রতিটা ধাপে রোজ একটা করে ধাঁধা, সবার জন্য একই। নতুন ধাঁধা আসে রাত বারোটায় (ভারতের সময়)।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 4],
    'pool' => 'generated',
    'make' => $make,
    'solve' => fn (array $n, int $r, string $level) => $solve($n, $r, $ops[$level]),
    'stages' => fn (string $level) => array_map(fn (int $n) => $make(crc32('chinho-path|'.$level.'|'.$n) % 2147483647, $level, $n <= 10 ? 3 : ($n <= 30 ? 4 : 5))[0], range(1, 60)),
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('chinho-boshao', $level, $day, fn (int $seed) => $make($seed, $level)),
];
