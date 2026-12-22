<?php

// /bookmark-maker-printable/ (App\Support\ChartMakers). Four bookmarks to a page with a name and a short line.
return [
    'seoTitle' => 'Bookmark Maker: Free Printable Bookmarks with Names',
    'description' => 'Free printable bookmark maker: four bookmarks to a page, each with a child\'s name and a short line of your own. Four styles, black and white.',
    'h1' => 'Bookmark Maker',
    'h1More' => 'four printable bookmarks with a name on each',
    'lead' => 'Type up to four names for a page, or a whole class list, add a short line if you like, and print bookmarks to cut out, with the name running up the middle.',
    'preview' => 'Preview of your bookmarks',
    'print' => 'Print the bookmarks',
    'privacy' => 'Names typed here are kept in this browser only, on this device; none are sent to us.',
    'next' => 'certificate-maker-for-kids',
    'sections' => [
        ['title' => 'Names and words', 'fields' => [
            ['id' => 'names', 'type' => 'list', 'label' => 'Names', 'optional' => '(one per line, up to 40)', 'rows' => 4, 'max' => 1200, 'hint' => 'One name fills all four bookmarks; four names get one each. Leave it empty for a line to write on.'],
            ['id' => 'line', 'type' => 'text', 'label' => 'A short line at the bottom', 'optional' => '(optional)', 'max' => 70, 'hint' => 'Left empty, the bookmark has five lines headed “Books I have read”.', 'suggest' => ['I stopped here.', 'Reading is my superpower', 'Happy birthday from Room 4']],
        ]],
        ['title' => 'Style', 'fields' => [
            ['id' => 'border', 'type' => 'borders', 'label' => 'Pattern', 'value' => 'stars'],
        ]],
    ],
    'steps' => [
        'Type the name or names, one per line. A single name is repeated on all four bookmarks of the page.',
        'Add a short line for the bottom, or leave it empty to get lines for listing books, and choose a pattern.',
        'Print on cardstock if you have it, cut along the dashed lines, and punch the marked circle for a ribbon or yarn tassel.',
    ],
    'guideTitle' => 'Making bookmarks children keep',
    'guide' => [
        ['Paper that lasts in a book bag', 'Ordinary paper bends within a week. Cardstock is the simple fix; with plain paper, glue the sheet to a cereal-box card before cutting, or laminate it. Each bookmark is a little under 2 inches wide and about 7¾ inches tall, the usual size for chapter books and textbooks.'],
        ['A list of books on the bookmark', 'With the bottom line left empty, each bookmark has five ruled lines under “Books I have read”. A child writes a title each time a book is finished, and a full bookmark is a natural moment for a new one, or for a Star Reader certificate. For beginning readers, a tally mark per book works as well as a title.'],
        ['A class set, party favors, a reading club', 'Paste a class list and every child gets a bookmark with their own name; sheets print four at a time in list order. Children can color the stars, dots and pennants, since the patterns are outlines as well as filled shapes. For a birthday or a library event, use the bottom line for the occasion and the date.'],
    ],
    'with' => [
        ['reading-bingo', 'Reading bingo', 'A card of reading challenges to go with a new bookmark.'],
        ['certificate-maker-for-kids', 'Certificate maker', 'A Star Reader award for a bookmark full of titles.'],
        ['word-search-maker', 'Word search maker', 'A puzzle made from the words of the book the class is reading.'],
    ],
    'faq' => [
        ['How many bookmarks print on a page?', 'Four, side by side on an upright Letter or A4 page. Up to 40 names can be typed, which prints ten sheets.'],
        ['Can each bookmark have a different name?', 'Yes. Type one name per line and they are placed in order, four to a sheet. If the last sheet is short, the names are repeated to fill it, so no bookmark prints empty.'],
        ['Can children color the bookmarks?', 'Yes. They print in black line on white, with open stars, dots or pennants among the filled ones and a wide margin around the name, so crayons and markers have room.'],
        ['What is the dashed circle at the top?', 'A guide for a hole punch. Punch it out and tie on a loop of ribbon or yarn as a tassel. If you do not want a hole, simply leave it: it is a faint dashed line and hardly shows.'],
        ['What if the name is long?', 'The name runs up the length of the bookmark, so it has more room than it would across: it is set smaller as it gets longer, and up to 40 characters fit.'],
    ],
    'more' => ['certificate-maker-for-kids', 'name-tags-printable', 'reward-chart-printable', 'weekly-planner-for-kids'],
];
