<?php

// Before, after, between worksheets (/before-after-between-worksheets/): this page's own words and controls (builder
// "beforeAfter" in learn-sheets.js). No sentence here is used on another page (D432).

return [
    'short' => 'Before, after, between',
    'blurb' => 'What comes before, after or between: sixteen rows of number boxes, up to 10, 20, 50 or 100.',
    'ages' => '4-7',
    'country' => 'both',
    'thumb' => 'between',
    'title' => 'Before, After, Between Worksheets: Free Printable',
    'description' => 'Before, after and between worksheets for kindergarten, UKG and Class 1: write the missing number, up to 10, 20, 50 or 100. Free, with answer key.',
    'h1' => 'Before, After, Between Worksheets',
    'h1More' => 'Missing Numbers to 10, 20, 50 or 100',
    'lead' => 'Rows of two or three boxes in counting order, with one or two left empty for the child to fill. Choose one kind of question or a mixture of all of them.',
    'random' => true,
    'sections' => [
        ['The sheet', [
            ['t' => 'select', 'k' => 'type', 'label' => 'Question', 'value' => 'mixed', 'options' => ['before' => 'What comes before?', 'after' => 'What comes after?', 'between' => 'What comes between?', 'both' => 'Before and after (two blanks)', 'mixed' => 'A mixture of all four']],
            ['t' => 'seg', 'k' => 'range', 'label' => 'Numbers up to', 'value' => '20', 'options' => ['10' => '10', '20' => '20', '50' => '50', '100' => '100']],
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'Sixteen rows on each; ask for up to ten sheets.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'The empty boxes filled in.'],
        ]],
    ],
    'insideTitle' => 'The four kinds of question',
    'insideLead' => 'An empty box has a heavier border than a filled one, so a young child can see at once where to write.',
    'inside' => [
        ['What comes before?', 'An empty box, then a number: the child writes the number that is one less. Before 8 comes 7.'],
        ['What comes after?', 'A number, then an empty box, for the number that is one more. After 19 comes 20.'],
        ['What comes between?', 'Two numbers with an empty box in the middle: 14, blank, 16.'],
        ['Before and after', 'One number in the middle with an empty box on each side, so the child writes both neighbors.'],
    ],
    'steps' => [
        'Pick a single kind of question to teach it, or the mixture to review.',
        'Choose how high the numbers go.',
        'Press Print. New sheet changes every row.',
    ],
    'guideTitle' => 'Teaching before, after and between',
    'guide' => [
        ['Why this matters',
            'Knowing a number\'s neighbors without counting from one is the base of adding 1, taking away 1, and later of place value. A child who can say what comes after 29 understands that the tens change; a child who must count from 1 to find it needs more time with the number line.'],
        ['After first, then before',
            'Saying what comes after follows the counting a child already knows. Saying what comes before means counting backwards, which is harder and worth practicing aloud first: "ten, nine, eight". Leave "between" until both are steady, since it needs both at once.'],
        ['Keep a number line in view',
            'Tape a strip of numbers to the table, or print a hundred chart, and let the child look. Finding the number, then pointing left for before and right for after, is the method; it is not cheating. The strip can come away when it stops being looked at.'],
        ['By class and grade',
            'Numbers up to 10 and 20 suit LKG, UKG, pre-K and kindergarten. Numbers up to 50 and 100 suit Class 1 and 1st grade. The tricky rows are the ones that cross a ten, such as 39, 40, 41, and they are the ones worth talking through.'],
    ],
    'faq' => [
        ['What is a before, after, between worksheet?',
            'It is a page of short number rows with gaps. The child writes the number that comes just before a given number, just after it, or between two numbers that are two apart.'],
        ['How many questions are on one sheet?',
            'Sixteen rows, in two columns of eight, numbered so that an adult can say "look again at number 5".'],
        ['Can I print only "what comes after" questions?',
            'Yes. Choose that question from the list and all sixteen rows ask it. The same works for before, for between, and for the two-blank rows.'],
        ['Does the worksheet go up to 100?',
            'Yes. Set "Numbers up to" to 100 and the rows are drawn from the whole range, including rows that cross a ten.'],
        ['Is this worksheet right for UKG?',
            'Yes. For UKG start with numbers up to 20; many UKG classes move on to 50 during the year. Class 1 children can use the sheets up to 100.'],
    ],
    'related' => ['number-names-worksheets', 'counting-worksheets', 'hundred-chart-printable', 'skip-counting-worksheets', 'kindergarten-math-worksheets', 'addition-worksheets'],
];
