<?php

// /potty-training-chart-printable/ (App\Support\ChartMakers). Neutral, kind wording; no medical claims or advice.
// Three layouts: a weekly grid of steps, a sticker path of 20 steps, and a simple check-off chart (a row of boxes a day).
return [
    'seoTitle' => 'Potty Training Chart: Free Printable Sticker Charts',
    'description' => 'Free printable potty training chart with your child\'s name: a weekly grid of steps, a 20-step sticker path, or a simple check-off chart.',
    'h1' => 'Potty Training Chart',
    'h1More' => 'free printable, with your child\'s name',
    'lead' => 'Three plain charts for the bathroom wall: a weekly grid with a box for each step, a path of 20 circles for stickers, and a simple check-off chart with a row of boxes for each day.',
    'preview' => 'Preview of your potty training chart',
    'print' => 'Print the potty chart',
    'privacy' => 'What you type is kept in this browser only and is not sent anywhere.',
    'next' => 'reward-chart-printable',
    'sections' => [
        ['title' => 'Name and chart', 'fields' => [
            ['id' => 'name', 'type' => 'text', 'label' => 'Child\'s name', 'optional' => '(optional)', 'max' => 22],
            ['id' => 'layout', 'type' => 'choice', 'label' => 'Chart', 'options' => ['steps' => ['Weekly grid', 'a box per step'], 'path' => ['Sticker path', '20 steps'], 'tries' => ['Check-off chart', 'boxes per day']], 'value' => 'steps'],
            ['id' => 'steps', 'type' => 'list', 'label' => 'Steps across the top', 'optional' => '(one per line, up to 6)', 'rows' => 5, 'max' => 300, 'value' => "Sat on the potty\nWent in the potty\nWiped\nFlushed\nWashed hands", 'show' => 'layout=steps', 'hint' => 'Change the words to the ones your family uses.'],
            ['type' => 'presets', 'label' => 'Ready sets of steps', 'show' => 'layout=steps', 'items' => [
                'Five steps' => ['steps' => "Sat on the potty\nWent in the potty\nWiped\nFlushed\nWashed hands"],
                'Three steps' => ['steps' => "I tried\nI went\nWashed hands"],
                'Times of day' => ['steps' => "After waking\nAfter breakfast\nAfter lunch\nAfter nap\nBefore bath\nBefore bed"],
            ]],
            ['id' => 'tries', 'type' => 'choice', 'label' => 'Boxes a day', 'options' => ['4' => '4', '6' => '6', '8' => '8'], 'value' => '6', 'show' => 'layout=tries'],
        ]],
        ['title' => 'Marks and week', 'fields' => [
            ['id' => 'mark', 'type' => 'choice', 'label' => 'Shape to mark', 'options' => ['box' => 'Boxes', 'circle' => 'Circles', 'star' => 'Stars'], 'value' => 'box', 'show' => 'layout=steps|tries'],
            ['id' => 'days', 'type' => 'choice', 'label' => 'Week starts on', 'options' => ['mon7' => 'Monday', 'sun7' => 'Sunday'], 'value' => 'mon7', 'show' => 'layout=steps|tries'],
            ['id' => 'reward', 'type' => 'text', 'label' => 'Something to look forward to', 'optional' => '(optional)', 'max' => 64, 'hint' => 'A small thing for the end of the week or the end of the path, or leave the box empty to write in later.'],
        ]],
    ],
    'steps' => [
        'Type the name if you want it in the heading, and choose a chart: the weekly grid (sat, went, wiped, flushed, washed hands), the sticker path of 20 circles, or the check-off chart.',
        'On the weekly grid, change the step words to the ones you say at home; on the check-off chart, choose 4, 6 or 8 boxes a day.',
        'Print and tape the sheet at the child\'s eye level near the bathroom, with a crayon or stickers beside it. The grid and the check-off chart last one week; the path lasts until it is full.',
    ],
    'guideTitle' => 'Which chart to print, and how to use it',
    'guide' => [
        ['Three layouts for three stages', 'The check-off chart is the one to start with: every time the child sits or goes, a box gets a mark, so there is nothing to get wrong and a row fills quickly. The weekly grid marks the parts of one visit and suits a child who is learning the whole sequence, hand washing included. The sticker path has no days at all: 20 circles in a winding line, one sticker each, toward the star at the end.'],
        ['Mark the trying', 'Let the child make the mark, right away, and for sitting and trying as much as for success. Leave the empty boxes alone: nobody needs them pointed out. If the chart starts to cause tears or bargaining, take it down for a while. It is a way to notice good moments, and nothing more than that.'],
        ['One sheet at a time', 'A fresh sheet each week is easier on a small child than one long chart, and the path can be reprinted the moment the star is reached. Write the date on the “Week of” line and keep the old sheets if you like to see how things went. Every child takes their own time, and questions about health or readiness belong with your child\'s doctor, not with a chart.'],
    ],
    'table' => ['title' => 'The three charts side by side', 'head' => ['Chart', 'What gets marked', 'Good for'], 'rows' => [
        ['Check-off chart', 'A box for every try, 4 to 8 a day', 'The first days; daycare rooms'],
        ['Weekly grid', 'Each step of a visit, for 7 days', 'Learning to wipe, flush and wash hands'],
        ['Sticker path', '20 circles, each over an inch wide', 'A child who loves stickers; no dates to keep'],
    ]],
    'with' => [
        ['reward-chart-printable', 'Reward chart with stars', 'Ten large stars to color toward one goal, with the reward written at the bottom.'],
        ['daily-routine-chart-for-kids', 'Bedtime and morning routine', 'Put the bathroom visit into the day\'s order with the other steps.'],
        ['name-tracing-worksheet', 'Name tracing worksheet', 'The child\'s name in dotted letters, for a quiet few minutes at the table.'],
    ],
    'faq' => [
        ['How do I use a potty training chart?', 'Hang it where the child can reach it and let them mark a box each time, with a sticker, a stamp or a crayon. Say what the mark is for in a few plain words. Start a new sheet each week, or when the sticker path is full.'],
        ['What should the steps on the chart be?', 'The weekly grid starts with five: sat on the potty, went in the potty, wiped, flushed and washed hands. You can change, remove or add steps, up to six, or switch to three steps or to times of the day with one tap.'],
        ['What size stickers fit the charts?', 'The circles on the sticker path are a little over an inch across, so ordinary round stickers of three-quarters of an inch or one inch fit inside them. On the weekly grid and the check-off chart the boxes are about half an inch: use small dot or star stickers, a stamp or a crayon.'],
        ['Can I print it without a name?', 'Yes. Leave the name empty and the heading reads “Potty Chart”. That is handy for a daycare room, where the same sheet is printed for several children and the names are written by hand.'],
        ['Is the potty training chart really free?', 'Yes, and there is no watermark; we ask for your e-mail address the first time you print. Print as many sheets as you need. The chart is black and white, so it uses little ink, and it is drawn in your browser from what you type.'],
        ['Does this page give medical advice?', 'No. It prints a chart and nothing more. When to begin, and anything that worries you along the way, is a question for your pediatrician or family doctor.'],
    ],
    'more' => ['reward-chart-printable', 'daily-routine-chart-for-kids', 'behavior-chart-printable', 'certificate-maker-for-kids'],
];
