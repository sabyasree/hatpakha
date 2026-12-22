<?php

// Parent-teacher meeting form (/parent-teacher-meeting-form/, written first for Indian schools, where the meeting is
// called the PTM): this page's own words and controls (builder "ptm" in learn-forms.js). Indian English spelling.
// No sentence here is used on another page (D432).

return [
    'short' => 'PTM form',
    'blurb' => 'A parent-teacher meeting record sheet for one student, and a PTM attendance register.',
    'ages' => 'adults',
    'country' => 'in',
    'thumb' => 'meeting',
    'title' => 'Parent-Teacher Meeting Form: PTM Record Sheet to Print',
    'description' => 'Printable parent-teacher meeting (PTM) form: a record sheet per student with subject-wise progress, points discussed and signatures, and a PTM register.',
    'h1' => 'Parent-Teacher Meeting Form',
    'h1More' => 'PTM Record Sheet and Attendance Register',
    'lead' => 'Two sheets for PTM day: a one-page record of what was said about each student, and a register for parents to sign as they arrive. Type your school\'s name and your subjects, then print.',
    'sections' => [
        ['The form', [
            ['t' => 'seg', 'k' => 'version', 'label' => 'Sheet', 'value' => 'record', 'options' => ['record' => 'Record sheet', 'register' => 'PTM register']],
            ['t' => 'area', 'k' => 'subjects', 'label' => 'Subjects', 'rows' => 5, 'value' => "English\nHindi\nMathematics\nEVS / Science\nSocial Studies", 'hint' => 'One per line, up to 8. Each gets a row on the record sheet.', 'when' => 'version=record'],
            ['t' => 'text', 'k' => 'org', 'label' => 'School name', 'max' => 50],
            ['t' => 'text', 'k' => 'room', 'label' => 'Class and section', 'max' => 30],
            ['t' => 'text', 'k' => 'teacher', 'label' => 'Class teacher', 'max' => 30],
        ]],
    ],
    'insideTitle' => 'The two PTM sheets',
    'insideLead' => 'Both are upright A4 or Letter pages with the school name at the top.',
    'inside' => [
        ['PTM record sheet', 'For one student. Lines for student, class, roll number, parent, teacher and date. A table with a row for each subject and two columns, "Doing well" and "Needs more practice". Then three ruled parts: attendance, habits and behaviour; the parent\'s points and questions; what was agreed. Signatures of teacher and parent and the date of the next meeting close the page.'],
        ['PTM attendance register', 'Twenty numbered rows with columns for the student\'s name, the parent or guardian, the time, a signature and remarks. Print two copies for a class of up to forty.'],
    ],
    'steps' => [
        'Choose the record sheet or the register.',
        'Edit the subject list to match the class, and type the school, class and teacher.',
        'Print one record sheet per student, or save the PDF and print the number you need.',
    ],
    'guideTitle' => 'Getting more out of a PTM',
    'guide' => [
        ['Fill in the table before the meeting',
            'Write two or three words in "Doing well" and "Needs more practice" for each subject the evening before. With that done, the ten minutes with each parent can go on listening and deciding, and no child is discussed from memory alone.'],
        ['Begin with what is going well',
            'The table puts the strengths column first on purpose. Parents hear concerns more readily after they have heard something true and good about their child. Keep both columns specific: "reads aloud clearly" tells a parent more than "good".'],
        ['Write down what was agreed',
            'The last ruled part is the one that matters a month later. Note one thing the teacher will do and one thing the family will do, in plain words, and read it back before signing. A copy or a phone photo of the sheet can go home with the parent.'],
        ['Use the register for follow-up',
            'The signed register shows who came. The empty rows are the families to phone or to write to in the diary. If your school has its own PTM format or keeps these records in software, follow that and use this sheet for your own notes.'],
    ],
    'faq' => [
        ['What is a PTM form?',
            'It is the sheet a teacher fills in during a parent-teacher meeting: the student\'s progress by subject, the points raised by the parent, the steps agreed, and both signatures.'],
        ['Can I change the subjects on the form?',
            'Yes. Type your own list, one subject per line, up to eight. For a pre-primary class you might use Language, Numbers, Rhymes and Activities.'],
        ['How many students does one record sheet cover?',
            'One. Each student gets a full page so there is room to write. Print as many copies as there are students expected.'],
        ['Is there a PTM attendance sheet for parents to sign?',
            'Yes. Choose "PTM register" for a twenty-row sheet with name, parent, time, signature and remarks columns.'],
        ['Can I use this form outside India?',
            'Yes. It is an ordinary parent-teacher conference record. Replace the subjects, choose Letter paper if you are in the USA, and ignore the roll number line if you do not use one.'],
        ['Is anything I type stored on your server?',
            'No. The school name, class and subjects stay in your browser. No student names are typed at all; those lines are filled in by hand.'],
    ],
    'related' => ['report-card-remarks', 'school-daily-diary-format', 'attendance-sheet-printable', 'weekly-newsletter-template-for-teachers', 'tables-2-to-20', 'number-names-worksheets'],
];
