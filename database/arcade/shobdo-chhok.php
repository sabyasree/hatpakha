<?php

/**
 * D494: শব্দ-ছক (Word Grid): a small square of Bengali অক্ষর; words hide in it along paths of touching cells (sideways,
 * up and down, cornerwise), no cell twice in a word. The player drags a finger through them.
 *
 * The grid is made here: a few real words are laid in as bending paths (the day's word comes through ArcadeDeal, so it
 * rests 180 days in every word game), the gaps are filled with অক্ষর of the same lists, and then the grid is SOLVED
 * against the site's whole word list (Akshorjal::dictionary() and database/content/arcade/words-bn.php): every real
 * word that can be traced is in the day's list, so a word is never refused because it was not "meant". A grid with
 * too few or too many words is thrown away and made again. Nothing is invented: words come from the checked lists.
 *
 * The browser gets the cells and, for each word, six letters of a checksum (never the list in the clear); the day's
 * puzzle also carries its words, packed, to show the missed ones at the end.
 * The game itself: resources/js/arcade/games/shobdo-chhok.js.
 */
$rules = [
    // side of the square, words laid in, shortest word counted, share of the points that is full marks, words wanted
    'sohoj' => ['side' => 3, 'lay' => 3, 'min' => 2, 'full' => 0.5, 'few' => 5, 'many' => 14],
    'majhari' => ['side' => 4, 'lay' => 4, 'min' => 2, 'full' => 0.6, 'few' => 9, 'many' => 24],
    'kothin' => ['side' => 4, 'lay' => 4, 'min' => 3, 'full' => 0.7, 'few' => 6, 'many' => 20],
];
$letters = fn (string $w): array => \App\Support\WordGame::letters($w);
$points = fn (int $n): int => [2 => 2, 3 => 4, 4 => 7][$n] ?? 10;

/** the words a grid is grown from, per level: [the day's word list, the list the other laid words come from] */
$lists = function (string $level): array {
    static $made = [];
    if (! $made) {
        $all = require database_path('content/arcade/words-bn.php');
        $pick = fn (string $lv, callable $ok) => array_values(array_map(fn ($r) => \Normalizer::normalize($r[0], \Normalizer::FORM_C), array_filter($all[$lv], $ok)));
        $made = [
            'sohoj' => [$pick('sohoj', fn ($r) => $r[1] === 3), $pick('sohoj', fn ($r) => true)],
            'majhari' => [$pick('majhari', fn ($r) => $r[1] === 4), $pick('majhari', fn ($r) => true)],
            'kothin' => [$pick('kothin', fn ($r) => $r[1] <= 5), array_merge($pick('majhari', fn ($r) => true), $pick('kothin', fn ($r) => $r[1] === 4))],
        ];
        foreach ($made as &$pair) {
            sort($pair[0]);
            sort($pair[1]);
        }
    }

    return $made[$level];
};

/** every real word as its অক্ষর, and every beginning of one: what the solver walks */
$book = function (?string $day = null) use ($letters): array {
    static $books = [];
    $key = (string) $day;
    if (! isset($books[$key])) {
        $words = array_keys(\App\Support\Akshorjal::dictionary($day));
        foreach (require database_path('content/arcade/words-bn.php') as $rows) {
            $words = array_merge($words, array_column($rows, 0));
        }
        $whole = $starts = [];
        foreach (array_unique($words) as $w) {
            $w = \Normalizer::normalize($w, \Normalizer::FORM_C);
            $tiles = $letters($w);
            if (count($tiles) < 2 || count($tiles) > 8) {
                continue;
            }
            $whole[$w] = count($tiles);
            $so = '';
            foreach ($tiles as $c) {
                $so .= $c;
                $starts[$so] = true;
            }
        }
        $books[$key] = [$whole, $starts];
    }

    return $books[$key];
};

