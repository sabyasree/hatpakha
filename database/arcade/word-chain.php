<?php

/**
 * D494: Word Chain. Each word must start with the last letter of the word before; pick the next link before the
 * fuse burns down. Words: database/content/arcade/words-en.php, the three- to five-letter words (Easy and Medium
 * lists, 1,978 words). The game itself: resources/js/arcade/games/word-chain.js.
 *
 * No levels to choose: one run gets harder on a fixed curve. The phone gets the day's slice of 400 words (the next
 * window of a fixed mixed order every day), never the list.
 */
$words = static function (): array {
    static $list = null;
    if ($list !== null) {
        return $list;
    }
    $en = require database_path('content/arcade/words-en.php');
    $list = array_merge($en['sohoj'], $en['majhari']);
    usort($list, fn ($a, $b) => strcmp(sha1('chain|'.$a), sha1('chain|'.$b)));

    return $list;
};
$slice = static function (string $day, int $n = 400) use ($words): array {
    $list = $words();

    return array_slice(array_merge($list, $list), (intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400) * $n) % count($list), $n);
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'Look at the last letter of the word at the top: it is ringed in red. Tap a word below that starts with that letter. It becomes the new top word, and the chain goes on.',
        'Be quick: the fuse under the top word burns down. If it runs out, or you tap a word that does not fit, you lose one of three lives.',
        'A link scores a point for each letter of the word, so when two words fit, the longer one pays more. Picking before half the fuse is gone adds 2.',
        'It gets harder as the chain grows: four words to choose from at first, six after 6 links, eight after 15. After 15 links some words END with the letter you need, to trip you up, and from 25 links the fuse gets shorter and shorter.',
        'One star for 50 points, two for 130, three for 260.',
    ],
    'qa' => [
        ['Is there always a word that fits?', 'Yes. Before the board is shown the game makes sure at least one of the words starts with the letter you need.'],
        ['Can a word come twice in one chain?', 'No. A word that has been a link is not offered again in the same run, and each day brings a different set of 400 words.'],
        ['Can two people play?', 'One player at a time, but it is a good pass-the-phone game: take turns and compare chains. Signed-in players also see their best run on the weekly board.'],
    ],
    // an honest best: two links a second of five letters and the quick bonus
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 6000, 'min_secs' => 8, 'per_sec' => 16, 'base' => 30],
    'pool' => fn (string $level) => count($words()),
    'pool_kind' => 'word',
    'data' => fn (string $day, string $level) => ['words' => base64_encode(strrev(implode(',', $slice($day))))],
    'words' => $words,
];
