<?php

// /weekly-planner-for-kids/ (App\Support\ChartMakers).
return [
    'seoTitle' => 'Weekly Planner for Kids: Free Printable Template',
    'description' => 'Free printable weekly planner for kids: the days across one sideways page, your own rows, a to-do list and a reminder box. Add a name and print.',
    'h1' => 'Weekly Planner for Kids',
    'h1More' => 'a free printable week on one page',
    'lead' => 'One sideways sheet with a column for each day and rows you name yourself, plus a short to-do list, for a child who is starting to keep track of their own week.',
    'preview' => 'Preview of your weekly planner',
    'print' => 'Print the planner',
    'privacy' => 'The name and row titles are remembered by this browser only; nothing is uploaded.',
    'next' => 'study-timetable-printable',
    'sections' => [
        ['title' => 'Name and days', 'fields' => [
            ['id' => 'name', 'type' => 'text', 'label' => 'Child\'s name', 'optional' => '(optional)', 'max' => 22],
            ['id' => 'days', 'type' => 'choice', 'label' => 'Days', 'options' => ['mon7' => 'Mon–Sun', 'sun7' => 'Sun–Sat', 'mon5' => 'Mon–Fri'], 'value' => 'mon7'],
        ]],
        ['title' => 'Rows', 'fields' => [
            ['id' => 'parts', 'type' => 'list', 'label' => 'Rows down the side', 'optional' => '(one per line, up to 6)', 'rows' => 4, 'max' => 200, 'value' => "Morning\nAfternoon\nEvening", 'hint' => 'Short words fit best: the label column is narrow so the days get the room.'],
            ['type' => 'presets', 'label' => 'Other ways to split the week', 'items' => [
                'Parts of the day' => ['parts' => "Morning\nAfternoon\nEvening"],
                'School week' => ['parts' => "School\nHomework\nActivities\nChores"],
                'Simple' => ['parts' => "To do\nFun"],
            ]],
            ['id' => 'extras', 'type' => 'switch', 'label' => 'To-do list and “Don’t forget” lines', 'hint' => 'Three lines of each under the week. Turn off to make the day boxes taller.', 'value' => true],
        ]],
    ],
    'steps' => [
        'Type the child\'s name and choose a five-day or seven-day week.',
        'Keep Morning, Afternoon and Evening as the rows, or tap another split and rename the rows as you like.',
        'Print on Letter or A4; the planner prints sideways. Fill it in together at the start of the week, in pencil.',
    ],
    'guideTitle' => 'Helping a child plan a week',
    'guide' => [
        ['Who is ready for a planner', 'A planner needs some reading and a sense of the days of the week, so it usually starts to be useful around six or seven. Before that, a routine chart with one list is the better tool. From nine or ten a child can fill the sheet in alone and only show it to you.'],
        ['Three rows are enough to begin', 'With Morning, Afternoon and Evening the boxes are large enough for a child\'s handwriting: more than an inch wide on Letter paper with seven days. Add rows only when there is something to put in them. Six rows fit, but the boxes become small, which suits a ten-year-old\'s writing and not a first grader\'s.'],
        ['A ten-minute habit on Sunday', 'Sit down with last week\'s sheet and a blank one. Copy in what is fixed first: school, practice, lessons. Then let the child add one thing they want to do and write it in the top line. During the week the sheet lives where the school bag is packed, and things get crossed off as they happen.'],
    ],
    'with' => [
        ['study-timetable-printable', 'Study time table', 'Days down the side and periods across, for school subjects and homework hours.'],
        ['printable-calendar', 'Printable calendar', 'The whole month or year, for dates further ahead than this week.'],
        ['daily-routine-chart-for-kids', 'Daily routine chart', 'The steps of one morning or evening as a checklist.'],
    ],
    'faq' => [
        ['What age is a weekly planner for?', 'Most children can use one with help from about six or seven, once they read simple words and know the days of the week. Younger children do better with a picture routine or a single daily list.'],
        ['Does the planner print in landscape?', 'Yes. It is laid out sideways so that seven day columns have room. Your browser\'s print window should pick landscape by itself; if the preview there shows the page cut off, set the layout to Landscape.'],
        ['Can I rename the rows?', 'Yes. Type any words, one per line, up to six rows: Morning, Afternoon and Evening; School, Homework and Chores; or the names of two children sharing one sheet.'],
        ['Is there an undated version?', 'Every print is undated. The days are named but the dates are not, and there is a “Week of” line to write on, so one print can be photocopied and used any week of the year.'],
        ['How is this different from the study time table?', 'The planner has large empty boxes for whatever the week holds. The time table has a narrow column for each class period or study hour and can print your subjects in the boxes.'],
    ],
    'more' => ['study-timetable-printable', 'chore-chart-printable', 'daily-routine-chart-for-kids', 'bookmark-maker-printable'],
];
