<?php

// /name-tags-printable/ (App\Support\ChartMakers). A sheet of 8 or 10 tags from a pasted list of names.
return [
    'seoTitle' => 'Name Tags Printable: Free Template, 8 or 10 a Page',
    'description' => 'Free printable name tags: paste a list of names and print 8 or 10 tags per page, plain or “Hello my name is”. Black and white, no sign-up.',
    'h1' => 'Name Tags Printable',
    'h1More' => 'paste a list, print 8 or 10 to a page',
    'lead' => 'Paste your names, one on each line, and print a sheet of name tags to cut out, each name set as large as its tag allows. With no names, the page prints blank tags to write on.',
    'preview' => 'Preview of your name tags',
    'print' => 'Print the name tags',
    'privacy' => 'Your list of names is kept in this browser on this device and is never uploaded.',
    'next' => 'classroom-labels-printable',
    'sections' => [
        ['title' => 'Names', 'fields' => [
            ['id' => 'names', 'type' => 'list', 'label' => 'Names', 'optional' => '(one per line, up to 120)', 'rows' => 8, 'max' => 4000, 'hint' => 'Paste a column from a spreadsheet or a class list. Leave it empty for a page of blank tags.'],
            ['id' => 'second', 'type' => 'text', 'label' => 'Second line on every tag', 'optional' => '(class, school or event; optional)', 'max' => 34],
        ]],
        ['title' => 'Size and style', 'fields' => [
            ['id' => 'per', 'type' => 'choice', 'label' => 'Tags on a page', 'options' => ['8' => ['8', 'larger'], '10' => ['10', 'smaller']], 'value' => '8'],
            ['id' => 'style', 'type' => 'choice', 'label' => 'Style', 'options' => ['plain' => 'Plain', 'hello' => 'Hello', 'lines' => 'Double line'], 'value' => 'plain', 'hint' => 'Hello adds a “HELLO my name is” band across the top of each tag.'],
        ]],
    ],
    'steps' => [
        'Paste or type the names, one per line. The sheets fill in order, and the arrows under the preview show each one.',
        'Choose 8 or 10 tags to a page and a style, and add a second line if every tag should carry the class or the event.',
        'Print, then cut along the dashed lines. Slip the tags into badge holders, or print on sticker paper and cut.',
    ],
    'guideTitle' => 'Making name tags that can be read',
    'guide' => [
        ['Which size to choose', 'Eight to a page gives tags about 3¾ by 2½ inches on Letter paper, large enough to read across a classroom and the right choice for young children and for desks and cubbies. Ten to a page gives about 3¾ by 2 inches, the size of common badge holders and of 2 by 4 inch label sheets once trimmed, and saves paper for a big group.'],
        ['First names, large', 'A tag is read from a few steps away, so use the name people will say: the first name, or the first name and an initial where two children share one. Shorter text prints larger. Put anything else, such as the class or the bus number, on the second line, which is set small on purpose.'],
        ['Paper, holders and stickers', 'On plain paper the tags suit plastic badge holders or a strip of tape on a desk. Cardstock survives a field trip on a lanyard. For stick-on tags, print on a full-sheet label and cut along the dashed lines; the layout is not matched to any brand of pre-cut labels, so full sheets are the safe choice.'],
    ],
    'with' => [
        ['seating-chart-maker', 'Seating chart maker', 'Use the same class list to plan who sits where.'],
        ['classroom-labels-printable', 'Classroom labels', 'Labels for bins, shelves and cubbies from your own words.'],
        ['human-bingo', 'Human bingo', 'An icebreaker for the first day, when everyone is wearing a tag.'],
    ],
    'faq' => [
        ['How do I print name tags from a list?', 'Paste the list into the Names box with one name on each line and press Print. The page lays them out 8 or 10 to a sheet and starts a new sheet when one is full. Up to 120 names print in one go.'],
        ['Can I print blank name tags?', 'Yes. Leave the Names box empty and the page prints one sheet of blank tags, each with a line to write on. The Hello style gives the familiar “HELLO my name is” tag with space below.'],
        ['Do the tags fit standard label sheets?', 'They are not matched to a pre-cut label brand, because printers place the page slightly differently. Print on plain paper, cardstock or full-sheet sticker paper and cut on the dashed lines.'],
        ['How big is each name tag?', 'On US Letter, about 3¾ by 2½ inches at 8 to a page and 3¾ by 2 inches at 10 to a page. On A4 they are about 93 by 66 mm and 93 by 53 mm.'],
        ['What happens with a very long name?', 'The name is made smaller until it fits on one line of its tag; a name too long for one line at a readable size is set on two lines. Up to 40 characters fit, and the page tells you if a longer line was shortened.'],
    ],
    'more' => ['classroom-labels-printable', 'book-labels-for-school', 'certificate-maker-for-kids', 'first-day-of-school-sign'],
];
