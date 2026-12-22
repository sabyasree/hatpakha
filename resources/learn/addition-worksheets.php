<?php

// Addition worksheets (/addition-worksheets/): this page's own words and controls (builder "arith" with op "add" in
// resources/js/tools/learn-sheets.js; the sums come from arithPool in learn-math.js). No sentence here is used on another page (D432).

return [
    'short' => 'Addition worksheets',
    'blurb' => 'Twenty problems a sheet: within 5, 10, 20 or 100, with or without regrouping.',
    'ages' => '5-8',
    'country' => 'both',
    'thumb' => 'plus',
    'title' => 'Addition Worksheets: Free Printable, Within 10, 20, 100',
    'description' => 'Free printable addition worksheets with answer key: problems within 5, 10, 20 or 100, with or without regrouping, across or in columns. New every time.',
    'h1' => 'Addition Worksheets',
    'h1More' => 'Within 5, 10, 20 and 100, With Answer Key',
    'lead' => 'Twenty addition problems on a page, at the size you choose. Each press of New sheet draws a new set, and no problem is repeated on a sheet while there are enough to choose from.',
    'random' => true,
    'script' => ['op' => 'add'],
    'sections' => [
        ['The problems', [
            ['t' => 'seg', 'k' => 'range', 'label' => 'Answers up to', 'value' => '10', 'options' => ['5' => '5', '10' => '10', '20' => '20', '100' => '100']],
            ['t' => 'seg', 'k' => 'regroup', 'label' => 'Regrouping (carrying)', 'value' => 'no', 'options' => ['no' => 'Without', 'yes' => 'With', 'mixed' => 'Mixed'], 'when' => 'range=100'],
            ['t' => 'seg', 'k' => 'layout', 'label' => 'Written', 'value' => 'horizontal', 'options' => ['horizontal' => 'Across', 'vertical' => 'In columns'], 'hint' => 'Across: 4 + 3 = __. In columns: one number under the other.'],
        ]],
        ['Sheets', [
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'Each sheet gets its own twenty problems.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'Every problem again with its answer.'],
        ]],
    ],
    'insideTitle' => 'The four levels of addition',
    'insideLead' => 'The level is set by the biggest answer on the sheet. Pick the one the child can mostly do; the sheet should be practice, not a test.',
    'inside' => [
        ['Within 5', 'Problems such as 2 + 3 and 4 + 0. There are only twenty of them, so one sheet holds every one. For preschool, pre-K, LKG and early kindergarten.'],
        ['Within 10', 'Both numbers are at least 1 and the answer is 10 or less: 6 + 3, 1 + 8. The core of kindergarten and UKG addition.'],
        ['Within 20', 'Answers from 11 to 20, such as 8 + 7 and 12 + 6. Usual in 1st grade and Class 1.'],
        ['Within 100', 'Two-digit problems such as 34 + 25 (no regrouping) or 47 + 36 (with regrouping). Usual in 2nd grade and Class 2. Columns suit this level best.'],
    ],
    'steps' => [
        'Choose the biggest answer: 5, 10, 20 or 100. At 100, say whether the problems should need regrouping.',
        'Choose problems written across or in columns.',
        'Press Print. The answer key, if switched on, follows the last sheet.',
    ],
    'guideTitle' => 'Getting more from an addition sheet',
    'guide' => [
        ['Across or in columns?',
            'Problems written across suit single digits, where the child is recalling a fact or counting on. Columns matter once there are tens and ones, because the digits must line up before anything is added. A child moving from one layout to the other is not learning new maths, only a new way of writing it.'],
        ['What regrouping means',
            'In 47 + 36 the ones make 13, which is one ten and three ones. The ten is carried to the tens column. Sheets "without regrouping" never ask for that step, so a child can practice column addition first and meet carrying later, on its own sheet.'],
        ['Counting on is fine',
            'A child who solves 8 + 3 by saying "nine, ten, eleven" is doing real addition. Quick recall grows out of that with time and use. If fingers are needed, let them be used; they tend to disappear by themselves once the facts are familiar.'],
        ['A different sheet for every desk',
            'Print six or ten sheets at once for a classroom and no two neighbors hold the same problems. The answer keys are numbered in the same order as the sheets, so sheet 3 is checked against answer key 3.'],
    ],
    'faq' => [
        ['How many problems are on each addition worksheet?',
            'Twenty. Written across they stand in two columns of ten; written in columns they stand in five rows of four, with room to work under each.'],
        ['What does "within 20" mean?',
            'It means no answer is bigger than 20. On this page the within-20 sheets use answers from 11 to 20, so they are a real step up from the within-10 sheets and not a mixture of both.'],
        ['Can I print addition with regrouping only?',
            'Yes. Choose answers up to 100 and set Regrouping to "With". Every problem on the sheet then needs a ten carried from the ones column. "Without" gives none that do, and "Mixed" gives both kinds.'],
        ['Which class or grade are these sheets for?',
            'Within 5 and within 10 fit kindergarten, LKG and UKG. Within 20 fits 1st grade and Class 1. Within 100 fits 2nd grade and Class 2. These are the usual places; use the level that suits the child in front of you.'],
        ['Will I get the same worksheet twice?',
            'Not in practice. Each sheet is drawn fresh from all the problems that fit the level you chose. Only the within-5 level is small enough that every sheet holds the same twenty problems, in a new order.'],
        ['Does the page add zero?',
            'Only on the within-5 sheets, where problems such as 3 + 0 and 0 + 2 appear. On the other levels both numbers are at least 1.'],
    ],
    'related' => ['subtraction-worksheets', 'kindergarten-math-worksheets', 'multiplication-chart', 'skip-counting-worksheets', 'hundred-chart-printable', 'number-names-worksheets'],
];
