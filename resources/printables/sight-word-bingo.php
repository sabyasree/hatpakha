<?php

// Sight word bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Common high-frequency English words, chosen and ordered alphabetically for this page; no published word list is
// copied or named. The third list gathers words whose spelling does not match their sound.

return [
    'title' => 'Sight Word Bingo: Free Printable Class Cards',
    'description' => 'Free printable sight word bingo: 48 common words such as the, said, was and they in the box. A different card for every student, plus a caller\'s sheet.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Sight Word Bingo Cards',
    'lead' => 'Common words that early readers meet on every page, from "the" and "said" to "what" and "your", on a different card for every child in the group.',
    'start' => 'sight-common',
    'count' => 24,
    'first' => [],
    'lists' => [
        'sight-common' => ['Common words: first set', ['a', 'all', 'and', 'are', 'at', 'be', 'but', 'can', 'come', 'do', 'for', 'go', 'has', 'have',
            'he', 'here', 'I', 'in', 'is', 'it', 'like', 'look', 'me', 'my', 'no', 'not', 'of', 'on', 'one', 'play', 'said', 'see', 'she', 'so',
            'that', 'the', 'they', 'this', 'to', 'up', 'was', 'we', 'went', 'what', 'with', 'yes', 'you', 'your'], 'Sight Word Bingo'],
        'sight-next' => ['Common words: next set', ['about', 'after', 'again', 'because', 'been', 'before', 'could', 'down', 'each', 'find',
            'first', 'from', 'give', 'good', 'how', 'into', 'just', 'know', 'little', 'made', 'make', 'many', 'more', 'new', 'now', 'other',
            'out', 'over', 'people', 'some', 'their', 'them', 'then', 'there', 'these', 'time', 'two', 'very', 'want', 'were', 'when', 'where',
            'which', 'who', 'will', 'would', 'write'], 'Sight Word Bingo'],
        'sight-tricky' => ['Tricky spellings', ['said', 'was', 'of', 'one', 'two', 'who', 'what', 'where', 'were', 'there', 'their', 'they', 'does',
            'done', 'come', 'some', 'could', 'would', 'should', 'once', 'any', 'many', 'again', 'people', 'because', 'friend', 'your', 'here',
            'give', 'have', 'want', 'laugh'], 'Tricky Word Bingo'],
    ],
    'steps' => [
        ['Set up for your reading group', [
            'The first set of common words is already in the box. Delete the words your students have mastered and type in the ones you are teaching this week, one per line.',
            'For a small group, set the number of cards to 6 or 8; for the whole class, to your class size.',
            'Choose 3 × 3 cards for children who are just starting, 4 × 4 once they know about twenty words, and 5 × 5 for review.',
        ]],
        ['Call the words', [
            'Cut the caller\'s sheet into slips and draw them from a cup. Say the word, use it in a short sentence, and say it again.',
            'Children find the word and cover it. Give them time: the search is the reading practice.',
            'The winner reads every covered word in the line aloud before the game is won.',
        ]],
    ],
    'faq' => [
        ['What are sight words?',
            'Words that come up so often in books for young children that it helps to know them at a glance: the, and, is, you, said, was. Many can be sounded out and some cannot, but a reader who knows them instantly has attention left over for the harder words in the sentence.'],
        ['How do you play sight word bingo?',
            'Each child has a card of words and some counters. The teacher draws a word, says it clearly and uses it in a sentence. Children look for the word and cover it. The first to cover a full line calls "Bingo!" and reads the line back. Clear the cards, swap them between children and play again.'],
        ['Which sight words should I start with?',
            'Start with the short words your reading books use most, a few at a time. The first set on this page has 48 such words; you do not need all of them at once. Cut the list in the box down to ten or twelve words the group is learning, add a few they already know, and print 3 × 3 cards.'],
        ['How many words does a sight word bingo card need?',
            'A 3 × 3 card with a free square needs 8 words, a 4 × 4 card needs 16 and a 5 × 5 card with a free square needs 24. With more words in the box than squares on the card, each child gets a different selection as well as a different order.'],
        ['Can children play sight word bingo at home?',
            'Yes. Print two or three cards and the caller\'s sheet. The adult calls first; then the child becomes the caller, which means reading every slip aloud. Dry cereal or coins make good counters at the kitchen table.'],
        ['How do I use bingo for words that cannot be sounded out?',
            'Choose the Tricky spellings list: said, was, of, one, two, who and others whose letters do not match their sound in the usual way. When you call one, ask a child to spell it aloud after covering it, and talk about the part that surprises.'],
    ],
    'guide' => [
        ['Show the word, then only say it', [
            'With beginners, hold up the slip as you say the word, so children match the letters they see to the letters on their card. When that is easy, say the word without showing it: now they must hold the sound in mind and find its spelling. For a harder round, give a sentence with a gap ("We ___ to the park") and let them work out which word fits.',
        ], []],
        ['Sight word bingo for different readers', [], [
            ['Just starting', '3 × 3 cards with eight or ten words in the box, and the caller shows each slip.'],
            ['Building up', '4 × 4 cards from the first set; the winner uses one of the covered words in a sentence.'],
            ['Review', '5 × 5 cards from the next set, called at a quicker pace without showing the slips.'],
            ['Spelling focus', 'the Tricky spellings list; children write each covered word on a whiteboard before placing the counter.'],
        ]],
        ['Small groups and centers', [
            'Sight word bingo runs well without the teacher once children know the routine. In a center, one child is the caller and reads the slips while three or four others play; the caller changes each round. Print the same set again from its set number when cards wear out, so the answer slips still match.',
        ], []],
        ['Markers for small hands', [
            'Use flat counters that do not roll: paper squares, buttons, or small tiles. See-through counters let children still read the word underneath, which helps when the winner reads the line back.',
        ], []],
    ],
];
