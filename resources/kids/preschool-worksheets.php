<?php

// /preschool-worksheets/ : the hub for ages 3 to 4, in US wording (App\Support\KidsHub). Its own words only (D432).
return [
    'title' => 'Preschool Worksheets: Free Printables for Ages 3-4',
    'description' => 'Free preschool worksheets for ages 3 and 4: letter and number tracing, name tracing, pre-writing lines, shapes, coloring and cutting practice.',
    'h1' => 'Free Preschool Worksheets',
    'h1More' => 'Printable tracing, letters, numbers and shapes for ages 3 and 4',
    'lead' => 'Preschool worksheets for three- and four-year-olds: the letters of their own name, numbers with dots to count, lines and curves to steady the hand, and shapes to color.',
    'paper' => 'Letter',
    'groups' => [
        ['id' => 'letters', 'h' => 'Letters and names', 'of' => ['letters'], 'chips' => 'letter', 'chipsLabel' => 'A page for each letter',
            'note' => 'A child\'s own name is the best first word to trace. After that, take the alphabet a letter or two at a time.'],
        ['id' => 'numbers', 'h' => 'Numbers and counting', 'of' => ['numbers'], 'chips' => 'number', 'chipsLabel' => 'A page for each number',
            'note' => 'Each numeral comes with dots to count, so the shape of the number and the amount are learned together.'],
        ['id' => 'pre-writing', 'h' => 'Pre-writing and scissor skills', 'of' => ['strokes'], 'except' => ['printable-mazes'],
            'note' => 'If letters are still too hard, go back a step: lines, zigzags, waves and loops to trace, and dashed lines to cut along.'],
        ['id' => 'shapes-coloring', 'h' => 'Shapes, coloring and mazes', 'of' => ['shapes', 'puzzles', 'strokes'],
            'note' => 'Quiet-table sheets: shapes to trace and name, pictures to color, and easy mazes for four-year-olds.'],
        ['id' => 'charts', 'h' => 'Charts for home', 'of' => ['charts'],
            'note' => 'A reward chart, a routine chart for mornings and bedtime, and a potty chart, each with your child\'s name on it.'],
        ['id' => 'classroom', 'h' => 'For the preschool classroom', 'of' => ['named'],
            'note' => 'Name tags, cubby labels, first-day signs and certificates, made from your own class list.'],
    ],
    'guide' => [
        ['Which sheet first?', [
            'A three-year-old who is new to crayons should begin with the pre-writing lines: straight down, straight across, then slanted, then curved. These are the same strokes every letter is built from.',
            'Once circles and slanted lines look confident, move to name tracing, then to the alphabet. There is no need to finish A to Z in order; many teachers start with the letters in the child\'s name.',
        ]],
        ['How much, how often', [
            'One or two pages in a sitting is a sensible amount for this age. If a sheet is being rushed or scribbled over, it is better to stop and print a fresh one tomorrow than to push on.',
            'Preschool teachers often put the same sheet in a plastic sleeve so it can be traced with a dry-erase marker and wiped clean. That works with every tracing sheet here.',
        ]],
    ],
    'faq' => [
        ['Are these preschool worksheets really free?', 'Yes. Print as many copies as you need for your child or your class. There is no download limit and nothing to pay; we ask for your e-mail address the first time you print.'],
        ['What age are these worksheets for?', 'They were gathered for three- and four-year-olds, the year or two before pre-K. Each sheet shows its own age range, and many go on being useful at five.'],
        ['Do I download a PDF?', 'Each worksheet is made in your browser and sent straight to your printer with the Print button. If you want a file, choose "Save as PDF" in the print window.'],
        ['Can I make a worksheet with my child\'s name?', 'Yes. The name tracing worksheet takes any name you type and prints it in dotted letters on handwriting lines. For a class, paste the whole list and print a page per child.'],
        ['Can I use these in my preschool or daycare?', 'Yes. Teachers and daycare staff may print and copy them freely for their own children. Please link to this page instead of posting the files elsewhere.'],
        ['Why are the worksheets black and white?', 'So they print cleanly on any printer and cost little in ink. The child adds the color.'],
    ],
    'print' => 'Every sheet prints on US Letter or A4 from the Print button on its own page, one sheet to a page.',
];
