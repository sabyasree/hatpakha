<?php

// Football bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Generic football words only: no league, team, player, event or brand names (trademarks). The second list is for
// guests who watch for the commercials and the food.

return [
    'title' => 'Football Bingo: Free Printable Game Day Cards',
    'description' => 'Free printable football bingo cards for a watch party: touchdown, field goal, fumble, penalty flag and more. Up to 100 different cards, ready to print.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Football Bingo Cards',
    'lead' => 'A watch-party game for the big game in February or any game day: 46 football plays and moments are in the box, and every guest marks a different card as they happen on the screen.',
    'start' => 'football',
    'count' => 16,
    'first' => [],
    'lists' => [
        'football' => ['Football game', ['Touchdown', 'Field goal', 'Kickoff', 'Punt', 'Fumble', 'Interception', 'Sack', 'First down',
            'Penalty flag', 'Holding', 'Offside', 'False start', 'Pass interference', 'Timeout', 'Two-minute warning', 'Coin toss',
            'Halftime show', 'National anthem', 'Quarterback scramble', 'Missed kick', 'Replay review', 'Coach\'s challenge', 'End zone dance',
            'Extra point', 'Two-point conversion', 'Safety', 'Onside kick', 'Blitz', 'Huddle', 'Long pass', 'Touchback', 'Fair catch',
            'Fourth-down try', 'Overtime', 'Sideline interview', 'Coach yelling', 'Fan in face paint', 'Trophy', 'Confetti', 'Injury timeout',
            'Kick return', 'Dropped pass', 'Quarterback sneak', 'One-handed catch', 'Delay of game', 'Crowd shot'], 'Football Bingo'],
        'game-day' => ['Commercials and party', ['Funny commercial', 'Car commercial', 'Snack commercial', 'Movie trailer', 'Talking animal',
            'Celebrity cameo', 'Baby in a commercial', 'Dog in a commercial', 'Soda commercial', 'Phone commercial', 'Sad commercial',
            'Someone says "shh"', 'Wings', 'Nachos', 'Chips and dip', 'Pizza', 'Chili', 'Sliders', 'Guacamole', 'Someone spills a drink',
            'Someone asks the score', 'Someone explains a rule', 'Team jersey', 'Phone out during a play', 'Cheering', 'Groaning',
            'High five', 'Nap on the couch'], 'Game Day Bingo'],
    ],
    'steps' => [
        ['Before kickoff', [
            'The football list is already in the box. For guests who care more about the breaks than the game, choose Commercials and party under Start from a list.',
            'Set the number of cards to the number of guests. Two cards to a page is easy to read from the couch.',
            'Press Print and put a card and a pen at every seat. No caller\'s sheet is needed: the game on the screen does the calling.',
        ]],
        ['During the game', [
            'Guests mark a square when the play or the moment happens. Everyone marks the same event at the same time.',
            'The first full line wins the first prize. Agree beforehand whether squares carry over from one quarter to the next.',
            'Play on for a full card, which often lasts until the fourth quarter.',
        ]],
    ],
    'faq' => [
        ['What is football bingo?',
            'A watch-party game. Each square on the card names something that can happen in a football game, such as a touchdown, a fumble, a penalty flag or a coach\'s challenge, and guests mark the squares as those things happen on the screen. The first full line wins.'],
        ['Do guests need to know football to play?',
            'No, and that is the point of the game. A guest who does not follow football only has to ask "was that a sack?" and the fans in the room will answer. The second list, Commercials and party, needs no football knowledge at all.'],
        ['Can I use the cards for a high school or college game?',
            'Yes. The words are general football terms, so they fit any game on television or in the stands. Remove the squares that do not apply, such as halftime show or two-minute warning, where your game does not have them.'],
        ['How do we make it fair when everyone watches the same game?',
            'Every card has the same pool of words in a different arrangement, and each card leaves some words out, so lines complete at different times. Print the cards with the same set number, shuffle them face down, and let each guest draw one.'],
        ['How long does a game of football bingo last?',
            'A single line on a 5 × 5 card is usually completed some time in the first half. A full card can take the whole game and sometimes is never finished; if no one has a full card when the game ends, the guest with the most squares marked wins.'],
        ['What prizes work at a watch party?',
            'Keep them light: first pick of the wings, a bag of snacks, a gift card, or a small trophy that comes back every year. Playing for prizes, not money, keeps the game friendly for all ages.'],
    ],
    'guide' => [
        ['Something for the guests who came for the snacks', [
            'A game-day party always has two groups: the ones who watch every down and the ones who are there for the company and the food. Bingo gives both a reason to look at the screen, and gets the fans explaining the rules.',
        ], []],
        ['House rules to settle before kickoff', [], [
            ['Who decides', 'name one person whose call is final on whether a play counts.'],
            ['Replays', 'a play shown again in a replay counts once only.'],
            ['Overturned calls', 'a square marked for a call that is reversed on review stays marked, or comes off: choose one rule and keep it.'],
            ['Quarter prizes', 'give a small prize for the first new line in each quarter to keep late arrivals in the game.'],
        ]],
        ['Make a card for your own team', [
            'Type your own words into the box for a card that fits the people in your living room: a chant your friends always start, the snack that runs out first, the uncle who leaves at halftime. Keep the words general or personal as you like; the cards are made from whatever is in the box.',
        ], []],
    ],
];
