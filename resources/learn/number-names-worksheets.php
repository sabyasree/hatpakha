<?php

// Number names worksheets (/number-names-worksheets/, written first for Indian classrooms, where "number names" is the
// usual term for numbers in words): this page's own words and controls (builder "names" in learn-sheets.js; the
// spellings come from numberName in learn-math.js and are checked by tests/js/learn.check.mjs). No sentence here is
// used on another page (D432).

return [
    'short' => 'Number names',
    'blurb' => 'Numbers in words, 1 to 100: write the name, write the number, match, or a chart to keep.',
    'ages' => '5-8',
    'country' => 'in',
    'thumb' => 'names',
    'title' => 'Number Names Worksheets 1 to 100: Free Printable',
    'description' => 'Number names worksheets for Class 1 and 2: write the number name, write the numeral, match the pairs, and a number names 1 to 100 chart. Free to print.',
    'h1' => 'Number Names Worksheets',
    'h1More' => '1 to 100 in Words, With Chart and Answers',
    'lead' => 'Numbers in figures and in words, from one to one hundred. Print a chart to learn the spellings from, then sheets to write, read and match them, each with its answer key.',
    'random' => true,
    'sections' => [
        ['The sheet', [
            ['t' => 'select', 'k' => 'type', 'label' => 'Kind of sheet', 'value' => 'write', 'options' => ['write' => 'Write the number name', 'numeral' => 'Read the name, write the number', 'match' => 'Match numbers and names', 'chart' => 'Number names chart'], 'hint' => 'The chart has no blanks: it is for learning and for the wall.'],
            ['t' => 'select', 'k' => 'range', 'label' => 'Numbers', 'value' => '1-20', 'options' => ['1-10' => '1 to 10', '1-20' => '1 to 20', '21-50' => '21 to 50', '1-50' => '1 to 50', '51-100' => '51 to 100', '1-100' => '1 to 100']],
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'For the three practice sheets; the chart is always complete.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'The names or numbers written in, or the matching lines drawn.'],
        ]],
    ],
    'insideTitle' => 'Four number names sheets',
    'insideLead' => 'Choose the range first. A sheet picks its numbers from that range without repeating any until the range is used up.',
    'inside' => [
        ['Write the number name', 'Fourteen numbers in figures, each with a long line to write the name on: 15 becomes fifteen, 48 becomes forty-eight.'],
        ['Read the name, write the number', 'Fourteen names in words, each with a box for the figures. It checks reading where the first sheet checks spelling.'],
        ['Match numbers and names', 'Ten numbers on the left and their ten names, mixed up, on the right. The child joins each pair with a line.'],
        ['Number names chart', 'Every number of the range with its name beside it. 1 to 50 and 51 to 100 fill a page each; 1 to 100 prints as those two pages.'],
    ],
    'steps' => [
        'Pick the kind of sheet, then the numbers it should use.',
        'Print the chart first if the spellings are new, and keep it where the child can see it.',
        'Press Print for the practice sheet. The answer key follows it when the switch is on.',
    ],
    'guideTitle' => 'Teaching number names from 1 to 100',
    'guide' => [
        ['Learn twenty-eight words, not a hundred',
            'All the names up to one hundred are built from a small set: one to nineteen, the eight tens from twenty to ninety, and hundred. Once those are spelled correctly, every other name is two of them joined with a hyphen, as in sixty-three.'],
        ['The spellings that go wrong',
            'Four is spelled with a u but forty is not. Fifteen and fifty use "fif", not "five". Eight keeps a single t in eighteen and eighty. Nine keeps its e in nineteen and ninety. Thirteen and thirty begin "thir", and twelve is a word of its own. A short list of these on the wall saves many red marks.'],
        ['Which class uses which range',
            'Number names 1 to 10 and 1 to 20 are usual in UKG and Class 1, 1 to 50 in Class 1, and 51 to 100 in Class 1 or Class 2, depending on the school. In the USA the same skill appears in 1st and 2nd grade as "writing numbers in words".'],
        ['About the hyphen',
            'These sheets write compound numbers with a hyphen: twenty-one, ninety-nine. That is the standard spelling in English. Some school books print the two words without it; if your child\'s book does, tell the child to follow the book in class.'],
    ],
    'faq' => [
        ['What are number names?',
            'Number names are numbers written in words: 7 is seven, 40 is forty, 100 is one hundred. The term is common in Indian school maths; elsewhere the same thing is called number words.'],
        ['Is there a number names 1 to 100 chart?',
            'Yes. Choose "Number names chart" and the range 1 to 100. It prints on two pages, 1 to 50 and 51 to 100, with each number next to its name.'],
        ['Is it forty or fourty?',
            'Forty. The u of four is dropped in forty, though it stays in fourteen. The sheets and answer keys on this page use the correct spellings throughout.'],
        ['How many questions are on each worksheet?',
            'Fourteen on the two writing sheets and ten pairs on the matching sheet. Each fits one page with a name and date line at the top.'],
        ['Can I print number names worksheets for Class 1?',
            'Yes. For Class 1, start with the range 1 to 20 and move to 1 to 50 and 51 to 100. Choose A4 paper, then Print, or "Save as PDF" in the print window to keep the file.'],
        ['Do the number names worksheets come with answers?',
            'Yes. Each practice sheet is followed by its key. On the matching sheet the key shows the lines already drawn between each number and its name.'],
    ],
    'related' => ['before-after-between-worksheets', 'tables-2-to-20', 'counting-worksheets', 'hundred-chart-printable', 'kindergarten-math-worksheets', 'school-daily-diary-format'],
];
