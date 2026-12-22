<?php

// /classroom-labels-printable/ (App\Support\ChartMakers). Cubby, bin and shelf labels from a list of words, three sizes.
return [
    'seoTitle' => 'Classroom Labels Printable: Free Editable Labels',
    'description' => 'Free editable classroom labels: type your own words for bins, cubbies and shelves, choose from three sizes and four frames, and print.',
    'h1' => 'Classroom Labels Printable',
    'h1More' => 'editable labels for bins, cubbies and shelves',
    'lead' => 'Type the words your room needs, one on each line, pick a size and a frame, and print sheets of matching labels in clear black type.',
    'preview' => 'Preview of your labels',
    'print' => 'Print the labels',
    'privacy' => 'The words you type are saved in this browser for your next visit and are not sent anywhere.',
    'next' => 'name-tags-printable',
    'sections' => [
        ['title' => 'Words', 'fields' => [
            ['id' => 'words', 'type' => 'list', 'label' => 'Label words', 'optional' => '(one per line, up to 120)', 'rows' => 8, 'max' => 4000, 'hint' => 'Children\'s names for cubbies, or the names of things. Leave it empty for blank labels.'],
            ['type' => 'presets', 'label' => 'Or start from a ready list', 'items' => [
                'Supplies' => ['words' => "Pencils\nCrayons\nMarkers\nScissors\nGlue Sticks\nErasers\nPaper\nRulers\nPaint\nTape"],
                'Centers' => ['words' => "Library\nBlocks\nArt\nWriting\nMath\nScience\nDramatic Play\nSensory Table\nPuzzles\nMusic"],
                'Book bins' => ['words' => "Animals\nFairy Tales\nScience\nPoetry\nABC Books\nCounting Books\nSeasons\nFamilies\nFavorites\nNew Books"],
                'Subjects' => ['words' => "Reading\nWriting\nMath\nScience\nSocial Studies\nHomework\nTake Home\nFinished Work"],
            ]],
        ]],
        ['title' => 'Size and frame', 'fields' => [
            ['id' => 'size', 'type' => 'choice', 'label' => 'Size', 'options' => ['large' => ['Large', '5 a page'], 'medium' => ['Medium', '12 a page'], 'small' => ['Small', '24 a page']], 'value' => 'medium'],
            ['id' => 'frame', 'type' => 'choice', 'label' => 'Frame', 'options' => ['plain' => 'Plain', 'double' => 'Double', 'dashed' => 'Dashed', 'round' => 'Rounded'], 'value' => 'plain'],
            ['id' => 'caps', 'type' => 'switch', 'label' => 'ALL CAPITALS', 'hint' => 'Off keeps the words as typed, which is easier for beginning readers.', 'value' => false],
        ]],
    ],
    'steps' => [
        'Type one label on each line, or tap a ready list (supplies, centers, book bins, subjects) and edit it.',
        'Choose the size: Large strips for shelves and tubs, Medium for bins and cubbies, Small for drawers and folders.',
        'Print, cut on the dashed lines, and fix the labels with clear tape, or laminate them first for a year of handling.',
    ],
    'guideTitle' => 'Labeling a classroom',
    'guide' => [
        ['Three sizes and where they go', 'Large labels fill the width of the page, about 7½ by 2 inches, and suit shelf edges, big tubs and the door. Medium, about 3¾ by 1⅝ inches, fits most plastic bins, cubbies and book boxes. Small, about 2½ by 1¼ inches, is for drawer fronts, folders and supply caddies. Measure one bin before printing a whole set.'],
        ['Words for children who are learning to read', 'For preschool and kindergarten rooms, keep each label to one or two words in ordinary upper and lower case, the way the word appears in books, and use the same word every time you speak about that place. Put the label at the children\'s eye level, not the teacher\'s, and add a photo or a real sample of the contents beside it if the children cannot read yet.'],
        ['One style across the room', 'Choose one frame and keep it for everything; a room where every label looks the same is calmer and easier to scan. Print on white paper for most things and on colored paper to tell areas apart, for example yellow for math tubs. Lamination or wide clear tape over the label stops corners from peeling.'],
    ],
    'with' => [
        ['name-tags-printable', 'Name tags', 'Children\'s names for desks and bags, 8 or 10 to a page.'],
        ['seating-chart-maker', 'Seating chart maker', 'Plan the desks once the shelves are labeled.'],
        ['classroom-bingo', 'Classroom bingo', 'A first-week game with words from around the room.'],
    ],
    'faq' => [
        ['Are the classroom labels editable?', 'Yes. Every label is a word or phrase you type, up to 40 characters, and the sheet redraws as you type. The ready lists are only starting points to change.'],
        ['Can I make cubby labels with children\'s names?', 'Yes. Paste the class list into the box, one name per line, and choose Medium. Each name prints on its own label, as large as fits.'],
        ['What sizes are the labels?', 'On US Letter: Large about 7½ by 2 inches (5 to a page), Medium about 3¾ by 1⅝ inches (12 to a page) and Small about 2½ by 1¼ inches (24 to a page). On A4 they are a few millimeters narrower and taller.'],
        ['Do the labels have pictures?', 'No, they are words only. Simple code-drawn pictures of scissors or blocks would not be clear enough to help, so the page leaves room for you to tape a photo or a sample next to the label.'],
        ['How do I make the labels last?', 'Print on cardstock, or laminate the sheet before cutting. On plastic bins, cover the whole label with clear packing tape. A set of label pockets lets you swap the words during the year.'],
    ],
    'more' => ['name-tags-printable', 'book-labels-for-school', 'behavior-chart-printable', 'certificate-maker-for-kids'],
];
