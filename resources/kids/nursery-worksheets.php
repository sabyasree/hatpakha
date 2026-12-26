<?php

// /nursery-worksheets/ : the hub for Nursery (ages 3 to 4), written for India (App\Support\KidsHub): Indian class names,
// Indian spelling, A4 first. Its own words only (D432); it is not the US preschool page renamed.
return [
    'title' => 'Nursery Worksheets: Free Sheets to Print or Save as PDF',
    'description' => 'Nursery worksheets for ages 3 to 4: standing, sleeping and slanting lines, capital letters, numbers, shapes and colouring. Free: print on A4 or save a PDF.',
    'h1' => 'Nursery Worksheets',
    'h1More' => 'Pre-writing strokes, English letters, numbers and colouring for ages 3 to 4',
    'lead' => 'Worksheets for Nursery class, starting where most schools start: standing lines, sleeping lines and curves, then capital letters and numbers. Free to print on A4.',
    'paper' => 'A4',
    'groups' => [
        ['id' => 'pre-writing-strokes', 'h' => 'Pre-writing strokes: standing, sleeping and slanting lines', 'of' => ['strokes'], 'except' => ['printable-mazes'],
            'note' => 'The strokes a Nursery child practises before any letter: standing line, sleeping line, slanting lines, curves and zigzags, with cutting lines for scissor practice.'],
        ['id' => 'nursery-english', 'h' => 'Nursery English: letters and the child\'s name', 'of' => ['english'], 'except' => ['alphabet-bingo'], 'chips' => 'letter', 'chipsLabel' => 'One letter at a time',
            'note' => 'Capital letters first, in dotted form on three lines, and a sheet with the child\'s own name to trace.'],
        ['id' => 'nursery-maths', 'h' => 'Nursery Maths: numbers and shapes', 'of' => ['maths'], 'chips' => 'number', 'chipsLabel' => 'One number at a time',
            'note' => 'Numerals with dots to count, counting sheets and basic shapes.'],
        ['id' => 'nursery-hindi', 'h' => 'Hindi: first swar', 'of' => ['hindi'],
            'note' => 'For schools that begin Hindi swar in Nursery; many start it in LKG, so use this only if your school does.'],
        ['id' => 'nursery-bengali', 'h' => 'Bengali', 'of' => ['bengali'],
            'note' => 'Bengali letters to trace, for Bengali-medium schools and for families who teach the mother tongue at home.'],
        ['id' => 'colouring-activity', 'h' => 'Colouring and activity sheets', 'of' => ['puzzles', 'shapes'],
            'note' => 'Pictures to colour and simple puzzles for the last ten minutes of the period.'],
        ['id' => 'charts-labels', 'h' => 'Charts, name tags and certificates', 'of' => ['charts', 'named'],
            'note' => 'A routine chart for school mornings, a star chart, and name tags and certificates for the class.'],
    ],
    'guide' => [
        ['What Nursery children are usually taught first', [
            'Schools differ, but a common Nursery order is pattern writing (standing, sleeping and slanting lines, then curves), followed by capital letters and the numbers 1 to 10 or 1 to 20. The sections on this page are arranged in that order.',
            'Nursery is called Pre-KG or Playgroup in some schools, and the age for admission varies by state and school. Go by what your child\'s teacher is covering, not by the label on the worksheet.',
        ]],
        ['Printing and sharing', [
            'Each sheet opens on its own page. Select A4, press Print, and it goes to your printer in black and white. To send a sheet to a class WhatsApp group, choose "Save as PDF" in the print window and share that file.',
            'A new school session commonly begins in April or in June, depending on the board and the state. The sheets carry no session year, so the same ones serve whichever month your school starts.',
        ]],
    ],
    'faq' => [
        ['Are these Nursery worksheets free?', 'Yes. There is no charge and no limit on how many sheets you print or save; we ask for your e-mail address the first time you print.'],
        ['Can I download the Nursery worksheets as PDF?', 'The sheets are made in your browser. Press Print and choose "Save as PDF" to get a PDF file on your phone or computer; there is no separate download button.'],
        ['What are standing and sleeping lines?', 'They are the names many Indian schools use for the first pre-writing strokes: a standing line is drawn straight down, a sleeping line straight across. Slanting lines and curves come after them.'],
        ['Are the worksheets as per the CBSE or ICSE syllabus?', 'No board prescribes a fixed Nursery worksheet set, and these sheets are not tied to one board or publisher. They cover the strokes, letters and numbers that Nursery classes commonly teach.'],
        ['Is there a Nursery Hindi worksheet?', 'The Hindi varnamala sheets begin with the swar and are listed here for schools that start Hindi early. Most of that set suits LKG and above.'],
        ['Can a teacher print these for the whole class?', 'Yes. Print one copy and photocopy it, or print as many as you need. Please share the link to this page with parents instead of uploading the sheets elsewhere.'],
    ],
    'print' => 'Choose A4 on the sheet\'s own page (US Letter is the other size), then print from the browser, or use "Save as PDF" to keep or share it.',
];
