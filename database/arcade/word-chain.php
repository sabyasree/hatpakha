<?php

/**
 * D494, rebuilt after the play-test: Word Chain. Every word starts with the last letter of the word before, and the
 * player BUILDS it: seven letter tiles are dealt, the first of them is the letter the word must start with.
 * A longer word pays more, a word that ends on the gold tile pays double, and its last letter is the next first one.
 * The game itself: resources/js/arcade/games/word-chain.js.
 *
 * Racks: a common word of five to seven letters (database/content/arcade/words-en.php) gives the letters; shorter
 * ones are filled to seven with everyday letters. A rack is kept only when at least four everyday words of four
 * letters or more (two of them on the common list itself) can be built from it starting with its first letter, so
 * no rack is a dead end. What is accepted
 * is far wider: every word of database/content/arcade/english/accept-en.txt (the public-domain ENABLE list without
 * rude words) that the rack can spell, so a real word is not refused.
 *
 * No levels to choose: one run gets harder on a fixed curve. The phone gets the day's racks only (a different
 * window of every letter's list each day), never the lists.
 */
$common = static function (): array {
    static $set = null;
    if ($set !== null) {
        return $set;
    }
    $en = require database_path('content/arcade/words-en.php');
    $five = require database_path('content/arcade/five-letter-en.php');

    return $set = array_fill_keys(array_merge($en['sohoj'], $en['majhari'], $en['kothin'], $five['answers']), true);
};
/** every accepted word of three to seven letters, by first letter */
$accept = static function (): array {
    static $by = null;
    if ($by !== null) {
        return $by;
    }
    $by = [];
    foreach (file(database_path('content/arcade/english/accept-en.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $w) {
        if (strlen($w) <= 7) {
            $by[$w[0]][] = $w;
        }
    }

    return $by;
};
/**
 * What a rack can be made from, by first letter, in an order that never changes: a common word of five to seven
 * letters, or two common words of four or five letters that start alike, merged (their letters together, seven at
 * most). The pairs are what gives Y, E, N and the other rare first letters enough racks.
 */
$bases = static function () use ($common): array {
    static $by = null;
    if ($by !== null) {
        return $by;
    }
    $by = $short = [];
    foreach (array_keys($common()) as $w) {
        if (strlen($w) >= 5 && strlen($w) <= 7) {
            $by[$w[0]][$w] = true;
        }
        if (strlen($w) === 4 || strlen($w) === 5) {
            $short[$w[0]][] = $w;
        }
    }
    foreach ($short as $letter => $list) {
        usort($list, fn ($a, $b) => strcmp(sha1('chain-pair|'.$a), sha1('chain-pair|'.$b)));
        foreach ($list as $i => $one) {
            for ($k = 1; $k <= 4 && $k < count($list); $k++) {
                $two = $list[($i + $k) % count($list)];
                $need = count_chars($one, 1);
                foreach (count_chars($two, 1) as $c => $n) {
                    $need[$c] = max($need[$c] ?? 0, $n);
                }
                if (array_sum($need) <= 7) {
                    $rest = '';
                    $need[ord($letter)]--;
                    foreach ($need as $c => $n) {
                        $rest .= str_repeat(chr($c), $n);
                    }
                    $by[$letter][$letter.$rest] = true;
                }
            }
        }
    }
    foreach ($by as $letter => $set) {
        $list = array_keys($set);
        usort($list, fn ($a, $b) => strcmp(sha1('chain|'.$a), sha1('chain|'.$b)));
        $by[$letter] = $list;
    }
    ksort($by);

    return $by;
};
$spells = static function (string $word, array $have): bool {
    foreach (count_chars($word, 1) as $c => $n) {
        if (($have[$c] ?? 0) < $n) {
            return false;
        }
    }

    return true;
};
/**
 * One rack from a base word, or null when it is too poor.
 * ['l' => the six tiles after the first letter, 'g' => the gold letter, 'c' => common words, 'x' => other accepted words]
 */
$rack = static function (string $base) use ($common, $accept, $spells): ?array {
    $r = new \App\Arcade\Rand(crc32('chain-rack|'.$base));
    $first = $base[0];
    // an everyday word: a common word, or its plain plural, -ed, -ing, -er or -ly form
    $easy = static function (string $w) use ($common): bool {
        if (isset($common()[$w])) {
            return true;
        }
        foreach (['s', 'es', 'ed', 'd', 'ing', 'er', 'r', 'ly', 'y'] as $end) {
            if (str_ends_with($w, $end) && isset($common()[substr($w, 0, -strlen($end))])) {
                return true;
            }
        }

        return false;
    };
    for ($try = 0; $try < (strlen($base) < 7 ? 6 : 1); $try++) {
        $letters = str_split($base);
        while (count($letters) < 7) {
            $c = $r->pick(str_split('eeaaiioorrssttnnldhmpcu'));
            if (count(array_keys($letters, $c)) < 2) {
                $letters[] = $c;
            }
        }
        $have = count_chars(implode('', $letters), 1);
        $c = $x = [];
        $known = 0;
        foreach ($accept()[$first] ?? [] as $w) {
            if ($spells($w, $have)) {
                if (isset($common()[$w])) {
                    $c[] = $w;
                } else {
                    $x[] = $w;
                }
                $known += strlen($w) >= 4 && $easy($w) ? 1 : 0;
            }
        }
        $long = array_values(array_filter($c, fn ($w) => strlen($w) >= 4));
        if ($known < 4 || count($long) < 2) {
            continue;
        }
        // the gold letter: a common word of four letters or more ends on it, and it is not how most of them end
        $ends = array_count_values(array_map(fn ($w) => substr($w, -1), $long));
        $gold = array_values(array_filter(array_keys($ends), fn ($e) => $ends[$e] * 2 <= count($long) && ! in_array($e, ['x', 'q', 'j', 'z', 'v', 'u', 'i'], true)));
        if ($gold === []) {
            continue;
        }
        sort($gold);
        $rest = $letters;
        unset($rest[0]);

        return ['l' => implode('', $r->shuffle(array_values($rest))), 'g' => $r->pick($gold), 'c' => $c, 'x' => $x];
    }

    return null;
};
/** how many racks of a letter a day brings: the letters words most often end on are needed most often */
$quota = static fn (string $letter): int => str_contains('estdyrnl', $letter) ? 10 : (str_contains('hkmpgawcofb', $letter) ? 6 : 3);
$day = static function (string $day) use ($bases, $rack, $quota, $common): array {
    $n = intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400);
    $racks = [];
    foreach ($bases() as $letter => $list) {
        $want = $quota($letter);
        $got = [];
        for ($i = 0, $at = ($n * $want) % count($list); $i < count($list) && count($got) < $want; $i++, $at = ($at + 1) % count($list)) {
            $one = $rack($list[$at]);
            if ($one !== null) {
                $got[] = $one['l'].'|'.$one['g'].'|'.implode(',', $one['c']).'|'.implode(',', $one['x']);
            }
        }
        if ($got !== []) {
            $racks[$letter] = $got;
        }
    }
    // words a chain may open with: common, four or five letters, ending on a letter that has racks today
    $first = array_values(array_filter(array_keys($common()), fn ($w) => in_array(strlen($w), [4, 5], true) && isset($racks[substr($w, -1)])));
    usort($first, fn ($a, $b) => strcmp(sha1($day.'|'.$a), sha1($day.'|'.$b)));

    return ['racks' => $racks, 'first' => array_slice($first, 0, 24)];
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'Look at the last letter of the word at the top: it is ringed in red, and your word must start with it. That letter is already placed for you.',
        'Tap the letter tiles to build a word, then press Enter. A tile can be used once. The word becomes the new top word, and its last letter starts the next one.',
        'Longer words pay more: three letters score 3 points, four score 5, five score 8, six score 12, seven score 17. Entering a word before half the fuse is gone adds 2.',
        'Be quick: the fuse burns down in 24 seconds. If it runs out you lose one of three lives and get new tiles. A word that is not accepted costs nothing but time.',
        'It gets harder as the chain grows. From the 5th link one tile is gold: end your word on it and the word scores double. From the 10th link a word needs four letters or more. From the 16th link the fuse gets a second shorter with every link.',
        'One star for 40 points, two for 120, three for 240.',
    ],
    'qa' => [
        ['Is there always a word to build?', 'Yes. Before a set of tiles is used, the game checks that at least four everyday words of four letters or more can be built from it. When the fuse runs out, it shows you one of them.'],
        ['Which words are accepted?', 'Any word of a standard English word list of about 100,000 words that the tiles can spell and that starts with the ringed letter. Both US and British spellings are on it; names, abbreviations and rude words are not.'],
        ['Can a word come twice in one chain?', 'No. A word that has been a link is not accepted again in the same run.'],
        ['What if my word ends in X?', 'Hardly any word starts with X, so the chain jumps: your word still scores, and a new word is dealt to carry on from.'],
    ],
    // an honest best: a seven-letter word on the gold tile every four seconds
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 3000, 'min_secs' => 8, 'per_sec' => 10, 'base' => 40],
    'pool' => fn (string $level) => array_sum(array_map('count', $bases())),
    'pool_kind' => 'word',
    'data' => function (string $d, string $level) use ($day) {
        $made = $day($d);

        // not for reading over a shoulder: the racks travel packed
        return ['r' => base64_encode(strrev(json_encode($made['racks']))), 'first' => base64_encode(strrev(implode(',', $made['first'])))];
    },
    // for the tests
    'day' => $day,
    'rack' => $rack,
    'bases' => $bases,
];
