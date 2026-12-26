<?php

// D393 Word search maker: the steps, the questions (the page's FAQPage data, word for word) and the ready-made word lists.
// Every list word fits a 15 x 15 grid (the longest has 11 letters). The US states are 20 of the 50, all spelled as the states spell them.

return [
    'steps' => [
        ['Make the puzzle', [
            'Type a title and your words, one per line, or start from a ready-made list.',
            'Choose the grid size (10 to 20 squares a side) and the level: Easy runs words across and down, Medium adds diagonals, Hard runs them every way, backwards too.',
            'Press New puzzle until you like the grid. If a word does not fit, the page names it so you can make the grid bigger or drop a word.',
        ]],
        ['Print it', [
            'Press Print puzzle. The puzzle with its word bank comes on page one and the answer key on page two.',
            'Print only page 1 for the players, or turn off the answer key before you print.',
            'Choose Save as PDF as the printer to keep a copy or send it to others.',
        ]],
    ],
    'faq' => [
        ['How do I make my own word search?',
            'Type a title and your words, one per line, choose the size and the level, and press Print puzzle. The puzzle is made in your browser; your words are not sent anywhere. Spaces in a word are left out in the grid, so "New York" is hidden as NEWYORK.'],
        ['How many words can a word search have?',
            'This maker takes up to 40 words. How many fit depends on the grid: a 15 x 15 grid holds 20 words of ordinary length easily, while a 10 x 10 grid is best with 8 to 12 short words. A word longer than the grid is wide cannot be placed, and the page tells you which words did not fit.'],
        ['What is the difference between easy, medium and hard?',
            'Easy hides words only left to right and top to bottom, which suits young children. Medium also runs words diagonally downward. Hard runs words in all eight directions, including backwards and upward, for older children and adults.'],
        ['Does the word search come with an answer key?',
            'Yes. The answer key prints on its own page after the puzzle, with every hidden word marked in the grid, so you can hand out page one and keep page two.'],
        ['Can I make a word search with numbers or other languages?',
            'No. The grid uses the 26 letters A to Z only, and words are shown in capital letters. Accents are dropped (café becomes CAFE), and a word with numbers or signs is listed as not used, with the reason.'],
        ['What size word search is best for kids?',
            'For children in kindergarten to second grade, a 10 x 10 or 12 x 12 grid on Easy with 8 to 10 short words is a good start. Older children usually manage 15 x 15 on Medium; Hard with 20 x 20 is a real challenge for adults.'],
        ['Is this word search maker free?',
            'Yes, free; we ask for your e-mail address the first time you print. Each printed page carries a small hatpakha.com line at the bottom and nothing else. You can print as many puzzles as you like for a class, a party or a newsletter.'],
    ],
    'lists' => [
        'thanksgiving' => ['Thanksgiving', ['PILGRIM', 'TURKEY', 'PUMPKIN', 'HARVEST', 'GRATITUDE', 'FAMILY', 'GRAVY', 'STUFFING', 'CRANBERRY', 'PARADE',
            'FOOTBALL', 'AUTUMN', 'FEAST', 'THANKFUL', 'CORN', 'PIE', 'SQUASH', 'NOVEMBER', 'LEAVES', 'MAYFLOWER']],
        'christmas' => ['Christmas', ['SANTA', 'REINDEER', 'SLEIGH', 'ELF', 'SNOWMAN', 'STOCKING', 'CANDY CANE', 'MISTLETOE', 'WREATH', 'ORNAMENT',
            'TINSEL', 'STAR', 'ANGEL', 'GINGERBREAD', 'PRESENTS', 'CAROLS', 'HOLLY', 'CHIMNEY', 'NORTH POLE', 'JINGLE BELLS']],
        'winter' => ['Winter', ['SNOW', 'ICE', 'FROST', 'MITTENS', 'SCARF', 'SLED', 'BLIZZARD', 'SNOWFLAKE', 'ICICLE', 'BOOTS', 'COCOA', 'FIREPLACE',
            'SKATING', 'DECEMBER', 'JANUARY', 'FEBRUARY', 'SNOWBALL', 'CHILLY', 'PENGUIN', 'HIBERNATE']],
        'animals' => ['Animals', ['ELEPHANT', 'GIRAFFE', 'LION', 'TIGER', 'ZEBRA', 'MONKEY', 'KANGAROO', 'PENGUIN', 'DOLPHIN', 'WHALE', 'RABBIT',
            'TURTLE', 'SQUIRREL', 'BEAR', 'WOLF', 'FOX', 'OWL', 'EAGLE', 'FROG', 'CAMEL']],
        'space' => ['Space', ['PLANET', 'STAR', 'MOON', 'SUN', 'COMET', 'ASTEROID', 'GALAXY', 'ORBIT', 'ROCKET', 'ASTRONAUT', 'MERCURY', 'VENUS',
            'EARTH', 'MARS', 'JUPITER', 'SATURN', 'URANUS', 'NEPTUNE', 'TELESCOPE', 'METEOR']],
        'states' => ['US states', ['ALASKA', 'ARIZONA', 'CALIFORNIA', 'COLORADO', 'FLORIDA', 'GEORGIA', 'HAWAII', 'IDAHO', 'ILLINOIS', 'KANSAS',
            'MAINE', 'MONTANA', 'NEVADA', 'NEW YORK', 'OHIO', 'OREGON', 'TEXAS', 'UTAH', 'VERMONT', 'WYOMING']],
    ],
];
