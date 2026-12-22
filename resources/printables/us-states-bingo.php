<?php

// US states bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The 50 states in alphabetical order, and the 50 state capitals in the same order (Montgomery for Alabama,
// Cheyenne for Wyoming). Washington, D.C. is not a state and is on neither list.

return [
    'title' => 'US States Bingo: 50 States & Capitals Cards',
    'description' => 'Free printable US states bingo with all 50 states, plus a state capitals list. Call a capital, a clue or a shape on the map. A different card per student.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'US States Bingo Cards',
    'lead' => 'All 50 states are in the box, Alabama to Wyoming. Call the state, its capital or a clue about it, and students find it on a card that differs from their neighbor\'s.',
    'start' => 'states-50',
    'count' => 30,
    'first' => [],
    'lists' => [
        'states-50' => ['The 50 states', ['Alabama', 'Alaska', 'Arizona', 'Arkansas', 'California', 'Colorado', 'Connecticut', 'Delaware',
            'Florida', 'Georgia', 'Hawaii', 'Idaho', 'Illinois', 'Indiana', 'Iowa', 'Kansas', 'Kentucky', 'Louisiana', 'Maine', 'Maryland',
            'Massachusetts', 'Michigan', 'Minnesota', 'Mississippi', 'Missouri', 'Montana', 'Nebraska', 'Nevada', 'New Hampshire',
            'New Jersey', 'New Mexico', 'New York', 'North Carolina', 'North Dakota', 'Ohio', 'Oklahoma', 'Oregon', 'Pennsylvania',
            'Rhode Island', 'South Carolina', 'South Dakota', 'Tennessee', 'Texas', 'Utah', 'Vermont', 'Virginia', 'Washington',
            'West Virginia', 'Wisconsin', 'Wyoming'], 'US States Bingo'],
        'state-capitals' => ['State capitals', ['Montgomery', 'Juneau', 'Phoenix', 'Little Rock', 'Sacramento', 'Denver', 'Hartford', 'Dover',
            'Tallahassee', 'Atlanta', 'Honolulu', 'Boise', 'Springfield', 'Indianapolis', 'Des Moines', 'Topeka', 'Frankfort',
            'Baton Rouge', 'Augusta', 'Annapolis', 'Boston', 'Lansing', 'Saint Paul', 'Jackson', 'Jefferson City', 'Helena', 'Lincoln',
            'Carson City', 'Concord', 'Trenton', 'Santa Fe', 'Albany', 'Raleigh', 'Bismarck', 'Columbus', 'Oklahoma City', 'Salem',
            'Harrisburg', 'Providence', 'Columbia', 'Pierre', 'Nashville', 'Austin', 'Salt Lake City', 'Montpelier', 'Richmond', 'Olympia',
            'Charleston', 'Madison', 'Cheyenne'], 'State Capitals Bingo'],
    ],
    'steps' => [
        ['States or capitals', [
            'The 50 states are in the box. To put the capitals on the cards, choose State capitals under Start from a list.',
            'For a regional unit, delete the states outside the region and choose a smaller card: the six New England states fit a 3 × 3 card only with two more added.',
            'Set the number of cards to the class size and print with the caller\'s sheet.',
        ]],
        ['Call the game', [
            'With state cards, call the capital ("Sacramento") or a clue, and students cover the state.',
            'With capital cards, call the state and students cover its capital.',
            'To win, a student points to each state of the winning line on the wall map.',
        ]],
    ],
    'faq' => [
        ['How do you play US states bingo?',
            'Students get cards with state names. The teacher calls a state by its capital, by a clue or by pointing to it on a map without saying the name, and students cover the state. A full line wins. Because the box holds all 50 states and a 5 × 5 card holds 24, every card is missing about half the states, and no two cards match.'],
        ['How do I play states and capitals bingo?',
            'There are two ways. Keep the states on the cards and call the capitals: you say "Tallahassee", students cover Florida. Or choose the State capitals list so the cards hold the capitals, and call the states. Play it both ways in the same week, since knowing a pair in one direction does not always mean knowing it in the other.'],
        ['What clues can I call for the states?',
            'Use facts that are easy to check. The largest state by area is Alaska and the smallest is Rhode Island. Hawaii is the only state made up entirely of islands. Delaware was the first state to ratify the Constitution. Four states meet at one point: Arizona, Colorado, New Mexico and Utah. A state\'s neighbors, its nickname or its shape on the map also work.'],
        ['Is Washington, D.C. on the cards?',
            'No. Washington, D.C. is the nation\'s capital but not a state, so it is on neither list. The Washington on the state list is the state in the Pacific Northwest, whose capital is Olympia. You can add a line for Washington, D.C. to the box if your unit covers it.'],
        ['What grade is states bingo for?',
            'It fits wherever US geography is taught, most often upper elementary, and it works as review in middle school. Younger students can play with a labeled map on the desk and the state name called aloud, which is simply practice in finding and reading the names.'],
        ['How do I practice one region at a time?',
            'Delete the other states from the box. A region rarely has enough states for a large card, so choose 3 × 3 (eight names) or 4 × 4 (sixteen), or combine two regions. Bring the regions together on 5 × 5 cards for the final review.'],
    ],
    'guide' => [
        ['Five ways to call a state', [], [
            ['By capital', 'say the capital city; students cover the state it belongs to.'],
            ['By map', 'point to the state on a blank wall map and say nothing.'],
            ['By abbreviation', 'write the two-letter postal abbreviation on the board, such as MO, MS or MT.'],
            ['By neighbors', 'name the states that border it and let students work out which one is in the middle.'],
            ['By first letter', 'for beginners: "a state that starts with O" lets three different squares be covered.'],
        ]],
        ['States that students mix up', [
            'Some pairs are worth calling back to back. Eight state names begin with M and eight with N, and their abbreviations are easy to confuse. North and South Carolina, North and South Dakota, and Virginia and West Virginia need a look at the map. Kansas and Arkansas look alike on paper and sound different aloud.',
            'With capitals, the surprise is how often the capital is not the largest or best-known city: Albany, not New York City; Sacramento, not Los Angeles; Tallahassee, not Miami; Springfield, not Chicago. Calling those early in the game gets everyone listening.',
        ], []],
        ['Keep a map in sight', [
            'Play with a wall map or desk maps visible, at least at first. Geography is about where places are, and a student who finds Oregon on the card and then on the map has learned more than one who only matched a word. For a harder game later in the unit, turn the maps over.',
        ], []],
    ],
];
