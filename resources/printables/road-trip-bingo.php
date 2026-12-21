<?php

// Road trip bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Things seen from a car window on American roads; the second list is the 50 states, for the license plate game.
// The generator's own shorter road trip list is offered next ('first'). No brand names.

return [
    'title' => 'Road Trip Bingo: Free Printable Car Bingo Cards',
    'description' => 'Free printable road trip bingo cards for kids: 48 things to spot from the car window, plus license plate bingo with all 50 states. Every card different.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Road Trip Bingo Cards',
    'lead' => 'Car bingo for a long drive: 48 things to spot from the window are in the box, from a red barn to a water tower, and every passenger gets a different card.',
    'start' => 'road-sights',
    'count' => 4,
    'first' => ['road'],
    'lists' => [
        'road-sights' => ['Road trip sights', ['Stop sign', 'Gas station', 'Cow', 'Horse', 'Bridge', 'Tunnel', 'Big truck', 'Motorcycle',
            'Police car', 'Fire truck', 'School bus', 'Speed limit sign', 'Rest area', 'Billboard', 'Water tower', 'Train', 'Red barn',
            'Tractor', 'Out-of-state plate', 'Mile marker', 'Traffic light', 'Traffic cone', 'Bicycle', 'Dog in a car', 'RV', 'Airplane',
            'Wind turbine', 'Lake', 'River', 'American flag', 'Toll booth', 'Exit sign', 'Car wash', 'Convertible', 'Silo', 'Hay bales',
            'Cornfield', 'Deer crossing sign', 'Welcome to a state sign', 'Tow truck', 'Boat on a trailer', 'Camper', 'Yellow car',
            'Church steeple', 'Diner', 'Scenic overlook', 'Road work sign', 'Bird on a wire'], 'Road Trip Bingo'],
        'road-states' => ['License plates: 50 states', ['Alabama', 'Alaska', 'Arizona', 'Arkansas', 'California', 'Colorado', 'Connecticut',
            'Delaware', 'Florida', 'Georgia', 'Hawaii', 'Idaho', 'Illinois', 'Indiana', 'Iowa', 'Kansas', 'Kentucky', 'Louisiana', 'Maine',
            'Maryland', 'Massachusetts', 'Michigan', 'Minnesota', 'Mississippi', 'Missouri', 'Montana', 'Nebraska', 'Nevada', 'New Hampshire',
            'New Jersey', 'New Mexico', 'New York', 'North Carolina', 'North Dakota', 'Ohio', 'Oklahoma', 'Oregon', 'Pennsylvania',
            'Rhode Island', 'South Carolina', 'South Dakota', 'Tennessee', 'Texas', 'Utah', 'Vermont', 'Virginia', 'Washington',
            'West Virginia', 'Wisconsin', 'Wyoming'], 'License Plate Bingo'],
    ],
    'steps' => [
        ['Before you leave', [
            'The road trip list is already in the box. Add things you know are on your route (a famous bridge, a state line) and remove what you will not pass.',
            'Set the number of cards to the number of passengers, with a spare set for the drive home. One card to a page gives big squares for small hands.',
            'Press Print. Clip each card to a clipboard or a hardcover book, with a crayon on a string.',
        ]],
        ['In the car', [
            'There is no caller. Each passenger marks a square when they see the thing out of the window and says it aloud.',
            'Only the first person to call a sighting marks it, or everyone who has it does: choose before you start.',
            'The first full line wins and picks the next song or snack. Then play on for a full card.',
        ]],
    ],
    'faq' => [
        ['What is road trip bingo?',
            'A spotting game for the car. Each square names something seen from the road, such as a red barn, a water tower or a school bus, and passengers mark the squares as they see them. The first to complete a line wins. It is also called car bingo or travel bingo.'],
        ['What age is road trip bingo for?',
            'From about four years old with 3 × 3 cards and an adult reading the words, to teenagers and adults with the 5 × 5 cards or the license plate game. Children who can read play on their own, which is the reason parents like it.'],
        ['How does license plate bingo work?',
            'Choose License plates: 50 states under Start from a list. Each card has a different mix of states, and a square is marked when a plate from that state is seen. On a long highway drive a line can take an hour or more, so it is a good game for the whole trip, not one stretch.'],
        ['Can the driver play?',
            'The driver should keep their eyes on the road. They can act as the judge who settles disputes, or call out sightings for a young child\'s card without looking at any paper.'],
        ['How do we reuse the cards on the way home?',
            'Slip each card into a clear sheet protector and mark it with a dry-erase marker, then wipe it clean. Or print a new set: press New set for cards in a different arrangement, so the game is fresh on the return drive.'],
        ['Does it work on a plane, train or city walk?',
            'Yes, with your own words. Clear the box and type what you expect to see: for an airport, a suitcase, a pilot and a moving walkway; for a city, a taxi, a fountain and a food cart. You need 24 words for a 5 × 5 card with the FREE square.'],
    ],
    'guide' => [
        ['Looking out of the window', [
            'Hours in a car are hard on children, and a screen only fills some of them. A spotting game turns the view itself into the entertainment and makes the dull stretches of highway worth watching.',
        ], []],
        ['Variations for a long drive', [], [
            ['Team game', 'left side of the car against the right side, each team marking only what is seen on its side.'],
            ['Color hunt', 'type colors of cars into the box: a yellow car is rare enough to be worth a cheer.'],
            ['Alphabet round', 'between bingo games, find the letters A to Z in order on signs.'],
            ['Route card', 'make a card of the towns and landmarks on your own route, and mark each as you pass it.'],
        ]],
        ['Packing the game', [
            'Print the cards the night before and put them in a folder with crayons, since a pencil point breaks and a marker stains the seats. A clipboard for each child gives a firm surface, and a small bag of prizes in the glove box keeps the game going across state lines.',
        ], []],
    ],
];
