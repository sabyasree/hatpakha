<?php

// Fundraiser bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// For a school or charity bingo night: a themed word round to play between number games; the second list is school
// words for a PTA night. The text gives no legal advice: rules for paid bingo and raffles differ by state.

return [
    'title' => 'Fundraiser Bingo: Free Printable Cards',
    'description' => 'Free printable bingo cards for a school or charity fundraiser night: up to 100 different cards, a caller\'s sheet and an on-screen caller. No sign-up.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Fundraiser Bingo Night Cards',
    'lead' => 'Cards for a school or charity bingo night: 46 bingo night words are in the box for a themed round, from the raffle table to the bake sale, and every player gets a different card.',
    'start' => 'fundraiser',
    'count' => 100,
    'first' => [],
    'lists' => [
        'fundraiser' => ['Bingo night', ['Caller', 'Dauber', 'Lucky seat', 'Good-luck charm', 'Four corners', 'Blackout', 'Early bird game',
            'Intermission', 'Tie breaker', 'Winner', 'Prize table', 'Gift basket', 'Gift card', 'Door prize', 'Raffle table', 'Ticket roll',
            'Silent auction', 'Bake sale', 'Cupcake', 'Cookie', 'Popcorn', 'Hot dog', 'Pizza slice', 'Lemonade', 'Coffee', 'Concession stand',
            'Cash box', 'Donation jar', 'Sign-in sheet', 'Volunteer', 'Sponsor banner', 'Thank-you sign', 'Microphone', 'Folding chair',
            'Cafeteria', 'Gym', 'Scoreboard', 'Mascot', 'School colors', 'Team shirt', 'Principal', 'Teacher', 'Coach', 'Grandparents',
            'Neighbors', 'Cheering'], 'Bingo Night'],
        'fundraiser-school' => ['School spirit', ['Pep rally', 'Marching band', 'Yearbook', 'Field trip', 'Science fair', 'Spelling bee',
            'Book fair', 'Library', 'Playground', 'Recess', 'Lunch tray', 'Locker', 'Backpack', 'School bus', 'Crossing guard',
            'Art room', 'Music class', 'Gym class', 'Report card', 'Honor roll', 'Homecoming', 'Graduation', 'Talent show', 'Field day',
            'School bell', 'Class pet', 'Chalk', 'Pencil sharpener'], 'School Spirit Bingo'],
    ],
    'steps' => [
        ['Two weeks before bingo night', [
            'Check the rules first. Rules for bingo and raffles played for money differ from state to state, and sometimes by county or city; ask your state or local office what applies to your group before you sell anything.',
            'Decide the program: how many games, which patterns win, and which round uses the themed words in the box. Add your school or charity name to the list and to the title.',
            'Set the number of cards (up to 100 in one set; press New set for more) and press Print. Print one caller\'s sheet for the caller.',
        ]],
        ['On the night', [
            'Put the cards, the markers and the program on each table before the doors open.',
            'Open the caller on this page on a laptop joined to a projector or TV and press Full screen, so the whole room sees each word as it is called.',
            'When a player calls "Bingo", a volunteer checks the card against the caller\'s sheet before the prize is given.',
        ]],
    ],
    'faq' => [
        ['What is fundraiser bingo?',
            'A bingo night held by a school, a parent-teacher group, a church, a team or a charity to raise money for a cause. Families come for an evening of games, food and prizes. This page prints the cards and the caller\'s sheet for free, so that what the evening brings in can go to the cause.'],
        ['Do we need a license to hold a bingo fundraiser?',
            'It depends on where you are. Rules for bingo and raffles played for money differ by state, and some counties and cities add their own. Some places ask for a license or a permit, limit who may run the games, or set other conditions. This page cannot tell you what applies to you: the organizer must check with the state or local office that handles charitable gaming before tickets are sold.'],
        ['How many bingo cards can I print for a fundraiser?',
            'Up to 100 different cards in one set. For a bigger crowd, press New set and print again; each set is mixed afresh. Print a few extra cards for walk-ins. If players will use ink daubers, each game needs its own fresh card, so multiply the crowd by the number of games.'],
        ['Can we play regular number bingo at our fundraiser?',
            'Yes. Many bingo nights play the classic game with numbers 1 to 75, and the bingo card generator on this site prints those cards. The word lists on this page are for a themed round or two in the program: a school spirit round, a bingo night round, or a round with the sponsors\' names typed in.'],
        ['How do we call the game for a large room?',
            'Use the on-screen caller on this page, below the cards. It calls the words in a mixed-up order, one at a time, and can fill a TV or a projector screen. Have the caller also say each word twice into a microphone, and keep the printed caller\'s sheet as the record for checking winners.'],
        ['Where do the prizes for a charity bingo night come from?',
            'Most groups ask for them. Local shops and restaurants often give a gift card or a basket in return for thanks on a sign or in the program, and families can each bring one item for a class basket. Thank every donor by name on the night.'],
    ],
    'guide' => [
        ['Planning a school or charity bingo night', [
            'A bingo night asks little of the people who come: no skill, no practice, and all ages can sit at one table. That is why schools and community groups choose it. The work is in the planning: a room with tables, a sound system, volunteers for the door, the food and the checking of cards, and a clear program printed for each table.',
            'Before anything else, find out what your state and local rules say about bingo and raffles for money, and about who may run them. This page gives no legal advice.',
        ], []],
        ['Jobs to hand out on bingo night', [], [
            ['Caller', 'reads each word or number clearly, twice, and keeps the pace steady.'],
            ['Checkers', 'two or three volunteers who walk to a winner\'s table and confirm the line against the caller\'s sheet.'],
            ['Door and tables', 'greets families, hands out cards and markers, and keeps the sign-in sheet.'],
            ['Prize table', 'lays out the prizes with the donors\' names and hands them to the winners.'],
            ['Kitchen', 'runs the bake sale or the concession stand during the intermission.'],
        ]],
        ['Winning patterns for a longer program', [
            'A program is more fun when the games differ. Begin with a single line, then play four corners, then a letter shape such as an X or a T, and end the night with a blackout, in which the whole card must be covered. Announce the pattern before each game and show it on the screen or a poster, so that new players know what they are playing for.',
        ], []],
    ],
];
