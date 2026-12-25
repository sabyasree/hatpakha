<?php

/**
 * D494: পাখা-শব্দ (Fan Words). The game itself: resources/js/arcade/games/pakha-shobdo.js.
 *
 * After the play-test (D496) the day's fan is built here, from database/content/arcade/accept-bn.php:
 *  - the words a player is ASKED to find are common dictionary words only (its 'target' list: nouns, adjectives; never
 *    a verb ending such as করব or খেলছি). The fan grows from one such word, dealt through ArcadeDeal (so it rests 180
 *    days in every word game), then takes the অক্ষর that open the most target words.
 *  - every other real word that the fan can spell (its 'accept' list: verb forms, pronouns, bookish words, and the
 *    words অক্ষরজাল has learnt from the magazine) is COUNTED when a player makes it, as a বাড়তি শব্দ: full points for
 *    its length (D500; it was one point), towards the day's target too, only outside the count of words to find.
 *    A word in neither list is not "wrong" (D500): the game says it is not in the list and offers "যোগ করতে বলুন".
 *    Nobody is told "not a word" for কবর or রব again, and nobody has to guess a verb form to finish the day.
 * The first builder (App\Arcade\FanWords) is gone: nothing read it any more.
 *
 * What honestly changes with the level:
 *   সহজ    five অক্ষর, any of them may be left out; half of the day's points is full marks
 *   মাঝারি  six অক্ষর, the middle one must be in every word; six tenths is full marks
 *   কঠিন   seven অক্ষর grown from a longer word, the middle one must be in every word; six tenths is full marks (D500)
 */
$rules = [
    'sohoj' => ['tiles' => 5, 'centre' => false, 'seed' => 3, 'full' => 0.5, 'few' => 8],
    'majhari' => ['tiles' => 6, 'centre' => true, 'seed' => 3, 'full' => 0.6, 'few' => 8],
    'kothin' => ['tiles' => 7, 'centre' => true, 'seed' => 4, 'full' => 0.6, 'few' => 8],
];
$maxWords = 30;      // a day never asks for more than this (the longest are kept, then the shortest)
$letters = fn (string $w): array => \App\Support\WordGame::letters($w);
$sum = fn (string $w): string => substr(hash('fnv1a32', $w), 0, 6);

/** [word => its অক্ষর] for the words asked for, and for every word that counts. Words of 2 to 9 অক্ষর. */
$books = function (?string $day = null) use ($letters): array {
    static $made = [];
    $key = (string) $day;
    if (! isset($made[$key])) {
        $lists = require database_path('content/arcade/accept-bn.php');
        $names = array_flip($lists['names']);
        $tiles = function (array $words) use ($letters, $names): array {
            $out = [];
            foreach ($words as $w) {
                $w = \Normalizer::normalize((string) $w, \Normalizer::FORM_C);
                $t = $letters($w);
                if (count($t) >= 2 && count($t) <= 9 && ! isset($names[$w])) {
                    $out[$w] = $t;
                }
            }

            return $out;
        };
        // the words অক্ষরজাল learnt from the magazine count too (never asked for: they may be inflected)
        $made[$key] = [$tiles($lists['target']), $tiles(array_merge($lists['accept'], array_keys(\App\Support\Akshorjal::dictionary($day))))];
    }

    return $made[$key];
};

/** the words a day's fan may grow from: target words of exactly this many different অক্ষর */
$seeds = function (string $level) use ($rules, $books): array {
    static $made = [];
    if (! isset($made[$level])) {
        $want = $rules[$level]['seed'];
        $out = [];
        foreach ($books()[0] as $word => $tiles) {
            if (count($tiles) === $want && count(array_unique($tiles)) === $want) {
                $out[] = (string) $word;
            }
        }
        sort($out);
        $made[$level] = $out;
    }

    return $made[$level];
};

$points = fn (array $tiles): int => [2 => 2, 3 => 4, 4 => 7][count($tiles)] ?? 10;

