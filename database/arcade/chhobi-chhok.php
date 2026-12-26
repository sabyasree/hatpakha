<?php

/**
 * D494: ছবির ছক (Picture Grid), a daily nonogram: the numbers beside each row and above each column say how long the
 * runs of filled cells are; fill the grid and a picture shows.
 *
 * Two kinds of grid. The day's puzzle is a নকশা, a mirror-symmetric pattern made from the day's seed. Every fifth
 * stage of the পথ is one of the hand-drawn pictures in database/content/arcade/chhobi-chhok.php (a fish, a boat, a
 * lamp…), the rest are নকশা. Either kind is shown only if `solve` finishes it by line logic alone: looking at one row
 * or one column at a time, marking what must be filled or empty in every way that line can be laid out. A grid that
 * gives way to this has exactly one solution and never needs a guess.
 * The game itself: resources/js/arcade/games/chhobi-chhok.js.
 */
$sizes = ['sohoj' => 5, 'majhari' => 7, 'kothin' => 9];

/** the runs of filled cells in a line. @param list<int> $line */
$runs = static function (array $line): array {
    $out = [];
    $n = 0;
    foreach ($line as $v) {
        if ($v) {
            $n++;
        } elseif ($n) {
            $out[] = $n;
            $n = 0;
        }
    }
    if ($n) {
        $out[] = $n;
    }

    return $out;
};

/** the clues of a picture. @param list<list<int>> $rows @return array{0: list<list<int>>, 1: list<list<int>>} rows, columns */
$clues = static function (array $rows) use ($runs): array {
    $cols = [];
    foreach (array_keys($rows[0]) as $c) {
        $cols[] = $runs(array_column($rows, $c));
    }

    return [array_map($runs, $rows), $cols];
};

/**
 * One line: what is certain, given what is known (-1 unknown, 0 empty, 1 filled). Every way of laying the runs out
 * that fits what is known is tried; a cell that is the same in all of them is certain. Null when no way fits.
 */
$line = static function (array $known, array $clue): ?array {
    $n = count($known);
    $always = array_fill(0, $n, 1);     // filled in every layout so far
    $never = array_fill(0, $n, 1);      // empty in every layout so far
    $any = false;
    $cells = array_fill(0, $n, 0);
    $lay = static function (int $k, int $from) use (&$lay, &$cells, &$always, &$never, &$any, $known, $clue, $n): void {
        if ($k === count($clue)) {
            for ($i = $from; $i < $n; $i++) {
                if ($known[$i] === 1) {
                    return;
                }
            }
            $any = true;
            for ($i = 0; $i < $n; $i++) {
                $filled = $cells[$i] && $i < $from;
                if ($filled) {
                    $never[$i] = 0;
                } else {
                    $always[$i] = 0;
                }
            }

            return;
        }
        $rest = array_sum(array_slice($clue, $k)) + count($clue) - $k - 1;
        for ($at = $from; $at + $rest <= $n; $at++) {
            if ($at > $from && $known[$at - 1] === 1) {
                return;     // a known filled cell would be left out
            }
            $ok = true;
            for ($i = $at; $i < $at + $clue[$k]; $i++) {
                if ($known[$i] === 0) {
                    $ok = false;
                    break;
                }
            }
            $end = $at + $clue[$k];
            if ($ok && ($end === $n || $known[$end] !== 1)) {
                for ($i = $at; $i < $end; $i++) {
                    $cells[$i] = 1;
                }
                $lay($k + 1, min($n, $end + 1));
                for ($i = $at; $i < $end; $i++) {
                    $cells[$i] = 0;
                }
            }
        }
    };
    $lay(0, 0);
    if (! $any) {
        return null;
    }
    foreach ($known as $i => $v) {
        if ($v === -1) {
            $known[$i] = $always[$i] ? 1 : ($never[$i] ? 0 : -1);
        }
    }

    return $known;
};

