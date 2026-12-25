<?php

/**
 * D494: চার-ঘর (Four Rooms): sixteen words, four hidden groups of four; find which four live in one room.
 * The rooms and their words are read below from checked lists only (the kinds named in
 * database/content/arcade/odd-one-out.php, school-book synonyms from synonyms-bn.php), with a hand-kept note of which
 * kinds must never share a board. A board is made from a seed and then CHECKED before it is kept:
 *   - no two of its rooms clash (a word of one could honestly be put in the other);
 *   - none of its sixteen words is a member of another of its rooms, even a member that is not shown;
 *   - sixteen different words.
 * So every board has exactly one way to fill the four rooms. The day's board goes through ArcadeDeal::puzzle (the same
 * sixteen words do not come back within a year). The game itself: resources/js/arcade/games/char-ghor.js.
 */
/**
 * The rooms: key => ['name' => the room's name, 'tier' => 1|2|3, 'words' => [...], 'clash' => [keys]].
 * Nothing is new here. The words are read from two checked lists:
 *   - odd-one-out.php (Bengali): its reason lines name the kind each word belongs to ("বাকি তিনটি ফল; বিমান যানবাহন।"),
 *     so the kinds and their members are gathered from there (a correction made there reaches this game);
 *   - synonyms-bn.php: for a few head words, the school-book synonyms named below, kept only if that file has the pair.
 * What IS decided here, by hand, is which kinds may stand on one board:
 *   tier 1 = plain kinds far from each other (সহজ); tier 2 = kinds one has to know (মাঝারি); tier 3 = synonym rooms
 *   and the two kinds of instrument (কঠিন);
 *   'clash' = kinds that must never share a board, because a word of one could honestly be put in the other
 *   (আম is a fruit and a tree; হুগলি a district and a river; শনি a planet and, as শনিবার, a day; অশ্ব is a পশু; কমল is a ফুল).
 * Words longer than five অক্ষর or of two words are left out (they do not fit a tile).
 */
