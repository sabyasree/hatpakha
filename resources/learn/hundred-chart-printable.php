<?php

// Hundred chart (/hundred-chart-printable/): this page's own words and controls (builder "hundred" in learn-sheets.js).
// No sentence here is used on another page (D432).

return [
    'short' => 'Hundred chart',
    'blurb' => 'Full, blank and missing-number charts to 100 or 120, and charts to shade by 2s, 5s and 10s.',
    'ages' => '5-8',
    'country' => 'both',
    'thumb' => 'grid',
    'title' => 'Hundred Chart Printable: Full, Blank, Missing Numbers',
    'description' => 'Free printable hundred chart: numbers 1-100 or 1-120, a blank chart, missing-number charts with answers, and skip counting charts for 2s, 5s, 10s.',
    'h1' => 'Hundred Chart Printable',
    'h1More' => 'Full, Blank, Missing Numbers and Skip Counting',
    'lead' => 'The numbers 1 to 100 in ten rows of ten, large enough to point at. Print it complete, empty, with gaps to fill, or ready to color while counting by 2s, 5s or 10s.',
    'random' => true,
    'sections' => [
        ['The chart', [
            ['t' => 'select', 'k' => 'type', 'label' => 'Kind of chart', 'value' => 'full', 'options' => ['full' => 'Full chart', 'blank' => 'Blank chart', 'missing' => 'Missing numbers', 'skip2' => 'Skip counting by 2s', 'skip5' => 'Skip counting by 5s', 'skip10' => 'Skip counting by 10s']],
            ['t' => 'seg', 'k' => 'to', 'label' => 'Numbers', 'value' => '100', 'options' => ['100' => '1 to 100', '120' => '1 to 120'], 'hint' => 'The 120 chart adds two rows, 101 to 120.'],
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'Used by "Missing numbers": every sheet has different gaps.', 'when' => 'type=missing'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'For missing numbers and skip counting.'],
        ]],
    ],
    'insideTitle' => 'Six charts from one page',
    'insideLead' => 'All of them share the same grid, so a child who has learned the full chart knows where everything is on the others.',
    'inside' => [
        ['Full chart', 'Every number printed, 1 at the top left and 100 at the bottom right. For the wall, a folder or the back of a notebook.'],
        ['Blank chart', 'One hundred empty squares. Writing the numbers in, a row at a time, is solid practice in number order and neat figures.'],
        ['Missing numbers', 'About three numbers in ten are left out, in different places on every sheet. The key shows them in darker type.'],
        ['Skip counting by 2s, 5s, 10s', 'A full chart to color while counting, and an answer page with every second, fifth or tenth number shaded so the pattern shows.'],
    ],
    'steps' => [
        'Choose the kind of chart and whether it stops at 100 or 120.',
        'For missing numbers, set how many different sheets you want.',
        'Press Print. Charts with answers print the answer page last.',
    ],
    'guideTitle' => 'Things to do with a hundred chart',
    'guide' => [
        ['Read it across and down',
            'Moving one square right adds 1; moving one square down adds 10. Ask a child to start at 34 and go down three squares, and they have added 30 without writing a problem. That single idea makes the chart useful well beyond counting.'],
        ['See the patterns',
            'Shade the 5s and two straight columns appear. Shade the 10s and it is the last column. The 2s make stripes, which shows odd and even numbers better than any definition. Children enjoy guessing the shape before they color it.'],
        ['Games with a full chart',
            'Cover a number with a coin and ask which one is hidden. Give clues: "my number is in the row that starts with 61 and ends in 7". Race two counters from 1 to 100 with a die. One printed chart in a plastic sleeve lasts a year of these.'],
        ['Which chart for which class',
            'The full chart helps in kindergarten and UKG as soon as counting passes 20. Missing numbers and the blank chart fit 1st grade and Class 1. The 120 chart is common in US 1st grade, where children count to 120; skip counting charts lead into the tables in 2nd grade and Class 2.'],
    ],
    'faq' => [
        ['What is a hundred chart?',
            'A hundred chart is a 10 by 10 grid of the numbers 1 to 100 in order. Each row holds ten numbers, so numbers with the same last digit line up in a column.'],
        ['Can I print a blank hundred chart?',
            'Yes. Choose "Blank chart". The grid is printed with empty squares and a line of instruction, with space at the top for a name and date.'],
        ['How many numbers are missing on the missing-numbers chart?',
            'Thirty on the 1 to 100 chart and thirty-six on the 1 to 120 chart, scattered at random. Every new sheet has its gaps in new places.'],
        ['Why would I want a 120 chart?',
            'Going past 100 shows that the pattern carries on: 101, 102 and so on behave like 1, 2. Many US first grade classes count to 120 for that reason.'],
        ['How does the skip counting chart work?',
            'The child starts at 2, 5 or 10 and colors each number said while counting by that step. The answer page shows the same chart with those numbers shaded gray.'],
        ['Is the chart in color?',
            'No. It is black and white with light gray shading on the answer pages only, so it prints cheaply and photocopies well.'],
    ],
    'related' => ['skip-counting-worksheets', 'before-after-between-worksheets', 'multiplication-chart', 'counting-worksheets', 'number-names-worksheets', 'addition-worksheets'],
];
