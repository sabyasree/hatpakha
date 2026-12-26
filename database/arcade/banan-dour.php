<?php

/**
 * D494: বানানের দৌড় (Spelling Sprint), an endless game of sixty seconds: one word, two to four spellings, tap the right
 * one. Words, wrong spellings and the one-line reasons: database/content/arcade/misspellings-bn.php, which reads the
 * checked বানান যাচাই lists (spelling.php, spelling-2.php); nothing is new. The browser gets a day's slice of 90 words
 * a level; the slice moves on every day, so the whole list goes round before a word comes back.
 * The game itself: resources/js/arcade/games/banan-dour.js.
 */
$rows = function (string $level): array {
    static $all = null;
    $all ??= require database_path('content/arcade/misspellings-bn.php');
    $out = array_values(array_filter($all[$level] ?? [], fn ($r) => count($r[1]) >= 3));
    usort($out, fn ($a, $b) => strcmp($a[0], $b[0]));

    return $out;
};
$slice = 90;

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'একটা শব্দের কয়েক রকম বানান দেখানো হবে; তার মধ্যে একটাই ঠিক। ঠিক বানানটায় টোকা দিন। কম্পিউটারে ১, ২, ৩, ৪ বোতামেও হয়।',
        'সময় ৬০ সেকেন্ড। ঠিক হলে ১০ পয়েন্ট, আর পরপর ঠিক হলে প্রতি বার ২ করে বাড়তি (৩০ পর্যন্ত)। ভুল হলে ঠিক বানানটা দেখিয়ে দেওয়া হয়, ৩ সেকেন্ড কাটে আর টানা ঠিকের হিসেব গোড়া থেকে শুরু হয়।',
        'অর্ধেক সময়ের পর বানানের সংখ্যা একটা বাড়ে। শেষ ১৫ সেকেন্ডে "শেষ দৌড়": প্রতিটা ঠিক উত্তরে দ্বিগুণ পয়েন্ট।',
        '৮টা ঠিক হলে একটা তারা, ১৬টায় দুটো, ২৪টায় তিনটে। খেলা শেষে যে বানানগুলো ভুল হয়েছিল, কারণ-সহ দেখে নিন; পরের দৌড়ে সেগুলো একবার করে ফিরে আসে।',
    ],
    'levels' => [
        'sohoj' => 'ছোট শব্দ: দুই অক্ষরের (যুক্তাক্ষর থাকতে পারে), বা যুক্তাক্ষর ছাড়া তিন অক্ষরের। দুটো বানানের মধ্যে বাছাই, অর্ধেক সময়ের পর তিনটে।',
        'majhari' => 'যুক্তাক্ষর-সহ তিন অক্ষরের শব্দ; তিনটে বানানের মধ্যে বাছাই, অর্ধেক সময়ের পর চারটে।',
        'kothin' => 'চার বা তার বেশি অক্ষরের শব্দ; গোড়া থেকেই চারটে বানান, আর ভুল হলে ৫ সেকেন্ড কাটে।',
    ],
    'qa' => [
        ['কোন বানানকে ঠিক ধরা হয়েছে?', 'হাতপাখার বানান যাচাই খেলার তালিকাটাই এখানে ব্যবহার হয়। তাতে শুধু সেই শব্দগুলো আছে, যেগুলোর বানান পশ্চিমবঙ্গ বাংলা আকাদেমি আর ঢাকার বাংলা একাডেমি দু\'জায়গাতেই এক; যে বানান নিয়ে মতভেদ আছে, সেগুলো বাদ। প্রতিটা শব্দের সঙ্গে এক লাইনে কারণও লেখা আছে; ভুল হলে খেলার শেষে সেটা দেখা যায়।'],
        ['একই শব্দ কি বারবার আসে?', 'না। রোজ প্রতি স্তরে নব্বইটা শব্দ থাকে, সেগুলো শেষ না হলে কোনো শব্দ ফেরে না। পরদিন অন্য নব্বইটা আসে; পুরো তালিকা ঘুরে গেলে তবেই পুরোনো শব্দ ফেরে।'],
        ['বানান যাচাই খেলার সঙ্গে এর তফাত কী?', 'বানান যাচাই রোজকার ধীরেসুস্থে খেলা, দিনে একবার। বানানের দৌড় ঘড়ি ধরে: এক মিনিটে যত পারেন, যত বার খুশি।'],
    ],
    // the most a right answer gives is 30, doubled in the last quarter = 60; nobody answers faster than about one a second
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 4000, 'min_secs' => 8, 'per_sec' => 60, 'base' => 60],
    'pool' => fn (string $level) => count($rows($level)),
    'pool_kind' => 'word',
    'slice' => $slice,
    'data' => function (string $day, string $level) use ($rows, $slice) {
        $list = (new \App\Arcade\Rand(crc32('banan-dour|'.$level)))->shuffle($rows($level));
        $from = max(0, (int) floor((strtotime($day) - strtotime('2026-12-25')) / 86400)) * $slice;
        $out = [];
        for ($i = 0; $i < min($slice, count($list)); $i++) {
            [$right, $wrong, $note] = $list[($from + $i) % count($list)];
            $out[] = [$right, array_slice($wrong, 0, 3), $note];
        }

        return ['words' => $out];
    },
];
