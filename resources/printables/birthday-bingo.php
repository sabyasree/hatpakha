<?php

// Birthday bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Words of a birthday party for any age; the second list is birthday presents, for gift bingo while they are opened.

return [
    'title' => 'Birthday Bingo: Free Printable Party Cards',
    'description' => 'Free printable birthday bingo cards for kids and adults: cake, candles, balloons, party hats and more. Up to 100 different cards with the name on top.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Birthday Bingo Cards',
    'lead' => 'A party game for any age: 46 birthday words are in the box, from candles and balloons to the birthday song, and every guest gets a different card.',
    'start' => 'birthday',
    'count' => 12,
    'first' => [],
    'lists' => [
        'birthday' => ['Birthday party', ['Birthday cake', 'Candles', 'Balloons', 'Party hat', 'Presents', 'Wrapping paper', 'Ribbon', 'Bow',
            'Birthday card', 'Birthday song', 'Make a wish', 'Blow out the candles', 'Ice cream', 'Cupcakes', 'Sprinkles', 'Frosting',
            'Pizza', 'Juice box', 'Goodie bag', 'Streamers', 'Banner', 'Confetti', 'Party horn', 'Crown', 'Pinata', 'Candy',
            'Musical chairs', 'Treasure hunt', 'Face paint', 'Bubbles', 'Balloon animal', 'Magic trick', 'Dance party', 'Photo',
            'Best friend', 'Grandma', 'Grandpa', 'Cousins', 'Invitation', 'Thank-you note', 'Surprise', 'Party games', 'Sleepover',
            'Lollipop', 'Cake slice', 'Happy tears'], 'Birthday Bingo'],
        'birthday-gifts' => ['Birthday presents', ['Book', 'Puzzle', 'Board game', 'Stuffed animal', 'Art set', 'Crayons', 'Building blocks',
            'Toy car', 'Doll', 'Ball', 'Jump rope', 'Kite', 'Gift card', 'Socks', 'Pajamas', 'T-shirt', 'Backpack', 'Water bottle',
            'Bike helmet', 'Scooter', 'Card game', 'Science kit', 'Bracelet', 'Sticker book', 'Modeling clay', 'Flashlight', 'Slippers',
            'Piggy bank'], 'Present Bingo'],
    ],
    'steps' => [
        ['Get the birthday cards ready', [
            'The birthday list is in the box. Type the birthday person\'s name in the title so that it prints on top of every card.',
            'Set the number of cards to the number of guests. For children under six, choose 3 × 3 cards.',
            'Press Print. Cut out the caller\'s sheet and put the slips in a party hat.',
        ]],
        ['At the birthday party', [
            'Hand out the cards with stickers or small candies as markers, so that the cards can be played twice.',
            'Let the birthday child draw the slips from the hat and read each word, with help if needed.',
            'The first full line wins. Play on until three or four guests have won, then go to the cake.',
        ]],
    ],
    'faq' => [
        ['What is birthday bingo?',
            'Bingo with birthday words in the squares in place of numbers: cake, candles, balloons, party hat. A caller draws the words one by one and guests mark them on their cards. It is a calm sitting game that fits well between running games and the cake.'],
        ['What age is birthday bingo good for?',
            'From about four years old on 3 × 3 cards, with an adult pointing at the words, up to adults. For a milestone birthday such as a 40th or a 60th, replace part of the list with words from the person\'s life: their hometown, first car, favorite dish.'],
        ['How do I play gift bingo at a birthday party?',
            'Choose Birthday presents under Start from a list, or have guests write their own guesses on blank cards. As each present is opened, guests mark that square. It keeps the other children watching while one child opens gifts, which is the hardest part of many parties.'],
        ['Can I make birthday bingo about the birthday person?',
            'Yes. Clear the box and type 24 or more facts and favorites, one per line: the street they grew up on, their pet\'s name, the song they always sing. The caller reads each as a question ("Where was she born?") and guests mark the answer. Use only facts the person is glad to share.'],
        ['What can I use as bingo markers at a kids\' party?',
            'Stickers, cereal pieces, small candies, buttons or dried beans. Markers that sit on the card and are not ink let you clear the cards and play a second round. For children under three in the room, pick markers that are too big to swallow.'],
    ],
    'guide' => [
        ['Where bingo fits in a birthday party', [
            'A party for children goes best when loud games and quiet ones take turns. Bingo is the quiet one: guests sit at the table, which also happens to be where the cake will be served. Ten minutes of bingo just before the candles gets everyone seated without anyone being told to sit down.',
        ], []],
        ['Birthday bingo variations', [], [
            ['Present bingo', 'guests mark the gifts as they are opened and the first line picks a goodie bag first.'],
            ['This is your life', 'for a milestone birthday, squares hold places, people and moments from the guest of honor\'s years.'],
            ['Picture hunt', 'children mark a square when they find the thing in the party room: a bow, a banner, a party horn.'],
            ['Number of the day', 'for a seventh birthday, the first to mark seven squares wins a small extra prize.'],
        ]],
        ['Prizes for a birthday game', [
            'With young children it is wise to let everyone win something by the end. Keep a bowl of small prizes (stickers, pencils, bouncy balls) and play until each child has had a line, or give every player a prize when the first full card is called.',
        ], []],
    ],
];
