<?php

/**
 * D494: Five Tries. Guess the day's five-letter English word in five tries; each guess is marked letter by letter.
 * Words: database/content/arcade/five-letter-en.php (520 daily answers, 8,467 guesses that are accepted).
 * The game itself: resources/js/arcade/games/five-tries.js.
 *
 * The day's answer is dealt through the ledger (ArcadeDeal: no word game of the site uses it again for 180 days).
 * The guess list never travels as words: it goes as one packed string (each word a number in base 26, the gaps
 * between neighbours Rice-coded, about 13 KB), the same string at every level, so the page carries it once when
 * compressed. The shell has no address to ask "is this a word?", so the phone has to know the list.
 */
$words = static function (): array {
    static $list = null;

    return $list ??= require database_path('content/arcade/five-letter-en.php');
};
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
    'how' => [
        'A five-letter English word is hidden. Type a real five-letter word and press Enter: that is one try. You have five.',
        'Every letter of your guess gets a mark. A red circle: right letter, right place. A peach diamond: the letter is in the word, but somewhere else. A dashed square: the letter is not in the word.',
        'The keys below wear the same marks, so you can see at a glance which letters are still worth trying.',
        'Use the marks to close in on the word. Fewer tries score more: 100 points for the first try, then 90, 75, 60 and 45.',
        'Three stars for three tries or fewer, two stars for four, one star for five.',
        'Done for today? Open "The path" for sixty more words at each level, one after another.',
    ],
    'levels' => [
        'sohoj' => 'The first letter is given before you start, and letters you have placed stay shown in the next row.',
        'majhari' => 'No help: five tries and only the marks to go on.',
        'kothin' => 'Strict rule: a guess must keep every red-circle letter in its place and use every peach-diamond letter again.',
    ],
    'qa' => [
        ['Does everyone get the same word?', 'Yes. Each level (Easy, Medium, Hard) has one word a day, the same for every player. A new word arrives at midnight, India time.'],
        ['Which words can I guess?', 'Any of about 8,500 five-letter English words from a standard word list, with names and rude words left out. The hidden word itself is always one of 520 common, everyday words in US spelling.'],
        ['Can a letter be in the word twice?', 'Yes. If your guess has a letter twice and the word has it once, only one of the two gets a red circle or a peach diamond; the other gets the dashed square.'],
        ['Will the same word come back?', 'Not soon. A word that has been the answer is kept out of every word game on Hatpakha for at least six months.'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 3],
    'pool' => fn (string $level) => count($words()['answers']),
    'pool_kind' => 'word',
    'data' => fn (string $day, string $level) => [
        'w' => $hide((string) (\App\Support\ArcadeDeal::daily('five-tries', $level, $day, 'word', $words()['answers'])[0] ?? 'world')),
        'n' => count($words()['allowed']),
        'g' => $pack(),
    ],
    // the পথ: sixty answers a level, in an order that never changes (the list sorted by a hash), no word at two levels
    'stages' => function (string $level) use ($words, $hide) {
        $list = $words()['answers'];
        usort($list, fn ($a, $b) => strcmp(sha1('five-path|'.$a), sha1('five-path|'.$b)));
        $from = ['sohoj' => 0, 'majhari' => 60, 'kothin' => 120][$level] ?? 0;

        return array_map(fn ($w) => ['w' => $hide($w)], array_slice($list, $from, 60));
    },
];
