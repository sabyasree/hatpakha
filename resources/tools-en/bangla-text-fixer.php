<?php

// D455: the English page of /bangla-text-fixer/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'fixer',
    'title' => 'Fix Broken Bengali Text Copied from a PDF: Free Tool',
    'description' => 'Bengali copied from a PDF with vowel signs in the wrong place, gaps inside words and broken lines? Paste it and fix it in one go. Free, in your browser.',
    'h1' => 'Fix Broken Bengali Text Copied from a PDF',
    'lead' => 'Bengali copied from a PDF often has the ি and ে signs in the wrong place, gaps between letters and broken lines. Paste it here and fix it in one go.',
    'steps' => [
        [null, [
            'Paste the Bengali text you copied from a PDF, an e-book or an old website into the first box.',
            'The corrected text appears at once, with a count of what was fixed. If you do not want one of the fixes, remove its tick.',
            'Press “কপি করুন” (Copy) and paste it wherever you like, or download it as a text file with “টেক্সট ফাইল নামান” (Download text file).',
        ]],
    ],
    'faq' => [
        ['Why does Bengali break when copied from a PDF?', 'Many PDFs keep the letters in the order they are seen, not the order they are written. So when you copy, the ি, ে and ৈ signs come before the letter (কি → িক), the ো sign breaks into two pieces, gaps get in between letters, and every line becomes separate.'],
        ['What does this tool fix?', 'It puts ি, ে and ৈ signs that sit in the wrong place after their letter; joins broken ো and ৌ signs; removes the extra space before a vowel sign or a hasanta; takes out invisible marks and extra spaces; removes the space before a dari and turns | into ।; and, if you wish, joins the broken lines inside a paragraph.'],
        ['Is every mistake fixed?', 'No. When a PDF keeps its own codes in place of the letters, copying its text does not give the real letters at all; the tool then tells you how many letters it could not recognise. The order of reph (র্) and of some conjuncts also cannot be fixed in every PDF. So read the corrected text once.'],
        ['What if the text looks like English letters (Avwg)?', 'Then it is Bijoy (ANSI) text, not broken Unicode. Put it in the Bijoy to Unicode converter.'],
        ['Does my text go anywhere?', 'No. All the fixing happens in your browser.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
