<?php

// /lkg-worksheets/ : the hub for LKG (ages 4 to 5), written for India (App\Support\KidsHub). The subject sections carry
// the anchors people search for (#lkg-english-worksheets, #lkg-maths-worksheets, #lkg-hindi-worksheets) instead of thin
// pages of their own. Its own words only (D432); it is not the US pre-K page renamed.
return [
    'title' => 'LKG Worksheets: English, Maths and Hindi, Free to Print',
    'description' => 'LKG worksheets for English, Maths and Hindi: letter tracing, numbers 1 to 20, counting, swar and vyanjan, with activity sheets. Free; print or save as PDF.',
    'h1' => 'LKG Worksheets',
    'h1More' => 'English, Maths, Hindi and activity sheets for Lower Kindergarten (ages 4 to 5)',
    'lead' => 'LKG worksheets arranged by subject, the way homework is given: English, Maths, Hindi and Bengali, then pattern writing and activity sheets. Free, and ready for A4 paper.',
    'paper' => 'A4',
    'groups' => [
        ['id' => 'lkg-english-worksheets', 'h' => 'LKG English worksheets', 'of' => ['english'], 'except' => ['alphabet-bingo', 'sight-word-bingo'], 'chips' => 'letter', 'chipsLabel' => 'Letter-wise sheets, A to Z',
            'note' => 'Capital and small letters on three lines (some schools use four-line notebooks; the letter shapes are the same), a page for each letter with words that begin with it, and the child\'s name to trace.'],
        ['id' => 'lkg-maths-worksheets', 'h' => 'LKG Maths worksheets', 'of' => ['maths'], 'chips' => 'number', 'chipsLabel' => 'Number-wise sheets, 1 to 10',
            'note' => 'Writing numbers with dots to count, counting objects, before and after numbers, and shapes.'],
        ['id' => 'lkg-hindi-worksheets', 'h' => 'LKG Hindi worksheets', 'of' => ['hindi'],
            'note' => 'Swar (अ to अः) and vyanjan (क to ज्ञ) in dotted letters to trace, with rows for matra once the letters are known.'],
        ['id' => 'lkg-bengali-worksheets', 'h' => 'LKG Bengali worksheets', 'of' => ['bengali'],
            'note' => 'স্বরবর্ণ and ব্যঞ্জনবর্ণ to trace, with Bengali numbers. One page gives its instructions in English and one in Bengali.'],
        ['id' => 'lkg-pattern-writing', 'h' => 'Pattern writing and cutting', 'of' => ['strokes'], 'except' => ['printable-mazes'],
            'note' => 'For children who joined in LKG without a Nursery year, or whose letters are still shaky: go back to lines, curves and zigzags for a week.'],
        ['id' => 'lkg-activity-sheets', 'h' => 'LKG activity sheets', 'of' => ['puzzles', 'shapes', 'reading', 'strokes'],
            'note' => 'Colouring, colour by number, easy mazes and letter bingo for activity periods and holidays.'],
        ['id' => 'lkg-charts', 'h' => 'Charts, labels and certificates', 'of' => ['charts', 'named'],
            'note' => 'A daily routine chart, name tags, and certificates for annual day or a good week.'],
    ],
    'guide' => [
        ['LKG, Junior KG, KG 1: the same class', [
            'Lower Kindergarten is also called Junior KG or KG 1, and under the National Education Policy some schools now use the name Balvatika for the pre-primary years. Children are usually four when the session begins, though the cut-off date differs from state to state.',
            'What is taught is broadly similar everywhere: all capital and small letters, numbers to 20 or 50, and in many schools the Hindi swar and vyanjan. The sheets below are grouped under those subjects.',
        ]],
        ['How to use these sheets for LKG homework and revision', [
            'For daily practice, one sheet a subject is the most a four-year-old should be given. For revision before an assessment, print the letter-wise or number-wise sheets only for the letters and numbers the child gets wrong.',
            'Teachers preparing a holiday packet can save each sheet as a PDF from the print window and send the files together. The pages are plain black and white so that photocopies stay clear.',
        ]],
    ],
    'faq' => [
        ['Are the LKG worksheets free to download?', 'They are free to use. Each sheet is made in your browser: press Print to print it, or choose "Save as PDF" in the print window to keep a PDF; we ask for your e-mail address the first time you print.'],
        ['Which subjects do the LKG worksheets cover?', 'English, Maths and Hindi, plus Bengali, pattern writing and activity sheets. Each subject has its own section on this page, and a section appears only when it has sheets in it.'],
        ['Do you have EVS worksheets for LKG?', 'Not yet. EVS sheets depend on pictures of plants, animals and helpers, and we have not made a set we are satisfied with. This page will list them when they exist.'],
        ['Are there LKG worksheets in Tamil or other languages?', 'At present the language sheets are in English, Hindi and Bengali only.'],
        ['Is this for the CBSE syllabus?', 'CBSE and other boards do not fix a syllabus for LKG; each school sets its own. These sheets cover the letters, numbers and Hindi varnamala that most LKG classes teach, whichever board the school follows.'],
        ['Can I get a single letter or number only?', 'Yes. Use the letter-wise and number-wise links under the English and Maths sections; each opens a sheet for that one letter or number.'],
    ],
    'print' => 'On each sheet pick A4, then print in black and white, or save it as a PDF to share on the class group.',
];
