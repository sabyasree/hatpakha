<?php

// D393: the printable calendar's steps and questions (the questions are the page's FAQPage data, word for word).
// Holiday facts: 5 U.S.C. 6103 (the eleven federal holidays; Saturday → Friday, Sunday → Monday for federal employees).
return [
    'steps' => [
        [null, [
            'Choose what to print: the whole year on one page, a page for every month, or both.',
            'Pick the day your week starts on (Sunday, as on most US calendars, or Monday) and which days to mark: federal holidays, popular days such as Easter and Mother\'s Day as well, or a blank calendar.',
            'Choose US Letter or A4 paper, then press "Print or save as PDF". In the print window, pick your printer, or "Save as PDF" to keep a file.',
        ]],
    ],
    'faq' => [
        ['How do I print a calendar for free?', 'Choose the layout, week start and paper on this page, then press "Print or save as PDF". Your browser opens its print window: print it, or choose "Save as PDF" to keep it. There is nothing to sign up for or download first.'],
        ['Can I save the calendar as a PDF?', 'Yes. Press "Print or save as PDF", then in the print window choose "Save as PDF" (or "Microsoft Print to PDF" on Windows) as the printer. On an iPhone or iPad, use Share, then Print, then share the preview as a PDF.'],
        ['Which holidays are marked on the calendar?', 'The eleven US federal holidays: New Year\'s Day, Martin Luther King Jr. Day, Presidents\' Day (officially Washington\'s Birthday), Memorial Day, Juneteenth, Independence Day, Labor Day, Columbus Day, Veterans Day, Thanksgiving and Christmas. You can add popular days such as Valentine\'s Day, Easter, Mother\'s Day, Father\'s Day and Halloween, or print a blank calendar.'],
        ['What does "observed" mean on the calendar?', 'When a federal holiday falls on a Saturday, federal employees get the Friday before off; when it falls on a Sunday, they get the Monday after. That day off is the "observed" holiday. Many banks, schools and private employers follow the same days, but not all, so check with yours.'],
        ['Can I print a calendar that starts on Monday?', 'Yes. Choose "Monday" under "Week starts on" before printing. The calendar on the screen changes too, so you can see it first.'],
        ['What paper size does the calendar print on?', 'US Letter (8.5 x 11 inches) is the default. Choose A4 if you are outside the US. The year prints on one portrait page; each month prints on its own landscape page with room to write in every day.'],
        ['Can I write on the monthly calendar?', 'Yes. Each month prints on its own page with large boxes for every day, so there is room for appointments, birthdays and school events.'],
    ],
];
