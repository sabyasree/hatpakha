<?php

// D455: the English page of /bangla-age-calculator/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'age',
    'title' => 'Age Calculator: Years, Months and Days on Any Date',
    'description' => 'Give a date of birth and see the age in years, months and days, today or on the date in a job notice. Bengali birth date and next birthday too.',
    'h1' => 'Age Calculator',
    'lead' => 'Give the date of birth: the age in years, months and days, on any date (as a job application asks). The Bengali date of birth and the next birthday too.',
    'steps' => [
        [null, [
            'Choose the date of birth.',
            'The box “কোন তারিখে বয়স” (Age on which date) holds today’s date. Give the date on which a job or admission notice asks for your age.',
            'Press “বয়স দেখুন” (Show age): years, months and days, with the total days, the weekday of birth, the Bengali date of birth and the next birthday.',
        ]],
    ],
    'faq' => [
        ['How is the age counted?', 'First the full years, then the full months, then the days left over. Months are counted from the day of birth: for example, from 15 January to 14 March is 1 month 27 days (in a year when February has 28 days). The age goes up by one year on the birthday.'],
        ['On which date should I work out my age for a job application?', 'Give the date written in the notice (a fixed date, for example, or the last day for applying) in the box “কোন তারিখে বয়স” (Age on which date). Check the age limit in the notice itself.'],
        ['How are months counted for someone born on the 31st?', 'In a month that has no 31st, the month is complete on the last day of that month: from 31 January to 29 February 2000 is one month.'],
        ['What if the birthday is 29 February?', 'In a year without a 29 February, the age is taken to go up by one year on 28 February. The next birthday is shown the same way.'],
        ['In which calendar is the Bengali date of birth given?', 'In the Bangladesh (Bangla Academy) calendar, for dates of birth on or after 14 April 1988; and in the West Bengal calendar, in the months that have been checked against the panjika.'],
        ['Is my date of birth stored anywhere?', 'No. The date goes into the address of the page for the calculation; we keep it in no list and do not ask for a name.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
