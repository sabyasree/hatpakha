<?php

namespace App\Support;

/**
 * D487: the six doors of the site, the same in both languages. One place for their names and where each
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
        'write' => ['লিখুন ও আড্ডা', 'Write', '/submissions', '/author-profile', 'লেখা পাঠান, পাঠকের কলম, আড্ডা', 'Send a poem or a story'],
        'play' => ['খেলুন', 'Play', '/khela/aaj', '/first-lines', 'শব্দ-খেলা, ধাঁধা, কুইজ, দলের লড়াই', 'A daily book puzzle; Bengali word games'],
        'learn' => ['জানুন ও শিখুন', 'Learn Bengali', '/janun', '/janun/learn-bengali/english', 'বাংলা শিখি, বর্ণমালা, পঞ্জিকা, উৎসব', 'Lessons, the alphabet, numbers, phrases'],
        'make' => ['বানিয়ে ছাপুন', 'Make & print', '/tools', '/free-printables', 'কার্ড, চিঠি, ক্যালেন্ডার, বাংলা টুল', 'Bingo, calendars, cards, classroom sheets'],
        'kids' => ['ছোটদের', 'Kids', '/category/chhotoder', '/kids', 'ছোটদের লেখা, রং করার পাতা, ওয়ার্কশিট', 'Coloring, tracing, worksheets, packs'],
    ];

    /** @return list<array{key:string,name:string,url:string,line:string}> */
    public static function list(string $lang = 'bn'): array
    {
        $en = str_starts_with($lang, 'en');

        return array_map(fn (string $k, array $d) => ['key' => $k, 'name' => $d[$en ? 1 : 0], 'url' => Url::to($d[$en ? 3 : 2]), 'line' => $d[$en ? 5 : 4]],
            array_keys(self::ALL), self::ALL);
    }
}
