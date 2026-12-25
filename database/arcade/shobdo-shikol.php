<?php

/**
 * D494: শব্দ-শিকল (Word Chain), an endless run against the clock with a computer partner. The words are the checked
 * chain list (database/content/arcade/word-chain-bn.php, worked out from words-bn.php): nothing is made up here.
 * The browser gets the day's part of the list only, already closed: every letter a word of the day ends on starts
 * at least three more words of the day, so the chain can always go on.
 * The game itself: resources/js/arcade/games/shobdo-shikol.js.
 */
$index = static fn (): array => require database_path('content/arcade/word-chain-bn.php');

/**
 * Words of words-bn.php that the chain index leaves out because nothing can follow them: word => [first letter, last
 * letter], where the last letter (ড়, য়, ঙ, ণ, ং, ৎ ...) begins no word of the index. Read the same way as the index.
 */
$ends = static function (array $names) use ($index): array {
    static $made = null;
    if ($made === null) {
        $letter = '[\x{0995}-\x{09B9}\x{09CE}\x{09DC}-\x{09DF}]\x{09BC}?';
        $split = '/'.$letter.'(?:\x{09CD}'.$letter.')*[\x{09BE}-\x{09CC}\x{09D7}]*[\x{0981}-\x{0983}]*|[\x{0985}-\x{0994}][\x{0981}-\x{0983}]*|\X/u';
        $base = '/[\x{0985}-\x{0994}\x{0995}-\x{09B9}\x{09CE}\x{09DC}-\x{09DF}]\x{09BC}?/u';
        $idx = $index();
        $starts = $idx['by_first'];
        $made = [];
        foreach (require database_path('content/arcade/words-bn.php') as $rows) {
            foreach ($rows as [$word]) {
                if (isset($idx['words'][$word]) || isset($names[$word]) || ! preg_match_all($split, $word, $m) || ! preg_match($base, $m[0][0], $first)) {
                    continue;
                }
                $tail = end($m[0]);
                // ং and ৎ close the word themselves; else the last consonant or vowel of the last অক্ষর, without its sign
                $last = preg_match('/[\x{0982}\x{0983}]$/u', $tail, $sign) ? $sign[0] : (preg_match_all($base, $tail, $e) ? end($e[0]) : '');
                // (a word that ends in a conjunct is left out: which letter it hands over would be in doubt)
                if ($last !== '' && ! str_contains($tail, "\u{09CD}") && ! isset($starts[$last]) && isset($starts[$first[0]])) {
                    $made[$word] = [$first[0], $last];
                }
            }
        }
    }

    return $made;
};

