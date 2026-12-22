<?php

// Anniversary bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Words of a wedding anniversary party; the second list is everyday married life. Only the three best-known
// traditional gift years (paper, silver, gold) are named in the text.

return [
    'title' => 'Anniversary Bingo: Free Printable Party Cards',
    'description' => 'Free printable anniversary bingo cards for a 25th, 50th or any year: wedding photo, first dance, love story and more. Every card different, names on top.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Anniversary Bingo Cards',
    'lead' => 'A game for a wedding anniversary party: 46 anniversary words are in the box, from the old wedding photo to the second first dance, and every guest gets a different card.',
    'start' => 'anniversary',
    'count' => 30,
    'first' => [],
    'lists' => [
        'anniversary' => ['Anniversary party', ['Wedding photo', 'Wedding album', 'Wedding dress', 'Love story', 'How they met', 'First date',
            'The proposal', 'Wedding day memory', 'Honeymoon story', 'First home', 'First dance again', 'Their song', 'Slow dance',
            'Renewal of vows', 'Toast', 'Speech by a child', 'Speech by a friend', 'Happy tears', 'Kiss', 'Holding hands', 'Anniversary cake',
            'Cake topper', 'Flowers', 'Candles', 'Silver', 'Gold', 'Ring', 'Card', 'Gift', 'Slide show', 'Then-and-now photo',
            'Old friends', 'Bridesmaid from the wedding', 'Best man from the wedding', 'Children', 'Grandchildren', 'Family photo',
            'Guest book', 'Advice for a long marriage', 'Inside joke', 'Pet name', 'Finishing each other\'s sentences', 'Funny story',
            'Dance floor', 'Thank-you speech', 'Many more years'], 'Anniversary Bingo'],
        'anniversary-life' => ['Married life', ['Morning coffee', 'Grocery list', 'Date night', 'Road trip', 'Thermostat', 'Remote control',
            'Snoring', 'Blanket hog', 'Whose turn to cook', 'Dishes', 'Laundry', 'Lawn mowing', 'Lost keys', 'Asking for directions',
            'Holiday at the in-laws', 'Shared closet', 'Favorite chair', 'Sunday drive', 'Garden', 'Porch swing', 'Crossword',
            'Evening walk', 'Recipe box', 'Photo on the fridge', 'Honey-do list', 'Leftovers', 'Movie night', 'Good-night kiss'],
            'Married Life Bingo'],
    ],
    'steps' => [
        ['Planning the anniversary game', [
            'The anniversary list is in the box. Add the couple\'s own story: the town where they met, the year of the wedding, their song, the names of the children.',
            'Type the couple\'s names and the number of years in the title, and set the number of cards to the guest count.',
            'Press Print. For a 50th with many older guests, switch on Large print.',
        ]],
        ['At the anniversary party', [
            'Hand out the cards before the speeches and the slide show begin.',
            'Guests mark a square when the word is spoken or the thing is shown.',
            'The first full line wins; ask the couple to present the prize together.',
        ]],
    ],
    'faq' => [
        ['What is anniversary bingo?',
            'A party game for a wedding anniversary. The squares hold the things such a party is made of: the wedding photo, how they met, their song, a speech by a child. Guests mark them during the speeches and the slide show, and the first full line wins.'],
        ['How do I make anniversary bingo for a 50th anniversary?',
            'Keep the list on this page and add fifty years of the couple\'s life: homes, jobs, trips, the car they drove on their honeymoon. Gold is the traditional gift of the 50th year, silver of the 25th and paper of the first, so a gold pen for marking or gold-wrapped chocolates as markers suit a 50th well.'],
        ['Can the couple play their own anniversary bingo?',
            'Yes, and they often enjoy it most. Give each of them a card. For a round of the Married life list, the couple can be the callers: one reads a word, and the other says who in the house it belongs to, which is where the laughter comes from.'],
        ['Does anniversary bingo work for a small dinner at home?',
            'Yes. With six or eight people at one table, use 3 × 3 cards and call the words between courses. The game also works for two: the couple marks a shared card through an anniversary trip, one square for each small tradition kept.'],
        ['What is a good prize at an anniversary party?',
            'A framed print of the then-and-now photo, a box of chocolates, a bottle of something to toast with, or a potted rose. At a large party, a prize for each table keeps more guests in the game.'],
    ],
    'guide' => [
        ['Turning a love story into a game', [
            'An anniversary party is about a story that most guests know only in part. The children know the family years; the old friends know the wedding; the neighbors know the present. Bingo squares made from that story let each group hear the parts they missed, and the game gives the speeches an attentive room.',
        ], []],
        ['Rounds for an anniversary party', [], [
            ['Story round', 'the main list, marked during the speeches and the photo slide show.'],
            ['Married life round', 'the second list, called by the couple with a comment on each word.'],
            ['Trivia round', 'facts about the couple typed into the box; the couple\'s children read them as questions.'],
            ['Decades round', 'one word for each year or decade of the marriage: a house, a car, a trip, a birth.'],
        ]],
        ['Gathering the couple\'s details', [
            'If the party is a surprise, ask the children, a sibling and one old friend for ten memories each, and check dates against the wedding album. Leave out anything sad or private. A list of thirty details from the couple\'s own life, mixed with the general words, is enough to make every card feel written for them.',
        ], []],
    ],
];
