<?php

use App\Support\ArcadeDeal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * D494: আগে-পরে (Before or After). The day's round is made here from the checked list of dated events
 * (database/content/arcade/quiz-before-after.php: fact-checked 2026-12-25): six "which came first?" pairs and one
 * "put these four in order". Levels differ by how far apart the years are. No two events of a question share a year,
 * so every question has one answer. The game itself: resources/js/arcade/games/age-pore.js.
 *
 * After the play-test: a পথ of sixty stages a level (three kinds by turns), made in the browser from the event list,
 * which travels packed with the day's data; Hard's "put in order" question is as tight as its pairs (four events
 * inside 45 years); two stars from 72 points (five pairs and two placed is 74).
 */
$soft = ['জোব চার্নকের সুতানুটিতে কুঠি পাতা', 'বঙ্গভঙ্গ রদ'];
$make = function (string $day, string $level, int $seed) use ($soft): array {
    $all = require database_path('content/arcade/quiz-before-after.php');
    $n = count($all);
    [$min, $max] = ['sohoj' => [100, 9999], 'majhari' => [20, 99], 'kothin' => [2, 19]][$level];
    // the "put in order" question: neighbours at least this far apart, the four within this span
    [$sep, $span] = ['sohoj' => [60, 9999], 'majhari' => [12, 400], 'kothin' => [3, 45]][$level];
    // an event whose date is soft (a traditional year, or announced one year and in force the next) stays out of Hard
    $bar = $level === 'kothin' ? array_flip($soft) : [];
    // an event rests: the rounds of the last two weeks are read from the ledger (their event numbers are the signature
    // ArcadeDeal::puzzle keeps), and the events asked longest ago, or never, come first. Past days never change, so a
    // day's round is the same whenever it is made again.
    $last = [];
    try {
        $rows = DB::table('arcade_used')->where(['game' => 'age-pore', 'level' => $level, 'kind' => 'puzzle'])
            ->where('day', '<', $day)->where('day', '>=', Carbon::parse($day)->subDays(14)->toDateString())->orderBy('day')->get(['day', 'item']);
        foreach ($rows as $r) {
            foreach (explode(',', (string) preg_replace('/^seed:\d+\|/', '', (string) $r->item)) as $id) {
                if (ctype_digit($id) && (int) $id < $n) {
                    $last[(int) $id] = substr((string) $r->day, 0, 10);
                }
            }
        }
    } catch (Throwable) {
        // no ledger yet: every event is as fresh as any other
    }
    $order = range(0, $n - 1);
    usort($order, fn (int $a, int $b) => [$last[$a] ?? '', sha1("age-pore|$level|$seed|$a")] <=> [$last[$b] ?? '', sha1("age-pore|$level|$seed|$b")]);
    $used = [];
    $next = function (callable $fits) use (&$used, $order, $all, $bar): ?int {
        foreach ($order as $id) {
            if (! isset($used[$id]) && ! isset($bar[$all[$id][0]]) && $fits($all[$id][1], $id)) {
                $used[$id] = true;

                return $id;
            }
        }

        return null;
    };
    $pairs = [];
    for ($guard = 0; count($pairs) < 6 && $guard < $n; $guard++) {
        $a = $next(fn (int $y) => true);
        $b = $a === null ? null : $next(fn (int $y) => abs($y - $all[$a][1]) >= $min && abs($y - $all[$a][1]) <= $max);
        if ($a !== null && $b !== null) {
            // which one is shown first is chance, the same for everyone
            $pairs[] = hexdec(substr(sha1("$day|$level|$a|$b"), 0, 2)) % 2 ? [$a, $b] : [$b, $a];
        }
    }
    // four for the last question; when the first one picked finds no three to go with it, another first one is tried
    $four = [];
    $dead = [];
    for ($guard = 0; count($four) < 4 && $guard < $n; $guard++) {
        foreach ($four as $id) {
            unset($used[$id]);
        }
        $four = [];
        while (count($four) < 4) {
            $years = array_map(fn (int $id) => $all[$id][1], $four);
            $id = $next(fn (int $y, int $id) => ! ($years === [] && isset($dead[$id]))
                && ! array_filter($years, fn (int $o) => abs($o - $y) < $sep) && (! $years || max([...$years, $y]) - min([...$years, $y]) <= $span));
            if ($id === null) {
                break;
            }
            $four[] = $id;
        }
        if (count($four) < 4 && $four) {
            $dead[$four[0]] = true;
        }
    }
    usort($four, fn (int $a, int $b) => strcmp(sha1("$day|$level|o|$a"), sha1("$day|$level|o|$b")));
    $row = fn (int $id) => [$all[$id][0], $all[$id][1]];
    $ids = [...array_merge(...$pairs), ...$four];
    sort($ids);
    $puzzle = ['pairs' => array_map(fn (array $p) => [...$row($p[0]), ...$row($p[1])], $pairs), 'order' => array_map($row, $four)];

    // the years go to the browser packed, so a glance at the page source does not give the round away
    return [['q' => base64_encode(json_encode($puzzle, JSON_UNESCAPED_UNICODE))], implode(',', $ids)];
};

