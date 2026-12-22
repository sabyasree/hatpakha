<?php

// Tables 2 to 20 (/tables-2-to-20/, for readers in India): this page's own words and controls (builder "tables", always
// in the written-out style: script.style = lists). The tables are also on the page as text (screen => 'lists'), so they
// can be read on a phone without printing. No sentence here is used on another page (D432).

return [
    'short' => 'Tables 2 to 20',
    'blurb' => 'Maths tables written out, 2 × 1 = 2 to 20 × 10 = 200: a chart to print and practice sheets.',
    'ages' => '6-11',
    'country' => 'in',
    'thumb' => 'times',
    'title' => 'Tables 2 to 20: Maths Tables Chart, Print or Save as PDF',
    'description' => 'Tables 2 to 20 written out in full to read on your phone, and a free maths tables chart to print or save as PDF, with practice sheets and tables 21-30.',
    'h1' => 'Tables 2 to 20',
    'h1More' => 'Maths Tables Chart and Practice Sheets',
    'lead' => 'Every table from 2 to 20, each written out up to ten times, on a chart you can print or save as PDF. Scroll down to read all nineteen tables on this page itself.',
    'random' => true,
    'script' => ['style' => 'lists'],
    'screen' => 'lists',
    'screenTitle' => 'Multiplication tables from 2 to 20',
    'screenLead' => 'Tap a number to jump to its table. Each table runs from "times 1" to "times 10", the way it is recited in class.',
    'sections' => [
        ['The tables', [
            ['t' => 'select', 'k' => 'range', 'label' => 'Which tables', 'value' => '2-20', 'options' => ['2-10' => 'Tables 2 to 10', '11-20' => 'Tables 11 to 20', '2-20' => 'Tables 2 to 20 (two pages)', '21-30' => 'Tables 21 to 30'], 'hint' => 'Ten tables fit a page, five across.'],
            ['t' => 'seg', 'k' => 'version', 'label' => 'Sheet', 'value' => 'filled', 'options' => ['filled' => 'Chart', 'half' => 'Half blank', 'blank' => 'All blank'], 'hint' => 'Chart: all answers shown. The other two are for practice.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key for practice sheets', 'value' => true, 'hint' => 'Printed after a practice sheet, never after the chart.'],
        ]],
    ],
    'insideTitle' => 'Charts and practice sheets on this page',
    'insideLead' => 'All sheets use the same layout: a box for each table with its name on top and ten lines inside, so the practice sheet looks exactly like the chart the child learned from.',
    'inside' => [
        ['Tables 2 to 10', 'Nine tables on a single page in large type. The usual starting point in Class 2 and Class 3.'],
        ['Tables 11 to 20', 'Ten tables on one page, from 11 × 1 = 11 to 20 × 10 = 200. Often set for Class 4 and Class 5.'],
        ['Tables 2 to 20', 'All nineteen tables on two pages: 2 to 11 on the first, 12 to 20 on the second.'],
        ['Tables 21 to 30', 'For children who have finished 20 and want more, up to 30 × 10 = 300.'],
        ['Practice sheets', 'The same boxes with half the answers or all the answers left as blank lines. "Half blank" changes which answers are missing each time New sheet is pressed.'],
    ],
    'steps' => [
        'Choose which tables you need: 2 to 10, 11 to 20, all of 2 to 20, or 21 to 30.',
        'Keep "Chart" for a sheet to learn from, or choose a blank version for writing practice.',
        'Select A4 paper, press Print, and choose "Save as PDF" if you want a file for the phone.',
    ],
    'guideTitle' => 'How to learn tables from 2 to 20',
    'guide' => [
        ['Say it, then write it',
            'Tables stay in memory through the ear as much as the eye. Read one table aloud from the chart for a few days, in the same rhythm each time, then write it on the blank sheet without looking. In Hindi-medium homes the same recitation is called pahada; the numbers and the method are identical.'],
        ['Look for the patterns',
            'The table of 10 adds a zero. The table of 5 ends in 5 and 0 by turns. In the table of 9, up to 9 × 10, the tens go up by one while the ones go down by one. The table of 11 up to 11 × 9 repeats the digit: 22, 33, 44. A pattern noticed by the child is remembered longer than one told by an adult.'],
        ['Build big tables from small ones',
            'Nobody needs to learn 12 to 20 from nothing. The table of 12 is the table of 10 plus the table of 2: 12 × 7 is 70 + 14 = 84. In the same way 15 × 6 is 60 + 30, and 19 × 4 is 80 − 4. A child who sees this can rebuild a forgotten line in seconds.'],
        ['A little, every day',
            'One new table a week, with five minutes of practice a day, is a pace most children can keep. Go back over the earlier tables on the half-blank sheet before starting a new one. Schools set their own order and their own targets for each class, so follow the class teacher\'s plan first.'],
    ],
    'faq' => [
        ['Can I download tables 2 to 20 as a PDF?',
            'Yes, free. Choose "Tables 2 to 20", press Print and select "Save as PDF" as the printer. The file has two A4 pages with all nineteen tables and can be shared on a class group.'],
        ['How far does each table go?',
            'Each table on this page goes up to ten times: 2 × 1 = 2 to 2 × 10 = 20, and so on up to 20 × 10 = 200.'],
        ['In which class are tables 2 to 20 learned?',
            'It varies from school to school. Commonly tables 2 to 10 are learned by Class 2 or Class 3, and 11 to 20 by Class 4 or Class 5. Ask the class teacher which tables are expected this term.'],
        ['Is there a worksheet to practice the tables?',
            'Yes. Choose "Half blank" or "All blank" and the same chart is printed with lines in place of the answers. Keep the answer key switched on to check the work afterwards.'],
        ['What is the easiest way to remember the table of 9?',
            'Write the digits 0 to 9 going down, then 9 to 0 beside them: 09, 18, 27, 36, 45, 54, 63, 72, 81, 90. In each answer the two digits add up to 9.'],
        ['Do you have tables from 21 to 30?',
            'Yes. Pick "Tables 21 to 30" from the list. They print on one page, as a chart or as a practice sheet.'],
    ],
    'related' => ['multiplication-chart', 'number-names-worksheets', 'skip-counting-worksheets', 'addition-worksheets', 'before-after-between-worksheets', 'school-daily-diary-format'],
];