/** Line logic to the end: the finished grid, or null when it stalls (a guess would be needed, or there are two answers). */
$solve = static function (array $rowClues, array $colClues) use ($line): ?array {
    $h = count($rowClues);
    $w = count($colClues);
    $g = array_fill(0, $h, array_fill(0, $w, -1));
    do {
        $moved = false;
        foreach ($rowClues as $r => $clue) {
            $new = $line($g[$r], $clue);
            if ($new === null) {
                return null;
            }
            if ($new !== $g[$r]) {
                $g[$r] = $new;
                $moved = true;
            }
        }
        foreach ($colClues as $c => $clue) {
            $old = array_column($g, $c);
            $new = $line($old, $clue);
            if ($new === null) {
                return null;
            }
            if ($new !== $old) {
                foreach ($new as $r => $v) {
                    $g[$r][$c] = $v;
                }
                $moved = true;
            }
        }
    } while ($moved);
    foreach ($g as $row) {
        if (in_array(-1, $row, true)) {
            return null;
        }
    }

    return $g;
};

/** the hand-drawn pictures of a level: [Bengali name, English name, rows of 0 and 1] */
$pictures = static function (string $level): array {
    static $all = null;
    $all ??= require database_path('content/arcade/chhobi-chhok.php');

    return array_map(fn ($p) => [$p[0], $p[1], array_map(fn ($row) => array_map(fn ($ch) => $ch === '#' ? 1 : 0, str_split($row)), array_slice($p, 2))], $all[$level]);
};

$pack = static fn (array $rows, ?array $name = null): array => ['n' => count($rows), 'rows' => array_map(fn ($row) => implode('', $row), $rows), 'name' => $name];

