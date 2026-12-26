<?php

// /tracing-worksheets/ : every tracing set in one place (App\Support\KidsHub). Its own words only (D432).
return [
    'title' => 'Tracing Worksheets: Free Printable Letters, Numbers, Lines',
    'description' => 'Free printable tracing worksheets: pre-writing lines, alphabet A to Z, numbers 1 to 20, name tracing, and Hindi and Bengali letters.',
    'h1' => 'Free Tracing Worksheets',
    'h1More' => 'Printable lines, letters, numbers and names to trace',
    'lead' => 'Every tracing sheet on the site, from the first straight line to a child\'s full name, and on to Hindi and Bengali letters.',
    'paper' => 'Letter',
    'groups' => [
        ['id' => 'line-tracing', 'h' => 'Line tracing and cutting', 'of' => ['strokes'],
            'note' => 'Trace these before letters: straight, slanted, curved, zigzag and looped lines. The cutting sheet uses the same lines with scissors.'],
        ['id' => 'alphabet-tracing', 'h' => 'Alphabet and name tracing', 'of' => ['letters'], 'chips' => 'letter', 'chipsLabel' => 'Trace one letter',
            'note' => 'The whole alphabet, a single letter with words that start with it, or any name you type.'],
        ['id' => 'number-tracing', 'h' => 'Number tracing', 'of' => ['numbers'], 'chips' => 'number', 'chipsLabel' => 'Trace one number',
            'note' => 'Numerals 1 to 20 with counting dots and the number word, and a fuller page for each number from 1 to 10.'],
        ['id' => 'hindi-bengali-tracing', 'h' => 'Hindi and Bengali tracing', 'of' => ['scripts'],
            'note' => 'Devanagari swar and vyanjan, and Bengali vowels, consonants and numbers, in the same dotted style.'],
    ],
    'guide' => [
        ['How tracing sheets are laid out', [
            'Each letter or numeral is printed in dots or a pale outline on handwriting lines: a top line, a dashed middle line and a base line. The child writes over the dots and, where a sheet leaves blank lines, tries the shape alone.',
            'Where a sheet lets you choose, print fewer, larger letters for a beginner and more, smaller ones for a child who is nearly writing unaided.',
        ]],
        ['Good tracing habits', [
            'Watch where each stroke starts. Most letters begin at the top, and a child who traces from the bottom will have to unlearn it later; tracing the shape with a finger first helps.',
            'Tracing is a bridge, not the goal. When the dotted version looks easy, fold the sheet so only the blank lines show and ask for the letter from memory.',
        ]],
    ],
    'faq' => [
        ['Are the tracing worksheets free to print?', 'Yes. All of them print free, as many copies as you want; we ask for your e-mail address the first time you print.'],
        ['Can I make a tracing worksheet for any word or name?', 'Yes, with the name tracing worksheet: type a name or a short word and it is set in dotted letters on handwriting lines. What you type is not sent to us.'],
        ['What is the difference between the alphabet set and the single-letter pages?', 'The alphabet set prints many letters, a letter to a page or all on a few pages. A single-letter page gives one letter more room, with capital, small letter and words that start with it.'],
        ['Which comes first, lines or letters?', 'Lines. Standing, sleeping, slanted and curved lines are the parts every letter is made of, so a week or two on the line sheets makes the alphabet easier.'],
        ['Can the sheets be reused?', 'Slip a printed sheet into a clear plastic pocket and trace with a dry-erase marker; wipe it and use it again.'],
        ['Do the Hindi and Bengali sheets need a special font on my computer?', 'They are drawn with fonts the page brings with it or that phones and computers already have. If a letter looks wrong on screen, try another browser before printing.'],
    ],
    'print' => 'Choose Letter or A4 on a sheet\'s page and press Print; "Save as PDF" in the print window keeps a copy.',
];
