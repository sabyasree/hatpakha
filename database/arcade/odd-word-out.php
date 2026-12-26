<?php

/**
 * D494: Odd Word Out. Four words, three belong together: tap the one that does not, and see why.
 * Sets: database/content/arcade/odd-one-out.php, its English sets (336 / 393 / 313 at the three levels), each with
 * the index of the odd one and a one-line reason. The game itself: resources/js/arcade/games/odd-word-out.js.
 *
 * The phone gets the day's slice of 100 sets a level (the next window of a fixed mixed order every day), never the
 * list; the shell's bag deals them, none twice until all have come. The index of the odd one travels inside a packed
 * string with the set, not as a readable field.
 *
 * D500 (after the blind re-test): Easy is no longer only "a vehicle among fruits": after its first three sets two in
 * three come from the Medium list (the day's `more`, 60 sets), so Easy still needs a second of thought. In a run no
 * word is the odd one twice, no kind comes twice in three sets and no word comes back within four sets (the sets are
 * combinations of a few kinds, so "saxophone" was the answer three times in one run). The sets were audited again:
 * see the note in odd-one-out.php.
 */
$sets = static function (): array {
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $out = [];
    // the data file holds lower-case words only: a name gets its capital back here, a single letter is shown as a capital
    $names = array_flip([
        'asia', 'africa', 'europe', 'antarctica', 'india', 'china', 'brazil', 'egypt', 'france', 'japan', 'canada', 'kenya', 'mexico', 'italy',
        'spain', 'germany', 'russia', 'nepal', 'mercury', 'venus', 'earth', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'sun', 'moon',
        'sirius', 'polaris', 'vega', 'paris', 'tokyo', 'cairo', 'london', 'rome', 'beijing', 'moscow', 'madrid', 'berlin', 'dhaka', 'kathmandu',
        'nairobi', 'nile', 'amazon', 'ganges', 'danube', 'thames', 'volga', 'yangtze', 'indus', 'seine', 'rhine', 'sahara', 'gobi', 'thar',
        'kalahari', 'atacama', 'mojave',
    ]);
    $shown = static function (array $row) use ($names): array {
        [$items, $odd, $why] = $row;
        // names are capitalised only in a set about places or the sky (mercury among metals, china among cups stay small)
        $proper = count(array_filter($items, fn ($w) => isset($names[$w]))) === 4;
        foreach ($items as $i => $w) {
            if (strlen($w) === 1) {
                $items[$i] = strtoupper($w);
                $why = str_replace('"'.$w.'"', strtoupper($w), $why);
            } elseif ($proper) {
                $items[$i] = ucfirst($w);
                $why = preg_replace('/\b'.$w.'\b/', ucfirst($w), $why);
            }
        }

        return [$items, $odd, $why];
    };
    foreach ((require database_path('content/arcade/odd-one-out.php'))['en'] as $level => $rows) {
        $rows = array_map($shown, $rows);
        usort($rows, fn ($a, $b) => strcmp(sha1('odd|'.implode(',', $a[0])), sha1('odd|'.implode(',', $b[0]))));
        $out[$level] = $rows;
    }

    return $out;
};
$slice = static function (string $day, string $level, int $n = 100) use ($sets): array {
    $list = $sets()[$level];

    return array_slice(array_merge($list, $list), (intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400) * $n) % count($list), $n);
};

return [
    /*
     * D506: held back for the first release (no 'ready': no page, no tile, no sitemap line, whatever the gate says).
     * Marked 3 three times (first play-test, blind re-tests A and C, 2026-12-25). The sets are right and well
     * explained (no second answer, no untrue reason in about 85 sets), but the game is flat for anyone who reads
     * English: three stars on the first run at every level, a run never ends unless it is thrown (the 5-second floor
     * is ample for four short words), and the hard level repeats about a dozen kinds (one set came back almost word
     * for word within six sets). To come back it needs: a run with an end or a real squeeze (a fixed 30 sets with a
     * final score, or the clock going on down to about 3 seconds), no kind again within eight sets on hard and never
     * the same three words, an easy level that is "neighbours" as its how-to says, and star marks a fluent reader
     * does not reach on the first run. The file and the script stay.
     */
    'held' => 'D506: scored 3 in three play-tests; right and well explained, but flat: no end to a run, three stars on the first go, hard repeats a dozen kinds.',
    'fun' => null,   // PLAN 3 (9): the play-tester's mark lives in Arcade::FUN
    'since' => '2026-12-25',
    'how' => [
        'Four words are on the table. Three of them belong together; tap the one that does not.',
        'Right or wrong, the game tells you why: what the three have in common and what the odd one is.',
        'A right answer scores 10 points, plus up to 5 for speed. Three wrong answers (or three times out of time) end the run.',
        'In one run no word is the odd one twice, and the same kind of set does not come twice in a row.',
        'It speeds up as you go: 10 seconds a set for the first five, then 8, then 6 and a half, and 5 seconds from the sixteenth set. From the eleventh set every right answer counts double.',
        'One star for 60 points, two for 160, three for 320. At Hard, where the sets take knowing: 50, 130 and 260.',
        'In a hurry? While the reason of a right answer is shown, tap any card to move on at once.',
    ],
    'levels' => [
        'sohoj' => 'The first three sets are plain: the odd one comes from far away (a vehicle among fruits). After that most sets are neighbors: a flower among fruits, a baby animal among grown ones.',
        'majhari' => 'The odd one is a neighbor: a flower among fruits, a vegetable among fruits, a vowel among consonants, an odd number among even ones.',
        'kothin' => 'The odd one is easy to mix up, and you have to know the two kinds apart: a newt among reptiles, a starfish among fish, a drum among string instruments, a star among planets, a capital among countries.',
    ],
    'qa' => [
        ['Could two answers be right?', 'The sets are built so that only one is: three words come from one plain kind (fruits, birds, planets, even numbers) and the fourth from a kind none of the three can belong to. A word that fits both kinds of a set is kept out of it, and any set a player could fairly argue with has been taken out. If you still meet one, tell us with the link under the result.'],
        ['Is it good for children?', 'Yes, the Easy level suits school children who can read English; the reason after every set makes it a small lesson in sorting things into kinds. There are no ads before a round and no chat.'],
        ['Will I get the same sets again?', 'Each day brings a different 100 sets at every level, and a set does not come back until you have seen the others. Inside one run no word is the odd one twice.'],
    ],
    // an honest best: a set every second and a half at 30 points
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 6000, 'min_secs' => 6, 'per_sec' => 22, 'base' => 40],
    'pool' => fn (string $level) => count($sets()[$level]),
    'pool_kind' => 'item',
    'data' => function (string $day, string $level) use ($slice): array {
        $pack = fn (array $rows): string => base64_encode(strrev(json_encode(array_map(fn ($r) => [implode('|', $r[0]), $r[1], $r[2]], $rows))));

        // Easy also gets 60 of the day's Medium sets: after three plain sets, two in three are neighbors (D500)
        return ['sets' => $pack($slice($day, $level))] + ($level === 'sohoj' ? ['more' => $pack($slice($day, 'majhari', 60))] : []);
    },
    'sets' => $sets,
];
