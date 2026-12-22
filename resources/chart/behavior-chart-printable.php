<?php

// /behavior-chart-printable/ (App\Support\ChartMakers). Positive wording throughout; a teachers' version by period.
return [
    'seoTitle' => 'Behavior Chart Printable: Free for Home and Classroom',
    'description' => 'Free printable behavior chart with goals in positive words: days of the week for home, or class periods for teachers. Type your goals and print.',
    'h1' => 'Behavior Chart Printable',
    'h1More' => 'for home, and by class period for teachers',
    'lead' => 'Write two to five goals as things to do, and print a chart with a box to mark for each day, or for each class period of one school day.',
    'preview' => 'Preview of your behavior chart',
    'print' => 'Print the behavior chart',
    'privacy' => 'Names and goals stay in this browser on this device. We receive none of it.',
    'next' => 'reward-chart-printable',
    'sections' => [
        ['title' => 'Version and name', 'fields' => [
            ['id' => 'version', 'type' => 'choice', 'label' => 'Version', 'options' => ['home' => ['Home', 'goals by day'], 'class' => ['Classroom', 'by period']], 'value' => 'home'],
            ['id' => 'name', 'type' => 'text', 'label' => 'Child\'s name', 'optional' => '(optional)', 'max' => 22],
        ]],
        ['title' => 'Goals', 'fields' => [
            ['id' => 'goals', 'type' => 'list', 'label' => 'Goals, said as what to do', 'optional' => '(one per line)', 'rows' => 5, 'max' => 400, 'hint' => 'Up to six at home. The classroom version shows the first four across the page.'],
            ['type' => 'presets', 'label' => 'Or start from a ready list', 'items' => [
                'At home' => ['goals' => "I used kind words\nI listened the first time\nI kept my hands to myself\nI cleaned up after playing"],
                'In class' => ['goals' => "Followed directions\nStayed on task\nRaised my hand\nWas kind to others"],
            ]],
            ['id' => 'periods', 'type' => 'list', 'label' => 'Periods down the side', 'optional' => '(one per line, up to 9)', 'rows' => 5, 'max' => 300, 'show' => 'version=class', 'hint' => 'Leave it empty for six blank rows.'],
            ['type' => 'presets', 'label' => 'Ready periods', 'show' => 'version=class', 'items' => [
                'Six periods' => ['periods' => "Period 1\nPeriod 2\nPeriod 3\nLunch\nPeriod 4\nPeriod 5\nPeriod 6"],
                'Elementary day' => ['periods' => "Morning meeting\nReading\nMath\nLunch and recess\nScience\nSpecials\nPack up"],
            ]],
            ['id' => 'days', 'type' => 'choice', 'label' => 'Days', 'options' => ['mon5' => 'Mon–Fri', 'mon7' => 'Mon–Sun', 'sun7' => 'Sun–Sat'], 'value' => 'mon5', 'show' => 'version=home'],
            ['id' => 'mark', 'type' => 'choice', 'label' => 'Shape to mark', 'options' => ['box' => 'Boxes', 'circle' => 'Circles', 'star' => 'Stars'], 'value' => 'box'],
        ]],
    ],
    'steps' => [
        'Choose Home (goals down the side, days across) or Classroom (periods down the side, goals across, one sheet per day).',
        'Type the goals as things to do, or tap a ready list and reword it for this child.',
        'Print. Mark a box when the goal was met; leave the others empty. The box at the bottom is for one good thing you noticed.',
    ],
    'guideTitle' => 'Writing goals that work',
    'guide' => [
        ['Say what to do', 'Every row should describe something the child can do and you can see: “I kept my hands to myself” where you might have written “no hitting”, “I used a quiet voice inside” for “no shouting”. A goal stated this way tells the child how to earn the mark, and lets you praise the exact thing when it happens.'],
        ['Two or three goals, not ten', 'For a child of four to six, two or three goals are as many as they can keep in mind through a day. Older children can handle four or five. Pick the ones that matter most right now and include at least one the child already does well, so the chart has marks on it from the first day.'],
        ['The classroom version, period by period', 'A whole school day is a long time to wait for feedback. With periods down the side, the teacher marks each goal at the end of every period, in a few seconds, and the child starts fresh in the next one. Send the sheet home daily; the note box at the bottom is for one specific good thing, which parents read first.'],
    ],
    'with' => [
        ['reward-chart-printable', 'Reward chart', 'Stars toward one goal, with the reward written on the sheet.'],
        ['certificate-maker-for-kids', 'Certificate maker', 'Kindness Award, Great Helper and other awards with the child\'s name.'],
        ['seating-chart-maker', 'Seating chart maker', 'Arrange a class by rows or groups and print the plan.'],
    ],
    'faq' => [
        ['What is a behavior chart?', 'A sheet that lists a few goals and has a box for each day or class period. An adult marks the box when the goal was met. Its use is to make good moments visible to the child and to the adults who care for them.'],
        ['How many goals should be on it?', 'Two or three for young children, up to five for older ones. The home version fits six rows; the classroom version puts up to four goals across the page so that each period gets its own row.'],
        ['How does the teachers\' version work?', 'Choose Classroom, type your periods (or tap “Six periods” or “Elementary day”), and print one sheet per student per day. Mark each goal at the end of each period, write one good thing in the box, and send it home.'],
        ['Should unmet goals get an X or a sad face?', 'The chart is made for marking what went well, so an unmet goal is simply left empty. That keeps the sheet something a child is willing to carry home, and keeps the talk about it on what to do next time.'],
        ['Can I print the same chart for a whole class?', 'Yes. Leave the name empty: the classroom sheet then has a Name line to fill in by hand. Print as many copies as you need; there is no limit and no sign-up.'],
    ],
    'more' => ['daily-routine-chart-for-kids', 'chore-chart-printable', 'classroom-labels-printable', 'name-tags-printable'],
];
