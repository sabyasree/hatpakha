<?php

/**
 * D494: বেশি না কম? (More or Less). An endless run over the checked pairs of
 * database/content/arcade/quiz-higher-lower.php (fact-checked 2026-12-25): heights, lengths, areas, planets, elements,
 * units. The first thing is shown with its figure; is the second one more or less? The run gets harder as it goes:
 * figures far apart first, then closer, then a clock, then the closest pairs by turns with a new question ("more than
 * double?"). The browser gets the day's slice only (about 180 pairs), never the whole list.
 * The game itself: resources/js/arcade/games/beshi-na-kom.js.
 *
 * After the play-test: a pair is asked only when a player can reason about it (atomic numbers eight or more apart;
 * no unit against one a hundred times its size); the figures are said as a reader would write them (১৯.১ লক্ষ বর্গকিমি,
 * পারমাণবিক সংখ্যা ২৮); the headline names what is measured and the lower card asks the question the buttons answer.
 * Nothing in the checked file is changed: the pairs left out are left out of play only.
 *
 * D500 (after the blind re-test, "the Danube three times in 17 questions"): the list has 1,234 pairs but only 156
 * things, so the fault was things, not pairs. Now no thing comes twice in one run (the game picks only pairs whose two
 * things are both new to the run), a browser remembers the pairs it has shown and the things of its last run and
 * takes others first, and the subject changes from one question to the next where it can. The day's slice is larger
 * for that (90 / 70 / 40 pairs and 40 "double?" questions). A run that has used every thing of the day ends as won.
 * "Close" is no longer said of a tier: measured pairs are always 10% or more apart, so K2 against Aconcagua is a hard
 * pair, not a close one. Two figures of one pair are written in the same way (১০,৫০০, not "১০.৫ হাজার" beside ৭,০৯৬).
 * Neptune's year is a round 60,000 days and Uranus's a round 30,600 (two NASA figures differ for each; see the note
 * in quiz-higher-lower.php).
 */
$file = fn (): array => require database_path('content/arcade/quiz-higher-lower.php');
/** what is measured, as the stage's headline, and as the question on the lower card ("এর … বেশি, না কম?") */
$measures = [
    'mount' => ['শৃঙ্গের উচ্চতা', 'উচ্চতা'], 'river' => ['নদীর দৈর্ঘ্য', 'দৈর্ঘ্য'], 'pdia' => ['গ্রহের ব্যাস', 'ব্যাস'],
    'pyear' => ['গ্রহের বছর: সূর্যকে একবার ঘুরতে যত দিন', 'বছরের দিন'], 'cont' => ['মহাদেশের আয়তন', 'আয়তন'], 'ocean' => ['মহাসাগরের আয়তন', 'আয়তন'],
    'carea' => ['দেশের আয়তন', 'আয়তন'], 'sarea' => ['ভারতের রাজ্যের আয়তন', 'আয়তন'], 'atom' => ['মৌলের পারমাণবিক সংখ্যা', 'পারমাণবিক সংখ্যা'],
    'melt' => ['ধাতুর গলনাঙ্ক', 'গলনাঙ্ক'], 'len' => ['মাপের একক: দৈর্ঘ্য', 'দৈর্ঘ্য'], 'wt' => ['মাপের একক: ওজন', 'ওজন'],
];
$group = static function (int|float $n): string {      // 1234567 → 12,34,567
    $s = (string) (int) round($n);
    if (strlen($s) <= 3) {
        return $s;
    }

    return preg_replace('/\B(?=(\d{2})+$)/', ',', substr($s, 0, -3)).','.substr($s, -3);
};
$dec = static fn (float $n): string => rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
$area = static function (float $km2, bool $plain = false) use ($group, $dec): string {
    if ($plain) {
        return $group($km2).' বর্গকিমি';      // beside a figure under a lakh both are written out in full
    }
    if ($km2 >= 1e7) {
        $lakh = (int) round($km2 / 1e5);

        return intdiv($lakh, 100).' কোটি'.($lakh % 100 ? ' '.($lakh % 100).' লক্ষ' : '').' বর্গকিমি';
    }
    if ($km2 >= 1e5) {
        return $dec($km2 / 1e5).' লক্ষ বর্গকিমি';
    }

    return $group($km2).' বর্গকিমি';
};
// figures that are whole by definition are shown without "প্রায়"
$exact = ['এক সেন্টিমিটার', 'এক মিটার', 'এক কিলোমিটার', 'এক গ্রাম', 'এক কিলোগ্রাম', 'এক কুইন্টাল', 'এক টন'];
/** a figure as a reader would write it; the file's own numbers are not changed, only the unit they are said in */
$figure = static function (string $cat, string $name, int|float $v, bool $plain = false) use ($group, $dec, $area, $exact): string {
    $text = match ($cat) {
        'mount' => $group($v).' মিটার',
        'river' => $group($v).' কিলোমিটার',
        'pdia' => $group($v).' কিলোমিটার',
        'pyear' => $group($v).' দিন',
        'cont', 'ocean' => $area($v * 1e5),
        'carea' => $area($v * 1e3, $plain),
        'sarea' => $area($v, $plain),
        'atom' => 'পারমাণবিক সংখ্যা '.$v,
        'melt' => $group($v).' ডিগ্রি সেলসিয়াস',
        'len' => $v < 1e6 ? $dec($v / 10).' সেন্টিমিটার' : $group($v / 1000).' মিটার',
        'wt' => $v < 1000 ? $group($v).' গ্রাম' : $group($v / 1000).' কিলোগ্রাম',
        default => $group($v),
    };

    return ($cat === 'atom' || in_array($name, $exact, true) ? '' : 'প্রায় ').$text;
};
/**
 * May this pair be asked? A pair of atomic numbers needs a gap a player can reason about (eight or more): gold 79
 * against platinum 78 is a coin flip, not a question. A unit against one a hundred times its size is no question either.
 */
