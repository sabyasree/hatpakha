<?php

namespace App\Support;

/**
 * D494 (owner: "the games section we need to build like arcade, with minimum 50 games… right now all open to all;
 * later with membership some will lock"): the খেলাঘর registry. One list of every game: the older ones, ten tiles
 * (kind "classic", at the addresses they always had; the levels of ধাঁধা and শব্দজব্দ are one tile each) and the new ones. The hub, the খেলুন door, the sitemap, llms.txt,
 * the structured data and the score checks all read this list.
 *
 * A new game is two files and nothing else (docs/ARCADE.md):
 *   resources/js/arcade/games/{slug}.js   the game, on the shell
 *   database/arcade/{slug}.php            its page texts and score rule, with 'ready' => true
 * A game listed here without those two files is planned only: not shown, not routed (404), not in the sitemap.
 */
final class Arcade
{
    /** PLAN 3: the খেলাঘর is planned as exactly this many tiles (10 older + 90 new). Pages count only the READY ones. */
    public const PLANNED = 100;

    /** PLAN 3 (9): a game goes live only when a separate play-tester marks its fun at least this (of 5). */
    public const FUN_MIN = 4;

    /**
     * The play-testers' marks (1 to 5), from the reports of people who did not write the game. The lead's record: a
     * mark here stands over a detail file's own 'fun'. A game not listed has not had its report yet (null). A
     * developer's own estimate of a rework is never written here.
     * First play-tests (word, math, logic, English and action shelves, 2026-12-25); then the 25 reworked or new games
     * were played again by two fresh testers who had not read the developers' reports (blind re-tests A and B,
     * 2026-12-25), and their marks are written here exactly as given (D500). The six still at 3 were changed and played
     * a third time by a tester who had read no developer's report (re-test C, 2026-12-25): marks as given (D506).
     * `php artisan hatpakha:arcade-status` prints the gate; config('arcade.fun_gate') closes it (see ready()).
     */
    public const FUN = [
        // word (re-test A: pakha-shobdo 4, shobdo-shikol 3 again; re-test C: shobdo-chhok 4, bakyo-sajao 4)
        'elomelo' => 4, 'shobdo-chhok' => 4, 'char-ghor' => 4, 'pakha-shobdo' => 4, 'banan-dour' => 4, 'somarthok-jor' => 4, 'kar-boshao' => 4,
        'shobdo-khoj' => 4, 'juktakkhor-goro' => 4, 'shobdo-shikol' => 3, 'biporit-jor' => 4, 'chhondo-melao' => 4, 'bakyo-sajao' => 4,
        'ek-okkhor-bodol' => 4, 'banan-goyenda' => 4,
        // English and the two quizzes its tester played (re-test A: word-chain 4, letter-fan 4; re-test C: beshi-na-kom 4, odd-word-out 3 a third time: held back, D506)
        'five-tries' => 4, 'letter-fan' => 4, 'anagram-sprint' => 4, 'bangla-english-match' => 4, 'word-ladder' => 4, 'missing-vowels' => 4,
        'word-chain' => 4, 'odd-word-out' => 3, 'type-sprint' => 4, 'age-pore' => 4, 'beshi-na-kom' => 4,
        // math (re-test A: jadu-borgo, khoper-onko, taka-gono and the new ghori-melao 4)
        'lokkho-songkhya' => 4, 'chinho-boshao' => 4, 'chobbish-banao' => 5, 'dhara-puron' => 4, 'songkhya-pyramid' => 4, 'jadu-borgo' => 4,
        'khoper-onko' => 4, 'daripalla' => 4, 'bhognangsho-melao' => 4, 'dosh-melao' => 5, 'taka-gono' => 4, 'dhape-dhape' => 4, 'guner-chhok' => 4,
        'ghori-melao' => 4,
        // logic and memory (re-test B: sorao, tin-khunti, golokdhadha, mil-khojo, jora-melao 4; re-test A: the new ronger-dhara 4)
        'prodip-jalo' => 4, 'chhoto-sudoku' => 4, 'gupto-songket' => 4, 'sorao' => 4, 'chhobi-chhok' => 4, 'ek-tane' => 4, 'setu-bandho' => 4,
        'joler-nol' => 4, 'rong-dhalo' => 4, 'bol-sajao' => 4, 'rani-boshao' => 4, 'phul-khojo' => 4, 'tin-khunti' => 4, 'golokdhadha' => 4,
        'mil-khojo' => 4, 'ek-theke-pochish' => 4, 'jora-melao' => 4, 'sur-mone-rakho' => 4, 'rong-na-naam' => 4, 'ki-bodlalo' => 4,
        'poth-mone-rakho' => 4, 'ronger-dhara' => 4,
        // reflex, children's and two-player games (re-test B: it-sajao, ki-diye-shuru, bindu-joro, katakuti, ke-age, sholo-guti 4; re-test C: okkhor-brishti 4)
        'aam-kuro' => 4, 'ghuri-orao' => 4, 'saper-khabar' => 4, 'it-sajao' => 4, 'okkhor-brishti' => 4, 'belun-phatao' => 4, 'laphao' => 4,
        'dhaker-taal' => 4, 'thik-somoye' => 4, 'nouka-bao' => 4,
        'borno-cheno' => 4, 'chhobi-shobdo' => 4, 'gunte-shikhi' => 5, 'ki-diye-shuru' => 4, 'rong-cheno' => 4, 'akar-melao' => 4,
        'chhaya-melao' => 4, 'bindu-joro' => 4,
        'katakuti' => 4, 'ghor-dokhol' => 4, 'ke-age' => 4, 'char-sari' => 4, 'sholo-guti' => 4, 'guti-katakati' => 4, 'ulte-dokhol' => 4,
        'pashar-dour' => 4,
        // ভেলাডুবি as a match of three ponds: an independent play-test (20 matches), 4; its should-fix list was done in D509
        'bhela-dubi' => 4,
    ];

    /**
     * D500: games whose mark above is older than their code (scored under 4 and changed since): the mark stays until
     * someone other than the developer has played the new version; `hatpakha:arcade-status --held` lists them with
     * "play again". D506: emptied. The third tester (re-test C, 2026-12-25) played the five that were here and the
     * marks above are that tester's; শব্দশিকল and Odd Word Out are held back (no 'ready'), which the status says by itself.
     */
    public const REPLAY = [];

    /** The longest slug the tables hold (arcade_scores.slug, arcade_bests.slug, arcade_plays.slug). */
    public const SLUG_MAX = 32;

    /** A game added after the opening wears "নতুন" for this many days after its 'since' date (isNew). */
    public const NEW_DAYS = 30;

    /** "N জন খেলেছেন" is said only from this many (GameCounts::TELL_FROM: a small number discourages). */
    public const TELL_FROM = GameCounts::TELL_FROM;

    /** First path parts under /khela/ that belong to older pages or to the arcade's own addresses: never a game's slug. */
    public const RESERVED = ['aaj', 'dhadha', 'probad', 'shobdojobdo', 'board', 'banan', 'ek-shobde', 'akshorjal', 'quiz', 'lorai', 'purono',
        'adda', 'region', 'dol', 'report', 'score', 'count', 'arcade', 'bijoyi', 'panchmishali', 'shobdo', 'uttor', 'kothin', 'sohoj'];

    /** The shelves, in the order the hub shows them. key => [Bengali, English, the word a page title uses ("বাংলা … খেলা"), English kind]. */
    public const GROUPS = [
        'word' => ['শব্দের খেলা', 'Bengali word games', 'শব্দের', 'word'],
        'english' => ['English', 'English word games', 'ইংরেজি শব্দের', 'word'],
        'math' => ['অঙ্কের খেলা', 'Math games', 'অঙ্কের', 'math'],
        'logic' => ['বুদ্ধির খেলা', 'Logic puzzles', 'বুদ্ধির', 'logic'],
        'memory' => ['স্মৃতি', 'Memory', 'স্মৃতির', 'memory'],
        'quiz' => ['কুইজ', 'Quiz', 'কুইজ', 'quiz'],
        'reflex' => ['ঝটপট', 'Quick games', 'ঝটপট', 'arcade'],
        'kids' => ['ছোটদের', 'For children', 'ছোটদের', 'children\'s'],
        'duo' => ['দু\'জনে', 'Two players', 'দু\'জনের', 'two-player'],
    ];

    /**
     * PLAN 2 (C): easy, medium, hard. key => [Bengali, English, the letter in a league key, how much a score counts on
     * the game's board (hard counts most)]. A game's file names the levels it has and what honestly changes in each.
     */
    public const LEVELS = ['sohoj' => ['সহজ', 'Easy', 's', 1.0], 'majhari' => ['মাঝারি', 'Medium', 'm', 1.5], 'kothin' => ['কঠিন', 'Hard', 'k', 2.5]];

    /**
     * PLAN 2 (A2): what a finished DAILY game gives the league (সেরাদের তালিকা), by how many levels it has, easiest first: the
     * same scale as ধাঁধা (40 + 60) and শব্দজব্দ (20 + 30 + 50). A game is worth 100 a day whatever its levels.
     */
    public const LEAGUE = [1 => [100], 2 => [40, 60], 3 => [20, 30, 50]];

