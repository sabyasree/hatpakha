<?php

// Subtraction worksheets (/subtraction-worksheets/): this page's own words and controls (builder "arith" with op "sub").
// No sentence here is used on another page (D432).

return [
    'short' => 'Subtraction worksheets',
    'blurb' => 'Twenty take-away problems a sheet: within 5, 10, 20 or 100, with or without borrowing.',
    'ages' => '5-8',
    'country' => 'both',
    'thumb' => 'minus',
    'title' => 'Subtraction Worksheets: Free Printable, Within 10, 20, 100',
    'description' => 'Free printable subtraction worksheets with answers: take away within 5, 10, 20 or 100, with or without borrowing, across or in columns.',
    'h1' => 'Subtraction Worksheets',
    'h1More' => 'Within 5, 10, 20 and 100, With Answer Key',
    'lead' => 'A page of twenty subtraction problems at the level you set, from 3 − 1 to 82 − 47. No answer is ever below zero, and the answer key is printed from the same numbers as the sheet.',
    'random' => true,
    'script' => ['op' => 'sub'],
    'sections' => [
        ['The problems', [
            ['t' => 'seg', 'k' => 'range', 'label' => 'Numbers up to', 'value' => '10', 'options' => ['5' => '5', '10' => '10', '20' => '20', '100' => '100']],
            ['t' => 'seg', 'k' => 'regroup', 'label' => 'Borrowing (regrouping)', 'value' => 'no', 'options' => ['no' => 'Without', 'yes' => 'With', 'mixed' => 'Mixed'], 'when' => 'range=100'],
            ['t' => 'seg', 'k' => 'layout', 'label' => 'Written', 'value' => 'horizontal', 'options' => ['horizontal' => 'Across', 'vertical' => 'In columns'], 'hint' => 'Across: 9 − 4 = __. In columns: the smaller number under the bigger.'],
        ]],
        ['Sheets', [
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'Twenty new problems on every sheet you add.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'The sheet once more, answers included.'],
        ]],
    ],
    'insideTitle' => 'The four levels of subtraction',
    'insideLead' => 'The level names the biggest number a problem starts from. The number taken away is never larger than the number it is taken from.',
    'inside' => [
        ['Within 5', 'Starting numbers from 1 to 5: 4 − 1, 5 − 5, 3 − 0. A first meeting with the minus sign, for pre-K, LKG and kindergarten.'],
        ['Within 10', 'Starting numbers from 2 to 10, taking away at least 1: 9 − 4, 10 − 7. The usual kindergarten and UKG level.'],
        ['Within 20', 'Starting numbers from 11 to 20: 15 − 8, 19 − 12. Common in 1st grade and Class 1.'],
        ['Within 100', 'Two-digit problems such as 68 − 25 (no borrowing) and 52 − 37 (with borrowing), for 2nd grade and Class 2.'],
    ],
    'steps' => [
        'Set the biggest starting number. For 100, choose problems with borrowing, without it, or a mixture.',
        'Pick the layout. Columns leave space under each problem for the working.',
        'Press Print, or New sheet for another set of twenty.',
    ],
    'guideTitle' => 'Helping a child with subtraction',
    'guide' => [
        ['Take away, or find the difference',
            'Subtraction answers two different questions: "how many are left?" and "how many more?". 9 − 6 can be nine counters with six removed, or the gap between a row of six and a row of nine. Children who have seen both find the minus sign less mysterious.'],
        ['Use the addition they know',
            'For 13 − 8, many children find it easier to ask "8 and what make 13?". Practicing the number bonds to 10 and the addition facts to 20 makes subtraction faster, because each subtraction fact is an addition fact read the other way.'],
        ['Borrowing, step by step',
            'In 52 − 37 the ones column asks for 2 − 7. One ten is taken from the five tens and changed into ten ones, giving 12 − 7 in the ones and 4 − 3 in the tens. The "without borrowing" sheets leave this step out so column subtraction can be learned first.'],
        ['Check by adding',
            'A quick habit worth teaching: add the answer to the number taken away. If 52 − 37 gave 15, then 15 + 37 should give 52. A child who checks this way catches most slips without an answer key.'],
    ],
    'faq' => [
        ['Do any of the answers go below zero?',
            'No. On every sheet the number taken away is the same as or smaller than the number it is taken from, so the smallest possible answer is 0.'],
        ['What is the difference between borrowing and regrouping?',
            'They are two names for the same step. When the ones digit on top is too small, one ten is exchanged for ten ones. Older books say borrowing; many schools now say regrouping. The sheets work for both.'],
        ['Can I print only subtraction without borrowing?',
            'Yes. Choose numbers up to 100 and set Borrowing to "Without". In every problem the top ones digit is then at least as big as the bottom one.'],
        ['How many subtraction problems fit on a page?',
            'Twenty on each sheet, in two columns of ten when written across or four to a row when written in columns.'],
        ['Is this suitable for Class 1 and Class 2?',
            'Yes. Numbers up to 20 match what Class 1 and 1st grade usually practice, and numbers up to 100 match Class 2 and 2nd grade. Choose A4 paper for printing in India.'],
    ],
    'related' => ['addition-worksheets', 'kindergarten-math-worksheets', 'before-after-between-worksheets', 'skip-counting-worksheets', 'hundred-chart-printable', 'tables-2-to-20'],
];