$fair = static function (array $row): bool {
    [$cat, , $a, , $b] = $row;
    $ratio = max($a, $b) / min($a, $b);
    if ($cat === 'atom') {
        return abs($a - $b) >= 8;
    }
    if ($cat === 'len' || $cat === 'wt') {
        return $ratio <= 100;
    }

    return true;
};
$slice = function (string $day) use ($file, $measures, $figure, $fair): array {
    $data = $file();
    $cats = array_keys($data['categories']);
    $out = ['c' => array_map(fn (string $id) => $measures[$id] ?? [$data['categories'][$id][0], 'মাপ'], $cats), 'p' => []];
    // the two figures of a pair are written the same way: if one area is under a lakh (and the other under a crore), both in full
    $km2 = fn (string $cat, int|float $v): float => $cat === 'carea' ? $v * 1e3 : (float) $v;
    $full = fn (array $r): bool => in_array($r[0], ['carea', 'sarea'], true) && min($km2($r[0], $r[2]), $km2($r[0], $r[4])) < 1e5 && max($km2($r[0], $r[2]), $km2($r[0], $r[4])) < 1e7;
    $show = fn (array $r, array $more = []) => array_merge([array_search($r[0], $cats, true), $r[1], $figure($r[0], $r[1], $r[2], $full($r)), $r[3], $figure($r[0], $r[3], $r[4], $full($r)), $r[4] > $r[2] ? 1 : 0], $more);
    /* a tier of the day: a mix, no more than a third from one category, atomic numbers at most one in five, and no one
       thing in more than three pairs (the same summit again and again shows how small a list is) */
    $pick = function (array $rows, int $take, string $salt) use ($day): array {
        $keys = array_keys($rows);
        usort($keys, fn (int $a, int $b) => strcmp(sha1("bnk|$day|$salt|$a"), sha1("bnk|$day|$salt|$b")));
        $per = $things = $picked = [];
        foreach ($keys as $k) {
            [$id, $a, , $b] = $rows[$k];
            $cap = $id === 'atom' ? intdiv($take, 5) : intdiv($take, 3);
            if (count($picked) >= $take || ($per[$id] ?? 0) >= $cap || ($things[$a] ?? 0) >= 3 || ($things[$b] ?? 0) >= 3) {
                continue;
            }
            $per[$id] = ($per[$id] ?? 0) + 1;
            $things[$a] = ($things[$a] ?? 0) + 1;
            $things[$b] = ($things[$b] ?? 0) + 1;
            $picked[] = $rows[$k];
        }

        return $picked;
    };
    /* D506 (re-test C): a pair is not "কঠিন" when a player needs no knowledge of the other thing: one side is the
       largest of its kind in the list (Jupiter among planets, uranium among the elements, Everest), or the mountain
       everyone knows as the second highest (K2), or one side is a plain unit and the other's figure is on the card
       ("৯১.৪ সেন্টিমিটার" against a metre). Such a pair is asked in the middle tier, for 2 points. */
    $top = [];
    foreach (array_merge(...array_values($data['pairs'])) as [$id, $a, $x, $b, $y]) {
        foreach ([[$a, $x], [$b, $y]] as [$name, $v]) {
            if (! isset($top[$id]) || $v > $top[$id][1]) {
                $top[$id] = [$name, $v];
            }
        }
    }
    $plainUnits = ['এক সেন্টিমিটার', 'এক মিটার', 'এক কিলোমিটার', 'এক গ্রাম', 'এক কিলোগ্রাম', 'এক কুইন্টাল', 'এক টন'];
    $given = fn (array $r): bool => in_array($top[$r[0]][0], [$r[1], $r[3]], true) || in_array('কে-টু', [$r[1], $r[3]], true)
        || (in_array($r[0], ['len', 'wt'], true) && array_intersect([$r[1], $r[3]], $plainUnits) !== []);
    $pools = ['sohoj' => $data['pairs']['sohoj'],
        'majhari' => array_merge($data['pairs']['majhari'], array_values(array_filter($data['pairs']['kothin'], $given))),
        'kothin' => array_values(array_filter($data['pairs']['kothin'], fn (array $r) => ! $given($r)))];
    foreach (['sohoj' => 90, 'majhari' => 70, 'kothin' => 40] as $level => $take) {
        $out['p'][] = array_map($show, $pick(array_values(array_filter($pools[$level], $fair)), $take, $level));
    }
    /* the fourth kind of question, late in a run: "is it more than double?" Asked only where the answer is clear:
       under 1.6 times (no) or between 2.5 and 8 times (yes). The smaller thing is the one shown with its figure. */
    $all = array_values(array_filter(array_merge(...array_values($data['pairs'])), $fair));
    $ratio = fn (array $r) => max($r[2], $r[4]) / min($r[2], $r[4]);
    $small = fn (array $r) => $r[2] <= $r[4] ? $r : [$r[0], $r[3], $r[4], $r[1], $r[2]];
    $yes = $pick(array_values(array_filter($all, fn ($r) => $ratio($r) >= 2.5 && $ratio($r) <= 8)), 20, 'double-yes');
    $no = $pick(array_values(array_filter($all, fn ($r) => $ratio($r) >= 1.2 && $ratio($r) <= 1.6)), 20, 'double-no');
    $double = array_merge(array_map(fn ($r) => $show($small($r), [1]), $yes), array_map(fn ($r) => $show($small($r), [0]), $no));
    usort($double, fn ($a, $b) => strcmp(sha1("bnk|$day|d|".$a[1].$a[3]), sha1("bnk|$day|d|".$b[1].$b[3])));
    $out['p'][] = $double;

    return $out;
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'সবার উপরে প্রশ্নটা লেখা থাকে (যেমন "কোন শৃঙ্গ বেশি উঁচু?")। উপরের জিনিসটার মাপ লেখা আছে। নিচেরটার মাপ তার চেয়ে বেশি, না কম? "বেশি" বা "কম" টিপুন। উত্তর দিলেই নিচের মাপটাও দেখা যাবে।',
        'ঠিক হলে পয়েন্ট: শুরুর সহজ জোড়ায় ১, মাঝের জোড়ায় ২, কঠিন জোড়ায় ৩। তিনটে ভুল হলে খেলা শেষ।',
        'এক দফায় কোনো জিনিস (একটা নদী, একটা শৃঙ্গ, একটা দেশ) দু\'বার আসে না, আর পরপর প্রশ্নে বিষয় বদলায়। দিনের সব জিনিস একবার করে দেখা হয়ে গেলে দফা সেখানেই জিতে শেষ হয়।',
        'খেলা ধাপে ধাপে কঠিন হয়: প্রথম আটটা জোড়ায় একটা মাপ অন্যটার অন্তত দ্বিগুণ; তারপর ফারাক কমে; দশটা উত্তরের পর ঘড়ি চালু হয় (প্রথমে ১২ সেকেন্ড, পরে কমতে কমতে ৬)।',
        'আঠারোটা উত্তরের পর দু\'রকম প্রশ্ন পালা করে আসে: কঠিন জোড়া (ফারাক সবচেয়ে কম), আর একটা নতুন প্রশ্ন: নিচেরটা কি উপরেরটার দ্বিগুণের বেশি, না দ্বিগুণের কম? তখন বোতামের লেখাও বদলে যায়।',
        'পরপর পাঁচটা ঠিক হলে হারানো একটা সুযোগ ফিরে আসে (তিনটের বেশি জমে না)।',
        '১০ পয়েন্টে একটা তারা, ৩০-এ দুটো, ৬০-এ তিনটে। কম্পিউটারে উপরের তীর = বেশি, নিচের তীর = কম।',
    ],
    'qa' => [
        ['মাপগুলো কতটা ঠিক?', 'এগুলো প্রচলিত তথ্যসূত্রের মোটামুটি মাপ (যেমন গ্রহের মাপ নাসার তথ্যপত্র থেকে), তাই "প্রায়" লেখা থাকে: তুলনার জন্য, মুখস্থ করার জন্য নয়। বইয়ে বইয়ে অল্প তফাত থাকে বলে শুধু সেই জোড়াই রাখা হয়েছে, যেখানে দুটো মাপে অন্তত দশ ভাগের এক ভাগ ফারাক। পারমাণবিক সংখ্যার জোড়ায় ফারাক অন্তত আট, যাতে আন্দাজ নয়, ভেবে বলা যায়।'],
        ['কোন কোন বিষয় আসে?', 'বারো রকম: শৃঙ্গ, নদী, গ্রহের আকার আর বছর, মহাদেশ, মহাসাগর, দেশ ও ভারতের রাজ্যের আয়তন, মৌলের পারমাণবিক সংখ্যা, ধাতুর গলনাঙ্ক, দৈর্ঘ্য আর ওজনের একক। জনসংখ্যা বা রেকর্ডের মতো যা বদলায়, তা নেই।'],
        ['একই জোড়া কি বারবার আসবে?', 'রোজ আড়াইশোর মতো জোড়া নতুন করে বাছা হয়। এক দফায় কোনো জিনিস দু\'বার আসে না; আর আগের দফাগুলোয় যে জোড়া দেখেছেন, পরের দফায় সেগুলো বাদ দিয়ে অন্য জোড়া আগে আসে।'],
    ],
    // at most one answer in about 1.5 seconds, 3 points each at the hard end
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 3000, 'min_secs' => 4, 'per_sec' => 3, 'base' => 10],
    'ramp' => 'প্রথম ৮টা জোড়ায় মাপের ফারাক দ্বিগুণ বা বেশি; ৯ থেকে ১৮ নম্বরে ১.৩ থেকে ২ গুণ; তারপর ১.৩ গুণের কম ফারাকের জোড়া আর "দ্বিগুণের বেশি, না কম?" প্রশ্ন পালা করে। ১০টা উত্তরের পর প্রতি প্রশ্নে ঘড়ি: ১২ সেকেন্ড থেকে কমে ৬।',
    // every pair of the checked file may come up; one level, so the same number whatever is asked
    'pool' => fn (string $level) => array_sum(array_map('count', $file()['pairs'])),
    'pool_kind' => 'question',
    'data' => fn (string $day, string $level) => $slice($day),
    // for the tests
    'fair' => $fair,
    'figure' => $figure,
];
