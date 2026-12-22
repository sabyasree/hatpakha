<?php

// School daily diary (/school-daily-diary-format/, for Indian schools): this page's own words and controls (builder
// "diary" in learn-forms.js). Indian English spelling. No sentence here is used on another page (D432).

return [
    'short' => 'School daily diary',
    'blurb' => 'A homework diary page: date, subject, classwork, homework, note and parent\'s signature.',
    'ages' => 'adults',
    'country' => 'in',
    'thumb' => 'diary',
    'title' => 'School Daily Diary Format: Homework Diary Page to Print',
    'description' => 'School daily diary format to print or save as PDF: date, subject-wise classwork and homework, a note for parents and signatures. Daily or weekly.',
    'h1' => 'School Daily Diary Format',
    'h1More' => 'Homework Diary Page With Parent\'s Signature',
    'lead' => 'A clean diary page for the day\'s classwork and homework, with your school\'s subjects already in the first column. Print one day to a page, two to a page, or a whole week.',
    'sections' => [
        ['The page', [
            ['t' => 'seg', 'k' => 'version', 'label' => 'Page for', 'value' => 'day', 'options' => ['day' => 'A day', 'week' => 'A week']],
            ['t' => 'switch', 'k' => 'two', 'label' => 'Two days on one sheet', 'value' => false, 'hint' => 'Two half-size pages with a dashed line to cut along.', 'when' => 'version=day'],
            ['t' => 'area', 'k' => 'subjects', 'label' => 'Subjects', 'rows' => 6, 'value' => "English\nHindi\nMaths\nEVS\nComputer\nG.K.", 'hint' => 'One per line, up to 8. Clear the box for empty rows.', 'when' => 'version=day'],
            ['t' => 'text', 'k' => 'org', 'label' => 'School name', 'max' => 50],
            ['t' => 'text', 'k' => 'room', 'label' => 'Class', 'max' => 20],
        ]],
    ],
    'insideTitle' => 'The diary pages',
    'insideLead' => 'Each has the school name at the top and lines for the student\'s name and class.',
    'inside' => [
        ['A day to a page', 'Lines for date and day. A table with a row for each subject and two wide columns, Classwork and Homework. Three lines for a note to parents, then the teacher\'s and the parent\'s signature.'],
        ['Two days to a sheet', 'The same page at half height, printed twice with a cutting line between. With six subjects each row is still tall enough for one line of writing.'],
        ['A week to a page', 'Six rows, Monday to Saturday, with ruled space for each day\'s homework and a narrow column for the parent\'s signature.'],
    ],
    'steps' => [
        'Choose a daily or a weekly page.',
        'Type your subjects in timetable order, and the school and class.',
        'Choose A4, press Print, and select "Save as PDF" to share the format with other teachers.',
    ],
    'guideTitle' => 'Using a daily diary',
    'guide' => [
        ['What each column is for',
            'Classwork records what was done in the period, so a parent, or a child who was absent, can see what was covered. Homework records what is to be done at home and, if it is not due the next day, by when. Keeping the two apart stops "what we did" being mistaken for "what to do".'],
        ['Short entries, same words every day',
            'Children in Classes 1 and 2 copy slowly. An entry such as "Maths: p. 34, Q 1 to 5" is enough. If the class always writes the page number first and the question numbers after, parents learn to read the diary at a glance.'],
        ['The signature is a conversation',
            'A parent\'s signature shows the page was seen, not that the homework was checked. Use the note lines for anything that needs an answer: a missing notebook, a form to return, a word of praise. A note that is written sometimes for good news gets read more carefully when it carries a concern.'],
        ['Printed diary or loose pages',
            'Most schools issue a bound diary, and that stays the record. These pages help when the diary is lost or finished, for tuition classes, for a home routine during holidays, or for a new school deciding on its own format.'],
    ],
    'faq' => [
        ['What should a school daily diary page contain?',
            'The date and day, the subjects with the classwork done and the homework given, space for a teacher\'s note, and a place for the parent to sign. This page prints exactly those parts.'],
        ['Can I change the subjects?',
            'Yes. Type your own subjects, one per line, up to eight: for example add Sanskrit, Bengali, Drawing or Moral Science, or remove the ones a class does not have.'],
        ['Can I print two diary pages on one A4 sheet?',
            'Yes. Switch on "Two days on one sheet". The page is printed twice at half height with a dashed line between, to cut after printing.'],
        ['Is there a weekly homework diary?',
            'Yes. Choose "A week" for a single page with rows from Monday to Saturday, ruled space for homework and a signature column.'],
        ['How do I get the diary format as a PDF?',
            'Press Print and choose "Save as PDF" as the printer. The page is saved exactly as it would print, and can be sent on WhatsApp or kept on a school computer.'],
    ],
    'related' => ['parent-teacher-meeting-form', 'report-card-remarks', 'attendance-sheet-printable', 'tables-2-to-20', 'number-names-worksheets', 'weekly-newsletter-template-for-teachers'],
];
