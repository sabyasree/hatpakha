<?php

// D455: the English page of /bangla-date-converter/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'date',
    'title' => 'English to Bengali Date Converter: Bangladesh, West Bengal',
    'description' => 'Convert an English date to the Bengali date, weekday and season in both the Bangladesh and West Bengal calendars (1988 to 2100), and back again.',
    'h1' => 'English to Bengali Date Converter',
    'lead' => 'The Bengali date, weekday and season of an English date (1988 to 2100), in both the Bangladesh and the West Bengal calendar. The other way round too.',
    'steps' => [
        [null, [
            'Choose the English date (if you choose none, today’s date is shown).',
            'Press “বাংলা তারিখ দেখুন” (Show Bengali date). The date in both calendars, Bangladesh and West Bengal, with the weekday and the season, is shown side by side.',
            'To go the other way, give the Bengali year, month and day in the boxes below: you get the English date.',
        ]],
    ],
    'faq' => [
        ['Why are the Bengali dates of Bangladesh and West Bengal different?', 'Bangladesh follows the Bangla Academy’s revised calendar: 1 Boishakh is always 14 April, and the lengths of the months are fixed. In West Bengal a month begins by the sun’s sankranti (as the panjika gives it), so it differs a little every year, and the two dates are a day or two apart.'],
        ['Why is the West Bengal date not shown?', 'We first check each West Bengal month against a published panjika, and then show it. For a month that has not been checked yet, we do not show a date by guesswork.'],
        ['From which year to which year can I look up dates?', 'Bangladesh dates from 14 April 1988 (1 Boishakh 1395) to the year 2100. West Bengal dates in the months that have been checked against the panjika.'],
        ['By which rule are Bangladesh dates before 2019 given?', 'By the Bangla Academy rule adopted in 1987: Boishakh to Bhadro have 31 days, Ashwin to Choitro 30 days, and in an English leap year Falgun has 31 days. So in those years 21 February was 9 Falgun and 16 December was 2 Poush. In the year 1426 (2019) the rule changed: Ashwin also has 31 days, and Falgun has 29 days (30 in a leap year).'],
        ['How is the Bengali year counted?', 'A new year begins on 1 Boishakh. From mid-April, subtract 593 from the English year to get the Bengali year; before that, subtract 594. For example, the year 1433 runs from 14 April 2026.'],
        ['Where can I find the tithi and the puja days?', 'On the Bengali calendar pages: each month’s dates, tithis and festivals are there.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
