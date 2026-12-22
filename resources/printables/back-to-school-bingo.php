<?php

// Back to school bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// A first-day "find someone who" card: every square is something true of a classmate. The second list is plain
// first-day words for the youngest grades, who cannot yet walk the room and ask. No brand names.

return [
    'title' => 'Back to School Bingo: First-Day Icebreaker Cards',
    'description' => 'Free back to school bingo for the first day: "has a pet dog", "rode the bus today", "is left-handed". A different get-to-know-you card for every student.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Back to School Bingo Cards',
    'lead' => 'A first-day icebreaker that gets students out of their seats: each square is something true of a classmate, and the box holds 48 of them, so no two cards ask the same questions.',
    'start' => 'school-find',
    'count' => 30,
    'first' => [],
    'lists' => [
        'school-find' => ['Find someone who', ['Has a pet dog', 'Has a pet cat', 'Has a brother', 'Has a sister', 'Is an only child',
            'Walked to school today', 'Rode the bus today', 'Was born in another state', 'Speaks two languages', 'Has a birthday this month',
            'Has a summer birthday', 'Is left-handed', 'Wears glasses', 'Loves to read', 'Likes math best', 'Likes art best',
            'Likes recess best', 'Plays a sport', 'Plays an instrument', 'Can swim', 'Can ride a bike', 'Can whistle', 'Can do a cartwheel',
            'Loves pizza', 'Does not like pizza', 'Likes broccoli', 'Ate cereal this morning', 'Went camping this summer',
            'Went to a beach this summer', 'Visited grandparents', 'Stayed up late last night', 'Has moved houses', 'Is new to this school',
            'Has the same first letter as you', 'Has a name with five letters', 'Is wearing blue', 'Is wearing sneakers', 'Has a new backpack',
            'Likes to draw', 'Likes to dance', 'Likes to sing', 'Likes to build things', 'Has a fish or a bird', 'Has been on an airplane',
            'Has ridden a horse', 'Likes scary stories', 'Knows a joke', 'Has lost a tooth this year'], 'Find Someone Who'],
        'school-first-day' => ['First day of school words', ['Backpack', 'Pencil', 'Eraser', 'Notebook', 'Crayons', 'Markers', 'Glue stick',
            'Scissors', 'Ruler', 'Folder', 'Lunch box', 'Water bottle', 'Desk', 'Chair', 'Whiteboard', 'Teacher', 'Principal', 'Classroom',
            'Library', 'Cafeteria', 'Playground', 'Gym', 'School bus', 'Bell', 'Recess', 'Name tag', 'Cubby', 'Calendar', 'Line leader',
            'New friend', 'Schedule', 'Hallway'], 'First Day Bingo'],
    ],
    'steps' => [
        ['Before the first day', [
            'The Find someone who list is already in the box. Read it through and delete any line that does not suit your students, or add lines about your own town and school.',
            'Set the number of cards to your roster, plus two for students who join late.',
            'Choose 4 × 4 cards for a ten-minute game or 5 × 5 for twenty minutes, and print one card to a page so there is room to write a name in each square.',
        ]],
        ['On the day', [
            'Give every student a card and a pencil. They walk the room and ask classmates the questions on their card.',
            'When a classmate says yes, that classmate writes their first name in the square. One classmate may sign a card only once.',
            'The first student with a full line of names calls "Bingo!" and introduces the classmates in that line to the class.',
        ]],
    ],
    'faq' => [
        ['How do you play back to school bingo?',
            'Each student gets a card where every square describes a person: has a pet dog, is left-handed, went camping this summer. Students walk around, find a classmate who fits a square and ask them to sign it. The first with a full row, column or diagonal of signatures wins. No caller is needed, because the students do the asking.'],
        ['What grades is first-day bingo good for?',
            'The signing game works from about second grade up, when students can read the squares and write a name. For kindergarten and first grade, choose the First day of school words list and play it as a called game: you say "backpack", hold one up, and the children cover the word or the square you point to on a sample card.'],
        ['How long does a get-to-know-you bingo game take?',
            'Plan ten minutes for a 4 × 4 card and about twenty for a 5 × 5 card with a class of 25 to 30. Stop the game when three or four students have a line, then let everyone finish the square they are on.'],
        ['What if a student is shy or new to English?',
            'Let students work in pairs with one card between them, so nobody has to walk up to a stranger alone. Teach the one question frame first ("Do you have a pet dog?") and write it on the board. A student may also point to a square and let the classmate nod or shake their head.'],
        ['Should the teacher play too?',
            'Yes. Take a card yourself and let students collect your signature for one square. They learn something about you, and you can steer quiet students toward each other while you walk the room.'],
        ['Can I use the same cards with more than one class?',
            'Yes. Print one set for each class with a different set number, or print the same set again by typing the set number from the bottom of a card. Middle and high school teachers can print one large set and split it between periods.'],
    ],
    'guide' => [
        ['Why a signing game suits the first day', [
            'On the first day most students know a few classmates and are unsure of the rest. A card of questions gives them a reason to speak to someone new and words to say when they get there. Because the squares differ from card to card, two friends standing together still have to go and find different people.',
            'Keep the rule that one classmate signs a card only once. Without it, a student can fill a line with one friend\'s name and never leave their table.',
        ], []],
        ['First-day bingo by grade', [], [
            ['Kindergarten and first grade', 'the First day of school words list, 3 × 3 cards, called by the teacher with the real object held up.'],
            ['Second and third grade', 'the Find someone who list on 4 × 4 cards; read the squares aloud together before anyone stands up.'],
            ['Fourth and fifth grade', '5 × 5 cards, and the winner must say one more fact about each classmate in the winning line.'],
            ['Middle school homeroom', 'add squares about electives, sports teams and the schools students came from.'],
        ]],
        ['After the game', [
            'Do not throw the cards away. The signed squares are a ready list of facts about the class: use them for a graph of pets, a count of languages spoken, or a seating plan that puts students with something in common side by side.',
        ], []],
    ],
];
