<?php

// /certificate-maker-for-kids/ (App\Support\ChartMakers). One certificate for each name typed; four code-drawn borders.
return [
    'seoTitle' => 'Certificate Maker for Kids: Free Printable Awards',
    'description' => 'Free certificate maker for kids: pick an award such as Star Reader or Student of the Week, type the names, a reason and a date, and print.',
    'h1' => 'Certificate Maker for Kids',
    'h1More' => 'free printable awards with typed names',
    'lead' => 'Choose an award or write your own, type one name or a whole class list, and print a certificate for each child with the name set in type, not written in by hand.',
    'preview' => 'Preview of your certificate',
    'print' => 'Print the certificate',
    'privacy' => 'The children\'s names are kept in this browser on your device. No name is sent to us or to anyone else.',
    'next' => 'bookmark-maker-printable',
    'sections' => [
        ['title' => 'The award', 'fields' => [
            ['id' => 'award', 'type' => 'select', 'label' => 'Award', 'value' => 'Star Reader', 'options' => [
                'Reading and learning' => ['Star Reader', 'Super Speller', 'Math Star', 'Most Improved', 'Creative Thinker'],
                'Character' => ['Kindness Award', 'Great Helper', 'Good Citizen', 'Student of the Week', 'Perfect Attendance'],
                'General' => ['Certificate of Achievement', 'Certificate of Completion', 'own' => 'My own words…'],
            ]],
            ['id' => 'own', 'type' => 'text', 'label' => 'Your award title', 'max' => 48, 'show' => 'award=own', 'placeholder' => 'Science Fair Winner'],
            ['id' => 'reason', 'type' => 'text', 'label' => 'Reason line', 'optional' => '(optional)', 'max' => 96, 'hint' => 'For example “for reading 20 books this term”. Left empty, the certificate has a line to write on.'],
        ]],
        ['title' => 'Names and signature', 'fields' => [
            ['id' => 'names', 'type' => 'list', 'label' => 'Name or names', 'optional' => '(one per line, up to 40)', 'rows' => 4, 'max' => 1600, 'hint' => 'Each name gets its own certificate. Leave it empty for a line to write the name on.'],
            ['id' => 'date', 'type' => 'text', 'label' => 'Date', 'optional' => '(optional)', 'max' => 28, 'placeholder' => 'May 28, 2027'],
            ['id' => 'signer', 'type' => 'text', 'label' => 'Under the signature line', 'optional' => '(optional)', 'max' => 30, 'placeholder' => 'Signature', 'suggest' => ['Teacher', 'Principal', 'Coach', 'Mom and Dad']],
            ['id' => 'school', 'type' => 'text', 'label' => 'School or group', 'optional' => '(optional)', 'max' => 48],
        ]],
        ['title' => 'Border', 'fields' => [
            ['id' => 'border', 'type' => 'borders', 'label' => 'Border style', 'value' => 'lines'],
        ]],
    ],
    'steps' => [
        'Pick an award from the list, or choose “My own words” and type the title.',
        'Type the child\'s name, or paste a class list with one name on each line; add the reason, the date and who signs.',
        'Choose a border and print. The certificates come out sideways, one to a page; sign each one by hand.',
    ],
    'guideTitle' => 'Giving certificates that mean something',
    'guide' => [
        ['Name the thing the child did', 'The reason line is the part a child keeps. “For reading 20 books” or “for helping a new classmate find the lunch room” tells them exactly what was noticed. Use the award title for the category and the reason for the detail, and when printing for a class, a general reason such as “for a year of hard work” still reads well.'],
        ['A class set in one print', 'Paste the whole class list and every child gets a certificate with their own name, in the same style. For end-of-year awards where each child has a different title, print in small batches: set the award, type the names that share it, print, then change the award. The names you typed stay in the box between batches.'],
        ['Paper and signing', 'Plain paper is fine; cardstock or a heavier paper of about 65 lb (176 gsm) feels more like an award and stands up on a shelf. The seal and border print in black, or in red if you choose the accent. Leave the signature for a pen: a signed certificate looks finished in a way a printed name does not.'],
    ],
    'with' => [
        ['end-of-school-year-activities', 'End of school year activity pack', 'A word search, a maze and a coloring page to hand out with the awards.'],
        ['reward-chart-printable', 'Reward chart', 'Stars to collect before the certificate is earned.'],
        ['bookmark-maker-printable', 'Bookmark maker', 'A named bookmark makes a small gift with a Star Reader award.'],
    ],
    'faq' => [
        ['Can I type the child\'s name on the certificate?', 'Yes, that is the point of the maker. The name is set large in the middle of the certificate, and made smaller automatically if it is long. Type several names and each prints on its own certificate.'],
        ['Which awards are ready to use?', 'Star Reader, Super Speller, Math Star, Most Improved, Creative Thinker, Kindness Award, Great Helper, Good Citizen, Student of the Week, Perfect Attendance, Certificate of Achievement and Certificate of Completion. “My own words” takes any title up to 48 characters.'],
        ['How many certificates can I print at once?', 'Up to 40 names in one print, which covers most classes. For more, print the first 40, then replace the list with the rest.'],
        ['What are the four borders?', 'Lines (a heavy rule with two fine ones and corner diamonds), Stars, Dots, and Ribbons (a string of pennants along the top and the bottom). All are drawn with simple shapes so they print cleanly on any printer.'],
        ['Is this a certificate template I can save?', 'You can save it as a PDF: press Print and choose “Save as PDF” as the printer. What you typed also stays in this browser, so the maker opens with your last certificate until you press Clear.'],
    ],
    'more' => ['first-day-of-school-sign', 'bookmark-maker-printable', 'name-tags-printable', 'reward-chart-printable'],
];