/** the fan grown from one word: the puzzle as the browser gets it, plus 'list' (the target words, for tests and "গতকাল") */
$build = function (string $root, string $level, int $seed, ?string $day = null) use ($rules, $books, $letters, $points, $sum, $maxWords): array {
    $rule = $rules[$level];
    [$target, $accept] = $books($day);
    $sets = array_map(fn ($tiles) => array_values(array_unique($tiles)), $target);
    $start = array_values(array_unique($target[$root] ?? $letters($root)));
    $best = null;
    // five fans are grown from the word (each begins with a different one of the best next অক্ষর, then always takes the
    // অক্ষর that completes the most target words); the fan with the most words to find is the day's
    for ($path = 0; $path < 5; $path++) {
        $have = $start;
        for ($step = 0; count($have) < $rule['tiles']; $step++) {
            $gain = [];
            foreach ($sets as $tiles) {
                $missing = array_diff($tiles, $have);
                if (count($missing) === 1) {
                    $m = reset($missing);
                    $gain[$m] = ($gain[$m] ?? 0) + 1;
                }
            }
            if (! $gain) {
                foreach ($sets as $tiles) {
                    foreach (array_diff($tiles, $have) as $m) {
                        $gain[$m] = ($gain[$m] ?? 0) + 1;
                    }
                }
            }
            $keys = array_map('strval', array_keys($gain));
            usort($keys, fn ($x, $y) => [$gain[$y], $x] <=> [$gain[$x], $y]);
            $have[] = $keys[$step === 0 ? min($path, count($keys) - 1) : 0];
        }
        $can = array_filter($sets, fn ($tiles) => ! array_diff($tiles, $have));
        $centre = null;
        if ($rule['centre']) {
            // the middle অক্ষর: the one of the first word's own that is in the most words (so that word always counts)
            $most = -1;
            foreach ($start as $tile) {
                $n = count(array_filter($can, fn ($tiles) => in_array($tile, $tiles, true)));
                if ($n > $most) {
                    [$most, $centre] = [$n, $tile];
                }
            }
            $can = array_filter($can, fn ($tiles) => in_array($centre, $tiles, true));
        }
        if ($best === null || count($can) > count($best[2])) {
            $best = [$have, $centre, $can];
        }
        if (count($can) >= $maxWords) {
            break;
        }
    }
    [$have, $centre, $can] = $best;
    $words = array_map('strval', array_keys($can));
    // a long list is cut to the words most worth finding: the longest first, then the shortest; the first word always stays
    usort($words, fn ($a, $b) => [$b === $root ? 1 : 0, count($target[$b]), $a] <=> [$a === $root ? 1 : 0, count($target[$a]), $b]);
    $words = array_slice($words, 0, $maxWords);
    sort($words);
    $asked = array_flip($words);
    // every other real word of these অক্ষর counts as a বাড়তি শব্দ (a target word cut from a long list too)
    $extra = [];
    foreach ($accept as $word => $tiles) {
        if (! isset($asked[$word]) && ! array_diff($tiles, $have) && (! $centre || in_array($centre, $tiles, true))) {
            $extra[] = $sum((string) $word);
        }
    }
    $total = array_sum(array_map(fn ($w) => $points($target[$w]), $words)) + (isset($asked[$root]) ? 10 : 0);
    $outer = (new \App\Arcade\Rand($seed))->shuffle(array_values(array_diff($have, [$centre])));

    return [
        'tiles' => $outer, 'centre' => $centre, 'min' => 2, 'count' => count($words), 'total' => $total,
        // D500: the target is a share of the plain word points; the root word's ten are a bonus on top, not part of the bar a
        // player must clear (ten of thirteen words on hard gave no star while the root was missing)
        'full' => (int) ceil(($total - (isset($asked[$root]) ? 10 : 0)) * $rule['full']),
        // not for reading over a shoulder: the list travels packed, as the older games' answers do
        'words' => base64_encode(json_encode(array_map(fn ($w) => $target[$w], $words), JSON_UNESCAPED_UNICODE)),
        'root' => $sum($root),                  // the word the fan grew from: ten points more
        'extra' => implode('', $extra),         // checksums of the other real words these অক্ষর spell
        'list' => $words,
    ];
};

/**
 * The day's fan. Two words are dealt a day through the ledger (both rest 180 days in every word game); the fan grows
 * from the first that gives enough words to find. If neither does (about one day in thirty), the list is walked on
 * from the first word. The pool is far more than twice 365, so the list still lasts; 'per_day' => 2 below tells the
 * desk's "days left" count (ArcadeDeal::low) that two words leave the list each day.
 */
