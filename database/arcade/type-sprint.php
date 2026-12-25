<?php

/**
 * D494: Type Sprint. Type the words shown, fast and without mistakes, for one minute; the result is words a minute
 * and accuracy. Words: database/content/arcade/words-en.php (all three lists, 3,473 words).
 * The game itself: resources/js/arcade/games/type-sprint.js.
 *
 * No levels to choose: one run goes from short words to long ones. The phone gets the day's slice in three lengths
 * (120 words of three or four letters, 90 of five, 90 of six or seven: the next window of a fixed mixed order every
 * day), never the list; the shell's bags deal them, none twice until all have come.
 */
$words = static function (): array {
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $out = [];
    foreach (require database_path('content/arcade/words-en.php') as $list) {
        // after the play-test: no meats to type (some readers would rather not)
        $list = array_values(array_diff($list, ['beef', 'pork', 'ham', 'bacon', 'mutton', 'veal', 'steak', 'sausage']));
        usort($list, fn ($a, $b) => strcmp(sha1('type|'.$a), sha1('type|'.$b)));
        $out[] = $list;
    }

    return $out;
};
$slice = static function (string $day) use ($words): array {
    $n = intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400);
    $out = [];
    foreach ([120, 90, 90] as $i => $take) {
        $list = $words()[$i];
        $out[] = implode(',', array_slice(array_merge($list, $list), ($n * $take) % count($list), $take));
    }

    return $out;
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'Tap the word (on a computer, just start typing) and type what it says. The minute starts with your first letter.',
        'When the last letter is right the next word comes by itself: no space bar, no Enter. Capital letters do not matter.',
        'A wrong letter is not typed: the word shakes, the mistake is counted, and you carry on from the same place. Nothing to delete.',
        'Your score is words a minute, counted the standard way: every five right letters make one word. Accuracy is the share of your key presses that were right.',
        'The words grow as you go: three- and four-letter words first, five-letter words after eight words, six- and seven-letter words after twenty.',
        'On a computer keyboard: one star for 15 words a minute, two for 30, three for 50. On a phone\'s own keyboard, where thumbs are slower: 12, 22 and 32.',
        'From your second run on, a line under the score says how far ahead of or behind your own best run you are at that second.',
    ],
    'qa' => [
        ['Does it work with a phone keyboard?', 'Yes. Tap the word and your phone\'s own keyboard opens. Suggestions and auto-correct are switched off where the phone allows it, and a letter only counts when it is the right one.'],
        ['How are words a minute worked out?', 'The usual typing-test way: the number of letters you typed correctly in the minute, divided by five. So long words count for more than short ones, and nobody gains by getting easy words.'],
        ['Is it the same words every time?', 'No. Each day brings a different 300 words, and inside a day a word does not come back until you have typed the others of its length.'],
    ],
    // words a minute: far above the fastest typists is refused
    'score' => ['dir' => 'high', 'unit' => ['শব্দ/মিনিট', 'words a minute'], 'max' => 220, 'min_secs' => 30, 'per_sec' => 4, 'base' => 20],
    'pool' => fn (string $level) => array_sum(array_map('count', $words())),
    'pool_kind' => 'word',
    'data' => fn (string $day, string $level) => ['sets' => array_map(fn ($set) => base64_encode(strrev($set)), $slice($day))],
    'words' => $words,
];
