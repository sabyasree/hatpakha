<?php

// Preschool lesson plan (/preschool-lesson-plan-template/): this page's own words and controls (builder "lessonPlan" in
// learn-forms.js). No sentence here is used on another page (D432).

return [
    'short' => 'Preschool lesson plan',
    'blurb' => 'A weekly plan grid of days by learning areas, and a monthly theme planner.',
    'ages' => 'adults',
    'country' => 'both',
    'thumb' => 'plan',
    'title' => 'Preschool Lesson Plan Template: Free Printable Weekly',
    'description' => 'Free printable preschool lesson plan template: a weekly grid of days by learning areas with your own area names, plus a monthly theme planner.',
    'h1' => 'Preschool Lesson Plan Template',
    'h1More' => 'Weekly Plan and Monthly Theme Planner',
    'lead' => 'A week of preschool on one sideways page: your learning areas down the side, the days across the top, and a box for each. A monthly theme planner is one switch away.',
    'sections' => [
        ['The plan', [
            ['t' => 'seg', 'k' => 'version', 'label' => 'Plan for', 'value' => 'week', 'options' => ['week' => 'A week', 'month' => 'A month']],
            ['t' => 'seg', 'k' => 'days', 'label' => 'Days', 'value' => '5', 'options' => ['5' => 'Mon to Fri', '6' => 'Mon to Sat'], 'when' => 'version=week'],
            ['t' => 'area', 'k' => 'areas', 'label' => 'Learning areas (rows)', 'rows' => 6, 'value' => "Circle time\nLiteracy\nMath\nArt\nOutdoor play\nMusic and movement", 'hint' => 'One per line, up to 8. Fewer rows give taller boxes.', 'when' => 'version=week'],
            ['t' => 'seg', 'k' => 'weeks', 'label' => 'Weeks', 'value' => '5', 'options' => ['4' => '4', '5' => '5'], 'when' => 'version=month'],
            ['t' => 'area', 'k' => 'columns', 'label' => 'Headings (columns)', 'rows' => 6, 'value' => "Theme\nLetters and sounds\nNumbers and shapes\nBooks and songs\nArt and activities\nSpecial days", 'hint' => 'One per line, up to 6.', 'when' => 'version=month'],
        ]],
        ['Headings', [
            ['t' => 'text', 'k' => 'org', 'label' => 'School or center name', 'max' => 50],
            ['t' => 'text', 'k' => 'room', 'label' => 'Class', 'max' => 30],
            ['t' => 'text', 'k' => 'teacher', 'label' => 'Teacher', 'max' => 30],
        ]],
    ],
    'insideTitle' => 'The two planners',
    'insideLead' => 'Both print sideways and are blank inside, for a pen or pencil.',
    'inside' => [
        ['Weekly lesson plan', 'Rows for your learning areas and a column for each day. With six areas and five days, each box is about 4.5 by 2 centimeters on Letter paper: space for an activity and the materials it needs. Lines for "Week of" and "Theme" sit at the top, and two note lines at the bottom.'],
        ['Monthly theme planner', 'A row for each week and up to six columns of your own, such as the theme, the letters, the numbers and the books. It gives the outline that the weekly plans fill in.'],
    ],
    'steps' => [
        'Choose the weekly plan or the monthly planner.',
        'Rename the rows or columns to match your program: one name per line.',
        'Print a copy for each week, or save the empty plan as a PDF and print it when needed.',
    ],
    'guideTitle' => 'Planning a preschool week',
    'guide' => [
        ['Start from the theme',
            'Write the week\'s theme on the top line first, then ask what each area can do with it. A week on "rain" might mean a rain song at circle time, the letter R in literacy, counting drops in math and blowing paint with straws in art. A theme that fills only one row is usually too narrow.'],
        ['Write what you need, not everything',
            'A box is small on purpose. Note the activity in three or four words and the one thing you must prepare. The plan is for you and for whoever covers your room; it is read standing up, in a few seconds.'],
        ['Use your own area names',
            'Programs divide the day differently: some plan by subject, some by centers, some by domains such as language, physical and social development. Replace the rows with the names your school uses, so the plan matches the reports you write.'],
        ['Month first, then weeks',
            'Fill in the monthly planner at the start of the month with themes and special days, and copy each week\'s line onto a weekly plan as it comes. In India, where many preschools publish a month-wise syllabus for Nursery, LKG and UKG, the monthly sheet can follow those headings.'],
    ],
    'faq' => [
        ['Can I change the subjects on the lesson plan?',
            'Yes. The learning areas are a list you can edit, one per line, up to eight. The plan redraws as you type.'],
        ['Does the template include Saturday?',
            'Yes, if you choose "Mon to Sat". The six day columns are a little narrower than five.'],
        ['Can I type my lesson plan into the boxes?',
            'No. The row and column names are typed, but the boxes are left empty to write in by hand after printing.'],
        ['What is the monthly theme planner for?',
            'It shows four or five weeks at once, with a row per week and columns you name. Teachers use it to spread themes, letters and numbers over a month before writing weekly plans.'],
        ['Is this lesson plan template only for preschool?',
            'No. Rename the rows with your subjects or periods and it works as a weekly planner for kindergarten, primary classes or a homeschool.'],
    ],
    'related' => ['circle-time-calendar-printable', 'classroom-job-chart', 'visual-schedule-cards', 'weekly-newsletter-template-for-teachers', 'daycare-daily-report-template', 'attendance-sheet-printable'],
];