    /** The older games' keys in game_scores, for their per-game weekly boards (PLAN 2, A4). */
    public const CLASSIC_KEYS = ['shobdo' => ['word'], 'dhadha' => ['riddle', 'riddle2'], 'shobdojobdo' => ['cross1', 'cross', 'cross3'], 'probad' => ['probad'],
        'banan' => ['banan'], 'ek-shobde' => ['ekshobde'], 'akshorjal' => ['jal'], 'quiz' => ['quiz']];

    /**
     * Where each older game keeps its marks in the browser (localStorage), for a guest: key => game. The welcome line
     * and the games home read them (resources/views/arcade/marks.blade.php) to know a returning guest and what they
     * finished today. Every older game is here: ধাঁধা and the choice games were once forgotten, and a guest who played
     * only those was greeted as new (UX review 2026-12-25).
     */
    public const OLD_KEYS = ['hp-khela' => 'shobdo', 'hp-dhadha' => 'dhadha', 'hp-dhadha2' => 'dhadha', 'hp-probad' => 'probad',
        'hp-jobdo' => 'shobdojobdo', 'hp-jobdo-easy' => 'shobdojobdo', 'hp-jobdo-hard' => 'shobdojobdo', 'hp-jal' => 'akshorjal',
        'hp-c-banan' => 'banan', 'hp-c-ekshobde' => 'ek-shobde', 'hp-c-quiz' => 'quiz', 'hp.firstlines' => 'first-lines'];

    /** Days the welcome line is shown for, counted from config('arcade.opened') (the opening day is day 1). */
    public const WELCOME_DAYS = 14;

