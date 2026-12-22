<?php

// Gender reveal bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Words of a gender reveal party; the second list is old wives' tales about guessing, named as folklore and nothing more.

return [
    'title' => 'Gender Reveal Bingo: Free Printable Cards',
    'description' => 'Free printable gender reveal bingo cards: team pink, team blue, the big moment, guesses and more. Every card different, ready before the reveal.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Gender Reveal Bingo Cards',
    'lead' => 'A game for the wait before the big moment: 46 gender reveal words are in the box, from team pink and team blue to the countdown, and every guest gets a different card.',
    'start' => 'gender-reveal',
    'count' => 25,
    'first' => [],
    'lists' => [
        'gender-reveal' => ['Gender reveal party', ['Team pink', 'Team blue', 'Boy', 'Girl', 'Countdown', 'Big moment', 'Confetti', 'Balloon pop',
            'Reveal cake', 'Cupcake filling', 'Sealed envelope', 'Guessing board', 'Vote sticker', 'Pink lemonade', 'Blueberry muffins',
            'Bow tie', 'Hair bow', 'Baby bump', 'Ultrasound photo', 'Due date', 'Name ideas', 'Nursery plans', 'Proud grandma',
            'Proud grandpa', 'Big brother', 'Big sister', 'Aunt', 'Uncle', 'Happy tears', 'Cheering', 'Group hug', 'Phones out',
            'Video call', 'Old wives\' tale', 'Cravings', 'Baby kick', 'Tiny socks', 'Rattle', 'Teddy bear', 'Stroller', 'Crib',
            'Diapers', '"I knew it!"', '"I was sure!"', 'Second guess', 'Photo of the parents'], 'Gender Reveal Bingo'],
        'gender-tales' => ['Old wives\' tales', ['Carrying high', 'Carrying low', 'Sweet cravings', 'Salty cravings', 'Sour cravings',
            'Morning sickness', 'Ring on a string', 'Fast heartbeat', 'Slow heartbeat', 'Glowing skin', 'Cold feet', 'Round bump',
            'Pointed bump', 'Dream of a boy', 'Dream of a girl', 'Mother\'s hunch', 'Grandma\'s guess', 'Big sibling\'s guess',
            'Odd or even', 'Left side', 'Right side', 'Heartburn', 'Craving citrus', 'Craving meat', 'Graceful', 'Clumsy',
            'Shiny hair', 'Wedding ring test'], 'Old Wives\' Tales Bingo'],
    ],
    'steps' => [
        ['Before the reveal party', [
            'The gender reveal list is in the box. Add the parents\' names, the due month and any name ideas they are happy to share.',
            'Set the number of cards to the number of guests, and type the family name in the title.',
            'Press Print. Lay the cards out next to the guessing board with pink and blue pens.',
        ]],
        ['While everyone waits', [
            'Start the game as guests arrive, so that it is over before the reveal itself.',
            'A caller draws words from the caller\'s sheet, or guests mark what they see and hear at the party.',
            'Give the prize for the first line, then put the cards down for the countdown.',
        ]],
    ],
    'faq' => [
        ['What is gender reveal bingo?',
            'A bingo game with the words of a gender reveal party in the squares: team pink, team blue, the sealed envelope, the countdown. It fills the time while guests arrive and cast their guesses, and it is finished before the reveal, so that all eyes are on the parents for the moment itself.'],
        ['When should we play bingo at a gender reveal?',
            'Before the reveal. Guests come at different times and the reveal usually waits for everyone, so there is a gap of half an hour or more at the start. After the reveal people want to hug the parents and eat; a game then tends to be forgotten.'],
        ['What is the old wives\' tales round?',
            'A second list of the folk signs people have long used to guess: carrying high or low, sweet or salty cravings, a ring on a string. The parent-to-be reads out the ones that match the pregnancy, and guests mark them. These tales are folklore told for fun; they predict nothing.'],
        ['Can the guess be part of the bingo game?',
            'Yes. Print half the cards with the title "Team Pink" and half with "Team Blue", and let guests take the one that matches their guess. After the reveal, the winning team\'s cards go into a bowl for one extra prize drawing.'],
        ['What prizes suit a gender reveal game?',
            'Small treats in the two colors work well: wrapped chocolates, a candle, a small plant, a box of cookies. Avoid baby items as prizes; the guests are not the ones who need them.'],
    ],
    'guide' => [
        ['Filling the wait before the reveal', [
            'The reveal itself lasts a few seconds. The party around it lasts two hours, and most of that comes before the big moment. A bingo card gives the early guests something to do with their hands and gives both grandmothers a fair contest that has nothing to do with being right about the baby.',
        ], []],
        ['Ways to play at a gender reveal', [], [
            ['Called game', 'the host reads the words while the last guests are still arriving.'],
            ['Pink against blue', 'guests play in their guessing teams, and the first team with three winning cards takes the prize.'],
            ['Tales round', 'the parent-to-be calls the old wives\' tales that fit, and guests see which way the folklore leans.'],
        ]],
        ['A note on the reveal itself', [
            'Keep the reveal simple and safe: a cake, a box of balloons, an envelope opened by a grandparent. The game does not depend on how the news is shared, and the words on the cards fit any of these. If the parents later prefer to call it a baby celebration, change the title on the cards and remove the pink and blue squares.',
        ], []],
    ],
];
