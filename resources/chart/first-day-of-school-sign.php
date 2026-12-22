<?php

// /first-day-of-school-sign/ (App\Support\ChartMakers). Grades for the USA and classes for India; also "Last Day of".
$us = ['Preschool', 'Pre-K', 'Kindergarten', '1st Grade', '2nd Grade', '3rd Grade', '4th Grade', '5th Grade', '6th Grade', '7th Grade', '8th Grade', '9th Grade', '10th Grade', '11th Grade', '12th Grade'];
$in = ['Nursery', 'LKG', 'UKG'];
for ($i = 1; $i <= 12; $i++) {
    $in[] = 'Class '.$i;
}

return [
    'seoTitle' => 'First Day of School Sign: Free Printable, Customizable',
    'description' => 'Free printable first day of school sign you can customize: any grade, name, date and school year. Last day of school sign too, or both on one sheet.',
    'h1' => 'First Day of School Sign',
    'h1More' => 'free printable and customizable, with a last day sign',
    'lead' => 'Pick the grade or class, type the name and the date, and print a sign to hold for the first-day photo. One tap changes it to a last day of school sign, or puts the first and the last day on one sheet.',
    'preview' => 'Preview of your sign',
    'print' => 'Print the sign',
    'privacy' => 'The name, age and date on the sign stay in this browser. Nothing you type is sent to a server.',
    'next' => 'name-tags-printable',
    'sections' => [
        ['title' => 'Day and grade', 'fields' => [
            ['id' => 'which', 'type' => 'choice', 'label' => 'Sign for the', 'options' => ['first' => 'First day', 'last' => 'Last day', 'both' => ['Both', 'one sheet']], 'value' => 'first', 'hint' => 'Both prints two half-page signs to cut apart, with a date line on each.'],
            ['id' => 'grade', 'type' => 'select', 'label' => 'Grade or class', 'value' => 'Kindergarten', 'options' => ['USA' => $us, 'India' => $in, 'Other' => ['Middle School', 'High School', 'Senior Year', 'College', 'School', 'own' => 'My own words…']]],
            ['id' => 'own', 'type' => 'text', 'label' => 'Your words', 'max' => 22, 'show' => 'grade=own', 'placeholder' => 'Transitional Kindergarten'],
        ]],
        ['title' => 'About the child', 'fields' => [
            ['id' => 'name', 'type' => 'text', 'label' => 'Name', 'optional' => '(optional)', 'max' => 26],
            ['id' => 'year', 'type' => 'text', 'label' => 'School year', 'optional' => '(optional)', 'max' => 24, 'hint' => 'Printed under the grade exactly as you type it, for example the two years of the session.'],
            ['id' => 'date', 'type' => 'text', 'label' => 'Date', 'optional' => '(or leave a line)', 'max' => 28, 'show' => 'which=first|last'],
        ]],
        ['title' => 'Lines to fill in', 'fields' => [
            ['id' => 'showAge', 'type' => 'switch', 'label' => '“I am ___ years old”', 'hint' => 'These lines print on the full-page sign, not on the two half-page signs.', 'value' => true],
            ['id' => 'age', 'type' => 'text', 'label' => 'Age', 'optional' => '(or leave a line)', 'max' => 3, 'show' => 'showAge=true'],
            ['id' => 'showGrow', 'type' => 'switch', 'label' => '“When I grow up, I want to be ___”', 'value' => true],
            ['id' => 'grow', 'type' => 'text', 'label' => 'When I grow up', 'optional' => '(or leave a line)', 'max' => 36, 'show' => 'showGrow=true'],
            ['id' => 'showTeacher', 'type' => 'switch', 'label' => '“My teacher is ___”', 'value' => false],
            ['id' => 'teacher', 'type' => 'text', 'label' => 'Teacher', 'optional' => '(or leave a line)', 'max' => 30, 'show' => 'showTeacher=true'],
        ]],
        ['title' => 'Border', 'fields' => [
            ['id' => 'border', 'type' => 'borders', 'label' => 'Border style', 'value' => 'stars'],
        ]],
    ],
    'steps' => [
        'Choose First day, Last day or both on one sheet, then the grade: Preschool to 12th Grade, Middle School, High School or Senior Year; Nursery, LKG, UKG and Class 1 to 12; or your own words.',
        'Type the name, the date and, if you like, the school year. Switch the extra lines on or off; an empty one prints as a line for the child to fill in.',
        'Pick a border and print on Letter or A4. Tape the sheet to cardboard so it stays flat in the photo.',
    ],
    'guideTitle' => 'Getting a good first-day photo',
    'guide' => [
        ['Let the child fill in a line', 'Leave “When I grow up” empty and hand over a marker on the morning itself. The answer in a five-year-old\'s handwriting, and how it changes each August, is what families look back at. For a child who is not writing yet, ask the question aloud and write down exactly what they say.'],
        ['Print the last day of school sign on the same day', 'Switch to “Last day”, print it, and put it away with the school papers. In May or June, or in March where the school year ends then, take the second photo in the same spot. Using the same border for both makes the pair match in an album.'],
        ['Make it readable in the picture', 'The grade is the largest thing on the sign so it can be read from across a room. Black on white photographs clearly; the red accent adds a little color if you print in color. Hold the sign at chest height, stand in open shade and not in direct sun, and take one photo close and one of the whole child with the school bag.'],
    ],
    'with' => [
        ['back-to-school-activities', 'Back to school activity pack', 'A word search, a maze and a coloring page for the first week.'],
        ['name-tags-printable', 'Name tags', 'Tags for the school bag, the desk or a class of new faces.'],
        ['book-labels-for-school', 'School book labels', 'Name, class and subject labels for new notebooks.'],
    ],
    'faq' => [
        ['Which grades can the sign say?', 'Preschool, Pre-K, Kindergarten and 1st to 12th Grade; Middle School, High School, Senior Year and College; Nursery, LKG, UKG and Class 1 to 12; plain “School” for a back to school sign; or anything you type, such as “Transitional Kindergarten” or “Daycare”.'],
        ['Is there a last day of school sign too?', 'Yes. Set “Sign for the” to Last day and the heading changes to “Last Day of”. Everything else stays as you typed it, so the two signs match. “Both” prints a first day and a last day sign on one sheet, as two half pages to cut apart.'],
        ['Can I add the school year to the sign?', 'Yes. Type it in the School year box in whatever form you use, and it prints under the grade. The page never fills in a year by itself, so the same sign maker works every year.'],
        ['Can I leave the lines empty and write on them?', 'Yes. Any field you leave empty prints as a ruled line: the date, the age, the teacher\'s name and “When I grow up”. Many families print the sign that way and let the child write.'],
        ['What size does the sign print?', 'One full page, upright: US Letter (8.5 by 11 inches) or A4. It fits a standard document frame or a clipboard, and can be enlarged at a copy shop if you want a poster.'],
        ['Does it work for homeschool or daycare?', 'Yes. Choose “My own words” and type “Homeschool”, “Daycare”, “Playgroup” or the name of the program; the sign then reads “First Day of Homeschool”.'],
    ],
    'more' => ['certificate-maker-for-kids', 'name-tags-printable', 'book-labels-for-school', 'bookmark-maker-printable'],
];
