<?php

/**
 * D494: যুক্তাক্ষর গড়ো (Build the Conjunct), an endless run with no levels to choose: it gets harder on a fixed curve.
 * The conjuncts, their parts and their example words are the checked ones of database/content/arcade/juktakkhor-bn.php
 * (from the বাংলা শিখি lesson); nothing is made up here. A question is one conjunct inside one real word.
 * The game itself: resources/js/arcade/games/juktakkhor-goro.js.
 */
$rows = static fn (): array => require database_path('content/arcade/juktakkhor-bn.php');

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'একটা শব্দ দেখানো হবে, তার একটা যুক্তাক্ষর রঙিন। নিচের অক্ষরগুলো থেকে পরপর টোকা দিয়ে বলুন, কোন কোন অক্ষর জুড়ে ওই যুক্তাক্ষর হয়েছে। যেমন "রক্ত"-এর ক্ত = ক + ত।',
        'মাঝে মাঝে উল্টো প্রশ্ন আসে: অক্ষরগুলো দেওয়া থাকে (ক + ষ), চারটে যুক্তাক্ষরের মধ্যে ঠিকটা বেছে নিতে হয়।',
        'প্রতিটা ঠিক উত্তরে ১০ পয়েন্ট। পরপর পাঁচটা ঠিক হলে প্রতিটায় ২০, দশটা হলে ৩০। তিন সেকেন্ডের মধ্যে উত্তর দিলে "চটপট": আরও ৫। ভুল হলে টানা-গোনা আবার শূন্য থেকে।',
        'তিনটে ভুল হলে খেলা শেষ। ভুল হলে ঠিক উত্তরটা দেখিয়ে দেওয়া হয়, তাই পরের বার মনে থাকবে।',
        'খেলা ধাপে ধাপে কঠিন হয়: ছ\'টা প্রশ্নের পর উল্টো প্রশ্ন আসে, বারোটার পর দেখতে কাছাকাছি অক্ষর মেশে (ন আর ণ, শ ষ স), আঠারোটার পর তিন অক্ষরের যুক্তাক্ষর, চব্বিশটার পর প্রতিটা প্রশ্নে সময় বাঁধা।',
        '৮০ পয়েন্টে একটা তারা, ২৫০-এ দুটো, ৬০০-য় তিনটে।',
    ],
    'qa' => [
        ['যুক্তাক্ষর কী?', 'দুই বা তিনটে ব্যঞ্জন মাঝখানে স্বর ছাড়া জুড়ে গেলে যে অক্ষর হয়, সেটাই যুক্তাক্ষর। যেমন ক আর ত জুড়ে ক্ত (রক্ত), ক আর ষ জুড়ে ক্ষ (পরীক্ষা), জ আর ঞ জুড়ে জ্ঞ (জ্ঞান)। অনেক যুক্তাক্ষরের চেহারা তার অক্ষরগুলোর থেকে আলাদা, তাই চিনতে অভ্যাস লাগে।'],
        ['খেলায় কতগুলো যুক্তাক্ষর আছে?', 'হাতপাখার "বাংলা শিখি" পাঠের ১৭১টা যুক্তাক্ষর, প্রতিটার সঙ্গে এক বা দুটো চেনা শব্দ। রোজ তার একটা অংশ খেলায় আসে, পরের দিন অন্য অংশ।'],
        ['একই প্রশ্ন কি বারবার আসে?', 'না। দিনের সব প্রশ্ন একবার করে না আসা পর্যন্ত কোনোটা ফেরে না, আর পরের দিন নতুন যুক্তাক্ষর আসে।'],
    ],
    // at most 30 points an answer, and an answer (two taps and the pause before the next) takes over a second
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 20000, 'min_secs' => 5, 'per_sec' => 35, 'base' => 30],
    'ramp' => '৬টা প্রশ্নের পর উল্টো প্রশ্ন, ১২টার পর কাছাকাছি চেহারার অক্ষর, ১৮টার পর তিন অক্ষরের যুক্তাক্ষর, ২৪টার পর প্রতি প্রশ্নে ১০ সেকেন্ড (কমে ৬ পর্যন্ত)।',
    // PLAN 2 (D3): a question is a conjunct in a word; 171 conjuncts, 323 such pairs
    'pool' => static fn (string $level): int => array_sum(array_map(static fn (array $r): int => count($r[2]), $rows())),
    'pool_kind' => 'item',
    // the day's part of the list: 100 conjuncts, a window that moves on every day (the whole list never travels)
    'data' => static function (string $day, string $level) use ($rows): array {
        $all = $rows();
        usort($all, static fn (array $a, array $b): int => strcmp(sha1('jg|'.$a[0]), sha1('jg|'.$b[0])));
        $n = count($all);
        $from = (intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400) * 71) % $n;
        $out = [];
        for ($i = 0; $i < min(100, $n); $i++) {
            [$c, , $words] = $all[($from + $i) % $n];
            $out[] = array_merge([$c], $words);
        }

        return ['items' => $out];
    },
];
