<?php

/**
 * D494: রং চেনো (Know the Colours), a children's game (ages 3 to 6): no board, no ads, no clock, nothing to lose.
 * Only colours of the logo are used, named with the site's own words (database/content/arcade/kids-words.php).
 * The game itself: resources/js/arcade/games/rong-cheno.js.
 */
return [
    'ready' => true,
    'fun' => null,   // the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'দু\'রকম প্রশ্ন পালা করে আসে। একটায় রঙের নাম লেখা থাকে (যেমন লাল): ঠিক রঙের ফোঁটায় টোকা দিলে ছবিটা সেই রঙে রাঙা হয়ে যায়।',
        'অন্যটায় একটা রাঙানো ছবি থাকে: ছবিটা কী রঙের, সেই নামে টোকা দিতে হয়।',
        'পাঁচটা রং: লাল, নীল, সাদা, গোলাপি, সোনালি। প্রথমে তিনটের মধ্যে থেকে বাছতে হয়, পরে পাঁচটার মধ্যে থেকে।',
        'ভুল হলে কিছু হারায় না। সময়ের তাড়া নেই। এক বারে আটটা প্রশ্ন; আটটাই প্রথম বারে ঠিক হলে তিন তারা, ছ\'টা হলে দুই।',
        'EN বোতামে নির্দেশ ইংরেজিতে আসে, আর ঠিক উত্তরের পরে রঙের ইংরেজি নাম।',
    ],
    'levels' => ['sohoj' => 'তিন থেকে ছয় বছরের জন্য: পাঁচটা রং, বড় বড় ফোঁটা, সময়ের তাড়া নেই, হারার ভয় নেই।'],
    'qa' => [
        ['সবুজ বা হলুদ নেই কেন?', 'এই খেলার ছবি হাতপাখার নিজের রঙে আঁকা, আর সেখানে সবুজ-হলুদ নেই। তাই আপাতত পাঁচটা রং: লাল, নীল, সাদা, গোলাপি, সোনালি।'],
        ['বাচ্চা পড়তে না জানলে খেলতে পারবে?', 'বড় কেউ রঙের নামটা পড়ে দিলে পারবে: বাচ্চা শুনে ঠিক রংটায় টোকা দেবে। কয়েক বার খেললে লাল, নীল শব্দগুলো চোখে চেনা হয়ে যায়।'],
        ['বিজ্ঞাপন আছে কি?', 'না। ছোটদের খেলায় বিজ্ঞাপন নেই, নামের তালিকা নেই, অ্যাকাউন্টও লাগে না।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['ঠিক উত্তর', 'right first time'], 'max' => 8, 'min_secs' => 4, 'per_sec' => 2, 'base' => 2],
    'pool' => 'generated',   // five colours on fourteen pictures, drawn afresh each time
    'data' => fn (string $day, string $level) => ['colours' => (require database_path('content/arcade/kids-words.php'))['colours']],
];
