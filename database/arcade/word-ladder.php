<?php

/**
 * D494: Word Ladder. Change one letter at a time to climb from the first word to the last.
 * Ladders: database/content/arcade/english/ladders-en.php: made by a breadth-first search over words-en.php, so every
 * ladder has a way through and its step count is the shortest one (tests/Feature/ArcadeEnglishTest.php searches
 * them all again). The first 60 ladders of a level are the পথ; the other 380 are the daily pool, dealt through the
 * ledger so a ladder does not come back until all have been played.
 * The game itself: resources/js/arcade/games/word-ladder.js.
 *
 * A step must give a word of words-en.php, so the phone needs the three-letter words (310) and the four-letter
 * words (798) to check a step: they travel as two packed strings, the same at every level.
 */
$ladders = static function (): array {
    static $l = null;

    return $l ??= require database_path('content/arcade/english/ladders-en.php');
};
$book = static function (): array {
    static $b = null;
    if ($b !== null) {
        return $b;
    }
    $en = require database_path('content/arcade/words-en.php');
    $b = [];
    foreach ([3, 4] as $len) {
        $b['w'.$len] = base64_encode(strrev(implode('', array_values(array_filter($en['sohoj'], fn ($w) => strlen($w) === $len)))));
    }

    return $b;
};
$show = static fn (array $row): array => ['a' => $row[0], 'b' => $row[1], 'n' => $row[2]];

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'Turn the top word into the bottom word. Tap a letter of your word, then tap the new letter on the keys: one letter changes at a time.',
        'Every step must be a real word. If it is, a new rung is added to the ladder; if not, the letter jumps back.',
        'A dot under a letter means it already matches the last word. The line above the keys tells you the fewest steps that can do it. At Easy the ladder also says how many steps are still needed from where you stand; at Medium and Hard it says so only after you take a hint.',
        'Undo takes back a rung and costs nothing. A hint gives the next word of a shortest way, but takes 10 points.',
        'The shortest climb scores 100 points and three stars. Each extra step takes 15 points (never below 40); one or two extra steps still earn two stars.',
        'Open "The path" for sixty more ladders at each level. A stage where you asked to be shown a way comes back with a new ladder of the same length.',
    ],
    'levels' => [
        'sohoj' => 'Three-letter words, three or four steps. The keys that would make a real word light up.',
        'majhari' => 'Four-letter words, four or five steps. No lit keys.',
        'kothin' => 'Four-letter words that are far apart: six or seven steps, usually with a detour. No lit keys.',
    ],
    'qa' => [
        ['Is there always a way through?', 'Yes. Every ladder was found by a computer search before it went into the game, and the number of steps it tells you is the shortest way that exists.'],
        ['Why was my word not accepted?', 'A step has to be on our list of about 1,100 common three- and four-letter English words (US spelling, no names, no abbreviations). A rarer word may be real and still not be on it. At Easy the lit keys show exactly which letters work.'],
        ['Does everyone get the same ladder?', 'Yes: one ladder a day at each level, the same for every player, new at midnight India time.'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 3],
    'pool' => fn (string $level) => count($ladders()[$level]) - 60,
    'pool_kind' => 'item',
    'data' => function (string $day, string $level) use ($ladders, $book, $show) {
        $pool = array_slice($ladders()[$level], 60);
        $byName = [];
        foreach ($pool as $row) {
            $byName[$row[0].'>'.$row[1]] = $row;
        }
        $name = \App\Support\ArcadeDeal::daily('word-ladder', $level, $day, 'puzzle', array_keys($byName))[0] ?? array_key_first($byName);

        return $show($byName[$name]) + $book();
    },
    'stages' => fn (string $level) => array_map($show, array_slice($ladders()[$level], 0, 60)),
];
