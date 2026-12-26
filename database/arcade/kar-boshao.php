<?php

/**
 * D494: কার বসাও (Add the Signs), an endless game: a real word with one vowel sign (কার) taken off; choose the অক্ষর
 * with the right sign. Words: database/content/arcade/words-bn.php only.
 *
 * The danger in this game is a second right answer (ক_ল is কাল, কোল, কুল and কিল). So every choice offered beside the
 * right one is checked here, on the server, and a sign is offered as a wrong choice only when
 *   - the word it would make is in none of the site's word lists (Akshorjal::dictionary(), words-bn, the right
 *     spellings of the বানান যাচাই lists), and
 *   - it is not one of the pairs in which Bengali often has two accepted forms (ি/ী, ু/ূ, া/ে as in বিকাল/বিকেল,
 *     া/ো, ি/ে as in ভিতর/ভেতর, ু/ো, ে/ৈ, ো/ৌ): those are never set against each other,
 *   - unless that very spelling is listed as a known mistake in the checked বানান যাচাই list (then it is a fair choice).
 * Two-অক্ষর words are left out (too many of them change into another word with one sign).
 * The browser gets a day's slice of 120 words a level. The game itself: resources/js/arcade/games/kar-boshao.js.
 */
$kars = ['া', 'ি', 'ী', 'ু', 'ূ', 'ৃ', 'ে', 'ৈ', 'ো', 'ৌ'];
$twins = [['ি', 'ী'], ['ু', 'ূ'], ['া', 'ে'], ['া', 'ো'], ['ি', 'ে'], ['ু', 'ো'], ['ে', 'ৈ'], ['ো', 'ৌ']];
$common = ['া' => 0, 'ি' => 1, 'ে' => 2, 'ু' => 3, 'ো' => 4, 'ী' => 5, 'ূ' => 6, 'ৈ' => 7, 'ৌ' => 8, 'ৃ' => 9];
$letters = fn (string $w): array => \App\Support\WordGame::letters($w);

