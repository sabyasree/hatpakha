<?php

// Counting worksheets (/counting-worksheets/): this page's own words and controls (builder "counting" in
// resources/js/tools/learn-sheets.js). No sentence here is used on another page (D432).

return [
    'short' => 'Counting worksheets',
    'blurb' => 'Count the shapes and write the number, or read and fill ten frames, to 10 or 20.',
    'ages' => '3-6',
    'country' => 'both',
    'thumb' => 'tenframe',
    'title' => 'Counting Worksheets 1-10 and 1-20: Free Printable',
    'description' => 'Free printable counting worksheets for preschool and kindergarten: count the shapes and write the number, or use ten frames. 1-10 or 1-20, with answers.',
    'h1' => 'Counting Worksheets',
    'h1More' => 'Count and Write, and Ten Frames, 1 to 20',
    'lead' => 'Shapes to count in neat rows of five, or ten frames to read and fill. Pick the numbers, print, and press New sheet whenever you want different amounts in the boxes.',
    'random' => true,
    'sections' => [
        ['The sheet', [
            ['t' => 'seg', 'k' => 'type', 'label' => 'Kind of sheet', 'value' => 'shapes', 'options' => ['shapes' => 'Count shapes', 'frames' => 'Read ten frames', 'fill' => 'Fill ten frames']],
            ['t' => 'seg', 'k' => 'range', 'label' => 'Numbers', 'value' => '10', 'options' => ['10' => '1 to 10', '20' => '1 to 20']],
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'From 1 to 10 sheets, each with its own amounts.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'The same boxes with the numbers, or the dots, filled in.'],
        ]],
    ],
    'insideTitle' => 'Three ways to practice counting',
    'insideLead' => 'Each sheet has eight boxes. With numbers 1 to 10 no amount appears twice on a sheet; with 1 to 20 the eight amounts are picked from the twenty.',
    'inside' => [
        ['Count shapes', 'A box holds one kind of shape, such as six stars or nine triangles, set in rows of five. The child counts and writes the number in the square at the right. The shapes are outlines, so they can be colored while counting.'],
        ['Read ten frames', 'Dots sit in a frame of ten squares, filled from the top left. Numbers over ten use a second frame under the first, which shows 14 as "ten and four".'],
        ['Fill ten frames', 'The number is printed large and the frame is empty. The child draws the dots, which turns counting around: from a number to an amount.'],
    ],
    'steps' => [
        'Choose what the child will do: count shapes, read ten frames, or draw dots in empty frames.',
        'Choose 1 to 10 for a beginner or 1 to 20 once ten is easy.',
        'Press Print. For a second, different sheet, press New sheet or raise the number of sheets.',
    ],
    'guideTitle' => 'Teaching a child to count on paper',
    'guide' => [
        ['Touch, say, move on',
            'Young children often say the numbers faster than their finger moves, and end up with the wrong total. Ask the child to touch each shape, or make a small pencil mark on it, as the number is said. One touch, one number: that habit is the whole skill at this stage.'],
        ['Why the shapes stand in fives',
            'A row of five can be seen at a glance after a little practice. A child who knows that a full row is five can start from five and count on, "six, seven", instead of beginning again from one. The ten frame uses the same idea with two rows.'],
        ['Preschool, kindergarten, Nursery, LKG, UKG',
            'Counting shapes to 10 is the usual place to begin in preschool, pre-K, Nursery and LKG. Ten frames and numbers to 20 are common in kindergarten and UKG. A child who is older and still unsure of the teen numbers gains from these sheets just as much.'],
        ['Writing the number',
            'If the counting is right and the written number is back to front, the counting is still right. Reversed 3s and 7s are ordinary at five and six. Show the correct shape once, without fuss, and give number tracing practice on another day.'],
    ],
    'faq' => [
        ['What age are these counting worksheets for?',
            'About three to six. Counting shapes to 10 suits a preschooler who can say the numbers in order; ten frames and counting to 20 suit kindergarten. Older children who need more practice can use them too.'],
        ['How many questions are on a sheet?',
            'Eight boxes on every sheet. That is few enough to finish in one sitting and enough to show whether the child counts reliably.'],
        ['Are the shapes pictures of animals or toys?',
            'No. They are plain outlines: circles, stars, hearts, squares, triangles and diamonds. Plain shapes are easy to count, quick to color and print clearly on any printer.'],
        ['What does the ten frame sheet teach?',
            'It teaches a child to see a number as a group instead of counting every dot. Seven is a full row of five and two more; the three empty squares show that seven is three away from ten.'],
        ['Is there an answer key?',
            'Yes. With the switch on, each sheet is followed by the same sheet with every number written in, or with the dots drawn in the frames.'],
    ],
    'related' => ['kindergarten-math-worksheets', 'before-after-between-worksheets', 'number-names-worksheets', 'hundred-chart-printable', 'shapes-worksheets', 'addition-worksheets'],
];
