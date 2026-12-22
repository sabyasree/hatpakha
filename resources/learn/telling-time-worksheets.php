<?php

// Telling time worksheets (/telling-time-worksheets/): this page's own words and controls (builder "clock" in
// learn-sheets.js; the hands are placed by handAngles in learn-math.js, checked by tests/js/learn.check.mjs).
// No sentence here is used on another page (D432).

return [
    'short' => 'Telling time',
    'blurb' => 'Nine clock faces a sheet: read the time or draw the hands, from the hour to five minutes.',
    'ages' => '5-8',
    'country' => 'both',
    'thumb' => 'clock',
    'title' => 'Telling Time Worksheets: Free Printable Clock Sheets',
    'description' => 'Free printable telling time worksheets: read the clock or draw the hands, to the hour, half hour, quarter hour or five minutes. With answer key.',
    'h1' => 'Telling Time Worksheets',
    'h1More' => 'Read the Clock and Draw the Hands',
    'lead' => 'Nine clear clock faces on a page, with every minute marked. Choose whether the child reads the time or draws the hands, and how exact the times should be.',
    'random' => true,
    'sections' => [
        ['The sheet', [
            ['t' => 'seg', 'k' => 'type', 'label' => 'The child will', 'value' => 'read', 'options' => ['read' => 'Read the clock', 'draw' => 'Draw the hands']],
            ['t' => 'select', 'k' => 'level', 'label' => 'Times', 'value' => 'hour', 'options' => ['hour' => 'To the hour (3:00)', 'half' => 'To the half hour (3:30)', 'quarter' => 'To the quarter hour (3:15, 3:45)', 'five' => 'To five minutes (3:25)'], 'hint' => 'Each level keeps a few o\'clock times from the level before.'],
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'Nine clocks on each sheet, different times on each.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'The times written in, or the hands drawn.'],
        ]],
    ],
    'insideTitle' => 'Two sheets, four levels',
    'insideLead' => 'The clock is the same on every sheet: twelve numbers, a long mark at each five minutes and a short mark at each minute.',
    'inside' => [
        ['Read the clock', 'The hands are drawn. Under each clock are two short lines with a colon between them, for the hour and the minutes.'],
        ['Draw the hands', 'The face is empty and the time is printed in a box below, such as 7:30. The child draws a short hour hand and a long minute hand.'],
        ['To the hour and half hour', 'Times such as 4:00 and 9:30. On the half-hour sheets the hour hand sits halfway between two numbers, as it does on a real clock.'],
        ['To the quarter hour and five minutes', 'Times such as 2:15, 6:45 and 10:25, for children who can already count by fives.'],
    ],
    'steps' => [
        'Choose reading the clock or drawing the hands.',
        'Choose the level, starting with the hour for a beginner.',
        'Press Print. A ruler helps with drawing straight hands, but it is not needed.',
    ],
    'guideTitle' => 'Teaching a child to tell the time',
    'guide' => [
        ['The short hand first',
            'Begin with the hour hand alone. Cover the minute hand with a finger and ask which number the short hand has reached or just passed. Once that answer comes easily, the minute hand is added as "how far past the hour".'],
        ['Why the hour hand is not on the number',
            'At half past three the hour hand is halfway to four. These sheets draw it there, because that is what a child will see on the wall. A common slip is to read 3:30 as 4:30; the rule to give is "the hour is the number the short hand has already passed".'],
        ['Minutes are counting by fives',
            'Each number on the clock is five more minutes for the long hand: 1 is five, 2 is ten, 3 is fifteen. A child who can skip count by 5s to 60 can read any of the five-minute sheets. If that counting is shaky, practice it before the clock.'],
        ['Grades and classes',
            'Telling time to the hour and half hour is usual in 1st grade and Class 1, with a first look in kindergarten and UKG. Quarter hours and five minutes are usual in 2nd grade and Class 2. A real clock with hands in the room does as much as any worksheet.'],
    ],
    'faq' => [
        ['How many clocks are on each worksheet?',
            'Nine, in three rows of three. The faces are large enough for a child to draw hands on with an ordinary pencil.'],
        ['Can I print worksheets for time to the hour only?',
            'Yes. Choose "To the hour". All nine clocks then show an o\'clock time, and no time appears twice on a sheet.'],
        ['How is the hour hand drawn at half past?',
            'Halfway between the two hour numbers, where it really is at that time. At a quarter past it is a quarter of the way along, and so on for every time on the sheets.'],
        ['Is there an answer key for the clock worksheets?',
            'Yes. For reading sheets the key shows the time under each clock; for drawing sheets it shows both hands in place.'],
        ['Do the worksheets use a.m. and p.m.?',
            'No. The times are written as on a 12-hour clock face, from 1:00 to 12:55, without a.m. or p.m.'],
        ['Which level should a six-year-old start with?',
            'Start with times to the hour, then the half hour. Move on when the child gets a whole sheet right without help, not by age.'],
    ],
    'related' => ['skip-counting-worksheets', 'hundred-chart-printable', 'multiplication-chart', 'addition-worksheets', 'visual-schedule-cards', 'circle-time-calendar-printable'],
];
