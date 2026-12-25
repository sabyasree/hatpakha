<?php

/**
 * D494: বেশি না কম (More or Less). An endless run over the checked pairs of
 * database/content/arcade/quiz-higher-lower.php (fact-checked 2026-12-25): heights, lengths, areas, planets, elements,
 * units. The first thing is shown with its figure; is the second one more or less? The run gets harder as it goes:
 * figures far apart first, then closer, then a clock. The browser gets the day's slice only (about 150 pairs), never
 * the whole list. The game itself: resources/js/arcade/games/beshi-na-kom.js.
 */
$file = fn (): array => require database_path('content/arcade/quiz-higher-lower.php');
$slice = function (string $day) use ($file): array {
    $data = $file();
    $exact = ['atom'];                      // whole numbers; every other figure is rounded and is shown with "প্রায়"
    $cats = array_keys($data['categories']);
    $out = ['c' => array_map(fn (string $id) => [$data['categories'][$id][0], $data['categories'][$id][1], in_array($id, $exact, true) ? 0 : 1], $cats), 'p' => []];
    foreach (['sohoj' => 60, 'majhari' => 50, 'kothin' => 40] as $level => $take) {
        $rows = $data['pairs'][$level];
        $keys = array_keys($rows);
        usort($keys, fn (int $a, int $b) => strcmp(sha1("bnk|$day|$level|$a"), sha1("bnk|$day|$level|$b")));
        // no more than a third of a tier from one category, so a run is a mix
        $per = [];
        $picked = [];
        foreach ($keys as $k) {
            $id = $rows[$k][0];
            if (count($picked) < $take && ($per[$id] ?? 0) < intdiv($take, 3)) {
                $per[$id] = ($per[$id] ?? 0) + 1;
                $picked[] = [array_search($id, $cats, true), $rows[$k][1], $rows[$k][2], $rows[$k][3], $rows[$k][4]];
            }
        }
        $out['p'][] = $picked;
    }

    return $out;
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    'since' => '2026-12-25',
    'how' => [
        'উপরের জিনিসটার মাপ লেখা আছে। নিচেরটার মাপ তার চেয়ে বেশি, না কম? "বেশি" বা "কম" টিপুন। উত্তর দিলেই নিচের মাপটাও দেখা যাবে।',
        'ঠিক হলে পয়েন্ট: শুরুর সহজ জোড়ায় ১, মাঝের জোড়ায় ২, কাছাকাছি মাপের কঠিন জোড়ায় ৩। তিনটে ভুল হলে খেলা শেষ।',
        'খেলা ধাপে ধাপে কঠিন হয়: প্রথম আটটা জোড়ায় একটা মাপ অন্যটার অন্তত দ্বিগুণ; তারপর ফারাক কমে; দশটা উত্তরের পর ঘড়ি চালু হয় (প্রথমে ১২ সেকেন্ড, পরে কমতে কমতে ৬); আঠারোটার পর আসে খুব কাছাকাছি মাপের জোড়া।',
        'পরপর পাঁচটা ঠিক হলে হারানো একটা সুযোগ ফিরে আসে (তিনটের বেশি জমে না)।',
        '১০ পয়েন্টে একটা তারা, ৩০-এ দুটো, ৬০-এ তিনটে। কম্পিউটারে উপরের তীর = বেশি, নিচের তীর = কম।',
    ],
    'qa' => [
        ['মাপগুলো কতটা ঠিক?', 'এগুলো প্রচলিত তথ্যসূত্রের মোটামুটি মাপ (যেমন গ্রহের মাপ নাসার তথ্যপত্র থেকে), তাই "প্রায়" লেখা থাকে: তুলনার জন্য, মুখস্থ করার জন্য নয়। বইয়ে বইয়ে অল্প তফাত থাকে বলে শুধু সেই জোড়াই রাখা হয়েছে, যেখানে দুটো মাপে অন্তত দশ ভাগের এক ভাগ ফারাক; পারমাণবিক সংখ্যা আর এককের হিসেব নিখুঁত, তাই সেখানে কাছাকাছি জোড়াও আছে।'],
        ['কোন কোন বিষয় আসে?', 'বারো রকম: শৃঙ্গ, নদী, গ্রহের আকার আর বছর, মহাদেশ, মহাসাগর, দেশ ও ভারতের রাজ্যের আয়তন, মৌলের পারমাণবিক সংখ্যা, ধাতুর গলনাঙ্ক, দৈর্ঘ্য আর ওজনের একক। জনসংখ্যা বা রেকর্ডের মতো যা বদলায়, তা নেই।'],
        ['একই জোড়া কি বারবার আসবে?', 'রোজ দেড়শোর মতো নতুন জোড়া বাছা হয়, আর সেগুলো শেষ না হওয়া পর্যন্ত কোনো জোড়া দু\'বার আসে না।'],
    ],
    // at most one answer in about 1.5 seconds, 3 points each at the hard end
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 3000, 'min_secs' => 4, 'per_sec' => 3, 'base' => 10],
    'ramp' => 'প্রথম ৮টা জোড়ায় মাপের ফারাক দ্বিগুণ বা বেশি; ৯ থেকে ১৮ নম্বরে ১.৩ থেকে ২ গুণ; তারপর ১.৩ গুণের কম। ১০টা উত্তরের পর প্রতি প্রশ্নে ঘড়ি: ১২ সেকেন্ড থেকে কমে ৬।',
    // every pair of the checked file may come up; one level, so the same number whatever is asked
    'pool' => fn (string $level) => array_sum(array_map('count', $file()['pairs'])),
    'pool_kind' => 'question',
    'data' => fn (string $day, string $level) => $slice($day),
];
