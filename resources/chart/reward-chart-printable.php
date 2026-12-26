<?php

// /reward-chart-printable/ (App\Support\ChartMakers): the page's words, its fields and its ready lists.
$days = ['mon7' => 'Mon–Sun', 'sun7' => 'Sun–Sat', 'mon5' => 'Mon–Fri'];

return [
    'seoTitle' => 'Reward Chart Printable: Free Sticker and Star Charts',
    'description' => 'Free printable reward chart with your child\'s name and goal: star chart, sticker chart, weekly, reading and classroom charts.',
    'h1' => 'Reward Chart Printable',
    'h1More' => 'with your child\'s name and goal',
    'lead' => 'Type a name and one goal, choose a star chart, a sticker chart, a weekly chart, a reading chart or a classroom chart, and print it in black and white, ready for stickers or a crayon.',
    'preview' => 'Preview of your reward chart',
    'print' => 'Print the reward chart',
    'privacy' => 'The name and the goal stay on this device, so the chart is here on your next visit. Nothing is sent to us.',
    'next' => 'daily-routine-chart-for-kids',
    'sections' => [
        ['title' => 'Who and what for', 'fields' => [
            ['id' => 'name', 'type' => 'text', 'label' => 'Child\'s name', 'optional' => '(optional)', 'max' => 22],
            ['id' => 'goal', 'type' => 'text', 'label' => 'The goal', 'optional' => '(or leave a line to write on)', 'max' => 64, 'suggest' => ['Staying in my own bed', 'Brushing my teeth', 'Reading every day', 'Getting dressed by myself']],
            ['id' => 'reward', 'type' => 'text', 'label' => 'When the chart is full', 'optional' => '(the reward, or leave it empty)', 'max' => 64, 'suggest' => ['A trip to the park', 'I choose the movie', 'Baking together']],
        ]],
        ['title' => 'The chart', 'fields' => [
            ['id' => 'chart', 'type' => 'select', 'label' => 'Kind of chart', 'value' => 'stars', 'options' => [
                'stars' => 'Star chart: stars to color',
                'sticker' => 'Sticker chart: a grid of boxes',
                'week' => 'Weekly reward chart: goals by day',
                'reading' => 'Reading reward chart: 20 books',
                'class' => 'Classroom reward chart: a list of names',
            ]],
            ['id' => 'count', 'type' => 'choice', 'label' => 'How many to fill in', 'options' => ['10' => '10', '20' => '20', '30' => '30'], 'value' => '20', 'show' => 'chart=stars|sticker'],
            ['id' => 'tasks', 'type' => 'list', 'label' => 'Goals for the week', 'optional' => '(one per line, up to 6)', 'rows' => 4, 'max' => 400, 'show' => 'chart=week', 'hint' => 'Leave it empty for four blank rows to write on.'],
            ['type' => 'presets', 'label' => 'Or start from a ready list', 'show' => 'chart=week', 'items' => [
                'Morning' => ['tasks' => "Got dressed\nAte breakfast\nBrushed teeth\nPacked my bag"],
                'Kind and helpful' => ['tasks' => "Used kind words\nShared with others\nHelped tidy up\nListened the first time"],
                'Bedtime' => ['tasks' => "Bath\nPajamas on\nBrushed teeth\nStayed in bed"],
            ]],
            ['id' => 'days', 'type' => 'choice', 'label' => 'Days', 'options' => $days, 'value' => 'mon7', 'show' => 'chart=week'],
            ['id' => 'mark', 'type' => 'choice', 'label' => 'Shape', 'options' => ['star' => 'Stars', 'circle' => 'Circles', 'box' => 'Boxes'], 'value' => 'star', 'show' => 'chart=week'],
            ['id' => 'kids', 'type' => 'list', 'label' => 'Names in the class', 'optional' => '(one per line, up to 30)', 'rows' => 6, 'max' => 900, 'show' => 'chart=class', 'hint' => 'Leave it empty for twenty blank rows.'],
        ]],
    ],
    'steps' => [
        'Type the child\'s name and the one thing you are working on. Both are optional: an empty field prints as a line you can write on.',
        'Pick the kind of chart: a star chart or a sticker chart with 10, 20 or 30 to fill in, a weekly grid, a reading chart for 20 books, or a classroom chart with every child\'s name.',
        'Print on Letter or A4. Each time the goal is met, the child colors a star or puts a sticker on it.',
    ],
    'guideTitle' => 'How to use a reward chart',
    'guide' => [
        ['One goal the child can see', 'A chart works best when the goal is something you could photograph: “I put my shoes on the rack”, not “I am good”. Write it in the child\'s words and say it the same way each time. If you find yourself explaining what counts as a star, the goal is too wide: cut it down until a yes or a no is obvious to both of you.'],
        ['Short charts for toddlers and preschoolers', 'A full chart should be within reach. For a toddler or a three- or four-year-old, 10 stars that can be filled in a week keeps the end in sight; 20 suits most five- to seven-year-olds; 30 is for an older child working on one habit for a month. If a chart has sat half full for two weeks, print a shorter one and start again.'],
        ['Give the star at once, and never take one back', 'Let the child color the star right after the thing is done, and name what earned it. A star that has been earned stays earned, whatever happens later in the day. The reward on the last line does not have to cost anything: choosing dinner, an extra story or a walk with one parent all work.'],
        ['A reading reward chart', 'The reading chart has 20 numbered lines, each with a star at its end. The child writes the title when a book is finished, or a parent writes it for a child who is not writing yet, and colors the star. Picture books count. Use the goal line for something like “20 books before spring break”.'],
        ['A classroom reward chart', 'Paste the class list and every child has a row of ten boxes. Decide in advance what earns a box, such as returning the reading folder or a week of homework, and keep it to things every child can reach. For a whole-class goal, leave the names empty and fill the rows together.'],
    ],
    'table' => ['title' => 'Star chart, sticker chart or weekly chart: which for which age', 'head' => ['Chart', 'Suits', 'How long it usually takes'], 'rows' => [
        ['Star chart or sticker chart, 10', 'Toddlers and ages 3 to 4, or a first chart', 'About a week at one or two a day'],
        ['Star chart or sticker chart, 20', 'Ages 5 to 7', 'Two to three weeks'],
        ['Star chart or sticker chart, 30', 'Ages 8 and up, one daily habit', 'A month at one a day'],
        ['Weekly reward chart', 'Ages 5 and up, 3 or 4 small goals', 'One sheet a week'],
        ['Reading reward chart', 'Any age that is read to or reads', '20 books'],
        ['Classroom reward chart', 'A class or a group of up to 30', 'Ten boxes for each child'],
    ]],
    'with' => [
        ['daily-routine-chart-for-kids', 'Daily routine chart', 'Morning and bedtime steps in order, with a box to check off for each one.'],
        ['chore-chart-printable', 'Chore chart', 'Jobs around the house by day, or shared between brothers and sisters.'],
        ['certificate-maker-for-kids', 'A certificate for a full chart', 'Print the child\'s name on an award when the last star is colored.'],
    ],
    'faq' => [
        ['Is the reward chart free to print?', 'Yes. There is no watermark and no limit on prints; we ask for your e-mail address the first time you print. The chart is drawn in your browser and comes out in black and white, so it costs little ink and a child can color the stars.'],
        ['How many stars should a reward chart have?', 'Few enough that the child can finish. Ten is a good first chart for a preschooler, 20 for a child in kindergarten or the early grades, and 30 for an older child who is building one daily habit over a month.'],
        ['What is the difference between the star chart and the sticker chart?', 'The star chart has outlined stars to color in. The sticker chart has plain numbered boxes instead, more than an inch wide on the 10 and 20 charts, so a standard round sticker fits inside each one. On the 30 chart and the weekly grid the shapes are smaller: use small stickers, a stamp or a crayon.'],
        ['Can I save the reward chart as a PDF?', 'Yes. Press Print and choose “Save as PDF” as the printer in the window that opens. The file is made by your browser, on Letter or A4, and can be printed again whenever a chart is full.'],
        ['What is the weekly grid for?', 'It follows up to six goals across the days of one week, for example the steps of the morning. Each square holds one star. Print a new sheet each week and write the date on the “Week of” line.'],
        ['Is my child\'s name stored anywhere?', 'Only in your own browser, so the chart is still filled in when you come back. The name is never sent to our server. The Clear button empties every field and the saved copy with it.'],
    ],
    'more' => ['potty-training-chart-printable', 'behavior-chart-printable', 'weekly-planner-for-kids', 'bookmark-maker-printable'],
];
