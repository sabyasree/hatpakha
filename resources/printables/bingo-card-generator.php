<?php

// D393 Bingo card generator: the steps, the questions (the page's FAQPage data, word for word) and the ready-made word lists.
// The sight words are the Dolch lists (Edward W. Dolch, "Problems in Reading", 1948): pre-primer 40 words, primer 52 words,
// as printed in the usual school copies of the Dolch Basic Sight Vocabulary.

return [
    'steps' => [
        ['Make the cards', [
            'Under Squares, choose Numbers 1–75 for classic bingo, or My own words.',
            'For words, pick a ready-made list and press Use this list, or type your own, one per line. A 5x5 card needs 24 words with the free space, 25 without.',
            'Add a title such as "Baby Shower Bingo", choose how many cards (up to 100) and how many go on a page.',
        ]],
        ['Print and play', [
            'Press the red Print button. Choose your printer, or Save as PDF to print later or send.',
            'Print the caller\'s sheet too: cut the squares apart and draw them from a bowl, or tick each one as you call it.',
            'Keep the set number (it is printed on every card). Type it in again later to print exactly the same cards.',
            'No time to cut slips? Call the game on this page calls every number or word once, in a mixed-up order, and keeps the list of those already called.',
        ]],
    ],
    'faq' => [
        ['How do I make bingo cards with my own words?',
            'Choose My own words, then type or paste your words, one per line (or start from one of the ready-made lists and change it). Add a title, choose the number of cards and press Print. Each card takes a different mix of your words in a different order.'],
        ['How many words do I need for a bingo card?',
            'A 5x5 card has 25 squares, so it needs 24 words with a free space in the middle, or 25 without one. A 4x4 card needs 16 words and a 3x3 card needs 8 (9 without the free space). More words than that is better: each card then gets a different set of words, so players do not all win at once. If your list is short, the page says how many more words it needs.'],
        ['Are all the bingo cards different?',
            'Yes. Every card in a set is checked against the others, and a card that came out the same as another is thrown away and drawn again, so no two cards in a set are identical. With only 24 words on a 5x5 card, every card holds the same words in a different order; add more words for more variety.'],
        ['What numbers go on a bingo card?',
            'Classic American bingo uses 75 numbers. The B column takes five numbers from 1 to 15, I from 16 to 30, N from 31 to 45 (four numbers, with the free space in the middle), G from 46 to 60 and O from 61 to 75.'],
        ['How do I print 4 bingo cards on one page?',
            'Choose 4 under Cards per page before you print. One card to a page gives big squares for young children; 2 or 4 to a page save paper. Cut the sheets apart along the dotted lines. For seniors and players with low vision, turn on Large print: each card fills its own page with bigger, bolder words and numbers, and the caller\'s sheet prints larger too.'],
        ['What is a caller\'s sheet?',
            'It is the list of every number (by column) or every word on the cards, printed after the cards. Cut the squares apart and pull them from a bowl or a hat one at a time, or keep the sheet whole and tick each one as you call it, so you can check a winning card. To play without paper slips, use Call the game under the print controls: it shows the numbers or words one at a time in a mixed-up order, with a full-screen view for a TV or projector.'],
        ['Can I print the same bingo cards again?',
            'Yes. Every card shows its card number and the set number. Type the same set number into the page with the same words and settings, and you get exactly the same cards again, for example to print a lost card or more copies for a second game.'],
        ['Is this bingo card generator free?',
            'Yes, it is free, with no watermark beyond a small hatpakha.com line at the bottom of each page; we ask for your e-mail address the first time you print. Your words stay in your browser; they are not sent to us.'],
    ],
    // ready-made lists the reader can start from and change; plain words people use for these games
    'lists' => [
        'baby' => ['Baby shower', ['Diapers', 'Baby bottle', 'Pacifier', 'Onesie', 'Rattle', 'Crib', 'Stroller', 'Car seat', 'Bib', 'Blanket',
            'Booties', 'Teddy bear', 'Baby wipes', 'Lullaby', 'Baby bath', 'Burp cloth', 'Swaddle', 'Teether', 'Baby monitor', 'Night light',
            'High chair', 'Diaper bag', 'Board book', 'Baby socks', 'Mittens', 'Sleeper', 'Changing pad', 'Baby lotion', 'Hooded towel',
            'Bouncer', 'Play mat', 'Sippy cup', 'Baby hat', 'Mobile', 'Bassinet']],
        'christmas' => ['Christmas', ['Santa', 'Reindeer', 'Rudolph', 'Sleigh', 'Elf', 'Snowman', 'Stocking', 'Candy cane', 'Mistletoe', 'Wreath',
            'Ornament', 'Tinsel', 'Star', 'Angel', 'Gingerbread', 'Cookies', 'Milk', 'Chimney', 'Presents', 'Bow', 'Wrapping paper',
            'Christmas tree', 'Lights', 'Holly', 'Jingle bells', 'Carols', 'Snowflake', 'North Pole', 'Hot cocoa', 'Nutcracker',
            'Poinsettia', 'Eggnog', 'Fireplace', 'Sled', 'Scarf']],
        'thanksgiving' => ['Thanksgiving', ['Turkey', 'Stuffing', 'Gravy', 'Mashed potatoes', 'Cranberry sauce', 'Pumpkin pie', 'Corn', 'Dinner rolls',
            'Sweet potatoes', 'Green beans', 'Pilgrims', 'Mayflower', 'Parade', 'Football', 'Wishbone', 'Leftovers', 'Family', 'Gratitude',
            'Harvest', 'Fall leaves', 'Cornucopia', 'November', 'Apple pie', 'Pecan pie', 'Feast', 'Napkin', 'Thankful', 'Acorn', 'Scarecrow',
            'Squash', 'Gobble gobble', 'Grandma', 'Nap', 'Dessert', 'Table']],
        'preprimer' => ['Sight words: pre-primer', ['a', 'and', 'away', 'big', 'blue', 'can', 'come', 'down', 'find', 'for', 'funny', 'go', 'help',
            'here', 'I', 'in', 'is', 'it', 'jump', 'little', 'look', 'make', 'me', 'my', 'not', 'one', 'play', 'red', 'run', 'said', 'see',
            'the', 'three', 'to', 'two', 'up', 'we', 'where', 'yellow', 'you']],
        'primer' => ['Sight words: primer', ['all', 'am', 'are', 'at', 'ate', 'be', 'black', 'brown', 'but', 'came', 'did', 'do', 'eat', 'four',
            'get', 'good', 'have', 'he', 'into', 'like', 'must', 'new', 'no', 'now', 'on', 'our', 'out', 'please', 'pretty', 'ran', 'ride',
            'saw', 'say', 'she', 'so', 'soon', 'that', 'there', 'they', 'this', 'too', 'under', 'want', 'was', 'well', 'went', 'what',
            'white', 'who', 'will', 'with', 'yes']],
        'road' => ['Road trip', ['Stop sign', 'Gas station', 'Cow', 'Horse', 'Bridge', 'Tunnel', 'Big truck', 'Motorcycle', 'Police car',
            'Fire truck', 'School bus', 'Speed limit sign', 'Rest stop', 'Billboard', 'Water tower', 'Train', 'Red barn', 'Tractor',
            'Out-of-state plate', 'Mile marker', 'Traffic light', 'Traffic cone', 'Bicycle', 'Dog in a car', 'RV', 'Airplane', 'Windmill',
            'Lake', 'River', 'American flag', 'Toll booth', 'Ambulance', 'Exit sign', 'Car wash', 'Convertible']],
        'halloween' => ['Halloween', ['Pumpkin', 'Jack-o\'-lantern', 'Ghost', 'Witch', 'Black cat', 'Bat', 'Spider', 'Spider web', 'Skeleton',
            'Mummy', 'Vampire', 'Zombie', 'Candy', 'Costume', 'Trick or treat', 'Broomstick', 'Cauldron', 'Haunted house', 'Full moon', 'Owl',
            'Scarecrow', 'Candy corn', 'Mask', 'Graveyard', 'Monster', 'Werewolf', 'Treat bag', 'Caramel apple', 'Witch hat', 'Pumpkin patch',
            'Pirate', 'Superhero', 'Princess', 'Flashlight', 'Doorbell']],
    ],
];
