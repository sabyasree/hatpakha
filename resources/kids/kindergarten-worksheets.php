<?php

// /kindergarten-worksheets/ : the hub for ages 5 to 6, in US wording (App\Support\KidsHub). Its own words only (D432).
return [
    'title' => 'Kindergarten Worksheets: Free Printable Activity Sheets',
    'description' => 'Free printable kindergarten worksheets and activity sheets: math, counting, letters, sight-word bingo, mazes and color by number.',
    'h1' => 'Free Kindergarten Worksheets',
    'h1More' => 'Printable math, reading-readiness and activity sheets for ages 5 and 6',
    'lead' => 'Kindergarten letter and math practice, plus the activity sheets that fill a spare fifteen minutes: mazes, color by number, bingo and seasonal packs.',
    'paper' => 'Letter',
    'skip' => ['potty-training-chart-printable'],
    'groups' => [
        ['id' => 'reading-readiness', 'h' => 'Letters, handwriting and first words', 'of' => ['letters', 'reading'], 'chips' => 'letter', 'chipsLabel' => 'Letter pages A to Z',
            'note' => 'Handwriting on three lines, and bingo games for letter names and sight words.'],
        ['id' => 'kindergarten-math', 'h' => 'Kindergarten math', 'of' => ['maths'], 'except' => ['addition-bingo'], 'chips' => 'number', 'chipsLabel' => 'Number pages 1 to 10',
            'note' => 'Counting and ten frames, more and less, number order, first addition and subtraction, shapes and telling time to the hour.'],
        ['id' => 'activity-sheets', 'h' => 'Kindergarten activity sheets', 'of' => ['puzzles', 'shapes', 'strokes'],
            'note' => 'Early-finisher and rainy-day pages. The mazes come out different on every print, so two children never copy the same one.'],
        ['id' => 'home-charts', 'h' => 'Charts and planners for home', 'of' => ['charts'],
            'note' => 'A school-morning routine, a chore chart and a reward chart, each with your own wording.'],
        ['id' => 'k-classroom', 'h' => 'Classroom labels, tags and certificates', 'of' => ['named'],
            'note' => 'For the first week and the last: name tags, shelf labels, first-day signs and awards.'],
    ],
    'guide' => [
        ['What kindergarten worksheets are good for', [
            'A worksheet is practice for something already taught, not the teaching itself. Use the math sheets after a child has counted real objects, and the letter sheets after the letter has been named, sounded and written large in the air.',
            'Because these sheets are made new each time you open them, the same page can be used for a quick check on Friday without anyone remembering Tuesday\'s answers.',
        ]],
        ['For teachers: centers, morning work and homework', [
            'Print one maze or color-by-number per child for a quiet center, or the kindergarten math sheet as morning work. The bingo cards come out different for every student, with a call list for you.',
            'For homework, a single side is enough at this age. Sending the sheet home with its date and the child\'s name already typed in saves a minute at every desk.',
        ]],
    ],
    'faq' => [
        ['Are these kindergarten worksheets free for classroom use?', 'Yes. Teachers may print and photocopy them for their own students at no cost, and parents may print them at home; we ask for your e-mail address the first time you print.'],
        ['Which kindergarten math skills are covered?', 'The sheets listed under Kindergarten math say what each one practices: counting, ten frames, comparing, number order, simple addition and take-aways, shapes and clocks. New kinds are added to the list when they are ready.'],
        ['Do the worksheets come with answer keys?', 'The puzzles that have one right answer, such as mazes and word puzzles, print a solution page. On other sheets the page itself says whether a key is included.'],
        ['Can I choose the difficulty?', 'On most sheets, yes: the number range on the math sheets, and easy, medium or hard on the mazes. Choose before you press Print.'],
        ['Is there a sight word worksheet?', 'There is a sight-word bingo game, which prints a different card for each player from a word list you can change to match your school\'s list.'],
        ['What paper size do the sheets use?', 'US Letter by default, or A4 if you choose it on the sheet. Both print one sheet to a page.'],
    ],
    'print' => 'Press Print on any sheet to send it to your printer on Letter or A4 paper, or save it as a PDF from the same window.',
];
