<?php

/**
 * D494: বিপরীত জোড় (Opposites), an endless run against the clock: boards of words to pair with their opposites.
 * No levels to choose: no level of the checked list (database/content/arcade/antonyms-bn.php: 100 everyday, 171
 * school, 87 literary pairs) reaches the 300 an endless level needs, so the three are one pool of 358 and the run
 * itself climbs from the everyday pairs to the literary ones. Nothing is made up here.
 * The game itself: resources/js/arcade/games/biporit-jor.js.
 */
$pairs = static fn (): array => require database_path('content/arcade/antonyms-bn.php');

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'ছকে কয়েকটা শব্দ এলোমেলো সাজানো থাকে। একটা শব্দে টোকা দিন, তারপর তার উল্টো মানের শব্দটায়: যেমন "দিন" আর "রাত"। জোড় মিললে দুটোই ছক থেকে উঠে যায়।',
        'প্রতিটা জোড়ে ১০ পয়েন্ট। পরপর পাঁচটা জোড় ভুল ছাড়া মেলালে প্রতিটায় ২০, দশটা মেলালে ৩০।',
        'ঘড়িতে ৬০ সেকেন্ড। একটা ছক পুরো সাফ করলে ৪ সেকেন্ড ফেরত পান আর নতুন ছক আসে। ভুল জোড়ে ৩ সেকেন্ড যায়, টানা-গোনা শূন্য হয়।',
        'যত এগোবেন, তত কঠিন: প্রথমে তিন জোড়া রোজকার শব্দ, তৃতীয় ছক থেকে চার জোড়া, পঞ্চম থেকে স্কুলের বইয়ের শব্দ, সপ্তম থেকে পাঁচ জোড়া, নবম থেকে সাহিত্যের শব্দ, একাদশ থেকে ছ\'জোড়া।',
        '১৫০ পয়েন্টে একটা তারা, ৪০০-তে দুটো, ৮০০-তে তিনটে।',
    ],
    'qa' => [
        ['বিপরীত শব্দ কী?', 'যে দুটো শব্দের মানে একে অন্যের উল্টো, তারা বিপরীত শব্দ: ভালো ও মন্দ, আলো ও অন্ধকার, জোয়ার ও ভাটা, উত্থান ও পতন। স্কুলের বাংলা ব্যাকরণে এগুলো "বিপরীতার্থক শব্দ" নামে পড়ানো হয়।'],
        ['খেলায় কতগুলো জোড় আছে?', '৩৫৮টা: ১০০টা রোজকার, ১৭১টা স্কুলের বইয়ের, ৮৭টা সাহিত্যের। সবই স্কুলের ব্যাকরণ বইয়ের চেনা জোড়; প্রতিটা শব্দ তালিকায় একবারই আছে, তাই এক ছকে একটা শব্দের দুটো জোড় হয় না।'],
        ['একই জোড় কি বারবার আসে?', 'না। রোজ তালিকার একটা অংশ খেলায় আসে, আর সেই অংশের সব জোড় একবার করে না আসা পর্যন্ত কোনোটা ফেরে না। পরের দিন অন্য জোড় আসে।'],
    ],
    // a pair is 30 points at most; nobody pairs faster than about one a second
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 9000, 'min_secs' => 5, 'per_sec' => 30, 'base' => 30],
    'ramp' => '৩য় ছক থেকে ৪ জোড়া, ৫ম থেকে স্কুলের শব্দ, ৭ম থেকে ৫ জোড়া, ৯ম থেকে সাহিত্যের শব্দ, ১১শ থেকে ৬ জোড়া।',
    // PLAN 2 (D3): one pool of all three lists (358), because none of them alone has 300
    'pool' => static fn (string $level): int => array_sum(array_map('count', $pairs())),
    'pool_kind' => 'word',
    // the day's part of each list (a window that moves on every day): 50 everyday, 60 school, 40 literary pairs
    'data' => static function (string $day, string $level) use ($pairs): array {
        $d = intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400);
        $out = [];
        foreach (['sohoj' => 50, 'majhari' => 60, 'kothin' => 40] as $tier => $take) {
            $all = $pairs()[$tier];
            usort($all, static fn (array $a, array $b): int => strcmp(sha1('bj|'.$a[0]), sha1('bj|'.$b[0])));
            $n = count($all);
            $from = ($d * 37) % $n;
            for ($i = 0; $i < min($take, $n); $i++) {
                $out[$tier][] = $all[($from + $i) % $n];
            }
        }

        return ['pairs' => array_values($out)];
    },
];