    /** The opening day (YYYY-MM-DD) or '' when it is not set or not a date. */
    public static function opened(): string
    {
        $day = trim((string) config('arcade.opened'));

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) && strtotime($day) !== false ? $day : '';
    }

    /** Is the welcome line's time on (14 days from the opening day, by the Kolkata date)? */
    public static function welcoming(): bool
    {
        $opened = self::opened();
        $today = now('Asia/Kolkata')->toDateString();

        return $opened !== '' && $today >= $opened && $today <= \Illuminate\Support\Carbon::parse($opened)->addDays(self::WELCOME_DAYS - 1)->toDateString();
    }

    /**
     * D508 (owner, 2026-12-25): the games that were given a new name: slug => the name it went by. The address never
     * changes. The old name still finds the game (the games home's search and the site's), and the two older daily
     * games that players knew by name say "(আগে: …)" for RENAMED_DAYS days from the opening day.
     */
    public const WAS = [
        'shobdo' => 'শব্দ-খেলা', 'ek-shobde' => 'এক শব্দে প্রকাশ', 'bakyo-sajao' => 'বাক্য সাজাও', 'mil-khojo' => 'মিল খোঁজো',
        'it-sajao' => 'ইট সাজাও', 'char-sari' => 'চার সারি', 'shobdo-chhok' => 'শব্দ-ছক', 'shobdo-khoj' => 'শব্দ-খোঁজ',
        'pakha-shobdo' => 'পাখা-শব্দ', 'elomelo' => 'এলোমেলো', 'dhape-dhape' => 'ধাপে ধাপে', 'sorao' => 'সরাও', 'age-pore' => 'আগে-পরে',
        'aam-kuro' => 'আম কুড়োও', 'saper-khabar' => 'সাপের খাবার', 'laphao' => 'লাফাও', 'thik-somoye' => 'ঠিক সময়ে',
        'ki-diye-shuru' => 'কী দিয়ে শুরু', 'somarthok-jor' => 'সমার্থক-জোড়', 'biporit-jor' => 'বিপরীত জোড়', 'chhondo-melao' => 'ছন্দ মেলাও',
        'banan' => 'বানান-যাচাই', 'char-ghor' => 'চার-ঘর', 'banan-dour' => 'বানান দৌড়', 'banan-goyenda' => 'বানান-গোয়েন্দা',
        'shobdo-shikol' => 'শব্দ-শিকল', 'songkhya-pyramid' => 'সংখ্যা-পিরামিড', 'jadu-borgo' => 'জাদু-বর্গ', 'chhobi-chhok' => 'ছবি-ছক',
        'okkhor-brishti' => 'অক্ষর বৃষ্টি', 'chhobi-shobdo' => 'ছবি–শব্দ', 'quiz' => 'পত্রিকা-কুইজ', 'rong-na-naam' => 'রং না নাম',
        'ki-bodlalo' => 'কী বদলাল', 'beshi-na-kom' => 'বেশি না কম', 'ke-age' => 'কে আগে', 'bangla-english-match' => 'বাংলা–ইংরেজি জোড়',
    ];

    public const RENAMED_DAYS = 30;

    /** The older daily games whose page and card say what they were called before, for a while. */
    public const WAS_SHOWN = ['shobdo', 'ek-shobde'];

    /** "শব্দ-খেলা" while the note is due for this game (30 days from the opening day), else ''. */
    public static function wasNote(string $slug): string
    {
        $opened = self::opened();
        $today = now('Asia/Kolkata')->toDateString();
        if (! in_array($slug, self::WAS_SHOWN, true) || $opened === '' || $today > \Illuminate\Support\Carbon::parse($opened)->addDays(self::RENAMED_DAYS - 1)->toDateString()) {
            return '';
        }

        return self::WAS[$slug];
    }

    /** D508 (owner, 2026-12-25): "আজকের তিন": two daily games that are always there, and a third that changes with the day. */
    public const THREE = ['pakha-shobdo', 'ek-tane'];

    /**
     * The day's three featured daily games: শব্দপাখা, এক টানে and one more of the new daily games, chosen by the date
     * alone (the same for everyone that day; in Bengali or without language, free, not a children's game).
     *
     * @return list<array<string, mixed>>
     */
    public static function three(?string $day = null): array
    {
        $day ??= ArcadeScores::day();
        $ready = self::ready();
        $pool = array_values(array_filter($ready, fn ($g) => ! $g['classic'] && $g['rhythm'] === 'daily' && $g['kind'] !== 'versus' && ! $g['kids']
            && $g['lang'] !== 'en' && $g['tier'] === 'free' && ! in_array($g['slug'], self::THREE, true)));
        usort($pool, fn ($a, $b) => strcmp($a['slug'], $b['slug']));
        $out = array_values(array_filter(array_map(fn ($slug) => $ready[$slug] ?? null, self::THREE)));
        if ($pool) {
            // one after the other through the list, a new one each day
            $out[] = $pool[intdiv((int) strtotime($day.' 00:00:00 UTC'), 86400) % count($pool)];
        }

        return $out;
    }

    /** "হঠাৎ খেলা" without JavaScript: one ready game of the day (the page's script picks by chance instead). */
    public static function surprise(?string $day = null): ?array
    {
        $day ??= ArcadeScores::day();
        $skip = array_column(self::three($day), 'slug');
        $pool = array_values(array_filter(self::ready(), fn ($g) => ! $g['classic'] && ! $g['kids'] && $g['lang'] !== 'en' && $g['kind'] !== 'versus' && ! in_array($g['slug'], $skip, true)));

        return $pool ? $pool[crc32('surprise'.$day) % count($pool)] : null;
    }

    /** D508: an English game's card on a Bengali page: its English name, and one line of Bengali saying what it is. */
    public const HINT_BN = ['first-lines' => 'প্রথম লাইন পড়ে ইংরেজি বইটা চিনুন'];

    public static function hintBn(array $g): string
    {
        return self::HINT_BN[$g['slug']] ?? (preg_match('/\p{Bengali}/u', $g['pitch']) ? $g['pitch'] : $g['pitch_en']);
    }

    /** Tile colours, logo palette only (docs/DESIGN.md). name => [background, text]; white text only on red or navy. */
    public const COLOURS = [
        'red' => ['#CB1B32', '#FFFFFF'], 'navy' => ['#13212C', '#FFFFFF'], 'sky' => ['#DDF1FA', '#13212C'], 'blue' => ['#7CCBEE', '#13212C'],
        'peach' => ['#FBEBD8', '#13212C'], 'gold' => ['#EFC08D', '#13212C'], 'pink' => ['#F08D90', '#13212C'], 'paper' => ['#FFFBF4', '#13212C'],
    ];

    /**
     * The older games, where they always were. slug => [Bengali name, English name, group, lang, rhythm (daily|weekly),
     * path, one line, colour, tile letters, needs WordChoice::open()].
     */
    private const CLASSIC = [
        'shobdo' => ['অক্ষর সাজাও', 'Word Jumble', 'word', 'bn', 'daily', '/khela', 'এলোমেলো অক্ষর সাজিয়ে পাঁচটা শব্দ', 'peach', 'শব্দ', false],
        'dhadha' => ['ধাঁধা', 'Riddle', 'word', 'bn', 'daily', '/khela/dhadha', 'রোজ দুটো ধাঁধা: সহজ আর কঠিন', 'sky', 'ধাঁ', false],
        'shobdojobdo' => ['শব্দজব্দ', 'Crossword', 'word', 'bn', 'daily', '/khela/shobdojobdo', 'সূত্র দেখে ছক ভরুন: সহজ, মাঝারি, কঠিন', 'red', 'ছক', false],
        'probad' => ['প্রবাদ পূরণ', 'Proverbs', 'word', 'bn', 'daily', '/khela/probad', 'চারটে প্রবাদ, একটা করে শব্দ নেই', 'pink', 'প্র', false],
        'banan' => ['বানান যাচাই', 'Spelling Check', 'word', 'bn', 'daily', '/khela/banan', 'চারটে বানানের কোনটা ঠিক?', 'sky', 'বা', true],
        'ek-shobde' => ['এক কথায় প্রকাশ', 'In One Word', 'word', 'bn', 'daily', '/khela/ek-shobde', 'পাঁচটা কথা, এক শব্দে বলুন', 'peach', 'এক', true],
        'akshorjal' => ['অক্ষরজাল', 'Letter Net', 'word', 'bn', 'daily', '/khela/akshorjal', 'ষোলোটা অক্ষর, তিন মিনিট, যত শব্দ পান', 'blue', 'জাল', true],
        'quiz' => ['পত্রিকার কুইজ', 'Magazine Quiz', 'quiz', 'bn', 'weekly', '/khela/quiz', 'এ সপ্তাহের লেখা থেকে পাঁচটা প্রশ্ন', 'gold', 'কু', false],
        'lorai' => ['সাপ্তাহিক লড়াই', 'Weekly Duel', 'duo', 'bn', 'weekly', '/khela/lorai', 'দশ প্রশ্ন খেলে বন্ধুদের লিঙ্ক পাঠান', 'red', 'ল', false],
        'first-lines' => ['First Lines', 'First Lines', 'english', 'en', 'daily', '/first-lines', 'Name the classic book from its opening line', 'navy', 'Aa', false],
    ];

    /**
     * D507: the line on a daily card of the games home, written to fit two short lines beside the drawing on the
     * smallest phone (320px): at most 22 Bengali letters, true to the game, never cut with an ellipsis. The longer
     * line above stays for the game's own page, lists and search.
     */
    public const SHORT = ['shobdo' => 'পাঁচটা শব্দ সাজান', 'dhadha' => 'রোজ দুটো ধাঁধা', 'shobdojobdo' => 'সূত্র দেখে ছক ভরুন', 'probad' => 'প্রবাদের শব্দ বসান',
        'banan' => 'কোন বানান ঠিক?', 'ek-shobde' => 'এক শব্দে বলুন', 'akshorjal' => 'তিন মিনিটে শব্দ খুঁজুন', 'quiz' => 'পাঁচটা প্রশ্ন'];

    /** The short line of a daily card (SHORT), or the game's usual line where none is written. */
    public static function short(string $slug): string
    {
        return self::SHORT[$slug] ?? (self::all()[$slug]['pitch'] ?? '');
    }

    /**
     * The new games. slug => [Bengali name, English name, group, lang (bn|en|both), kind (daily|endless|versus),
     * tier (free|member; shown nowhere while config arcade.locks is off), kids, Bengali line, English line, colour,
     * tile letters, minutes a round takes].
     * The free/member split is provisional (D494): the owner settles it when the membership is ready.
     */
    private const NEW = [
        // শব্দের খেলা
        'elomelo' => ['শব্দের দৌড়', 'Jumble Rush', 'word', 'bn', 'endless', 'free', false, 'অক্ষর সাজাওর মতোই, তবে ঘড়ি ধরে: যত পারেন', 'Unscramble Bengali words against the clock', 'pink', 'এ', 2],
        'shobdo-chhok' => ['শব্দপথ', 'Word Grid', 'word', 'bn', 'daily', 'free', false, 'পাশাপাশি অক্ষর ছুঁয়ে শব্দ গড়ুন; পথ বাঁকতে পারে', 'Drag through the grid of letters to find the hidden words', 'sky', 'ছ', 3],
        'char-ghor' => ['চার ঘর', 'Four Rooms', 'word', 'bn', 'daily', 'member', false, 'মিল খুঁজে শব্দগুলোকে চার ঘরে তুলুন', 'Sort the words into their hidden groups', 'navy', '৪', 4],
        'pakha-shobdo' => ['শব্দপাখা', 'Fan Words', 'word', 'bn', 'daily', 'free', false, 'পাখার অক্ষরগুলো দিয়ে যত শব্দ পারেন', 'Make words from the Bengali letters on a fan', 'red', 'পা', 4],
        'banan-dour' => ['বানানের দৌড়', 'Spelling Sprint', 'word', 'bn', 'endless', 'free', false, 'বানান যাচাইয়ের শব্দ, ঘড়ি ধরে: ষাট সেকেন্ডে যত পারেন', 'Pick the right spelling, as many as you can in a minute', 'gold', 'বা', 1],
        'somarthok-jor' => ['সমার্থক শব্দ', 'Synonym Pairs', 'word', 'bn', 'endless', 'free', false, 'একই মানের দুটো শব্দ জোড়ায় মেলান', 'Tap the two words that mean the same', 'blue', 'স', 2],
        'kar-boshao' => ['কার বসাও', 'Add the Signs', 'word', 'bn', 'endless', 'member', false, 'ব্যঞ্জনে ঠিক কার বসিয়ে শব্দ গড়ুন', 'Put the right vowel signs on the consonants', 'sky', 'কা', 2],
        'shobdo-khoj' => ['শব্দ খোঁজো', 'Word Search', 'word', 'bn', 'daily', 'free', false, 'তালিকার শব্দ ছকে সোজা লাইনে খুঁজুন', 'Find the words hidden in a grid of Bengali letters', 'peach', 'খোঁ', 4],
        'juktakkhor-goro' => ['যুক্তাক্ষর গড়ো', 'Build the Conjunct', 'word', 'bn', 'endless', 'member', false, 'কোন কোন অক্ষর জুড়ে এই যুক্তাক্ষর?', 'Pick the letters that join into the conjunct', 'pink', 'ক্ষ', 2],
        'shobdo-shikol' => ['শব্দশিকল', 'Word Chain (Bengali)', 'word', 'bn', 'endless', 'free', false, 'শেষ অক্ষরে শব্দ জুড়ুন, সঙ্গীকে আটকান', 'Link words by their last letter and leave your partner stuck', 'gold', 'শি', 2],
        'biporit-jor' => ['বিপরীত শব্দ', 'Opposites', 'word', 'bn', 'endless', 'free', false, 'উল্টো মানের দুটো শব্দ জোড়ায় মেলান', 'Pair each word with its opposite', 'navy', 'বি', 2],
        'chhondo-melao' => ['অন্ত্যমিল', 'Find the Rhyme', 'word', 'bn', 'endless', 'member', false, 'কোন শব্দটা ছন্দে মেলে?', 'Which word rhymes?', 'pink', 'ছ', 2],
        'bakyo-sajao' => ['প্রবাদ সাজাও', 'Sentence Order', 'word', 'bn', 'endless', 'free', false, 'এলোমেলো শব্দ সাজিয়ে চেনা প্রবাদটা গড়ুন', 'Put the words of a well-known saying back in order', 'sky', 'বা', 2],
        'ek-okkhor-bodol' => ['এক অক্ষর বদল', 'One Letter Change', 'word', 'bn', 'endless', 'member', false, 'একটা অক্ষর বদলে নতুন শব্দ বানান', 'Change one letter to make a new word', 'peach', '১', 2],
        'banan-goyenda' => ['বানান গোয়েন্দা', 'Spelling Detective', 'word', 'bn', 'daily', 'free', false, 'সারির ভুল বানানটা ধরুন', 'Find the one misspelt word in the row', 'red', 'গো', 2],
        // English
        'five-tries' => ['পাঁচ চেষ্টা', 'Five Tries', 'english', 'en', 'daily', 'free', false, 'পাঁচ বারে ইংরেজি শব্দটা ধরুন', 'Find the hidden English word in five tries', 'sky', '5', 3],
        'letter-fan' => ['লেটার ফ্যান', 'Letter Fan', 'english', 'en', 'daily', 'free', false, 'পাখার সাত অক্ষরে ইংরেজি শব্দ', 'Make words from seven letters on a fan', 'red', 'Aa', 4],
        'anagram-sprint' => ['অ্যানাগ্রাম স্প্রিন্ট', 'Anagram Sprint', 'english', 'en', 'endless', 'free', false, 'এলোমেলো ইংরেজি অক্ষর সাজান', 'Unscramble as many words as you can in a minute', 'gold', 'ab', 1],
        'bangla-english-match' => ['বাংলা–ইংরেজি মিল', 'Bangla–English Match', 'english', 'en', 'endless', 'free', false, 'বাংলা শব্দের সঙ্গে ইংরেজি মানে মেলান', 'Pair each Bengali word with its English meaning', 'peach', 'কA', 2],
        'word-ladder' => ['ওয়ার্ড ল্যাডার', 'Word Ladder', 'english', 'en', 'daily', 'member', false, 'একটা করে অক্ষর বদলে শব্দ থেকে শব্দে', 'Change one letter at a time to reach the last word', 'navy', 'Z', 3],
        'missing-vowels' => ['মিসিং ভাওয়েলস', 'Missing Vowels', 'english', 'en', 'endless', 'free', false, 'স্বরবর্ণ বসিয়ে কথাটা ফেরান', 'Put the vowels back to read the phrase', 'pink', 'Bk', 2],
        'word-chain' => ['ওয়ার্ড চেন', 'Word Chain', 'english', 'en', 'endless', 'free', false, 'শেষ অক্ষর দিয়ে পরের ইংরেজি শব্দ', 'Each word starts with the last letter of the one before', 'gold', 'Ab', 3],
        'odd-word-out' => ['অড ওয়ার্ড আউট', 'Odd Word Out', 'english', 'en', 'endless', 'member', false, 'কোন শব্দটা দলে মেলে না?', 'Which word does not belong?', 'sky', 'O', 2],
        'type-sprint' => ['টাইপ স্প্রিন্ট', 'Type Sprint', 'english', 'en', 'endless', 'free', false, 'ষাট সেকেন্ডে যত শব্দ টাইপ করতে পারেন', 'Type as many words as you can in a minute', 'navy', 'T', 1],
        // অঙ্কের ধাঁধা (the owner, mid-way: "add math puzzles also")
        'lokkho-songkhya' => ['লক্ষ্য সংখ্যা', 'Target Number', 'math', 'both', 'daily', 'free', false, 'হাতের সংখ্যা আর + − × ÷ দিয়ে লক্ষ্যে পৌঁছন', 'Reach the target with the given numbers and + − × ÷', 'red', '৭', 3],
        'chinho-boshao' => ['চিহ্ন বসাও', 'Place the Signs', 'math', 'both', 'daily', 'free', false, 'ঠিক চিহ্ন বসিয়ে অঙ্কটা মেলান', 'Put in the operators that make the sum true', 'sky', '±', 2],
        'chobbish-banao' => ['২৪ বানাও', 'Make 24', 'math', 'both', 'endless', 'free', false, 'চারটে সংখ্যা দিয়ে ঠিক ২৪', 'Use four numbers to make exactly 24', 'navy', '২৪', 2],
        'dhara-puron' => ['ধারা পূরণ', 'Next in Line', 'math', 'both', 'endless', 'free', false, 'ধারার পরের সংখ্যাটা কত?', 'What comes next in the sequence?', 'gold', '…', 2],
        'songkhya-pyramid' => ['সংখ্যার পিরামিড', 'Number Pyramid', 'math', 'both', 'daily', 'member', false, 'নিচের দুটো ইটের যোগফল উপরের ইটে', 'Each brick is the sum of the two below it', 'peach', '△', 3],
        'jadu-borgo' => ['জাদুবর্গ', 'Magic Square', 'math', 'both', 'endless', 'member', false, 'হারানো সংখ্যা বসিয়ে জাদুবর্গ মেলান, তিন মিনিটে যত পারেন', 'Put the missing numbers back into magic squares, as many as you can in three minutes', 'pink', '▦', 3],
        'khoper-onko' => ['খোপের অঙ্ক', 'Cage Sums', 'math', 'both', 'daily', 'member', false, 'খোপে খোপে হিসেব মিলিয়ে ছক ভরুন', 'Fill the grid so every cage makes its number', 'blue', '⊞', 5],
        'daripalla' => ['দাঁড়িপাল্লা', 'Balance the Scale', 'math', 'both', 'endless', 'free', false, 'পাল্লা সমান করুন: অজানা ওজনটা কত?', 'Balance the scale: what is the unknown weight?', 'gold', '⚖', 2],
        'bhognangsho-melao' => ['ভগ্নাংশ মেলাও', 'Match the Fractions', 'math', 'both', 'endless', 'free', false, 'সমান ভগ্নাংশ জোড়ায় মেলান', 'Pair the fractions that are equal', 'peach', '½', 2],
        'dosh-melao' => ['দশ মেলাও', 'Make Ten', 'math', 'both', 'endless', 'free', false, 'সহজে দশ মেলান; কঠিন স্তরে একশোও', 'Clear the pairs that make 10 or 100', 'gold', '১০', 2],
        'taka-gono' => ['টাকা গোনো', 'Count the Money', 'math', 'both', 'endless', 'free', false, 'দোকানের কেনাবেচা: ঠিক টাকাটা গুনে দিন, কম টুকরোয়', 'At the shop: count out the exact money in as few pieces as you can', 'peach', '₹', 3],
        'dhape-dhape' => ['সংখ্যার পথ', 'Number Path', 'math', 'both', 'daily', 'member', false, 'এক থেকে শেষ সংখ্যা পর্যন্ত পথ টানুন', 'Draw the path from 1 to the last number through the grid', 'sky', '১→', 3],
        'guner-chhok' => ['গুণের ছক', 'Times Grid', 'math', 'both', 'endless', 'free', false, 'গুণের ছক ভরুন, ঘড়ির সঙ্গে পাল্লা', 'Fill the times-table grid against the clock', 'blue', '×৭', 2],
        // D496: in place of the two fact quizzes that could not be vouched for (পার্বণ কুইজ, মানচিত্র): made here, no outside facts
        'ghori-melao' => ['ঘড়ি মেলাও', 'Set the Clock', 'math', 'both', 'endless', 'free', false, 'ঘড়ি দেখে সময় বলুন, কাঁটা ঘুরিয়ে সময় মেলান', 'Read the clock, and set its hands to the time', 'blue', '◷', 2],
        // সংখ্যা ও বুদ্ধি
        'prodip-jalo' => ['প্রদীপ জ্বালো', 'Light the Lamps', 'logic', 'both', 'daily', 'free', false, 'টিপলে পাশেরগুলোও বদলায়: সব প্রদীপ জ্বালুন', 'A tap flips the neighbours too: light every lamp', 'gold', '✦', 3],
        'chhoto-sudoku' => ['ছোট সুডোকু', 'Mini Sudoku', 'logic', 'both', 'daily', 'free', false, 'ছোট ছকের সুডোকু, বাংলা বা ইংরেজি সংখ্যায়', 'A small sudoku, in Bengali or Western digits', 'sky', '৬', 4],
        'gupto-songket' => ['গুপ্ত সংকেত', 'Secret Code', 'logic', 'both', 'endless', 'member', false, 'ইশারা দেখে চার ঘরের সংকেত ভাঙুন', 'Crack the four-place code from the hints', 'navy', '?', 3],
        'sorao' => ['ছবি সাজাও', 'Slide', 'logic', 'both', 'endless', 'free', false, 'টালি সরিয়ে ছবি জুড়ুন', 'Slide the tiles to put the picture back together', 'peach', '⇄', 3],
        'chhobi-chhok' => ['ছবির ছক', 'Picture Grid', 'logic', 'both', 'daily', 'member', false, 'সংখ্যার ইশারায় ঘর ভরে ছবি ফোটান', 'Fill the cells from the counts to show a picture', 'pink', '▚', 5],
        'ek-tane' => ['এক টানে', 'One Stroke', 'logic', 'both', 'daily', 'member', false, 'আঙুল না তুলে সব ঘর ছুঁয়ে যান', 'Pass through every cell without lifting your finger', 'blue', '∿', 3],
        'setu-bandho' => ['সেতু বাঁধো', 'Build Bridges', 'logic', 'both', 'daily', 'member', false, 'দ্বীপে দ্বীপে ঠিক ক\'টা সেতু, মিলিয়ে বাঁধুন', 'Join the islands with the right number of bridges', 'sky', '═', 4],
        'joler-nol' => ['জলের নল', 'Water Pipes', 'logic', 'both', 'endless', 'free', false, 'নল ঘুরিয়ে জল পৌঁছে দিন', 'Turn the pipes until the water gets through', 'blue', '╚', 3],
        'rong-dhalo' => ['রং ঢালো', 'Flood the Board', 'logic', 'both', 'endless', 'free', false, 'গোনা চালে গোটা ছক এক রঙে ভরুন', 'Fill the whole board with one colour in a few moves', 'pink', '▧', 2],
        'bol-sajao' => ['বল সাজাও', 'Sort the Balls', 'logic', 'both', 'endless', 'free', false, 'এক রঙের বল এক নলে সাজান', 'Sort the colours into their tubes', 'gold', '◍', 3],
        'rani-boshao' => ['রানি বসাও', 'Place the Queens', 'logic', 'both', 'daily', 'member', false, 'এমন করে রানি বসান, কেউ কাউকে না ধরে', 'Place the queens so that none attacks another', 'navy', '♛', 3],
        'phul-khojo' => ['ফুল খোঁজো', 'Find the Flowers', 'logic', 'both', 'endless', 'member', false, 'সংখ্যার ইশারায় লুকোনো ফুল খুঁজুন', 'Work out where the flowers hide from the number clues', 'peach', '✿', 3],
        'tin-khunti' => ['তিন খুঁটি', 'Three Pegs', 'logic', 'both', 'endless', 'free', false, 'ছড়ানো চাকতি ঠিক খুঁটিতে তুলুন, কম চালে', 'Gather the scattered rings onto the right pegs in as few moves as you can', 'red', '⫴', 3],
        'golokdhadha' => ['গোলকধাঁধা', 'Maze', 'logic', 'both', 'daily', 'free', false, 'রোজ নতুন গোলকধাঁধা: প্রদীপ জ্বেলে দরজায় পৌঁছন', 'A new maze every day: light the lamps, then reach the door', 'sky', '▞', 2],
        'mil-khojo' => ['অমিল খোঁজো', 'Spot the Difference', 'logic', 'both', 'endless', 'member', false, 'দুই ছবির অমিল খুঁজুন', 'Four kinds of scene: find what differs between the two pictures', 'gold', '◑', 3],
        'ronger-dhara' => ['রঙের ধারা', 'Pattern Line', 'logic', 'both', 'endless', 'free', false, 'রং আর আকারের ধারায় এরপর কোনটা?', 'Which tile carries the pattern of colours and shapes on?', 'pink', '●▲', 2],
        // স্মৃতি
        'ek-theke-pochish' => ['১ থেকে ২৫', 'One to 25', 'memory', 'both', 'endless', 'free', false, 'এক থেকে পঁচিশ পরপর টিপুন, যত জলদি পারেন', 'Tap 1 to 25 in order, as fast as you can', 'sky', '২৫', 1],
        'jora-melao' => ['জোড়া মেলাও', 'Match the Pairs', 'memory', 'both', 'endless', 'free', false, 'তাস উল্টে জোড়া খুঁজুন; ভুল ফুরোলে খেলা শেষ', 'Board after board: turn the cards and match them before your mistakes run out', 'pink', '❖', 2],
        'sur-mone-rakho' => ['সুর মনে রাখো', 'Remember the Tune', 'memory', 'both', 'endless', 'free', false, 'আলো আর সুরের ক্রম মনে রেখে ফিরিয়ে দিন', 'Repeat the growing pattern of lights', 'navy', '♪', 2],
        'rong-na-naam' => ['রং না নাম?', 'Colour or Name', 'memory', 'both', 'endless', 'member', false, 'লেখা নয়, কালির রংটা বলুন', 'Tap the colour of the ink, not the word', 'red', 'রং', 1],
        'ki-bodlalo' => ['কী বদলাল?', 'What Changed', 'memory', 'both', 'endless', 'free', false, 'ছবিতে কোনটা বদলে গেল?', 'What changed in the picture?', 'peach', '?', 2],
        'poth-mone-rakho' => ['পথ মনে রাখো', 'Remember the Path', 'memory', 'both', 'endless', 'member', false, 'পথটা দেখে মনে রাখুন, তারপর হাঁটুন', 'Watch the path, then walk it from memory', 'sky', '⋰', 2],
        // কুইজ
        'age-pore' => ['কোনটা আগে?', 'Before or After', 'quiz', 'bn', 'daily', 'member', false, 'কোনটা আগে ঘটেছিল?', 'Which came first?', 'peach', '⇅', 2],
        'beshi-na-kom' => ['বেশি না কম?', 'More or Less', 'quiz', 'bn', 'endless', 'free', false, 'পরেরটা বেশি, না কম?', 'Is the next one more or less?', 'sky', '≷', 2],
        'kar-lekha' => ['কার লেখা?', 'Who Wrote It?', 'quiz', 'bn', 'daily', 'free', false, 'হাতপাখার লেখা দেখে লেখককে চিনুন', 'Name the writer of a Hatpakha piece', 'red', '✎', 2],
        // ঝটপট
        'aam-kuro' => ['আম ধরো', 'Mango Catch', 'reflex', 'both', 'endless', 'free', false, 'ঝুড়ি সরিয়ে পড়ন্ত আম ধরুন', 'Move the basket and catch the falling mangoes', 'gold', 'আম', 2],
        'ghuri-orao' => ['ঘুড়ি ওড়াও', 'Fly the Kite', 'reflex', 'both', 'endless', 'free', false, 'হাওয়া বুঝে ঘুড়ি বাঁচিয়ে ওড়ান', 'Ride the wind and keep the kite flying', 'sky', '◆', 2],
        'saper-khabar' => ['সাপের খিদে', 'Snake Supper', 'reflex', 'both', 'endless', 'free', false, 'সাপকে খাওয়ান, লম্বা করুন; দেয়াল বাঁচিয়ে', 'Eat, grow and keep off the walls', 'navy', 'ऽ', 2],
        'it-sajao' => ['ইট ভাঙো', 'Brick Letters', 'reflex', 'both', 'endless', 'member', false, 'ব্যাটে বল ফিরিয়ে অক্ষরের ইট ভাঙুন', 'Bat the ball back and break the brick letters', 'red', '▬', 2],
        'okkhor-brishti' => ['অক্ষরবৃষ্টি', 'Letter Rain', 'reflex', 'bn', 'endless', 'free', false, 'যে অক্ষর ডাকা হল, সেটাই ধরুন', 'Tap the letter that is called as letters fall', 'blue', 'অ', 2],
        'belun-phatao' => ['বেলুন ফাটাও', 'Pop the Balloons', 'reflex', 'both', 'endless', 'free', false, 'শুধু ঠিক বেলুনগুলো ফাটান', 'Pop only the right ones', 'pink', '○', 2],
        'laphao' => ['লাফিয়ে চলো', 'Jump', 'reflex', 'both', 'endless', 'free', false, 'এক টোকায় লাফ: বাধা পেরিয়ে চলুন', 'One tap to jump: keep clear of what is in the way', 'gold', '⤴', 2],
        'dhaker-taal' => ['ঢাকের তাল', 'Drum Beat', 'reflex', 'both', 'endless', 'member', false, 'তালে তালে টোকা দিন', 'Tap in time with the beat', 'red', '♬', 2],
        'thik-somoye' => ['কাঁটা থামাও', 'Right on Time', 'reflex', 'both', 'endless', 'free', false, 'কাঁটাটা ঠিক দাগে থামান', 'Stop the pointer on the mark', 'navy', '◔', 1],
        'nouka-bao' => ['নৌকা বাও', 'Row the Boat', 'reflex', 'both', 'endless', 'free', false, 'দুই পাড় বাঁচিয়ে নৌকা বেয়ে চলুন', 'Steer the boat between the banks', 'sky', '⛵', 2],
        // ছোটদের: no ads, no boards, no reminders, no sign-in prompt
        'borno-cheno' => ['বর্ণ চেনো', 'Know the Letters', 'kids', 'bn', 'endless', 'free', true, 'কোনটা ক? ঠিক বর্ণে টোকা দাও', 'Find the Bengali letter that is shown', 'pink', 'ক', 2],
        'chhobi-shobdo' => ['ছবি আর শব্দ', 'Picture and Word', 'kids', 'bn', 'endless', 'free', true, 'ছবির সঙ্গে ঠিক শব্দ মেলাও', 'Match the picture to its word', 'gold', 'ছ', 2],
        'gunte-shikhi' => ['গুনতে শিখি', 'Learn to Count', 'kids', 'both', 'endless', 'free', true, 'ক\'টা আছে? গুনে সংখ্যায় টোকা দাও', 'Count the things and tap the number', 'sky', '১২৩', 2],
        'ki-diye-shuru' => ['প্রথম বর্ণ কোনটি?', 'Starts With', 'kids', 'bn', 'endless', 'free', true, 'ছবির নামটা কোন বর্ণ দিয়ে শুরু?', 'Which letter does the picture\'s name begin with?', 'peach', 'অ', 2],
        'rong-cheno' => ['রং চেনো', 'Know the Colours', 'kids', 'bn', 'endless', 'free', true, 'ছবি রাঙাও, রঙের নাম বলো', 'Know the colours: paint the picture, name the colour', 'pink', 'রং', 2],
        'akar-melao' => ['আকার মেলাও', 'Match the Shapes', 'kids', 'both', 'endless', 'free', true, 'একই আকার জোড়ায় মেলাও', 'Match each shape to its pair', 'sky', '△', 2],
        'chhaya-melao' => ['ছায়া মেলাও', 'Match the Shadow', 'kids', 'both', 'endless', 'free', true, 'কোন ছায়াটা কার?', 'Which shadow belongs to which thing?', 'navy', '◖', 2],
        'bindu-joro' => ['বিন্দু জোড়ো', 'Join the Dots', 'kids', 'both', 'endless', 'free', true, 'সংখ্যা ধরে বিন্দু জুড়ে ছবি আঁকো', 'Join the numbered dots to draw the picture', 'gold', '∴', 3],
        // দু'জনে: one phone, two players, or against the computer
        'katakuti' => ['কাটাকুটি', 'Noughts and Crosses', 'duo', 'both', 'versus', 'free', false, 'নিজের চিহ্ন এক সারিতে, দু\'জনে বা কম্পিউটারের সঙ্গে', 'Get your marks in a row, with a friend or the computer', 'sky', '✕', 1],
        'ghor-dokhol' => ['ঘর দখল', 'Dots and Boxes', 'duo', 'both', 'versus', 'free', false, 'দাগ টেনে ঘর বন্ধ করুন, ঘর আপনার', 'Draw a line, close a box, keep it', 'peach', '⊡', 4],
        'ke-age' => ['কে আগে?', 'Who\'s First', 'duo', 'both', 'versus', 'free', false, 'প্রতি দানে নতুন নিয়ম: গুনে গুনে কে জেতে?', 'A new rule each game: who counts their way to the win?', 'red', '+৩', 1],
        'char-sari' => ['এক সারিতে চার', 'Four in a Row', 'duo', 'both', 'versus', 'member', false, 'ঘুঁটি ফেলে চারটে এক সারিতে', 'Drop discs to get four in a row', 'navy', '●', 3],
        'bhela-dubi' => ['ভেলাডুবি', 'Sinking Rafts', 'duo', 'both', 'versus', 'member', false, 'পাশের ভেলায় লাফ, ছেড়ে আসা ভেলা ডোবে: যে আটকায় সে হারে', 'Hop to the next raft; the one you leave sinks. Get stuck and you lose', 'gold', '≈', 3],
        'sholo-guti' => ['ষোলো গুটি', 'Sixteen Pieces', 'duo', 'both', 'versus', 'member', false, 'বাংলার পুরোনো গুটি-কাটার খেলা', 'Bengal\'s old capture game on a lined board', 'peach', '১৬', 6],
        'guti-katakati' => ['গুটি কাটাকাটি', 'Draughts', 'duo', 'both', 'versus', 'free', false, 'লাফিয়ে গুটি কাটুন', 'Jump over the other side\'s pieces to take them', 'navy', '◉', 6],
        'ulte-dokhol' => ['উল্টে দখল', 'Flip and Capture', 'duo', 'both', 'versus', 'member', false, '৮×৮ ছকে ঘিরে ধরে দখল', 'Capture by flanking on an eight-by-eight board', 'blue', '◒', 6],
        'pashar-dour' => ['পাশার দৌড়', 'Dice Race', 'duo', 'both', 'versus', 'free', false, 'পাশা ফেলে কে আগে ঘরে পৌঁছয়', 'Roll the dice and race home', 'red', '⚅', 4],
    ];

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $all = null;

    /**
     * For tests only: stands in for the games' detail files (fn (string $slug, array $real): array), so a test can see
     * the pages with every planned game ready, or with a children's game ready. Never set outside a test.
     */
    public static ?\Closure $detailUsing = null;

    /** Tests only: slug => mark, standing over FUN (every ready game has a tester's mark now, so the gate's test makes a weak one up). */
    public static array $funUsing = [];

    /** A detail every planned game can be given in a test: ready, with a plain score rule. */
    public static function fakeDetail(string $slug, array $real = []): array
    {
        return $real + ['ready' => true, 'fun' => 4, 'since' => '2026-12-20', 'how' => ['খেলুন।'], 'qa' => [],
            'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 1000, 'min_secs' => 3, 'per_sec' => 20, 'base' => 100]];
    }

    /** For tests: forget what was read from the files. */
    public static function flush(): void
    {
        self::$all = null;
    }

    public static function locks(): bool
    {
        return (bool) config('arcade.locks');
    }

    /** The page texts and score rule of a game: database/arcade/{slug}.php. Empty while the game is only planned. */
    public static function detail(string $slug): array
    {
        $file = self::detailPath($slug);
        $real = preg_match('/^[a-z0-9-]+$/', $slug) && is_file($file) ? (array) require $file : [];

        return self::$detailUsing ? (array) (self::$detailUsing)($slug, $real) : $real;
    }

    public static function detailPath(string $slug): string
    {
        return database_path('arcade/'.$slug.'.php');
    }

    public static function scriptPath(string $slug): string
    {
        return resource_path('js/arcade/games/'.$slug.'.js');
    }

    /**
     * Every game, classic and new, ready or planned, in shelf order.
     *
     * @return array<string, array{slug:string,bn:string,en:string,group:string,lang:string,kind:string,rhythm:string,tier:string,kids:bool,
     *     pitch:string,pitch_en:string,colour:string,tile:string,minutes:int,ready:bool,url:string,classic:bool,since:?string,how:array,qa:array,score:array}>
     */
    public static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }
        $out = [];
        foreach (self::CLASSIC as $slug => [$bn, $en, $group, $lang, $rhythm, $path, $pitch, $colour, $tile, $needsChoice]) {
            $out[$slug] = ['slug' => $slug, 'bn' => $bn, 'en' => $en, 'group' => $group, 'lang' => $lang, 'kind' => 'classic', 'rhythm' => $rhythm, 'tier' => 'free',
                'kids' => false, 'pitch' => $pitch, 'pitch_en' => $lang === 'en' ? $pitch : '', 'colour' => $colour, 'tile' => $tile, 'minutes' => 3,
                'ready' => ! $needsChoice || WordChoice::open(), 'url' => Url::to($path), 'classic' => true, 'since' => null, 'how' => [], 'qa' => [], 'score' => [],
                'levels' => array_fill_keys(['dhadha' => ['sohoj', 'kothin'], 'shobdojobdo' => ['sohoj', 'majhari', 'kothin']][$slug] ?? [], ''), 'fun' => null];
        }
        foreach (self::NEW as $slug => [$bn, $en, $group, $lang, $kind, $tier, $kids, $pitch, $pitchEn, $colour, $tile, $minutes]) {
            $d = self::detail($slug);
            $fun = self::$funUsing[$slug] ?? self::FUN[$slug] ?? (isset($d['fun']) ? (int) $d['fun'] : null);
            $out[$slug] = ['slug' => $slug, 'bn' => $bn, 'en' => $en, 'group' => $group, 'lang' => $lang, 'kind' => $kind, 'rhythm' => $kind === 'daily' ? 'daily' : 'endless',
                'tier' => $tier, 'kids' => $kids, 'pitch' => $pitch, 'pitch_en' => $pitchEn, 'colour' => $colour, 'tile' => $tile, 'minutes' => $minutes,
                'ready' => ($d['ready'] ?? false) === true && self::passesGate($fun),
                'url' => Url::to('/khela/'.$slug), 'classic' => false, 'since' => $d['since'] ?? null,
                'how' => (array) ($d['how'] ?? []), 'qa' => (array) ($d['qa'] ?? []), 'score' => (array) ($d['score'] ?? []),
                'levels' => $kids ? array_intersect_key((array) ($d['levels'] ?? []), ['sohoj' => 1]) : array_intersect_key((array) ($d['levels'] ?? []), self::LEVELS)]
                // PLAN 3 (9): the play-tester's mark, 1 to 5; a game goes ready only at 4 or more. Kept here, never shown publicly.
                // 'held': the detail file has no 'ready' and says why under 'held': built once, kept back by the lead (D500)
                + ['fun' => $fun, 'built' => ($d['ready'] ?? false) === true, 'held' => ! array_key_exists('ready', $d) && ! empty($d['held'])]
                + array_diff_key($d, array_flip(['ready', 'since', 'how', 'qa', 'score', 'levels', 'fun']));
        }

        return self::$all = $out;
    }

    /**
     * The release gate (PLAN 3, 9: "ready only at fun 4 or more"). config('arcade.fun_gate'): false (now) lets every
     * built game through; true keeps back a game whose mark is under FUN_MIN; 'strict' also keeps back a game with no
     * mark yet. A game kept back has no page, no tile and no sitemap line, exactly like a planned one.
     */
    public static function passesGate(?int $fun): bool
    {
        $gate = config('arcade.fun_gate');
        if (! $gate || $gate === 'off') {
            return true;
        }

        return $fun === null ? $gate !== 'strict' : $fun >= self::FUN_MIN;
    }

    /**
     * D499: the hub's order of shelves and the short word on each shelf's chip under the sign, with the letter on the
     * shelf's small tile. The Bengali shelves first, English last (one tap away on the chip row).
     * group => [chip, letter, colour].
     */
    public const HUB = [
        'word' => ['শব্দ', 'অ', 'peach'], 'math' => ['অঙ্ক', '৭', 'navy'], 'logic' => ['বুদ্ধি', '৯', 'blue'], 'memory' => ['স্মৃতি', '?', 'pink'],
        'reflex' => ['ঝটপট', '!', 'red'], 'quiz' => ['কুইজ', 'ক?', 'gold'], 'kids' => ['ছোটদের', 'ক', 'sky'], 'duo' => ['দু\'জনে', '২', 'pink'],
        'english' => ['English', 'A', 'sky'],
    ];

    /**
     * D499: "নতুন? এখান থেকে শুরু": six games for a first visit, one from each of six shelves, so that the row is
     * not six word games. The named game of a shelf is the one the play-testers marked highest that needs no reading
     * of rules (a round starts at once); if it is not ready, the shelf's best-marked endless game stands in.
     * shelf => the game asked for.
     */
    public const STARTERS = ['reflex' => 'aam-kuro', 'math' => 'dosh-melao', 'word' => 'elomelo', 'logic' => 'joler-nol', 'duo' => 'char-sari', 'memory' => 'ek-theke-pochish'];

    /** @return list<array<string, mixed>> */
    public static function starters(): array
    {
        $ready = self::playable();
        $out = [];
        foreach (self::STARTERS as $group => $slug) {
            $g = $ready[$slug] ?? null;
            if (! $g) {
                $rest = array_filter($ready, fn ($x) => $x['group'] === $group && $x['kind'] !== 'daily');
                uasort($rest, fn ($a, $b) => ($b['fun'] ?? 0) <=> ($a['fun'] ?? 0));
                $g = reset($rest) ?: null;
            }
            if ($g) {
                $out[] = $g;
            }
        }

        return $out;
    }

    /** The shelves in the hub's order (HUB), empty ones left out. @return array<string, list<array<string, mixed>>> */
    public static function hubShelves(): array
    {
        $shelves = self::shelves();
        $out = [];
        foreach (array_keys(self::HUB) as $group) {
            if (isset($shelves[$group])) {
                $out[$group] = $shelves[$group];
            }
        }

        return $out + $shelves;
    }

    /**
     * 2026-12-25 (UX reviews): the words people type for a whole shelf that its name does not carry, both languages,
     * misspellings too. group => words, comma separated. The games home's search box finds a game by these as well
     * (searchText); the site's own search box too (PageSearch).
     */
    public const SEARCH_SHELVES = [
        'word' => 'শব্দ,বাংলা শব্দ,word,words,word game,word games,bangla,bengali',
        'english' => 'english,ইংরেজি,ইংলিশ,word,words,word game,word games',
        'math' => 'অঙ্ক,অংক,গণিত,হিসেব,math,maths,mathematics,number,numbers,sum,sums',
        'logic' => 'বুদ্ধি,মগজ,পাজল,puzzle,puzzles,logic,brain',
        'memory' => 'স্মৃতি,মনে রাখা,মেমরি,memory',
        'quiz' => 'কুইজ,প্রশ্ন,সাধারণ জ্ঞান,quiz,gk,general knowledge,trivia',
        'reflex' => 'ঝটপট,অ্যাকশন,action,reflex,quick,fast',
        'kids' => 'ছোটদের,শিশু,বাচ্চা,বাচ্চাদের,kids,kid,children,child',
        'duo' => 'দুজনে,দুজন,দুই জন,বন্ধুর সঙ্গে,two player,two players,2 player,2 players,multiplayer,board game',
    ];

    /** The other names a game is asked for by (the game it is a cousin of, an English nickname, a common misspelling). slug => words, comma separated. */
    public const SEARCH_GAMES = [
        'shobdo' => 'শব্দ খেলা,শব্দের খেলা,jumble,anagram', 'dhadha' => 'হেঁয়ালি,riddle,riddles,dhadha',
        'shobdojobdo' => 'শব্দছক,শব্দ জব্দ,ক্রসওয়ার্ড,ক্রসওয়ার্ড পাজল,crossword,crosswords', 'probad' => 'প্রবাদ,proverb,proverbs,probad',
        'banan' => 'বানান,spelling,banan', 'ek-shobde' => 'এক কথায় প্রকাশ', 'akshorjal' => 'অক্ষর জাল,boggle', 'lorai' => 'লড়াই,duel,challenge',
        'first-lines' => 'book,books,opening line', 'elomelo' => 'jumble,anagram', 'shobdo-chhok' => 'শব্দছক,word grid', 'char-ghor' => 'connections,কানেকশনস',
        'pakha-shobdo' => 'spelling bee', 'shobdo-khoj' => 'শব্দ খোঁজা,word search,wordsearch', 'bakyo-sajao' => 'প্রবাদ,প্রবাদ সাজাও,proverb',
        'five-tries' => 'wordle,ওয়ার্ডল,five letter', 'letter-fan' => 'spelling bee', 'anagram-sprint' => 'anagram,jumble', 'type-sprint' => 'typing,typing test,টাইপিং',
        'lokkho-songkhya' => 'countdown,target', 'chobbish-banao' => 'চব্বিশ,make 24,24 game', 'khoper-onko' => 'kenken,calcudoku,কেনকেন',
        'guner-chhok' => 'নামতা,গুণ,times table,times tables,multiplication', 'bhognangsho-melao' => 'fraction,fractions', 'ghori-melao' => 'clock,time',
        'taka-gono' => 'money,টাকা', 'dhape-dhape' => 'সংখ্যার পথ,number path', 'chhoto-sudoku' => 'সুডকু,সুদোকু,সুডুকু,sudoku,sudoko',
        'gupto-songket' => 'mastermind,মাস্টারমাইন্ড,code', 'sorao' => 'sliding puzzle,slide puzzle,15 puzzle', 'chhobi-chhok' => 'nonogram,picross,ননোগ্রাম',
        'setu-bandho' => 'hashi,bridges', 'joler-nol' => 'pipes,pipe,পাইপ', 'rong-dhalo' => 'flood,flood fill', 'bol-sajao' => 'ball sort', 'rani-boshao' => 'queens,রানী',
        'phul-khojo' => 'minesweeper,মাইনসুইপার', 'tin-khunti' => 'hanoi,tower of hanoi,হ্যানয়', 'golokdhadha' => 'গোলক ধাঁধা,maze,labyrinth',
        'mil-khojo' => 'অমিল,অমিল খোঁজো,spot the difference,difference', 'jora-melao' => 'memory,pairs,concentration', 'sur-mone-rakho' => 'simon,সাইমন',
        'rong-na-naam' => 'stroop', 'ek-theke-pochish' => 'এক থেকে পঁচিশ,1 to 25,schulte', 'aam-kuro' => 'mango,catch', 'ghuri-orao' => 'kite,flappy',
        'saper-khabar' => 'সাপ,স্নেক,snake', 'it-sajao' => 'ইট ভাঙা,ইট ভাঙো,breakout,brick,bricks', 'laphao' => 'jump,runner', 'dhaker-taal' => 'ঢাক,rhythm,drum',
        'bindu-joro' => 'dot to dot,connect the dots', 'katakuti' => 'কাটাকাটি,শূন্য কাটা,tic tac toe,tic tac,tictactoe,x o', 'ghor-dokhol' => 'dots and boxes',
        'char-sari' => 'connect four,connect 4', 'sholo-guti' => 'ষোল গুটি,sholo guti,sixteen soldiers', 'guti-katakati' => 'চেকার্স,checkers,draughts',
        'ulte-dokhol' => 'reversi,othello,ওথেলো,রিভার্সি', 'pashar-dour' => 'লুডো,লুডু,ludo,dice',
    ];

    /**
     * What is typed in the games home's search box and a game's own words are folded the same way before they are
     * compared, so that "শব্দ খেলা" finds অক্ষর সাজাও, "ধাধা" ধাঁধা, "অংক" অঙ্ক and "দুজন" দু'জনে: lower case; the nukta,
     * the chandrabindu and the joiners dropped; ঙ্ = ং; long and short i/u, ণ/ন and ষ/স/শ the same; Bengali digits as
     * 0-9; then everything that is not a letter or a digit (spaces, hyphens, apostrophes) dropped. The `|` between
     * two phrases is kept. The view's script folds with the same steps (uxfix-contract.md; ArcadeSearchTest).
     */
    /** fold() for the browser, the same steps: a view prints `var fold = {!! Arcade::FOLD_JS !!};` and folds what is typed with it (ArcadeUxFixTest runs both on the same words). */
    public const FOLD_JS = <<<'JS'
