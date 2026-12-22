<?php

// Class newsletter (/weekly-newsletter-template-for-teachers/): this page's own words and controls (builder "newsletter"
// in learn-forms.js). No sentence here is used on another page (D432).

return [
    'short' => 'Class newsletter',
    'blurb' => 'A one-page weekly newsletter with sections you name: type the news or write it by hand.',
    'ages' => 'adults',
    'country' => 'us',
    'thumb' => 'news',
    'title' => 'Weekly Newsletter Template for Teachers: Free Printable',
    'description' => 'Free weekly classroom newsletter template for teachers: one page with sections you name. Type the news into each box or print it with lines.',
    'h1' => 'Weekly Newsletter Template for Teachers',
    'h1More' => 'A One-Page Class Newsletter With Your Own Sections',
    'lead' => 'A tidy one-page newsletter to send home on Friday. Name the sections, type a few lines under each or leave them ruled for handwriting, and print for the class.',
    'nothing' => 'Type at least one section name to make the newsletter.',
    'sections' => [
        ['The newsletter', [
            ['t' => 'text', 'k' => 'title', 'label' => 'Title', 'max' => 30, 'placeholder' => 'Classroom News'],
            ['t' => 'area', 'k' => 'sections', 'label' => 'Sections', 'rows' => 8, 'max' => 4000, 'value' => "This week we learned\nComing up\nReminders\nHomework\nA note from the teacher", 'hint' => 'One section per line, up to 8. To type the text too, put it after a colon: Reminders: Library books are due Friday.'],
        ]],
        ['Headings', [
            ['t' => 'text', 'k' => 'org', 'label' => 'School name', 'max' => 50],
            ['t' => 'text', 'k' => 'room', 'label' => 'Class', 'max' => 30],
            ['t' => 'text', 'k' => 'teacher', 'label' => 'Teacher', 'max' => 30],
            ['t' => 'text', 'k' => 'date', 'label' => 'Date or week', 'max' => 24, 'placeholder' => 'Week of March 8'],
        ]],
    ],
    'insideTitle' => 'How the page is arranged',
    'insideLead' => 'The newsletter is one upright page with a rounded box for each section.',
    'inside' => [
        ['The first section', 'It runs the full width at the top and is a little taller than the rest, for the main news of the week.'],
        ['The other sections', 'They sit in two columns. With five sections in all, the four lower boxes are each about 9 centimeters wide and 5.5 tall on Letter paper. An odd one out takes the full width.'],
        ['Typed or handwritten', 'A section with text after its colon prints that text. A section with only a name gets ruled lines, about 8 millimeters apart, to write on after printing.'],
    ],
    'steps' => [
        'Type a title and the name of each section, one per line.',
        'Add the text after a colon if you want it printed, and fill in the class, teacher and week.',
        'Print one copy to photocopy, or save it as a PDF to e-mail to families.',
    ],
    'guideTitle' => 'Writing a class newsletter parents read',
    'guide' => [
        ['Keep the same sections every week',
            'Families learn where to look. If reminders are always in the same box, a parent with thirty seconds reads that box. Changing the layout each week makes every issue feel new to you and harder to scan for everyone else.'],
        ['Dates before descriptions',
            'In "Coming up", start each line with the day: "Fri 12: field trip, bring a packed lunch". The date is what a parent needs to copy onto a calendar, and it is found fastest at the start of the line.'],
        ['Say what the children did, plainly',
            'One or two sentences about the week are enough: the story read, the science question asked, the song learned. They give families something to ask about at dinner beyond "what did you do today?".'],
        ['Short enough to fit',
            'The boxes do not grow, so text that is too long is cut off at the bottom of its box; check the preview before printing. Three or four lines a section is a good target, and it is also about as much as gets read.'],
    ],
    'faq' => [
        ['Can I type my newsletter before printing it?',
            'Yes. Write each section on its own line as "Name: text". The text is printed inside that section\'s box. Sections without text get lines for handwriting.'],
        ['How many sections can the newsletter have?',
            'From one to eight. Fewer sections give larger boxes; five or six suit most weekly newsletters.'],
        ['Is the newsletter template editable in Word or Google Docs?',
            'No. It is made and printed in your browser, or saved as a PDF. Your sections are remembered in this browser, so next week you only change the text.'],
        ['Can I add pictures or a school logo?',
            'Not on this page. The template is text only, in black and white, which keeps it quick to print and easy to photocopy.'],
        ['Can I use it for a monthly newsletter?',
            'Yes. Type "Month of October" or similar in the date box and name the sections to suit a month.'],
    ],
    'related' => ['preschool-lesson-plan-template', 'classroom-job-chart', 'parent-teacher-meeting-form', 'attendance-sheet-printable', 'daycare-daily-report-template', 'circle-time-calendar-printable'],
];
