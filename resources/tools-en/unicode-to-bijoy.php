<?php

// D455: the English page of /unicode-to-bijoy/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'unicodeToBijoy',
    'title' => 'Unicode to Bijoy Converter: SutonnyMJ, Free, Online',
    'description' => 'Convert Unicode Bengali (Avro, phone, Facebook) to Bijoy SutonnyMJ for presses and Illustrator. Paste text or give a whole Word file. Free.',
    'h1' => 'Unicode to Bijoy Converter',
    'lead' => 'Turn Unicode Bengali (from Avro, a phone or Facebook) into Bijoy (SutonnyMJ), for presses, Illustrator and old files. Whole Word files too.',
    'steps' => [
        ['To convert text', [
            'Copy Bengali written with Avro, on a phone or on Facebook and paste it into the first box.',
            'The Bijoy text appears at once in the result box (it looks like English letters, for example Avwg).',
            'Press “কপি করুন” (Copy) and paste it into Word, Illustrator or wherever you like.',
            'Select the pasted text and set the font to SutonnyMJ (or a Bijoy font whose name ends in MJ): then it shows as Bengali.',
        ]],
        ['A whole Word file', [
            'Press “ফাইল বেছে নিন” (Choose file) and give a .docx file.',
            'The Bengali text is converted to Bijoy and its font becomes SutonnyMJ; pictures, tables and formatting stay as they were.',
            'Press “রূপান্তর করা ফাইল নামান” (Download converted file) to keep the file.',
        ]],
    ],
    'faq' => [
        ['Why would anyone need Unicode to Bijoy?', 'Many presses, designers and offices still work in a Bijoy font (SutonnyMJ). In some old design software the conjuncts of Unicode Bengali break; converted to Bijoy, they show correctly.'],
        ['Why does the converted text look like English?', 'Bijoy puts Bengali shapes in the place of English letters. After pasting, select the text and set the font to SutonnyMJ (or another MJ font); it will show as Bengali.'],
        ['Can Bengali typed in Avro be turned into Bijoy?', 'Yes. Bengali typed with Avro, Google Input or a phone keyboard is in fact Unicode. Paste that here.'],
        ['Will the formatting of a Word file stay?', 'Yes. Only the Bengali text is converted to Bijoy and its font becomes SutonnyMJ; pictures, tables, colours and paragraphs stay as they were.'],
        ['Does my text reach you?', 'No. The whole conversion happens in the browser of your phone or computer; nothing is sent to us.'],
        ['Can I go back from Bijoy to Unicode?', 'Yes: choose “বিজয় → ইউনিকোড” (Bijoy → Unicode) at the top, or go to the Bijoy to Unicode converter page.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