/** A নকশা from a seed: mirrored left to right (and, one time in three, top to bottom too), proved by `solve`. */
$pattern = static function (int $seed, string $level) use ($sizes, $clues, $solve, $pack): array {
    $n = $sizes[$level];
    $r = new \App\Arcade\Rand($seed);
    $half = intdiv($n + 1, 2);
    for ($try = 0; $try < 5000; $try++) {
        $four = $r->int(3) === 0;
        $rows = [];
        for ($y = 0; $y < ($four ? $half : $n); $y++) {
            $row = array_fill(0, $n, 0);
            for ($x = 0; $x < $half; $x++) {
                $row[$x] = $row[$n - 1 - $x] = $r->int(100) < 58 ? 1 : 0;
            }
            $rows[$y] = $row;
        }
        if ($four) {
            for ($y = $half; $y < $n; $y++) {
                $rows[$y] = $rows[$n - 1 - $y];
            }
        }
        $filled = array_sum(array_map('array_sum', $rows));
        [$rc, $cc] = $clues($rows);
        // no empty row or column, not too bare and not too full, no more than two rows that are simply all filled
        if (in_array([], $rc, true) || in_array([], $cc, true) || $filled < $n * $n * .45 || $filled > $n * $n * .72
            || count(array_filter($rc, fn ($c) => $c === [$n])) > 2
            || max(array_map('count', array_merge($rc, $cc))) > 4) {     // five runs in a line: the counts would crowd a phone
            continue;
        }
        if ($solve($rc, $cc) === $rows) {
            return [$pack($rows), implode('', array_map('implode', $rows))];
        }
    }
    throw new \RuntimeException('ছবির ছক: no pattern for seed '.$seed.' at '.$level);
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'প্রতিটা সারির বাঁ দিকে আর প্রতিটা স্তম্ভের মাথায় সংখ্যা লেখা আছে। সংখ্যাগুলো বলে সেই লাইনে পরপর ক\'টা করে ঘর ভরা: "৩ ১" মানে আগে টানা তিনটে ভরা ঘর, তারপর অন্তত একটা ফাঁক, তারপর একটা ভরা ঘর।',
        '"ভরো" বেছে ঘরে টোকা দিলে ঘর ভরে; আঙুল টেনে পরপর অনেক ঘর ভরা যায়। যে ঘর ফাঁকা থাকবে বলে নিশ্চিত, "কাটো" বেছে সেখানে ✕ দিয়ে রাখুন: ওটা শুধু আপনার মনে রাখার দাগ।',
        'যে ঘর ফাঁকা থাকার কথা, সেটা ভরতে গেলে ঘরটায় লাল ✕ পড়ে আর একটা ভুল গোনা হয়। একটা সারি বা স্তম্ভের সব ভরা ঘর মিলে গেলে তার সংখ্যাগুলো ফিকে হয়ে যায় আর বাকি ঘরে নিজে থেকে ✕ পড়ে।',
        'সব ভরা ঘর মিললে ছবি ফুটে ওঠে। একটাও ভুল না করলে ১০০ পয়েন্ট আর তিনটে তারা; প্রতি ভুলে ১০ পয়েন্ট কমে (৪০-এর নিচে নামে না), দুটো পর্যন্ত ভুলে দুটো তারা, তার বেশি হলে একটা।',
        'ফোনে বড় ছকের ঘর ছোট লাগলে "বড় ছক" টিপুন: ঘরগুলো আঙুলের মাপে বড় হয়ে যায়, ছকটা আঙুল টেনে সরানো যায়, আর সংখ্যাগুলো চোখের সামনেই থাকে। ৯×৯ ছক ফোনে গোড়া থেকেই এ ভাবে খোলে; আবার টিপলে গোটা ছক এক নজরে।',
        'রোজকার ছকে ফোটে একটা নকশা। "পথ"-এ প্রতি স্তরে ষাটটা ধাপ, আর প্রতি পাঁচ ধাপে একটা করে চেনা ছবি: মাছ, নৌকা, প্রদীপ, ছাতা…',
    ],
    'levels' => [
        'sohoj' => '৫×৫ ছক, পঁচিশটা ঘর; নিয়ম শেখার জন্য ঠিক।',
        'majhari' => '৭×৭ ছক, উনপঞ্চাশটা ঘর; সারি আর স্তম্ভ মিলিয়ে ভাবতে হয়।',
        'kothin' => '৯×৯ ছক, একাশিটা ঘর; ছবি বড়, ধাপও বেশি। ফোনে "বড় ছক" সাজে খোলে, ছক সরিয়ে সরিয়ে খেলতে হয়।',
    ],
    'qa' => [
        ['আন্দাজে ভরতে হয় কি?', 'না। প্রতিটা ছক দেখানোর আগে কম্পিউটার সেটা শুধু যুক্তি দিয়ে মেলায়: একবারে একটা সারি বা একটা স্তম্ভ দেখে, যে ঘর নিশ্চিত শুধু সেটুকু ধরে। যে ছক এভাবে শেষ পর্যন্ত মেলে না, সেটা বাদ যায়। তাই প্রতিটা ছকের উত্তর একটাই, আর আন্দাজ লাগে না।'],
        ['কোথা থেকে শুরু করব?', 'সবচেয়ে বড় সংখ্যাগুলো থেকে। ৫ ঘরের সারিতে "৫" মানে পুরো সারি ভরা; "৪" মানে মাঝের তিনটে ঘর ভরা হবেই, যেখান থেকেই শুরু হোক। "১ ১ ১"-ও ৫ ঘরে এক রকম ভাবেই বসে।'],
        ['রোজকার নকশা আর পথের ছবিতে তফাত কী?', 'রোজকার ছক প্রতিদিন নতুন করে তৈরি হয়: ডাইনে-বাঁয়ে মেলানো একটা নকশা, আলপনার মতো। পথের ছবিগুলো হাতে আঁকা চেনা জিনিস, প্রতি পাঁচ ধাপে একটা; বাকি ধাপে নকশা।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 4],
    'pool' => 'generated',
    // the পথ: stage 1, 6, 11 … is a picture while the pictures last; every other stage a নকশা, none twice
    'stages' => function (string $level) use ($pictures, $pattern, $pack) {
        $pics = $pictures($level);
        $out = [];
        $seen = [];
        for ($k = 1; $k <= 60; $k++) {
            if ($k % 5 === 1 && isset($pics[intdiv($k, 5)])) {
                [$bn, $en, $rows] = $pics[intdiv($k, 5)];
                $out[] = $pack($rows, [$bn, $en]);

                continue;
            }
            for ($try = 0; ; $try++) {
                [$p, $sig] = $pattern(crc32('chhobi-path|'.$level.'|'.$k.'|'.$try) % 2147483647, $level);
                if (! isset($seen[$sig])) {
                    $seen[$sig] = true;
                    $out[] = $p;
                    break;
                }
            }
        }

        return $out;
    },
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('chhobi-chhok', $level, $day, fn (int $seed) => $pattern($seed, $level)),
    // for the tests
    'make' => $pattern,
    'solve' => $solve,
    'clues' => $clues,
    'pictures' => $pictures,
];
