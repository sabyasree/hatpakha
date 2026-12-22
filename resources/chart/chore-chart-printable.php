<?php

// /chore-chart-printable/ (App\Support\ChartMakers).
return [
    'seoTitle' => 'Chore Chart Printable: Free Editable Chart for Kids',
    'description' => 'Free printable chore chart you can edit: type your chores, then choose days of the week or your children\'s names across the top. Black and white.',
    'h1' => 'Chore Chart Printable',
    'h1More' => 'by day, or shared between children',
    'lead' => 'List the jobs your household needs done, choose whether the columns are the days of the week or your children\'s names, and print a chart with a box for every job.',
    'preview' => 'Preview of your chore chart',
    'print' => 'Print the chore chart',
    'privacy' => 'The chores and names you type are kept in your browser, on this device, and go nowhere else.',
    'next' => 'reward-chart-printable',
    'sections' => [
        ['title' => 'Chores', 'fields' => [
            ['id' => 'name', 'type' => 'text', 'label' => 'Name in the heading', 'optional' => '(a child or the family; optional)', 'max' => 22],
            ['id' => 'chores', 'type' => 'list', 'label' => 'Chores', 'optional' => '(one per line, up to 10)', 'rows' => 6, 'max' => 700, 'hint' => 'Leave it empty for eight blank rows to write on.'],
            ['type' => 'presets', 'label' => 'Or start from a ready list', 'items' => [
                'Ages 4 to 6' => ['chores' => "Make my bed\nPut toys away\nFeed the pet\nPut dirty clothes in the basket\nSet out napkins"],
                'Ages 7 to 9' => ['chores' => "Make my bed\nSet the table\nClear my plate\nWater the plants\nSort the laundry\nTake out the recycling"],
                'Ages 10 and up' => ['chores' => "Load the dishwasher\nTake out the trash\nVacuum one room\nFold and put away laundry\nPack my lunch\nClean the bathroom sink\nWalk the dog"],
            ]],
        ]],
        ['title' => 'Columns', 'fields' => [
            ['id' => 'mode', 'type' => 'choice', 'label' => 'Across the top', 'options' => ['days' => 'Days', 'kids' => 'Children'], 'value' => 'days', 'hint' => 'Days follows one child through the week. Children shows who does which job.'],
            ['id' => 'days', 'type' => 'choice', 'label' => 'Days', 'options' => ['mon7' => 'Mon–Sun', 'sun7' => 'Sun–Sat', 'mon5' => 'Mon–Fri'], 'value' => 'mon7', 'show' => 'mode=days'],
            ['id' => 'kids', 'type' => 'list', 'label' => 'Children\'s names', 'optional' => '(one per line, up to 6)', 'rows' => 3, 'max' => 200, 'show' => 'mode=kids', 'hint' => 'Leave it empty for three blank columns.'],
            ['id' => 'note', 'type' => 'text', 'label' => 'When the week is done', 'optional' => '(allowance, a treat, or nothing)', 'max' => 64],
        ]],
    ],
    'steps' => [
        'Type your chores, one to a line, or tap an age group to start from a ready list and then edit it.',
        'Choose Days to follow one child through the week, or Children to put each child\'s name over a column.',
        'Print a sheet each week. A check mark, an initial or a sticker goes in the box when the job is done.',
    ],
    'guideTitle' => 'Setting up a chore chart',
    'guide' => [
        ['How many chores to list', 'Fewer than you think. Three to five jobs suit a child of four to six, and each should take a few minutes. Five to seven work for ages seven to nine, and up to ten for older children if some are weekly rather than daily. A row that stays empty all week tells you the job is too big, too vague, or one too many.'],
        ['Name the job so that “done” is clear', '“Clean your room” starts arguments; “put dirty clothes in the basket” does not. Write each chore as one visible result. For a weekly job, add the day to the words (“Take out the trash, Tuesday”) so the other boxes in that row can be crossed out in advance.'],
        ['Sharing jobs between children', 'The Children layout puts names across the top. Check the box where a child owns a job for the week, or write initials in it to rotate jobs: this week\'s dish washer is next week\'s table setter. Agree on the chart together on Sunday, hang it in the kitchen, and check it at the same time each evening.'],
    ],
    'table' => ['title' => 'Rows that work at each age', 'head' => ['Age', 'Chores on the chart', 'Kind of job'], 'rows' => [
        ['4 to 6', '3 to 5', 'A few minutes each, done with a parent near'],
        ['7 to 9', '5 to 7', 'Daily jobs done alone'],
        ['10 and up', '7 to 10', 'A mix of daily and weekly jobs'],
    ]],
    'with' => [
        ['weekly-planner-for-kids', 'Weekly planner', 'School, practices and chores for the week on one sideways page.'],
        ['reward-chart-printable', 'Reward chart', 'Stars toward one goal, for a child too young for a list of jobs.'],
        ['daily-routine-chart-for-kids', 'Daily routine chart', 'The order of the morning and the evening, with a check box for each step.'],
    ],
    'faq' => [
        ['Can I edit the chores on the chart?', 'Yes, every word. Type your own list, or start from one of the three age groups and change it. The chart redraws as you type, and up to ten chores fit on one page.'],
        ['What chores can a five-year-old do?', 'Small ones with a clear end: making the bed (roughly), putting toys in a bin, carrying dirty clothes to the basket, feeding a pet with help. The “Ages 4 to 6” list gives five of these to start from.'],
        ['How do I make one chart for several children?', 'Choose Children under “Across the top” and type each name on its own line, up to six. Every chore then has a box under every name, to check off or to initial.'],
        ['Can I write an allowance on the chart?', 'Yes. Whatever you type in “When the week is done” prints in a box at the foot of the chart: an amount, a family treat, or leave it empty and write it in by hand.'],
        ['Does the chart print in color?', 'It is black and white, with the option of one red line under the heading. On a black-and-white printer the red comes out gray, so nothing is lost.'],
    ],
    'more' => ['behavior-chart-printable', 'weekly-planner-for-kids', 'potty-training-chart-printable', 'name-tags-printable'],
];
