<?php

// Visual schedule cards (/visual-schedule-cards/): this page's own words and controls (builder "scheduleCards" in
// learn-forms.js). Text-first cards: large words, no pictures. No medical or therapeutic claim. No sentence here is
// used on another page (D432).

return [
    'short' => 'Visual schedule cards',
    'blurb' => 'Large-word cards for the parts of the day, to cut out and put in order, with a First / Then board.',
    'ages' => '3-7',
    'country' => 'both',
    'thumb' => 'cards',
    'title' => 'Visual Schedule Cards: Free Printable, Editable Words',
    'description' => 'Free printable visual schedule cards for preschool, daycare and home: your own words in large type, 6, 8 or 12 to a page, and a First / Then board.',
    'h1' => 'Visual Schedule Cards',
    'h1More' => 'Daily Routine Cards With Your Own Words',
    'lead' => 'One card for each part of the day, in type large enough to read from the carpet. Change the words to your own routine, print, cut along the dashes and put the cards in order.',
    'sections' => [
        ['The cards', [
            ['t' => 'area', 'k' => 'words', 'label' => 'Words on the cards', 'rows' => 8, 'value' => "Arrival\nCircle time\nSnack\nCenters\nOutdoor play\nWash hands\nLunch\nRest time\nStory\nArt\nMusic\nClean up\nBathroom\nHome time", 'hint' => 'One card per line, up to 36.'],
            ['t' => 'seg', 'k' => 'per', 'label' => 'Cards on a page', 'value' => '8', 'options' => ['6' => '6 large', '8' => '8', '12' => '12 small']],
            ['t' => 'switch', 'k' => 'time', 'label' => 'A line for the time', 'value' => true, 'hint' => 'A short "Time" line at the foot of each card.'],
            ['t' => 'switch', 'k' => 'numbers', 'label' => 'Number the cards', 'value' => false, 'hint' => 'A small number in the corner, in the order of your list.'],
            ['t' => 'switch', 'k' => 'firstThen', 'label' => 'Add a First / Then board', 'value' => false, 'hint' => 'One more page with two large boxes.'],
        ]],
    ],
    'insideTitle' => 'What you get',
    'insideLead' => 'The cards are words only, in bold black type on white, sized to fill the card.',
    'inside' => [
        ['The cards', 'Six to a page gives cards of about 9.5 by 8 centimeters; eight gives 9.5 by 6; twelve gives 6.4 by 6. A short word such as "Art" prints very large, a longer one such as "Outdoor play" on two lines.'],
        ['Time line', 'A thin line at the bottom of each card to write the clock time, or to leave empty.'],
        ['First / Then board', 'A page with two big boxes headed "First" and "Then". Place two cards on it to show what happens now and what comes next.'],
    ],
    'steps' => [
        'Edit the list so that it names the parts of your own day, in order.',
        'Choose the card size and whether to print a time line and numbers.',
        'Print on thick paper if you have it, cut along the dashed lines and laminate if the cards will be handled daily.',
    ],
    'guideTitle' => 'Using a visual schedule',
    'guide' => [
        ['Show the day in order',
            'Put the cards in a column or a row where the children can see them, top to bottom or left to right, in the order of the day. Point to the card at each change: "Snack is finished. Next is outdoor play." Knowing what comes next makes changes easier for many young children.'],
        ['Take a card away when it is done',
            'Turning a finished card over, or moving it to a "done" pocket, shows the day getting shorter. Children often like to do this themselves, and it gives a restless child a small job at every change of activity.'],
        ['First, then',
            'The First / Then board shows only two steps: the thing to do now and the thing that follows. It is useful when a whole day of cards is too much to take in, or when a less liked activity comes before a favorite one.'],
        ['Words, pictures, or both',
            'These cards carry words, which suits children who are beginning to read and keeps the print sharp. For children who do not read yet, draw a simple picture on each card or glue on a photo of your own room: the real sink, the real carpet. A photo of the actual place is often understood fastest.'],
    ],
    'faq' => [
        ['Can I change the words on the schedule cards?',
            'Yes. The words are a list you edit, one card per line, up to 36 cards. Use your own names for the parts of your day.'],
        ['Do the cards have pictures?',
            'No. They are text cards in large type. You can draw on them or add your own photos after printing.'],
        ['What size are the cards?',
            'It depends on how many you put on a page: six large cards, eight medium or twelve small. The words are scaled to fill whichever size you choose.'],
        ['Can I use these cards at home?',
            'Yes. Replace the list with a morning or bedtime routine, such as get dressed, breakfast, brush teeth, shoes on, and print a small set for the fridge.'],
        ['What is a First / Then board?',
            'It is a page with two boxes labeled First and Then. Two cards placed on it show a child what is happening now and what will happen next.'],
    ],
    'related' => ['classroom-job-chart', 'circle-time-calendar-printable', 'daycare-daily-report-template', 'preschool-lesson-plan-template', 'telling-time-worksheets', 'shapes-worksheets'],
];
