<?php

// Daycare daily report (/daycare-daily-report-template/): this page's own words and controls (builder "dailyReport" in
// resources/js/tools/learn-forms.js). Describes the form only: no legal, licensing or medical statement (local rules
// differ). No sentence here is used on another page (D432).

return [
    'short' => 'Daycare daily report',
    'blurb' => 'Infant, toddler and preschool daily sheets: meals, naps, diapers, mood, notes to parents.',
    'ages' => 'adults',
    'country' => 'us',
    'thumb' => 'report',
    'title' => 'Daycare Daily Report Template: Free Printable Sheets',
    'description' => 'Free printable daycare daily report for infants, toddlers and preschoolers: meals, naps, diapers or potty, mood, activities and notes to parents.',
    'h1' => 'Daycare Daily Report Template',
    'h1More' => 'Infant, Toddler and Preschool Daily Sheets',
    'lead' => 'A one-page daily sheet to send home with each child. Switch between the infant, toddler and preschool versions, put your center\'s name on top, change the lists to match your day, and print.',
    'sections' => [
        ['The report', [
            ['t' => 'seg', 'k' => 'age', 'label' => 'Age group', 'value' => 'infant', 'options' => ['infant' => 'Infant', 'toddler' => 'Toddler', 'preschool' => 'Preschool']],
            ['t' => 'text', 'k' => 'org', 'label' => 'Center or program name', 'max' => 50, 'hint' => 'Printed at the top right. Leave empty for a line to write on.'],
        ]],
        ['Lists you can change', [
            ['t' => 'area', 'k' => 'meals', 'label' => 'Meals', 'rows' => 4, 'value' => "Breakfast\nMorning snack\nLunch\nAfternoon snack", 'hint' => 'One meal per line, up to 6. Used on the toddler and preschool sheets.', 'when' => 'age=toddler|preschool'],
            ['t' => 'area', 'k' => 'activities', 'label' => 'Activities to tick', 'rows' => 6, 'value' => "Story time\nMusic\nOutdoor play\nArt\nBlocks\nSensory play", 'hint' => 'One per line, up to 10. Clear the box to get blank lines instead.'],
            ['t' => 'area', 'k' => 'moods', 'label' => 'Moods', 'rows' => 4, 'value' => "Happy\nCalm\nFussy\nSleepy", 'hint' => 'Up to 6 words; "Other" is always added.'],
            ['t' => 'area', 'k' => 'items', 'label' => 'Please bring', 'rows' => 5, 'value' => "Diapers\nWipes\nExtra clothes\nMilk or formula\nSunscreen", 'hint' => 'Things a parent may be asked to send. Clear the box to leave this part off.'],
        ]],
    ],
    'insideTitle' => 'What is on each daily sheet',
    'insideLead' => 'All three versions share the child\'s name and date at the top and the mood, notes and "please bring" parts at the bottom. The middle changes with the age group.',
    'inside' => [
        ['Infant', 'Bottles and food: five rows for time, what, and how much. Naps: three rows for fell asleep and woke up. Diapers: ten rows with boxes for wet, BM and dry, and a notes column.'],
        ['Toddler', 'Meals with boxes for all, most, some or none. Two nap rows. A diaper and toilet table with a column for potty tries.'],
        ['Preschool', 'Meals, rest time, a list of the day\'s activities to tick, and three bathroom boxes: on my own, with help, needed a change of clothes.'],
        ['Notes to parent', 'The lines left on the page after the other parts, never fewer than two. On Letter paper the infant sheet has room for about five.'],
    ],
    'steps' => [
        'Choose infant, toddler or preschool, and type the center\'s name if you want it printed.',
        'Edit the lists: one item per line. The preview shows the sheet as you type.',
        'Print one copy and photocopy it, or print as many as there are children in the room.',
    ],
    'guideTitle' => 'Filling in a daily report',
    'guide' => [
        ['Write as it happens',
            'Keep the sheets on a clipboard near the changing table or the lunch table and add a time when something happens. A sheet filled in at pickup from memory is slower to write and less exact than one built up in half a minute at a time.'],
        ['What parents read first',
            'Most parents look at three things: how much the child ate, how long the child slept, and the note. One specific sentence in the notes, such as what made the child laugh, is worth more to them than every box ticked.'],
        ['Make the lists yours',
            'Change the meals to the ones you serve and the activities to the ones on your schedule. Shorter lists leave more room for notes. If your program records things this sheet does not have, add them to the notes or the "please bring" list.'],
        ['Check your own requirements',
            'What a childcare program has to record each day, and how long records are kept, differs from place to place. This sheet is a general template. Your center\'s own policy and your local rules come first, so compare the sheet with them before you adopt it.'],
    ],
    'faq' => [
        ['Is the daycare daily report template free?',
            'Yes. All three versions print free; we ask for your e-mail address the first time you print. You can print one and copy it, or print a stack.'],
        ['Can I edit the daily sheet before printing?',
            'Yes. The center name and the lists of meals, activities, moods and items to bring can all be changed. The fixed parts, such as the diaper table, stay as they are.'],
        ['What is the difference between the infant and toddler sheets?',
            'The infant sheet records bottles and food by time and amount and has a ten-row diaper table. The toddler sheet records meals by how much was eaten and adds a potty column.'],
        ['Does anything I type get saved online?',
            'No. The sheet is drawn in your browser. Your lists are remembered in this browser only, so they are there next time, and they are never sent to our server.'],
        ['Can I print two reports on one page?',
            'Not from this page; each report fills one sheet so there is room to write. Your printer\'s own "2 pages per sheet" setting will shrink two onto one if you need smaller slips.'],
    ],
    'related' => ['daycare-sign-in-sheet', 'attendance-sheet-printable', 'preschool-lesson-plan-template', 'visual-schedule-cards', 'weekly-newsletter-template-for-teachers', 'circle-time-calendar-printable'],
];
