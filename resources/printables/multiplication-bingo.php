<?php

// Multiplication bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The squares hold answers (products); the teacher calls the facts. The generator prints one list on both the cards
// and the caller's sheet, so the caller's sheet lists the answers and the page explains how to turn each into a fact.
// Every list is worked out here, not typed.

$answers = function (array $tables, int $upTo): array {
    $found = [];
    foreach ($tables as $a) {
        for ($b = 1; $b <= $upTo; $b++) {
            $found[$a * $b] = (string) ($a * $b);
        }
    }
    ksort($found);

    return array_values($found);
};

return [
    'title' => 'Multiplication Bingo: Free Printable Cards',
    'description' => 'Free multiplication bingo cards for the 1 to 12 times tables. Squares hold the answers, you call the facts. A different card for every student, up to 100.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Multiplication Bingo Cards',
    'lead' => 'Times tables practice as a game: the squares hold answers such as 36, 56 and 144, the teacher calls the fact, and students have to multiply before they can cover anything.',
    'start' => 'mult-12',
    'count' => 30,
    'first' => [],
    'lists' => [
        'mult-12' => ['Answers: 1 to 12 times tables', $answers(range(1, 12), 12), 'Multiplication Bingo'],
        'mult-10' => ['Answers: 1 to 10 times tables', $answers(range(1, 10), 10), 'Multiplication Bingo'],
        'mult-2-5-10' => ['Answers: 2, 5 and 10 times tables', $answers([2, 5, 10], 12), 'Times Tables Bingo'],
    ],
    'steps' => [
        ['Pick the tables', [
            'The answers to the 1 to 12 times tables are in the box. For students who are starting out, choose the 2, 5 and 10 list; for facts up to 10 × 10, choose the 1 to 10 list.',
            'To practice one table, clear the box and type its answers, one per line: for the 7s, type 7, 14, 21 and so on. Add a second table to reach the 16 answers a 4 × 4 card needs.',
            'Set the number of cards to your class size and print. The caller\'s sheet lists every answer with a box to tick.',
        ]],
        ['Call facts, not answers', [
            'Pick an answer from the caller\'s sheet, think of a fact that makes it and say only the fact: for 56, say "seven times eight".',
            'Students multiply and cover the answer if it is on their card. Tick the answer on your sheet and write the fact beside it.',
            'When a student calls "Bingo!", they say a fact for each covered square in the line.',
        ]],
    ],
    'faq' => [
        ['How does multiplication bingo work?',
            'The cards hold answers, such as 24, 45 and 72. The teacher calls a multiplication fact, such as "nine times eight", and students work out the answer and cover 72 if they have it. The first student to cover a full line wins, after reading the line back with a fact for each square.'],
        ['Why does the caller\'s sheet show answers and not facts?',
            'The page prints the same list on the cards and on the caller\'s sheet, and the cards must show the answers. To call, look at an answer on the sheet and say a fact that makes it. Writing the fact next to the ticked answer gives you a record for checking the winner. Many answers can be called more than one way: 24 is 2 × 12, 3 × 8 and 4 × 6.'],
        ['How many different answers are in the times tables?',
            'The 1 to 12 times tables have 144 facts but only 59 different answers, because most answers appear more than once (6 × 4 and 4 × 6, or 3 × 12 and 6 × 6). The 1 to 10 tables have 42 different answers. The lists on this page are worked out by the page itself, so none is missing.'],
        ['What grade is multiplication bingo for?',
            'It suits students who have been taught the tables and now need to recall them quickly, often third and fourth grade, and older students who need review. Students who are still building the idea of multiplication can play with the 2, 5 and 10 list and a times table chart on the desk.'],
        ['Can I use it for division?',
            'Yes, with the same cards. Call a division fact whose answer is on the list: "forty-eight divided by six" for 8. The small answers from 1 to 12 are the ones you will use, so division rounds work best with the 1 to 10 or 1 to 12 list and 5 × 5 cards.'],
        ['How do I keep fast students from winning every round?',
            'Luck already helps, since nobody chooses their card. You can also call two facts with a pause between them and let everyone cover both, have the winner become the next caller, or play for a full card so the game lasts long enough for everyone to finish most squares.'],
    ],
    'guide' => [
        ['One answer, several facts', [
            'Some answers on the card come from only one pair of numbers: 49 is 7 × 7 and 121 is 11 × 11. Others can be reached several ways: 12 is 1 × 12, 2 × 6 and 3 × 4, and 36 is 3 × 12, 4 × 9 and 6 × 6. Use this on purpose. Call the fact your class finds hard, such as 7 × 8 or 6 × 9, more often than the easy way to the same kind of answer.',
            'After a round, ask which squares could have been covered by a different fact. Students start to see that 4 × 6 and 6 × 4 give one answer, and that turning a fact around halves what they have to remember.',
        ], []],
        ['Make it easier or harder', [], [
            ['Easier', 'the 2, 5 and 10 list, with a times table chart allowed and the fact written on the board as well as spoken.'],
            ['On level', 'the 1 to 10 list, facts spoken once, about five seconds to answer.'],
            ['Harder', 'the 1 to 12 list, or call the fact as a word problem: "six boxes with eight pencils in each".'],
            ['Mixed class', 'pairs share a card; one multiplies aloud and the other checks before covering.'],
        ]],
        ['A silent round', [
            'For a calm end to a lesson, do not speak at all. Write each fact on the board or hold it up on a card, count five seconds in your head and wipe it off. Students cover the answer without a word, and the winner raises a hand. It is also a fair way to play in a room with students who find a noisy game hard.',
        ], []],
    ],
];
