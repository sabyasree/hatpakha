<?php

/**
 * D494: প্রবাদ সাজাও (Sentence Order), an endless run against the clock: the words of a line are shuffled and are put
 * back in order.
 *
 * D500 (after the second blind play-test): the material is now SAYINGS, not free sentences. Bengali word order is
 * free: two testers in a row were fined for natural orders of a plain sentence ("খাওয়ার আগে ভালো করে হাত ধোও"), and a
 * list of allowed orders can never be complete. A proverb has one order because it is known by heart: "অতি লোভে তাঁতি
 * নষ্ট" is not "তাঁতি অতি লোভে নষ্ট". So the game asks for the checked sayings of প্রবাদ পূরণ
 * (database/content/proverbs.php, 507 rows, nothing new), three words or longer, with the meaning shown as the clue.
 * Left out by hand ($loose below): a saying that is also in use in a second order, whose two halves can change places
 * ("জলে কুমির ডাঙায় বাঘ"), or that holds a word that moves freely ("কখনও"). When in doubt a saying was left out.
 * No levels to choose (the registry has none): the run itself climbs from three words to seven and more, and from
 * the eighth line a word that does not belong lies among the tiles.
 * The free sentences (sentences-bn.php, App\Arcade\SentenceOrder) are kept in the repo but no game plays them now.
 * The game itself: resources/js/arcade/games/bakyo-sajao.js.
 */
/** proverbs.php rows that are NOT played here (their first words, to be found again if the list is re-ordered) */
$loose = [
    // two halves that are said either way round, or a list whose members change places
    'আমও গেল ছালাও গেল', 'কারও পৌষ মাস কারও সর্বনাশ', 'কনের ঘরের মাসি বরের ঘরের পিসি', 'জলে কুমির ডাঙায় বাঘ', 'পেটে খিদে মুখে লাজ',
    'মুখে মধু অন্তরে বিষ', 'শক্তের ভক্ত নরমের যম', 'সৎসঙ্গে স্বর্গবাস অসৎসঙ্গে সর্বনাশ', 'সাতেও নেই পাঁচেও নেই', 'সেই রামও নেই সেই অযোধ্যাও নেই',
    'ঢাল নেই তলোয়ার নেই নিধিরাম সর্দার', 'কানে দিয়েছি তুলো পিঠে বেঁধেছি কুলো', 'মারি তো গন্ডার লুটি তো ভান্ডার', 'ঝালে ঝোলে অম্বলে',
    'লজ্জা ঘৃণা ভয় তিন থাকতে নয়', 'সময় ও স্রোত কারও জন্য অপেক্ষা করে না',
    // also in use in another order ("খালি কলসি বেশি বাজে", "যার নুন খাই তার গুণ গাই", "লেবু বেশি কচলালে তেতো হয়", "লঙ্কায় যে যায়…")
    'খালি কলসি বাজে বেশি', 'নুন খাই যার গুণ গাই তার', 'বেশি কচলালে লেবু তেতো হয়', 'যে যায় লঙ্কায় সেই হয় রাবণ', 'বিড়ালের গলায় ঘণ্টা বাঁধবে কে',
    'নেড়া বেলতলায় একবারই যায়', 'অতি দর্পে হত লঙ্কা',
    // D506 (re-test C): the tester's "জলে তেলে মিশ খায় না" was refused though both orders are said; these go out with it:
    // a pair that is said either way round, two halves that can change places, or a plain re-ordering a reader may defend
    'তেলে জলে মিশ খায় না', 'শ্যাম রাখি না কুল রাখি', 'বাঘে গোরুতে এক ঘাটে জল খায়', 'নিজের বেলায় আঁটিসাঁটি পরের বেলায় দাঁতকপাটি',
    'গাইতে গাইতে গায়েন বাজাতে বাজাতে বায়েন', 'বসে খেলে কুবেরের ধনও ফুরোয়',
    // a word that moves freely in prose (কখনও, না), or a verse order a careful speaker would put straight
    'কুকুরের লেজ কখনও সোজা হয় না', 'বিপদ কখনও একা আসে না', 'সত্য কখনও চাপা থাকে না', 'কুপুত্র যদিও হয় কুমাতা কখনও নয়',
    'কপালের লিখন না যায় খণ্ডন', 'চোরা না শোনে ধর্মের কাহিনি', 'চুরি বিদ্যা বড় বিদ্যা যদি না পড়ে ধরা', 'চিরদিন কাহারও সমান নাহি যায়',
    'স্বভাব যায় না মলে', 'হংস মধ্যে বক যথা',
    // "X যার Y তার": the plain order ("যার জোর তার মুলুক") is as good a sentence as the saying; met in the developer's own play
    'জোর যার মুলুক তার', 'বুদ্ধি যার বল তার', 'শেষ ভালো যার সব ভালো তার', 'তিন মাথা যার বুদ্ধি নেবে তার',
    // farming verses few readers know by heart: the order could only be guessed
    'পূর্ব আষাঢ়ে দক্ষিণা বয় সেই বৎসর বন্যা হয়', 'যদি বর্ষে মাঘের শেষ ধন্য রাজার পুণ্য দেশ', 'যদি বর্ষে আগনে রাজা যান মাগনে',
];

