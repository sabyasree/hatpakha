<?php

namespace App\Support;

/**
 * D487: the six doors of the site, the same in both languages (the Bengali names are the owner's, D492). One place for their names and where each
 * leads, so the header, the phone sheets, the home page, the band above the footer and the English pages
 * never drift apart. Only names and paths live here; what a door's panel lists is built by the menus.
 */
class Doors
{
    /**
     * D490: a door's line names only what its hub links, and the English hub is a page written in English (Write leads to
     * /author-profile/, which says in English how a piece is sent; the Bengali rules page is linked from there by name).
     */
    /** key => [Bengali name, English name, Bengali hub path, English hub path, Bengali line, English line] */
    public const ALL = [
        'read' => ['পড়ুন', 'Read', '/notun-lekha', '/english', 'গল্প, কবিতা, ধারাবাহিক, পুরোনো সংখ্যা', 'Poems, stories, essays, Gitanjali'],
        'write' => ['লেখা ও আড্ডা', 'Write', '/submissions', '/author-profile', 'লেখা পাঠান, পাঠকের কলম, আড্ডা', 'Send a poem or a story'],
        'play' => ['খেলুন', 'Play', '/khela/aaj', '/khela/aaj#tak-english', 'খেলাঘর: শব্দ, অঙ্ক, বুদ্ধির খেলা, কুইজ, দলের লড়াই', 'English word games; a daily book puzzle'],   // D506: "Play" in English is the খেলাঘর's English shelf
        'learn' => ['জানুন ও শিখুন', 'Learn Bengali', '/janun', '/janun/learn-bengali/english', 'বাংলা শিখি, বর্ণমালা, পঞ্জিকা, উৎসব', 'Lessons, the alphabet, numbers, phrases'],
        'make' => ['টুলস ও ছাপার পাতা', 'Make & print', '/tools', '/free-printables', 'কার্ড, চিঠি, ক্যালেন্ডার, বাংলা টুলস', 'Bingo, calendars, cards, classroom sheets'],
        'kids' => ['ছোটদের জন্য', 'Kids', '/category/chhotoder', '/kids', 'ছোটদের লেখা, রং করার পাতা, বাংলা অনুশীলনপত্র', 'Coloring, tracing, worksheets, packs'],
    ];

    /** D492 (owner's wording): the last line of a door's panel and of its phone tile, in place of "সব দেখুন: …". */
    public const ALL_LINK = [
        'read' => 'সব লেখা দেখুন', 'write' => 'লেখা ও আড্ডার সব বিভাগ', 'play' => 'সব খেলা দেখুন',
        'learn' => 'আরও জানুন ও শিখুন', 'make' => 'সব টুলস ও ছাপার পাতা দেখুন', 'kids' => 'ছোটদের সব আয়োজন দেখুন',
    ];

    /**
     * D492: the words a menu, a panel or a phone sheet uses for an item whose own name comes from elsewhere (a section
     * group, a shelf, a tool's short name, a season). Menu labels only: the pages keep their titles.
     */
    public const MENU_WORDS = [
        'আরও' => 'অন্যান্য বিভাগ', '৫ মিনিটের লেখা' => '৫ মিনিটের পাঠ',
        'সংখ্যা কথায়' => 'সংখ্যাকে কথায় লিখুন', 'জমির মাপ' => 'জমির মাপজোক', 'ক্যালেন্ডার PDF' => 'ক্যালেন্ডার (PDF)', 'ছবিতে বাংলা লেখা' => 'ছবিতে বাংলা লিখুন',
        'শব্দ-খেলা' => 'অক্ষর সাজাও', 'বানান-যাচাই' => 'বানান যাচাই', 'পত্রিকা-কুইজ' => 'পত্রিকার কুইজ',   // D493, D508: the games, where a menu or a card names them
        'Christmas' => 'বড়দিন (Christmas)', 'Independence Day (15 August)' => 'স্বাধীনতা দিবস (Independence Day, 15 August)', 'Republic Day (26 January)' => 'প্রজাতন্ত্র দিবস (Republic Day, 26 January)',
    ];

    public static function menuWord(string $name): string
    {
        return self::MENU_WORDS[$name] ?? $name;
    }

