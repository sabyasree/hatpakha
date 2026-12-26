<?php

// /pre-k-worksheets/ : the hub for ages 4 to 5, in US wording (App\Support\KidsHub). Its own words only (D432).
return [
    'title' => 'Pre-K Worksheets: Free Printable Sheets for Ages 4-5',
    'description' => 'Free pre-K worksheets for ages 4 and 5: letter tracing, name writing, numbers and counting, mazes, color by number and bingo. Printable.',
    'h1' => 'Free Pre-K Worksheets',
    'h1More' => 'Printable letters, numbers and fine-motor sheets for the year before kindergarten',
    'lead' => 'For four- and five-year-olds getting ready for kindergarten: count and write numbers, write the letters, and steady the hand with mazes, cutting lines and pictures to color.',
    'paper' => 'Letter',
    'skip' => ['potty-training-chart-printable'],
    'groups' => [
        ['id' => 'numbers-math', 'h' => 'Numbers, counting and first math', 'of' => ['numbers', 'maths'], 'chips' => 'number', 'chipsLabel' => 'Single numbers',
            'note' => 'Writing numerals, counting objects and ten frames. Pre-K math is mostly counting things and saying how many.'],
        ['id' => 'letter-tracing', 'h' => 'Letter tracing and names', 'of' => ['letters'], 'except' => ['alphabet-bingo'], 'chips' => 'letter', 'chipsLabel' => 'Single letters',
            'note' => 'Capital and small letters on three handwriting lines, and the child\'s own first and last name to trace.'],
        ['id' => 'fine-motor', 'h' => 'Fine motor: lines, scissors and mazes', 'of' => ['strokes'],
            'note' => 'For a hand that tires quickly or grips too hard: tracing patterns, cutting along curves and finding the way through a maze.'],
        ['id' => 'coloring-games', 'h' => 'Coloring, bingo and puzzles', 'of' => ['shapes', 'puzzles', 'reading'],
            'note' => 'Color by number practices reading numerals; alphabet bingo turns letter names into a game for a small group.'],
        ['id' => 'routines', 'h' => 'Routines and rewards', 'of' => ['charts'],
            'note' => 'Charts for the habits kindergarten will expect: getting dressed, packing a bag, a chore or two.'],
        ['id' => 'pre-k-classroom', 'h' => 'For the pre-K classroom', 'of' => ['named'],
            'note' => 'Labels, name tags and certificates typed once and printed for the whole class.'],
    ],
    'guide' => [
        ['Getting ready for kindergarten with worksheets', [
            'Kindergarten teachers commonly hope a new student can recognize and write their own name, hold a pencil with some control, count a small group of objects and use scissors safely. The groups on this page follow that list.',
            'Worksheets are one small part of that. A page of letters does the most good when an adult says the letter\'s name and sound while the child traces it.',
        ]],
        ['A simple weekly rhythm', [
            'Many families settle on three short sessions a week: one letter sheet, one number sheet, and one page chosen by the child, usually a maze or a picture to color. Ten minutes is long enough.',
            'Keep finished pages in a folder. Looking back at September\'s wobbly letters in the spring is the kind of proof of progress a four-year-old understands.',
        ]],
    ],
    'faq' => [
        ['What is the difference between preschool and pre-K worksheets?', 'Pre-K usually means the single year before kindergarten, for children who are four going on five. The sheets here assume a child can already draw lines and circles, and move on to letters, numerals and mazes.'],
        ['Are the pre-K worksheets free to print?', 'Yes, all of them, as often as you like, for home or for a classroom; we ask for your e-mail address the first time you print.'],
        ['Should my child trace capital or small letters first?', 'Schools differ. Many begin with capitals because their straight lines are easier to form, and add small letters soon after. The alphabet sheets let you print either, or both together.'],
        ['How do I print only one letter or number?', 'Use the single-letter and single-number pages listed under each group, or open the alphabet or number set and choose the one you want before printing.'],
        ['Do the mazes have answers?', 'Yes. The maze page prints a solution page after the mazes; leave it out of the stack you hand over.'],
        ['Can I save a worksheet as a PDF to print at school?', 'Yes. Press Print on the worksheet and pick "Save as PDF" as the printer. The file can go on a USB stick or in an e-mail to yourself.'],
    ],
    'print' => 'Sheets are sized for US Letter, with A4 one tap away, and print in black and white from your browser.',
];