$build = static function (): array {
    // key => [name on the room, tier, the kind's name in odd-one-out's reason lines, keys it must not share a board with]
    $kinds = [
        'jan' => ['যানবাহন', 1, 'যানবাহন', []],
        'phol' => ['ফল', 1, 'ফল', ['sobji', 'gachh']],
        'phul' => ['ফুল', 1, 'ফুল', ['gachh']],
        'asbab' => ['আসবাব', 1, 'আসবাব', []],
        'basan' => ['রান্নাঘরের বাসন', 1, 'বাসন', ['jontro']],
        'pakhi' => ['পাখি', 1, 'পাখি', []],
        'poshu' => ['পশু', 1, 'পশু', ['jolchor']],
        'poshak' => ['পোশাক', 1, 'পোশাক', ['gachh']],
        'machh' => ['মাছ', 1, 'মাছ', []],
        'attiyo' => ['আত্মীয়', 1, 'আত্মীয়', []],
        'rong' => ['রং', 1, 'রং', []],
        'ongo' => ['শরীরের অঙ্গ', 1, 'শরীরের অঙ্গ', []],
        'sobji' => ['সবজি', 1, 'সবজি', ['phol', 'dal']],
        'mishti' => ['মিষ্টি', 1, 'মিষ্টি', []],
        'poka' => ['পোকা', 1, 'পোকা', []],
        'pesha' => ['পেশা', 1, 'পেশা', []],
        'badyo' => ['বাদ্যযন্ত্র', 1, 'বাদ্যযন্ত্র', ['tar', 'tal']],
        'jontro' => ['কাজের যন্ত্র', 2, 'কাজের যন্ত্র', ['basan']],
        'bar' => ['সপ্তাহের বার', 2, 'সপ্তাহের বার', ['groho']],
        'bmash' => ['বাংলা মাস', 2, 'বাংলা মাস', []],
        'emash' => ['ইংরেজি মাস', 2, 'ইংরেজি মাস', []],
        'ritu' => ['ঋতু', 2, 'ঋতু', []],
        'groho' => ['গ্রহ', 2, 'গ্রহ', ['bar']],
        'desh' => ['দেশ', 2, 'দেশ', []],
        'rajyo' => ['ভারতের রাজ্য', 2, 'ভারতের রাজ্য', []],
        'jela' => ['পশ্চিমবঙ্গের জেলা', 2, 'পশ্চিমবঙ্গের জেলা', ['nodi']],
        'nodi' => ['নদী', 2, 'নদী', ['jela']],
        'goyna' => ['গয়না', 2, 'গয়না', []],
        'dhatu' => ['ধাতু', 2, 'ধাতু', []],
        'gachh' => ['বড় গাছ', 2, 'বড় গাছ', ['phol', 'phul', 'poshak', 'moshla']],
        'moshla' => ['মশলা', 2, 'মশলা', ['gachh']],
        'dal' => ['ডাল', 2, 'ডাল', ['sobji', 'nonta']],
        'nonta' => ['নোনতা খাবার', 2, 'নোনতা খাবার', ['dal']],
        'jolchor' => ['জলে থাকে, তবে মাছ নয়', 3, 'জলে থাকে, তবে মাছ নয়', ['poshu']],
        'tar' => ['তারের বাদ্যযন্ত্র', 3, 'তারের বাদ্যযন্ত্র', ['badyo']],
        'tal' => ['চামড়ায় ছাওয়া তালবাদ্য', 3, 'চামড়ায় ছাওয়া তালবাদ্য', ['badyo']],
    ];
    // head word => [the synonyms a room may show (kept only if synonyms-bn.php has the pair), keys it must not share a board with]
    $same = [
        'সূর্য' => [['রবি', 'তপন', 'ভানু', 'দিবাকর', 'ভাস্কর', 'আদিত্য', 'দিনমণি', 'প্রভাকর', 'দিনকর'], ['groho', 'bar']],
        'চাঁদ' => [['চন্দ্র', 'শশী', 'শশধর', 'শশাঙ্ক', 'বিধু', 'ইন্দু', 'সুধাকর', 'নিশাকর', 'হিমাংশু', 'সুধাংশু'], ['groho']],
        'পৃথিবী' => [['ধরা', 'ধরণী', 'ধরিত্রী', 'বসুন্ধরা', 'বসুমতী', 'মেদিনী', 'অবনী'], ['groho', 'desh']],
        'জল' => [['বারি', 'নীর', 'সলিল', 'অম্বু', 'উদক'], []],
        'আগুন' => [['অগ্নি', 'অনল', 'পাবক', 'বহ্নি', 'হুতাশন'], []],
        'বাতাস' => [['বায়ু', 'পবন', 'সমীর', 'সমীরণ', 'অনিল'], []],
        'সমুদ্র' => [['জলধি', 'অর্ণব', 'পারাবার', 'রত্নাকর', 'বারিধি'], ['nodi', '=মেঘ']],   // জলধর is a cloud, and in some books the sea
        'পর্বত' => [['গিরি', 'শৈল', 'অচল', 'ভূধর', 'অদ্রি'], []],
        'আকাশ' => [['অম্বর', 'নভ', 'ব্যোম', 'অন্তরীক্ষ'], ['poshak']],
        'মেঘ' => [['জলদ', 'জলধর', 'বারিদ', 'নীরদ', 'অম্বুদ'], ['=সমুদ্র']],
        'হাতি' => [['হস্তী', 'গজ', 'করী', 'মাতঙ্গ', 'কুঞ্জর'], ['poshu', '=সাপ']],
        'ঘোড়া' => [['অশ্ব', 'ঘোটক', 'তুরগ', 'তুরঙ্গ'], ['poshu']],
        'সাপ' => [['সর্প', 'অহি', 'ভুজঙ্গ', 'নাগ', 'ফণী'], ['poshu', 'jolchor', '=হাতি']],
        'পদ্ম' => [['কমল', 'পঙ্কজ', 'শতদল', 'উৎপল', 'অরবিন্দ', 'সরোজ'], ['phul']],
        'সোনা' => [['স্বর্ণ', 'কনক', 'কাঞ্চন', 'সুবর্ণ'], ['dhatu', 'goyna', 'rong']],
        'ঘর' => [['গৃহ', 'আলয়', 'নিবাস', 'ভবন', 'আবাস'], ['asbab', 'jan']],   // বাস is a bus and a dwelling
        'ইচ্ছা' => [['বাসনা', 'কামনা', 'অভিলাষ', 'আকাঙ্ক্ষা'], []],
        'আনন্দ' => [['হর্ষ', 'আহ্লাদ', 'পুলক', 'উল্লাস'], []],
        'দুঃখ' => [['বেদনা', 'যন্ত্রণা', 'ক্লেশ', 'যাতনা'], []],
        'ভয়' => [['ভীতি', 'শঙ্কা', 'ত্রাস', 'আতঙ্ক'], []],
        'অহংকার' => [['গর্ব', 'দম্ভ', 'দর্প', 'অহমিকা'], []],
        'খ্যাতি' => [['যশ', 'সুনাম', 'কীর্তি', 'প্রসিদ্ধি'], []],
    ];

    $nfc = static fn (string $s): string => \Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s;
    $letter = '[\x{0995}-\x{09B9}\x{09CE}\x{09DC}-\x{09DF}]\x{09BC}?';
    $count = static fn (string $w): int => (int) preg_match_all('/'.$letter.'(?:\x{09CD}'.$letter.')*[\x{09BE}-\x{09CC}\x{09D7}]*[\x{0981}-\x{0983}]*|[\x{0985}-\x{0994}][\x{0981}-\x{0983}]*|\X/u', $w);
    $fits = static fn (string $w): bool => ! str_contains($w, ' ') && $count($w) <= 5;

    // the kinds, as odd-one-out.php names them
    $byKind = [];
    foreach ((require database_path('content/arcade/odd-one-out.php'))['bn'] as $rows) {
        foreach ($rows as [$items, $odd, $why]) {
            if (! preg_match('/^বাকি তিন(?:টি|টে)? ?(.+?); (\S+) (.+?)।$/u', $nfc($why), $m)) {
                continue;
            }
            foreach ($items as $i => $w) {
                $byKind[$i === $odd ? $m[3] : $m[1]][$nfc($w)] = true;
            }
        }
    }
    $rooms = [];
    foreach ($kinds as $key => [$name, $tier, $kind, $clash]) {
        $words = array_values(array_filter(array_keys($byKind[$nfc($kind)] ?? []), $fits));
        sort($words);
        if (count($words) >= 4) {
            $rooms[$key] = ['name' => $name, 'tier' => $tier, 'words' => $words, 'clash' => $clash];
        }
    }
    // the synonym rooms
    $pairs = [];
    foreach (require database_path('content/arcade/synonyms-bn.php') as $rows) {
        foreach ($rows as [$head, $other]) {
            $pairs[$nfc($head)][$nfc($other)] = true;
        }
    }
    foreach ($same as $head => [$list, $clash]) {
        $head = $nfc($head);
        $words = array_values(array_filter(array_map($nfc, $list), fn ($w) => isset($pairs[$head][$w]) && $fits($w)));
        if (count($words) >= 4) {
            $rooms['='.$head] = ['name' => '"'.$head.'" শব্দের সমার্থক', 'tier' => 3, 'words' => $words, 'clash' => $clash];
        }
    }

    return $rooms;
};
$rooms = function () use ($build): array {
    static $rooms = null;

    return $rooms ??= $build();
};
/** which tiers a level's four rooms come from, in order */
$plan = [
    'sohoj' => [[1], [1], [1], [1]],
    'majhari' => [[2], [2], [1, 2], [1, 2]],
    'kothin' => [['='], ['='], ['='], [2, 3]],
];
/*
 * D496, after the play-test ("hard is not hard: the note promises words that pull the wrong way and I met none").
 * On the hard level the first two rooms are a pair of synonym rooms whose words LOOK alike but mean different things:
 * বারি is water and বারিদ a cloud, দিবাকর the sun and নিশাকর the moon, ভূধর a mountain and জলধর a cloud. Each word is
 * still a member of one room only (the same checked lists, the same check), so the board keeps its one answer; the
 * look-alike words are shown first. Rooms that could honestly share a word are not paired (they clash, above).
 * [room, room, look-alikes of the first, look-alikes of the second]
 */
