<?php

/**
 * D494: Letter Fan. Seven letters on a hand-fan; make English words that use the letter on the rivet.
 * Words: database/content/arcade/words-en.php (all three lists) and the answers of five-letter-en.php; the other
 * words of english/accept-en.txt are accepted as "bonus" words (real words, not counted in the total).
 * The game itself: resources/js/arcade/games/letter-fan.js.
 *
 * A day's fan is made from the day's seed (ArcadeDeal::puzzle, so the same seven letters with the same rivet letter
 * do not come back within a year): a longer word gives six or seven different letters, a seventh is added when
 * needed, and the rivet letter is the one that leaves a word count inside the level's range. The words are counted
 * before the fan is shown; a fan outside the range is thrown away and the next one is tried.
 */
$dict = static function (): array {
    static $d = null;
    if ($d !== null) {
        return $d;
    }
    $en = require database_path('content/arcade/words-en.php');
    $five = require database_path('content/arcade/five-letter-en.php');
    $words = array_values(array_unique(array_merge($en['sohoj'], $en['majhari'], $en['kothin'], $five['answers'])));
    sort($words);
    $bases = array_values(array_filter($en['kothin'], fn ($w) => in_array(count(array_unique(str_split($w))), [6, 7], true)));

    // after the play-test: every other real word of the wide accept list (english/accept-en.txt, about 104,000 words of
    // a standard public-domain list, rude words struck out) is taken as a bonus word, so BOMB, REMEMBER, MISSILE and
    // SEEP are never refused
    $wide = file(database_path('content/arcade/english/accept-en.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    return $d = ['words' => $words, 'extra' => array_values(array_diff($wide, $words)), 'bases' => $bases];
};
$rules = [
    'sohoj' => ['min' => 3, 'lo' => 20, 'hi' => 40, 'aim' => 28, 'full' => 0.4],
    'majhari' => ['min' => 4, 'lo' => 14, 'hi' => 30, 'aim' => 20, 'full' => 0.5],
    'kothin' => ['min' => 5, 'lo' => 6, 'hi' => 16, 'aim' => 10, 'full' => 0.6],
];
$points = static fn (string $w): int => ([3 => 1, 4 => 2, 5 => 4, 6 => 6][strlen($w)] ?? 9) + (count(array_unique(str_split($w))) === 7 ? 7 : 0);
$make = static function (int $seed, string $level) use ($dict, $rules, $points): array {
    $d = $dict();
    $rule = $rules[$level];
    $r = new \App\Arcade\Rand($seed);
    $fits = static fn (string $w, string $letters): bool => strspn($w, $letters) === strlen($w);
    for ($try = 0; $try < 400; $try++) {
        $letters = array_values(array_unique(str_split($r->pick($d['bases']))));
        if (count($letters) === 6) {
            // the seventh letter: one of the three that open the most words
            $gain = [];
            foreach (array_diff(range('a', 'z'), $letters, ['q', 'x', 'z', 'j']) as $c) {
                $set = implode('', $letters).$c;
                $gain[$c] = count(array_filter($d['words'], fn ($w) => strlen($w) >= $rule['min'] && $fits($w, $set)));
            }
            arsort($gain);
            $letters[] = array_keys($gain)[$r->int(3)];
        }
        $set = implode('', $letters);
        $can = array_values(array_filter($d['words'], fn ($w) => strlen($w) >= $rule['min'] && $fits($w, $set)));
        $best = null;
        foreach ($r->shuffle($letters) as $c) {
            $n = count(array_filter($can, fn ($w) => str_contains($w, $c)));
            if ($n >= $rule['lo'] && $n <= $rule['hi'] && ($best === null || abs($n - $rule['aim']) < abs($best[1] - $rule['aim']))) {
                $best = [$c, $n];
            }
        }
        if ($best === null) {
            continue;
        }
        $centre = $best[0];
        $words = array_values(array_filter($can, fn ($w) => str_contains($w, $centre)));
        $extra = array_values(array_filter($d['extra'], fn ($w) => strlen($w) >= $rule['min'] && str_contains($w, $centre) && $fits($w, $set)));
        $total = array_sum(array_map($points, $words));
        $outer = $r->shuffle(array_values(array_diff($letters, [$centre])));
        sort($letters);

        return [[
            'letters' => $outer, 'centre' => $centre, 'min' => $rule['min'], 'count' => count($words), 'total' => $total, 'full' => (int) ceil($total * $rule['full']),
            'all' => count(array_filter($words, fn ($w) => count(array_unique(str_split($w))) === 7)),
            // not for reading over a shoulder: the lists travel packed
            'words' => base64_encode(strrev(implode(',', $words))), 'extra' => base64_encode(strrev(implode(',', $extra))),
        ], implode('', $letters).'|'.$centre];
    }
    throw new \RuntimeException('letter-fan: no fan for seed '.$seed.' at '.$level);
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'Tap the blades of the fan to spell a word, then press Enter. A letter may be used as often as you like.',
        'Every word must use the red letter on the rivet of the fan.',
        'Three letters score 1 point, four score 2, five score 4, six score 6, seven or more score 9. A word that uses all seven letters scores 7 more.',
        'The fan\'s own words are everyday ones. The meter shows what share of their points you have; the mark on it is the day\'s goal, and the number beside it counts the words. Reach the goal for a win, find every word for three stars.',
        'Any other real English word is a bonus word: 1 point, 2 for six letters, 3 for seven or more. Bonus points add to your score but not to the meter.',
        'Stuck? Press Shuffle to turn the fan, or come back later: your words are kept all day.',
        'When you have had enough, press "Finish for today" to see the words you missed.',
    ],
    'levels' => [
        'sohoj' => 'Words of three letters or more count, the fan holds 20 to 40 words, and the goal is four tenths of the points. A Hint button shows how a missing word begins; using it costs the third star.',
        'majhari' => 'Words need four letters or more, the fan holds 14 to 30 words, and the goal is half of the points. No hints.',
        'kothin' => 'Only words of five letters or more count, bonus words too: a fan of 6 to 16 long words, and the goal is six tenths of the points. No hints.',
    ],
    'qa' => [
        ['Which words count?', 'About 3,500 common English words in US spelling: no names, no abbreviations, nothing rude, and no plain plural or -ed and -ing forms. A rarer real word, a plural or a British spelling (RUMOUR beside RUMOR) is taken as a bonus word from a standard list of about 104,000 English words, with the rude ones struck out. If a word is one letter away from one you have not found, the fan says so.'],
        ['Is there always a word with all seven letters?', 'Not always. The line above the fan says how many such words today\'s fan holds, so you never hunt for one that is not there.'],
        ['Does everyone get the same fan?', 'Yes: one fan a day at each level, the same for every player, new at midnight India time.'],
    ],
    // a day never holds more than 40 words of at most 16 points, and a few hundred bonus words of at most 3
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 1500, 'min_secs' => 4, 'per_sec' => 8, 'base' => 20],
    'pool' => 'generated',
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('letter-fan', $level, $day, fn (int $seed) => $make($seed, $level)),
    // for the test: the maker and the point rule
    'make' => $make,
    'points' => $points,
];
