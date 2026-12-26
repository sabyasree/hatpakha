<?php

/**
 * D494: ছায়া মেলাও (Match the Shadow), a children's game (ages 3 to 7): no board, no ads, no clock, nothing to lose.
 * The names shown after an answer are the site's own words (database/content/arcade/kids-pictures.php); the drawings
 * are in the game file, resources/js/arcade/games/chhaya-melao.js.
 */
return [
    'ready' => true,
    'fun' => null,   // the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'উপরে একটা ছবি, নিচে কয়েকটা কালো ছায়া। কোন ছায়াটা ওই ছবির, সেটায় টোকা দিতে হবে।',
        'প্রথমে তিনটে ছায়া, তারপর চারটে, যেখানে কাছাকাছি দেখতে ছায়া থাকে: নৌকা আর জাহাজ, আম আর পাতা।',
        'শেষ দিকে উল্টো: একটা ছায়া দেখে চারটে ছবির মধ্যে থেকে ঠিকটা বাছতে হয়।',
        'ঠিক হলে ছবি আর ছায়া পাশাপাশি বসে, নিচে জিনিসটার নাম দেখা যায়। ভুল হলে কিছু হারায় না; সময়ের তাড়া নেই।',
        'এক বারে আটটা ছায়া। আটটাই প্রথম বারে ঠিক হলে তিন তারা, ছ\'টা হলে দুই। EN বোতামে নির্দেশ ইংরেজিতে আসে।',
    ],
    'levels' => ['sohoj' => 'তিন থেকে সাত বছরের জন্য: চেনা জিনিসের বড় ছবি আর ছায়া, সময়ের তাড়া নেই, হারার ভয় নেই।'],
    'qa' => [
        ['এই খেলায় বাচ্চা কী শেখে?', 'আকার খুঁটিয়ে দেখা: রং সরিয়ে শুধু বাইরের রেখা দেখে জিনিস চেনা। সঙ্গে প্রতিটা ঠিক উত্তরের পরে জিনিসটার বাংলা নাম চোখে পড়ে।'],
        ['পড়তে জানতে হয়?', 'না। পুরোটাই দেখে মেলানো, তাই তিন বছরের বাচ্চাও খেলতে পারে। নামগুলো শুধু উত্তরের পরে দেখানো হয়।'],
        ['ছবিগুলো কি বারবার ফেরে?', 'সাতাশটা ছবি আছে। সব ক\'টা একবার করে না আসা পর্যন্ত একই ছবি প্রশ্ন হয়ে ফেরে না।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['ঠিক উত্তর', 'right first time'], 'max' => 8, 'min_secs' => 4, 'per_sec' => 2, 'base' => 2],
    'pool' => 'generated',   // 27 drawings, a shuffled bag
    'data' => fn (string $day, string $level) => ['pics' => require database_path('content/arcade/kids-pictures.php')],
];