$kin = [
    ['=জল', '=মেঘ', ['বারি', 'নীর', 'অম্বু'], ['বারিদ', 'নীরদ', 'অম্বুদ', 'জলদ']],
    ['=সূর্য', '=চাঁদ', ['দিবাকর', 'প্রভাকর', 'দিনকর', 'ভাস্কর'], ['সুধাকর', 'নিশাকর', 'শশধর']],
    ['=জল', '=আকাশ', ['অম্বু', 'নীর'], ['অম্বর', 'নভ']],
    ['=মেঘ', '=আকাশ', ['অম্বুদ', 'নীরদ'], ['অম্বর', 'নভ']],
    ['=মেঘ', '=পর্বত', ['জলধর', 'জলদ'], ['ভূধর', 'অচল']],
    ['=চাঁদ', '=পর্বত', ['শশধর', 'শশী'], ['ভূধর', 'গিরি']],
    ['=সমুদ্র', '=জল', ['বারিধি', 'জলধি'], ['বারি', 'সলিল']],
    ['=সমুদ্র', '=সূর্য', ['রত্নাকর', 'পারাবার'], ['দিবাকর', 'প্রভাকর', 'দিনকর']],
    ['=সমুদ্র', '=চাঁদ', ['রত্নাকর', 'জলধি'], ['সুধাকর', 'নিশাকর']],
    ['=ঘোড়া', '=সাপ', ['তুরঙ্গ', 'তুরগ'], ['ভুজঙ্গ', 'নাগ']],
    ['=হাতি', '=ঘোড়া', ['মাতঙ্গ', 'গজ'], ['তুরঙ্গ', 'তুরগ']],
    ['=আগুন', '=বাতাস', ['অনল', 'পাবক'], ['অনিল', 'পবন']],
];
/** true when these rooms and words make a board with one answer only */
$sound = function (array $keys, array $shown) use ($rooms): bool {
    $all = $rooms();
    $words = array_merge(...array_values($shown));
    if (count($keys) !== 4 || count(array_unique($keys)) !== 4 || count($words) !== 16 || count(array_unique($words)) !== 16) {
        return false;
    }
    foreach ($keys as $a) {
        if (! isset($all[$a], $shown[$a]) || count($shown[$a]) !== 4 || array_diff($shown[$a], $all[$a]['words'])) {
            return false;
        }
        foreach ($keys as $b) {
            if ($a === $b) {
                continue;
            }
            if (in_array($b, $all[$a]['clash'], true) || in_array($a, $all[$b]['clash'], true) || array_intersect($shown[$b], $all[$a]['words'])) {
                return false;
            }
        }
    }

    return true;
};
/** a board from a seed: [the puzzle, its signature] */
$make = function (int $seed, string $level, bool $packed = false) use ($rooms, $plan, $sound, $kin): array {
    $all = $rooms();
    $of = function (array $tiers) use ($all): array {
        return array_keys(array_filter($all, fn ($r, $k) => in_array('=', $tiers, true) ? str_starts_with((string) $k, '=') : (in_array($r['tier'], $tiers, true) && ! str_starts_with((string) $k, '=')), ARRAY_FILTER_USE_BOTH));
    };
    for ($try = 0; $try < 200; $try++) {
        $r = new \App\Arcade\Rand(($seed + $try * 15485863) % 2147483647);
        $keys = [];
        $first = [];      // room => the look-alike words it shows first
        if ($level === 'kothin') {
            [$a, $b, $la, $lb] = $r->pick($kin);
            $first = [$a => array_values(array_intersect($la, $all[$a]['words'] ?? [])), $b => array_values(array_intersect($lb, $all[$b]['words'] ?? []))];
            if (count($first[$a]) < 2 || count($first[$b]) < 2) {
                continue;
            }
            $keys = [$a, $b];
        }
        foreach (array_slice($plan[$level], count($keys)) as $tiers) {
            $from = array_values(array_diff($of($tiers), $keys));
            $keys[] = $r->pick($from);
        }
        $shown = [];
        foreach ($keys as $k) {
            $lure = array_slice($r->shuffle($first[$k] ?? []), 0, 3);
            $shown[$k] = array_slice(array_merge($lure, $r->shuffle(array_values(array_diff($all[$k]['words'], $lure)))), 0, 4);
        }
        if (! $sound($keys, $shown)) {
            continue;
        }
        $list = array_map(fn ($k) => [$all[$k]['name'], $shown[$k]], $r->shuffle($keys));
        $words = array_merge(...array_column($list, 1));
        sort($words);
        $puzzle = $packed
            ? ['pack' => base64_encode(json_encode($list, JSON_UNESCAPED_UNICODE)), 'named' => $level === 'sohoj']
            : ['rooms' => $list, 'named' => $level === 'sohoj'];

        return [$puzzle, implode(' ', $words), $keys, $shown];
    }

    return [null, '', [], []];
};

