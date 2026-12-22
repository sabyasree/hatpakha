<?php

// Ramadan bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Everyday words of the month in their common English spellings. The month moves through the year: no date is given.
// Eid has its own page (eid-bingo.php); this one is for the month itself.

return [
    'title' => 'Ramadan Bingo: Free Printable Cards',
    'description' => 'Free printable Ramadan bingo cards for children and families: crescent moon, iftar, dates, lantern, charity and more. A different card for every player.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Ramadan Bingo Cards',
    'lead' => 'A family game for the evenings of the month, after iftar: 46 Ramadan words are in the box, from crescent moon and dates to lantern and charity, and every player gets a different card.',
    'start' => 'ramadan',
    'count' => 20,
    'first' => [],
    'lists' => [
        'ramadan' => ['Ramadan', ['Crescent moon', 'Moon sighting', 'Fasting', 'Suhoor', 'Iftar', 'Dates', 'Water', 'Dawn', 'Sunset',
            'Call to prayer', 'Prayer', 'Prayer mat', 'Mosque', 'Minaret', 'Quran', 'Night prayers', 'Charity', 'Kindness', 'Patience',
            'Gratitude', 'Sharing food', 'Family', 'Neighbors', 'Guests', 'Lantern', 'String lights', 'Ramadan calendar',
            'Good deeds jar', 'Lentil soup', 'Samosa', 'Fruit salad', 'Rice', 'Kebab', 'Sweet drink', 'Milk', 'Tea', 'Dessert',
            'Early morning', 'Alarm clock', 'Prayer cap', 'Headscarf', 'Prayer beads', 'Ramadan Mubarak', 'Twenty-nine or thirty days', 'Stars',
            'Eid is coming'], 'Ramadan Bingo'],
        'good-deeds' => ['Good deeds', ['Help set the table', 'Help clear the table', 'Share a toy', 'Say a kind word', 'Call a grandparent',
            'Give to charity', 'Smile at someone', 'Make a card for a neighbor', 'Take food to a neighbor', 'Help in the kitchen',
            'Tidy my room', 'Read with a sibling', 'Say thank you', 'Say sorry', 'Forgive someone', 'Water the plants', 'Feed a pet',
            'Donate clothes', 'Donate a book', 'Let someone go first', 'Hold the door', 'Listen without interrupting', 'Learn a new word',
            'Visit someone who is sick', 'Help carry bags', 'Pick up litter', 'Be patient', 'Thank the cook'], 'Good Deeds Bingo'],
    ],
    'steps' => [
        ['Prepare the cards', [
            'The Ramadan list is in the box. Add the words your family uses, such as the dishes on your own iftar table, one per line.',
            'Set the number of cards to the number of players and choose a card size: 3 × 3 for small children.',
            'Press Print and keep the caller\'s sheet for the evening.',
        ]],
        ['Play after iftar', [
            'Hand out the cards with dried beans, buttons or date pits as markers.',
            'The caller reads a word, and an older child or adult can say a sentence about it.',
            'The first full line wins. Put the game away in good time for the night prayers.',
        ]],
    ],
    'faq' => [
        ['What is Ramadan bingo?',
            'Bingo with the words of the month in the squares in place of numbers: crescent moon, suhoor, iftar, dates, lantern, charity. Families play it in the evening, weekend schools use it with children, and teachers use it to explain the month to a class.'],
        ['When is Ramadan?',
            'Ramadan is the ninth month of the Islamic calendar, which follows the moon. On the everyday calendar it comes about ten or eleven days earlier each year, and the first day depends on the sighting of the new crescent moon. Check a calendar or your local mosque for the dates in the year you need.'],
        ['When should we play Ramadan bingo?',
            'After iftar, when the fast has been broken and the family is together, is the natural time. For young children who are not fasting, a weekend afternoon also works. Choose a time that does not run into prayers.'],
        ['How does the good deeds bingo card work?',
            'Choose the list "Good deeds" and print one card per child. There is no caller. Each square is a small kind act: help set the table, call a grandparent, share a toy. The child marks a square when it is done and tries to fill a line each week of the month.'],
        ['Can Ramadan bingo be used in a school classroom?',
            'Yes. The words are everyday ones and each opens a short explanation: what fasting from dawn to sunset means, why dates are eaten first, what charity has to do with the month. Use prizes that are not food, since some students may be fasting, and invite Muslim students to share only if they wish to.'],
    ],
    'guide' => [
        ['A quiet game for Ramadan evenings', [
            'During Ramadan, Muslims who are able to fast do not eat or drink from dawn to sunset, and the evening meal that breaks the fast, iftar, is often shared with relatives and neighbors. Children look forward to those evenings, and a short game gives them a part in them.',
            'Families and communities keep the month in their own ways and with their own foods. Change the list so that it matches your home.',
        ], []],
        ['Ways to play Ramadan bingo', [], [
            ['Family round', 'one called game after iftar, with a grandparent or older child as caller.'],
            ['Good deeds month', 'the good deeds card on the refrigerator, marked one kind act at a time until Eid.'],
            ['Learn the words', 'in a weekend class, the teacher explains each word as it is called and the children repeat it.'],
        ]],
        ['Prizes for Ramadan bingo', [
            'Stickers, a small lantern, a coloring book, a bookmark or coins for the child\'s charity jar. If the prize is a sweet, hand it out after sunset so that those who are fasting can enjoy it too.',
        ], []],
    ],
];
