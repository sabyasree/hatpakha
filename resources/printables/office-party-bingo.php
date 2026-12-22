<?php

// Office party bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Things seen and heard at a workplace party; the second list is everyday office life. No company or product names.

return [
    'title' => 'Office Party Bingo: Free Printable Cards',
    'description' => 'Free printable office party bingo cards: potluck table, gift swap, group photo, the boss\'s speech and more. Every card different, ready for the break room.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Office Party Bingo Cards',
    'lead' => 'A game for the staff party that nobody has to rehearse: 46 office party words are in the box, from the potluck table to the group photo, and every coworker gets a different card.',
    'start' => 'office-party',
    'count' => 25,
    'first' => [],
    'lists' => [
        'office-party' => ['Office party', ['Potluck table', 'Gift swap', 'Group photo', 'Boss gives a speech', 'Sheet cake', 'Paper plates',
            'Name tags', 'Break room', 'Conference table', 'Balloons', 'Streamers', 'Playlist', 'Karaoke', 'Trivia round', 'Door prize',
            'Raffle ticket', 'Ugly sweater', 'Party hat', 'Chips and dip', 'Veggie tray', 'Pizza boxes', 'Homemade cookies', 'Fruit punch',
            'Coffee urn', 'Thank-you card', 'Team award', 'Funny certificate', 'Someone leaves early', 'Someone arrives late',
            'Talk about work', 'Photo of a pet', 'Vacation story', 'Dad joke', 'Card everyone signed', 'Leftovers to go', 'Cleanup crew',
            'Selfie', 'New hire', 'Longest-serving coworker', 'Remote coworker on screen', 'Toast', 'Applause', 'Slide show',
            'Dance floor', 'Folding chairs', 'Gift card'], 'Office Party Bingo'],
        'office-life' => ['Everyday office life', ['Stapler', 'Sticky notes', 'Whiteboard', 'Coffee mug', 'Desk plant', 'Printer jam',
            'Elevator', 'Badge', 'Water cooler', 'Lunch bag', 'Microwave line', 'Calendar invite', 'Reply all', 'Spreadsheet',
            'Headset', 'Swivel chair', 'Filing cabinet', 'Paper clip', 'Monday meeting', 'Casual Friday', 'Parking lot', 'Front desk',
            'Supply closet', 'Birthday card', 'Deadline', 'Team lunch', 'Out-of-office reply', 'Spare charger'], 'Office Bingo'],
    ],
    'steps' => [
        ['The day before the office party', [
            'The office party list is in the box. Add a few lines only your workplace would know: the name of the printer that always jams, the dish one coworker brings every year.',
            'Set the number of cards to the head count, plus five spares for guests and late arrivals.',
            'Press Print and leave the stack by the door or the food table with a cup of pens.',
        ]],
        ['During the party', [
            'Play it as a spotting game: coworkers mark a square when the thing happens or is seen, with no caller needed.',
            'Or call it between courses: one person draws from the caller\'s sheet and reads each word over the room.',
            'The first full line wins a small prize. Keep a second prize for the first full card near the end of the party.',
        ]],
    ],
    'faq' => [
        ['What is office party bingo?',
            'A bingo game whose squares name things that happen at a workplace party: the group photo, the gift swap, a dad joke, someone talking about work. Coworkers mark the squares as the party goes on. It gives people who do not know each other well something light to share.'],
        ['Is office party bingo fine for every kind of workplace?',
            'The list on this page is written to be safe for any team: it names things and moments, not people. Before printing, remove any line that could point at one coworker, and add nothing about anyone\'s habits, looks or private life. A game at work should leave everyone comfortable.'],
        ['How do remote coworkers join office party bingo?',
            'Press Print and save the cards as a PDF, then send one page to each remote coworker before the party. They mark the card on paper or on screen and type "Bingo" in the meeting chat. The host checks the line against the caller\'s sheet.'],
        ['What prizes work for bingo at a work party?',
            'Small and equal is best: a gift card for coffee, a box of chocolates, a desk plant, the first pick in the gift swap, or a later start the next morning if your manager agrees. Check your employer\'s rules on gifts before buying anything of value.'],
        ['How long does a round of office party bingo take?',
            'A called round to the first line takes about ten minutes with 25 players. The spotting version runs in the background for the whole party and needs no time on the schedule at all.'],
    ],
    'guide' => [
        ['A staff party game that needs no stage', [
            'Many people dread party games at work because they put one person in front of the room. Bingo does the opposite: everyone plays from their seat, at their own pace, and nobody has to perform. It also gives the quiet half of the office the same chance to win as the loud half.',
        ], []],
        ['Ways to play at the office', [], [
            ['Background game', 'cards go out with the name tags and are marked through the whole party as things happen.'],
            ['Lunch-hour round', 'a called game of fifteen minutes in the break room, with the everyday office list.'],
            ['Team against team', 'each department shares one card and sends a runner to the host when a line is complete.'],
            ['Holiday edition', 'add the season\'s words to the box: ugly sweater, cookie exchange, year-end toast.'],
        ]],
        ['Keeping office bingo kind', [
            'The safest squares are about objects and shared moments: the sheet cake, the printer jam, the applause. Squares about what a certain person always says can sting even when they are meant warmly. If you are not sure about a line, leave it out; there are enough words without it.',
        ], []],
    ],
];
