<?php

// /daily-routine-chart-for-kids/ (App\Support\ChartMakers). The ready lists are plain household steps, to be edited.
return [
    'seoTitle' => 'Daily Routine Chart for Kids: Free Printable',
    'description' => 'Free printable daily routine chart for kids: morning, after-school and bedtime lists with times and check boxes. Edit the tasks and print.',
    'h1' => 'Daily Routine Chart for Kids',
    'h1More' => 'morning, after school and bedtime',
    'lead' => 'Write the steps of your child\'s morning, afternoon or evening in order, add a time if you want one, and print a checklist with a box to check off beside each step.',
    'preview' => 'Preview of your routine chart',
    'print' => 'Print the routine chart',
    'privacy' => 'Your lists are saved on this device for next time. They never leave the browser.',
    'next' => 'chore-chart-printable',
    'sections' => [
        ['title' => 'Name and routine', 'fields' => [
            ['id' => 'name', 'type' => 'text', 'label' => 'Child\'s name', 'optional' => '(optional)', 'max' => 22],
            ['id' => 'which', 'type' => 'choice', 'label' => 'Print', 'options' => ['morning' => 'Morning', 'after' => 'After school', 'bed' => 'Bedtime', 'all' => 'All'], 'value' => 'morning', 'hint' => 'All prints one sheet for every routine that has steps.'],
            ['type' => 'presets', 'label' => 'Start from a ready list', 'items' => [
                'Preschool day' => ['morning' => "Wake up\nUse the bathroom\nGet dressed\nEat breakfast\nBrush teeth\nShoes on", 'after' => "Wash hands\nSnack\nPlay outside\nTidy toys\nDinner", 'bed' => "Bath\nPajamas on\nBrush teeth\nStory\nLights out"],
                'School day' => ['morning' => "7:00 Wake up\n7:10 Get dressed\n7:25 Eat breakfast\n7:45 Brush teeth\n7:50 Pack bag\n8:00 Leave for school", 'after' => "3:30 Unpack bag and lunch box\n3:40 Snack\n4:00 Homework\n4:45 Play\n6:00 Help set the table", 'bed' => "7:15 Bath or shower\n7:35 Pajamas on\n7:40 Brush teeth\n7:45 Pack bag for tomorrow\n7:50 Read a book\n8:15 Lights out"],
            ]],
        ]],
        ['title' => 'The steps', 'fields' => [
            ['id' => 'morning', 'type' => 'list', 'label' => 'Morning', 'optional' => '(one step per line, up to 10)', 'rows' => 6, 'max' => 700, 'hint' => 'Begin a line with a time, such as 7:00 or 7:30 am, to fill the time column.'],
            ['id' => 'after', 'type' => 'list', 'label' => 'After school', 'optional' => '(up to 10)', 'rows' => 5, 'max' => 700],
            ['id' => 'bed', 'type' => 'list', 'label' => 'Bedtime', 'optional' => '(up to 10)', 'rows' => 5, 'max' => 700],
        ]],
        ['title' => 'Boxes and pictures', 'fields' => [
            ['id' => 'ticks', 'type' => 'choice', 'label' => 'Check boxes', 'options' => ['one' => 'One box', 'week5' => 'Mon–Fri', 'week7' => 'Mon–Sun'], 'value' => 'one', 'hint' => 'One box suits a sheet in a wipe-clean sleeve; a box for each day lasts a week on paper.'],
            ['id' => 'pics', 'type' => 'switch', 'label' => 'Small pictures', 'hint' => 'A sun, a book or a moon in the heading, and a bed, book or sun beside the steps that name them. Other steps have no picture.', 'value' => true],
        ]],
    ],
    'steps' => [
        'Tap a ready list, or type your own steps: one on each line, in the order they happen. A line that starts with a time (7:15) puts it in the time column.',
        'Choose which routine to print, and whether each step gets one check box or a box for every day of the week.',
        'Print, then hang the sheet where the routine happens: by the bedroom door for mornings, near the bathroom for bedtime.',
    ],
    'guideTitle' => 'Making a routine chart that gets used',
    'guide' => [
        ['How many steps for which age', 'Count what the child can hold in mind. Four or five steps are enough for a two- to four-year-old, and each should be a single action: “shoes on”, not “get ready”. Children of five to seven manage six to eight steps. From about eight, ten steps with times beside them turn the sheet into a schedule the child can run alone.'],
        ['Write what happens now, then adjust', 'Start with the order your mornings really have, not the one you wish for. Walk through it once with the child and let them check off the boxes. After a few days you will see which step always sticks; move it earlier, split it in two, or take it off the list. Reprinting takes a minute.'],
        ['Let the sheet do the reminding', 'Once the chart is up, point to it and ask “what is next?” in place of repeating the instruction. For a child who cannot read yet, read the list aloud together for the first week; the heading pictures tell the morning sheet from the bedtime one. A sheet in a plastic sleeve can be ticked with a dry-erase pen and wiped each night.'],
    ],
    'table' => ['title' => 'How long to make each list', 'head' => ['Age', 'Steps in one routine', 'Times'], 'rows' => [
        ['2 to 4', '4 or 5, one action each', 'Leave them out'],
        ['5 to 7', '6 to 8', 'Only for the step that must be on time'],
        ['8 and up', 'Up to 10', 'Beside every step, if the child tells time'],
    ]],
    'with' => [
        ['weekly-planner-for-kids', 'Weekly planner for kids', 'The whole week on one page, for practices, lessons and things to remember.'],
        ['reward-chart-printable', 'Reward chart', 'A row of stars for the one step of the routine that is hardest.'],
        ['printable-calendar', 'Printable calendar', 'A month to a page, for the fridge door beside the routine.'],
    ],
    'faq' => [
        ['What should a daily routine chart for kids include?', 'Only the steps the child does, in order: for a morning that is usually waking, the bathroom, dressing, breakfast, teeth and getting out of the door. Leave out anything a parent does. A short list that is followed beats a complete one that is ignored.'],
        ['Can I change the ready lists?', 'Yes, they are only a starting point. Tapping “Preschool day” or “School day” fills the three boxes with common steps; delete lines, reword them, change the times or add your own until the list is your family\'s.'],
        ['How do I add times to the routine?', 'Start the line with the time, then a space and the step: “7:30 Eat breakfast” or “8 pm Lights out”. The time moves to its own narrow column. Lines without a time leave that column empty, so you can pencil one in.'],
        ['Why do only some steps have a picture?', 'The pictures are drawn from basic shapes, and only a few things are clear at that size: a sun for waking up, a bed, a book, a moon for lights out. Steps such as brushing teeth get no picture, because an unclear drawing would only confuse a child. The switch turns them all off.'],
        ['Can one chart be used every day?', 'Yes. Choose “One box” and slip the print into a clear sleeve or laminate it, then check off each step with a dry-erase marker and wipe it clean. Or choose Mon–Fri or Mon–Sun for a paper sheet that lasts one week.'],
    ],
    'more' => ['chore-chart-printable', 'behavior-chart-printable', 'study-timetable-printable', 'potty-training-chart-printable'],
];