return [
    /*
     * D500: HELD BACK for this release (no 'ready' key: no page, no tile, no sitemap line). Two blind play-tests gave
     * it 3. The second found the trap idea drowned by tiles marked "আটকাবে!" and a small pool that repeats; under that
     * is a weaker fault no marking fixes: the player only picks from tiles, so there is no word knowledge to show, and
     * a "partner" with a bag of two words a letter is a rule made up to give the tiles a purpose. A third version of
     * the same idea would be a third weak version. To come back it needs free entry (type the word, checked against
     * accept-bn.php like পাখা-শব্দ) and a partner who plays from the whole list. The file and the script stay.
     */
    'held' => 'D500: scored 3 in two blind play-tests; picking tiles shows no word knowledge. Needs free entry and a real partner.',
    'fun' => null,   // PLAN 3 (9): the play-tester's mark lives in Arcade::FUN
    'since' => '2026-12-25',
    'how' => [
        'সঙ্গী একটা শব্দ বলবে। তার শেষ অক্ষর দিয়ে শুরু হয়, এমন একটা শব্দ নিচের টালি থেকে বেছে নিন। যেমন "কলম"-এর পরে "মাছ", তার পরে "ছবি"। শেষ অক্ষর মানে শেষের মূল অক্ষরটা, কার বাদ দিয়ে: "নদী"-র দ, "পাখি"-র খ, "বৃষ্টি"-র ট।',
        'আসল খেলা সঙ্গীকে আটকানো। প্রতিটা টালির নিচে লেখা থাকে, শব্দটা সঙ্গীকে কোন অক্ষর ধরিয়ে দেবে, আর সেই অক্ষরে এই শিকলে সঙ্গীর ঝুলিতে আর ক\'টা শব্দ আছে (ফোঁটা গুনুন)। ফোঁটা ফুরোনোর পরে সেই অক্ষর আর একবার ধরালেই সঙ্গী আটকে যায়।',
        'কিছু শব্দের শেষ অক্ষর দিয়ে কোনো শব্দই শুরু হয় না (ড়, য়, ঙ, ণ, ং, ৎ): যেমন "পাহাড়", "সময়"। এমন শব্দ পেলে সঙ্গী সঙ্গে সঙ্গে আটকায়।',
        'শব্দে যত অক্ষর, তত পয়েন্ট। সঙ্গী আটকালে বোনাস: প্রথম শিকলে ১৫, তারপর প্রতি শিকলে ৫ করে বেশি। তাই প্রতি চালে ভাবুন: লম্বা শব্দ নিয়ে এখনই পয়েন্ট, না ছোট শব্দে সঙ্গীর ঝুলি খালি করা।',
        'সঙ্গী আটকালে নতুন শিকল শুরু হয়, আর খেলা কঠিন হয়: প্রথম শিকলে সঙ্গীর ঝুলিতে অক্ষরপিছু দুটো শব্দ, দ্বিতীয়তে তিনটে, তারপর চারটে। দ্বিতীয় শিকল থেকে টালিতে বেমানান শব্দও থাকে (ভুল টিপলে ৫ সেকেন্ড যায়)। তৃতীয় শিকল থেকে ফোঁটা আর দেখানো হয় না, ছ\'টা টালি আসে: কোন অক্ষর ক\'বার ধরিয়েছেন মনে রাখতে হয়।',
        'ঘড়িতে ৬০ সেকেন্ড। প্রতিটা ঠিক শব্দে ২ সেকেন্ড ফেরত (তৃতীয় শিকল থেকে ১, পঞ্চম থেকে শূন্য), সঙ্গী আটকালে ৬ সেকেন্ড। সময় ফুরোলে খেলা শেষ।',
        '৪০ পয়েন্টে একটা তারা, ১১০-এ দুটো, ২২০-তে তিনটে।',
    ],
    'qa' => [
        ['শব্দগুলো কোথা থেকে আসে?', 'হাতপাখার নিজের যাচাই করা শব্দ-তালিকা থেকে: দু\'হাজারের বেশি রোজকার চেনা বাংলা শব্দ। জায়গার নাম, মানুষের নাম বা বানানো শব্দ নেই। রোজ তার একটা অংশ খেলায় আসে।'],
        ['সঙ্গীর ঝুলিতে এত কম শব্দ কেন?', 'ওটাই খেলা। সঙ্গী (কম্পিউটার) প্রতিটা শিকলে অক্ষরপিছু অল্প ক\'টা শব্দ নিয়ে নামে, আর টালির ফোঁটায় সেটা খোলাখুলি দেখানো থাকে। নতুন শিকলে তার ঝুলি আবার ভরে, আগের চেয়ে একটু বড় হয়ে।'],
        ['একই শব্দ কি এক খেলায় দু\'বার আসে?', 'না। এক দফায় একটা শব্দ একবারই শিকলে বসে। আগের দফাগুলোয় দেখা শব্দও পরে আসে, আর রোজ শব্দের ঝুলি বদলে যায়।'],
        ['সঙ্গীর শব্দের শেষে যুক্তাক্ষর থাকলে?', 'থাকে না। সঙ্গীর শব্দ সবসময় সাদা অক্ষরে শেষ হয়, যাতে কোন অক্ষর দিয়ে শুরু করতে হবে তা নিয়ে ধন্দ না হয়।'],
    ],
    // a word has six letters at most; a stuck partner adds 10 + 5 a chain; a link takes about a second at the very least
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 3000, 'min_secs' => 5, 'per_sec' => 12, 'base' => 40],
    'ramp' => 'সঙ্গী আটকালে নতুন শিকল: ঝুলি অক্ষরপিছু ২ → ৩ → ৪; দ্বিতীয় শিকল থেকে বেমানান টালি, তৃতীয় থেকে ফোঁটা লুকোনো আর ছ\'টা টালি; সময় ফেরত ২ → ১ → ০।',
    'pool' => static fn (string $level): int => count($index()['words']),
    'pool_kind' => 'word',
    // the day's 520 words (a window that moves on every day), closed so that the chain never stops
    'data' => static function (string $day, string $level) use ($index, $ends): array {
        $names = array_flip((require database_path('content/arcade/accept-bn.php'))['names']);      // words-bn holds a few place names
        $words = array_diff_key($index()['words'], $names);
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
        // the player's trump: words of the day's window that end in a letter no word begins with (they are not in the
        // chain index, which keeps only words the chain can go on from). At most four a letter.
        $dead = [];
        foreach ($ends($names) as $w => [$first, $last]) {
            if (isset($by[$first]) && count($dead[$first] ?? []) < 4 && (crc32($day.$w) % 3) === 0) {
                $dead[$first][] = $w.'|'.$last;
            }
        }
        ksort($dead);

        return ['by' => $by, 'dead' => $dead];
    },
];
