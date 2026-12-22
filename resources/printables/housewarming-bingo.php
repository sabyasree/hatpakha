<?php

// Housewarming bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Things seen and heard at a housewarming party; the second list is housewarming gifts, for gift bingo. No brand names.

return [
    'title' => 'Housewarming Bingo: Free Printable Cards',
    'description' => 'Free printable housewarming bingo cards: house tour, moving boxes, new keys, a potted plant and more. Every card different, for a new home party.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Housewarming Bingo Cards',
    'lead' => 'A game for the first party in a new home: 46 housewarming words are in the box, from the house tour to the last unpacked box, and every guest gets a different card.',
    'start' => 'housewarming',
    'count' => 20,
    'first' => [],
    'lists' => [
        'housewarming' => ['Housewarming party', ['House tour', 'Moving boxes', 'New keys', 'Welcome mat', 'Front porch', 'Backyard', 'Paint samples',
            'Bare wall', 'Unpacked box', 'Folding chairs', 'Paper plates', 'Potted plant', 'Bottle of wine', 'Scented candle', 'Fruit basket',
            'Homemade pie', 'Casserole', 'Pizza on the floor', 'New neighbor', 'Mail carrier', 'Doorbell', 'Garage', 'Closet space',
            'Kitchen island', 'Fireplace', 'Stairs', 'Guest room', 'Toolbox', 'Ladder', 'Smoke alarm beep', 'Lost remote', 'Mismatched mugs',
            'Shoes at the door', 'Dog explores', 'Kids pick rooms', '"Love the light"', '"Great location"', '"How was the move?"',
            'Moving day story', 'Commute talk', 'School talk', 'Garden plans', 'Remodel plans', 'First houseguest', 'Housewarming card',
            'Spare key for a friend'], 'Housewarming Bingo'],
        'housewarming-gifts' => ['Housewarming gifts', ['Potted plant', 'Candle', 'Welcome mat', 'Dish towels', 'Cutting board', 'Wine glasses',
            'Coffee mugs', 'Throw blanket', 'Picture frame', 'Cookbook', 'Toolbox', 'Flashlight', 'Fruit basket', 'Loaf of bread',
            'Jar of honey', 'Salt and pepper set', 'Coasters', 'Vase', 'Oven mitts', 'Hand soap', 'Spice rack', 'Herb garden',
            'Gift card', 'Board game', 'Doormat', 'Key hook', 'Wall clock', 'Bird feeder'], 'Gift Bingo'],
    ],
    'steps' => [
        ['Before the guests arrive', [
            'The housewarming list is in the box. Add words about your own home: the street name, the color of the front door, the room that is still full of boxes.',
            'Set the number of cards to the number of guests and type your family name or address in the title.',
            'Press Print and leave the cards on the kitchen counter, where housewarming guests end up anyway.',
        ]],
        ['During the open house', [
            'Guests take a card as they come in; people arrive and leave at different times, so play it as a spotting game.',
            'A square is marked when the thing is seen on the tour or heard in conversation.',
            'Anyone with a full line shows it to the host and picks a prize from a basket by the door.',
        ]],
    ],
    'faq' => [
        ['What is housewarming bingo?',
            'A bingo game for the first party in a new home. Its squares name what such a party always has: the house tour, an unpacked box, a potted plant, someone asking how the move went. Guests mark the squares as they walk around, and a full line wins a small prize.'],
        ['How do you play bingo at an open house with no set start?',
            'As a spotting game with no caller. Each guest plays from the minute they arrive until they leave, at their own pace. Because the cards differ, a guest who comes late has the same chance as one who came early. Keep the prizes by the door so that winners can collect on the way out.'],
        ['How does housewarming gift bingo work?',
            'Choose Housewarming gifts under Start from a list. If the hosts open presents during the party, guests mark each gift that matches a square. Many hosts do not open gifts in front of guests; in that case use the list as a guessing game, and check the cards when the gifts are opened later.'],
        ['Can the house tour itself be the game?',
            'Yes. Clear the box and type things for guests to find in the house, one per line: a blue lamp, the oldest book, a photo of the dog, the room with the best view. Guests mark each as they find it. It sends people through the home without the hosts repeating the tour ten times.'],
        ['What are simple prizes for a housewarming game?',
            'Small things for the winner\'s own home: a packet of flower seeds, a candle, a jar of jam, a kitchen magnet. A plant cutting from the new garden is a prize that costs nothing and is remembered.'],
    ],
    'guide' => [
        ['Why a new home party suits a walking game', [
            'A housewarming has no program. Guests drift in over a few hours, walk through the rooms, eat standing up and leave when they like. A game with a caller and a fixed start does not fit. A card that each guest carries around fits exactly, and it gives guests who know nobody a reason to look, ask and talk.',
        ], []],
        ['Three housewarming games on one card', [], [
            ['Spot it', 'the main list, marked as guests see the house and hear the usual housewarming remarks.'],
            ['Gift bingo', 'the gift list, marked as presents are opened or checked afterward.'],
            ['Find it', 'your own list of objects hidden in plain sight around the home, for guests on the tour.'],
        ]],
        ['For apartments, rentals and dorm rooms', [
            'A first apartment or a new rental deserves a party as much as a bought house. Remove the squares that do not apply (garage, backyard, remodel plans) and add the ones that do: the elevator, the view, the neighbor across the hall, the parking spot. The game needs 24 words for a 5 × 5 card.',
        ], []],
    ],
];
