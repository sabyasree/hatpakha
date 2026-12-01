<?php

namespace App\Support;

/**
 * D359: two English reference pages of the learn-Bengali hub: the numbers 1 to 100 and everyday phrases. Written by
 * hand (no AI); where West Bengal and Bangladesh say it differently, both are given. A native copy editor checks them
 * before launch, like the rest of the course (docs/PROGRESS.md).
 */
final class BengaliBasics
{
    /** 1..100 as words, West Bengal usage. */
    public const NUMBERS = [
        1 => 'এক', 'দুই', 'তিন', 'চার', 'পাঁচ', 'ছয়', 'সাত', 'আট', 'নয়', 'দশ',
        'এগারো', 'বারো', 'তেরো', 'চোদ্দো', 'পনেরো', 'ষোলো', 'সতেরো', 'আঠারো', 'উনিশ', 'কুড়ি',
        'একুশ', 'বাইশ', 'তেইশ', 'চব্বিশ', 'পঁচিশ', 'ছাব্বিশ', 'সাতাশ', 'আটাশ', 'ঊনত্রিশ', 'তিরিশ',
        'একত্রিশ', 'বত্রিশ', 'তেত্রিশ', 'চৌত্রিশ', 'পঁয়ত্রিশ', 'ছত্রিশ', 'সাঁইত্রিশ', 'আটত্রিশ', 'ঊনচল্লিশ', 'চল্লিশ',
        'একচল্লিশ', 'বিয়াল্লিশ', 'তেতাল্লিশ', 'চুয়াল্লিশ', 'পঁয়তাল্লিশ', 'ছেচল্লিশ', 'সাতচল্লিশ', 'আটচল্লিশ', 'ঊনপঞ্চাশ', 'পঞ্চাশ',
        'একান্ন', 'বাহান্ন', 'তিপ্পান্ন', 'চুয়ান্ন', 'পঞ্চান্ন', 'ছাপ্পান্ন', 'সাতান্ন', 'আটান্ন', 'ঊনষাট', 'ষাট',
        'একষট্টি', 'বাষট্টি', 'তেষট্টি', 'চৌষট্টি', 'পঁয়ষট্টি', 'ছেষট্টি', 'সাতষট্টি', 'আটষট্টি', 'ঊনসত্তর', 'সত্তর',
        'একাত্তর', 'বাহাত্তর', 'তিয়াত্তর', 'চুয়াত্তর', 'পঁচাত্তর', 'ছিয়াত্তর', 'সাতাত্তর', 'আটাত্তর', 'ঊনআশি', 'আশি',
        'একাশি', 'বিরাশি', 'তিরাশি', 'চুরাশি', 'পঁচাশি', 'ছিয়াশি', 'সাতাশি', 'অষ্টাশি', 'ঊননব্বই', 'নব্বই',
        'একানব্বই', 'বিরানব্বই', 'তিরানব্বই', 'চুরানব্বই', 'পঁচানব্বই', 'ছিয়ানব্বই', 'সাতানব্বই', 'আটানব্বই', 'নিরানব্বই', 'একশো',
    ];

    /** How each number sounds, written by hand (an automatic spelling got several wrong). */
    public const NUMBERS_SAY = [
        1 => 'ek', 'dui', 'tin', 'char', 'panch', 'chhoy', 'sat', 'at', 'noy', 'dosh', 'egaro', 'baro', 'tero', 'choddo', 'ponero', 'sholo', 'shotero', 'atharo', 'unish', 'kuri', 'ekush', 'baish', 'teish', 'chobbish', 'pochish', 'chhabbish', 'satash', 'atash', 'untrish', 'tirish', 'ektrish', 'bottrish', 'tettrish', 'chouttrish', 'poytrish', 'chhottrish', 'saintrish', 'attrish', 'unchollish', 'chollish', 'ekchollish', 'biyallish', 'tetallish', 'chuyallish', 'poytallish', 'chhechollish', 'satchollish', 'atchollish', 'unponchash', 'ponchash', 'ekanno', 'bahanno', 'tippanno', 'chuyanno', 'ponchanno', 'chhappanno', 'satanno', 'atanno', 'unshat', 'shat', 'ekshotti', 'bashotti', 'teshotti', 'choushotti', 'poyshotti', 'chheshotti', 'satshotti', 'atshotti', 'unsottor', 'sottor', 'ekattor', 'bahattor', 'tiyattor', 'chuyattor', 'pochattor', 'chhiyattor', 'satattor', 'atattor', 'unashi', 'ashi', 'ekashi', 'birashi', 'tirashi', 'churashi', 'pochashi', 'chhiyashi', 'satashi', 'oshtashi', 'unonobboi', 'nobboi', 'ekanobboi', 'biranobboi', 'tiranobboi', 'churanobboi', 'pochanobboi', 'chhiyanobboi', 'satanobboi', 'atanobboi', 'niranobboi', 'ek sho',
    ];

