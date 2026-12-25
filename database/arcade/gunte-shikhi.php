<?php

/**
 * D494: গুনতে শিখি (Learn to Count), a children's game (ages 3 to 6): no board, no ads, no clock, nothing to lose.
 * The number words are the ones the বাংলা শিখি pages teach (database/content/arcade/kids-words.php).
 * The game itself: resources/js/arcade/games/gunte-shikhi.js.
 */
return [
    'ready' => true,
    'fun' => null,   // the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'পাটির উপর কয়েকটা মাছ, আম বা ফুল থাকবে। একটা একটা করে ছুঁলে তার গায়ে সংখ্যা বসে: এক, দুই, তিন।',
        'গোনা হলে নিচের সংখ্যাগুলো থেকে ঠিকটায় টোকা দিতে হবে।',
        'প্রথমে এক থেকে পাঁচ, তারপর আট পর্যন্ত, শেষে ছয় থেকে দশ। নিচের সংখ্যাগুলো পাশাপাশি (যেমন ৪, ৫, ৬), তাই গুনেই বলতে হয়।',
        'ভুল হলে কিছু হারায় না। সময়ের তাড়া নেই। এক বারে আট বার গোনা; আটটাই প্রথম বারে ঠিক হলে তিন তারা, ছ\'টা হলে দুই।',
        'খেলার উপরের ১২৩ বোতামে বাংলা আর ইংরেজি সংখ্যা বদলানো যায়। EN বোতামে নির্দেশ ইংরেজিতে আসে।',
    ],
    'levels' => ['sohoj' => 'তিন থেকে ছয় বছরের জন্য: এক থেকে দশ পর্যন্ত গোনা, ছুঁয়ে ছুঁয়ে, সময়ের তাড়া নেই।'],
    'qa' => [
        ['কত পর্যন্ত গুনতে হয়?', 'এক থেকে দশ। শুরুতে পাঁচের মধ্যে, পরে ছয় থেকে দশ। প্রতিটা ঠিক উত্তরের পরে সংখ্যাটা কথায় লেখা দেখা যায়: ৫ = পাঁচ।'],
        ['ইংরেজি সংখ্যায় খেলা যায়?', 'যায়। খেলার উপরের ১২৩ বোতামে টোকা দিলে 1, 2, 3 আসে; আবার টোকা দিলে ১, ২, ৩। বিদেশের স্কুলে পড়া বাচ্চারা দুটোই চিনে নিতে পারে।'],
        ['বাচ্চা ভুল করলে কী হয়?', 'কিছু হারায় না। ভুল সংখ্যাটা ফিকে হয়ে যায় আর খেলা বলে, একটা একটা করে ছুঁয়ে গোনো। আবার চেষ্টা করা যায় যত বার খুশি।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['ঠিক উত্তর', 'right first time'], 'max' => 8, 'min_secs' => 4, 'per_sec' => 2, 'base' => 2],
    'pool' => 'generated',   // a number and a thing are drawn afresh each time
    'data' => fn (string $day, string $level) => [
        'numbers' => (require database_path('content/arcade/kids-words.php'))['numbers'],
        'pics' => require database_path('content/arcade/kids-pictures.php'),
    ],
];