$day = function (string $day, string $level) use ($rules, $seeds, $build): array {
    $pool = $seeds($level);
    $dealt = array_map('strval', \App\Support\ArcadeDeal::daily('pakha-shobdo', $level, $day, 'word', $pool, 2)) ?: [$pool[0]];
    $seed = \App\Support\ArcadeDeal::seed('pakha-shobdo', $level, $day);
    $at = (int) array_search($dealt[0], $pool, true);
    for ($try = 1; $try <= 40; $try++) {
        $dealt[] = $pool[($at + $try * 37) % count($pool)];
    }
    $fan = null;
    foreach ($dealt as $root) {
        $made = $build($root, $level, $seed, $day);
        if ($fan === null || $made['count'] > $fan['count']) {
            $fan = $made;
        }
        if ($fan['count'] >= $rules[$level]['few']) {
            break;
        }
    }

    return $fan;
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'পাখার অক্ষরগুলোতে টোকা দিয়ে শব্দ বানান, তারপর "জমা দিন"। একই অক্ষর একটা শব্দে যত বার খুশি ব্যবহার করা যায়।',
        'মাঝারি আর কঠিন স্তরে পাখার গোড়ার লাল অক্ষরটা প্রতিটা শব্দে থাকতেই হবে।',
        'দুই অক্ষরের শব্দে ২ পয়েন্ট, তিনে ৪, চারে ৭, পাঁচ বা তার বেশিতে ১০। রোজের পাখা একটা শব্দ থেকে গড়া: সেই "মূল শব্দ" পেলে আরও ১০।',
        'উপরে যে ক\'টা শব্দ গোনা হয়, সেগুলো চেনা অভিধানের শব্দ। তার বাইরে অন্য কোনো ঠিক শব্দ বানালে (যেমন ক্রিয়ার রূপ "করব", "বলল") সেটা "বাড়তি শব্দ": অক্ষর গুনে পুরো পয়েন্টই পায় আর লক্ষ্যের দিকে এগোয়, শুধু উপরের শব্দ-গোনায় ধরা হয় না।',
        'কোনো শব্দ আমাদের তালিকায় না থাকলে খেলা শুধু সেটা জানায়: কিছু কাটা যায় না। শব্দটা ঠিক মনে হলে পাখার নিচে "এই শব্দটা যোগ করতে বলুন" টিপুন।',
        'মাপকাঠির দাগটা দিনের লক্ষ্য (মূল শব্দের বাড়তি ১০ বাদ দিয়ে হিসেব করা): সেখানে পৌঁছলে একটা তারা, সঙ্গে দশে আট ভাগ শব্দ পেলে দুটো, সব ক\'টা পেলে তিনটে।',
        'অক্ষর গুলিয়ে নিতে "ঘোরান" টিপুন। শব্দ মনে না এলে একটু পরে ফিরে আসুন: দিনভর খেলা জমা থাকে।',
        'আর পারছেন না মনে হলে "আজকের মতো শেষ" দু\'বার টিপুন; তখন বাকি শব্দগুলোও দেখা যাবে। পাখার নিচে গতকালের শব্দগুলোও থাকে।',
    ],
    'levels' => [
        'sohoj' => 'পাঁচটা অক্ষর; যে কোনো অক্ষর বাদ দেওয়া চলে। দিনের মোট পয়েন্টের অর্ধেক পেলেই পুরো পয়েন্ট।',
        'majhari' => 'ছ\'টা অক্ষর; গোড়ার লাল অক্ষরটা প্রতিটা শব্দে চাই। দশে ছয় ভাগ পেলে পুরো পয়েন্ট।',
        'kothin' => 'সাতটা অক্ষর, লম্বা শব্দ থেকে গড়া; লাল অক্ষরটা প্রতিটা শব্দে চাই। দশে ছয় ভাগ পেলে পুরো পয়েন্ট।',
    ],
    'qa' => [
        ['কোন শব্দগুলো ধরা হয়?', 'দু\'রকম। যে শব্দগুলো খুঁজতে বলা হয় সেগুলো রোজকার চেনা বিশেষ্য-বিশেষণ: ক্রিয়ার রূপ (করব, খেলছি) খুঁজতে বলা হয় না। আর হাতপাখার বড় শব্দ-তালিকার অন্য যে কোনো শব্দ বানালে সেটা "বাড়তি শব্দ" হিসেবে পুরো পয়েন্ট পায়। নাম, গালাগাল বা বানানো শব্দ তালিকায় নেই। হাতে গড়া তালিকায় কোনো ঠিক শব্দ বাদ পড়তেই পারে: তখন কিছু কাটা যায় না, আর পাখার নিচের "এই শব্দটা যোগ করতে বলুন" থেকে এক টোকায় আমাদের জানানো যায়।'],
        ['"অক্ষর" বলতে কী বোঝানো হচ্ছে?', 'বাংলায় যেভাবে গোনা হয়: ব্যঞ্জনের সঙ্গে তার কার আর যুক্তাক্ষর মিলে একটা অক্ষর। যেমন "প্রজাপতি" শব্দে চারটে: প্র, জা, প, তি।'],
        ['একই অক্ষরগুলো কি আবার ফিরে আসবে?', 'যে শব্দ থেকে দিনের পাখা গড়া হয়, সেটা অন্তত ছ\'মাস হাতপাখার কোনো শব্দের খেলায় ফেরে না।'],
    ],
    // the day's points; a day never holds more than 40 words, so 400 is out of reach
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 900, 'min_secs' => 5, 'per_sec' => 6, 'base' => 20],
    // PLAN 2 (D3): the words a day's fan may grow from, per level; ArcadeRegistryTest wants a year of them
    'pool' => fn (string $level) => count($seeds($level)),
    'per_day' => 2,
    'pool_kind' => 'word',
    'data' => function (string $today, string $level) use ($day, $seeds, $build) {
        $fan = $day($today, $level);
        unset($fan['list']);
        // "গতকালের শব্দ": yesterday's fan and its words, shown under today's (it teaches which words are asked for). Only if
        // yesterday was dealt: nothing is dealt backwards.
        $before = \Illuminate\Support\Carbon::parse($today)->subDay()->toDateString();
        $was = \Illuminate\Support\Facades\DB::table('arcade_used')->where(['game' => 'pakha-shobdo', 'level' => $level, 'day' => $before])->exists();
        if ($was) {
            $old = $day($before, $level);
            $fan['yesterday'] = ['tiles' => array_values(array_filter([...$old['tiles'], $old['centre']])), 'words' => $old['list']];
        }

        return $fan;
    },
    'build' => $build,     // for the test
    'seeds' => $seeds,
    'day' => $day,
];
