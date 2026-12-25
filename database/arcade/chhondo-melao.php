<?php

/**
 * D494: ছন্দ মেলাও (Find the Rhyme), an endless run with no levels to choose: it gets harder on a fixed curve.
 * The rhyme groups are the checked ones of database/content/arcade/rhymes-bn.php (153 sounds, 721 words; every word
 * in one group only, so a word of another group is always a safe wrong answer). Nothing is made up here.
 * The game itself: resources/js/arcade/games/chhondo-melao.js.
 */
$groups = static fn (): array => require database_path('content/arcade/rhymes-bn.php');

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'উপরে একটা শব্দ দেখানো হবে। নিচের শব্দগুলোর মধ্যে যেটা তার সঙ্গে ছন্দে মেলে, মানে শেষটা একই রকম শোনায়, সেটায় টোকা দিন। যেমন "মালা"-র সঙ্গে "তালা"।',
        'মিল ধরা হয় কানে, বানানে নয়: "মন" আর "কোণ" মেলে, "দেশ" আর "শেষ" মেলে।',
        'প্রতিটা ঠিক উত্তরে ১০ পয়েন্ট ("দুটোই বাছুন" প্রশ্নে ২০)। পরপর পাঁচটা ঠিক হলে দ্বিগুণ, দশটা হলে তিন গুণ। তিনটে ভুল হলে খেলা শেষ; ভুল হলে মিলের শব্দগুলো দেখিয়ে দেওয়া হয়।',
        'খেলা ধাপে ধাপে বদলায়: পাঁচটা প্রশ্নের পর তিনটের বদলে চারটে শব্দ, আর ভুল শব্দগুলোও একই অক্ষরে শেষ হয় (চোখে নয়, কানে মেলাতে হয়); এগারোটার পর "দুটোই বাছুন" (ছ\'টার মধ্যে দুটো মেলে), সতেরোটার পর "কোনটা মেলে না?", তেইশটার পর প্রতিটা প্রশ্নে সময় বাঁধা।',
        '১০০ পয়েন্টে একটা তারা, ৩০০-য় দুটো, ৮০০-য় তিনটে।',
    ],
    'qa' => [
        ['ছন্দের মিল বা অন্ত্যমিল কী?', 'দুটো শব্দের শেষ দিকটা একই রকম শোনালে তাদের মিল হয়: জল ও ফল, খেলা ও মেলা, বাড়ি ও গাড়ি। ছড়া আর কবিতার লাইনের শেষে এই মিলই কানে লাগে। এই খেলায় শেষের স্বর আর তার পরের ধ্বনি এক হলে তবেই মিল ধরা হয়েছে।'],
        ['বানান আলাদা হলেও কি মেলে?', 'মেলে, যদি একই রকম শোনায়। "ঋণ" আর "দিন", "মন" আর "কোণ" কানে একই। উল্টোটাও সত্যি: বানান কাছাকাছি হলেও "জল" আর "জাল" মেলে না।'],
        ['একই শব্দ কি বারবার আসে?', 'না। রোজ তালিকার একটা অংশ খেলায় আসে, আর সেই অংশের সব শব্দ একবার করে প্রশ্ন না হওয়া পর্যন্ত কোনোটা ফেরে না। পরের দিন অন্য শব্দ আসে।'],
    ],
    // at most 60 points an answer (a "pick both" at three times), and an answer takes over a second
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 20000, 'min_secs' => 5, 'per_sec' => 45, 'base' => 60],
    'ramp' => '৫টা প্রশ্নের পর চারটে শব্দ আর কাছাকাছি ধ্বনির ভুল শব্দ, ১১টার পর "দুটোই বাছুন", ১৭টার পর "কোনটা মেলে না?", ২৩টার পর প্রতি প্রশ্নে ৯ সেকেন্ড (কমে ৫ পর্যন্ত)।',
    'pool' => static fn (string $level): int => array_sum(array_map(static fn (array $g): int => count($g[1]), $groups())),
    'pool_kind' => 'word',
    // the day's 70 rhyme groups (a window that moves on every day): each row is the ending, then its words
    'data' => static function (string $day, string $level) use ($groups): array {
        $all = $groups();
        usort($all, static fn (array $a, array $b): int => strcmp(sha1('cm|'.$a[0]), sha1('cm|'.$b[0])));
        $n = count($all);
        $from = (intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400) * 59) % $n;
        $out = [];
        for ($i = 0; $i < min(70, $n); $i++) {
            [$end, $words] = $all[($from + $i) % $n];
            $out[] = array_merge([$end], $words);
        }

        return ['groups' => $out];
    },
];