/** every word of a level that has a sign to take off: [word, [[which অক্ষর, the wrong signs that may be offered], …]] */
$rows = function (string $level) use ($kars, $twins, $common, $letters): array {
    static $made = [];
    if (isset($made[$level])) {
        return $made[$level];
    }
    $nfc = fn (string $s): string => \Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s;
    $all = require database_path('content/arcade/words-bn.php');
    $real = array_fill_keys(array_keys(\App\Support\Akshorjal::dictionary('2026-12-25')), true);
    foreach ($all as $list) {
        foreach ($list as $r) {
            $real[$nfc($r[0])] = true;
        }
    }
    $known = [];       // spellings the checked list calls mistakes
    foreach (require database_path('content/arcade/misspellings-bn.php') as $list) {
        foreach ($list as [$right, $wrong]) {
            $real[$nfc($right)] = true;
            foreach ($wrong as $w) {
                $known[$nfc($w)] = true;
            }
        }
    }
    $twin = fn (string $a, string $b): bool => in_array([$a, $b], $twins, true) || in_array([$b, $a], $twins, true);
    $out = [];
    foreach ($all[$level] ?? [] as [$word, $n]) {
        $word = $nfc($word);
        $tiles = $letters($word);
        if ($n < 3 || count($tiles) !== $n) {
            continue;
        }
        $spots = [];
        foreach ($tiles as $at => $c) {
            if (preg_match_all('/[\x{09BE}-\x{09CC}]/u', $c, $m) !== 1 || ! in_array($m[0][0], $kars, true)) {
                continue;
            }
            $has = $m[0][0];
            $wrong = [];
            foreach ($kars as $k) {
                if ($k === $has) {
                    continue;
                }
                $made2 = $tiles;
                $made2[$at] = str_replace($has, $k, $c);
                $spelt = implode('', $made2);
                if (isset($real[$spelt])) {
                    continue;                                   // a real word: a second right answer, never offered
                }
                if ($twin($has, $k) && ! isset($known[$spelt])) {
                    continue;                                   // may be an accepted second form
                }
                $wrong[] = $k;
            }
            usort($wrong, fn ($a, $b) => $common[$a] <=> $common[$b]);
            if (count($wrong) >= 4) {
                $spots[] = [$at, implode('', $wrong)];
            }
        }
        // two signs off at once (the hard level): no pair of wrong choices may spell a real word together either
        foreach ($spots as $i => [$at1, $w1]) {
            foreach ($spots as $j => [$at2, $w2]) {
                if ($j <= $i) {
                    continue;
                }
                foreach (mb_str_split($w1) as $k1) {
                    foreach (mb_str_split($w2) as $k2) {
                        $both = $tiles;
                        $both[$at1] = preg_replace('/[\x{09BE}-\x{09CC}]/u', $k1, $tiles[$at1]);
                        $both[$at2] = preg_replace('/[\x{09BE}-\x{09CC}]/u', $k2, $tiles[$at2]);
                        if (isset($real[implode('', $both)])) {
                            $spots[$j][1] = str_replace($k2, '', $spots[$j][1]);
                        }
                    }
                }
            }
        }
        $spots = array_values(array_filter($spots, fn ($sp) => mb_strlen($sp[1]) >= 4));
        if ($spots) {
            $out[] = [$word, $spots];
        }
    }
    usort($out, fn ($a, $b) => strcmp($a[0], $b[0]));

    return $made[$level] = $out;
};
$slice = 120;

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'একটা চেনা শব্দের একটা অক্ষর থেকে কার (া ি ী ু ূ ৃ ে ৈ ো ৌ) খুলে নেওয়া হয়েছে। নিচের অক্ষরগুলোর মধ্যে ঠিক কার-ওয়ালাটায় টোকা দিন, শব্দটা পুরো হবে।',
        'প্রতিটা শব্দের জন্য সময় বাঁধা: প্রথম পাঁচটায় ৯ সেকেন্ড করে, তারপর প্রতি পাঁচটা শব্দে ১ সেকেন্ড কমে, ৪ সেকেন্ড পর্যন্ত।',
        'ঠিক হলে ১০ পয়েন্ট, সঙ্গে যত সেকেন্ড বাকি ছিল তত বাড়তি। তিনটে সুযোগ: ভুল করলে বা সময় ফুরোলে একটা যায়, ঠিক উত্তরটা দেখিয়ে পরের শব্দ আসে।',
        'এগারো নম্বর শব্দ থেকে বাছাইয়ের অক্ষর একটা বাড়ে। পরপর দশটা ঠিক হলে হারানো একটা সুযোগ ফেরত আসে।',
        '১০টা শব্দে একটা তারা, ২২টায় দুটো, ৩৬টায় তিনটে।',
    ],
    'levels' => [
        'sohoj' => 'তিন অক্ষরের রোজকার শব্দ, যুক্তাক্ষর ছাড়া; তিনটে অক্ষরের মধ্যে বাছাই।',
        'majhari' => 'চার অক্ষরের শব্দ বা যুক্তাক্ষর-সহ শব্দ; চারটে অক্ষরের মধ্যে বাছাই।',
        'kothin' => 'বইয়ের ভাষার লম্বা শব্দ, আর একটা শব্দে দুটো কার খোলা থাকে (যেখানে হয়): দুটোই বসাতে হবে, সময় তখন দেড় গুণ। চারটে অক্ষরের মধ্যে বাছাই।',
    ],
    'qa' => [
        ['অন্য কার বসালেও তো একটা ঠিক শব্দ হতে পারে?', 'সেটা যাতে না হয়, তাই প্রতিটা ভুল বাছাই আগে মিলিয়ে নেওয়া হয়: যে কার বসালে হাতপাখার শব্দ-তালিকার অন্য কোনো শব্দ হয়ে যায়, সেটা বাছাইয়ে রাখাই হয় না। যে জোড়াগুলোয় বাংলায় দু\'রকম বানানই চলে (বিকাল-বিকেল, ভিতর-ভেতর), সেগুলোও মুখোমুখি রাখা হয় না। তবু কোনো বাছাই আপনার ঠিক মনে হলে আমাদের জানান।'],
        ['"কার" কী?', 'স্বরবর্ণ ব্যঞ্জনের গায়ে বসলে যে চিহ্ন হয়: আ-কার (া), ই-কার (ি), ঈ-কার (ী), উ-কার (ু), ঊ-কার (ূ), ঋ-কার (ৃ), এ-কার (ে), ঐ-কার (ৈ), ও-কার (ো), ঔ-কার (ৌ)।'],
        ['একই শব্দ কি বারবার আসে?', 'না। রোজ প্রতি স্তরে ১২০টা শব্দ থাকে, সেগুলো শেষ না হলে কোনো শব্দ ফেরে না; পরদিন অন্য শব্দ আসে।'],
    ],
    // a word gives at most 10 + 9 seconds left, a two-sign word twice that; about one word in two seconds at the very best
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 20000, 'min_secs' => 5, 'per_sec' => 30, 'base' => 60],
    'pool' => fn (string $level) => count($rows($level)),
    'pool_kind' => 'word',
    'data' => function (string $day, string $level) use ($rows, $slice) {
        $list = (new \App\Arcade\Rand(crc32('kar-boshao|'.$level)))->shuffle($rows($level));
        $from = max(0, (int) floor((strtotime($day) - strtotime('2026-12-25')) / 86400)) * $slice;
        $out = [];
        for ($i = 0; $i < min($slice, count($list)); $i++) {
            $out[] = $list[($from + $i) % count($list)];
        }

        return ['words' => $out];
    },
    'rows' => $rows,   // for the test
];
