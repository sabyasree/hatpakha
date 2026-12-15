<?php

// D432 Classroom bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The sight words are the Dolch lists (Edward W. Dolch, "Problems in Reading", 1948): first grade 41 words, second grade
// 46 words; the pre-primer and primer lists are the generator's own. The multiplication list is every different answer
// in the 1 to 10 times tables (42 numbers), worked out, not typed: see the test.

$products = [];
for ($a = 1; $a <= 10; $a++) {
    for ($b = 1; $b <= 10; $b++) {
        $products[$a * $b] = (string) ($a * $b);
    }
}
ksort($products);

return [
    'title' => 'Classroom Bingo: Sight Words, Math Facts & Vocabulary',
    'description' => 'Free classroom bingo cards: Dolch sight words, multiplication facts or your own vocabulary words. A different card for every student, up to 100.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Classroom Bingo Cards',
    'lead' => 'Bingo for the whole class: Dolch sight words from pre-primer to second grade, multiplication facts, or your own vocabulary list. Every student gets a different card, and the set number lets you print the same cards again next week.',
    'start' => 'first',
    'count' => 30,
    'first' => ['preprimer', 'primer'],
    'lists' => [
        'first' => ['Sight words: first grade', ['after', 'again', 'an', 'any', 'as', 'ask', 'by', 'could', 'every', 'fly', 'from', 'give',
            'going', 'had', 'has', 'her', 'him', 'his', 'how', 'just', 'know', 'let', 'live', 'may', 'of', 'old', 'once', 'open', 'over',
            'put', 'round', 'some', 'stop', 'take', 'thank', 'them', 'then', 'think', 'walk', 'were', 'when'], 'Sight Word Bingo'],
        'second' => ['Sight words: second grade', ['always', 'around', 'because', 'been', 'before', 'best', 'both', 'buy', 'call', 'cold',
            'does', 'don\'t', 'fast', 'first', 'five', 'found', 'gave', 'goes', 'green', 'its', 'made', 'many', 'off', 'or', 'pull', 'read',
            'right', 'sing', 'sit', 'sleep', 'tell', 'their', 'these', 'those', 'upon', 'us', 'use', 'very', 'wash', 'which', 'why', 'wish',
            'work', 'would', 'write', 'your'], 'Sight Word Bingo'],
        'times' => ['Multiplication answers', array_values($products), 'Multiplication Bingo'],
    ],
    'steps' => [
        ['Make the class set', [
            'The first grade sight words are already in the box. Press another list (pre-primer to second grade, or multiplication answers), or paste your own words, one per line.',
            'Set the number of cards to your class size. Every card is different, so neighbours cannot copy.',
            'Choose 1 card to a page for kindergarten and first grade, 2 or 4 for older students. Write the set number down to print the same set again.',
        ]],
        ['Play in class', [
            'Call each word (or a math fact) from the caller\'s sheet; students cover the square with a counter.',
            'A student with a full line says "Bingo!" and reads the covered squares back to you: that reading is the practice.',
            'Check them against the ticked caller\'s sheet, then clear the cards and play again.',
        ]],
    ],
    'faq' => [
        ['How do you play bingo in the classroom?',
            'Give each student a different card and a handful of counters. The teacher (or a student) calls words from the caller\'s sheet, and students cover each one they find. The first with a full row, column or diagonal says "Bingo!" and reads the covered words aloud, so the class hears them again while the card is checked.'],
        ['What are Dolch sight words?',
            'Lists of common words that young readers should know on sight, put together by Edward W. Dolch in the 1930s and 1940s. They are grouped by level: pre-primer (40 words), primer (52), first grade (41), second grade (46) and third grade. This page has the first four lists ready to print as bingo.'],
        ['How do you play multiplication bingo?',
            'Choose the Multiplication answers list: the cards then hold answers such as 24, 42 and 63. The teacher calls a fact ("six times seven") and students work it out and cover 42. Many answers come from more than one fact (24 is 3 × 8 and 4 × 6), so you can call it either way. Tick the answer on the caller\'s sheet and note the fact you used.'],
        ['How many bingo cards do I need for my class?',
            'One per student, plus one or two spare. Type your class size in Number of cards; the page makes up to 100 cards in one set, all different, so it also works for a whole grade.'],
        ['Can I reuse classroom bingo cards?',
            'Yes. Slip the cards into clear sheet protectors and students can mark them with dry-erase markers, or use counters on the paper. To print the very same cards again, type the set number printed at the bottom of each card into the page.'],
        ['How do I make vocabulary bingo?',
            'Paste the unit\'s vocabulary words into the box, one per line, and title the cards. Read out a definition instead of the word, and students find the word that fits. A 5 × 5 card needs at least 24 words; for a shorter list choose 4 × 4 (16 words) or 3 × 3 (8 words).'],
    ],
    'guide' => [
        ['Sight word bingo', [
            'The four Dolch lists on this page run from pre-primer to second grade. For early readers, hold up the word card as you say it, so they match the letters; once they are reading, only say the word, so they have to recognise it on their own. Cut the caller\'s sheet into word cards and draw them from a cup.',
            'For a class that is ready to move on, paste two lists together. The cards then mix words they know with new ones.',
        ], []],
        ['Math facts bingo', [
            'The Multiplication answers list holds every different answer in the 1 to 10 times tables: 42 numbers, from 1 to 100. Call the fact, not the answer. A student who covers a square has done the sum in their head.',
            'Make your own sets the same way. For addition to 20, type the numbers 0 to 20 and choose 4 × 4 cards (they need 16). For place value, type numbers such as 340 and read them as "three hundreds and four tens".',
        ], []],
        ['Bingo for any subject', [], [
            ['Vocabulary', 'read the definition; students cover the word.'],
            ['Spanish or French', 'say the English word; students cover the word in the new language.'],
            ['States and capitals', 'put the capitals on the cards and call the state.'],
            ['Science', 'describe the planet, the animal group or the part of a plant; students find its name.'],
        ]],
        ['Running it smoothly', [
            'Agree on the winning pattern before the first call. A single line keeps a young class playing; four corners or a full card makes a longer game for older students. Let the winner call the next round. When students mark with counters, the same printed cards last a whole term.',
        ], []],
    ],
];
