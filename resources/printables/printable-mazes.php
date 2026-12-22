<?php

// Printable mazes (/printable-mazes/): this page's own words. title and description for search, the h1 in two halves, the
// lead, the steps ("How to use it"), a guide for parents and teachers, and the questions (the page's FAQPage data, word
// for word). Every statement describes what the page does (resources/js/tools/puzzle-page.js, pack.js): change the words
// when the mazes change. No sentence here is used on another page (D432).

return [
    'title' => 'Free Printable Mazes for Kids: Easy, Medium and Hard',
    'description' => 'Free printable mazes for kids in three sizes. Print up to six different mazes at once, each with its solution page. Black and white, no sign-up.',
    'h1' => 'Printable Mazes for Kids',
    'h1More' => 'Easy, Medium and Hard, with Solutions',
    'lead' => 'Pick a size, choose how many mazes you want and press Print. Every maze is new, no two in a print are alike, and each has exactly one way through.',
    'steps' => [
        [null, [
            'Choose the size: Easy for a first maze, Medium for most elementary grades, Hard for a child who wants a long one.',
            'Set how many mazes to print, from one to six. Each comes on its own page and each is different.',
            'Pick the shape that marks the start and the finish: a star, a heart, a pumpkin, a snowflake and nine more.',
            'Press Print. The solution pages come last, so you can leave them in the printer tray or keep them for checking.',
        ]],
    ],
    'guideTitle' => 'Choosing a maze for a child',
    'guide' => [
        ['Which size for which age',
            'The Easy maze is 8 squares across and 10 down, with paths wide enough for a thick crayon; most four- to six-year-olds finish it in a few minutes. Medium, at 14 by 18, suits first to third grade. Hard is 22 by 28 squares with narrow paths and long dead ends, and it will hold a fourth or fifth grader, or a patient adult, for a good while.'],
        ['What mazes are good for',
            'Following a path without touching the walls is pencil-control practice, the same small movements handwriting needs. A maze also asks a child to look ahead, give up on a dead end and try another way, which is planning and patience in a form that feels like play. Solving it backwards, from the finish, is a fair trick worth showing them.'],
        ['In a classroom or on a trip',
            'Print six different mazes and no two neighbors can copy each other; or print one and photocopy it when you want the whole class on the same page. Mazes need no reading, so they work for early finishers, indoor recess, a substitute\'s folder, a restaurant table or the back seat. A clipboard and one pencil are all the equipment.'],
    ],
    'packsLine' => 'Sixteen packs, each with a maze in the shape of its season beside a word search and a picture to color.',
    'faq' => [
        ['Are these printable mazes free?',
            'Yes. You can print as many mazes as you like, for home or for a classroom, without an account and without giving an e-mail address. The mazes are made in your own browser each time.'],
        ['Does every maze have a solution?',
            'Every maze has exactly one way from the start to the finish. They are built so that any two squares are joined by a single path, which means there are no loops and no second route. Turn on the solution pages to print each maze again with its way through marked in gray.'],
        ['How big is each maze?',
            'Easy is 8 by 10 squares, Medium is 14 by 18 and Hard is 22 by 28. Each maze fills one page of US Letter or A4 paper, with the start at the top left and the finish at the bottom right.'],
        ['Can I print different mazes for each child?',
            'Yes. Ask for up to six mazes and each one in the print is different. Press New mazes and print again for six more; you will not get the same maze twice in any practical sense, since each is drawn from a fresh random start.'],
        ['What do the shapes at the start and finish do?',
            'They mark where to begin and where to end, and they are outlines a child can color when the maze is done. There are thirteen to choose from, so a heart suits February, a pumpkin October and a snowflake the winter break.'],
        ['Can I save the mazes as a PDF?',
            'Yes. Press Print and choose "Save as PDF" as the printer. The file holds the mazes first and their solutions after, one to a page, and you can print it later or send it to a copier.'],
    ],
];
