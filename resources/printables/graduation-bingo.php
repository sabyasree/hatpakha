<?php

// Graduation bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The main list is a spotting game for the ceremony itself; the second is for the party afterward. No school names.

return [
    'title' => 'Graduation Bingo: Free Printable Cards',
    'description' => 'Free printable graduation bingo cards for the ceremony or the party: cap toss, tassel, diploma, long speech and more. Up to 100 different cards to print.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Graduation Bingo Cards',
    'lead' => 'A quiet game for the long ceremony and a loud one for the party after it: 46 graduation words are in the box, from tassel and diploma to the cap toss, and every guest gets a different card.',
    'start' => 'graduation',
    'count' => 12,
    'first' => [],
    'lists' => [
        'graduation' => ['Graduation ceremony', ['Cap', 'Gown', 'Tassel', 'Diploma', 'Decorated cap', 'Honor cords', 'Stole', 'Medal',
            'Processional', 'Graduation march', 'School band', 'Choir', 'National anthem', 'Principal', 'Guest speaker', 'Valedictorian',
            'Long speech', 'Quote in a speech', 'Joke in a speech', '"Follow your dreams"', '"The future"', 'Name mispronounced',
            'Handshake', 'Wave to the crowd', 'Loud cheer', 'Air horn', 'Proud tears', 'Crying parent', 'Bored little brother',
            'Phone held high', 'Camera flash', 'Program used as a fan', 'Bouquet', 'Balloons', 'Flower lei', 'Banner', 'School colors',
            'Bleachers', 'Folding chairs', 'Hot sun', 'Tassel turn', 'Cap toss', 'Group photo', 'Family photo', 'Hug', 'Yearbook'], 'Graduation Bingo'],
        'grad-party' => ['Graduation party', ['Congrats banner', 'Photo board', 'Baby pictures', 'Card box', 'Guest book', 'Sheet cake',
            'Cupcakes', 'Balloon arch', 'Yard sign', 'Backyard tent', 'Grill', 'Lemonade', 'Cooler', 'Playlist', 'Lawn games',
            'Neighbors', 'Grandparents', 'Teacher', 'Coach', 'Best friend', 'Toast', 'Thank-you speech', 'Gift card', 'Envelope',
            '"What\'s next?"', 'College shirt', 'Embarrassing story', 'Group selfie'], 'Grad Party Bingo'],
    ],
    'steps' => [
        ['Before graduation day', [
            'The ceremony list is in the box. Add words only your family will get: the graduate\'s nickname, a teacher known for long speeches, the school colors, one per line.',
            'Set the number of cards to the number of relatives coming. Four cards to a page fit in a pocket or a program.',
            'Press Print and bring pencils.',
        ]],
        ['During the ceremony or the party', [
            'At the ceremony, play silently: each person marks a square when they see or hear the thing, and nobody shouts "Bingo".',
            'The first to finish a line shows the card to the others after the caps are thrown.',
            'At the party, switch to the party list and play out loud, with the graduate as caller.',
        ]],
    ],
    'faq' => [
        ['What is graduation bingo?',
            'Bingo with the sights and sounds of a graduation in the squares: tassel, diploma, long speech, air horn, cap toss. Guests mark a square when it happens. It keeps children and grandparents alike going through a ceremony where hundreds of names are read.'],
        ['Is it rude to play graduation bingo during the ceremony?',
            'Not if you play quietly. Use a pencil, keep the card on your lap, stay silent when a line is full and put it away when your graduate walks. Leave the loud version for the party.'],
        ['What grades and schools does graduation bingo work for?',
            'Any of them: kindergarten and preschool, fifth and eighth grade promotions, high school and college. Remove what does not apply (a kindergarten ceremony has no valedictorian or honor cords) and add your own words.'],
        ['How do I play graduation bingo at the party?',
            'Choose the list "Graduation party" and hand a card to each guest as they arrive. Guests mark what they see through the afternoon, or the graduate draws and calls the words after the cake is cut. The first full line wins.'],
        ['Can I make graduation bingo about the graduate?',
            'Yes. Clear the box and type in facts and favorites: the first word they said, the sport they played, the car they learned to drive in. The caller reads each as a question and guests cover the answer. It works as a "how well do you know the graduate" game.'],
    ],
    'guide' => [
        ['Why families bring bingo to a graduation', [
            'A graduation ceremony is long, and each family is waiting for a few seconds of it. Younger brothers and sisters get restless, and so do adults. A spotting card gives everyone something to watch for until the name is called.',
            'The cards also make a keepsake: write the date and the graduate\'s name on the back and tuck one into the card box.',
        ], []],
        ['Graduation bingo for ceremony and party', [], [
            ['Silent spotting', 'during the ceremony each person marks what they notice; cards are compared afterward.'],
            ['Party call', 'the graduate reads the party words aloud between the food and the cake.'],
            ['Know the grad', 'squares hold answers about the graduate, and the caller asks the questions.'],
        ]],
        ['Prizes at a graduation party', [
            'A gift card for coffee, a bag of the graduate\'s favorite candy, or first place in the line for cake. Some families let the winner give the first toast.',
        ], []],
    ],
];
