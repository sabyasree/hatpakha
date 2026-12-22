<?php

// /study-timetable-printable/ (App\Support\ChartMakers). Worded for Indian parents and students too ("time table",
// class, periods); A4 is the starting paper and Monday to Saturday the starting week.
return [
    'seoTitle' => 'Study Time Table for Students: Free Printable',
    'description' => 'Make a study time table for students: type the periods and subjects for Monday to Saturday, add name and class, then print or save as PDF. Free.',
    'h1' => 'Study Time Table for Students',
    'h1More' => 'a printable timetable with your periods and subjects',
    'lead' => 'A school or home study time table on one sideways A4 or Letter page: days down the side, your periods or study hours across the top, and your subjects typed in or left blank to write.',
    'preview' => 'Preview of your time table',
    'print' => 'Print the time table',
    'privacy' => 'The name, class and subjects are stored on this device alone and are never sent to a server.',
    'next' => 'book-labels-for-school',
    'sections' => [
        ['title' => 'Title and student', 'fields' => [
            ['id' => 'title', 'type' => 'text', 'label' => 'Title', 'optional' => '(optional)', 'max' => 36, 'placeholder' => 'Study Time Table', 'suggest' => ['Class Time Table', 'Exam Study Time Table', 'Daily Study Timetable']],
            ['id' => 'name', 'type' => 'text', 'label' => 'Student\'s name', 'optional' => '(optional)', 'max' => 22],
            ['id' => 'cls', 'type' => 'text', 'label' => 'Class and section', 'optional' => '(optional)', 'max' => 18, 'placeholder' => 'Class 6 B'],
        ]],
        ['title' => 'Days and periods', 'fields' => [
            ['id' => 'days', 'type' => 'choice', 'label' => 'Days', 'options' => ['mon5' => 'Mon–Fri', 'mon6' => 'Mon–Sat', 'mon7' => 'Mon–Sun'], 'value' => 'mon6'],
            ['id' => 'periods', 'type' => 'list', 'label' => 'Periods or times across the top', 'optional' => '(one per line, up to 9)', 'rows' => 6, 'max' => 300, 'hint' => 'Leave it empty for eight blank columns. Include Break or Lunch as a line of its own.'],
            ['type' => 'presets', 'label' => 'Start from a ready set', 'items' => [
                'School periods 1 to 8' => ['periods' => "1\n2\n3\n4\nBreak\n5\n6\n7\n8"],
                'After-school study hours' => ['periods' => "4:00–4:45\n5:00–5:45\n6:00–6:45\n7:00–7:45\n8:30–9:15"],
                'Exam revision day' => ['periods' => "6:00–7:30\n8:00–9:30\n10:00–11:30\n12:00–1:00\n3:00–4:30\n5:00–6:30\n8:00–9:00"],
            ]],
        ]],
        ['title' => 'Subjects', 'fields' => [
            ['id' => 'subjects', 'type' => 'list', 'label' => 'Subjects, one line for each day', 'optional' => '(optional)', 'rows' => 6, 'max' => 1500, 'placeholder' => "Maths, English, Science, Hindi\nEnglish, Maths, Social Science, Art", 'hint' => 'The first line is Monday, the next Tuesday. Put a comma between periods; two commas in a row skip a period. Leave the box empty to print blank boxes.'],
        ]],
    ],
    'steps' => [
        'Type a title, the student\'s name and the class, or leave them empty to write by hand.',
        'Type the periods (1 to 8) or the study times across the top, one per line, or tap a ready set and edit it.',
        'For a filled-in time table, type each day\'s subjects on one line with commas between them. Then print, or choose “Save as PDF” in the print window.',
    ],
    'guideTitle' => 'Making a time table that is followed',
    'guide' => [
        ['A class time table and a study time table are two sheets', 'The class time table copies what the school gives: periods 1 to 8 with a break, Monday to Saturday. Paste it inside the notebook cover or above the desk so the bag can be packed the night before. The home study time table covers the hours after school, and it is the one worth planning with care.'],
        ['Slots by age', 'For Classes 1 to 5, two or three study slots of 30 to 40 minutes on a school day are plenty, with play between them. Classes 6 to 8 can manage three or four slots of about 45 minutes. From Class 9 onward, and before board exams, five or six slots with real breaks fit on the sheet; leave at least one column empty as a buffer.'],
        ['Put the hard subject where the energy is', 'Fill the sheet in pencil first. Give the subject that needs most effort the first slot after rest, not the last one of the night, and follow a heavy subject with a lighter one. Keep one day\'s row short for a weekly revision and for whatever slipped. Change the table after the first week: a plan that matches the real day is the one that lasts.'],
    ],
    'table' => ['title' => 'Home study slots on a school day', 'head' => ['Class', 'Slots', 'Length of a slot'], 'rows' => [
        ['Classes 1 to 5', '2 or 3', '30 to 40 minutes'],
        ['Classes 6 to 8', '3 or 4', 'About 45 minutes'],
        ['Classes 9 to 12', '5 or 6, with breaks', '45 to 90 minutes'],
    ]],
    'with' => [
        ['book-labels-for-school', 'School book labels', 'Name, class, section, roll number and subject labels for notebooks.'],
        ['weekly-planner-for-kids', 'Weekly planner', 'Large empty boxes for the week\'s activities, for younger children.'],
        ['printable-calendar', 'Printable calendar', 'A month to a page for marking exam dates and holidays.'],
    ],
    'faq' => [
        ['How do I make a study time table for students?', 'List the fixed things first: school hours, tuition, meals and sleep. Divide the remaining time into slots of 30 to 45 minutes, give each slot one subject, and put the hardest subject in the slot when the student is freshest. Type the slots and subjects here and print.'],
        ['Can I save the time table as a PDF?', 'Yes. Press Print and choose “Save as PDF” as the printer; on a phone the same choice is in the print window\'s list of printers. The PDF comes from your browser, on A4 or Letter, and nothing is uploaded to make it.'],
        ['How do I type the subjects into the boxes?', 'Use one line per day, starting with Monday, and put a comma between periods: “Maths, English, Science, Hindi”. If a column is Break, leave its place empty with two commas. You may start a line with the day (“Mon: Maths, English”) to keep track.'],
        ['Is Saturday included?', 'Yes. The page opens on Monday to Saturday, a six-day school week. Choose Mon–Fri for a five-day week or Mon–Sun to plan Sunday revision too.'],
        ['Can I print an empty time table to fill in by hand?', 'Yes. Leave the subjects box empty and the sheet prints with blank boxes; leave the periods empty too for eight unnamed columns. A blank sheet is useful at the start of a term, before the school\'s final time table arrives.'],
        ['What is the difference between “time table” and “timetable”?', 'None in meaning. In India it is commonly written “time table”, as two words; British usage has “timetable”; in the USA the same sheet is usually called a class schedule. The Title box lets you print whichever you prefer.'],
    ],
    'more' => ['book-labels-for-school', 'weekly-planner-for-kids', 'certificate-maker-for-kids', 'name-tags-printable'],
];
