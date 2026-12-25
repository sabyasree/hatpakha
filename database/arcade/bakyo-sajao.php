<?php

/**
 * D494: বাক্য সাজাও (Sentence Order), an endless run against the clock: the words of a sentence are shuffled and are
 * put back in order. No levels to choose: each list of the checked sentences (database/content/arcade/sentences-bn.php:
 * 134 of four words, 133 of five, 136 of six or seven) is under the 300 an endless level needs, so they are one pool
 * of 403 and the run itself climbs from four words to seven. Only the stored order counts (the data marks no second
 * order); words in the right place stay when a try is wrong, and a wrong try costs seconds, not the run.
 * The game itself: resources/js/arcade/games/bakyo-sajao.js.
 */
$lists = static fn (): array => require database_path('content/arcade/sentences-bn.php');

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'একটা বাক্যের শব্দগুলো এলোমেলো করে দেওয়া থাকে। যে শব্দটা আগে বসবে, সেটায় আগে টোকা দিন; এভাবে পরপর টোকা দিয়ে বাক্যটা গড়ুন। ভুল জায়গায় বসালে লাইনের শব্দটায় টোকা দিলে সেটা ফিরে যায়।',
        'সব শব্দ বসলেই বাক্য নিজে থেকে মিলিয়ে দেখা হয়। ঠিক হলে প্রতিটা শব্দের জন্য ৫ পয়েন্ট; প্রথম চেষ্টাতেই ঠিক হলে দ্বিগুণ।',
        'ভুল হলে ঠিক জায়গার শব্দগুলো লাইনে থেকে যায়, বাকিগুলো ফিরে আসে, আর ঘড়ি থেকে ৩ সেকেন্ড যায়। বাক্যটা যেমন লেখা ছিল ঠিক তেমন সাজাতে হবে।',
        'ঘড়িতে ৬০ সেকেন্ড। প্রথম চেষ্টায় বাক্য মিললে ৪ সেকেন্ড ফেরত পান, নইলে ২ সেকেন্ড। সময় ফুরোলে খেলা শেষ।',
        'যত এগোবেন, তত কঠিন: প্রথম তিনটে বাক্যে প্রথম শব্দটা বসানো থাকে; চারটে বাক্যের পর পাঁচ শব্দের বাক্য, ন\'টার পর ছয়-সাত শব্দের; চোদ্দোটার পর সময় ফেরত অর্ধেক হয়, তিরিশটার পর আর ফেরত নেই।',
        '১৫০ পয়েন্টে একটা তারা, ৪৫০-এ দুটো, ১০০০-এ তিনটে।',
    ],
    'qa' => [
        ['বাংলায় তো শব্দ আগে-পরে করলেও বাক্য হয়। তবে কোনটা ঠিক?', 'ঠিকই, বাংলায় শব্দের ক্রম অনেকটা ঢিলে। এই খেলায় সবচেয়ে স্বাভাবিক, বইয়ে যেমন লেখা হয় সেই ক্রমটাই ধরা হয়েছে: সাধারণত কর্তা আগে, ক্রিয়া শেষে। অন্য ক্রম ভুল বাংলা নয়, কিন্তু এখানে মিলবে না; সেজন্যই ভুল চেষ্টায় খেলা শেষ হয় না, আর ঠিক জায়গার শব্দগুলো থেকে যায়।'],
        ['বাক্যগুলো কোথা থেকে নেওয়া?', 'কোনো বই বা গান থেকে নয়। ৪০৩টা বাক্যই এই খেলার জন্য সহজ চলিত বাংলায় লেখা: বাড়ি, স্কুল, ঋতু আর পার্বণের কথা।'],
        ['একই বাক্য কি বারবার আসে?', 'না। রোজ তালিকার একটা অংশ খেলায় আসে, আর সেই অংশের সব বাক্য একবার করে না আসা পর্যন্ত কোনোটা ফেরে না। পরের দিন অন্য বাক্য আসে।'],
    ],
    // seven words at ten points is 70 a sentence, and a sentence takes three seconds of tapping at the very least
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 9000, 'min_secs' => 5, 'per_sec' => 25, 'base' => 70],
    'ramp' => 'প্রথম ৩টে বাক্যে প্রথম শব্দ বসানো; ৪টের পর ৫ শব্দ, ৯টার পর ৬-৭ শব্দ; ১৪টার পর সময় ফেরত অর্ধেক, ৩০টার পর শূন্য।',
    // PLAN 2 (D3): one pool of all three lists (403), because none of them alone has 300
    'pool' => static fn (string $level): int => array_sum(array_map('count', $lists())),
    'pool_kind' => 'item',
    // the day's part of each list (a window that moves on every day): 45 sentences of each length, as their words
    'data' => static function (string $day, string $level) use ($lists): array {
        $d = intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400);
        $out = [];
        foreach (['sohoj', 'majhari', 'kothin'] as $tier) {
            $all = $lists()[$tier];
            usort($all, static fn (array $a, array $b): int => strcmp(sha1('bs|'.$a[0]), sha1('bs|'.$b[0])));
            $n = count($all);
            $from = ($d * 41) % $n;
            $rows = [];
            for ($i = 0; $i < min(45, $n); $i++) {
                $rows[] = implode(' ', $all[($from + $i) % $n][1]);
            }
            $out[] = $rows;
        }

        return ['lists' => $out];
    },
];
