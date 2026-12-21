<?php

// D455: the English page of /bangla-calendar-pdf/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'calendarPdf',
    'title' => 'Bengali Calendar PDF: Print the Whole Bengali Year',
    'description' => 'Print a whole year of the Bengali calendar or save it as a PDF: Bangladesh or West Bengal, Bengali dates beside English dates, with festivals.',
    'h1' => 'Printable Bengali Calendar PDF',
    'lead' => 'Print the Bengali calendar for a whole year, or keep it as a PDF: Bangladesh or West Bengal, with the Bengali date beside the English date, and the festivals.',
    'steps' => [
        [null, [
            'Choose the Bengali year and the calendar (Bangladesh or West Bengal) and press “এই ক্যালেন্ডার দেখুন” (Show this calendar).',
            'Choose how to print: “এক মাস” (One month on each page: large boxes, with the list of festivals) or “ছয় মাস” (Six months on a page: the whole year on two pages).',
            'Choose the paper: A4 or US Letter.',
            'Press “ক্যালেন্ডার ছাপুন” (Print calendar). In the print window choose a printer, or choose “Save as PDF” to keep a PDF.',
        ]],
    ],
    'faq' => [
        ['How do I download a PDF of the Bengali calendar?', 'Press “ক্যালেন্ডার ছাপুন” (Print calendar). In the print window, in the place of the printer, choose “Save as PDF”. It works on a phone too: a PDF can be kept from the share or print menu.'],
        ['Why are the dates different in the Bangladesh and West Bengal calendars?', 'Since 2019 Bangladesh has fixed the lengths of the months by government rule, so Pohela Boishakh is always 14 April. In West Bengal a month begins on the day the sun changes its sign, following the panjika, so in some months it is a day earlier or later.'],
        ['Why are some West Bengal months empty?', 'We show each West Bengal month only after checking it against a published panjika. A month that has not been checked yet is left empty and not filled in by guesswork.'],
        ['Where do the pujas and festivals come from?', 'From Hatpakha’s Bengali calendar: the festival days checked against the panjika, and the fixed days (such as Pohela Boishakh) by their rule.'],
        ['Can the whole year go on one page?', 'If you choose six months on a page, the whole year comes on two pages. If you choose one month on each page it is 12 pages, with large boxes and the list of festivals.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
