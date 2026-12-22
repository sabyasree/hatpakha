<?php

// Fall bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Season words only, no Halloween or Thanksgiving (each has its own page), so a class can use it from September on.

return [
    'title' => 'Fall Bingo: Free Printable Autumn Cards',
    'description' => 'Free printable fall bingo cards for a class, a harvest party or a senior group: leaves, acorn, pumpkin patch, apple cider and more. Ready to print.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Fall Bingo Cards',
    'lead' => 'An autumn game with no holiday in it, good from September to November: 46 fall words are in the box, from leaves and acorn to pumpkin patch and apple cider, and every player gets a different card.',
    'start' => 'fall',
    'count' => 30,
    'first' => [],
    'lists' => [
        'fall' => ['Fall', ['Leaves', 'Red leaf', 'Orange leaf', 'Yellow leaf', 'Rake', 'Leaf pile', 'Acorn', 'Squirrel', 'Pinecone', 'Pumpkin',
            'Pumpkin patch', 'Gourd', 'Corn maze', 'Hayride', 'Hay bale', 'Scarecrow', 'Apple', 'Apple picking', 'Apple cider',
            'Cider donut', 'Caramel apple', 'Pumpkin pie', 'Pumpkin spice', 'Sweater', 'Flannel shirt', 'Boots', 'Scarf', 'Jacket',
            'Football', 'Bonfire', 'Chili', 'Soup', 'Harvest', 'Tractor', 'Corn stalks', 'Dried corn', 'Chrysanthemums', 'Geese flying south',
            'Owl', 'Crow', 'Fog', 'First frost', 'School bus', 'Harvest moon', 'Crisp air', 'Early sunset'], 'Fall Bingo'],
        'orchard-farm' => ['Orchard and farm', ['Apple tree', 'Ladder', 'Bushel basket', 'Wagon', 'Cider press', 'Farm stand', 'Honey jar',
            'Jam', 'Squash', 'Colored corn', 'Popcorn', 'Barn', 'Silo', 'Rooster', 'Goat', 'Pony ride', 'Petting zoo', 'Wheelbarrow',
            'Pitchfork', 'Straw hat', 'Muddy boots', 'Pie stand', 'Kettle corn', 'Hot cider', 'Picnic table', 'Weighing scale',
            'Giant pumpkin', 'Dried flowers'], 'Orchard Bingo'],
    ],
    'steps' => [
        ['Print the fall cards', [
            'The fall list is in the box. Add what autumn looks like in your area (a local crop, a fair, a tree), one per line.',
            'Set the number of cards to the number of players and choose the card size.',
            'Press Print and keep the caller\'s sheet for the harvest party.',
        ]],
        ['Play at the harvest party', [
            'Hand out the cards with acorns, dried corn kernels or candy pumpkins as markers.',
            'The caller reads one word at a time and players cover it.',
            'The first full line wins; play again for an X or a full card.',
        ]],
    ],
    'faq' => [
        ['What is fall bingo?',
            'Bingo with autumn words in the squares in place of numbers: leaves, acorn, scarecrow, hayride, apple cider. Since there is no holiday in the list, it suits a public school harvest party, a church social, a library program or a senior center any week of the season.'],
        ['Is fall bingo the same as Halloween or Thanksgiving bingo?',
            'No. Fall bingo has season words only. Schools that do not mark Halloween often hold a harvest party and use this game for it. For the two holidays, use the Halloween bingo and Thanksgiving bingo pages.'],
        ['Can fall bingo be played on a trip to the pumpkin patch?',
            'Yes. Choose the list "Orchard and farm", print a card for each child and bring crayons. A square is marked when the thing is seen. It gives a class trip a purpose beyond picking a pumpkin, and the bus ride home is for counting lines.'],
        ['What can children learn from fall bingo cards?',
            'Why leaves change color, why geese fly south, what a harvest is, how the days get shorter. Stop after a word and ask the group what they know about it. It fits a first or second grade science unit on the seasons.'],
        ['How many fall words are in the box?',
            'The main list has 46 words and the orchard and farm list has 28. A 5 × 5 card uses 24, so every card is a different mix. Use the 3 × 3 card for preschool.'],
    ],
    'guide' => [
        ['Fall bingo for harvest parties', [
            'The harvest party is where this game is used most: a school or church event in October with cider, donuts and games. Bingo is the sitting-down game among the active ones.',
            'In a senior center, it pairs with talk about apple picking, raking leaves and the first frost. In warm states, where the leaves do not turn, change the list to fit.',
        ], []],
        ['Three fall bingo games', [], [
            ['Harvest party', 'the called game at tables, with candy pumpkins to cover the squares.'],
            ['Farm trip', 'the orchard and farm list as a spotting card on a class trip.'],
            ['Leaf walk', 'type in the trees of your street and mark each when a child finds its leaf on the ground.'],
        ]],
        ['Prizes from the harvest', [
            'A small pumpkin or gourd, an apple, a cider donut, a jar of apple butter or a pencil with leaves on it. A caramel apple is a fine grand prize for the full-card round.',
        ], []],
    ],
];
