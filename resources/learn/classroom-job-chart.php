<?php

// Classroom job chart (/classroom-job-chart/): this page's own words and controls (builder "jobChart" in learn-forms.js).
// No sentence here is used on another page (D432).

return [
    'short' => 'Classroom job chart',
    'blurb' => 'Your jobs in large type with a helper column, or a column for each day, and name cards.',
    'ages' => 'adults',
    'country' => 'both',
    'thumb' => 'jobs',
    'title' => 'Classroom Job Chart: Free Printable, Editable Jobs',
    'description' => 'Free printable classroom job chart with jobs you can edit: one helper box or a box for each weekday, plus name cards to cut out.',
    'h1' => 'Classroom Job Chart',
    'h1More' => 'Editable Jobs, Helpers and Name Cards',
    'lead' => 'Type the jobs your classroom really has, print the chart in large type, and move the children\'s name cards along it each week.',
    'sections' => [
        ['The chart', [
            ['t' => 'area', 'k' => 'jobs', 'label' => 'Jobs', 'rows' => 8, 'value' => "Line leader\nDoor holder\nCalendar helper\nWeather watcher\nSnack helper\nTable wiper\nPlant waterer\nLibrarian\nLights helper\nCaboose", 'hint' => 'One job per line, up to 14.'],
            ['t' => 'seg', 'k' => 'style', 'label' => 'Beside each job', 'value' => 'list', 'options' => ['list' => 'One helper', 'week' => 'Mon to Fri'], 'hint' => 'One helper: a wide box for a name card. Mon to Fri: a box for each day.'],
            ['t' => 'text', 'k' => 'title', 'label' => 'Title', 'max' => 34, 'placeholder' => 'Classroom Jobs'],
            ['t' => 'text', 'k' => 'org', 'label' => 'School name', 'max' => 50],
            ['t' => 'text', 'k' => 'room', 'label' => 'Class', 'max' => 30],
        ]],
        ['Name cards', [
            ['t' => 'area', 'k' => 'names', 'label' => 'Children\'s names', 'rows' => 6, 'spell' => false, 'placeholder' => 'One name per line', 'hint' => 'Optional. Each name becomes a card to cut out, 30 to a page.'],
        ]],
    ],
    'insideTitle' => 'What the chart prints',
    'insideLead' => 'The chart is one upright page; the name cards, if you type names, follow on their own pages.',
    'inside' => [
        ['One helper', 'Two columns: the job, and a wide empty box beside it. With ten jobs each row is about 2 centimeters tall, large enough to read from across a room.'],
        ['Mon to Fri', 'The job and five day boxes, for classes that change helpers daily or want to tick off a job when it is done.'],
        ['Name cards', 'Every name in bold in a grid of three across and ten down, with dashed lines to cut along. A card is about 6 by 2.4 centimeters and fits the helper box.'],
    ],
    'steps' => [
        'Replace the job list with your own, one job per line.',
        'Choose a single helper box or a box for each weekday.',
        'Type the children\'s names if you want cards, then print and cut.',
    ],
    'guideTitle' => 'Making classroom jobs work',
    'guide' => [
        ['Choose real jobs',
            'A job should be something the room needs done: watering the plant, wiping the tables, holding the door. Children can tell when a job is invented to fill the chart. Ten real jobs with a fair rotation beat twenty-five jobs made up so everyone has one every week.'],
        ['Rotate on a fixed day',
            'Change the helpers on the same day each week, and move every name card down one row, with the last card going to the top. The children learn the rule quickly, and nobody has to argue about whose turn it is.'],
        ['Teach each job once',
            'Show what "table wiper" means the first time: which cloth, which tables, where the cloth goes afterwards. Two minutes of showing in the first week saves reminders for the rest of the term.'],
        ['For younger and older classes',
            'In preschool and kindergarten, four or five simple jobs are plenty, and a child may need the name card read aloud. In elementary and primary classes the list can grow to include a homework collector, a board cleaner or a class monitor; just type the titles your school uses.'],
    ],
    'faq' => [
        ['Can I edit the jobs on the chart?',
            'Yes. The job list is a text box: change, add or remove lines and the chart is redrawn. Up to fourteen jobs fit a page.'],
        ['What jobs are on the chart to begin with?',
            'Line leader, door holder, calendar helper, weather watcher, snack helper, table wiper, plant waterer, librarian, lights helper and caboose. They are only a starting list.'],
        ['How do the name cards work?',
            'Type the children\'s names, one per line. Each is printed on a small card. Cut them out and attach one beside each job with putty, tape or a clothespin.'],
        ['Can I print the chart without names?',
            'Yes. Leave the names box empty and only the chart prints. You can write the helpers in by hand or with a dry-erase marker over a laminated chart.'],
        ['Does the chart have pictures?',
            'No. It is a text chart in large, clear type. Young children can add a small drawing of their own beside each job.'],
    ],
    'related' => ['visual-schedule-cards', 'circle-time-calendar-printable', 'preschool-lesson-plan-template', 'attendance-sheet-printable', 'weekly-newsletter-template-for-teachers', 'daycare-sign-in-sheet'],
];
