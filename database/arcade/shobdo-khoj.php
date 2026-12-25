<?php

/**
 * D494: শব্দ-খোঁজ (Word Search): a grid of Bengali অক্ষর with the day's listed words hidden in straight lines.
 * Words: database/content/arcade/words-bn.php only. The server chooses the words; the grid is laid out in the browser
 * from the day's seed (the same for everyone) and PROVED there before it is shown: every listed word must stand in
 * the grid exactly once, counting all eight directions (resources/js/arcade/games/shobdo-khoj.js).
 *
 * Here the words are shown to the player, so they are not secret answers and do not go through the 180-day ledger
 * (that would use up words the answer games need). Instead each level walks through its own list in a fixed order,
 * a few words a day, so a word comes back only when the whole list has gone round: about 197 days on সহজ, 199 on
 * মাঝারি, 181 on কঠিন. No word of a puzzle may sit inside another (কাল in সকাল): that would hide it twice.
 */
$letters = fn (string $w): array => \App\Support\WordGame::letters($w);
$rules = ['sohoj' => ['n' => 5, 'side' => 5], 'majhari' => ['n' => 6, 'side' => 6], 'kothin' => ['n' => 7, 'side' => 7]];
$lists = function (string $level): array {
    static $made = [];
    if (! $made) {
        $all = require database_path('content/arcade/words-bn.php');
        $pick = fn (string $lv, callable $ok) => array_map(fn ($r) => \Normalizer::normalize($r[0], \Normalizer::FORM_C), array_values(array_filter($all[$lv], $ok)));
        $made = [
            'sohoj' => $pick('sohoj', fn ($r) => true),                                                         // 2-3 অক্ষর
            'majhari' => array_merge($pick('sohoj', fn ($r) => $r[1] === 3), $pick('majhari', fn ($r) => true)),   // 3-4 অক্ষর
            'kothin' => array_merge($pick('majhari', fn ($r) => true), $pick('kothin', fn ($r) => true)),       // 3-6 অক্ষর
        ];
        foreach ($made as &$list) {
            $list = array_values(array_unique($list));
            sort($list);
        }
    }

    return $made[$level];
};
/** $n words from the level's fixed order, starting at $from; a word that sits inside another (either way round) is passed over */
$take = function (string $level, string $salt, int $from) use ($lists, $letters, $rules): array {
    $order = (new \App\Arcade\Rand(crc32('shobdo-khoj|'.$salt.'|'.$level)))->shuffle($lists($level));
    $n = $rules[$level]['n'];
    $inside = function (array $a, array $b): bool {       // is $a a run inside $b, forwards or backwards?
        foreach ([$a, array_reverse($a)] as $x) {
            for ($i = 0; $i + count($x) <= count($b); $i++) {
                if (array_slice($b, $i, count($x)) === $x) {
                    return true;
                }
            }
        }

        return false;
    };
    $out = [];
    for ($i = 0; $i < $n; $i++) {   // a word passed over is not replaced: the next day's words stay the next day's
        $word = $order[($from + $i) % count($order)];
        $tiles = $letters($word);
        $clash = count($tiles) > $rules[$level]['side'] || $tiles === array_reverse($tiles);   // too long, or reads the same both ways (it would stand twice)
        foreach ($out as $other) {
            $clash = $clash || $inside($tiles, $letters($other)) || $inside($letters($other), $tiles);
        }
        if (! $clash) {
            $out[] = $word;
        }
    }

    return $out;
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'ছকের নিচে দিনের শব্দগুলো লেখা আছে। প্রতিটা শব্দ ছকের মধ্যে এক সরলরেখায় লুকিয়ে আছে। শব্দের প্রথম অক্ষর থেকে শেষ অক্ষর পর্যন্ত আঙুল টানুন।',
        'টানতে অসুবিধা হলে প্রথম অক্ষরে একবার, শেষ অক্ষরে একবার টোকা দিলেও হয়। শেষ থেকে শুরুর দিকে টানলেও ধরা হয়।',
        'প্রতি শব্দে ১০ পয়েন্ট। সব শব্দ বাঁধা সময়ের আগে পেলে যত সেকেন্ড বাকি, তত বাড়তি পয়েন্ট। "ইঙ্গিত" একটা শব্দের প্রথম অক্ষর দেখায়, ঘড়িতে ১৫ সেকেন্ড যোগ হয়।',
        'সব শব্দ পেলে একটা তারা, বাঁধা সময়ের মধ্যে পেলে দুটো, অর্ধেক সময়ে পেলে তিনটে। বাঁধা সময়: সহজে ১ মিনিট, মাঝারিতে ২, কঠিনে ৩।',
        'রোজকার ছকের পরে আরও খেলতে চাইলে "পথ" খুলুন: প্রতি স্তরে ষাটটা করে ছক।',
    ],
    'levels' => [
        'sohoj' => 'পাঁচ ঘর × পাঁচ ঘরের ছক, পাঁচটা ছোট শব্দ; শব্দ শুধু বাঁ থেকে ডাইনে বা উপর থেকে নিচে। ফাঁকা ঘরেও শব্দগুলোরই অক্ষর বসে, তাই চোখ ভুল জায়গায় আটকায়।',
        'majhari' => 'ছয় × ছয় ছক, ছ\'টা শব্দ; কোনাকুনিও থাকে (উপর থেকে নিচে নামা বা নিচ থেকে উপরে ওঠা)।',
        'kothin' => 'সাত × সাত ছক, সাতটা লম্বা শব্দ; আট দিকেই থাকতে পারে, উল্টো দিকেও। ফাঁকা ঘরে শব্দগুলোরই অক্ষর বসানো, তাই ভুল পথ অনেক।',
    ],
    'qa' => [
        ['একটা শব্দ কি ছকে দু\'জায়গায় থাকতে পারে?', 'না। ছক সাজানোর পর খেলাটা নিজে গুনে দেখে: তালিকার প্রতিটা শব্দ আট দিক মিলিয়ে ঠিক এক জায়গাতেই আছে কি না। না থাকলে ছকটা ফেলে নতুন করে সাজানো হয়।'],
        ['সবাই কি একই ছক পান?', 'হ্যাঁ। প্রতি স্তরে রোজ একটা ছক, সবার জন্য একই শব্দ আর একই সাজানো; নতুন ছক আসে রাত বারোটায় (ভারতের সময়)।'],
        ['একই শব্দ কি তাড়াতাড়ি ফিরে আসে?', 'না। প্রতিটা স্তর নিজের শব্দ-তালিকা ধরে এগোয়; তালিকা পুরো ঘুরে গেলে তবেই একটা শব্দ ফেরে। তাতে ছ\'মাসের বেশি লাগে, আর তখনও ছকটা নতুন করে সাজানো হয়।'],
    ],
    // seven words (70) and at most 180 seconds left
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 250, 'min_secs' => 5],
    'pool' => 'generated',
    'days' => fn (string $level) => intdiv(count($lists($level)), $rules[$level]['n']),   // days before a word comes back
    'data' => function (string $day, string $level) use ($take, $rules, $lists) {
        $d = max(0, (int) floor((strtotime($day) - strtotime('2026-12-25')) / 86400));
        $n = $rules[$level]['n'];

        return ['side' => $rules[$level]['side'], 'words' => $take($level, 'day', ($d % intdiv(count($lists($level)), $n)) * $n)];
    },
    // the পথ: sixty word lists a level; each grid is laid out and proved in the browser from the stage's own seed
    'stages' => fn (string $level) => array_map(fn (int $s) => ['side' => $rules[$level]['side'], 'words' => $take($level, 'path', ($s - 1) * $rules[$level]['n'])], range(1, 60)),
];
