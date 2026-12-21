<?php

// Easter bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Plain Easter and spring words; the second list keeps to spring only, for classrooms that prefer it. No brand names.

return [
    'title' => 'Easter Bingo: Free Printable Cards for Kids',
    'description' => 'Free printable Easter bingo cards with 48 words: eggs, bunny, basket, chicks, lilies and more. Up to 100 different cards for a class, church or family.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Easter Bingo Cards',
    'lead' => 'For the egg hunt, the classroom or Sunday lunch: 48 Easter words are in the box, from eggs and bunny to lilies and hot cross buns, and every player gets a different card.',
    'start' => 'easter',
    'count' => 24,
    'first' => [],
    'lists' => [
        'easter' => ['Easter', ['Easter egg', 'Bunny', 'Basket', 'Egg hunt', 'Chick', 'Lamb', 'Easter lily', 'Jelly beans', 'Chocolate bunny',
            'Easter bonnet', 'Tulip', 'Daffodil', 'Carrot', 'Church', 'Cross', 'Sunrise service', 'Hot cross buns', 'Ham', 'Palm Sunday',
            'Good Friday', 'Easter Sunday', 'Egg dye', 'Pastel colors', 'Basket grass', 'Duckling', 'Butterfly', 'Nest', 'Hen', 'Egg rolling',
            'Parade', 'Sunday best', 'Bunny ears', 'Cotton tail', 'Plastic eggs', 'Golden egg', 'Candy', 'Garden', 'Brunch', 'Deviled eggs',
            'Carrot cake', 'Family', 'Spring', 'Bow tie', 'Ribbon', 'Hymn', 'Bells', 'Marshmallow chick', 'Egg carton'], 'Easter Bingo'],
        'spring' => ['Spring', ['Flower', 'Tulip', 'Daffodil', 'Butterfly', 'Bee', 'Ladybug', 'Robin', 'Nest', 'Egg', 'Chick', 'Duckling', 'Lamb',
            'Bunny', 'Rain', 'Umbrella', 'Rain boots', 'Puddle', 'Rainbow', 'Sun', 'Cloud', 'Kite', 'Garden', 'Seeds', 'Watering can', 'Worm',
            'Frog', 'Tadpole', 'Grass', 'Blossom', 'Picnic', 'Bicycle', 'Caterpillar'], 'Spring Bingo'],
    ],
    'steps' => [
        ['Make the cards', [
            'The Easter word list is already in the box. For a public school classroom, choose the Spring list under Start from a list.',
            'For small children choose 3 × 3 cards and 1 card to a page; for a family or a church group 5 × 5 and 2 to a page.',
            'Type the number of players and press Print. The caller\'s sheet comes after the cards.',
        ]],
        ['Play', [
            'Cut the caller\'s sheet into slips and put one inside each plastic egg.',
            'A child opens an egg and reads the word, or shows it to an adult to read.',
            'Players cover the word if they have it. The first full line wins.',
        ]],
    ],
    'faq' => [
        ['What is Easter bingo?',
            'Bingo with Easter words in the squares in place of numbers: Easter egg, bunny, basket, chick, lily. The caller draws a word, and players cover it on their cards. It works for a classroom, a Sunday school, an egg hunt party or the family table.'],
        ['Is there a version without religious words?',
            'Yes. Choose the Spring list under Start from a list for 32 words about the season only, or delete lines such as church, cross and Good Friday from the Easter list. For a Sunday school, do the opposite and add the words of the Easter story.'],
        ['How do I use plastic eggs to call the game?',
            'Print the caller\'s sheet, cut the words apart and fold one into each plastic egg. Put the eggs in a basket and let the children take turns choosing one to open. The opened slips are your record for checking the winning card.'],
        ['What markers and prizes suit Easter bingo?',
            'Jelly beans are the usual marker, and players eat them at the end. Paper dots or buttons work where candy is not wanted. For prizes, a filled egg, a small chocolate, stickers, or first choice from the basket.'],
        ['When is Easter?',
            'Easter Sunday moves from year to year: in Western churches it falls between March 22 and April 25. Orthodox churches often keep it on a later date. Check a calendar for the year you are planning.'],
    ],
    'guide' => [
        ['A game for after the egg hunt', [
            'An egg hunt is over in minutes, and the children are left with baskets of candy and plenty of energy. Bingo brings them back to the table, uses the jelly beans they just found as markers, and lets the youngest play beside the oldest.',
        ], []],
        ['Easter bingo for different groups', [], [
            ['Preschool', '3 × 3 cards, one to a page, and hold up a picture or the real thing for each word.'],
            ['Elementary class', 'the Spring list with 4 × 4 cards; the winner names the season\'s signs in the winning line.'],
            ['Sunday school', 'add the words of the Easter story to the box and retell the story as each is drawn.'],
            ['Family lunch', 'grandparents and children share a card, and the prize is the golden egg.'],
        ]],
        ['Printing for a church or community event', [
            'One set holds up to 100 different cards, each with its set and card number. Print on pastel paper with the Ink saver design to keep the cost down, and collect the cards at the end for next year.',
        ], []],
    ],
];
