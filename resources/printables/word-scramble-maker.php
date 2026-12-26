<?php

// Word scramble maker (/word-scramble-maker/): this page's own words. title and description for search, the h1 in two
// halves, the lead, the steps, a guide for parents and teachers, and the questions (the page's FAQPage data, word for
// word). Every statement describes what the page does (resources/js/tools/puzzle-page.js, pack.js): change the words when
// the limits change. No sentence here is used on another page (D432).

return [
    'title' => 'Word Scramble Maker: Free Printable with Answer Key',
    'description' => 'Make a word scramble worksheet from your own words. Add a word box for younger children and print it with an answer key. Free.',
    'h1' => 'Word Scramble Maker',
    'h1More' => 'Free Printable Worksheet with Answer Key',
    'lead' => 'Type this week\'s spelling words, a unit\'s vocabulary or the guests\' names, and get a worksheet with the letters of each word mixed up and a line to write the answer on.',
    'steps' => [
        [null, [
            'Type or paste your words, one on each line. Up to 30 words, each up to 14 letters.',
            'Give the sheet a title if you want one, such as "Week 12 Spelling".',
            'Switch on the word box for children who need the answers in sight, and keep the answer key for yourself.',
            'Press Print. Press Mix again first if a scramble came out too close to the real word.',
        ]],
    ],
    'guideTitle' => 'Using a word scramble at home and in class',
    'guide' => [
        ['For spelling and vocabulary',
            'Unscrambling makes a child hold every letter of a word in mind and try them in order, which is closer to spelling it than copying it out. Use the week\'s list on Thursday as a warm-up before the test, or a science unit\'s terms once the class has met them. Ten to fifteen words is plenty for one sitting.'],
        ['With or without the word box',
            'The word box lists the answers in ABC order under the puzzle. With it, the task becomes matching, right for first and second graders and for English learners. Without it, the child has to recall each word unaided, which suits third grade and up. Printing both versions lets one class work on one list at two levels.'],
        ['For parties and showers',
            'A scramble is a ready table game: type words that belong to the day, print a copy for each guest and give a small prize to whoever finishes first. Phrases work too. "ICE CREAM" is mixed as one run of eight letters, and the answer key shows it as two words.'],
    ],
    'packsLine' => 'Each seasonal pack has a ready-made scramble of eight words, with a maze and a picture to color beside it.',
    'faq' => [
        ['Is the word scramble maker free?',
            'Yes. Make and print as many worksheets as you need; we ask for your e-mail address the first time you print. The page has nothing to buy and no limit on prints.'],
        ['Are my words sent anywhere?',
            'No. The mixing is done by your own browser, on your own device. The words are kept in this browser so they are still there on your next visit, and they are never sent to us; press Clear the words to remove them.'],
        ['How many words can a worksheet have?',
            'Up to 30. The first 15 go on page one and the rest on page two, numbered straight through, with the answer key on a page of its own. A word can have up to 14 letters; spaces, hyphens and apostrophes are dropped before mixing.'],
        ['Will a word ever come out unscrambled?',
            'No. Each word is mixed until its letters are in a different order from the original. A word made of one repeated letter cannot be mixed at all, so it is left out and the page tells you so.'],
        ['Can I get a different scramble of the same words?',
            'Yes. Press Mix again and every word is shuffled afresh. That is handy for a retest, or for giving two halves of a class sheets that cannot be copied from one another.'],
        ['Does it come with an answer key?',
            'Yes, when the answer key is switched on, which it is to begin with. The last page lists each mixed-up word beside its answer, in the same order as the worksheet.'],
    ],
];
