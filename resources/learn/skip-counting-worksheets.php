<?php

// Skip counting worksheets (/skip-counting-worksheets/): this page's own words and controls (builder "skip" in
// learn-sheets.js). No sentence here is used on another page (D432).

return [
    'short' => 'Skip counting',
    'blurb' => 'Number lines with hops of 2, 5 or 10 and boxes to fill in, six lines a sheet.',
    'ages' => '5-8',
    'country' => 'both',
    'thumb' => 'line',
    'title' => 'Skip Counting Worksheets by 2s, 5s and 10s: Free Printable',
    'description' => 'Free printable skip counting worksheets: number lines with hops of 2, 5 or 10 and missing numbers to write in. Six lines a page, with answer key.',
    'h1' => 'Skip Counting Worksheets',
    'h1More' => 'Number Lines by 2s, 5s and 10s',
    'lead' => 'Six number lines on a page. Curved hops show the size of each step, and the boxes under the line wait for the numbers the child lands on.',
    'random' => true,
    'sections' => [
        ['The sheet', [
            ['t' => 'seg', 'k' => 'by', 'label' => 'Count by', 'value' => '2', 'options' => ['2' => '2s', '5' => '5s', '10' => '10s', 'mixed' => 'Mixed']],
            ['t' => 'seg', 'k' => 'blanks', 'label' => 'Empty boxes', 'value' => 'some', 'options' => ['some' => 'About half', 'most' => 'All but two'], 'hint' => '"All but two" shows only the first two numbers of each line.'],
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'Six lines on each sheet.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'All eight numbers of each line shown.'],
        ]],
    ],
    'insideTitle' => 'How the number lines work',
    'insideLead' => 'A line has eight marks. The first number is always given, so there is always a place to start from.',
    'inside' => [
        ['By 2s', 'The first line starts at 2: 2, 4, 6, 8. Later lines start further along, at numbers such as 12 or 18, so the child counts on and does not recite from memory.'],
        ['By 5s', 'Lines such as 5, 10, 15 and 35, 40, 45. Every answer ends in 5 or 0.'],
        ['By 10s', 'Lines such as 10, 20, 30 and 40, 50, 60, some of them passing 100.'],
        ['Mixed', 'Two lines each of 2s, 5s and 10s on one sheet. The small label above a line says which step it uses.'],
    ],
    'steps' => [
        'Choose the step: 2s, 5s, 10s, or a mixture of the three.',
        'Choose how many boxes are left empty.',
        'Press Print, or New sheet to change where the lines start.',
    ],
    'guideTitle' => 'Teaching skip counting',
    'guide' => [
        ['Count real pairs and fives',
            'Shoes, socks and eyes come in twos; fingers come in fives and tens. Counting the shoes by the door "two, four, six" gives the idea a meaning before it becomes a row of numbers. The worksheet then records what the child has already said aloud.'],
        ['What the hops show',
            'Each curved hop is one step of the same size, marked +2, +5 or +10. Tracing the hops with a finger while saying the numbers links the pattern to adding the same amount again and again, which is exactly what multiplication will turn out to be.'],
        ['Starting in the middle',
            'Reciting "5, 10, 15" from the start is memory. Carrying on from 35 is understanding. That is why most lines here begin somewhere along the way. If a line is hard, let the child count on by ones and circle every second or fifth number.'],
        ['Where it fits',
            'Counting by 10s is often met first, in kindergarten and UKG. Counting by 2s and 5s is practiced through 1st grade and Class 1, and by 2nd grade and Class 2 it becomes the tables of 2, 5 and 10.'],
    ],
    'faq' => [
        ['What is skip counting?',
            'Skip counting is counting forward by a number other than 1, such as 2, 4, 6, 8 or 10, 20, 30. Each number is the one before plus the same step.'],
        ['How many number lines are on a sheet?',
            'Six lines, each with eight numbers. With "About half" chosen, four of the eight are left for the child to write.'],
        ['Do the lines always start at the beginning?',
            'No. The first line of a sheet starts at the step itself, such as 2 or 5. The others start at a later multiple so that the child has to count on.'],
        ['Can I print skip counting by 5s only?',
            'Yes. Set "Count by" to 5s and all six lines use steps of five. The same goes for 2s and 10s.'],
        ['Does skip counting help with multiplication?',
            'Yes. The numbers said when counting by 5s are the answers of the 5 times table in order. A child who can skip count has already met those facts.'],
    ],
    'related' => ['hundred-chart-printable', 'multiplication-chart', 'tables-2-to-20', 'telling-time-worksheets', 'before-after-between-worksheets', 'addition-worksheets'],
];
