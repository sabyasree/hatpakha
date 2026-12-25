<?php

// Kindergarten math worksheets (/kindergarten-math-worksheets/): this page's own words and controls. Every statement
// describes what the page prints (resources/js/tools/learn-sheets.js, "kinder"): change the words when the sheets change.
// No sentence here is used on another page (D432).

return [
    'short' => 'Kindergarten math',
    'blurb' => 'Counting, ten frames, number bonds, more and less, first problems: eight kinds of sheet.',
    'ages' => '4-6',
    'country' => 'both',
    'thumb' => 'count',
    'title' => 'Kindergarten Math Worksheets: Free Printable, With Answers',
    'description' => 'Free printable kindergarten math worksheets: counting to 20, ten frames, number bonds, more and less, adding and subtracting within 10. With answers.',
    'h1' => 'Kindergarten Math Worksheets',
    'h1More' => 'Free to Print, New Numbers Every Time',
    'lead' => 'Choose a kind of sheet and press Print. The numbers are fresh on every sheet and the answer key comes after it, so the same page can be practiced again tomorrow without being the same page.',
    'random' => true,
    'sections' => [
        ['The sheet', [
            ['t' => 'select', 'k' => 'type', 'label' => 'Kind of sheet', 'value' => 'count10', 'options' => [
                'count10' => 'Count the shapes, 1 to 10',
                'count20' => 'Count the shapes, 1 to 20',
                'frames' => 'Ten frames, 1 to 10',
                'bonds' => 'Number bonds to 10',
                'more' => 'Which group has more?',
                'fewer' => 'Which group has fewer?',
                'add' => 'Addition within 10',
                'sub' => 'Subtraction within 10',
            ], 'hint' => 'Eight kinds, from counting to first problems.'],
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'Up to 10 in one print, no two alike.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'Each sheet again with its answers, after the last sheet.'],
        ]],
    ],
    'insideTitle' => 'The eight kindergarten sheets',
    'insideLead' => 'They follow the order most children meet these ideas in: counting things, seeing numbers as groups, comparing, then joining and taking away. In India the same sheets suit LKG and UKG, and the start of Class 1.',
    'inside' => [
        ['Count the shapes, 1 to 10', 'Eight boxes of circles, stars, hearts and other plain shapes in rows of five, with a small square for the number. Nursery and preschool children can do this one with help.'],
        ['Count the shapes, 1 to 20', 'The same sheet with up to twenty shapes in a box, set out in rows of five so a child can count a full row as five.'],
        ['Ten frames', 'Eight ten frames with dots. A child says how many dots there are and, with practice, how many squares are still empty.'],
        ['Number bonds to 10', 'Twelve bonds: 10 at the top, one part given, one part to find. The first step toward addition facts.'],
        ['More and fewer', 'Five pairs of groups to compare. One version asks for the group with more, the other for the group with fewer.'],
        ['Addition and subtraction within 10', 'Twenty problems written across, such as 4 + 3 = and 9 − 5 =, with a line for each answer.'],
    ],
    'steps' => [
        'Pick the kind of sheet from the list. The picture on the mat changes to show it.',
        'Ask for more than one sheet if you want a week of practice or a different page for each child at a table.',
        'Press Print, or press New sheet first to change the numbers. The answer keys print after the sheets.',
    ],
    'guideTitle' => 'Using these sheets with a five-year-old',
    'guide' => [
        ['Start with things, then paper',
            'A worksheet works best after the hands have done the idea. Count spoons, buttons or blocks first, then give the counting sheet as a way of writing down what the child already did. If the sheet comes first and feels hard, go back to the blocks; nothing is lost.'],
        ['One sheet is plenty',
            'Eight boxes or twenty short problems are sized for one sitting of ten minutes or so. Stop while it is still going well. A child who asks for another can have a new sheet with new numbers; a child who is tired has done enough for today.'],
        ['Which sheet for which class',
            'Counting to 10 and "which has more" fit preschool, pre-K, Nursery and LKG. Counting to 20, ten frames and number bonds fit kindergarten and UKG. The addition and subtraction sheets fit the second half of kindergarten, UKG and the first weeks of 1st grade or Class 1. Schools differ, so let the child, not the label, decide.'],
        ['Let the child check',
            'Hand over the answer key and a colored pencil when the sheet is done. Finding one\'s own slip and fixing it teaches more than a row of ticks from an adult, and it shows the child that checking is part of the work.'],
    ],
    'faq' => [
        ['Are these kindergarten math worksheets free?',
            'Yes. Print as many as you want for a home or a classroom. There is no account and no limit, and no e-mail address is needed (a box may offer our e-mail list before a print; you can skip it). Nothing is added to the sheet except a small hatpakha.com line at the bottom.'],
        ['Do the worksheets come with answers?',
            'Yes. Leave "Answer key at the end" switched on and every sheet is printed a second time with the answers written in. The key belongs to that exact sheet, because both are made from the same set of numbers.'],
        ['Can I get a different worksheet every day?',
            'Yes. Press New sheet and the numbers change. Asking for several sheets in one print gives several different pages at once, up to ten.'],
        ['Can LKG and UKG children use these sheets?',
            'Yes. The counting and comparing sheets match what LKG children practice, and ten frames, number bonds and sums within 10 match UKG maths. Choose A4 paper before printing in India.'],
        ['What is a ten frame?',
            'A ten frame is a box of ten squares, five on top and five below. Dots in the squares show a number, and the empty squares show how far it is from ten. It helps a child see 7 as "five and two" and as "three less than ten".'],
        ['Can I save a worksheet as a PDF?',
            'Yes. Press Print and choose "Save as PDF" as the printer. The file holds the sheets first and the answer keys after them, ready to print later or to send to a class group.'],
    ],
    'related' => ['counting-worksheets', 'addition-worksheets', 'subtraction-worksheets', 'before-after-between-worksheets', 'shapes-worksheets', 'hundred-chart-printable'],
];