function (s) { return (s || '').toLowerCase().normalize('NFC').replace(/[\u09DC\u09DD]/g, 'ড').replace(/\u09DF/g, 'য').replace(/[\u09BC\u0981\u200C\u200D]/g, '').replace(/\u0999\u09CD/g, 'ং').replace(/ী/g, 'ি').replace(/ূ/g, 'ু').replace(/ণ/g, 'ন').replace(/[ষস]/g, 'শ').replace(/[০-৯]/g, function (d) { return String(d.charCodeAt(0) - 0x09E6); }).replace(/[^a-z0-9\u0980-\u09FF]+/g, ''); }
JS;

    public static function fold(string $text): string
    {
        $text = mb_strtolower(class_exists(\Normalizer::class) ? (string) \Normalizer::normalize($text, \Normalizer::FORM_C) : $text);
        $text = strtr($text, ["\u{09DC}" => 'ড', "\u{09DD}" => 'ড', "\u{09DF}" => 'য', "\u{09BC}" => '', "\u{0981}" => '', "\u{200C}" => '', "\u{200D}" => '']);
        $text = strtr($text, ["\u{0999}\u{09CD}" => 'ং']);
        $text = strtr($text, ['ী' => 'ি', 'ূ' => 'ু', 'ণ' => 'ন', 'ষ' => 'শ', 'স' => 'শ',
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);

        return (string) preg_replace('/[^a-z0-9\x{0980}-\x{09FF}|]+/u', '', $text);
    }

    /** The words every game of a shelf, or of a rhythm, is found by, unfolded. @return list<string> */
    private static function sharedPhrases(string $kind, string $key): array
    {
        if ($kind === 'group') {
            $group = self::GROUPS[$key];

            return array_merge([$group[0], $group[1], self::HUB[$key][0] ?? ''], explode(',', self::SEARCH_SHELVES[$key] ?? ''));
        }
        if ($kind === 'rhythm') {
            return explode(',', ['daily' => 'দৈনিক,রোজ,daily', 'weekly' => 'সাপ্তাহিক,weekly', 'endless' => 'অফুরান,endless', 'versus' => 'দু\'জনে,two players'][$key] ?? '');
        }

        return explode(',', 'খেলাঘর,খেলা,games,game,arcade');
    }

    /** @param list<string> $phrases */
    private static function folded(array $phrases): string
    {
        return implode('|', array_values(array_unique(array_filter(array_map(fn ($p) => str_replace('|', '', self::fold(trim($p))), $phrases), fn ($p) => $p !== ''))));
    }

    /** The phrases a game is found by, unfolded: names, slug, lines, its shelf's names and words, its rhythm, its other names. @return list<string> */
    public static function searchPhrases(array $g): array
    {
        $all = array_merge(self::ownPhrases($g), self::sharedPhrases('group', $g['group']), self::sharedPhrases('rhythm', $g['kind'] === 'versus' ? 'versus' : $g['rhythm']), self::sharedPhrases('all', ''));

        return array_values(array_unique(array_filter(array_map('trim', $all), fn ($p) => $p !== '')));
    }

    /** A game's own phrases: its names, slug, lines and other names. @return list<string> */
    private static function ownPhrases(array $g): array
    {
        return [$g['bn'], $g['en'], str_replace('-', ' ', $g['slug']), $g['pitch'], $g['pitch_en'], self::WAS[$g['slug']] ?? '', self::HINT_BN[$g['slug']] ?? '', ...explode(',', self::SEARCH_GAMES[$g['slug']] ?? '')];
    }

    /** Everything a game is found by on the games home, folded, phrases joined by "|". */
    public static function searchText(array $g): string
    {
        return self::folded(self::searchPhrases($g));
    }

    /**
     * D506: the games home writes a game's OWN folded phrases on its tile (`data-q`) and the phrases a whole shelf or
     * rhythm shares once, in the script (searchShared): the same search as searchText(), a page 20 KB smaller.
     */
    public static function searchOwn(array $g): string
    {
        return self::folded(self::ownPhrases($g));
    }

    /** @return array{group: array<string, string>, rhythm: array<string, string>, all: string} */
    public static function searchShared(): array
    {
        $out = ['group' => [], 'rhythm' => [], 'all' => self::folded(self::sharedPhrases('all', ''))];
        foreach (array_keys(self::GROUPS) as $key) {
            $out['group'][$key] = self::folded(self::sharedPhrases('group', $key));
        }
        foreach (['daily', 'weekly', 'endless', 'versus'] as $key) {
            $out['rhythm'][$key] = self::folded(self::sharedPhrases('rhythm', $key));
        }

        return $out;
    }

    /** The ready games that fit what was typed, as the games home's box finds them (the same folding), in shelf order. @return list<array<string, mixed>> */
    public static function search(string $typed): array
    {
        $q = str_replace('|', '', self::fold($typed));

        return $q === '' ? [] : array_values(array_filter(self::ready(), fn ($g) => str_contains(self::searchText($g), $q)));
    }

    /** One game that can be played now, or null. */
    public static function find(string $slug): ?array
    {
        $g = self::all()[$slug] ?? null;

        return $g && $g['ready'] ? $g : null;
    }

    /** The games that can be played now. @return array<string, array<string, mixed>> */
    public static function ready(): array
    {
        return array_filter(self::all(), fn ($g) => $g['ready']);
    }

    /** The new games that can be played now (those with a page under /khela/{slug}/). */
    public static function playable(): array
    {
        return array_filter(self::ready(), fn ($g) => ! $g['classic']);
    }

    /** The ready games shelf by shelf, empty shelves left out. @return array<string, list<array<string, mixed>>> */
    public static function shelves(): array
    {
        $out = [];
        foreach (array_keys(self::GROUPS) as $group) {
            $games = array_values(array_filter(self::ready(), fn ($g) => $g['group'] === $group));
            // the new games first on a shelf: the older ones already sit in "আজকের খেলা"
            usort($games, fn ($a, $b) => [$a['classic'], 0] <=> [$b['classic'], 0]);
            if ($games) {
                $out[$group] = $games;
            }
        }

        return $out;
    }

    /** The page's language: an English game has an English page, every other game a Bengali one. */
    public static function pageLang(array $g): string
    {
        return $g['lang'] === 'en' ? 'en' : 'bn';
    }

    public static function name(array $g, ?string $lang = null): string
    {
        return ($lang ?? self::pageLang($g)) === 'en' ? $g['en'] : $g['bn'];
    }

    public static function pitch(array $g, ?string $lang = null): string
    {
        return ($lang ?? self::pageLang($g)) === 'en' && $g['pitch_en'] !== '' ? $g['pitch_en'] : $g['pitch'];
    }

    /** "দৈনিক", "সাপ্তাহিক", "অফুরান", "দু'জনে": the chip on a card. */
    public static function chip(array $g, string $lang = 'bn'): string
    {
        $key = $g['kind'] === 'versus' ? 'versus' : $g['rhythm'];

        return ['daily' => ['দৈনিক', 'Daily'], 'weekly' => ['সাপ্তাহিক', 'Weekly'], 'endless' => ['অফুরান', 'Endless'], 'versus' => ['দু\'জনে', 'Two players']][$key][$lang === 'en' ? 1 : 0];
    }

    /** The page title (docs/SEO.md: 60 letters at most). A game's file may give its own 'title'. */
    public static function title(array $g): string
    {
        if (filled($g['title'] ?? null)) {
            return (string) $g['title'];
        }
        $group = self::GROUPS[$g['group']];

        return self::pageLang($g) === 'en'
            ? $g['en'].': free online '.$group[3].' game'
            // "ছোটদের বাংলা খেলা", not "বাংলা ছোটদের খেলা" (Bengali children are not a kind of game)
            : $g['bn'].': '.($g['group'] === 'kids' ? 'ছোটদের বাংলা' : 'বাংলা '.$group[2]).' খেলা অনলাইনে, বিনামূল্যে';
    }

    public static function description(array $g): string
    {
        if (filled($g['description'] ?? null)) {
            return (string) $g['description'];
        }

        return self::pageLang($g) === 'en'
            ? $g['en'].' on Hatpakha: '.rtrim($g['pitch_en'], '.').'. Free, in your browser, on a phone or a computer; nothing to install.'
            : 'হাতপাখার খেলাঘরে '.$g['bn'].': '.Bn::rtrim($g['pitch'], '।').'। বিনামূল্যে, ফোনে বা কম্পিউটারে; কিছু নামাতে হয় না।';
    }

    /** The levels a game has, easiest first; [''] for a game without levels. @return list<string> */
    public static function levels(array $g): array
    {
        $have = array_values(array_intersect(array_keys(self::LEVELS), array_keys($g['levels'] ?? [])));

        return $have ?: [''];
    }

    public static function hasLevel(array $g, string $level): bool
    {
        return in_array($level, self::levels($g), true);
    }

    /** The key a new daily game's league points are kept under in game_scores: "{slug}" or "{slug}.s". */
    public static function leagueKey(array $g, string $level): string
    {
        return $g['slug'].($level === '' ? '' : '.'.self::LEVELS[$level][2]);
    }

    /** The most league points this level of this game gives in a day; 0 for a game that never feeds the league. */
    public static function leagueMax(array $g, string $level): int
    {
        if ($g['classic'] || $g['kind'] !== 'daily' || $g['kids'] || ($g['league'] ?? true) === false || ! self::hasLevel($g, $level)) {
            return 0;   // endless and two-player games never feed the league (PLAN 2, A3)
        }
        $levels = self::levels($g);

        return self::LEAGUE[count($levels)][array_search($level, $levels, true)];
    }

    /**
     * League points for a finished daily puzzle: all of them for full marks ($quality 1.0, as the game reports how
     * well it went), a share below that, never less than a fifth for finishing (the older games also give something
     * for finishing). Like the older games' league points, this rests on the player's honour; the game's own board
     * does not (ArcadeScores::refuse).
     */
    public static function leaguePoints(array $g, string $level, float $quality): int
    {
        $max = self::leagueMax($g, $level);

        return $max ? (int) max(ceil($max / 5), round($max * max(0, min(1, $quality)))) : 0;
    }

    /** Has a board with names: never a children's game, never a two-player game, and only a game that keeps score. */
    public static function hasBoard(array $g): bool
    {
        return $g['classic'] ? isset(self::CLASSIC_KEYS[$g['slug']]) : ! $g['kids'] && $g['kind'] !== 'versus' && filled($g['score']['dir'] ?? null);
    }

    /** May carry an ad place: never a children's game (D101). */
    public static function hasAds(array $g): bool
    {
        return ! $g['kids'];
    }

    /** Is this game locked for this person? Never while the locks are off (D494: all games open now). */
    public static function locked(array $g, ?\App\Models\User $user = null): bool
    {
        return self::locks() && $g['tier'] === 'member' && ! self::member($user);
    }

    /** The one place a future membership is asked about. No membership exists yet: nobody is a member. */
    public static function member(?\App\Models\User $user): bool
    {
        return false;
    }

    /**
     * D506: "নতুন" is for a game ADDED to the খেলাঘর after it opened (its 'since' is later than the opening day), for
     * NEW_DAYS days. The games the খেলাঘর opened with never wear it: on the opening month every card said "নতুন",
     * which told nobody anything. (With no opening day set, the 'since' date alone decides, as before.) The games
     * home shows it only on a game this browser has not played, on six cards a shelf at most (its script).
     */
    public static function isNew(array $g, ?string $today = null): bool
    {
        $today ??= now('Asia/Kolkata')->toDateString();

        return filled($g['since']) && $g['since'] <= $today && $g['since'] > self::opened()
            && $g['since'] > \Illuminate\Support\Carbon::parse($today)->subDays(self::NEW_DAYS)->toDateString();
    }

    /** Three games to play next: the same shelf first, then the others; never a locked one, never this one. */
    public static function next(array $g, int $n = 3): array
    {
        $rest = array_filter(self::ready(), fn ($o) => $o['slug'] !== $g['slug'] && $o['kids'] === $g['kids'] && self::pageLangFits($g, $o));
        usort($rest, fn ($a, $b) => [$a['group'] !== $g['group'], $a['classic'], crc32($g['slug'].$a['slug'])] <=> [$b['group'] !== $g['group'], $b['classic'], crc32($g['slug'].$b['slug'])]);

        return array_slice(array_values($rest), 0, $n);
    }

    /** An English page suggests English or language-free games; a Bengali page any Bengali or language-free game. */
    private static function pageLangFits(array $g, array $o): bool
    {
        return self::pageLang($g) === 'en' ? $o['lang'] !== 'bn' : $o['lang'] !== 'en';
    }

    /** What the hub's ItemList and llms.txt name. @return list<array{name:string,url:string}> */
    public static function listed(): array
    {
        return array_values(array_map(fn ($g) => ['name' => self::name($g), 'url' => $g['url']], self::ready()));
    }
}
