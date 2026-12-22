<?php

// Wedding bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Moments of an American wedding day, for guests at the reception; the second list is for children at the wedding.
// (Bridal shower bingo has a list keyed 'wedding'; these keys are different on purpose.)

return [
    'title' => 'Wedding Bingo: Free Printable Reception Cards',
    'description' => 'Free printable wedding bingo cards for the reception: first dance, cake cutting, bouquet toss, happy tears and more. Every card different, names on top.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Wedding Bingo Cards',
    'lead' => 'A table game for the reception: 46 wedding day moments are in the box, from the first kiss to the last dance, and every guest gets a different card.',
    'start' => 'wedding-day',
    'count' => 50,
    'first' => [],
    'lists' => [
        'wedding-day' => ['Wedding day moments', ['Walk down the aisle', 'Vows', 'Exchange of rings', 'First kiss', 'Happy tears', 'Flower girl',
            'Ring bearer', 'Father of the bride', 'Mother of the groom', 'Best man speech', 'Maid of honor speech', 'Toast', 'Clinking glasses',
            'First dance', 'Father-daughter dance', 'Mother-son dance', 'Cake cutting', 'Bouquet toss', 'Grand entrance', 'Receiving line',
            'Guest book', 'Seating chart', 'Centerpiece', 'Place card', 'Photographer', 'Group photo', 'Photo booth', 'DJ takes a request',
            'Slow song', 'Line dance', 'Kids on the dance floor', 'Grandparents dancing', 'Shoes off', 'Loosened tie', 'Someone cries',
            'Someone sings along', 'Wedding favor', 'Dessert table', 'Late-night snack', 'Sparkler exit', 'Decorated car',
            'Thank-you speech', 'Old friends meet again', 'Baby at the wedding', 'Selfie with the couple', 'Last dance'], 'Wedding Bingo'],
        'wedding-kids' => ['Wedding bingo for kids', ['Bride', 'Groom', 'Rings', 'Flowers', 'Cake', 'Kiss', 'Dancing', 'Music', 'Camera',
            'Balloons', 'Candles', 'White dress', 'Suit', 'Tie', 'Fancy shoes', 'Bouquet', 'Bubbles', 'Hug', 'Grandma', 'Grandpa',
            'Baby', 'Hat', 'Bow', 'Heart', 'Present', 'Clapping', 'Singing', 'Juice', 'Fork', 'Napkin'], 'I Spy at the Wedding'],
    ],
    'steps' => [
        ['The week of the wedding', [
            'The wedding day list is in the box. Remove moments that are not in your program and add your own: the song for the first dance, the name of the venue, a family tradition.',
            'Type the couple\'s names in the title. Set the number of cards to the number of seats.',
            'Press Print. Two cards to a page gives a size that sits well beside a dinner plate.',
        ]],
        ['At the reception', [
            'Place a card and a pen at each seat, or stack them at the center of each table.',
            'Guests mark a square when the moment happens. The best man or the DJ can remind the room once that the game is on.',
            'The first guest at each table with a full line wins the centerpiece or a small prize.',
        ]],
    ],
    'faq' => [
        ['What is wedding bingo?',
            'A game for wedding guests. The squares hold moments of the day, such as the first dance, the cake cutting, a loosened tie or grandparents dancing, and guests mark them as they happen. It is played at the tables during the reception and needs no caller.'],
        ['When is wedding bingo played during the reception?',
            'From the grand entrance to the last dance. The cards wait at the seats when guests sit down, and the game runs quietly under the dinner, the speeches and the dancing. It is most useful in the gaps: while the couple is away for photos, or between courses.'],
        ['Is there wedding bingo for children?',
            'Yes. Choose Wedding bingo for kids under Start from a list: thirty short words such as cake, rings, bubbles and bow, for an "I spy" game. Print 3 × 3 cards, one to a page, and put them at the children\'s seats with crayons. It keeps young guests busy through the speeches.'],
        ['How is wedding bingo different from bridal shower bingo?',
            'Bridal shower bingo is played before the wedding, usually as gift bingo while the bride opens presents. Wedding bingo is played on the day by all the guests, and its squares are things that happen at the ceremony and the reception.'],
        ['Will a game take attention away from the couple?',
            'It tends to do the opposite. To mark a square, guests have to watch the first dance, listen to the speeches and notice the cake being cut. Ask guests to mark quietly and to save the call of "Bingo" for a pause, never during the vows or a speech.'],
    ],
    'guide' => [
        ['A reception game that needs no announcer', [
            'A wedding reception has long stretches in which guests sit at a table with people they have just met. A card at each place gives the table a shared task and an easy first topic. It asks nothing of the couple or the staff, since the day itself calls the squares.',
        ], []],
        ['Wedding bingo variations', [], [
            ['Table against table', 'one card per table, and the first table to finish a line is released to the buffet first.'],
            ['Ceremony cards', 'a short 3 × 3 card for the ceremony only: the aisle, the vows, the rings, the first kiss.'],
            ['Love story trivia', 'facts about the couple typed into the box and read as questions by the best man.'],
            ['I spy for kids', 'the children\'s list, with a small bag of treats for every finished card.'],
        ]],
        ['Printing wedding bingo to match the day', [
            'The cards print in black on any paper, so they can match your stationery: use cream or colored card stock, and write the couple\'s names and the date in the title. Print a few more than the guest count, since some guests will want a clean card to take home.',
        ], []],
    ],
];
