<?php

/*
 * D494: the letters, number words, colour names and shape names the children's games of the খেলাঘর show
 * (বর্ণ চেনো, গুনতে শিখি, রং চেনো, আকার মেলাও). Nothing is written fresh here: every word is read from, or checked
 * against, a list the site already has; the test ArcadeKidsTest fails if a word is not found there.
 *
 *  letters: the alphabet list (bornomala.php) with each letter's picture word, and its sound from the বাংলা শিখি course.
 *  numbers: এক … দশ from the বাংলা শিখি word groups.
 *  colours: only colours of the logo (docs/DESIGN.md), named with words from the বাংলা শিখি groups (লাল, নীল, সাদা)
 *           and the word-game list (গোলাপি, সোনালি). The Roman reading is given only where a list gives it.
 *  shapes:  names from the one-word and বাংলা শিখি lists; two are two listed words put together.
 */
$content = dirname(__DIR__);
$learn = require $content.'/learn-bengali.php';
$course = require $content.'/learn-course.php';

// the word groups of the বাংলা শিখি starter: heading => [[word, roman, english, note]]
$groups = [];
foreach ($learn as $lesson) {
    foreach ((array) ($lesson['groups'] ?? []) as [$heading, $rows]) {
        $groups[$heading] = $rows;
    }
}

// signs that cannot stand alone as a tile (ং ঃ ঁ) are left to the alphabet page
$letters = [];
foreach (require $content.'/bornomala.php' as [$letter, $word, $english]) {
    if (in_array($letter, ['ং', 'ঃ', 'ঁ'], true)) {
        continue;
    }
    $letters[] = [$letter, $word, $english, (string) ($course['sounds'][$letter] ?? '')];
}

$numbers = [];
foreach ($groups['সংখ্যা'] ?? [] as [$word, , $english]) {
    $numbers[] = [trim(preg_replace('/[০-৯]+/u', '', $word)), $english];     // "এক ১" → "এক"
}

$byWord = [];
foreach ($groups['রং'] ?? [] as [$word, $roman, $english]) {
    $byWord[$word] = [$roman, $english];
}
$colours = [];
foreach ([['lal', 'লাল', 'red'], ['nil', 'নীল', 'blue'], ['shada', 'সাদা', 'white'], ['golapi', 'গোলাপি', 'pink'], ['sonali', 'সোনালি', 'golden']] as [$id, $word, $english]) {
    $colours[] = [$id, $word, $byWord[$word][1] ?? $english, $byWord[$word][0] ?? ''];
}

$shapes = [
    'circle' => ['বৃত্ত', 'circle'], 'triangle' => ['ত্রিভুজ', 'triangle'], 'square' => ['বর্গ', 'square'], 'rectangle' => ['আয়তক্ষেত্র', 'rectangle'],
    'star' => ['তারা', 'star'], 'heart' => ['হৃদয়', 'heart'], 'moon' => ['চাঁদ', 'crescent moon'],
    'half' => ['অর্ধেক বৃত্ত', 'half circle'], 'plus' => ['যোগ চিহ্ন', 'plus sign'], 'arrow' => ['তীর', 'arrow'],
];

return ['letters' => $letters, 'numbers' => $numbers, 'colours' => $colours, 'shapes' => $shapes];
