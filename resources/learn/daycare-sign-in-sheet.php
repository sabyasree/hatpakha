<?php

// Daycare sign-in sheet (/daycare-sign-in-sheet/): this page's own words and controls (builder "signIn" in
// learn-forms.js). Describes the form only: no legal or licensing statement. No sentence here is used on another page (D432).

return [
    'short' => 'Daycare sign-in sheet',
    'blurb' => 'Sign-in and sign-out with time and signature columns, for a day or a week.',
    'ages' => 'adults',
    'country' => 'us',
    'thumb' => 'signin',
    'title' => 'Daycare Sign-In Sheet: Free Printable Sign In and Out',
    'description' => 'Free printable daycare sign-in and sign-out sheet with time and signature columns: a page for a day or a week, 10 to 20 rows, names filled in.',
    'h1' => 'Daycare Sign-In Sheet',
    'h1More' => 'Sign In and Sign Out, by Day or by Week',
    'lead' => 'A plain sign-in and sign-out sheet for the front desk. Print it blank, or paste the children\'s names so parents only add the time and a signature.',
    'sections' => [
        ['The sheet', [
            ['t' => 'seg', 'k' => 'layout', 'label' => 'One page covers', 'value' => 'day', 'options' => ['day' => 'A day', 'week' => 'A week'], 'hint' => 'A day: full signatures. A week: times and initials, printed sideways.'],
            ['t' => 'seg', 'k' => 'rows', 'label' => 'Rows on a page', 'value' => '20', 'options' => ['10' => '10', '15' => '15', '20' => '20']],
            ['t' => 'text', 'k' => 'org', 'label' => 'Center or program name', 'max' => 50],
            ['t' => 'text', 'k' => 'room', 'label' => 'Room or class', 'max' => 30],
        ]],
        ['Names', [
            ['t' => 'area', 'k' => 'names', 'label' => 'Children\'s names', 'rows' => 6, 'spell' => false, 'placeholder' => 'One name per line', 'hint' => 'Optional, up to 60. More names than rows go on a second page.'],
        ]],
    ],
    'insideTitle' => 'The two layouts',
    'insideLead' => 'Both have a numbered row for each child and the center, room and date at the top.',
    'inside' => [
        ['A day to a page', 'Six columns: number, child\'s name, time in, signature, time out, signature. With 20 rows each row is about a centimeter tall on Letter paper; with 10 rows it is roomy enough for large handwriting.'],
        ['A week to a page', 'Printed sideways. Each of the five days has three narrow columns: in, out and initials. Fifteen rows is a comfortable number here.'],
    ],
    'steps' => [
        'Choose a page per day or a page per week, and the number of rows.',
        'Type the center and room, and paste the names if you want them printed.',
        'Print, and put the sheet on a clipboard with a pen tied to it.',
    ],
    'guideTitle' => 'Using a sign-in and sign-out sheet',
    'guide' => [
        ['What each column is for',
            'Time in and time out record when the child arrived and left. The signature beside each shows who brought and who collected the child. Keeping the two signatures in separate columns means a morning drop-off cannot be mistaken for an afternoon pickup.'],
        ['Printed names save time',
            'When the names are already on the sheet, a parent finds the row and writes a time, and an empty row at the end of the morning shows at a glance who has not arrived. Leave a few blank rows for visitors or new children.'],
        ['Day sheet or week sheet',
            'The day sheet has room for a full signature and is the one to choose if signatures matter to you. The week sheet uses initials and saves paper. Many rooms keep the day sheets in a binder, newest on top.'],
        ['Rules differ by place',
            'Whether a sign-in record is required, what it must show and how long it is kept depend on where you are and on your program\'s own policy. Treat this as a general layout and check it against your own requirements.'],
    ],
    'faq' => [
        ['How many children fit on one sign-in sheet?',
            'Ten, fifteen or twenty to a page, as you choose. A longer list of names runs on to more pages with the numbering carried on.'],
        ['Can I type the children\'s names before printing?',
            'Yes. Paste or type one name per line and they are printed in the name column in that order. The names stay in your browser and are not sent anywhere.'],
        ['Is there a weekly sign-in sheet?',
            'Yes. Choose "A week" and the page turns sideways with in, out and initials columns for Monday to Friday.'],
        ['Can I use this sheet for a classroom or an after-school club?',
            'Yes. Nothing on it is specific to daycare apart from the title wording "Sign-In and Sign-Out Sheet"; type your own group name at the top.'],
        ['Does the sheet print the date?',
            'No. There is a Date line, or a "Week of" line, to fill in by hand, so one printout can be copied for every day.'],
    ],
    'related' => ['attendance-sheet-printable', 'daycare-daily-report-template', 'preschool-lesson-plan-template', 'classroom-job-chart', 'weekly-newsletter-template-for-teachers', 'parent-teacher-meeting-form'],
];
