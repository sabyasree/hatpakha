<?php

/**
 * D494: শব্দ-শিকল (Word Chain), an endless run against the clock with a computer partner. The words are the checked
 * chain list (database/content/arcade/word-chain-bn.php, worked out from words-bn.php): nothing is made up here.
 * The browser gets the day's part of the list only, already closed: every letter a word of the day ends on starts
 * at least three more words of the day, so the chain can always go on.
 * The game itself: resources/js/arcade/games/shobdo-shikol.js.
 */
$index = static fn (): array => require database_path('content/arcade/word-chain-bn.php');

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here
    'since' => '2026-12-25',
    'how' => [
        'সঙ্গী একটা শব্দ বলবে। তার শেষ অক্ষর দিয়ে শুরু হয়, এমন একটা শব্দ নিচের শব্দগুলো থেকে বেছে নিন। যেমন "কলম"-এর পরে "মাছ", তার পরে "ছবি"।',
        'শেষ অক্ষর মানে শেষের মূল অক্ষরটা, কার বাদ দিয়ে: "নদী"-র শেষ অক্ষর দ, "পাখি"-র খ। আপনি শব্দ বাছলেই সঙ্গী আপনার শব্দের শেষ অক্ষর দিয়ে নতুন শব্দ বলবে; শেষে যুক্তাক্ষর থাকলে তার শেষ অক্ষরটা ধরা হয় ("বৃষ্টি"-র ট)।',
        'শব্দে যত অক্ষর, তত পয়েন্ট। পরপর পাঁচটা ঠিক হলে দ্বিগুণ, দশটা হলে তিন গুণ। তাই দুটো ঠিক শব্দ থাকলে লম্বাটা বাছুন।',
        'ঘড়িতে ৬০ সেকেন্ড। প্রতিটা ঠিক শব্দে ২ সেকেন্ড ফেরত পান; ভুল শব্দে ৫ সেকেন্ড যায় আর টানা-গোনা শূন্য হয়। সময় ফুরোলে খেলা শেষ।',
        'শিকল যত লম্বা হয়, খেলা তত কঠিন: ছ\'টা শব্দের পর চারটের বদলে ছ\'টা শব্দ থেকে বাছতে হয়, বারোটার পর কোন অক্ষর দিয়ে শুরু তা আর লিখে দেওয়া হয় না, আঠারোটার পর ভুল শব্দগুলো আরও ধোঁকা দেয়, তিরিশটার পর সময় ফেরত কমে ১ সেকেন্ড, পঞ্চাশটার পর আর ফেরত নেই।',
        '৬০ পয়েন্টে একটা তারা, ১৬০-এ দুটো, ৩২০-তে তিনটে।',
    ],
    'qa' => [
        ['শব্দগুলো কোথা থেকে আসে?', 'হাতপাখার নিজের যাচাই করা শব্দ-তালিকা থেকে: দু\'হাজারের বেশি রোজকার চেনা বাংলা শব্দ। জায়গার নাম, মানুষের নাম বা বানানো শব্দ নেই। যে শব্দের শেষ অক্ষর দিয়ে তালিকার কোনো শব্দ শুরু হয় না (যেমন ং বা ৎ দিয়ে শেষ), সেগুলো এই খেলায় রাখা হয়নি।'],
        ['একই শব্দ কি এক খেলায় দু\'বার আসে?', 'না। এক দফায় একটা শব্দ একবারই শিকলে বসে। আগের দফাগুলোয় দেখা শব্দও পরে আসে, আর রোজ শব্দের ঝুলি বদলে যায়।'],
        ['সঙ্গী কে?', 'কম্পিউটার। সে সবসময় নিয়ম মেনে তালিকার শব্দই বলে, আর তার শব্দের শেষে কখনও যুক্তাক্ষর থাকে না, যাতে কোন অক্ষর দিয়ে শুরু করতে হবে তা নিয়ে ধন্দ না হয়।'],
    ],
    // a word has six letters at most and a streak triples it: 18 points a link, and a link takes about a second at the very least
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 6000, 'min_secs' => 5, 'per_sec' => 25, 'base' => 30],
    'ramp' => '৬টা শব্দের পর ছ\'টা থেকে বাছাই, ১২টার পর শুরুর অক্ষর লেখা থাকে না, ১৮টার পর ধোঁকার শব্দ, ৩০টার পর সময় ফেরত ১ সেকেন্ড, ৫০টার পর শূন্য।',
    'pool' => static fn (string $level): int => count($index()['words']),
    'pool_kind' => 'word',
    // the day's 520 words (a window that moves on every day), closed so that the chain never stops
    'data' => static function (string $day, string $level) use ($index): array {
        $words = $index()['words'];
        $all = array_keys($words);
        usort($all, static fn (string $a, string $b): int => strcmp(sha1('ss|'.$a), sha1('ss|'.$b)));
        $n = count($all);
        $from = (intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400) * 389) % $n;
        $take = [];
        for ($i = 0; $i < min(520, $n); $i++) {
            $w = $all[($from + $i) % $n];
            $take[$w] = $words[$w];
        }
        // a partner's word ends in a plain letter (no conjunct), so the letter to go on from is never in doubt
        $plain = static function (string $w): bool {
            $letters = \App\Support\WordGame::letters($w);

            return ! str_contains((string) end($letters), "\u{09CD}");
        };
        do {
            $starts = [];
            foreach ($take as $w => [$first]) {
                if ($plain($w)) {
                    $starts[$first] = ($starts[$first] ?? 0) + 1;
                }
            }
            $before = count($take);
            $take = array_filter($take, static fn (array $x): bool => ($starts[$x[1]] ?? 0) >= 3);
        } while (count($take) < $before);
        $by = [];
        foreach ($take as $w => [$first, $last]) {
            $by[$first][] = $w.'|'.$last.($plain($w) ? '' : '|x');
        }
        ksort($by);

        return ['by' => $by];
    },
];
