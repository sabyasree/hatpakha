<?php

/**
 * D494: শব্দের দৌড় (Jumble Rush), an endless word game: the অক্ষর of a real word lie mixed up; put them in order before
 * the clock runs out. Words: database/content/arcade/words-bn.php only (checked lists). The browser gets a day's
 * slice of 150 words a level, never the whole list; the slice moves on every day, so the list goes round before a
 * word comes back. The game itself: resources/js/arcade/games/elomelo.js.
 *
 * Each row sent: [word, a spare অক্ষর that makes no other word with it, other real words the same অক্ষর spell].
 * The last two are worked out here against the site's whole word list (Akshorjal::dictionary() and words-bn), so
 * a second right answer is accepted and the spare অক্ষর never opens one.
 */
$letters = fn (string $w): array => \App\Support\WordGame::letters($w);
$words = function (string $level): array {
    $all = require database_path('content/arcade/words-bn.php');
    $out = [];
    foreach ($all[$level] ?? [] as [$word, $n]) {
        if ($level !== 'sohoj' || $n === 3) {   // সহজ: three অক্ষর (two would be no puzzle)
            $out[] = \Normalizer::normalize($word, \Normalizer::FORM_C);
        }
    }
    sort($out);

    return $out;
};
$slice = 150;

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'একটা চেনা শব্দের অক্ষরগুলো এলোমেলো হয়ে আছে। অক্ষরে টোকা দিয়ে ঠিক ক্রমে সাজান; শেষ অক্ষরটা বসালেই মিলিয়ে দেখা হয়।',
        'ঘড়িতে ৬০ সেকেন্ড। প্রতিটা ঠিক শব্দে সময় বাড়ে: প্রথম পাঁচটায় ৩ সেকেন্ড করে, তারপর ২, পনেরোটার পর ১।',
        'প্রতি অক্ষরে ১০ পয়েন্ট। পরপর ঠিক হলে বাড়তি ৫, ১০, ১৫… (২৫ পর্যন্ত)। ছ\'নম্বর শব্দ থেকে প্রতি পাঁচটায় একটা সোনালি শব্দ: দ্বিগুণ পয়েন্ট।',
        'এগারো নম্বর শব্দ থেকে একটা বাড়তি অক্ষর মিশে থাকে, যেটা শব্দে লাগে না (বাড়তি ১০ পয়েন্ট)। একুশ নম্বর থেকে অক্ষরগুলো মাঝে মাঝে নিজেরাই জায়গা বদলায়।',
        'আটকে গেলে "ইশারা": পরের অক্ষরটা বসে যায়, ৫ সেকেন্ড কাটে। "বাদ দিন": শব্দটা দেখিয়ে পরেরটা আসে, ৩ সেকেন্ড কাটে।',
        '৫টা শব্দে একটা তারা, ১২টায় দুটো, ২০টায় তিনটে।',
    ],
    'levels' => [
        'sohoj' => 'তিন অক্ষরের রোজকার শব্দ, যুক্তাক্ষর ছাড়া (যেমন আকাশ, জানালা)।',
        'majhari' => 'চার অক্ষরের শব্দ, বা যুক্তাক্ষর-সহ তিন অক্ষরের।',
        'kothin' => 'চার থেকে ছয় অক্ষরের শব্দ, বইয়ের ভাষার; যুক্তাক্ষর অনেক বেশি।',
    ],
    'qa' => [
        ['একই অক্ষরে দুটো শব্দ হলে কোনটা ঠিক?', 'দুটোই। যেমন "কলম" আর "কমল": হাতপাখার শব্দ-তালিকায় থাকা যে কোনো শব্দ সাজালেই ঠিক ধরা হয়।'],
        ['"অক্ষর" কীভাবে ভাগ করা হয়েছে?', 'বাংলায় যেভাবে গোনা হয়: ব্যঞ্জনের সঙ্গে তার কার আর যুক্তাক্ষর মিলে একটা অক্ষর। "বৃষ্টি" শব্দে দুটো অক্ষর: বৃ আর ষ্টি। কার বা যুক্তাক্ষর কখনও ভেঙে দেওয়া হয় না।'],
        ['একই শব্দ কি বারবার আসে?', 'না। রোজ প্রতি স্তরে দেড়শোটা শব্দ থাকে, আর সেগুলো শেষ না হলে কোনো শব্দ ফেরে না। পরদিন অন্য দেড়শোটা আসে; পুরো তালিকা ঘুরে গেলে তবেই পুরোনো শব্দ ফেরে।'],
    ],
    // the best a word can give: six অক্ষর (60) + the run bonus (25) + a spare অক্ষর (10), doubled when golden = 190;
    // nobody sorts a word in under two seconds for long, so 60 a second is far above an honest run
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 30000, 'min_secs' => 5, 'per_sec' => 60, 'base' => 200],
    'pool' => fn (string $level) => count($words($level)),
    'pool_kind' => 'word',
    'slice' => $slice,
    'data' => function (string $day, string $level) use ($words, $letters, $slice) {
        $list = (new \App\Arcade\Rand(crc32('elomelo|'.$level)))->shuffle($words($level));
        $from = max(0, (int) floor((strtotime($day) - strtotime('2026-12-25')) / 86400)) * $slice;
        // every real word, by its অক্ষর in sorted order
        $key = function (array $tiles): string {
            sort($tiles);

            return implode("\u{200B}", $tiles);
        };
        $index = [];
        $every = array_keys(\App\Support\Akshorjal::dictionary($day));
        foreach (require database_path('content/arcade/words-bn.php') as $rows) {
            $every = array_merge($every, array_column($rows, 0));
        }
        foreach (array_unique($every) as $w) {
            $index[$key($letters($w))][] = $w;
        }
        $rows = [];
        for ($i = 0; $i < min($slice, count($list)); $i++) {
            $rows[] = $list[($from + $i) % count($list)];
        }
        $spares = array_values(array_unique(array_merge(...array_map($letters, $rows))));
        $out = [];
        foreach ($rows as $n => $word) {
            $tiles = $letters($word);
            $alts = array_values(array_diff($index[$key($tiles)] ?? [], [$word]));
            // a spare অক্ষর: not in the word, and no real word of this length can be made with it
            $spare = '';
            $r = new \App\Arcade\Rand(crc32($word));
            foreach ($r->shuffle($spares) as $c) {
                if (in_array($c, $tiles, true)) {
                    continue;
                }
                $opens = false;
                foreach (array_keys($tiles) as $drop) {
                    $with = $tiles;
                    $with[$drop] = $c;
                    $opens = $opens || isset($index[$key($with)]);
                }
                if (! $opens) {
                    $spare = $c;
                    break;
                }
            }
            $out[] = $alts ? [$word, $spare, $alts] : [$word, $spare];
        }

        return ['words' => $out];
    },
];
