<?php

/**
 * D494: Five Tries. Guess the day's five-letter English word in five tries; each guess is marked letter by letter.
 * Words: database/content/arcade/five-letter-en.php (520 daily answers) and, as guesses, its 8,467 words together with
 * every five-letter word of english/accept-en.txt (about 8,600 in all).
 * The game itself: resources/js/arcade/games/five-tries.js.
 *
 * The day's answer is dealt through the ledger (ArcadeDeal: no word game of the site uses it again for 180 days).
 * The guess list never travels as words: it goes as one packed string (each word a number in base 26, the gaps
 * between neighbours Rice-coded, about 13 KB), the same string at every level, so the page carries it once when
 * compressed. The shell has no address to ask "is this a word?", so the phone has to know the list.
 */
$words = static function (): array {
    static $list = null;
    if ($list !== null) {
        return $list;
    }
    $list = require database_path('content/arcade/five-letter-en.php');
    // after the play-test: every five-letter word of the wide accept list is a guess too, so an everyday word that the
    // first list had struck out with the rude ones (death, adult, naked, fatal, crack) is not refused
    $wide = array_filter(file(database_path('content/arcade/english/accept-en.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), fn ($w) => strlen($w) === 5);
    // fifteen words of the first list are slurs or crude; they are not taken as guesses (the wide list has none of them)
    $crude = ['dykey', 'frigs', 'hebes', 'honky', 'jewed', 'jisms', 'kafir', 'kraut', 'nooky', 'poons', 'porns', 'porny', 'sambo', 'spick', 'squaw'];
    $list['allowed'] = array_values(array_unique(array_merge(array_diff($list['allowed'], $crude), $wide, $list['answers'])));
    sort($list['allowed']);

    return $list;
};
// words spelled the US way: the stage says so on the day one of them is the answer
$us = ['color', 'favor', 'fiber', 'honor', 'humor', 'labor', 'meter', 'liter', 'rumor', 'vapor', 'armor', 'savor', 'tumor', 'valor', 'rigor', 'vigor', 'odor', 'harbor'];
$hide = static fn (string $word): string => base64_encode(strrev($word));
$pack = static function () use ($words): string {
    static $packed = null;
    if ($packed !== null) {
        return $packed;
    }
    $nums = array_map(static function (string $w): int {
        $n = 0;
        foreach (str_split($w) as $c) {
            $n = $n * 26 + ord($c) - 97;
        }

        return $n;
    }, $words()['allowed']);
    sort($nums);
    $bits = '';
    $prev = -1;
    foreach ($nums as $n) {
        $gap = $n - $prev - 1;
        $prev = $n;
        $bits .= str_repeat('1', $gap >> 10).'0'.str_pad(decbin($gap & 1023), 10, '0', STR_PAD_LEFT);
    }
    $bytes = '';
    foreach (str_split(str_pad($bits, (int) ceil(strlen($bits) / 8) * 8, '0'), 8) as $byte) {
        $bytes .= chr(bindec($byte));
    }

    return $packed = base64_encode($bytes);
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    // the result sheet of a lost day (the day's word is used; another go is practice only)
    'tomorrow' => ['আজকের শব্দ হয়ে গেছে। কাল নতুন শব্দ।', 'Come back tomorrow for a new word.'],
    'how' => [
        'A five-letter English word is hidden. Type a real five-letter word and press Enter: that is one try. You have five.',
        'Every letter of your guess gets a mark. A red circle: right letter, right place. A peach diamond: the letter is in the word, but somewhere else. A dashed square: the letter is not in the word.',
        'The keys below wear the same marks, so you can see at a glance which letters are still worth trying.',
        'Use the marks to close in on the word. Fewer tries score more: 100 points for the first try, then 90, 75, 60 and 45.',
        'Three stars for three tries or fewer, two stars for four, one star for five.',
        'Done for today? Open "The path" for sixty more words at each level, one after another. A stage you did not solve comes back with a new word.',
    ],
    'levels' => [
        'sohoj' => 'The first letter is given before you start, and letters you have placed stay shown in the next row.',
        'majhari' => 'No help: five tries and only the marks to go on.',
        'kothin' => 'Strict rule: a guess must keep every red-circle letter in its place and use every peach-diamond letter again.',
    ],
    'qa' => [
        ['Does everyone get the same word?', 'Yes. Each level (Easy, Medium, Hard) has one word a day, the same for every player. A new word arrives at midnight, India time.'],
        ['Which words can I guess?', 'Any of about 8,600 five-letter English words from a standard word list, British spellings included; rude words are left out. The hidden word itself is always one of 520 common, everyday words in US spelling, and when the US and British spellings of it differ (COLOR, HONOR) the game says so before you start.'],
        ['Can a letter be in the word twice?', 'Yes. If your guess has a letter twice and the word has it once, only one of the two gets a red circle or a peach diamond; the other gets the dashed square.'],
        ['Will the same word come back?', 'Not soon. A word that has been the answer is kept out of every word game on Hatpakha for at least six months.'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 3],
    'pool' => fn (string $level) => count($words()['answers']),
    'pool_kind' => 'word',
    'data' => function (string $day, string $level) use ($words, $hide, $pack, $us) {
        $word = (string) (\App\Support\ArcadeDeal::daily('five-tries', $level, $day, 'word', $words()['answers'])[0] ?? 'world');

        return ['w' => $hide($word), 'n' => count($words()['allowed']), 'g' => $pack()] + (in_array($word, $us, true) ? ['us' => 1] : []);
    },
    // the পথ: sixty answers a level, in an order that never changes (the list sorted by a hash), no word at two levels.
    // Each stage also carries two spare words (from the words that are no stage's own): a stage that was lost has
    // shown its word, so the next go at it asks the next spare, and a replay never earns stars for a word just read.
    'stages' => function (string $level) use ($words, $hide, $us) {
        $list = $words()['answers'];
        usort($list, fn ($a, $b) => strcmp(sha1('five-path|'.$a), sha1('five-path|'.$b)));
        $from = ['sohoj' => 0, 'majhari' => 60, 'kothin' => 120][$level] ?? 0;
        $spare = array_slice($list, 180);
        $at = intdiv($from, 60) * 113;

        return array_map(function ($w, $i) use ($hide, $spare, $at, $us) {
            $x = [$spare[($at + $i * 2) % count($spare)], $spare[($at + $i * 2 + 1) % count($spare)]];

            return ['w' => $hide($w), 'x' => array_map($hide, $x)] + (array_intersect([$w, ...$x], $us) ? ['us' => array_values(array_map($hide, array_intersect([$w, ...$x], $us)))] : []);
        }, array_slice($list, $from, 60), range(0, 59));
    },
];
