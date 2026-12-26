<?php

/*
 * D494: the pictures the children's games of the খেলাঘর draw (ছবি–শব্দ, কী দিয়ে শুরু, গুনতে শিখি, ছায়া মেলাও, বিন্দু জোড়ো),
 * each with its Bengali word. Every word is one the site already has: it stands in the alphabet list
 * (database/content/bornomala.php), in the বাংলা শিখি lists (learn-bengali.php, learn-course.php) or, for প্রদীপ, in
 * the checked word list of the word game (word-game.php); a test checks each one. The words are the everyday ones a
 * small child knows (প্রদীপ, not দীপ; no হৃদয়). The Roman reading is taken from the বাংলা শিখি lists where they
 * give one (never made up here).
 *
 * picture key (the drawing's name in the game file) => [Bengali word, English]. Returns key => [word, English, roman or ''].
 */
$pictures = [
    'mango' => ['আম', 'mango'], 'banana' => ['কলা', 'banana'], 'fish' => ['মাছ', 'fish'], 'boat' => ['নৌকা', 'boat'],
    'flower' => ['ফুল', 'flower'], 'sun' => ['সূর্য', 'sun'], 'umbrella' => ['ছাতা', 'umbrella'], 'moon' => ['চাঁদ', 'moon'],
    'star' => ['তারা', 'star'], 'clock' => ['ঘড়ি', 'clock'], 'book' => ['বই', 'book'], 'bird' => ['পাখি', 'bird'],
    'ball' => ['বল', 'ball'], 'leaf' => ['পাতা', 'leaf'], 'house' => ['ঘর', 'house'], 'cloud' => ['মেঘ', 'cloud'],
    'snake' => ['সাপ', 'snake'], 'drum' => ['ঢোল', 'drum'], 'door' => ['দরজা', 'door'], 'top' => ['লাটিম', 'spinning top'],
    'ship' => ['জাহাজ', 'ship'], 'basket' => ['ঝুড়ি', 'basket'], 'hills' => ['পাহাড়', 'hills'], 'butterfly' => ['প্রজাপতি', 'butterfly'],
    'wheel' => ['চাকা', 'wheel'], 'lamp' => ['প্রদীপ', 'lamp'], 'glass' => ['গ্লাস', 'glass'], 'pen' => ['কলম', 'pen'],
    'sock' => ['মোজা', 'sock'], 'bell' => ['ঘণ্টা', 'bell'], 'eye' => ['চোখ', 'eye'], 'tea' => ['চা', 'tea'],
];

$roman = [];
$walk = function ($node) use (&$walk, &$roman) {
    if (! is_array($node)) {
        return;
    }
    // a word row of the learning lists: [word, roman, english, …]
    if (isset($node[0], $node[1], $node[2]) && is_string($node[0]) && is_string($node[1]) && is_string($node[2]) && preg_match('/^[a-zæ ]+$/u', $node[1])) {
        $roman[$node[0]] ??= $node[1];
    }
    foreach ($node as $child) {
        $walk($child);
    }
};
$walk(require dirname(__DIR__).'/learn-course.php');
$walk(require dirname(__DIR__).'/learn-bengali.php');

return array_map(fn ($p) => [$p[0], $p[1], $roman[$p[0]] ?? ''], $pictures);
