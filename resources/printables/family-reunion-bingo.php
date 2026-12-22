<?php

// Family reunion bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Things seen and heard at a family reunion; the second list is "find a relative who" prompts for mixing the branches.

return [
    'title' => 'Family Reunion Bingo: Free Printable Cards',
    'description' => 'Free printable family reunion bingo cards: group photo, potato salad, old stories, matching T-shirts and more. Every card different, for all ages.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Family Reunion Bingo Cards',
    'lead' => 'A game for all the generations at once: 46 family reunion words are in the box, from the group photo to the potato salad, and every relative gets a different card.',
    'start' => 'reunion',
    'count' => 40,
    'first' => [],
    'lists' => [
        'reunion' => ['Family reunion', ['Group photo', 'Matching T-shirts', 'Name tags', 'Family tree', 'Old photo album', 'Potato salad',
            'Fried chicken', 'Deviled eggs', 'Watermelon', 'Sweet tea', 'Lemonade', 'Grill', 'Picnic table', 'Cooler', 'Lawn chairs',
            'Pavilion', 'Tablecloth', 'Grandma\'s recipe', 'Secret ingredient', 'Story you have heard before', 'New baby',
            'Oldest relative', 'Youngest relative', 'Cousins', 'Great-aunt', 'Uncle\'s joke', 'Hug', '"You have grown!"',
            'Who drove the farthest', 'Card game', 'Horseshoes', 'Sack race', 'Water balloons', 'Kids\' table', 'Nap in a chair',
            'Dog at the picnic', 'Prayer before the meal', 'Dessert table', 'Peach cobbler', 'Leftovers', 'Family song', 'Home movie',
            'Bug spray', 'Sunscreen', 'Goodbye that takes an hour', 'Next year\'s date'], 'Family Reunion Bingo'],
        'reunion-find' => ['Find a relative who...', ['Was born in another state', 'Has the family nose', 'Is a grandparent', 'Is a twin',
            'Shares your first name', 'Shares your birth month', 'Served in the military', 'Is a teacher', 'Is a nurse',
            'Plays an instrument', 'Has the old family recipe', 'Knows the family tree', 'Drove over five hours', 'Flew here',
            'Was married this year', 'Has a new baby', 'Is in college', 'Just graduated', 'Is left-handed', 'Has red hair',
            'Can whistle loudly', 'Has been to every reunion', 'Is here for the first time', 'Lives in the hometown',
            'Tells the best stories', 'Bakes the best pie', 'Is taller than you', 'You have never met'], 'Find a Relative Who...'],
    ],
    'steps' => [
        ['Before the reunion', [
            'The family reunion list is in the box. Add your own family\'s words: the surname, the hometown, the dish that always comes, the game your uncles play.',
            'Set the number of cards to the number of relatives old enough to hold a pen. Two cards to a page saves paper for a big family.',
            'Press Print and pack the cards with the name tags, plus pencils and the caller\'s sheet.',
        ]],
        ['On reunion day', [
            'Hand a card to each person at the welcome table, when they pick up a name tag.',
            'Relatives mark a square whenever they see or hear the thing through the day. Pair small children with a grandparent.',
            'The first full line brought to the welcome table wins. Announce the winners before the group photo, when everyone is together.',
        ]],
    ],
    'faq' => [
        ['What is family reunion bingo?',
            'A bingo game made of the things every reunion has: the group photo, name tags, the story everyone has heard before, the goodbye that takes an hour. Relatives mark the squares through the day. It works for all ages at once, which few reunion games do.'],
        ['How does "find a relative who" bingo work?',
            'Choose Find a relative who... under Start from a list. Each square is a description, and players must find a relative who fits it and write that person\'s name in the square. Allow each relative to sign a card only once. It sends the cousins to talk with the great-aunts, which is the point of a reunion.'],
        ['How many cards do I need for a big family reunion?',
            'One for each player, or one for each household if you would like families to play as teams. The page makes up to 100 different cards in one set; for a bigger gathering, press New set and print a second batch.'],
        ['What are good family reunion bingo prizes?',
            'Things with the family in them last longest: a framed copy of an old photo, a jar of the family\'s jam or sauce, the reunion T-shirt, the right to pick next year\'s menu. A small candy prize for every child who finishes a line keeps the young ones playing.'],
        ['Can family reunion bingo be played over several days?',
            'Yes. For a weekend reunion, ask for a full card instead of a line and collect the cards at the last meal. Players write their name on the back, and each finished card goes into a hat for one prize drawing.'],
    ],
    'guide' => [
        ['A game that mixes the branches of the family', [
            'At a large reunion people tend to stay with the relatives they already know. A bingo card gives a teenager a reason to ask a great-uncle where he was born, and gives him a reason to answer at length. The squares are small questions; the stories that follow are what people take home.',
        ], []],
        ['Reunion bingo for every age', [], [
            ['Little ones', '3 × 3 cards with things to spot: watermelon, a dog, a lawn chair, a hug.'],
            ['Teenagers', 'the find-a-relative list, with a prize for the first full card and not just a line.'],
            ['Elders', 'a called game in the shade after the meal, with the family\'s own names and places in the squares.'],
            ['Whole households', 'one card per family car, marked together and handed in before dessert.'],
        ]],
        ['Making the cards your family\'s own', [
            'The best squares are the ones outsiders would not understand: a nickname, the street of the old house, the phrase a grandparent always used. Ask two or three older relatives for ideas a few weeks ahead. Type each on its own line in the box, and the page mixes them into every card.',
        ], []],
    ],
];