/** the sayings as the game plays them, by length: [3 words, 4, 5-6, 7 and more]; each row "the saying|its meaning" */
$lists = static function () use ($loose): array {
    static $kept = null;
    if ($kept !== null) {
        return $kept;
    }
    $skip = array_flip(array_map(static fn (string $s): string => \Normalizer::normalize($s, \Normalizer::FORM_C), $loose));
    $kept = [[], [], [], []];
    foreach (require database_path('content/proverbs.php') as [$saying, , $meaning]) {
        $saying = \Normalizer::normalize(trim((string) preg_replace('/\s+/u', ' ', $saying)), \Normalizer::FORM_C);
        $n = count(explode(' ', $saying));
        // only plain words (a comma or a dash would give the order away or sit on a tile), and never a pipe
        if ($n < 3 || isset($skip[$saying]) || ! preg_match('/^[\x{0980}-\x{09FF} ]+$/u', $saying) || str_contains($meaning, '|')) {
            continue;
        }
        $kept[$n === 3 ? 0 : ($n === 4 ? 1 : ($n <= 6 ? 2 : 3))][] = $saying.'|'.$meaning;
    }

    return $kept;
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark lives in Arcade::FUN
    'since' => '2026-12-25',
    'how' => [
        'একটা চেনা প্রবাদ বা বাগধারার শব্দগুলো এলোমেলো করে দেওয়া থাকে। উপরে লেখা থাকে তার মানে। যে শব্দটা আগে বসবে, সেটায় আগে টোকা দিন; এভাবে পরপর টোকা দিয়ে প্রবাদটা গড়ুন। ভুল জায়গায় বসালে লাইনের শব্দটায় টোকা দিলে সেটা ফিরে যায়।',
        'প্রবাদ লোকের মুখে যেভাবে চলে, সেভাবেই সাজাতে হবে: "অতি লোভে তাঁতি নষ্ট"। সাধারণ বাক্যের মতো এখানে শব্দ আগে-পরে করা চলে না, তাই ঠিক ক্রম একটাই।',
        'সব ঘর ভরলেই লাইনটা নিজে থেকে মিলিয়ে দেখা হয়। ঠিক হলে প্রতিটা শব্দের জন্য ৫ পয়েন্ট; প্রথম চেষ্টাতেই ঠিক হলে দ্বিগুণ।',
        'ভুল হলে ঠিক জায়গার শব্দগুলো লাইনে থেকে যায়, বাকিগুলো ফিরে আসে, আর ঘড়ি থেকে ৩ সেকেন্ড যায়।',
        'ঘড়িতে ৬০ সেকেন্ড। প্রথম চেষ্টায় মিললে ৪ সেকেন্ড ফেরত পান, নইলে ২ সেকেন্ড। সময় ফুরোলে খেলা শেষ; তখন শেষ প্রবাদটা দেখিয়ে দেওয়া হয়।',
        'যত এগোবেন, তত কঠিন: প্রথম দুটো প্রবাদ তিন শব্দের, তারপর চার শব্দের, ছ\'টার পর পাঁচ-ছয় শব্দের; আটটার পর থেকে টালির মধ্যে একটা বাড়তি শব্দ মিশে থাকে, যেটা প্রবাদে নেই (সেটা পড়ে থাকবে); বারোটার পর সাত বা তার বেশি শব্দের প্রবাদও আসে। চোদ্দোটার পর সময় ফেরত অর্ধেক হয়, তিরিশটার পর আর ফেরত নেই।',
        '১৫০ পয়েন্টে একটা তারা, ৪০০-তে দুটো, ৯০০-তে তিনটে।',
    ],
    'qa' => [
        ['বাংলায় তো শব্দ আগে-পরে করলেও বাক্য হয়। তবে একটাই ক্রম ঠিক কেন?', 'সাধারণ বাক্যে তা-ই হয়, আর সেই কারণেই এই খেলায় এখন সাধারণ বাক্য নেই। প্রবাদ আলাদা: সেটা মুখে মুখে একটা বাঁধা ক্রমেই চলে। যে প্রবাদ দু\'রকম ক্রমে চালু আছে (যেমন "জলে কুমির ডাঙায় বাঘ"), সেগুলো খেলায় রাখা হয়নি।'],
        ['প্রবাদগুলো কোথা থেকে নেওয়া?', 'হাতপাখার "প্রবাদ পূরণ" খেলার যাচাই করা তালিকা থেকে: বহু প্রচলিত বাংলা প্রবাদ, প্রবচন আর বাগধারা, সঙ্গে তার সহজ মানে। নতুন কিছু বানানো হয়নি।'],
        ['একই প্রবাদ কি বারবার আসে?', 'না। রোজ তালিকার একটা অংশ খেলায় আসে, আর সেই অংশের সবগুলো একবার করে না আসা পর্যন্ত কোনোটা ফেরে না। পরের দিন অন্য প্রবাদ আসে।'],
        ['বাড়তি শব্দটা কী?', 'আটটা প্রবাদের পর থেকে টালিতে একটা শব্দ বেশি থাকে, অন্য কোনো প্রবাদ থেকে নেওয়া। প্রবাদটা মনে থাকলে বোঝা যায় কোনটা বাদ যাবে; সেটা না বসিয়ে রেখে দিন।'],
    ],
    // nine words at ten points is 90 a saying, and a saying takes three seconds of tapping at the very least
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 9000, 'min_secs' => 5, 'per_sec' => 25, 'base' => 90],
    'ramp' => 'প্রথম ২টো প্রবাদ ৩ শব্দের, তারপর ৪ শব্দ, ৬টার পর ৫-৬ শব্দ; ৮টার পর একটা বাড়তি শব্দ; ১২টার পর ৭+ শব্দ; ১৪টার পর সময় ফেরত অর্ধেক, ৩০টার পর শূন্য।',
    // PLAN 2 (D3): one pool of all the sayings played (no levels to choose)
    'pool' => static fn (string $level): int => array_sum(array_map('count', $lists())),
    'pool_kind' => 'item',
    // the day's part of each list (a window that moves on every day): up to 40 sayings of each length
    'data' => static function (string $day, string $level) use ($lists): array {
        $d = intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400);
        $out = [];
        foreach ($lists() as $all) {
            usort($all, static fn (string $a, string $b): int => strcmp(sha1('bs|'.$a), sha1('bs|'.$b)));
            $n = count($all);
            $from = ($d * 37) % $n;
            $rows = [];
            for ($i = 0; $i < min(40, $n); $i++) {
                $rows[] = $all[($from + $i) % $n];
            }
            $out[] = $rows;
        }

        return ['lists' => $out];
    },
    'sayings' => $lists,     // for the test
    'loose' => $loose,
];
