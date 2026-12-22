<?php

// Hindi varnamala worksheets (/hindi-varnamala-worksheets/): this page's own words, in English for parents and teachers
// in India and abroad. The letters themselves are in resources/trace/hindi.php (with their source). Every statement
// describes what the page does (resources/js/tools/trace-page.js, trace.js). No sentence is used on another page (D432).

return [
    'title' => 'Hindi Worksheets for Nursery, LKG, UKG: Varnamala & Matra',
    'description' => 'Free Hindi worksheets for Nursery, LKG and UKG: varnamala tracing for swar (अ to अः) and vyanjan (क to ज्ञ), matra practice and barakhadi to print.',
    'h1' => 'Hindi Varnamala Worksheets',
    'h1More' => 'Hindi Worksheets for Nursery, LKG and UKG: Swar, Vyanjan, Matra and Barakhadi',
    'lead' => 'Hindi worksheets for Nursery, LKG, UKG and Class 1: the swar from अ to अः and the vyanjan from क to ज्ञ in dotted letters to trace, each with a word that starts with it, then matra practice and barakhadi rows.',
    'teaches' => 'Writing the Hindi varnamala in Devanagari: swar, vyanjan, matra and barakhadi',
    'steps' => [[null, [
        'Choose the set: Swar, Vyanjan, Matra or Barakhadi. Tap a letter to leave it out or put it back.',
        'Choose one letter to a page (a large model, lines to trace, lines to write alone) or several letters to a page. Barakhadi always prints as rows.',
        'Pick dotted outline letters or light gray letters to write over, and the guide lines: the top line the letters hang from, with a dashed line for their feet.',
        'Choose A4 or Letter and press Print. To keep a PDF, choose "Save as PDF" in the print window.',
    ]]],
    'guideTitle' => 'Teaching the Hindi varnamala with these sheets',
    'guide' => [
        ['Swar and vyanjan: what is in each set',
            'The Swar set has the eleven vowels अ आ इ ई उ ऊ ऋ ए ऐ ओ औ, followed by अं and अः, which school charts print in the same row. The Vyanjan set has the 33 consonants in their usual order, from क ख ग घ ङ to श ष स ह, then the four joined letters क्ष, त्र, ज्ञ and श्र, and last ड़ and ढ़. Each one-letter sheet shows how the letter is read in English letters and a familiar word: अ से अनार, क से कबूतर.'],
        ['Every letter hangs from the top line',
            'In Devanagari the line on top of a letter, the shirorekha, is written last, but it decides where the letter sits: the body hangs below it. So the guide on these sheets is a solid top line with a dashed line where the letter ends. Signs such as ि, ी, े and ै rise above the top line and ु, ू and ृ sit under the letter; the rows leave room for both. Teach the body of the letter first and the top line as the final stroke.'],
        ['Matra after the letters, barakhadi after matra',
            'A matra is the short form a vowel takes when it joins a consonant: आ becomes ा, इ becomes ि. The Matra set shows each sign on क (का, कि, की, कु, कू and so on) with a short word that uses it, such as नाम, दिन and फूल. Barakhadi then runs one consonant through all twelve forms in a row: क का कि की कु कू के कै को कौ कं कः. Reading a row aloud before tracing it is half the lesson.'],
    ],
    'matra' => ['Hindi matra worksheets', 'The Matra set has twelve sheets or rows, one for each sign on क: आ की मात्रा (का), इ की मात्रा (कि), ई की मात्रा (की), उ (कु), ऊ (कू), ऋ (कृ), ए (के), ऐ (कै), ओ (को), औ (कौ), then अनुस्वार (कं) and विसर्ग (कः). A one-sign sheet names the matra, shows it large, gives rows to trace and adds a word to trace that uses the sign.', 'Open the Matra set', 'Open the Barakhadi set'],
    'faq' => [
        ['Which class are these Hindi worksheets for?',
            'Swar and vyanjan tracing suits Nursery, LKG and UKG, where children first write the varnamala. Matra and barakhadi are usually taught in UKG and Class 1. The same sheets work for older children and adults learning Devanagari as a second script.'],
        ['How many letters are in the Hindi varnamala on these sheets?',
            'The sheets cover 11 swar, the two signs अं and अः, 33 vyanjan, the four joined letters क्ष त्र ज्ञ श्र, and ड़ and ढ़: 52 in all. Textbooks count them differently, depending on whether the joined letters and ड़ ढ़ are included, so your school\'s chart may say 44, 48 or 52.'],
        ['Why do ङ, ञ and ण have no word on their sheets?',
            'No everyday Hindi word begins with ङ, ञ or ण, nor with ड़ or ढ़; they appear inside words, as in बाण and पेड़. School charts leave them without a picture for the same reason. Their sheets have the letter to trace and no word line.'],
        ['What is the difference between matra and barakhadi?',
            'Matra practice takes one vowel sign at a time and fixes its shape and place: before the letter for ि, after it for ा and ी, below for ु and ू, above for े and ै. Barakhadi takes one consonant and writes it with every sign in turn. Children usually do matra first, then barakhadi for क, ख, ग and onward.'],
        ['Which font are the Hindi letters printed in?',
            'In the Devanagari font of your own phone or computer; this page does not download one. The letter shapes are therefore the standard printed ones your device shows everywhere else, and conjuncts such as क्ष and ज्ञ are formed by the device. The exact look differs a little between Android, Windows and Apple devices.'],
        ['Can I download the Hindi worksheets as a PDF?',
            'There is no ready-made file to download; the sheets are made in your browser from the choices above. To get a PDF, press Print and choose "Save as PDF" as the printer. The file is yours to print, photocopy or share with a class.'],
    ],
    'links' => [
        ['/pre-writing-worksheets', 'Standing line, sleeping line and pattern writing', 'The strokes to practice before the first letter.'],
        ['/alphabet-tracing-worksheets', 'English alphabet tracing A to Z', 'Capital and small letters in dots, for the same classes.'],
        ['/number-tracing-worksheets', 'Number tracing 1 to 20', 'Numerals with counting dots and number names.'],
        ['/bengali-alphabet-worksheets', 'Bengali alphabet worksheets', 'Vowels, consonants, numbers and conjuncts in Bengali script.'],
        ['/printable-mazes', 'Printable mazes', 'Pencil control as a game, in three sizes.'],
        ['/color-by-number', 'Color by number', 'Pictures to color square by square.'],
    ],
];
