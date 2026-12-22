<?php

// 100 days of school bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The 100th day falls on a different date in every school, so the page gives no date. No brand names of toys or snacks.

return [
    'title' => '100 Days of School Bingo: Free Printable Cards',
    'description' => 'Free printable 100 days of school bingo cards: one hundred, counting by tens, a hundred chart, ten frames and more. A different card for every student.',
    'view' => 'printables.bingo-card-generator',
    'h1' => '100 Days of School Bingo Cards',
    'lead' => 'A game for the 100th day of the school year: 46 words about counting to one hundred and the day\'s activities are in the box, and every student gets a different card.',
    'start' => 'hundred-days',
    'count' => 30,
    'first' => [],
    'lists' => [
        'hundred-days' => ['100th day of school', ['One hundred', 'Hundred chart', 'Counting by ones', 'Counting by fives', 'Counting by tens',
            'Ten frames', 'Tally marks', 'Number line', 'Ten groups of ten', 'One hundred pennies', 'Ten dimes', 'One dollar',
            'Paper chain', 'Crown', 'Badge', 'Poster', 'Collection', 'Buttons', 'Beads', 'Stickers', 'Paper clips', 'Craft sticks',
            'Cotton balls', 'Dried beans', 'Pasta shapes', 'Cereal necklace', 'Snack mix', 'One hundred steps', 'One hundred seconds',
            'Jumping jacks', 'One hundred words', 'One hundred books', 'Building blocks', 'Paper cups', 'Tower', 'Puzzle',
            'Dressed as 100 years old', 'Gray hair', 'Glasses', 'Cane', 'Bow tie', 'Shawl', 'Calendar', 'Teacher', 'Classmates',
            'Smarter'], '100 Days Bingo'],
        'tens-to-hundred' => ['Numbers to 100', ['5', '10', '15', '20', '25', '30', '35', '40', '45', '50', '55', '60', '65', '70', '75',
            '80', '85', '90', '95', '100', '1', '2', '11', '22', '33', '44', '66', '99'], 'Count to 100 Bingo'],
    ],
    'steps' => [
        ['Before the 100th day', [
            'The 100th day list is in the box. Add the things your class is doing that day (your collection items, your snack) one per line, and remove what you are not doing.',
            'Set the number of cards to your class size and add two spares.',
            'Press Print. The caller\'s sheet is for you or for a student helper.',
        ]],
        ['Play on the day', [
            'Give each student a card and counters. Ten counters each is a nice touch: ten students make one hundred.',
            'Call a word, or show the thing itself, and let students cover the square.',
            'The first line wins. Ask the winner to read the line back to the class.',
        ]],
    ],
    'faq' => [
        ['What is 100 days of school bingo?',
            'Bingo for the 100th day of the school year. The squares hold words from the day in place of numbers: one hundred, hundred chart, counting by tens, paper chain, crown. It is one more station or whole-class game for a day that is all about the number 100.'],
        ['When is the 100th day of school?',
            'It depends on your school. Count the days students have attended since the first day; weekends, holidays, breaks and snow days do not count. In many schools it lands in late January or in February, but your own calendar is the only sure answer.'],
        ['Which grades play 100th day bingo?',
            'Mostly kindergarten, first grade and second grade, where counting to 100 and place value are part of the year\'s math. Pre-K classes can play with the small 3 × 3 card and pictures shown by the teacher.'],
        ['How do I use the numbers list on 100th day bingo cards?',
            'Choose the list "Numbers to 100" and call the numbers as small problems that fit your class: "ten more than 40", "five fives", "one less than 100". Students cover the answer. It turns the game into skip-counting practice.'],
        ['Can I send 100 days of school bingo home?',
            'Yes. Print one card per child and ask families to mark the squares as a home activity: count 100 steps, find 100 of something, read 100 words. The child brings the card back when a line is full.'],
    ],
    'guide' => [
        ['Why classes mark the 100th day', [
            'By the 100th day young students have counted the days of school one by one, often with a straw or a stick added each morning and bundled in tens. The day is a party for that count and a natural lesson in tens and ones.',
            'Common activities are bringing a collection of 100 small things, making a necklace of 100 pieces of cereal, building with 100 cups, and coming dressed as a person who is 100 years old. The bingo list uses the words of those activities.',
        ], []],
        ['Ways to run the 100th day game', [], [
            ['Station game', 'a small group plays at one table with an aide as caller while other groups rotate through the counting stations.'],
            ['Show and cover', 'the teacher shows the object (ten dimes, a ten frame) without saying the word, and students name it before they cover it.'],
            ['Hundred markers', 'the class shares exactly 100 counters; when they are all on the cards, the game ends and everyone counts them back by tens.'],
        ]],
        ['Prizes for the 100th day', [
            'Keep them in the theme: a sticker that says 100, a pencil, a bookmark, or the right to lead the class in counting to 100 by tens. A whole-class reward, such as 100 seconds of free dance, means nobody leaves empty-handed.',
        ], []],
    ],
];
