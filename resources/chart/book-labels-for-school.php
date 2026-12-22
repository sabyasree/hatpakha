<?php

// /book-labels-for-school/ (App\Support\ChartMakers). The Indian school notebook label: name, class, section, roll
// number, subject, school. The page says so in its text. A4 is the starting paper.
return [
    'seoTitle' => 'Book Labels for School: Free Printable Name Labels',
    'description' => 'Free school book labels to print: name, class, section, roll number and subject for notebooks and textbooks. Print or save as PDF, 8 or 10 a page.',
    'h1' => 'Book Labels for School',
    'h1More' => 'name, class, section, roll number and subject',
    'lead' => 'The label that goes on every school notebook and textbook in India: type the student\'s details once, list the subjects, and print a sheet with one label for each notebook.',
    'preview' => 'Preview of your book labels',
    'print' => 'Print the book labels',
    'privacy' => 'The student\'s name, class and roll number are kept on this device only. They are not sent to any server.',
    'next' => 'study-timetable-printable',
    'sections' => [
        ['title' => 'Student', 'fields' => [
            ['id' => 'name', 'type' => 'text', 'label' => 'Name', 'optional' => '(or leave a line)', 'max' => 30],
            ['id' => 'cls', 'type' => 'text', 'label' => 'Class', 'optional' => '(optional)', 'max' => 10, 'placeholder' => '5'],
            ['id' => 'section', 'type' => 'text', 'label' => 'Section', 'optional' => '(optional)', 'max' => 8, 'placeholder' => 'B'],
            ['id' => 'roll', 'type' => 'text', 'label' => 'Roll number', 'optional' => '(optional)', 'max' => 8],
            ['id' => 'school', 'type' => 'text', 'label' => 'School', 'optional' => '(optional)', 'max' => 44],
        ]],
        ['title' => 'Subjects', 'fields' => [
            ['id' => 'subjects', 'type' => 'list', 'label' => 'Subjects', 'optional' => '(one per line, up to 40)', 'rows' => 7, 'max' => 1200, 'hint' => 'One label is made for each line: write a subject twice for classwork and homework copies. Leave it empty to write the subject by hand.'],
            ['type' => 'presets', 'label' => 'Or start from a ready list', 'items' => [
                'Primary classes' => ['subjects' => "English\nHindi\nMaths\nEVS\nComputer\nGeneral Knowledge\nDrawing\nMoral Science"],
                'Middle school' => ['subjects' => "English\nHindi\nMaths\nScience\nSocial Science\nSanskrit\nComputer\nGeneral Knowledge\nArt\nRough Work"],
                'Class and home work' => ['subjects' => "English C.W.\nEnglish H.W.\nHindi C.W.\nHindi H.W.\nMaths C.W.\nMaths H.W.\nScience C.W.\nScience H.W."],
            ]],
            ['id' => 'fill', 'type' => 'switch', 'label' => 'Repeat to fill the sheet', 'hint' => 'With fewer subjects than labels on a page, the list is repeated so no label is wasted.', 'value' => false],
        ]],
        ['title' => 'Size and frame', 'fields' => [
            ['id' => 'per', 'type' => 'choice', 'label' => 'Labels on a page', 'options' => ['8' => ['8', 'larger'], '10' => ['10', 'smaller']], 'value' => '8'],
            ['id' => 'frame', 'type' => 'choice', 'label' => 'Frame', 'options' => ['double' => 'Double', 'plain' => 'Plain', 'dashed' => 'Dashed', 'round' => 'Rounded'], 'value' => 'double'],
        ]],
    ],
    'steps' => [
        'Type the name, class, section and roll number. Anything left empty prints as a line to fill in with a pen.',
        'List the subjects, one per line, or tap a ready list and change it to match the school\'s book list.',
        'Print on A4, or choose “Save as PDF” in the print window to print at a shop. Cut on the dashed lines and paste one label on each cover.',
    ],
    'guideTitle' => 'Labeling notebooks for the new session',
    'guide' => [
        ['What goes on a school book label', 'Schools in India usually ask for the same five things on every notebook and textbook: the student\'s name, class, section, roll number and the subject, often with the school\'s name on top. This sheet prints exactly those. The roll number is frequently given only after the session starts in April, so leave it empty and write it in later.'],
        ['One label for each notebook', 'Count the notebooks on the school\'s list before printing: many subjects need two, one for classwork and one for homework, and there is usually a rough copy and a diary. The “Class and home work” list shows how to write them. Eight labels fit an A4 sheet at about 93 by 66 mm, a good size for long notebooks; ten to a sheet suits small copies.'],
        ['Covering and pasting', 'Paste the label on the front cover after the brown paper or plastic cover is on, at the top right or wherever the school asks, and press it flat with a glue stick, which wrinkles less than liquid gum. Clear tape across the label keeps the ink from smudging in a wet school bag. On sticker paper, print and cut, then peel and press.'],
    ],
    'with' => [
        ['study-timetable-printable', 'Study time table', 'The class time table with periods and subjects, for the inside cover.'],
        ['name-tags-printable', 'Name tags', 'Tags for the bag, the bottle and the tiffin box.'],
        ['bookmark-maker-printable', 'Bookmark maker', 'A named bookmark for the textbooks.'],
    ],
    'faq' => [
        ['What is written on a school notebook label?', 'The student\'s name, class, section, roll number and subject, and often the school\'s name. These labels print each of those with the detail you typed, or a ruled line where you left it empty.'],
        ['Can I get the book labels as a PDF?', 'Yes. Press Print and choose “Save as PDF” as the printer. The file can be taken to a print shop or kept for next term. The page does not store a file itself; the PDF is made by your browser.'],
        ['How many labels come on one page?', 'Eight (two across, four down) or ten (two across, five down) on A4 or Letter. With 12 subjects and eight to a page, the second sheet holds the last four and leaves four spaces empty, unless “Repeat to fill the sheet” is on.'],
        ['Can I print labels without a name, for a whole class?', 'Yes. Leave every field empty and each label prints with ruled lines for name, subject, class, section, roll number and school, ready to be filled in by hand.'],
        ['Will these print on sticker sheets?', 'On a plain full A4 sticker sheet, yes: print and cut along the dashed lines. They are not laid out for pre-cut sticker sheets, whose label sizes vary from maker to maker.'],
        ['Are these labels only for India?', 'The fields follow the Indian school format, with class, section and roll number, which is also used in neighboring countries. Anywhere else, leave roll number empty and use Class for the grade or the teacher\'s name.'],
    ],
    'more' => ['study-timetable-printable', 'name-tags-printable', 'bookmark-maker-printable', 'first-day-of-school-sign'],
];
