<?php

/**
 * D494: Bangla–English Match. Pair each Bengali word with its English meaning, wave after wave.
 * Pairs: database/content/arcade/bn-en-pairs.php (467 pairs; every Bengali and every English word is there once, so
 * no card ever has two right partners). The game itself: resources/js/arcade/games/bangla-english-match.js.
 *
 * No levels to choose: the list's three steps (things you can point at; everyday ideas; bookish words) hold 246,
 * 134 and 87 pairs, too few for three separate levels, so one run climbs through them. The phone gets the day's
 * slice of each step (100, 60 and 40 pairs: the next window of a fixed mixed order every day), never the list.
 */
$pairs = static function (): array {
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $out = [];
    foreach (require database_path('content/arcade/bn-en-pairs.php') as $level => $rows) {
        $rows = array_map(fn ($r) => [$r[0], $r[1]], $rows);
        usort($rows, fn ($a, $b) => strcmp(sha1('match|'.$a[1]), sha1('match|'.$b[1])));
        $out[$level] = $rows;
    }

    return $out;
};
/*
 * After the play-test: words whose meanings overlap. Each word is in the list once, but হাওয়া (wind) and বাতাস (air) each
 * mean both, so on one board either English card could be claimed for either word. Two words of a group below are
 * never dealt in the same wave. Read through the whole list for this; when in doubt a pair was grouped, not argued for.
 */
$clash = [
    ['হাওয়া', 'বাতাস'], ['শক্ত', 'কঠিন'], ['বাড়ি', 'ঘর'], ['বন', 'জঙ্গল', 'কাঠ'], ['ডাক্তার', 'চিকিৎসক'], ['হার', 'মালা'], ['সমুদ্র', 'মহাসাগর'],
    ['গরম', 'তাপ', 'তাপমাত্রা', 'গ্রীষ্ম'], ['ঠান্ডা', 'শীত', 'বরফ'], ['পুকুর', 'হ্রদ'], ['গান', 'সংগীত'], ['শিশু', 'ছেলে'], ['রান্না', 'রাঁধুনি'],
    ['দুঃখ', 'ব্যথা'], ['শক্তি', 'বিদ্যুৎ', 'বল'], ['পৃথিবী', 'মাটি'], ['দেশ', 'রাজ্য'], ['মাঝি', 'নাবিক'], ['ভূত', 'আত্মা'], ['মন', 'হৃদয়'],
    ['শিক্ষা', 'পাঠ'], ['জ্ঞান', 'তথ্য', 'সংবাদ'], ['সমস্যা', 'বিঘ্ন'], ['উপহার', 'পুরস্কার'], ['কর্তব্য', 'দায়িত্ব'], ['শিল্পী', 'গায়ক'],
    ['আলো', 'প্রদীপ'], ['বর্ষা', 'বৃষ্টি'], ['ঊষা', 'সকাল'], ['রাজধানী', 'শহর'], ['পরিবার', 'আত্মীয়'], ['নিয়ম', 'শর্ত'], ['মহাকাশ', 'আকাশ'],
    ['উপগ্রহ', 'চাঁদ'], ['প্রকৃতি', 'পরিবেশ'], ['জলবায়ু', 'আবহাওয়া'], ['ধৈর্য', 'অধ্যবসায়'], ['উন্নতি', 'সাফল্য'], ['সত্য', 'সততা'],
    ['জ্বর', 'রোগ'], ['বাজার', 'দোকান'], ['ছায়া', 'অন্ধকার'], ['ঋষি', 'দার্শনিক'], ['কুয়াশা', 'মেঘ'],
    // উত্তর is "answer" here, and it is also "north": it is not shown beside the other three directions
    ['উত্তর', 'পূর্ব'], ['উত্তর', 'পশ্চিম'], ['উত্তর', 'দক্ষিণ'],
];
$groupsOf = static function (string $bn) use ($clash): array {
    $ids = [];
    foreach ($clash as $i => $set) {
        if (in_array($bn, $set, true)) {
            $ids[] = $i + 1;
        }
    }

    return $ids;
};
$slice = static function (string $day) use ($pairs, $groupsOf): array {
    $n = intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400);
    $out = [];
    foreach (['sohoj' => 100, 'majhari' => 60, 'kothin' => 40] as $level => $take) {
        $list = $pairs()[$level];
        // a row: [Bengali, English] and, for a word with a near-twin, the numbers of its groups
        $out[] = array_map(fn ($r) => ($g = $groupsOf($r[0])) ? [$r[0], $r[1], $g] : $r, array_slice(array_merge($list, $list), ($n * $take) % count($list), $take));
    }

    return $out;
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'Bengali words are on the left, English meanings on the right. Tap a Bengali word and then its meaning (or the other way round) to pair them.',
        'Clear every pair to finish the wave before the bar runs out. Seconds left on the bar are added to your score, and the next wave comes at once.',
        'A right pair scores 10 points. Five right in a row doubles that, ten in a row triples it.',
        'A wrong pair costs one of your three lives. So does letting the bar run out. The run ends when the lives are gone.',
        'It gets harder as you go: three pairs at first, then four, then five; from the fourth wave everyday ideas join the simple words, from the sixth wave bookish words too, and the bar gets shorter with every wave after that. From the eighth wave there is one English card too many: it has no partner, so the last pair is no longer a free one.',
        'One star for 150 points, two for 400, three for 900.',
    ],
    'qa' => [
        ['I am learning Bengali. Is this for me?', 'Yes. The first waves use words a beginner meets first: water, sun, tree, mother, colors and numbers. Harder words come only as you keep going, and the pairs you got wrong are shown with their meanings when the run ends.'],
        ['Are the meanings checked?', 'Every pair was written or read by hand. Words with two common meanings were left out, and two words whose meanings overlap (the words for wind and air, or for house and room) are never put on the same screen, so each Bengali word you see has exactly one partner.'],
        ['Do I need to read Bengali script?', 'Yes, the Bengali words are in Bengali script. If you are just starting, the free Learn Bengali pages on Hatpakha are a good place to begin.'],
    ],
    // an honest best: a pair a second at 30 points, plus what is left on the bar
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 20000, 'min_secs' => 8, 'per_sec' => 40, 'base' => 60],
    'pool' => fn (string $level) => array_sum(array_map('count', $pairs())),
    'pool_kind' => 'word',
    'data' => fn (string $day, string $level) => ['tiers' => $slice($day)],
    'pairs' => $pairs,
    'clash' => $clash,
];
