<?php

// Reading bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// A challenge card, not a called game: each square is a way, a place or a kind of book to read. The second list
// is kinds of books only, for a genre challenge. No book titles, authors, series or characters are named.

return [
    'title' => 'Reading Bingo: Free Printable Challenge Cards',
    'description' => 'Free printable reading bingo cards: read under a blanket, read a book with a blue cover, read to a pet. A different challenge card for every student.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Reading Bingo Challenge Cards',
    'lead' => 'A reading challenge students fill in over a week or a month: each square is a place, a way or a kind of book to read, and they color it in when it is done.',
    'start' => 'reading-challenge',
    'count' => 30,
    'first' => [],
    'lists' => [
        'reading-challenge' => ['Reading challenges', ['Read under a blanket', 'Read with a flashlight', 'Read outside', 'Read in your pajamas',
            'Read to a pet or a stuffed animal', 'Read to someone younger', 'Read to a grown-up', 'Listen to someone read to you',
            'Read in a funny voice', 'Read before breakfast', 'Read for 20 minutes', 'Read two days in a row', 'Read at the library',
            'Read under a table', 'Read by a window', 'Read in the car or on the bus', 'A book with a blue cover', 'A book with a red cover',
            'A book with an animal on the cover', 'A book with a one-word title', 'A book with no pictures', 'A book with no words',
            'A book with a map inside', 'A book that makes you laugh', 'A book about a real person', 'A book about animals', 'A book about space',
            'A book about sports', 'A book set in another country', 'A book set long ago', 'A poem', 'A recipe', 'A comic or graphic novel',
            'A magazine article', 'A fairy tale', 'A mystery', 'A book a friend picked for you', 'A book your teacher picked',
            'A book you have read before', 'A book from a series', 'The first chapter of a new book', 'A whole book in one day',
            'A book older than you are', 'A book published this year', 'A book with a number in the title', 'A book with a color in the title',
            'Read the back cover first', 'Tell a friend about a book'], 'Reading Bingo'],
        'reading-kinds' => ['Kinds of books', ['Mystery', 'Fantasy', 'Science fiction', 'Fairy tale', 'Folktale', 'Fable', 'Myth', 'Tall tale',
            'Poetry', 'Biography', 'Autobiography', 'History', 'Science book', 'Animal book', 'Sports book', 'Graphic novel', 'Picture book',
            'Chapter book', 'Adventure', 'Funny book', 'Realistic fiction', 'Historical fiction', 'How-to book', 'Cookbook', 'Atlas',
            'Dictionary', 'Play', 'Short stories'], 'Genre Bingo'],
    ],
    'steps' => [
        ['Print the challenge', [
            'The reading challenges are already in the box. Take out any square your students cannot do (no pets at home, no car ride) and add ones that fit your class library.',
            'Type your class size, and choose 1 card to a page so the squares are big enough to color or to write a book title in.',
            'Turn off the caller\'s sheet: a challenge card has no caller.',
        ]],
        ['Run the challenge', [
            'Send the card home, or keep it in the reading folder. Set the dates: one week for a single line, a month for the whole card.',
            'A student who finishes a square colors it in and writes the title of the book on the line or on the back.',
            'A full line earns a small reward; a full card earns a bigger one.',
        ]],
    ],
    'faq' => [
        ['What is reading bingo?',
            'A card of small reading challenges in place of numbers. A square might say "read under a blanket", "a book with a blue cover" or "read to someone younger". Students do the challenges in any order and mark each square when it is finished, aiming for a line or for the whole card.'],
        ['How is a reading challenge card different from called bingo?',
            'Nobody calls anything out. Each student works through their own card over days or weeks, at home and at school. That is why the page gives every student a different mix of squares: students compare cards and get ideas from each other, but nobody can simply copy a neighbor\'s finished card.'],
        ['How long should a reading bingo challenge last?',
            'A line of five squares fits into a school week. A full 5 × 5 card has 24 challenges, which suits a month or a grading period. For a short break, print 3 × 3 cards: eight challenges and the free square.'],
        ['How do I check that students really did the reading?',
            'Ask for the book title in or beside each square, and a parent\'s initials for squares done at home. A short talk works better than a signature: when a student hands in a line, ask about one book in it.'],
        ['What rewards work for reading bingo?',
            'Rewards tied to reading keep the point of the challenge: a bookmark, first pick from the new library books, extra read-aloud time for the class, or the chance to recommend a book to everyone. A class goal, such as 100 squares between you, lets every reader add to the total.'],
        ['Can one book count for two squares?',
            'Decide before you start and tell the class. Allowing one book to cover a "where" square and a "what" square (a mystery read under a blanket) is fair and keeps slower readers in the game. Letting one book cover three or four squares makes the card too easy.'],
    ],
    'guide' => [
        ['What makes a good reading square', [
            'The squares on this page are of three kinds: where or how to read (under a blanket, with a flashlight, to a pet), what the book looks like (a blue cover, a one-word title, a map inside) and what kind of book it is (a mystery, a poem, a book about a real person). A card that mixes all three gives every reader some squares that are easy tonight and some that send them to a shelf they have not tried.',
            'Avoid squares that depend on reading level or speed, such as a page count. A challenge card is meant to widen what students read, and every student should be able to finish it.',
        ], []],
        ['Ways to use the card', [], [
            ['Homework', 'one square a night in place of a reading log; the card is the log.'],
            ['Library visit', 'students take the card to the shelves and hunt for covers, titles and kinds of books.'],
            ['Reading buddies', 'older and younger students share a card and finish the read-aloud squares together.'],
            ['Family reading night', 'families fill one card between them, with a parent or grandparent counting as a reader.'],
        ]],
        ['A genre challenge for older readers', [
            'For fourth grade and up, choose the Kinds of books list. Each square names a genre, from mystery and myth to biography and atlas, and students write the title they read for it. A line across the card then means five different kinds of book, which is a clear and fair goal for a grading period.',
        ], []],
    ],
];
