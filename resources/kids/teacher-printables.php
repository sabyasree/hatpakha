<?php

// /teacher-printables/ : forms and classroom makers for teachers, daycare and preschool staff (App\Support\KidsHub).
// Its own words only (D432).
return [
    'title' => 'Teacher Printables: Free Classroom and Daycare Forms',
    'description' => 'Free printables for teachers, daycare and preschool staff: daily reports, sign-in and attendance sheets, lesson plans, seating charts, name tags, labels.',
    'h1' => 'Free Teacher Printables',
    'h1More' => 'Classroom, daycare and preschool forms to fill in and print',
    'lead' => 'The paperwork of a classroom or a daycare room, free: type your names and headings, print, and get back to the children.',
    'paper' => 'Letter',
    'groups' => [
        ['id' => 'daily-forms', 'h' => 'Daily forms for daycare and preschool', 'keys' => ['daycare-daily-report-template', 'daycare-sign-in-sheet', 'attendance-sheet-printable'],
            'note' => 'What goes home each day and what stays in the binder: a daily report for parents, a sign-in and sign-out sheet, and an attendance register.'],
        ['id' => 'planning', 'h' => 'Planning, circle time and classroom jobs', 'keys' => ['preschool-lesson-plan-template', 'circle-time-calendar-printable', 'classroom-job-chart', 'visual-schedule-cards', 'weekly-newsletter-template-for-teachers'],
            'note' => 'A week\'s plan on one page, a calendar for the morning circle, a job chart, schedule cards, and a newsletter to send home.'],
        ['id' => 'parents-reports', 'h' => 'Parents, diaries and report cards', 'keys' => ['parent-teacher-meeting-form', 'school-daily-diary-format', 'report-card-remarks'],
            'note' => 'A record sheet for parent-teacher meetings, a daily diary page, and remarks to choose from when report cards are due.'],
        ['id' => 'more-forms', 'h' => 'More forms', 'of' => ['forms'], 'note' => 'Forms added since this page was last arranged.'],
        ['id' => 'room-setup', 'h' => 'Names, labels and the seating plan', 'keys' => ['seating-chart-maker', 'name-tags-printable', 'classroom-labels-printable', 'book-labels-for-school', 'first-day-of-school-sign', 'printable-calendar', 'study-timetable-printable'],
            'note' => 'Paste your class list once for name tags; make shelf and bin labels from your own words; lay out the desks and shuffle who sits where.'],
        ['id' => 'rewards-games', 'h' => 'Rewards and whole-class games', 'of' => ['classroom'],
            'note' => 'Certificates and behavior charts, and bingo and word search made from this week\'s vocabulary, a different card for every student.'],
    ],
    'guide' => [
        ['Made to be filled in before printing', [
            'Each form has fields for the things that differ from room to room: the class or room name, the children\'s names, the headings of the columns. Fill them in on screen and the printed page comes out ready, or leave them empty and print a blank to write on.',
            'Nothing you type is uploaded. Class lists and children\'s names stay in your own browser, which matters when a form holds information about minors.',
        ]],
        ['For daycares and preschools', [
            'Licensing rules for attendance and sign-in records differ by state and country. These sheets give you a clean layout; check them against what your own regulator requires before relying on them as an official record.',
            'A daily report is read by a tired parent at the door. Keep to what they ask about first: meals, naps, diapers or toilet, and one good moment from the day.',
        ]],
    ],
    'faq' => [
        ['Are the teacher printables free for school use?', 'Yes. Teachers, aides, daycare staff and homeschool groups may print and copy them for their own children without charge; we ask for your e-mail address the first time you print.'],
        ['Can I edit the forms before printing?', 'Yes. Type into the fields on each form\'s page, such as names, dates and column headings, and the sheet updates before you print. You can also print it blank.'],
        ['Is a class list I type kept anywhere?', 'It stays in your browser on your own device. It is not sent to our server.'],
        ['Do the forms meet my state\'s daycare licensing rules?', 'We cannot promise that. Requirements vary, so compare the sheet with your licensing checklist and add any column it asks for.'],
        ['Can I get a seating chart for groups instead of rows?', 'Yes. The seating chart maker lays out rows or groups, mixes the names at random, and also picks a name or makes groups from the same list.'],
        ['What sizes do the name tags and labels print in?', 'Name tags print 8 or 10 to a page and classroom labels come in three sizes, on plain Letter or A4 paper to cut, or on card stock.'],
    ],
    'print' => 'Forms print on US Letter or A4, in black and white, straight from the browser; "Save as PDF" makes a file to e-mail.',
];
