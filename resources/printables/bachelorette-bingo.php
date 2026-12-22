<?php

// Bachelorette bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// A clean list for a bachelorette weekend (the site is a family magazine); the second list is a photo scavenger hunt.

return [
    'title' => 'Bachelorette Bingo: Free Printable Cards',
    'description' => 'Free printable bachelorette bingo cards: bride sash, matching shirts, group selfie, dance floor and more. A clean game, with every card different.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Bachelorette Bingo Cards',
    'lead' => 'A clean game for the bride\'s last weekend out with her friends: 46 bachelorette words are in the box, from the bride sash to the group selfie, and every friend gets a different card.',
    'start' => 'bachelorette',
    'count' => 10,
    'first' => [],
    'lists' => [
        'bachelorette' => ['Bachelorette party', ['Bride sash', 'Tiara', 'Veil', 'Matching shirts', 'Group selfie', 'Dance floor',
            'Karaoke song', 'Toast to the bride', 'Happy tears', 'Maid of honor speech', 'Brunch', 'Mimosa', 'Mocktail', 'Pizza at midnight',
            'Sore feet', 'Shoes off', 'Someone says "woo!"', 'Stranger says congrats', 'Free dessert', 'Photo booth', 'Balloons',
            'Glitter', 'Pink outfit', 'White dress', 'Sunglasses', 'Spa robe', 'Face mask', 'Nail polish', 'Pajamas', 'Pillow talk',
            'Wedding talk', 'Story about the groom', 'Call from the groom', 'Old photo of the bride', 'College story', 'Inside joke',
            'Group chat', 'Lost phone', 'Late start', 'Coffee run', 'Road trip playlist', 'Pool float', 'Beach towel', 'Souvenir',
            'Friendship bracelet', 'Last dance'], 'Bachelorette Bingo'],
        'bachelorette-hunt' => ['Photo scavenger hunt', ['Bride with a stranger\'s hat', 'Group jumping photo', 'Photo with a street sign',
            'Photo with a dog', 'Photo with a waiter', 'Bride on the dance floor', 'Someone in a wedding dress', 'Another bride',
            'A couple married 20+ years', 'Something blue', 'Something borrowed', 'Something old', 'Something new', 'A heart shape',
            'The letter of her new name', 'A wedding cake', 'A bouquet of flowers', 'A ring that is not hers', 'A sunset',
            'Everyone in sunglasses', 'Whole group in one mirror', 'Bride with a dessert', 'A slow dance', 'A toast',
            'Matching shoes', 'A map or a sign of the city', 'A baby photo of the bride', 'The group asleep'], 'Photo Hunt Bingo'],
    ],
    'steps' => [
        ['Before the bachelorette party', [
            'The bachelorette list is in the box. Add the bride\'s own details: the groom\'s name, the city you are visiting, the song she always requests.',
            'Set the number of cards to the size of the group, and type the bride\'s name in the title.',
            'Press Print. Small cards, two to a page, fit in a purse or a back pocket.',
        ]],
        ['On the night or the weekend', [
            'Give out the cards at the first stop, with a pen each or a sheet of small stickers.',
            'Everyone marks a square when the thing happens. The maid of honor settles any argument.',
            'The first full line wins a small prize; the bride wins nothing and pays for nothing.',
        ]],
    ],
    'faq' => [
        ['What is bachelorette bingo?',
            'A spotting game for a bachelorette party. The squares name things that tend to happen on the bride\'s night out: a toast, a stranger saying congratulations, sore feet, a karaoke song. Friends mark them through the evening, and the first full line wins.'],
        ['Is this bachelorette bingo list clean?',
            'Yes. Every word on this page is fit for a party that includes mothers, aunts and future in-laws, or for a group that does not drink. Nothing in the game asks anyone to do a dare. If your group would like a different tone, you can type your own lines in the box.'],
        ['How does the photo scavenger hunt bingo work?',
            'Choose Photo scavenger hunt under Start from a list. Each square is a photo to take, such as the group jumping or the bride with a dessert. A square counts when the photo is on someone\'s phone. Ask before photographing strangers, and take no for an answer.'],
        ['Can bachelorette bingo be played at home or at a spa day?',
            'Yes. Remove the going-out words (dance floor, photo booth, stranger says congrats) and keep the ones that fit a night in: pajamas, face mask, nail polish, an old photo of the bride. Add your own, such as the movie snacks or a call from the groom.'],
        ['Who should run the game at a bachelorette party?',
            'Usually the maid of honor or whoever planned the weekend. With a spotting game there is little to run: hand out the cards, explain the one rule, and keep the prizes in your bag. The bride should play too, but she should not have to organize anything.'],
    ],
    'guide' => [
        ['A game that travels with the group', [
            'A bachelorette party moves: from brunch to the pool, from dinner to dancing. A game that needs a table and a caller gets left behind at the first stop. A card in a pocket goes everywhere, costs nothing and gives the group a running joke for the whole weekend.',
        ], []],
        ['Ways to play bachelorette bingo', [], [
            ['All weekend', 'one card each from Friday to Sunday, with a prize for the first full card at the farewell brunch.'],
            ['One evening', 'a line wins; print a fresh set for the second night so that the squares change.'],
            ['Photo hunt', 'two teams, one card each, and a time limit of an hour; the team with more squares wins.'],
            ['Bride trivia', 'type facts about the bride into the box, and the bride reads the questions over dinner.'],
        ]],
        ['Keeping the bride comfortable', [
            'The party is for her, so the list should suit her and not the loudest friend. Ask the bride, or someone close to her, whether there is anything she would not want on a card: an old boyfriend, a nickname, a story from college. A game that makes the bride wince is not worth playing.',
        ], []],
    ],
];
