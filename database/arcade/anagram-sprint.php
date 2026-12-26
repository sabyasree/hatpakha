<?php

/**
 * D494: Anagram Sprint. Sixty seconds to unscramble as many English words as you can.
 * Words: database/content/arcade/words-en.php (four letters at Easy, five at Medium, six or seven at Hard).
 * The game itself: resources/js/arcade/games/anagram-sprint.js.
 *
 * The phone gets a slice of 150 words a level, never the list: the list in a fixed mixed order, the day's window of it
 * (the next 150 every day, so two days in a row share no word). Inside the slice the shell's bag deals them: no word
 * twice until all 150 have come. A word goes with its anagram twins ("least|slate|stale|steal"), so any real word
 * made of the same letters is accepted: twins come from words-en.php, the guess list of five-letter-en.php and the wide list english/accept-en.txt.
 */
$lists = static function (): array {
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $en = require database_path('content/arcade/words-en.php');
    $five = require database_path('content/arcade/five-letter-en.php');
    $key = static function (string $w): string {
        $c = str_split($w);
        sort($c);

        return implode('', $c);
    };
    $twins = [];
    // after the play-test: twins of every length come from the wide accept list too (english/accept-en.txt), so a real
    // word made of the same letters is never refused
    $wide = array_filter(file(database_path('content/arcade/english/accept-en.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), fn ($w) => strlen($w) >= 4 && strlen($w) <= 7);
    foreach (array_unique(array_merge($en['sohoj'], $en['majhari'], $en['kothin'], $five['allowed'], $wide)) as $w) {
        $twins[$key($w)][] = $w;
    }
    $out = [];
    foreach (['sohoj' => fn ($w) => strlen($w) === 4, 'majhari' => fn ($w) => true, 'kothin' => fn ($w) => true] as $level => $keep) {
        // a word of one repeated pattern ("mama") or with a twin that is the same word backwards is still fair; a word
        // whose letters are all the same cannot be scrambled and is left out
        $words = array_values(array_filter($en[$level], fn ($w) => $keep($w) && count(array_unique(str_split($w))) > 2));
        usort($words, fn ($a, $b) => strcmp(sha1('anagram|'.$a), sha1('anagram|'.$b)));
        $out[$level] = array_map(fn ($w) => implode('|', array_merge([$w], array_values(array_diff($twins[$key($w)], [$w])))), $words);
    }

    return $out;
};
$slice = static function (string $day, string $level, int $n = 150) use ($lists): array {
    $list = $lists()[$level];
    $from = (intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400) * $n) % count($list);

    return array_slice(array_merge($list, $list), $from, $n);
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'The letters of a word are mixed up. Tap them in the right order to spell the word; tap a placed letter to take it back. On a computer, just type.',
        'When the last letter is placed the word is checked by itself. Right: the next word comes at once. Wrong: the letters jump back.',
        'Each word scores 10 points. Words in a row without a skip add a streak bonus: 2 more for the second, 4 for the third, up to 10 more a word.',
        'After 8 seconds on one word its first letter is shown: that word scores its 10 points without the streak bonus, and your streak stays where it was. Shuffle mixes the letters again for free; Skip shows the word and moves on, but ends your streak.',
        'What changes as the minute runs: the last 15 seconds count double.',
        'At Easy and Medium: one star for 40 points, two for 120, three for 220. At Hard, where the words are long: 30, 90 and 160.',
    ],
    'levels' => [
        'sohoj' => 'Four-letter everyday words, such as "boat" or "milk".',
        'majhari' => 'Five-letter words, such as "bread" or "smile".',
        'kothin' => 'Six- and seven-letter words, such as "garden" or "kitchen".',
    ],
    'qa' => [
        ['What if the letters make more than one word?', 'Any real word that uses all the letters is accepted. "Least", "slate", "stale" and "steal" all count for the same set of letters.'],
        ['Will I see the same words every time?', 'No. Each day brings a different set of 150 words at every level, and inside a day a word does not come back until you have seen all the others.'],
        ['Where is my best score kept?', 'On your phone or computer; no account is needed. If you sign in, your best run of the week also goes on the weekly board, which starts afresh every Sunday.'],
    ],
    // an honest best: about a word a second at 20 points, doubled at the end
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 1500, 'min_secs' => 20, 'per_sec' => 25, 'base' => 40],
    'pool' => fn (string $level) => count($lists()[$level]),
    'pool_kind' => 'word',
    'data' => fn (string $day, string $level) => ['words' => base64_encode(strrev(implode(',', $slice($day, $level))))],
    'lists' => $lists,
];
