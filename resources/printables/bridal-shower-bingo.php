<?php

// D432 Bridal shower bingo: the bingo card generator (resources/views/printables/bingo-card-generator.blade.php) opened on
// this theme. 'steps' and 'faq' are the page's words (faq = its FAQPage data, word for word); 'lists' are this theme's own
// word lists (shown before the generator's own), 'start' the list the page opens with. Plain, common words only.

return [
    'title' => 'Bridal Shower Bingo Printable: Free Gift Bingo Cards',
    'description' => 'Free printable bridal shower bingo cards with gift and wedding words: every card different, up to 100 cards, the bride\'s name on top. No sign-up.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Bridal Shower Bingo Cards',
    'lead' => 'Gift bingo for the bridal shower, ready to print: 48 common shower gifts already in the box, a different card for every guest, and a sheet to tick the gifts as the bride opens them. Change any word to match the registry.',
    'start' => 'bridal-gifts',
    'count' => 20,
    'lists' => [
        'bridal-gifts' => ['Bridal shower gifts', ['Toaster', 'Blender', 'Stand mixer', 'Coffee maker', 'Wine glasses', 'Champagne flutes',
            'Bath towels', 'Bed sheets', 'Comforter', 'Throw pillows', 'Picture frame', 'Cookbook', 'Knife set', 'Cutting board',
            'Pots and pans', 'Cast iron skillet', 'Slow cooker', 'Air fryer', 'Mixing bowls', 'Measuring cups', 'Dinner plates',
            'Silverware', 'Serving platter', 'Salad bowl', 'Casserole dish', 'Baking sheet', 'Oven mitts', 'Apron', 'Dish towels',
            'Candles', 'Vase', 'Lingerie', 'Robe', 'Bath salts', 'Bottle of wine', 'Spatula', 'Tea kettle', 'Coffee mugs', 'Placemats',
            'Tablecloth', 'Photo album', 'Wine opener', 'Ice cream maker', 'Food processor', 'Waffle maker', 'Laundry basket',
            'Vacuum', 'Throw blanket'], 'Bridal Shower Bingo'],
        'wedding' => ['Wedding words', ['Bride', 'Groom', 'Veil', 'Bouquet', 'Engagement ring', 'Wedding band', 'Honeymoon', 'Vows',
            'First dance', 'Wedding cake', 'Champagne', 'Toast', 'Maid of honor', 'Best man', 'Bridesmaid', 'Groomsmen', 'Flower girl',
            'Ring bearer', 'Something blue', 'Garter', 'Tuxedo', 'Rehearsal dinner', 'Aisle', 'Officiant', 'Reception', 'Centerpiece',
            'Confetti', 'Limo', 'Bachelorette party', 'Registry', 'Save the date', 'Invitation', 'Tiara', 'Kiss', 'I do', 'Mr. & Mrs.',
            'Diamond', 'Wedding dress', 'DJ', 'Photographer', 'Cake topper', 'Bouquet toss', 'Guest book', 'Seating chart'], 'Wedding Bingo'],
    ],
    'first' => [],
    'steps' => [
        ['Before the shower', [
            'The page opens with the bridal shower gift list in the box. Take out gifts that do not fit the couple and add things from their registry, one per line.',
            'Put the bride\'s name in the title if you like (up to 40 characters), and set the number of cards to the number of guests plus a few spare.',
            'Press Print cards. Two cards to a page on card stock is a good size; cut along the dashed line.',
        ]],
        ['At the shower', [
            'Give every guest a card and a pen as they sit down for the gifts.',
            'Each time the bride unwraps a gift that is on the cards, everyone who has it marks it. One person ticks it on the caller\'s sheet.',
            'The first guest with a full line calls "Bingo!". Check the line against the ticked sheet, hand over the prize and keep playing for a second winner or a full card.',
        ]],
    ],
    'faq' => [
        ['How do you play bridal shower bingo?',
            'Each guest gets a card filled with gifts the bride might receive. While she opens her presents, guests mark every gift on their card as it is unwrapped. The first to mark a full row, column or diagonal calls "Bingo!" and wins a small prize. There is no caller: the gifts are the calls.'],
        ['What do you put on bridal shower bingo cards?',
            'Gifts the bride is likely to open: kitchen things (stand mixer, knife set, slow cooker), home things (towels, sheets, candles) and a few personal ones (robe, lingerie). The best source is the couple\'s registry. For a game that is not tied to the gifts, use wedding words instead, such as veil, bouquet, first dance and something blue, and call them from the caller\'s sheet.'],
        ['How many bridal shower bingo cards do I need?',
            'One for every guest who will play, plus two or three spare for late arrivals. Every card in a set is different. If you need more later, type the same set number into the page, raise the number of cards and print only the last page or two: the first cards come out exactly the same as before, so the new ones are all different from them.'],
        ['Can guests write their own guesses on the cards?',
            'That is the other way to play: guests fill a blank card with the gifts they think the bride will get. This page prints the gifts for them instead, a different mix on every card, so nobody spends the first half hour writing and the game starts as soon as the first gift is opened.'],
        ['When should we play bingo at the bridal shower?',
            'During the gift opening. It is usually the longest part of a shower, and bingo keeps everyone watching each present. Hand out the cards just before the bride opens the first gift.'],
        ['What are good prizes for bridal shower bingo?',
            'Small, inexpensive ones: a scented candle, a box of chocolates, a small plant, a nail polish set or a coffee gift card. Have two or three, for the first line, a second line and a full card at the end.'],
        ['Can I put the bride\'s name on the cards?',
            'Yes. Type it in the title box, for example with the shower date, and it is printed at the top of every card. The title can be up to 40 characters long.'],
    ],
    // the page's own guide, under the generator
    'guide' => [
        ['Matching the cards to the registry', [
            'Gift bingo works best when the words on the cards are the gifts that will really be opened. Open the couple\'s registry before you print: keep the gifts that are on it, take out the ones that are not, and add any special things they asked for. A couple who already live together may have a toaster, but not a waffle maker.',
            'Keep more words than one card holds. A 5 × 5 card uses 24 words with the FREE space; with the 48 words in the list, each card holds a different half of them, so guests win at different times instead of all at once.',
        ], []],
        ['Other bingo games for the shower', [], [
            ['Wedding words bingo', 'choose the Wedding words list. A host calls the words from the caller\'s sheet, so it can be played before the gifts, at a virtual shower or at a bachelorette party.'],
            ['Full card for the last gift', 'after the first line wins, keep going until someone fills the whole card. Save the best prize for it.'],
            ['A quicker game', 'choose 4 × 4 cards. They need 16 words and fill sooner, which suits a small shower with few gifts.'],
            ['Shower far away', 'choose Save as PDF and e-mail the file. Each guest prints a card, or plays from the screen and keeps count.'],
        ]],
        ['Printing tips', [
            'Card stock or thick paper makes cards that do not flop in guests\' hands. Two cards to a page give squares big enough to write in. Print the caller\'s sheet once and keep it next to the bride: tick each gift as it is opened, then check a winning card against it.',
        ], []],
    ],
];
