<?php

// Circle time calendar (/circle-time-calendar-printable/): this page's own words and controls (builder "circleTime" in
// learn-forms.js). No sentence here is used on another page (D432).

return [
    'short' => 'Circle time calendar',
    'blurb' => 'A blank month grid, days of the week, today / yesterday / tomorrow, a weather chart and labels.',
    'ages' => '3-6',
    'country' => 'both',
    'thumb' => 'calendar',
    'title' => 'Circle Time Calendar Printable: Free Calendar and Weather',
    'description' => 'Free printable circle time calendar: blank month grid, days of the week, a Today is page, a weather chart with graph, and labels to cut out.',
    'h1' => 'Circle Time Calendar Printable',
    'h1More' => 'Month Grid, Days of the Week and Weather Chart',
    'lead' => 'Four black-and-white pages for the morning meeting board. Print the ones you need, laminate them or slip them into sleeves, and use them again every month.',
    'sections' => [
        ['Pages', [
            ['t' => 'checks', 'k' => 'pages', 'label' => 'Pages to print', 'value' => ['grid', 'today', 'weather', 'labels'], 'options' => ['grid' => 'Month grid', 'today' => 'Today is…', 'weather' => 'Weather chart', 'labels' => 'Labels to cut out']],
            ['t' => 'seg', 'k' => 'start', 'label' => 'The week starts on', 'value' => 'sun', 'options' => ['sun' => 'Sunday', 'mon' => 'Monday']],
            ['t' => 'area', 'k' => 'seasons', 'label' => 'Seasons for the labels', 'rows' => 4, 'value' => "Spring\nSummer\nFall\nWinter", 'hint' => 'Change Fall to Autumn, or type your own, such as Summer, Monsoon, Winter. Up to 6.'],
            ['t' => 'text', 'k' => 'org', 'label' => 'Class name', 'max' => 50],
        ]],
    ],
    'insideTitle' => 'The four pages',
    'insideLead' => 'Every page prints sideways. Nothing on them is dated, so one printout serves the whole year.',
    'inside' => [
        ['Month grid', 'Seven columns headed with the days of the week and six empty rows, with lines for the month and the year. The children write or stick the numbers in, one day at a time.'],
        ['Today is…', 'A strip of the seven days across the top, three large boxes for "Yesterday was", "Today is" and "Tomorrow will be", and four lines for the month, the date, the year and the season.'],
        ['Weather chart', 'Five line drawings to point at or color: sunny, cloudy, rainy, snowy, windy. Under them a graph with sixteen boxes for each kind of weather, one box colored per day.'],
        ['Labels to cut out', 'The seven days, the twelve months, your seasons and the five weather words, in a grid of cards with dashed cutting lines.'],
    ],
    'steps' => [
        'Tick the pages you want and choose the first day of the week.',
        'Edit the seasons if yours are named differently.',
        'Print, then cut the labels apart along the dashed lines.',
    ],
    'guideTitle' => 'Running calendar time',
    'guide' => [
        ['Keep it short',
            'Five to ten minutes is enough for three- to five-year-olds. Name the day, add today\'s number to the grid, look out of the window for the weather, color one box on the graph. If the children are restless, do the weather only and come back to the rest tomorrow.'],
        ['Let a child lead',
            'A "calendar helper" who places the day label and points along the numbers stays interested, and the others watch a friend more closely than they watch an adult. The role fits well on a classroom job chart, changed each week.'],
        ['Make the pages reusable',
            'Laminate the "Today is" page and the labels, or put the page in a clear sleeve, and fix the labels with reusable putty or hook-and-loop dots. A dry-erase marker on the sleeve handles the date. The month grid is the one page worth printing fresh each month.'],
        ['Count the weather at month\'s end',
            'The graph turns the month into a first lesson in data. Which row is longest? How many more sunny days than rainy ones? With sixteen boxes in a row, a kind of weather that lasts more than half the month runs off the end, and deciding what to do about that is a good problem for the class.'],
    ],
    'faq' => [
        ['Is the month grid dated?',
            'No. It is a blank grid with the weekday names only. The class writes the month and fills in the numbers, so it works for any month of any year.'],
        ['Can the calendar week start on Monday?',
            'Yes. Choose Monday and the grid, the days strip and the order of the day labels all start with Monday.'],
        ['What weather does the chart show?',
            'Sunny, cloudy, rainy, snowy and windy, each with a simple outline drawing and its word underneath.'],
        ['Can I change the season names?',
            'Yes. The season labels are a list you can edit: change Fall to Autumn, or type the seasons of your region. The days, months and weather words are fixed.'],
        ['Are the pages in color?',
            'No. Everything is black line art on white, so children can color the weather drawings and the pages photocopy cleanly.'],
    ],
    'related' => ['classroom-job-chart', 'visual-schedule-cards', 'preschool-lesson-plan-template', 'shapes-worksheets', 'counting-worksheets', 'weekly-newsletter-template-for-teachers'],
];
