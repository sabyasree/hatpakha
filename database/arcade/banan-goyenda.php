<?php

/**
 * D494: বানান গোয়েন্দা (Spelling Detective), a daily: three lines of words a day, one word in each misspelt; find it.
 * The words, their wrong spellings and the reason for the right one are the checked বানান যাচাই lists
 * (database/content/arcade/misspellings-bn.php, read from spelling.php and spelling-2.php): nothing is made up here.
 *
 * One level only. A day needs three misspelt words and a daily game must last 365 days (PLAN 2, D3): the 1,134 words
 * in easy-to-hard order are cut into three equal shelves of 378, and each day takes one word from each shelf through
 * the ledger (ArcadeDeal), so no word is the day's culprit twice in 378 days. Three levels would have needed three
 * times as many words. The other words of a line are right spellings from the same shelf.
 * The game itself: resources/js/arcade/games/banan-goyenda.js.
 */
$shelves = static function (): array {
    static $memo = null;
    if ($memo === null) {
        $m = require database_path('content/arcade/misspellings-bn.php');
        $all = array_merge($m['sohoj'], $m['majhari'], $m['kothin']);
        $memo = array_chunk($all, intdiv(count($all), 3));
        $memo = array_slice($memo, 0, 3);
    }

    return $memo;
};
$pick = static fn (string $seed, int $n): int => (int) (hexdec(substr(sha1($seed), 0, 7)) % max(1, $n));
/** One line: the culprit in one of its wrong spellings among $size - 1 right spellings of the same shelf. */
$line = static function (array $row, array $shelf, int $size, string $seed, array $avoid = [], bool $hide = true) use ($pick): array {
    [$right, $wrong, $note] = $row;
    $others = array_values(array_filter(array_map(static fn (array $r): string => $r[0], $shelf), static fn (string $w): bool => $w !== $right && ! in_array($w, $avoid, true)));
    usort($others, static fn (string $a, string $b): int => strcmp(sha1($seed.'|'.$a), sha1($seed.'|'.$b)));
    $words = array_slice($others, 0, $size - 1);
    $at = $pick($seed.'|at', $size);
    // the culprit wears its commonest mistake, the first of the list: that is the one the reason speaks of. (The play-test
    // met "নির্ণই" for নির্ণয় under a ণত্ব note: a cruder form the note did not explain.)
    array_splice($words, $at, 0, [$wrong[0]]);

    // the day's answer is not left in plain sight in the page's source; a পথ stage (practice: no board, no league) carries
    // it openly, because sixty stages of encoded text would make the page three times heavier
    return $hide
        ? ['w' => $words, 'k' => base64_encode(json_encode(['i' => $at, 'r' => $right, 'n' => $note], JSON_UNESCAPED_UNICODE))]
        : ['w' => $words, 'i' => $at, 'r' => $right, 'n' => $note];
};
$sizes = [5, 6, 7];

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'রোজ তিনটে কেস। প্রতিটা কেসে এক সারি শব্দ, তার মধ্যে ঠিক একটার বানান ভুল। ভুল বানানের শব্দটায় টোকা দিন।',
        'ধরতে পারলে ঠিক বানানটা আর কেন সেটা ঠিক, দেখিয়ে দেওয়া হয়। তারপর "পরের কেস"।',
        'তিনটে কেস মিলিয়ে ১০০ পয়েন্ট। প্রথম টোকাতেই ধরলে সেই কেসের পুরো পয়েন্ট, দ্বিতীয় টোকায় অর্ধেক; দু\'বার ভুল হলে উত্তর দেখিয়ে দেওয়া হয়, সেই কেসে পয়েন্ট নেই।',
        'কেসগুলো পরপর কঠিন হয়: প্রথমটায় পাঁচটা ছোট শব্দ, দ্বিতীয়টায় ছ\'টা যুক্তাক্ষরওয়ালা শব্দ, তৃতীয়টায় সাতটা লম্বা শব্দ।',
        'তিনটেই প্রথম টোকায় ধরলে তিনটে তারা; ৬৫ পয়েন্ট বা বেশি পেলে দুটো।',
        'রোজকার কেসের পরে আরও চাইলে "পথ" খুলুন: ষাটটা ধাপ, প্রতি ধাপে তিনটে কেস; একুশ আর একচল্লিশ নম্বর ধাপ থেকে সারিতে একটা করে শব্দ বাড়ে।',
    ],
    'qa' => [
        ['কোন বানানটা ঠিক, কে ঠিক করল?', 'খেলার শব্দগুলো হাতপাখার "বানান যাচাই" খেলার যাচাই করা তালিকা থেকে নেওয়া: প্রচলিত অভিধানসম্মত বানান, পশ্চিমবঙ্গে চালু রূপ। প্রতিটা শব্দের সঙ্গে ছোট একটা কারণও দেওয়া আছে (সন্ধি, প্রত্যয়, ণত্ব-ষত্ব বিধান), যা উত্তরের পরে দেখানো হয়।'],
        ['সবাই কি একই কেস পান?', 'হ্যাঁ। রোজ তিনটে কেস, সবার জন্য একই; নতুন কেস আসে রাত বারোটায় (ভারতের সময়)। প্রথম বারের ফলটাই সেরাদের তালিকায় গোনা হয়; পরে আবার খেললে সেটা অনুশীলন।'],
        ['একই শব্দ কি ফিরে আসে?', 'যে শব্দের বানান একদিন ভুল করে দেখানো হয়েছে, সেটা এক বছরের বেশি আর "ভুল শব্দ" হয়ে ফেরে না। তালিকায় ১,১৩৪টা শব্দ আছে, রোজ লাগে তিনটে।'],
    ],
    // 100 for three first-tap finds; three taps cannot honestly take less than three seconds
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 3],
    // PLAN 2 (D3): days of content: each of the three shelves gives one word a day
    'pool' => static fn (string $level): int => min(array_map('count', $shelves())),
    'pool_kind' => 'word',
    'data' => static function (string $day, string $level) use ($shelves, $line, $sizes): array {
        $dealt = [];
        foreach ($shelves() as $i => $shelf) {
            // the ledger keeps a culprit away for as long as the shelf lasts; a shelf has its own key so the three never mix
            $dealt[$i] = \App\Support\ArcadeDeal::daily('banan-goyenda', 's'.($i + 1), $day, 'word', $shelf, 1)[0];
        }
        $avoid = array_map(static fn (array $r): string => $r[0], $dealt);

        return ['cases' => array_map(static fn (int $i): array => $line($dealt[$i], $shelves()[$i], $sizes[$i], 'bg|'.$day.'|'.$i, $avoid), [0, 1, 2])];
    },
    // PLAN 3: the পথ: sixty stages, the same for everyone, for ever. A stage is like a day: one line from each shelf;
    // the lines grow by a word from stage 21 and by another from stage 41. A word is the culprit once on the whole path.
    'stages' => static function (string $level) use ($shelves, $line, $sizes): array {
        $rows = [];
        foreach ($shelves() as $i => $shelf) {
            $rows[$i] = $shelf;
            usort($rows[$i], static fn (array $a, array $b): int => strcmp(sha1('bg-path|'.$a[0]), sha1('bg-path|'.$b[0])));
        }
        $out = [];
        for ($s = 0; $s < 60; $s++) {
            $three = [$rows[0][$s], $rows[1][$s], $rows[2][$s]];
            $avoid = array_map(static fn (array $r): string => $r[0], $three);
            $out[] = ['cases' => array_map(static fn (int $i): array => $line($three[$i], $shelves()[$i], $sizes[$i] + intdiv($s, 20), 'bg-path|'.$s.'|'.$i, $avoid, false), [0, 1, 2])];
        }

        return $out;
    },
];
