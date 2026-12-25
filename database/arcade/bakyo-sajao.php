<?php

/**
 * D494: বাক্য সাজাও (Sentence Order), an endless run against the clock: the words of a sentence are shuffled and are
 * put back in order. No levels to choose: each list of the checked sentences (database/content/arcade/sentences-bn.php:
 * 134 of four words, 133 of five, 136 of six or seven) is under the 300 an endless level needs, so they are one pool
 * and the run itself climbs from four words to seven.
 *
 * D496: a correct Bengali order is never marked wrong. A sentence is dealt as its parts (App\Arcade\SentenceOrder):
 * the parts before the closing one may stand in any order, the closing part (the verb) stays last. A sentence that
 * rule cannot serve is left out, which leaves 301 of the 403. A wrong try costs seconds, not the run.
 * The game itself: resources/js/arcade/games/bakyo-sajao.js.
 */
/*
 * After the play-test a person read the rules of SentenceOrder against all the sentences. Where the rules let a pair
 * that belongs together come apart ("চড়ুই পাখি", "দেখা যায়", "আমার খাতা"), the sentence's parts are written out in
 * SentenceOrder::OVERRIDES (91 sentences, and one left out), so the server's class is the one place that reads a sentence.
 */
/** a sentence's parts as the game gets them ("part|part|closing part"), or null when it is not played */
$parts = static fn (array $words): ?string => ($c = \App\Arcade\SentenceOrder::chunks($words)) ? \App\Arcade\SentenceOrder::pack($c) : null;

// each list as the game plays it: only the sentences whose right orders can be told
$lists = static function () use ($parts): array {
    static $kept = null;

    return $kept ??= array_map(static fn (array $rows): array => array_values(array_filter(array_map(
        static fn (array $row): ?string => $parts($row[1]),
        $rows,
    ))), require database_path('content/arcade/sentences-bn.php'));
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'একটা বাক্যের শব্দগুলো এলোমেলো করে দেওয়া থাকে। যে শব্দটা আগে বসবে, সেটায় আগে টোকা দিন; এভাবে পরপর টোকা দিয়ে বাক্যটা গড়ুন। ভুল জায়গায় বসালে লাইনের শব্দটায় টোকা দিলে সেটা ফিরে যায়।',
        'বাংলায় একটা বাক্য একাধিক ক্রমে ঠিক হয়, আর এখানে সেগুলো সবই মেলে: "আমি রোজ স্কুলে যাই" যেমন ঠিক, "রোজ আমি স্কুলে যাই"ও তেমনই ঠিক। শুধু দুটো নিয়ম: ক্রিয়াপদ (বা বাক্যের শেষ কথাটা) শেষে বসবে, আর যে শব্দগুলো একসঙ্গে থাকে ("লাল গোলাপ", "টেবিলের উপর") তারা পাশাপাশি থাকবে।',
        'সব শব্দ বসলেই বাক্য নিজে থেকে মিলিয়ে দেখা হয়। ঠিক হলে প্রতিটা শব্দের জন্য ৫ পয়েন্ট; প্রথম চেষ্টাতেই ঠিক হলে দ্বিগুণ।',
        'ভুল হলে ঠিক জায়গার শব্দগুলো লাইনে থেকে যায়, বাকিগুলো ফিরে আসে, আর ঘড়ি থেকে ৩ সেকেন্ড যায়।',
        'ঘড়িতে ৬০ সেকেন্ড। প্রথম চেষ্টায় বাক্য মিললে ৪ সেকেন্ড ফেরত পান, নইলে ২ সেকেন্ড। সময় ফুরোলে খেলা শেষ।',
        'যত এগোবেন, তত কঠিন: প্রথম তিনটে বাক্যে শেষ কথাটা বসানো থাকে; চারটে বাক্যের পর পাঁচ শব্দের বাক্য, ন\'টার পর ছয়-সাত শব্দের; চোদ্দোটার পর সময় ফেরত অর্ধেক হয়, তিরিশটার পর আর ফেরত নেই।',
        '১৫০ পয়েন্টে একটা তারা, ৪৫০-এ দুটো, ১০০০-এ তিনটে।',
    ],
    'qa' => [
        ['বাংলায় তো শব্দ আগে-পরে করলেও বাক্য হয়। তবে কোনটা ঠিক?', 'যে ক্রমগুলো লেখার বাংলায় ঠিক, সবই এখানে মেলে। কর্তা, সময়, জায়গা: এগুলো আগে-পরে হতে পারে। ক্রিয়াপদ শেষে বসে, আর জোড়া শব্দ ("খুব ভালো", "মায়ের কোলে") একসঙ্গে থাকে। যে বাক্যে এই নিয়ম খাটে না (দুটো বাক্য জুড়ে তৈরি, বা প্রশ্ন), সেগুলো খেলায় রাখা হয়নি।'],
        ['বাক্যগুলো কোথা থেকে নেওয়া?', 'কোনো বই বা গান থেকে নয়। ৩০১টা বাক্যই এই খেলার জন্য সহজ চলিত বাংলায় লেখা: বাড়ি, স্কুল, ঋতু আর পার্বণের কথা।'],
        ['একই বাক্য কি বারবার আসে?', 'না। রোজ তালিকার একটা অংশ খেলায় আসে, আর সেই অংশের সব বাক্য একবার করে না আসা পর্যন্ত কোনোটা ফেরে না। পরের দিন অন্য বাক্য আসে।'],
    ],
    // seven words at ten points is 70 a sentence, and a sentence takes three seconds of tapping at the very least
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 9000, 'min_secs' => 5, 'per_sec' => 25, 'base' => 70],
    'ramp' => 'প্রথম ৩টে বাক্যে শেষ কথা বসানো; ৪টের পর ৫ শব্দ, ৯টার পর ৬-৭ শব্দ; ১৪টার পর সময় ফেরত অর্ধেক, ৩০টার পর শূন্য।',
    // PLAN 2 (D3): one pool of all three lists (301 after D496), because none of them alone has 300
    'pool' => static fn (string $level): int => array_sum(array_map('count', $lists())),
    'pool_kind' => 'item',
    // the day's part of each list (a window that moves on every day): 45 sentences of each length, as their words
    'data' => static function (string $day, string $level) use ($lists): array {
        $d = intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400);
        $out = [];
        foreach (['sohoj', 'majhari', 'kothin'] as $tier) {
            $all = $lists()[$tier];
            usort($all, static fn (string $a, string $b): int => strcmp(sha1('bs|'.$a), sha1('bs|'.$b)));
            $n = count($all);
            $from = ($d * 41) % $n;
            $rows = [];
            for ($i = 0; $i < min(45, $n); $i++) {
                $rows[] = $all[($from + $i) % $n];
            }
            $out[] = $rows;
        }

        return ['lists' => $out];
    },
    'parts' => $parts,     // for the test
];
