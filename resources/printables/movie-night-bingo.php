<?php

// Movie night bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Things that happen in films in general (a chase, a twist), never a title, a character or an actor; the second list
// is for family and animated films. No studio, brand or snack brand names.

return [
    'title' => 'Movie Night Bingo: Free Printable Cards',
    'description' => 'Free printable movie night bingo cards: a chase, a plot twist, a slow-motion scene, a happy ending and more. Works with any film. Every card different.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Movie Night Bingo Cards',
    'lead' => 'A game that works with any film: 48 things that happen in movies are in the box, from a chase to a plot twist, and everyone on the couch gets a different card.',
    'start' => 'movie-night',
    'count' => 6,
    'first' => [],
    'lists' => [
        'movie-night' => ['Seen in the movies', ['Car chase', 'Plot twist', 'Slow-motion scene', 'Happy ending', 'Sad goodbye', 'First kiss',
            'Rain scene', 'Sunset', 'Explosion', 'Narrow escape', 'Secret revealed', 'Mistaken identity', 'Flashback', 'Dream scene',
            'Training scene', 'Big speech', 'Villain laughs', 'Hero is doubted', 'Sidekick saves the day', 'Wise old mentor',
            'Talking on the phone', 'Running through an airport', 'Dance scene', 'Song starts', 'Someone cries', 'Someone faints',
            'Door slams', 'Scream', 'Thunder', 'Dog or cat', 'Horse', 'Baby', 'Wedding', 'Funeral', 'Birthday', 'Road trip', 'Big city skyline',
            'Small town', 'Crowded party', 'Fancy dinner', 'Food fight', 'Disguise', 'Map or letter', 'Ticking clock', 'Last-minute rescue',
            'Group hug', 'Scene after the credits', 'Someone says the title'], 'Movie Night Bingo'],
        'movie-family' => ['Family and animated films', ['Talking animal', 'Magic spell', 'Castle', 'King or queen', 'Dragon', 'Fairy',
            'Robot', 'Spaceship', 'Treasure', 'Secret door', 'Funny sidekick', 'Big song', 'Chase scene', 'Silly villain', 'Brave kid',
            'Lost and found', 'New friend', 'Lesson learned', 'Forest', 'Ocean', 'Snow', 'Flying scene', 'Big feast', 'Dance party',
            'Goodbye hug', 'Home again', 'Sneeze or burp joke', 'Sparkles'], 'Family Movie Bingo'],
    ],
    'steps' => [
        ['Before the film starts', [
            'The movie list is in the box. It names things that happen in many films, so you do not need to know tonight\'s film in advance.',
            'Set the number of cards to the number of viewers. Two cards to a page is a good size for a lap.',
            'Press Print, and put out pencils or a bowl of popcorn kernels as markers.',
        ]],
        ['While you watch', [
            'Everyone watches for the things on their own card and marks a square when one appears on screen.',
            'Agree on one rule before you press play: a square is marked quietly, and only "Bingo" is said aloud.',
            'The first full line picks the next film or gets the best seat. Keep going for a full card until the credits.',
        ]],
    ],
    'faq' => [
        ['What is movie night bingo?',
            'A watching game. Each square names something that turns up in many films: a chase, a flashback, a big speech, a last-minute rescue. Viewers mark the squares as the film plays, and the first to finish a line wins. Because the squares are general, the same cards work for whatever is on tonight.'],
        ['Which films does movie night bingo work with?',
            'Almost any story film. The main list is drawn from things common to adventure, comedy, romance and drama. For a film for young children, choose Family and animated films under Start from a list. For one type of film only, type in your own list: for a mystery, a clue, a false lead, a locked room and a confession.'],
        ['Does the game spoil the film?',
            'No. The cards name kinds of scenes, not what happens in any one story, so nothing is given away. Some viewers find that it makes them watch more closely. For a film that needs full attention, play only during the first half hour, or save the game for a film everyone has seen before.'],
        ['Can I make a bingo card for one movie we all know?',
            'Yes. For a film your family watches every year, clear the box and type its famous moments and lines in your own words, one per line, and give the cards a title of your own. Cards for a much-loved film are a favorite at holiday gatherings and themed parties.'],
        ['How do we play movie night bingo with young children?',
            'Print 3 × 3 cards from the family list, and read the squares with the children before the film. Let them use stickers or cereal pieces as markers. Pause the film when someone has a line, cheer, and then carry on, so that nobody misses the story.'],
    ],
    'guide' => [
        ['A second game on the couch', [
            'Family movie night often ends with half the room on their phones. A card on each lap pulls eyes back to the screen: to mark a square you have to be watching. It also gives younger and older viewers a contest in which neither has an edge, since nobody knows when the next chase or twist will come.',
        ], []],
        ['Movie night bingo variations', [], [
            ['Any film', 'the main list, played on whatever the family has picked for tonight.'],
            ['Kids\' pick', 'the family and animated list on 3 × 3 cards, with stickers for markers.'],
            ['Movie marathon', 'one card for the whole evening; squares carry over from film to film, and a full card wins.'],
            ['Outdoor screening', 'cards on clipboards for a backyard film, handed out with the blankets.'],
            ['Awards night', 'type in what happens at an awards show: a long speech, a standing ovation, a surprise winner.'],
        ]],
        ['Prizes for a movie night', [
            'The prizes are already in the room: the choice of the next film, the last of the popcorn, the corner seat with the blanket, or a pass on taking out the trash. For a party, wrap a few boxes of movie candy and let each winner choose one.',
        ], []],
    ],
];
