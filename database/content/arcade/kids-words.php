<?php

/*
 * D494: the letters, number words, colour names and shape names the children's games of the খেলাঘর show
 * (বর্ণ চেনো, গুনতে শিখি, রং চেনো, আকার মেলাও). Nothing is written fresh here: every word is read from, or checked
 * against, a list the site already has; the test ArcadeKidsTest fails if a word is not found there.
 *
 *  letters: the alphabet list (bornomala.php) with each letter's picture word, and its sound from the বাংলা শিখি course.
 *  numbers: এক … দশ from the বাংলা শিখি word groups.
 *  colours: each called by the plain name a parent would say for that swatch: লাল, নীল, সবুজ, হলুদ, সাদা, কালো (the
 *           logo's navy: the darkest ink the palette has, and black to the eye) from the বাংলা শিখি groups and গোলাপি
 *           from the word-game list. সবুজ and হলুদ are painted in a true green and yellow in রং চেনো alone (D502, the
 *           one exception to the logo palette). The logo's peach is not used: it is no colour a child can name (it
 *           was wrongly called সোনালি), and its darker peach is not an honest কমলা.
 *           The Roman reading is given only where a list gives it.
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
// where the alphabet page's word is not one a small child meets (its "যাদুকর" is also an older spelling of জাদুকর,
// which no longer begins with য), the game shows another word of the বাংলা শিখি lists that begins with the letter
$everyday = ['য' => ['যন্ত্র', 'machine']];
$letters = [];
foreach (require $content.'/bornomala.php' as [$letter, $word, $english]) {
    if (in_array($letter, ['ং', 'ঃ', 'ঁ'], true)) {
        continue;
    }
    [$word, $english] = $everyday[$letter] ?? [$word, $english];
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
foreach ([['lal', 'লাল', 'red'], ['nil', 'নীল', 'blue'], ['sobuj', 'সবুজ', 'green'], ['holud', 'হলুদ', 'yellow'], ['shada', 'সাদা', 'white'], ['golapi', 'গোলাপি', 'pink'], ['kalo', 'কালো', 'black']] as [$id, $word, $english]) {
    $colours[] = [$id, $word, $byWord[$word][1] ?? $english, $byWord[$word][0] ?? ''];
}

$shapes = [
    'circle' => ['বৃত্ত', 'circle'], 'triangle' => ['ত্রিভুজ', 'triangle'], 'square' => ['বর্গ', 'square'], 'rectangle' => ['আয়তক্ষেত্র', 'rectangle'],
    'star' => ['তারা', 'star'], 'egg' => ['ডিম', 'egg shape'], 'moon' => ['চাঁদ', 'crescent moon'],
    'half' => ['অর্ধেক বৃত্ত', 'half circle'], 'plus' => ['যোগ চিহ্ন', 'plus sign'], 'arrow' => ['তীর', 'arrow'],
];

return ['letters' => $letters, 'numbers' => $numbers, 'colours' => $colours, 'shapes' => $shapes];
