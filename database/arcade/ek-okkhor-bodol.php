<?php

/**
 * D494: এক অক্ষর বদল (One Letter Change): turn one word into another by changing one অক্ষর at a time, every step a
 * real word. The words are the checked list (database/content/arcade/words-bn.php), cut into অক্ষর by
 * App\Support\WordGame::letters() (a conjunct with its signs is one). Two words are neighbours when they have the
 * same number of অক্ষর and differ in exactly one; the puzzles are found by a breadth-first search over that graph, so
 * every puzzle has a way through and its fewest steps are known. Nothing is made up here.
 *
 * The browser gets the words that have a neighbour at all (about 2,750): exactly the words a player can
 * ever reach by one change, so "is this a word of the list" is answered in full without the whole list travelling.
 * The game itself: resources/js/arcade/games/ek-okkhor-bodol.js.
 */
$build = static function (): array {
    static $memo = null;
    if ($memo !== null) {
        return $memo;
    }
    $tier = [];
    $letters = [];
    foreach (require database_path('content/arcade/words-bn.php') as $level => $rows) {
        foreach ($rows as [$word]) {
            $tier[$word] = $level;
            $letters[$word] = \App\Support\WordGame::letters($word);
        }
    }
    // D496 (after the play-test: "from দা+ড়ি only দাদা, দান, দাম; no দাগ, দাস, দাবি, দায়"): the short common words of the
    // wider checked list (accept-bn.php, what is asked for only: no verb forms, no bookish words, no names) are rungs
    // too. A puzzle still starts and ends on a word of words-bn.php.
    $book = require database_path('content/arcade/accept-bn.php');
    $names = array_flip($book['names']);
    $tier = array_diff_key($tier, $names);
    $letters = array_diff_key($letters, $names);
    foreach ($book['target'] as $word) {
        if (! isset($letters[$word]) && in_array(count($cl = \App\Support\WordGame::letters($word)), [2, 3], true)) {
            $letters[$word] = $cl;
        }
    }
    $buckets = [];
    foreach ($letters as $word => $cl) {
        foreach ($cl as $i => $_) {
            $key = $cl;
            $key[$i] = '*';
            $buckets[implode('|', $key)][] = $word;
        }
    }
    $adj = [];
    foreach ($buckets as $group) {
        if (count($group) > 1) {
            foreach ($group as $a) {
                foreach ($group as $b) {
                    if ($a !== $b) {
                        $adj[$a][$b] = true;
                    }
                }
            }
        }
    }
    ksort($adj);
    /*
     * One search from a start word: how far every word is, and through which of the start's neighbours a shortest way
     * to it goes (a string of bits, one a neighbour). Searched only for the starts that are tried, never all pairs.
     */
    $far = static function (string $from) use ($adj): array {
        static $memo = [];
        if (isset($memo[$from])) {
            return $memo[$from];
        }
        $first = array_keys($adj[$from]);
        $bytes = intdiv(count($first) + 7, 8);
        $dist = [$from => 0];
        $via = [$from => str_repeat("\0", $bytes)];
        $queue = [$from];
        foreach ($first as $i => $n) {
            $dist[$n] = 1;
            $via[$n] = str_repeat("\0", $bytes);
            $via[$n][intdiv($i, 8)] = chr(1 << ($i % 8));
            $queue[] = $n;
        }
        for ($i = 1; $i < count($queue); $i++) {
            $u = $queue[$i];
            if ($dist[$u] >= 5) {
                break;      // no puzzle is longer than five steps
            }
            foreach ($adj[$u] as $v => $_) {
                if (! isset($dist[$v])) {
                    $dist[$v] = $dist[$u] + 1;
                    $via[$v] = $via[$u];
                    $queue[] = $v;
                } elseif ($dist[$v] === $dist[$u] + 1) {
                    $via[$v] |= $via[$u];
                }
            }
        }
        $ways = [];
        foreach ($via as $w => $bits) {
            $ways[$w] = array_sum(array_map(static fn (int $c): int => substr_count(decbin($c), '1'), unpack('C*', $bits) ?: []));
        }

        return $memo[$from] = [$dist, $ways];
    };
    // what a level asks for: how many changes at the fewest, and how everyday the two end words are
    $rules = [
        'sohoj' => ['steps' => [2], 'tiers' => ['sohoj'], 'max' => 3, 'open' => 5],
        'majhari' => ['steps' => [3], 'tiers' => ['sohoj', 'majhari'], 'max' => 4, 'open' => 6],
        'kothin' => ['steps' => [4, 5], 'tiers' => ['sohoj', 'majhari', 'kothin'], 'max' => 5, 'open' => 6],
    ];
    $puzzles = [];
    foreach ($rules as $level => $rule) {
        $ok = static fn (string $w): bool => in_array($tier[$w] ?? '', $rule['tiers'], true) && count($letters[$w]) <= $rule['max'];
        // a start word with few neighbours makes a ladder that walks itself: there must be turnings to choose from
        $starts = array_values(array_filter(array_keys($adj), static fn (string $w): bool => $ok($w) && count($adj[$w]) >= $rule['open']));
        usort($starts, static fn (string $a, string $b): int => strcmp(sha1('eob|'.$level.'|'.$a), sha1('eob|'.$level.'|'.$b)));
        $asTarget = [];
        $list = [];
        // each word starts one puzzle in a round of the list (four rounds at most) and ends two at most
        foreach ([0, 1, 2, 3] as $round) {
            foreach ($starts as $start) {
                if (count($list) >= 360) {
                    break 2;
                }
                $ends = [];
                [$from, $ways] = $far($start);
                foreach ($from as $end => $d) {
                    // and at most half of the first steps may lie on a shortest way
                    if (in_array($d, $rule['steps'], true) && $ok($end) && count($adj[$end]) >= 3
                        && 2 * $ways[$end] <= count($adj[$start]) && ($asTarget[$end] ?? 0) < 2 && ! isset($list[$start.'|'.$end]) && ! isset($list[$end.'|'.$start])) {
                        $ends[$end] = $d;
                    }
                }
                if ($ends) {
                    $names = array_keys($ends);
                    usort($names, static fn (string $a, string $b): int => strcmp(sha1('eob|'.$round.$start.'|'.$a), sha1('eob|'.$round.$start.'|'.$b)));
                    $asTarget[$names[0]] = ($asTarget[$names[0]] ?? 0) + 1;
                    $list[$start.'|'.$names[0]] = [$start, $names[0], $ends[$names[0]]];
                }
            }
        }
        $puzzles[$level] = array_values($list);
    }

    return $memo = ['words' => array_keys($adj), 'puzzles' => $puzzles];
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'উপরে লক্ষ্য শব্দ, নিচে আপনার শব্দ। আপনার শব্দের একটা অক্ষরে টোকা দিন; তার জায়গায় যে যে অক্ষর বসালে চেনা শব্দ হয়, সেগুলো নিচে আসবে। একটা বেছে নিন: শব্দটা বদলে যাবে।',
        'এভাবে প্রতি ধাপে একটাই অক্ষর বদলে লক্ষ্য শব্দে পৌঁছন। যেমন খাল → জাল → জল। মাঝের প্রতিটা শব্দই আসল শব্দ।',
        'এখানে অক্ষর মানে কার আর যুক্তাক্ষর সমেত পুরো অক্ষর: "জা" বদলে "জ" বা "খা" বসানো একটাই বদল।',
        'ধাপ গোনা হয়। সবচেয়ে কম ধাপে পৌঁছলে তিনটে তারা, এক ধাপ বেশি লাগলে দুটো, তার বেশি হলে একটা। ধাপ ফুরোনোর আগে আটকে গেলে "গোড়া থেকে" টিপুন।',
        '"খেলা"-য় এক দফায় পাঁচটা সিঁড়ি: প্রতিটায় সবচেয়ে কম ধাপে ২০ পয়েন্ট (এক ধাপ বেশিতে ১৫, নইলে ১০), আর তাড়াতাড়ি মেলালে ১০ পর্যন্ত বাড়তি। ধাপ ফুরোলে সেই সিঁড়িতে শূন্য, একটা পথ দেখিয়ে দেওয়া হয়। ৫০ পয়েন্টে একটা তারা, ৯০-এ দুটো, ১২৫-এ তিনটে।',
        'আরও চাইলে "পথ" খুলুন: প্রতি স্তরে ষাটটা করে সিঁড়ি, একটার পর একটা।',
    ],
    'levels' => [
        'sohoj' => 'দুই বা তিন অক্ষরের রোজকার শব্দ; সবচেয়ে কম দুই ধাপে পৌঁছনো যায়, হাতে থাকে চার ধাপ।',
        'majhari' => 'সবচেয়ে কম তিন ধাপ লাগে, হাতে থাকে পাঁচ; যুক্তাক্ষরওয়ালা শব্দও আসে।',
        'kothin' => 'সবচেয়ে কম চার বা পাঁচ ধাপ লাগে, হাতে থাকে মাত্র দু\'ধাপ বেশি; সোজা পথে প্রায়ই হয় না, ঘুরে যেতে হয়।',
    ],
    'qa' => [
        ['প্রতিটা সিঁড়ির কি সত্যিই সমাধান আছে?', 'হ্যাঁ। কম্পিউটার আগে শব্দ-তালিকার সব শব্দের মধ্যে খুঁজে দেখে কোন শব্দ থেকে কোন শব্দে এক অক্ষর বদলে যাওয়া যায়, তারপর শুরু থেকে লক্ষ্য পর্যন্ত সবচেয়ে ছোট পথটা বার করে। পথ না থাকলে সেই জোড়া খেলায় আসেই না।'],
        ['কোন শব্দগুলো ধরা হয়?', 'হাতপাখার যাচাই করা শব্দ-তালিকার চেনা বাংলা শব্দ: সিঁড়ির শুরু আর শেষের শব্দ ২,২৫৬টা শব্দের তালিকা থেকে, মাঝের ধাপে তার সঙ্গে আরও হাজার দুয়েক ছোট রোজকার শব্দ চলে (দাগ, দাস, দাবি, গতি, মতি, চুরি)। ক্রিয়াপদের রূপ (করল, যাব) ধরা হয় না। নাম বা বানানো শব্দ নেই। নিচে যে অক্ষরগুলো বেছে নিতে দেওয়া হয়, তার প্রতিটা বসালে ওই তালিকারই একটা শব্দ হয়; তাই ভুল শব্দ বানানোর ভয় নেই, ভাবতে হয় শুধু কোন পথে গেলে লক্ষ্যে পৌঁছনো যাবে।'],
        ['একই সিঁড়ি কি বারবার আসে?', 'না। প্রতি স্তরে ৩৬০টা সিঁড়ি: ষাটটা "পথ"-এ বাঁধা, বাকি তিনশোর একটা অংশ রোজ "খেলা"-য় আসে, আর সেই অংশের সবগুলো একবার করে না আসা পর্যন্ত কোনোটা ফেরে না।'],
    ],
    // five ladders, thirty points each at the very most
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 150, 'min_secs' => 8, 'per_sec' => 10, 'base' => 30],
    // PLAN 2 (D3): the run draws from the 300 puzzles of a level that are not on its পথ
    'pool' => static fn (string $level): int => max(0, count($build()['puzzles'][$level] ?? []) - 60),
    'pool_kind' => 'puzzle',
    // PLAN 3: the পথ: the first sixty puzzles of each level, the same for everyone, for ever
    'stages' => static fn (string $level): array => array_slice($build()['puzzles'][$level] ?? [], 0, 60),
    // the day's 30 puzzles of the level (a window over the other 300 that moves on every day); the words travel once, with the first level
    'data' => static function (string $day, string $level) use ($build): array {
        $all = array_slice($build()['puzzles'][$level] ?? [], 60);
        $n = count($all);
        $from = $n ? (intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400) * 30) % $n : 0;
        $out = [];
        for ($i = 0; $i < min(30, $n); $i++) {
            $out[] = $all[($from + $i) % $n];
        }

        return ['puzzles' => $out] + ($level === 'sohoj' ? ['words' => implode(' ', $build()['words'])] : []);
    },
];