return [
    'ready' => true,
    'fun' => null,
    'since' => '2026-12-25',
    'how' => [
        'ষোলোটা শব্দের মধ্যে চারটে করে শব্দ এক ঘরের: যেমন চারটে ফল, চারটে নদী, বা একই মানের চারটে শব্দ। কোন চারটে এক ঘরের, খুঁজে বার করুন।',
        'চারটে শব্দে টোকা দিয়ে বাছুন, তারপর "ঘরে তুলুন"। ঠিক হলে শব্দগুলো নিজের ঘরে উঠে যাবে আর ঘরের নাম দেখা যাবে।',
        'ভুল হলে ৮ পয়েন্ট কাটে। চারটের মধ্যে তিনটে ঠিক থাকলে খেলাই সেটা বলে দেয়। মাঝারি আর কঠিন স্তরে "একটা ঘরের নাম দেখান" টিপলে ১০ পয়েন্টের বদলে একটা ঘরের নাম জানা যায়।',
        '১০০ পয়েন্ট নিয়ে শুরু। চারটে ঘরই ভরলে একটা তারা; দুটোর বেশি ভুল না করে, নাম না দেখে ভরলে দুটো; একটাও ভুল না হলে তিনটে।',
        'একেবারে আটকে গেলে "উত্তর দেখান": তখন যে ক\'টা ঘর নিজে ভরেছেন, তার জন্য ১৫ করে পয়েন্ট। রোজকার ছকের পরে "পথ"-এ প্রতি স্তরে আরও ষাটটা ছক আছে।',
    ],
    'levels' => [
        'sohoj' => 'চারটে ঘরের নাম শুরু থেকেই লেখা থাকে (যেমন ফল, পাখি, পোশাক, আসবাব); ঘরগুলো একেবারে আলাদা ধরনের।',
        'majhari' => 'ঘরের নাম লুকোনো; জানার জিনিসও আসে: মাস, ঋতু, গ্রহ, নদী, রাজ্য, জেলা, মশলা, ধাতু।',
        'kothin' => 'ঘরের নাম লুকোনো; তিনটে ঘর সমার্থক শব্দের (যেমন সূর্যের চারটে নাম), একটা জানার জিনিসের। দুটো ঘরের শব্দ দেখতে কাছাকাছি, মানে আলাদা (দিবাকর সূর্য, নিশাকর চাঁদ): চেহারা ভুল পথে টানে।',
    ],
    'qa' => [
        ['একটা শব্দ কি দুটো ঘরে বসতে পারে?', 'না। ছক বানানোর পর কম্পিউটার মিলিয়ে দেখে: ষোলোটা শব্দের কোনোটা অন্য কোনো ঘরের শব্দ-তালিকায় আছে কি না। তা ছাড়া যে ধরনগুলো গুলিয়ে যেতে পারে (ফল আর বড় গাছ, জেলা আর নদী, গ্রহ আর বার), সেগুলো এক ছকে রাখাই হয় না। তাই প্রতিটা ছকের উত্তর একটাই।'],
        ['শব্দ আর ঘরগুলো কোথা থেকে আসে?', 'হাতপাখার নিজের মিলিয়ে দেখা তালিকা থেকে: চেনা জিনিসের ধরন (ফল, মাছ, বাদ্যযন্ত্র, জেলা…) আর স্কুলের ব্যাকরণ বইয়ের সমার্থক শব্দ। কিছুই বানানো নয়।'],
        ['সবাই কি একই ছক পান?', 'হ্যাঁ। প্রতি স্তরে রোজ একটা ছক, সবার জন্য একই; নতুন ছক আসে রাত বারোটায় (ভারতের সময়)। একই ষোলোটা শব্দের ছক এক বছরের মধ্যে ফেরে না।'],
    ],
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 6],
    'pool' => 'generated',
    'stages' => fn (string $level) => array_map(fn (int $n) => $make(crc32('char-ghor-path|'.$level.'|'.$n) % 2147483647, $level)[0], range(1, 60)),
    'data' => fn (string $day, string $level) => \App\Support\ArcadeDeal::puzzle('char-ghor', $level, $day, fn (int $seed) => array_slice($make($seed, $level, true), 0, 2)),
    'make' => $make,     // for the test
    'sound' => $sound,
    'kin' => $kin,
    'rooms' => $rooms,
];
