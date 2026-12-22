<?php

// Alphabet bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The opening list has the 26 letter pairs (Aa to Zz) and one plain word for each letter, 52 squares in all, so
// 5 x 5 cards differ in what they hold. The other two lists are the capital and the small letters alone.

$pairs = $capitals = $small = [];
foreach (range('A', 'Z') as $letter) {
    $pairs[] = $letter.strtolower($letter);
    $capitals[] = $letter;
    $small[] = strtolower($letter);
}
$words = ['apple', 'ball', 'cat', 'dog', 'egg', 'fish', 'goat', 'hat', 'igloo', 'jam', 'kite', 'lion', 'moon', 'nest', 'octopus', 'pig',
    'queen', 'rain', 'sun', 'tree', 'umbrella', 'van', 'web', 'x-ray', 'yarn', 'zebra'];

return [
    'title' => 'Alphabet Bingo: Free Printable Letter Cards',
    'description' => 'Free alphabet bingo for preschool and kindergarten: letters Aa to Zz and a first word for each. Capital or small letters, a different card per child.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Alphabet Bingo Cards',
    'lead' => 'Letter bingo for children who are learning their ABCs: the box holds the 26 letters from Aa to Zz and a first word for each one, from apple to zebra.',
    'start' => 'abc-letters-words',
    'count' => 24,
    'first' => [],
    'lists' => [
        'abc-letters-words' => ['Letters and first words', [...$pairs, ...$words], 'Alphabet Bingo'],
        'abc-capitals' => ['Capital letters', $capitals, 'ABC Bingo'],
        'abc-small' => ['Small letters', $small, 'abc Bingo'],
    ],
    'steps' => [
        ['Choose the letters', [
            'The letters and first words are in the box. For letters only, choose Capital letters or Small letters under Start from a list.',
            'To practice a few letters at a time, delete the others from the box and choose 3 × 3 cards, which need eight squares.',
            'Print 1 card to a page: large letters are easier for young children to tell apart.',
        ]],
        ['Play with young children', [
            'Draw a slip, say the letter name and show the slip. For a word slip, say the word and stretch its first sound.',
            'Children cover the square. Walk around and look at the cards rather than waiting for a shout.',
            'Play until every child has a line, so nobody leaves the rug without a win.',
        ]],
    ],
    'faq' => [
        ['How do you play alphabet bingo?',
            'Each child gets a card of letters and a few counters. The caller draws a letter, says its name and holds it up. Children find the letter on their card and cover it. The first to cover a line says "Bingo!" and names the letters in the line. With very young children, keep playing until everyone has a line.'],
        ['What age is alphabet bingo for?',
            'From about three or four years old, when children start to notice letters, through kindergarten and into first grade for review. Three-year-olds do best with a 3 × 3 card and letters they already know from their own name; by kindergarten most children can manage a 4 × 4 card.'],
        ['Should I use capital letters or small letters?',
            'Many children learn capitals first because the shapes are easier to tell apart, and this page has a list of each. The opening list prints both together, as Aa or Bb, which suits children who are matching the two forms. For a matching game, print small-letter cards and call by showing a capital.'],
        ['Why are there words on the alphabet cards?',
            'The alphabet has 26 letters and a 5 × 5 card has 24 squares, so cards made from letters alone would all hold nearly the same letters. Adding one simple word for each letter gives 52 squares to draw from, and it lets you call by sound: "a word that starts like buh" sends children looking for ball.'],
        ['How can I use alphabet bingo to teach letter sounds?',
            'Call the sound in place of the name: say "mmm" and let children find Mm or moon. Or hold up an object from the room and ask for its first letter. After a child covers a square, ask the group for one more word that starts the same way.'],
    ],
    'guide' => [
        ['Four ways to call a letter', [], [
            ['By name', 'say "B" and show the slip: the simplest game, for children who are still learning the names.'],
            ['By sound', 'say the sound the letter makes; children find the letter or the word that starts with it.'],
            ['By a word', 'say "ball" and ask which letter it starts with, without showing the slip.'],
            ['By shape', 'hold up a capital letter and let children cover the small letter on a small-letter card.'],
        ]],
        ['Start from the letters children know', [
            'A card of 24 unknown letters is too much for a beginner. Start with the letters in the children\'s own names and a few that look very different from each other, such as O, X, S and M. Add two or three letters each week and keep the old ones in the box, so every game is mostly review with a little that is new.',
            'Letters that are easily mixed up, such as b and d or p and q, are best introduced in different weeks and brought together on one card only later.',
        ], []],
        ['Markers and quiet play', [
            'Large buttons, pom-poms or squares of colored paper are easy for small fingers to pick up. For a quiet version at a table, give a child one card and the cut-up caller\'s slips: they turn over a slip, find its match on the card and place the slip on top, with no calling at all.',
        ], []],
    ],
];
