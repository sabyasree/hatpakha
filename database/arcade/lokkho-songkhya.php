<?php

/**
 * D494: লক্ষ্য সংখ্যা (Target Number). The page texts, the levels, the score rule and the day's puzzle
 * (made and solved on the server: App\Arcade\TargetNumber). The game itself: resources/js/arcade/games/lokkho-songkhya.js.
 */
return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'উপরে লক্ষ্য সংখ্যাটা দেখুন। নিচের সংখ্যাগুলো আর যোগ, বিয়োগ, গুণ, ভাগ দিয়ে ঠিক সেই সংখ্যাটা বানাতে হবে।',
        'একটা সংখ্যায় টোকা দিন, তারপর একটা চিহ্নে, তারপর আর একটা সংখ্যায়। দুটো সংখ্যা মিলে নতুন একটা সংখ্যা হবে; সেটা আবার কাজে লাগান।',
        'প্রতিটা সংখ্যা একবারই ব্যবহার করা যায়; সব ক\'টা ব্যবহার করতেই হবে, এমন নয়।',
        'শূন্য, ঋণাত্মক সংখ্যা বা ভগ্নাংশ হয়, এমন হিসেব চলে না। ভুল হলে "এক ধাপ পিছোন" বা "গোড়া থেকে"।',
        'ঠিক লক্ষ্যে পৌঁছলে ১০০ পয়েন্ট আর একটা তারা; সবচেয়ে কম ধাপে মেলালে তিনটে তারা। না পারলে "এখানেই থামি" টিপুন: যত কাছে গেছেন, তত পয়েন্ট।',
        'রোজকার ধাঁধার পরে আরও খেলতে চাইলে "পথ" খুলুন: প্রতি ধাপে ষাটটা করে ধাঁধা, একটার পর একটা।',
    ],
    'levels' => [
        'sohoj' => 'চারটে ছোট সংখ্যা (১ থেকে ৯), শুধু যোগ, বিয়োগ আর গুণ; লক্ষ্য ১০ থেকে ৬০।',
        'majhari' => 'পাঁচটা সংখ্যা (একটা ২৫ বা ৫০), ভাগও চলে; লক্ষ্য ৫০ থেকে ৩০০, অন্তত তিন ধাপের হিসেব।',
        'kothin' => 'ছ\'টা সংখ্যা (দুটো বড়: ২৫, ৫০, ৭৫ বা ১০০), চার রকম হিসেবই; লক্ষ্য ১০১ থেকে ৯৯৯।',
    ],
    'qa' => [
        ['রোজকার ধাঁধার কি সত্যিই উত্তর আছে?', 'হ্যাঁ। প্রতিটা ধাঁধা বানানোর পর কম্পিউটার নিজে সেটার সমাধান বার করে; সমাধান না থাকলে সেই ধাঁধা দেখানোই হয় না।'],
        ['সবাই কি একই ধাঁধা পান?', 'হ্যাঁ। প্রতিটা ধাপে (সহজ, মাঝারি, কঠিন) রোজ একটা করে ধাঁধা, সবার জন্য একই। নতুন ধাঁধা আসে রাত বারোটায় (ভারতের সময়)।'],
        ['সংখ্যাগুলো কি ইংরেজি অঙ্কে দেখা যায়?', 'যায়। খেলার উপরে "123" বোতামে টোকা দিলে বাংলা সংখ্যার বদলে ইংরেজি সংখ্যা দেখায়; আবার টোকা দিলে বাংলায় ফেরে।'],
    ],
    // exact: 100. The board adds up the week's days, weighted by level; the league gets its share by 'quality' (score / 100).
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 3],
    'pool' => 'generated',
    // PLAN 3: the পথ: sixty stages a level, each made from its own seed and solved before it is kept; the same for everyone
    'stages' => fn (string $level) => array_map(fn (int $n) => \App\Arcade\TargetNumber::make(crc32('lokkho-path|'.$level.'|'.$n) % 2147483647, $level)[0], range(1, \App\Arcade\TargetNumber::STAGES)),
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('lokkho-songkhya', $level, $day, fn (int $seed) => \App\Arcade\TargetNumber::make($seed, $level)),
];
