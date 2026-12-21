<?php

// New Year's Eve bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Plain words of the night; the second list is resolutions, for a round where players mark the ones they have made.

return [
    'title' => 'New Year\'s Eve Bingo: Free Printable Cards',
    'description' => 'Free printable New Year\'s Eve bingo cards with 48 words: countdown, midnight, confetti, fireworks and more. Up to 100 different cards for your party.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'New Year\'s Eve Bingo Cards',
    'lead' => 'A game to fill the hours before midnight: 48 words of the night are in the box, from countdown and confetti to resolutions and Auld Lang Syne, with a different card for everyone.',
    'start' => 'new-year',
    'count' => 20,
    'first' => [],
    'lists' => [
        'new-year' => ['New Year\'s Eve', ['Countdown', 'Midnight', 'Ball drop', 'Fireworks', 'Confetti', 'Party hat', 'Noisemaker', 'Champagne',
            'Sparkling cider', 'Toast', 'Midnight kiss', 'Auld Lang Syne', 'Resolution', 'Clock', 'Balloons', 'Streamers', 'Sparklers', 'Tiara',
            'Calendar', 'January 1', 'December 31', 'Party', 'Dancing', 'Music', 'Snacks', 'Cheers', 'Happy New Year', 'Black-eyed peas',
            'Twelve grapes', 'Pajamas', 'Staying up late', 'Photo booth', 'Glitter', 'Disco ball', 'Bow tie', 'Sequins', 'Hugs', 'Phone call',
            'Friends', 'Family', 'Fresh start', 'Party popper', 'Party horn', 'Punch bowl', 'Board games', 'Yawn', 'Time zones',
            'Pots and pans'], 'New Year\'s Eve Bingo'],
        'resolutions' => ['New Year\'s resolutions', ['Exercise more', 'Eat more vegetables', 'Drink more water', 'Sleep earlier', 'Read more books',
            'Save money', 'Learn a language', 'Learn to cook', 'Call family more', 'Less screen time', 'Travel somewhere new', 'Get organized',
            'Start a journal', 'Volunteer', 'Walk every day', 'Learn an instrument', 'Make a new friend', 'Spend time outdoors', 'Keep a budget',
            'Take the stairs', 'Clean out a closet', 'Try a new hobby', 'Write letters', 'Be on time', 'Plant a garden', 'Run a race',
            'Finish a project', 'Say thank you more'], 'Resolution Bingo'],
    ],
    'steps' => [
        ['Make the cards', [
            'The New Year\'s Eve word list is already in the box. Add the names of your guests or the year\'s family events for a personal version.',
            'For a party with children choose 4 × 4 cards; for adults 5 × 5, two to a page.',
            'Type the number of players and press Print. The caller\'s sheet comes after the cards.',
        ]],
        ['Play before midnight', [
            'Start a round at the top of each hour, so the evening has a rhythm and the children have something to wait for.',
            'Draw a word from the cut-up caller\'s sheet and read it aloud. Players cover the word if they have it.',
            'The first full line wins. Save the full-card game for the last half hour before the countdown.',
        ]],
    ],
    'faq' => [
        ['What is New Year\'s Eve bingo?',
            'Bingo with words of the night in the squares in place of numbers: countdown, midnight, confetti, fireworks, resolution. It is an easy way to keep a mixed party of children and adults busy in the long stretch before midnight.'],
        ['How do I keep children awake until midnight with it?',
            'Play one short round every hour and give a small prize each time. Children look forward to the next round, and the evening is broken into pieces they can manage. For young children, hold an early countdown at 8 or 9 p.m. and play the last game just before it.'],
        ['What is resolution bingo?',
            'A second list on this page with 28 common resolutions, such as read more books or drink more water. Players mark the ones they plan to keep, or the caller draws them and each player whose card has that resolution says whether they would try it. Keep the cards and check them again next December.'],
        ['What do black-eyed peas and twelve grapes have to do with New Year?',
            'They are good-luck customs. Eating black-eyed peas on New Year\'s Day is a tradition in the American South, and eating twelve grapes at the twelve strokes of midnight is a tradition from Spain that is also kept in much of Latin America.'],
        ['Can I make the cards about our own year?',
            'Yes. Clear the box and type the things that happened to your family or friends this year, one per line: the trip, the new puppy, the graduation. You need 24 for a 5 × 5 card with the FREE square. Calling each one starts a story.'],
    ],
    'guide' => [
        ['The long wait until twelve', [
            'A New Year\'s Eve party has one fixed moment and many hours before it. Guests arrive at different times, and children fade early. A game that can be stopped and started, and that a newcomer can join at once, suits the night better than one long activity.',
        ], []],
        ['Rounds for each hour of the party', [], [
            ['Early evening', 'a quick line game on 4 × 4 cards while guests are still arriving.'],
            ['After dinner', 'resolution bingo, with each winner announcing the resolution they will keep.'],
            ['Late', 'year-in-review bingo with your own list of the year\'s events.'],
            ['Just before the countdown', 'the full-card game, with the best prize of the night.'],
        ]],
        ['Markers and prizes with some sparkle', [
            'Gold and silver foil candies or sequins make festive markers. For prizes, party poppers, a noisemaker, a bottle of sparkling cider, or the right to choose the first song of the new year.',
        ], []],
    ],
];
