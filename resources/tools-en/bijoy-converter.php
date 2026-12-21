<?php

// D455: the English page of /bijoy-converter/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'bijoy',
    'title' => 'Bijoy to Unicode Converter: Free, Online, Word Files Too',
    'description' => 'Convert Bijoy (SutonnyMJ) Bengali text to Unicode and Unicode back to Bijoy. Paste text or give a whole Word file; the formatting stays. Free.',
    'h1' => 'Bijoy to Unicode Converter',
    'lead' => 'Turn old Bijoy (SutonnyMJ) Bengali text into Unicode, or Unicode into Bijoy. Paste the text or give a whole Word file; everything happens in your browser.',
    'steps' => [
        ['Bijoy to Unicode', [
            'Choose “বিজয় → ইউনিকোড” (Bijoy → Unicode) at the top.',
            'Paste the Bijoy text (for example: Avwg evsjvq Mvb MvB) into the first box. It becomes Unicode at once and appears in the result box.',
            'Press “কপি করুন” (Copy) and paste it into Facebook, e-mail, a website or wherever you like. You can also download it as a Word or text file.',
        ]],
        ['Unicode to Bijoy', [
            'Choose “ইউনিকোড → বিজয়” (Unicode → Bijoy).',
            'Paste ordinary Bengali text. The text in the result box, which looks like English letters, is the Bijoy text.',
            'Copy it and paste it into Word, Illustrator or other software, then select the whole text and set the font to SutonnyMJ. If you press “Word ফাইল নামান” (Download Word file), the font is already set.',
        ]],
        ['A whole Word file', [
            'Choose the direction, then press “ফাইল বেছে নিন” (Choose file) or drag the file and drop it on the box (.docx, .txt or .srt).',
            'In a Word file only text in a Bijoy font (SutonnyMJ, or a font whose name ends in MJ) is converted; English text, pictures, tables, colours and formatting stay as they were.',
            'Look over the text shown below, then press “রূপান্তর করা ফাইল নামান” (Download converted file).',
        ]],
    ],
    'faq' => [
        ['What is the difference between Bijoy and Unicode?', 'Bijoy (ANSI) is the old method: a special font such as SutonnyMJ puts Bengali shapes in the place of English letters. Without that font the text looks like gibberish, such as “Avwg evsjvq”. Unicode is the worldwide standard: Bengali shows as Bengali on any phone, computer, Facebook or website.'],
        ['After converting, the text looks broken in Word. What should I do?', 'If it is Bijoy text, select all of it and set the font to SutonnyMJ. If it is Unicode text, choose a Unicode Bengali font such as Nirmala UI or Vrinda (they come with Windows), Kalpurush or SolaimanLipi. In a Word file downloaded from this tool the font is already set.'],
        ['Does my text or file reach you?', 'No. The whole conversion happens in the browser of your phone or computer; the text or file is not sent anywhere and is not kept.'],
        ['Will the pictures, tables and formatting of a Word file stay?', 'Yes. Only the parts written in a Bijoy font change; English text, pictures, tables, bold and italic type and the size of the letters all stay as before. Still, look it over once before printing.'],
        ['Why did nothing change in my file?', 'Perhaps the text is not set in a Bijoy font (for example, Bijoy text left in Times New Roman). Then a button appears, “ফন্ট যা-ই হোক, সব লেখা বদলান” (Convert all text, whatever the font); it treats all the text in the file as Bijoy and converts it.'],
        ['Does it work on a phone?', 'Yes, it runs in the phone’s browser and nothing has to be installed. You can download the Word file and open it in Word or Google Docs.'],
        ['How large a text or file can be converted?', 'There is no limit on text; a very long one may take a few seconds. Files can be up to 20 MB.'],
        ['Do conjunct letters stay correct?', 'Yes: it has been tested with ক্ষ, ন্দ্র, ঞ্জ, ৎ, reph, ya-phala and ra-phala. If your text has a very rarely used conjunct, check it once before printing.'],
        ['Can it convert a PDF?', 'Not directly. You can copy the text from the PDF and paste it into the box; but text copied from many PDFs made in Bijoy comes out jumbled, and then you should give the original Word file.'],
        ['How do I turn Bengali typed in Avro into Bijoy?', 'Bengali typed with Avro, Google Input or a phone keyboard is in fact Unicode. Choose “ইউনিকোড → বিজয়” (Unicode → Bijoy), paste it, and set the result in the SutonnyMJ font. To bring old ANSI text from Bijoy Bayanno into Unicode, choose the other direction.'],
        ['Why would anyone need Unicode to Bijoy?', 'Many presses, designers and offices still work in Bijoy fonts (Illustrator, old PageMaker, print layouts). To give them a file, Unicode text has to be converted to Bijoy.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