    /**
     * D493 (owner: "keep the menu names identical across the homepage cards, header, mobile navigation and footer"):
     * the one name a page has wherever a menu links it: the computer's panels, the phone's sheets and the footer all
     * read it here (Doors::nav), so they cannot drift apart again. Path => name; the words are the owner's (D492).
     * Menu names only: a page's own title and h1 are its own. `NavLabelsTest` reads the three places.
     */
    public const NAV = [
        // পড়ুন
        '/notun-lekha' => 'নতুন লেখা', '/dharabahik' => 'ধারাবাহিক', '/bishoy' => 'বিষয় ধরে', '/lekhok' => 'লেখক পরিচিতি',
        '/pathoker-pochhondo' => 'পাঠকের পছন্দ', '/sonkolon' => 'সংকলন', '/archive' => 'পুরোনো লেখার ভাণ্ডার',
        // লেখা ও আড্ডা
        '/submit' => 'লেখা পাঠান', '/submissions' => 'লেখা পাঠানোর নিয়ম', '/lekhar-dak' => 'লেখার ডাক', '/golpo-kobita-likhun' => 'গল্প-কবিতা লিখুন',
        '/protisruti' => 'লেখকদের প্রতি আমাদের বার্তা', '/kolom' => 'পাঠকের কলম', '/adda' => 'হাতপাখা আড্ডা', '/adda/lekhok' => 'লেখকের আড্ডা', '/adda/niyom' => 'আড্ডার নিয়ম',
        '/poribar' => 'পরিবারের হাতপাখা', '/lekhoker-pata' => 'লেখকের ব্যক্তিগত পাতা', '/lekhok/somman' => 'লেখক সম্মাননা', '/bangla-typing' => 'বাংলা টাইপিং',
        // হাতপাখা সম্পর্কে
        '/about-hatpakha' => 'আমাদের কথা', '/hatpakhay-ki-ache' => 'হাতপাখা ঘুরে দেখুন', '/contact-us' => 'সাহায্য ও যোগাযোগ', '/advertise' => 'বিজ্ঞাপন',
        '/pashe-thakun' => 'পাশে থাকুন', '/app' => 'মোবাইলে হাতপাখা',
        // খেলুন
        '/khela/aaj' => 'আজকের খেলা', '/khela' => 'অক্ষর সাজাও', '/khela/dhadha' => 'ধাঁধা', '/khela/quiz' => 'পত্রিকার কুইজ', '/khela/probad' => 'প্রবাদ পূরণ',
        '/khela/banan' => 'বানান যাচাই', '/khela/ek-shobde' => 'এক কথায় প্রকাশ', '/khela/akshorjal' => 'অক্ষরজাল', '/khela/lorai' => 'সাপ্তাহিক লড়াই', '/khela/dol' => 'দল',
        '/khela/board' => 'সেরাদের তালিকা', '/khela/purono' => 'খেলার সংগ্রহশালা', '/khela/dhadha/uttor' => 'ধাঁধার উত্তর',
        // জানুন ও শিখুন
        '/aaj' => 'আজকের হাতপাখা', '/janun' => 'জেনে রাখুন', '/janun/learn-bengali' => 'বাংলা শিখি', '/bornomala' => 'বর্ণমালা',
        '/janun/learn-bengali/worksheets' => 'বাংলা অনুশীলনপত্র', '/janun/learn-bengali/parents' => 'বাবা-মায়ের জন্য', '/janun/bangla-calendar' => 'বাংলা ক্যালেন্ডার ও তিথি',
        // টুলস ও ছাপার পাতা (a tool's menu name is Doors::menuWord of its short name)
        '/tools' => 'বাংলা টুলস',
    ];

    /** The menu name of a page, by its path ("/lekhok"). A path that is not in the list is a mistake in the code. */
    public static function nav(string $path): string
    {
        return self::NAV['/'.trim($path, '/')];
    }

    /** [menu name, address] of a page: the pair the footer and the sheets list. */
    public static function navLink(string $path): array
    {
        return [self::nav($path), Url::to($path)];
    }

    /**
     * D504: the খেলাঘর and its shelves, as every menu names them: [name, address, language].
     * The first is the list of every game; the rest are the shelves of /khela/aaj/, by the short names of its chip row.
     *
     * @return list<array{0:string,1:string,2:string}>
     */
    public static function arcade(): array
    {
        $home = Url::to('/khela/aaj');
        $out = [['খেলাঘর: সব খেলা', $home.'#shob-khela', 'bn']];
        foreach (Arcade::HUB as $key => $shelf) {
            $out[] = [$shelf[0], $home.'#tak-'.$key, $key === 'english' ? 'en' : 'bn'];
        }

        return $out;
    }

    /** @return list<array{key:string,name:string,url:string,line:string,all:string}> */
    public static function list(string $lang = 'bn'): array
    {
        $en = str_starts_with($lang, 'en');

        return array_map(fn (string $k, array $d) => ['key' => $k, 'name' => $d[$en ? 1 : 0], 'url' => Url::to($d[$en ? 3 : 2]), 'line' => $d[$en ? 5 : 4], 'all' => $en ? 'See all' : self::ALL_LINK[$k]],
            array_keys(self::ALL), self::ALL);
    }
}
