<?php

// Daycare incident report form (/daycare-incident-report-form/): this page's own words and controls (builder
// "incident" in learn-forms.js). Describes the form only: no legal, medical or licensing statement, and no advice on
// what must be reported. No sentence here is used on another page (D432). D488.

return [
    'short' => 'Incident report form',
    'blurb' => 'One page to write down a fall, a bite or an illness: what happened, what was done, who was told.',
    'ages' => 'adults',
    'country' => 'us',
    'thumb' => 'incident',
    'title' => 'Daycare Incident Report Form: Free Printable Template',
    'description' => 'Free printable incident report form for daycare and preschool: what happened, what staff did, when the parent was told, signature lines. One page.',
    'h1' => 'Daycare Incident Report Form',
    'h1More' => 'A One-Page Accident and Incident Report to Print',
    'lead' => 'A plain form for writing down what happened to a child while the details are fresh: a fall, a bump, a bite, a sudden illness. Change the tick boxes to your own wording, print a few copies and keep them within reach.',
    'sections' => [
        ['The form', [
            ['t' => 'text', 'k' => 'org', 'label' => 'Center or program name', 'max' => 50],
            ['t' => 'text', 'k' => 'room', 'label' => 'Room or class', 'max' => 30],
        ]],
        ['Tick boxes', [
            ['t' => 'area', 'k' => 'kinds', 'label' => 'Types of incident', 'rows' => 6, 'value' => "Fall\nBump or bruise\nCut or scrape\nBite\nIllness\nBehaviour", 'hint' => 'One per line, up to 10. "Other" is always added.'],
            ['t' => 'area', 'k' => 'care', 'label' => 'What staff did', 'rows' => 5, 'value' => "Comforted\nCleaned with soap and water\nIce or cold pack\nBandage\nRest", 'hint' => 'One per line, up to 10. "Other" is always added.'],
        ]],
    ],
    'insideTitle' => 'What is on the form',
    'insideLead' => 'One page, black and white, in the order the facts are usually written down.',
    'inside' => [
        ['At the top', 'The center, the child\'s name and age, the room, and the date, time and place of the incident.'],
        ['What happened', 'Tick boxes for the type of incident, then ruled lines for a description and for what was seen on the child.'],
        ['What was done', 'Tick boxes for the care given, and a box for who told the parent, when and how.'],
        ['Signatures', 'Lines for the staff member, a witness, and the parent or guardian with the date.'],
    ],
    'steps' => [
        'Type the center and room if you want them printed, and change the tick boxes to the words your program uses.',
        'Print several copies and keep them on a clipboard in each room.',
        'Fill one in as soon as the child has been looked after, and have the parent sign it at pickup.',
    ],
    'guideTitle' => 'Writing an incident report',
    'guide' => [
        ['Write what you saw',
            'Describe what happened in plain words and in order: where the child was, what they were doing, what you saw and heard. Leave out guesses about why. A short, exact account is more useful to a parent than a long one.'],
        ['One form for each child',
            'When two children are involved, fill in a separate form for each and do not name the other child on it. Each family then reads only about their own child, and the two accounts can be filed apart.'],
        ['Fill it in the same day',
            'Details fade quickly in a busy room. Writing the time and the place straight away, and the rest before the end of the day, keeps the record close to what happened and saves a hard conversation at pickup.'],
        ['Rules differ by place',
            'Which incidents must be recorded or reported, who must be told and how long the form is kept depend on where you are and on your program\'s own policy. Treat this as a general layout and check it against your own requirements.'],
    ],
    'faq' => [
        ['Is this an accident report or an incident report?',
            'It serves as both. The tick boxes cover injuries such as falls, bumps and bites as well as illness and behaviour, and you can change them to your own list.'],
        ['Can I change the tick boxes?',
            'Yes. Each list is a text box with one item per line. What you type stays in your browser and is not sent anywhere.'],
        ['Can I type the child\'s details before printing?',
            'No. The child\'s name and the account of what happened are left as lines to write by hand, so nothing about a child is typed into the page.'],
        ['Does the form meet my state\'s licensing rules?',
            'We cannot say. Requirements differ from place to place, and this page makes no claim about any of them. Compare the form with what your licensing body or your program asks for.'],
        ['Can a school or an after-school club use it?',
            'Yes. Type your own name at the top; nothing else on the form is specific to daycare.'],
    ],
    'related' => ['daycare-daily-report-template', 'daycare-sign-in-sheet', 'attendance-sheet-printable', 'preschool-lesson-plan-template', 'parent-teacher-meeting-form', 'weekly-newsletter-template-for-teachers'],
];