    /** Where Bangladesh usually says it differently. */
    public const NUMBERS_BD = [14 => 'চৌদ্দ', 20 => 'বিশ', 30 => 'ত্রিশ', 100 => 'একশ'];

    /**
     * Everyday phrases: [English, Bengali, how it sounds, a note or null].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: ?string}>
     */
    public const PHRASES = [
        'Meeting people' => [
            ['Hello', 'নমস্কার', 'nomoshkar', 'The usual Hindu greeting. Many Muslims, especially in Bangladesh, say আসসালামু আলাইকুম (assalamu alaikum).'],
            ['How are you?', 'কেমন আছেন?', 'kemon achhen?', 'Polite. To a friend or a child: কেমন আছ? (kemon achho?)'],
            ['I am fine.', 'আমি ভালো আছি।', 'ami bhalo achhi', null],
            ['What is your name?', 'আপনার নাম কী?', 'apnar nam ki?', null],
            ['My name is …', 'আমার নাম …', 'amar nam …', null],
            ['Nice to meet you.', 'আপনার সঙ্গে আলাপ করে ভালো লাগল।', 'apnar shonge alap kore bhalo laglo', null],
            ['Thank you.', 'ধন্যবাদ।', 'dhonnobad', 'Among family and friends, Bengalis rarely say it; a smile does the work.'],
            ['Sorry.', 'দুঃখিত।', 'dukkhito', null],
            ['Goodbye (I\'ll be going).', 'আসি।', 'ashi', 'Bengalis do not say "I go" when leaving, but "I come": আসি. The reply is এসো (esho), "come again".'],
        ],
        'Getting by' => [
            ['Yes / No', 'হ্যাঁ / না', 'hyan / na', null],
            ['Okay.', 'ঠিক আছে।', 'thik achhe', null],
            ['I don\'t understand.', 'আমি বুঝতে পারছি না।', 'ami bujhte parchhi na', null],
            ['Please say it slowly.', 'একটু আস্তে বলবেন?', 'ektu aste bolben?', null],
            ['Do you speak English?', 'আপনি কি ইংরেজি বলেন?', 'apni ki ingreji bolen?', null],
            ['How much is this?', 'এটার দাম কত?', 'etar dam koto?', null],
            ['Where is the toilet?', 'বাথরুম কোথায়?', 'bathroom kothay?', null],
            ['Water', 'জল', 'jol', 'In Bangladesh: পানি (pani).'],
        ],
        'At home and with family' => [
            ['Mother / Father', 'মা / বাবা', 'ma / baba', null],
            ['Come and eat.', 'খেতে এসো।', 'khete esho', null],
            ['The food is delicious.', 'খাবারটা খুব ভালো হয়েছে।', 'khabarta khub bhalo hoyechhe', null],
            ['Very good!', 'খুব ভালো!', 'khub bhalo!', null],
            ['I love you.', 'আমি তোমাকে ভালোবাসি।', 'ami tomake bhalobashi', null],
            ['Good night.', 'শুভ রাত্রি।', 'shubho ratri', null],
        ],
        'Wishes' => [
            ['Happy birthday!', 'শুভ জন্মদিন!', 'shubho jonmodin!', null],
            ['Happy (Bengali) New Year!', 'শুভ নববর্ষ!', 'shubho noboborsho!', 'Said on Poila Boishakh.'],
            ['Happy Vijaya!', 'শুভ বিজয়া!', 'shubho bijoya!', 'Said after Durga Puja, with sweets and a touch of the elders\' feet.'],
            ['See you again.', 'আবার দেখা হবে।', 'abar dekha hobe', null],
        ],
    ];
}
