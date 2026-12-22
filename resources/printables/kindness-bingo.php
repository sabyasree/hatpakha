<?php

// Kindness bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// A challenge card: each square is one small kind act a child can do at school; the second list is for home.
// Nothing here costs money or needs an adult to buy anything.

return [
    'title' => 'Kindness Bingo: Free Printable Cards for Kids',
    'description' => 'Free printable kindness bingo for class or home: 48 small kind acts such as hold the door, give a compliment and write a thank-you note.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Kindness Bingo Challenge Cards',
    'lead' => 'A week or a month of small kind acts, one square at a time: hold the door, invite someone to play, thank the bus driver. Children mark a square when the act is done.',
    'start' => 'kindness-school',
    'count' => 30,
    'first' => [],
    'lists' => [
        'kindness-school' => ['Kind acts at school', ['Hold the door for someone', 'Say thank you to a helper', 'Give a compliment',
            'Share your supplies', 'Invite someone to play', 'Sit with someone new at lunch', 'Pick up litter',
            'Help clean up without being asked', 'Write a thank-you note', 'Draw a picture for someone', 'Let someone go first',
            'Smile at five people', 'Say good morning to a teacher', 'Help a classmate with work', 'Listen without interrupting',
            'Say sorry and mean it', 'Forgive someone', 'Share a snack', 'Read to a younger child', 'Thank the bus driver',
            'Thank the lunch staff', 'Thank the custodian', 'Help carry something', 'Tell a joke to cheer someone up',
            'Include someone who is left out', 'Use kind words all day', 'Give a high five', 'Help set the table',
            'Do a chore without being asked', 'Make a card for a family member', 'Call or write to a grandparent', 'Feed a pet',
            'Water a plant', 'Donate a book or a toy', 'Take turns in a game', 'Cheer for a teammate', 'Say something kind about yourself',
            'Tidy the classroom library', 'Return something that was lost', 'Hold back an unkind word', 'Ask someone how they are',
            'Learn a classmate\'s name', 'Welcome a new student', 'Lend a pencil', 'Push in a chair for someone', 'Help a neighbor',
            'Leave a kind note on a desk', 'Teach someone something you know'], 'Kindness Bingo'],
        'kindness-home' => ['Kind acts at home', ['Make your bed', 'Set the table', 'Clear the dishes', 'Help cook a meal', 'Hug a family member',
            'Say thank you for dinner', 'Play a game a sibling chooses', 'Read to a sibling', 'Feed the pet', 'Take out the trash',
            'Fold laundry', 'Put away your toys', 'Help carry groceries', 'Write a note for a parent', 'Call a grandparent',
            'Share the remote', 'Water the plants', 'Help a neighbor', 'Say good night to everyone', 'Let someone else choose the movie',
            'Tidy a shared room', 'Thank someone for a ride', 'Make a card for a neighbor', 'Give up your seat', 'Help find something lost',
            'Say "I love you"'], 'Kindness at Home'],
    ],
    'steps' => [
        ['Prepare the cards', [
            'The school list is in the box. Read it with your class in mind and change lines to fit your building: name the helpers your students see every day.',
            'Print 1 card to a page with the caller\'s sheet turned off; children need room to color each square.',
            'For a short challenge, choose 3 × 3 cards: eight acts in a week is a goal every child can reach.',
        ]],
        ['Through the week', [
            'Talk through the squares on the first morning, so every child knows what each act looks like.',
            'A child who does an act colors the square. No proof is asked for.',
            'At the end of each day, invite two or three children to tell about a square, as the doer or as the one who was helped.',
        ]],
    ],
    'faq' => [
        ['What is kindness bingo?',
            'A bingo card where each square is a small kind act: hold the door, share your supplies, write a thank-you note. Children carry out the acts over several days and mark each square when it is done. Nobody calls out words; the card is a personal challenge with a line or a full card as the goal.'],
        ['When do schools use kindness bingo?',
            'Any time of year. Common choices are the first weeks of school, when a class is learning to work together; February, around Valentine\'s Day and Random Acts of Kindness Day on February 17; World Kindness Day on November 13; and the weeks before winter break.'],
        ['Should there be prizes for kindness bingo?',
            'Many teachers prefer a class goal to prizes for individuals, so the acts stay about other people. Count the squares the whole class has colored and celebrate together at 100 or 200, with extra recess or a read-aloud. If you do reward lines, reward every child who finishes one, not only the first.'],
        ['How do I know the children really did the kind acts?',
            'You mostly do not, and that is fine. Asking for a signature on each square turns kindness into paperwork. A daily sharing circle works better: children tell what they did, and classmates who were helped can say so. Children notice quickly that the stories matter more than the colored squares.'],
        ['Can families do kindness bingo at home?',
            'Yes. Choose the Kind acts at home list, print one card for each family member and put them on the refrigerator. Adults play too. A week later, talk at dinner about which squares were easy and which took some courage.'],
        ['What if a square does not fit a child\'s life?',
            'Tell children at the start that they may swap any square for a kind act of their own and write it in. A child without a pet, a grandparent nearby or a sibling should never be stuck. The free square in the middle can also be "a kind act you thought of yourself".'],
    ],
    'guide' => [
        ['Small acts a child can do alone', [
            'Every square on this page is something a child can do without money, without a ride and without asking an adult to arrange it. That matters: a card with "donate to a charity" or "bake cookies for a neighbor" on it rewards the children whose parents have time and money. Keep any squares you add to the same rule.',
            'Mix squares that are easy (smile, say good morning) with a few that ask for some nerve (sit with someone new, say sorry and mean it). The hard ones are the ones children remember.',
        ], []],
        ['Ways to run it', [], [
            ['One week', '3 × 3 cards, a new line as the goal each day, and a sharing circle on Friday.'],
            ['One month', '5 × 5 cards kept in the desk; children color a square whenever one is done.'],
            ['Whole school', 'each class counts its colored squares and adds a paper link to a chain in the hallway for every ten.'],
            ['Buddy classes', 'older students help younger ones read the squares and plan how to do them.'],
        ]],
        ['Talking about it afterward', [
            'The conversation at the end is the lesson. Ask which act was hardest and why, how it felt to be on the receiving end, and which act the class wants to keep doing when the card is finished. Some classes choose one square to turn into a standing habit, such as greeting the custodian by name.',
        ], []],
    ],
];
