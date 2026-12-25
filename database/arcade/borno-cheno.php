<?php

/**
 * D494: বর্ণ চেনো (Know the Letters), a children's game (ages 3 to 6): no board, no ads, no clock, nothing to lose.
 * The letters, their picture words and sounds are read from the site's alphabet and বাংলা শিখি lists
 * (database/content/arcade/kids-words.php). The game itself: resources/js/arcade/games/borno-cheno.js.
 */
return [
    'ready' => true,
    'fun' => null,   // the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'উপরে একটা বড় বর্ণ দেখা যাবে। নিচের ঘরগুলো থেকে ঠিক সেই বর্ণটা খুঁজে টোকা দিতে হবে।',
        'প্রথমে তিনটে ঘর, তারপর চারটে, যেখানে দেখতে কাছাকাছি বর্ণ থাকে (যেমন ব, র, ক, ধ)। শেষ দিকে ন\'টা ঘরের মধ্যে একই বর্ণ তিনবার লুকিয়ে থাকে: তিনটেই খুঁজতে হবে।',
        'ভুল ঘরে টোকা পড়লে কিছু হারায় না, ঘরটা শুধু ফিকে হয়ে যায়। সময়ের তাড়া নেই।',
        'এক বারে আটটা বর্ণ। প্রথম বারেই ঠিক হলে তারাটা উজ্জ্বল হয়ে জ্বলে। আটটাই প্রথম বারে ঠিক হলে তিন তারা, ছ\'টা হলে দুই।',
        'বাবা-মা ইংরেজিতে পড়তে চাইলে খেলার কোণের EN বোতামে টোকা দিন: নির্দেশ ইংরেজিতে আসবে, সঙ্গে বর্ণের উচ্চারণ।',
    ],
    'levels' => ['sohoj' => 'তিন থেকে ছয় বছরের জন্য: বড় বর্ণ দেখে মিলিয়ে খোঁজা, সময়ের তাড়া নেই, হারার ভয় নেই।'],
    'qa' => [
        ['কত বছরের বাচ্চার জন্য এই খেলা?', 'তিন থেকে ছয় বছরের জন্য, যারা সবে বাংলা বর্ণ চিনছে। পড়তে জানতে হয় না: বর্ণটা দেখে মিলিয়ে খুঁজলেই হয়।'],
        ['কোন কোন বর্ণ আসে?', 'এগারোটা স্বরবর্ণ আর ছত্রিশটা ব্যঞ্জনবর্ণ। একই বর্ণ সহজে ফিরে আসে না: সব ক\'টা একবার করে না আসা পর্যন্ত নতুন বর্ণই আসে। প্রতিটা বর্ণের সঙ্গে হাতপাখার বর্ণমালার চেনা শব্দটা লেখা থাকে, যেমন ক-এ কলা।'],
        ['বিজ্ঞাপন বা নাম-তালিকা আছে কি?', 'না। ছোটদের খেলায় বিজ্ঞাপন নেই, নামের তালিকা নেই, অ্যাকাউন্টও লাগে না।'],
    ],
    // eight letters a round, one point each when right the first time; nothing is sent to a board (children's game)
    'score' => ['dir' => 'high', 'unit' => ['ঠিক উত্তর', 'right first time'], 'max' => 8, 'min_secs' => 4, 'per_sec' => 2, 'base' => 2],
    'pool' => 'generated',   // 47 letters, a shuffled bag: none comes back before all have come
    'data' => fn (string $day, string $level) => ['letters' => (require database_path('content/arcade/kids-words.php'))['letters']],
];