/* The events for the পথ: the texts in a mixed order (so their order says nothing), the years and the soft-date marks
   packed beside them, so a glance at the page source does not give the years away. */
$events = static function () use ($soft): array {
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $all = require database_path('content/arcade/quiz-before-after.php');
    usort($all, fn (array $a, array $b) => strcmp(sha1('age-pore-ev|'.$a[0]), sha1('age-pore-ev|'.$b[0])));

    return $out = [
        't' => array_column($all, 0),
        'y' => base64_encode(json_encode(array_map(fn (array $e) => in_array($e[0], $soft, true) ? -$e[1] : $e[1], $all))),
    ];
};

return [
    'ready' => true,
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    // D496: no round in পাঁচমিশালি: a short round would ask today's own questions and give the day away before it is played
    'short' => false,
    'since' => '2026-12-25',
    'how' => [
        'দুটো ঘটনা দেখানো হবে। যেটা আগে ঘটেছিল, সেটায় টোকা দিন। উত্তর দিলেই দুটোরই সাল আর ক\'বছরের ফারাক, তা দেখা যাবে।',
        'এভাবে ছ\'টা প্রশ্ন, প্রতিটা ঠিক উত্তরে ১২ পয়েন্ট।',
        'শেষ প্রশ্নে চারটে ঘটনা: পুরোনো থেকে নতুন, এই ক্রমে একটা একটা করে টোকা দিন। ভুল হলে "শেষটা ফেরান"। ঠিক জায়গায় বসা প্রতিটা ঘটনায় ৭ পয়েন্ট।',
        'মোট ১০০ পয়েন্ট। শেষ করলে একটা তারা, ৭২ বা তার বেশি পেলে দুটো, পুরো ১০০ পেলে তিনটে।',
        'আজকের প্রশ্নমালা হয়ে গেলে "পথ" খুলুন: প্রতি স্তরে ষাটটা করে ধাপ। পালা করে তিন রকম: রোজকার মতো প্রশ্নমালা, চারটে করে ঘটনা সাজানোর ধাপ, আর "এক ভুলেই শেষ" (দশটা প্রশ্ন, প্রথম ভুলে থামে)। একটা ধাপ আবার খেললে নতুন প্রশ্ন আসে।',
        'কম্পিউটারে ১ আর ২ বোতামে উত্তর, Enter-এ পরের প্রশ্ন।',
    ],
    'levels' => [
        'sohoj' => 'দুটো ঘটনার মাঝে অন্তত একশো বছরের ফারাক: যুগ চিনলেই চলে।',
        'majhari' => 'ফারাক কুড়ি থেকে নিরানব্বই বছর: শতকটা জানলে হবে না, দশকটাও আন্দাজ করতে হবে।',
        'kothin' => 'ফারাক মাত্র দুই থেকে উনিশ বছর: প্রায় পাশাপাশি সময়ের ঘটনা।',
    ],
    'qa' => [
        ['সালগুলো কোথা থেকে নেওয়া?', 'ইতিহাস, বিজ্ঞান আর বাংলা সাহিত্যের আড়াইশোর মতো চেনা ঘটনার একটা তালিকা থেকে; সালগুলো প্রচলিত ইতিহাস-বই আর বিশ্বকোষে যেমন লেখা থাকে, তেমনই। যে ঘটনার সাল নিয়ে বইয়ে বইয়ে মতভেদ আছে, সেগুলো তালিকায় রাখা হয়নি। কোনো সাল ভুল মনে হলে আমাদের জানান।'],
        ['একই সালের দুটো ঘটনা এলে কী হবে?', 'আসবে না। এক প্রশ্নের ঘটনাগুলোর সাল সব সময় আলাদা; কঠিন স্তরেও অন্তত দু\'বছরের ফারাক থাকে। তাই প্রতিটা প্রশ্নের একটাই ঠিক উত্তর।'],
        ['সবাই কি একই প্রশ্ন পান?', 'হ্যাঁ। প্রতিটা স্তরে রোজ একটাই প্রশ্নমালা, সবার জন্য এক। একটা ঘটনা এলে সাধারণত দু\'সপ্তাহের মধ্যে আর ফেরে না।'],
    ],
    // exact: 6 × 12 + 4 × 7 = 100. A round takes seven taps and seven readings: never under ten seconds.
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 10],
    'pool' => 'generated',
    // the day's round, and (once, with the first level) the events the পথ is made from
    'data' => fn (string $day, string $level) => ArcadeDeal::puzzle('age-pore', $level, $day, fn (int $seed) => $make($day, $level, $seed)) + ($level === 'sohoj' ? ['ev' => $events()] : []),
    // the পথ: sixty stages a level, made in the browser from the stage's own seed (the same for everyone): by turns a
    // round like the day's, a round of putting four in order, and a run that one mistake ends
    'path' => 60,
    // for tests: the round of a day without the ledger
    'make' => $make,
];
