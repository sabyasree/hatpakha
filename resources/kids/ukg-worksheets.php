<?php

// /ukg-worksheets/ : the hub for UKG (ages 5 to 6), written for India (App\Support\KidsHub). Its own words only (D432);
// it is not the US kindergarten page renamed.
return [
    'title' => 'UKG Worksheets: Maths, English, Hindi, Free Printable',
    'description' => 'UKG worksheets for Maths, English and Hindi: number names, addition, before and after, small letters, matra and barakhadi. Free: print on A4 or save a PDF.',
    'h1' => 'UKG Worksheets',
    'h1More' => 'Maths, English and Hindi practice for Upper Kindergarten (ages 5 to 6)',
    'lead' => 'UKG is the year before Class 1, and the worksheets step up with it: number names and first sums in Maths, neat small letters in English, matra in Hindi.',
    'paper' => 'A4',
    'groups' => [
        ['id' => 'ukg-maths-worksheets', 'h' => 'UKG Maths worksheets', 'of' => ['maths'], 'except' => ['addition-bingo'],
            'note' => 'Number names in words, what comes before, after and between, counting in tens, addition and subtraction without carrying, and reading the clock.'],
        ['id' => 'ukg-english-worksheets', 'h' => 'UKG English worksheets', 'of' => ['english'], 'except' => ['alphabet-bingo', 'sight-word-bingo', 'reading-bingo'], 'chips' => 'letter', 'chipsLabel' => 'Revise one letter',
            'note' => 'Small letters and capitals together on handwriting lines. Use the single-letter sheets to correct the few letters a child still reverses.'],
        ['id' => 'ukg-hindi-worksheets', 'h' => 'UKG Hindi worksheets', 'of' => ['hindi'],
            'note' => 'The whole varnamala to trace, then matra and barakhadi rows (क का कि की …) for children ready to join sounds.'],
        ['id' => 'ukg-bengali-worksheets', 'h' => 'UKG Bengali worksheets', 'of' => ['bengali'],
            'note' => 'Letters, numbers and the first juktakkhor, with a chart and flashcards for the wall and the revision box.'],
        ['id' => 'ukg-activity', 'h' => 'Activity and colouring sheets', 'of' => ['puzzles', 'shapes', 'strokes', 'reading'],
            'note' => 'Mazes, colour by number, bingo with sight words, and seasonal puzzle packs.'],
        ['id' => 'ukg-timetable-charts', 'h' => 'Time table, charts and labels', 'of' => ['charts', 'named'],
            'note' => 'A home study time table, a routine chart, notebook labels and certificates.'],
    ],
    'guide' => [
        ['What changes between LKG and UKG', [
            'In UKG, also called Senior KG or KG 2, children usually move from tracing to writing on their own, from counting to small sums, and in Hindi from single letters to matra. That is why Maths comes first on this page: it is where most of the new work is.',
            'Schools pace this differently. If a sheet is ahead of the class, leave it for the next term; the list is meant to be picked from, not finished.',
        ]],
        ['Before Class 1', [
            'Schools set their own expectations for children entering Class 1, and many share a list in the last term of UKG. The Maths and English sections here can be used as a quiet check against that list.',
            'For the summer break between UKG and Class 1, a mix works well: one Maths sheet, one handwriting sheet and one puzzle a day.',
        ]],
    ],
    'faq' => [
        ['Are UKG worksheets available as free PDF?', 'Yes, in this way: open the sheet, press Print and choose "Save as PDF". The sheet is saved to your device at no cost; we ask for your e-mail address the first time you print.'],
        ['Do the UKG Maths worksheets have answers?', 'The sum sheets can print an answer key as a last page. Switch it on or off on the sheet\'s own page before printing.'],
        ['Is there a number names worksheet, 1 to 100?', 'Yes. The number names page covers one to one hundred in words: write the name, write the number, match the two, or print a chart to keep in the notebook.'],
        ['Is there a UKG Hindi matra worksheet?', 'The Hindi varnamala page includes matra and barakhadi rows along with the swar and vyanjan. Choose what to print on that page.'],
        ['Which board are these worksheets for?', 'They are general practice sheets and suit CBSE, ICSE and state-board schools alike, since UKG has no single prescribed syllabus. Match them to your school\'s monthly plan.'],
        ['Do you have EVS or GK worksheets for UKG?', 'Not at present. Only the subjects with sections on this page are available.'],
    ],
    'print' => 'A4 and Letter are both offered on every sheet; select A4, then print, or save the page as a PDF for later.',
];
