<?php

// Thanksgiving bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Its own 46-word list (the generator's shorter "thanksgiving" list is offered after it). The fourth Thursday of
// November. No history claims, no brand or parade names.

return [
    'title' => 'Thanksgiving Bingo: Free Printable Cards',
    'description' => 'Free printable Thanksgiving bingo cards for the family table or a class: turkey, stuffing, pumpkin pie, kids\' table and more. Up to 100 different cards.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Thanksgiving Bingo Cards',
    'lead' => 'A game for the fourth Thursday of November, while the turkey is in the oven or after the pie: 46 Thanksgiving words are in the box, from stuffing and gravy to the kids\' table, and every player gets a different card.',
    'start' => 'thanksgiving-table',
    'count' => 16,
    'first' => ['thanksgiving'],
    'lists' => [
        'thanksgiving-table' => ['Thanksgiving table', ['Turkey', 'Stuffing', 'Gravy', 'Mashed potatoes', 'Sweet potatoes', 'Cranberry sauce',
            'Green bean casserole', 'Corn', 'Dinner rolls', 'Butter', 'Mac and cheese', 'Collard greens', 'Cornbread', 'Pumpkin pie',
            'Pecan pie', 'Apple pie', 'Whipped cream', 'Leftovers', 'Wishbone', 'Drumstick', 'Carving knife', 'Gravy boat', 'Oven',
            'Apron', 'Tablecloth', 'Centerpiece', 'Candles', 'Kids\' table', 'Extra chairs', 'Grandma', 'Grandpa', 'Cousins', 'Aunt',
            'Uncle', 'Long drive', 'Airport', 'Parade on TV', 'Football', 'Nap', 'Giving thanks', 'Harvest', 'Cornucopia', 'Fall leaves',
            'Pumpkin', 'Food drive', 'Dishes'], 'Thanksgiving Bingo'],
        'family-dinner' => ['Dinner moments', ['"Is it ready yet?"', '"Who made this?"', '"Save room for pie"', 'Second helping',
            'Someone asks for the recipe', 'Someone arrives late', 'Someone falls asleep', 'A dish is forgotten in the oven',
            'Gravy spill', 'Burnt rolls', 'Baby pictures come out', 'Old family story', 'Loosened belt', 'Fight over the wishbone',
            'Dog under the table', 'Kids run through the kitchen', 'Phone at the table', 'Game on in the background',
            'Someone says what they are thankful for', 'Toast', 'Group photo', 'Leftovers packed to go', 'Dish towel on a shoulder',
            'Smoke alarm', 'Walk after dinner', 'Card game', 'Pie for breakfast plans', 'Long goodbye at the door'], 'Dinner Bingo'],
    ],
    'steps' => [
        ['The day before', [
            'The Thanksgiving list is in the box. Add your family\'s own dishes and habits (the aunt\'s famous salad, the yearly argument about the parade), one per line.',
            'Set the number of cards to the number of people coming, children included.',
            'Press Print and put a card and a pencil at each place.',
        ]],
        ['On Thanksgiving Day', [
            'For a called game, one person reads the words while the turkey rests; use dried corn kernels or cranberries as markers.',
            'For a spotting game, guests mark the dinner moments as they happen through the meal.',
            'The first full line wins, and gets the first slice of pie.',
        ]],
    ],
    'faq' => [
        ['What is Thanksgiving bingo?',
            'Bingo with Thanksgiving words in the squares in place of numbers: turkey, stuffing, cranberry sauce, kids\' table, nap. Families play it on the day, teachers in the short week before, and senior centers at their holiday meal.'],
        ['When is Thanksgiving?',
            'In the United States, Thanksgiving is the fourth Thursday of November every year. The date changes but the day does not. Canada has its own Thanksgiving in October.'],
        ['When is the best time to play Thanksgiving bingo?',
            'In the waiting times: while the turkey is still in the oven and the children are underfoot, or in the slow hour between dinner and dessert. A spotting card can also sit by each plate for the whole meal.'],
        ['What is on the dinner moments list?',
            'Twenty-eight things that happen at many family dinners: someone asks for the recipe, the rolls burn, a dish is forgotten in the oven, the dog waits under the table. Guests mark each as it happens. Replace them with your own family\'s habits for the most laughs.'],
        ['How can Thanksgiving bingo be used in a classroom?',
            'Play the called game with the main list in the days before the break. Add a writing step: when a student wins, they name one thing they are thankful for, and the class adds it to a list on the board. Leave out any dish that few of your students would know and add the foods their own families eat.'],
    ],
    'guide' => [
        ['A game for a full house on Thanksgiving', [
            'Thanksgiving puts many people of different ages in one house for many hours, with a kitchen that needs to be left alone. A game that takes everyone at once, from a five-year-old to a great-grandmother, is worth having ready.',
            'Tables differ from family to family. The list has the dishes most often named, but the best card is the one with your own menu on it.',
        ], []],
        ['Thanksgiving bingo, three ways', [], [
            ['Kids\' table', 'the called game with the small card, run by a teenager while the adults cook.'],
            ['Dinner spotting', 'the dinner moments list, marked quietly by everyone from the first dish to the last.'],
            ['Thankful round', 'whoever covers a square says one thing they are thankful for before the next word is called.'],
        ]],
        ['Prizes on Thanksgiving Day', [
            'The first slice of pie, the wishbone, the best seat for the game, or a pass from washing the dishes. In a class, a pencil or a sticker; in a senior center, a small jar of jam or a seasonal candle.',
        ], []],
    ],
];
