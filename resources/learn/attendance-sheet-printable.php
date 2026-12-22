<?php

// Attendance sheet (/attendance-sheet-printable/): this page's own words and controls (builder "attendance" in
// learn-forms.js). No sentence here is used on another page (D432).

return [
    'short' => 'Attendance sheet',
    'blurb' => 'A monthly class attendance grid: paste the names, choose 28 to 31 days, print sideways.',
    'ages' => 'adults',
    'country' => 'both',
    'thumb' => 'attendance',
    'title' => 'Attendance Sheet Printable: Free Monthly Class Register',
    'description' => 'Free printable attendance sheet: a monthly class grid with your students\' names, 28 to 31 day columns and a total. Paste the names and print.',
    'h1' => 'Attendance Sheet Printable',
    'h1More' => 'Monthly Class Attendance Grid',
    'lead' => 'One month of attendance on one sideways page. Paste the class list, pick the number of days in the month, and print a grid with a square for every student and every day.',
    'sections' => [
        ['The month', [
            ['t' => 'seg', 'k' => 'days', 'label' => 'Days in the month', 'value' => '31', 'options' => ['28' => '28', '29' => '29', '30' => '30', '31' => '31']],
            ['t' => 'text', 'k' => 'month', 'label' => 'Month', 'max' => 24, 'placeholder' => 'March 2027', 'hint' => 'Leave empty to write it by hand.'],
            ['t' => 'seg', 'k' => 'rows', 'label' => 'Rows on a page', 'value' => '25', 'options' => ['20' => '20', '25' => '25']],
        ]],
        ['The class', [
            ['t' => 'text', 'k' => 'org', 'label' => 'School name', 'max' => 50],
            ['t' => 'text', 'k' => 'room', 'label' => 'Class', 'max' => 30],
            ['t' => 'text', 'k' => 'teacher', 'label' => 'Teacher', 'max' => 30],
            ['t' => 'area', 'k' => 'names', 'label' => 'Students\' names', 'rows' => 7, 'spell' => false, 'placeholder' => 'One name per line', 'hint' => 'Optional, up to 75. They print in this order, 20 or 25 to a page.'],
            ['t' => 'text', 'k' => 'key', 'label' => 'Line under the grid', 'max' => 90, 'value' => 'P = present   A = absent   L = late', 'hint' => 'Your own marks, or leave it empty for a plain reminder.'],
        ]],
    ],
    'insideTitle' => 'How the grid is laid out',
    'insideLead' => 'The page prints sideways so that 31 day columns fit beside the names.',
    'inside' => [
        ['Names', 'A numbered column about 5 centimeters wide. Typed names print in the order given; without names the rows are numbered and empty.'],
        ['Days', 'One narrow column for each day, numbered 1 to 28, 29, 30 or 31. Under the numbers is an empty row for the day of the week, to fill in once at the start of the month.'],
        ['Total', 'A last column for each student\'s total at the end of the month: days present, or days absent, whichever you count.'],
        ['Rows', 'Twenty or twenty-five to a page. A class of 40 prints on two pages with the numbering continued.'],
    ],
    'steps' => [
        'Choose the number of days and type the month.',
        'Paste the class list, one name per line, and add the school, class and teacher.',
        'Print. The page comes out sideways by itself; choose "Save as PDF" in the print window to keep a copy.',
    ],
    'guideTitle' => 'Keeping a monthly attendance sheet',
    'guide' => [
        ['Fill in the weekdays first',
            'Write M, T, W and so on in the small row under the day numbers, then draw a light line down through the weekend and holiday columns. With those blocked out, taking attendance each morning is a single column of marks.'],
        ['Pick marks and keep to them',
            'P, A and L are the common ones, and some teachers use a dot for present and a letter only for an absence, which is quicker. Whatever you choose, type it in the line under the grid so a substitute teacher reads the sheet the same way.'],
        ['One sheet, twelve months',
            'Your names are remembered in this browser, so next month you only change the month and the number of days. February needs 28 or 29 columns; the squares get a little wider when there are fewer days.'],
        ['The official register',
            'Many schools have an attendance register or software of their own, with their own rules for marks and corrections. Use this sheet as your working copy or for a club, a tuition class or a Sunday school, and follow the school\'s register where there is one.'],
    ],
    'faq' => [
        ['How many students fit on one attendance sheet?',
            'Twenty-five to a page, or twenty with taller rows. You can paste up to 75 names and the sheet continues on further pages.'],
        ['Can I print an attendance sheet for February?',
            'Yes. Set the days to 28, or 29 in a leap year, and the grid is drawn with exactly that many columns.'],
        ['Does the sheet know which days are weekends?',
            'No. It prints the day numbers only, with an empty row beneath for the weekday letters, so the same sheet works for any month and any school week.'],
        ['Can I save the attendance sheet as a PDF or use it in Excel?',
            'You can save it as a PDF from the print window. It is not a spreadsheet file; it is made for marking by hand.'],
        ['Are my students\' names uploaded?',
            'No. The names are placed on the sheet inside your own browser and remembered only there. Nothing typed on this page is sent to our server.'],
        ['Can I use it for staff or for a tuition batch?',
            'Yes. Type any list of names. The headings say Name, Class and Teacher, which fit most small groups.'],
    ],
    'related' => ['daycare-sign-in-sheet', 'school-daily-diary-format', 'parent-teacher-meeting-form', 'report-card-remarks', 'preschool-lesson-plan-template', 'classroom-job-chart'],
];
