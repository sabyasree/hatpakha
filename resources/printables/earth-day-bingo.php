<?php

// Earth Day bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Earth Day is April 22 every year. The second list is things a person can do, for a week-long challenge card.

return [
    'title' => 'Earth Day Bingo: Free Printable Cards',
    'description' => 'Free printable Earth Day bingo cards for April 22: recycle, compost, plant a tree, save water and more. A different card for every student or family.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Earth Day Bingo Cards',
    'lead' => 'A game for April 22 that teaches the words as it goes: 46 Earth Day words are in the box, from recycle and compost to pollinator and solar panel, and every player gets a different card.',
    'start' => 'earth-day',
    'count' => 30,
    'first' => [],
    'lists' => [
        'earth-day' => ['Earth Day', ['Earth', 'Recycle', 'Reduce', 'Reuse', 'Compost', 'Plant a tree', 'Save water', 'Clean air', 'Ocean',
            'River', 'Forest', 'Rainforest', 'Wetland', 'Desert', 'Coral reef', 'Habitat', 'Wildlife', 'Pollinator', 'Bee', 'Butterfly',
            'Earthworm', 'Soil', 'Seeds', 'Garden', 'Native plants', 'Litter', 'Trash pickup', 'Recycling bin', 'Paper', 'Glass',
            'Metal can', 'Plastic bottle', 'Cloth bag', 'Water bottle', 'Lunch box', 'Solar panel', 'Wind turbine', 'Bicycle', 'Walking',
            'Bus', 'Carpool', 'Light switch', 'Faucet', 'Rain barrel', 'Park', 'Planet'], 'Earth Day Bingo'],
        'green-actions' => ['Things I can do', ['Turn off the lights', 'Turn off the faucet', 'Take a short shower', 'Pick up litter',
            'Sort the recycling', 'Use both sides of paper', 'Bring a water bottle', 'Pack a no-waste lunch', 'Walk or bike',
            'Plant a seed', 'Water a plant', 'Feed the birds', 'Start a compost bin', 'Donate old toys', 'Donate old clothes',
            'Borrow a library book', 'Fix something broken', 'Use a cloth bag', 'Unplug a charger', 'Eat leftovers',
            'Read about an animal', 'Draw a nature poster', 'Spend an hour outside', 'Learn a tree\'s name', 'Watch a sunset',
            'Thank a park worker', 'Share a ride', 'Make art from scrap'], 'Earth Week Challenge'],
    ],
    'steps' => [
        ['Print without waste', [
            'The Earth Day list is in the box. Add local words, such as the name of your river or park, one per line.',
            'Set the number of cards to the number of players. Choose two or four cards to a page, and print on the back of used paper if you have it.',
            'Press Print and keep the caller\'s sheet.',
        ]],
        ['Play the game', [
            'Give out the cards with markers that are not thrown away afterward: pebbles, bottle caps or scraps of used paper.',
            'The caller reads a word and asks the group what it means before anyone covers it.',
            'The first full line wins. Collect the cards and the markers for the next class.',
        ]],
    ],
    'faq' => [
        ['What is Earth Day bingo?',
            'Bingo with words about caring for the planet in the squares: recycle, compost, habitat, pollinator, solar panel. Classes, scout groups, libraries and families play it on or around Earth Day as an easy way into the subject.'],
        ['When is Earth Day?',
            'Earth Day is April 22 every year. The first one was held in the United States in 1970. Many schools spread their activities over the whole week when the day falls on a weekend.'],
        ['How do I use the Earth Day challenge list?',
            'Choose the list "Things I can do" and print one card per student or family. In place of a caller, each square is an action: turn off the lights, pick up litter, plant a seed. A square is marked when the action is done, and a full line is brought back at the end of the week.'],
        ['What grades is Earth Day bingo for?',
            'The word game suits grades one to five; younger children can play with a 3 × 3 card and pictures. The challenge card works for any age, adults included, and is a common take-home activity.'],
        ['How can I play Earth Day bingo without wasting paper?',
            'Print four cards to a page on the blank side of used paper, slip the cards into sheet protectors or laminate them once, and mark with pebbles or bottle caps so that the same set is used year after year.'],
    ],
    'guide' => [
        ['Earth Day bingo as a lesson', [
            'Many of the words on the card are new to young children: habitat, pollinator, compost, wetland. Playing bingo with them means each word is heard, read and talked about once, which is a gentle start to a science unit.',
            'Let the group guess the meaning before you explain it. Keep the tone practical: what the word is, and one small thing a person can do about it.',
        ], []],
        ['Three ways to play on Earth Day', [], [
            ['Word game', 'the teacher calls the words and the class explains each one.'],
            ['Week challenge', 'families mark an action square each day from the "Things I can do" list.'],
            ['Cleanup bingo', 'on a litter pickup, type in the kinds of litter you expect (can, bottle, wrapper, bag) and mark each kind as it goes into the sack; gloves on, and adults handle anything sharp.'],
        ]],
        ['Prizes with no waste', [
            'A packet of seeds, a seedling in a paper cup, a pencil made from recycled paper or a turn at watering the class plants. Skip plastic trinkets on this day of all days.',
        ], []],
    ],
];