/** all the real words that can be traced in the square: word => number of অক্ষর */
$solve = function (array $cells, int $side, int $min, ?string $day = null) use ($book): array {
    [$whole, $starts] = $book($day);
    $near = [];
    for ($i = 0; $i < $side * $side; $i++) {
        for ($j = 0; $j < $side * $side; $j++) {
            if ($i !== $j && abs(intdiv($i, $side) - intdiv($j, $side)) <= 1 && abs($i % $side - $j % $side) <= 1) {
                $near[$i][] = $j;
            }
        }
    }
    $found = [];
    $walk = function (int $at, string $so, array $used, int $n) use (&$walk, &$found, $cells, $near, $whole, $starts, $min) {
        $so .= $cells[$at];
        if (! isset($starts[$so])) {
            return;
        }
        $used[$at] = true;
        $n++;
        if ($n >= $min && isset($whole[$so])) {
            $found[$so] = $n;
        }
        foreach ($near[$at] as $to) {
            if (! isset($used[$to])) {
                $walk($to, $so, $used, $n);
            }
        }
    };
    foreach (array_keys($cells) as $i) {
        $walk($i, '', [], 0);
    }

    return $found;
};

/** one grid from a seed: [the puzzle, its signature]. $first is the word the grid grows from. */
$make = function (int $seed, string $level, string $first, bool $withWords, ?string $day = null) use ($rules, $lists, $letters, $solve, $points): array {
    $rule = $rules[$level];
    $side = $rule['side'];
    $more = $lists($level)[1];
    $best = null;
    for ($try = 0; $try < 60; $try++) {
        $r = new \App\Arcade\Rand(($seed + $try * 104729) % 2147483647);
        $cells = array_fill(0, $side * $side, null);
        $lay = [$first];
        while (count($lay) < $rule['lay']) {
            $lay[] = $r->pick($more);
        }
        foreach ($lay as $word) {
            $tiles = $letters($word);
            for ($go = 0; $go < 40; $go++) {      // a bending path of touching cells; a cell that already holds the অক্ষর may be shared
                $path = [];
                $at = $r->int($side * $side);
                foreach ($tiles as $k => $c) {
                    if ($k > 0) {
                        $next = [];
                        for ($j = 0; $j < $side * $side; $j++) {
                            if (! in_array($j, $path, true) && abs(intdiv($at, $side) - intdiv($j, $side)) <= 1 && abs($at % $side - $j % $side) <= 1 && ($cells[$j] === null || $cells[$j] === $c)) {
                                $next[] = $j;
                            }
                        }
                        if (! $next) {
                            continue 2;
                        }
                        $at = $r->pick($next);
                    } elseif ($cells[$at] !== null && $cells[$at] !== $c) {
                        continue 2;
                    }
                    $path[] = $at;
                }
                foreach ($path as $k => $cell) {
                    $cells[$cell] = $tiles[$k];
                }
                break;
            }
        }
        foreach ($cells as $i => $c) {
            if ($c === null) {
                $from = $letters($r->pick($more));
                $cells[$i] = $r->pick($from);
            }
        }
        $found = $solve($cells, $side, $rule['min'], $day);
        if (! isset($found[$first])) {
            continue;
        }
        $best = [$cells, $found];
        if (count($found) >= $rule['few'] && count($found) <= $rule['many']) {
            break;
        }
        $best = null;
    }
    if (! $best) {
        return [null, ''];
    }
    [$cells, $found] = $best;
    ksort($found);
    $total = array_sum(array_map($points, $found));
    $puzzle = [
        'side' => $side, 'cells' => $cells, 'min' => $rule['min'], 'count' => count($found), 'total' => $total, 'full' => (int) ceil($total * $rule['full']),
        'sums' => implode('', array_map(fn ($w) => substr(hash('fnv1a32', (string) $w), 0, 6), array_keys($found))),
    ];
    if ($withWords) {
        $puzzle['words'] = base64_encode(json_encode(array_map('strval', array_keys($found)), JSON_UNESCAPED_UNICODE));
    }

    return [$puzzle, implode('', $cells)];
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'ছকের অক্ষরগুলোর উপর দিয়ে আঙুল টেনে শব্দ বানান: এক ঘর থেকে পাশের, উপর-নিচের বা কোনাকুনি ঘরে যাওয়া যায়। আঙুল তুললেই শব্দটা জমা পড়ে।',
        'টানতে অসুবিধা হলে ঘরে ঘরে টোকা দিন, তারপর "জমা দিন"। একটা শব্দে একই ঘর দু\'বার চলে না।',
        'দুই অক্ষরের শব্দে ২ পয়েন্ট, তিনে ৪, চারে ৭, পাঁচ বা বেশিতে ১০। উপরে লেখা থাকে ছকে মোট ক\'টা শব্দ লুকিয়ে আছে।',
        'দিনের লক্ষ্য-পয়েন্টে পৌঁছলে একটা তারা, দশে আট ভাগ শব্দ পেলে দুটো, সব শব্দ পেলে তিনটে। আর পারছেন না মনে হলে "এখানেই শেষ" টিপুন; বাকি শব্দগুলো তখন দেখা যাবে।',
        'রোজকার ছকের পরে আরও খেলতে চাইলে "পথ" খুলুন: প্রতি ধাপে ষাটটা করে ছক।',
    ],
    'levels' => [
        'sohoj' => 'তিন ঘর × তিন ঘরের ছোট ছক, রোজকার সহজ শব্দ; দুই অক্ষরের শব্দও ধরা হয়। অর্ধেক পয়েন্ট পেলেই লক্ষ্য পূরণ।',
        'majhari' => 'চার ঘর × চার ঘরের ছক, চার অক্ষরের শব্দ লুকোনো; দুই অক্ষরের শব্দও ধরা হয়। দশে ছয় ভাগ পয়েন্ট লক্ষ্য।',
        'kothin' => 'চার ঘর × চার ঘরের ছক, যুক্তাক্ষর-সহ কঠিন শব্দ; অন্তত তিন অক্ষরের শব্দ চাই। দশে সাত ভাগ পয়েন্ট লক্ষ্য।',
    ],
    'qa' => [
        ['ছকে ঠিক কোন শব্দগুলো ধরা হয়?', 'ছক বানানোর পর কম্পিউটার নিজে গোটা ছক খুঁজে দেখে, হাতপাখার শব্দ-তালিকার যত শব্দ সেখানে টানা যায় সব ক\'টা দিনের তালিকায় তোলে। তাই তালিকার কোনো শব্দ খুঁজে পেলে সেটা ধরা পড়বেই। তালিকায় নেই এমন শব্দ (নাম, খুব অচেনা শব্দ) ধরা হয় না।'],
        ['সবাই কি একই ছক পান?', 'হ্যাঁ। প্রতি ধাপে রোজ একটা ছক, সবার জন্য একই। নতুন ছক আসে রাত বারোটায় (ভারতের সময়)।'],
        ['"অক্ষর" বলতে কী বোঝানো হচ্ছে?', 'বাংলায় যেভাবে গোনা হয়: ব্যঞ্জনের সঙ্গে তার কার আর যুক্তাক্ষর মিলে একটা অক্ষর, একটা ঘর। যেমন "ক্লান্তি" শব্দে দুটো ঘর: ক্লা আর ন্তি।'],
    ],
    // a day never holds more than 24 words of at most 10 points each
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 240, 'min_secs' => 4, 'per_sec' => 5, 'base' => 20],
    // the words a day's grid may grow from (one a day, through the ledger)
    'pool' => fn (string $level) => count($lists($level)[0]),
    'pool_kind' => 'word',
    'data' => function (string $day, string $level) use ($lists, $make) {
        $first = \App\Support\ArcadeDeal::daily('shobdo-chhok', $level, $day, 'word', $lists($level)[0])[0] ?? $lists($level)[0][0];

        return $make(\App\Support\ArcadeDeal::seed('shobdo-chhok', $level, $day), $level, (string) $first, true, $day)[0];
    },
    // the পথ: sixty grids a level, each from its own seed, solved before it is kept; the same for everyone
    'stages' => function (string $level) use ($lists, $make) {
        $out = [];
        $from = (new \App\Arcade\Rand(crc32('chhok-path|'.$level)))->shuffle($lists($level)[0]);
        for ($n = 1; $n <= 60; $n++) {
            $out[] = $make(crc32('chhok-path|'.$level.'|'.$n) % 2147483647, $level, $from[$n - 1], false, '2026-12-25')[0];
        }

        return $out;
    },
    'solve' => $solve,    // for the test: the solver the grids are checked with
    'make' => $make,
];
