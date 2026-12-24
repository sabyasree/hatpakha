<?php

// /toddler-activities-printable/ : the hub for ages 2 to 3, in US wording (App\Support\KidsHub). Every paragraph here is
// this page's own (D432). A group shows only when it has real items; 'of', 'keys', 'except' and 'chips' are explained
// at KidsHub::hub().
return [
    'title' => 'Printable Toddler Activities: Free Sheets for Ages 2-3',
    'description' => 'Free printable toddler activities for ages 2 and 3: first lines to trace, snipping strips, coloring, and potty, routine and reward charts. No sign-up.',
    'h1' => 'Printable Toddler Activities',
    'h1More' => 'Free sheets and charts for ages 2 and 3',
    'lead' => 'Short, plain things to do with a two- or three-year-old and a fat crayon: big lines, snipping strips, pictures to color, and the charts that help with potty training and bedtime.',
    'paper' => 'Letter',
    'skip' => ['number-tracing-worksheets'],
    'groups' => [
        ['id' => 'first-lines', 'h' => 'First lines and scissors', 'of' => ['strokes'], 'except' => ['printable-mazes'],
            'note' => 'Start here. A toddler traces with a finger first, then a crayon; the cutting strips are for snipping with child scissors while you sit beside them.'],
        ['id' => 'coloring-shapes', 'h' => 'Coloring, shapes and counting', 'of' => ['shapes', 'numbers', 'puzzles'],
            'note' => 'Pick the sheets with the fewest, largest shapes. One page is plenty for one sitting.'],
        ['id' => 'toddler-charts', 'h' => 'Potty, routine and reward charts', 'of' => ['charts'],
            'note' => 'Type the child\'s name, print the chart and tape it where they can reach it. Each chart is one page.'],
        ['id' => 'toddler-room', 'h' => 'For a toddler room', 'of' => ['named'],
            'note' => 'For daycare staff: name tags and cubby labels from your own list of names, and a simple certificate for a big day.'],
    ],
    'guide' => [
        ['What a two- or three-year-old can do with a printed page', [
            'At this age a printable is something to do together for five minutes. Scribbling inside a big shape, running a finger along a thick dotted line and snipping the edge of a strip of paper are all the page needs to offer.',
            'Leave letter and number tracing for later. The sheets on this page were chosen because they ask for large arm movements and a loose grip, not for neat pencil control.',
        ]],
        ['Setting it up', [
            'Tape the sheet to the table so it does not slide, and offer one thick crayon or a washable marker. For the cutting strips, cut the page into strips yourself first; a toddler snips across a narrow strip long before they can follow a line down a whole page.',
            'A chart works best when the child helps to mark it. Keep a pen or a sheet of stickers next to it, and print a new one each week so it always looks fresh.',
        ]],
    ],
    'faq' => [
        ['Are these toddler printables free?', 'Yes. Every sheet and chart on this page is free to print as many times as you like, at home or in a daycare, with no account and no e-mail address needed (a box may offer our e-mail list before a print; you can skip it).'],
        ['What do I need besides a printer?', 'Plain paper, thick crayons or washable markers, and child scissors for the snipping strips. Stickers are handy for the charts but a pen mark works just as well.'],
        ['My two-year-old only scribbles. Is that all right?', 'Scribbling over the page is the normal way a two-year-old uses a crayon. The sheets are only a place to do it; there is nothing to get right or wrong.'],
        ['Can I put my child\'s name on the potty chart?', 'Yes. Type the name on the chart\'s own page before you print. The name stays in your browser and is not sent to us.'],
        ['Do you have letter tracing for toddlers?', 'Letter and name tracing start on the preschool page, for ages 3 and 4. For a toddler, the lines and curves on this page come first.'],
        ['Will these print in black and white?', 'Yes. Everything here is black line art on a white page, made for an ordinary home printer, on US Letter or A4 paper.'],
    ],
    'print' => 'Open a sheet, choose US Letter or A4, and press Print; to keep a copy, choose "Save as PDF" in the print window.',
];
