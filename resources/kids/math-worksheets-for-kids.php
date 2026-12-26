<?php

// /math-worksheets-for-kids/ : every maths sheet in one place (App\Support\KidsHub). Its own words only (D432).
return [
    'title' => 'Math Worksheets for Kids: Free Printable Practice Sheets',
    'description' => 'Free printable math worksheets for kids: counting, addition, subtraction, multiplication chart, tables 2 to 20, number names, time and shapes.',
    'h1' => 'Free Math Worksheets for Kids',
    'h1More' => 'Printable counting, sums, times tables, time and shapes',
    'lead' => 'Math practice from first counting to the 20 times table. Set the range you want; the problems are new on every print.',
    'paper' => 'Letter',
    'groups' => [
        ['id' => 'counting', 'h' => 'Counting and number sense', 'keys' => ['kindergarten-math-worksheets', 'counting-worksheets', 'before-after-between-worksheets', 'number-names-worksheets', 'hundred-chart-printable', 'skip-counting-worksheets'],
            'note' => 'Count and write, fill ten frames, find the number before and after, write numbers in words, and hop along a number line in 2s, 5s and 10s.'],
        ['id' => 'addition-subtraction', 'h' => 'Addition and subtraction', 'keys' => ['addition-worksheets', 'subtraction-worksheets', 'addition-bingo'],
            'note' => 'Twenty problems a sheet, from problems within 5 up to two-digit work with regrouping.'],
        ['id' => 'times-tables', 'h' => 'Multiplication and times tables', 'keys' => ['multiplication-chart', 'tables-2-to-20', 'multiplication-bingo'],
            'note' => 'A chart for the wall, tables written out line by line, and a bingo game for a class that needs the facts faster.'],
        ['id' => 'time-shapes', 'h' => 'Time and shapes', 'keys' => ['telling-time-worksheets', 'shapes-worksheets'],
            'note' => 'Clock faces to read or draw hands on, and shapes to trace, name and count the sides of.'],
        ['id' => 'more-math', 'h' => 'More math sheets', 'of' => ['maths'], 'note' => 'Newer sheets that have not been sorted into the groups above.'],
    ],
    'guide' => [
        ['Picking the right level', [
            'Go by what the child can already do, not by age or grade. A good practice sheet is one where most answers come quickly and a few take thought. If more than a third are wrong, drop the range one step.',
            'The sheets say what they cover in plain words, such as "within 10" or "to the hour", so you can match them to the lesson at school.',
        ]],
        ['Getting more out of one sheet', [
            'Print the answer key where one is offered and let the child mark their own work in a different color; finding one\'s own mistake teaches more than a red cross.',
            'For times tables, a little every day beats a long session. One table, said aloud, written once and then tested with the blank chart, takes about five minutes.',
        ]],
    ],
    'faq' => [
        ['Are these math worksheets free?', 'Yes. They are free to print for home, tutoring or a classroom; we ask for your e-mail address the first time you print.'],
        ['Do the problems change every time I print?', 'On the practice sheets, yes: press New sheet, or simply open the page again, and the numbers change within the range you chose. Charts and tables stay the same.'],
        ['Is there an answer key?', 'The addition and subtraction sheets can add an answer page at the end. Switch it on before printing and keep that page aside.'],
        ['What grades are the worksheets for?', 'From preschool counting to about fifth grade tables. Each sheet shows its own age range on the list above.'],
        ['Is "tables 2 to 20" different from the multiplication chart?', 'Yes. The multiplication chart is a grid, the form most US classrooms use. Tables 2 to 20 writes each table out in lines (2 × 1 = 2, 2 × 2 = 4 …), the way they are learned and recited in Indian schools.'],
        ['Can I print on A4?', 'Yes. Every sheet offers US Letter and A4.'],
    ],
    'print' => 'Set the options on a sheet, pick Letter or A4, and print straight from your browser in black and white.',
];
