<?php

/**
 * D494: Missing Vowels. A well-known English saying has lost its vowels; put them back, gap by gap, against the clock.
 * Phrases: database/content/arcade/english/phrases-en.php (384 proverbs, idioms, similes and everyday phrases, in the form they are said in the US).
 * The game itself: resources/js/arcade/games/missing-vowels.js.
 *
 * The three levels use the same list and differ in how a phrase is shown and what a wrong vowel costs. The phone
 * gets the day's slice in three lengths (30 short, 60 middling, 25 long: the next window of a fixed mixed order every
 * day), never the list; the shell's bags deal them, none twice until all have come.
 */
$phrases = static function (): array {
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $out = [[], [], []];
    $list = require database_path('content/arcade/english/phrases-en.php');
    usort($list, fn ($a, $b) => strcmp(sha1('vowels|'.$a), sha1('vowels|'.$b)));
    foreach ($list as $p) {
        $out[strlen($p) <= 14 ? 0 : (strlen($p) <= 22 ? 1 : 2)][] = $p;
    }

    return $out;
};
$slice = static function (string $day) use ($phrases): array {
    $n = intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400);
    $out = [];
    foreach ([30, 60, 25] as $i => $take) {
        $list = $phrases()[$i];
        $out[] = array_slice(array_merge($list, $list), ($n * $take) % count($list), $take);
    }

    return $out;
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'A well-known English saying is shown with every vowel taken out. Work out what it says.',
        'Fill the gaps from left to right: tap A, E, I, O or U for the gap that is lit. On a computer, press the letter.',
        'Each vowel you place scores 1 point, and a finished phrase 5 more. Phrases in a row without a wrong vowel add a streak bonus of 2, 4, 6 and so on, up to 10.',
        'A wrong vowel ends the streak. "Show it" fills in the phrase for no points and moves on.',
        'You have 75 seconds. The sayings grow as you go: short ones first, longer ones after three phrases, and the longest join in after eight.',
        'One star for 50 points, two for 130, three for 230.',
    ],
    'levels' => [
        'sohoj' => 'The spaces between words are kept, and a wrong vowel costs no time.',
        'majhari' => 'The spaces are kept, but every wrong vowel takes 2 seconds off the clock.',
        'kothin' => 'The words run together with no spaces, and every wrong vowel takes 3 seconds.',
    ],
    'qa' => [
        ['What kind of phrases are they?', 'Nearly 400 proverbs, idioms, similes and everyday phrases that English speakers know well, such as "better late than never" or "as busy as a bee", in the wording used in the United States ("a tempest in a teapot", "all\'s well that ends well"). An apostrophe stays in its place. Nothing is made up for the game.'],
        ['Does Y count as a vowel?', 'No. Only A, E, I, O and U are taken out; Y always stays where it is.'],
        ['Will the same phrases keep coming?', 'Each day brings a different set of 115 phrases, and inside a day a phrase does not come back until you have seen the others of its length.'],
    ],
    // an honest best: about four vowels a second and a phrase bonus of 15 every three seconds
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 1500, 'min_secs' => 20, 'per_sec' => 12, 'base' => 40],
    'pool' => fn (string $level) => array_sum(array_map('count', $phrases())),
    'pool_kind' => 'item',
    'data' => fn (string $day, string $level) => ['sets' => array_map(fn ($set) => base64_encode(strrev(implode(',', $set))), $slice($day))],
    'phrases' => $phrases,
];
