<?php

// D432 Seating chart maker: the title and description (the searches are "seating chart maker", "classroom seating chart
// maker", "random name picker" and "random group generator"), the steps, the tips and the questions (the page's FAQPage
// data, word for word). The rules are in resources/js/tools/seating.js, checked by tests/js/seating.check.mjs.

return [
    'title' => 'Classroom Seating Chart Maker: Free, Printable, Random',
    'description' => 'Paste your class list, choose rows, groups or a U-shape, mix seats at random and print. Free, no sign-up, with a random name picker and group maker.',
    'h1' => 'Classroom Seating Chart Maker',
    'lead' => 'Paste your class list, pick a room layout and mix the seats at random, alphabetically or by hand. Lock a student in place, keep two apart, and print a clear chart for your desk or a substitute.',
    'steps' => [
        ['Make the chart', [
            'Type or paste your class list, one name per line. A column copied from a spreadsheet or your gradebook works too.',
            'Choose the room: rows of desks (in pairs or with an aisle if you like), tables of 4 to 6, or a U-shape. Set where your desk stands at the front.',
            'Press Mix seats for a random chart, or Alphabetical for a chart that is easy to learn names from.',
        ]],
        ['Make it fit your class', [
            'Tap a student, then another seat, to swap them. Tap an empty seat to move a student there.',
            'Tap a student and choose Lock in this seat to keep them there, for example at the front for eyesight or hearing.',
            'Add the pairs who work better apart. Mix seats keeps them out of neighboring seats when the room allows, and says so when it cannot.',
        ]],
        ['Print and keep it', [
            'Choose the teacher\'s view (the front of the room at the bottom, as you see the class) or the students\' view (the front at the top).',
            'Press Print seating chart. It prints landscape on one sheet of Letter or A4 paper, with the class name, period and a date line.',
            'Your classes stay saved in this browser, so next month you can open the same class and mix again.',
        ]],
    ],
    'tips' => [
        ['Seat by need first', 'Before you mix, lock the students whose seat matters: those who need to see the board or hear you clearly, a student with a support plan, someone who leaves early. Then let the random mix place everyone else.'],
        ['Change the chart every few weeks', 'Many teachers change seats at the start of each unit or grading period. Students get to work with new classmates, and a new chart can settle a chatty corner without singling anyone out.'],
        ['Keep a copy for substitutes', 'A seating chart is the fastest way for a substitute to learn names and take attendance. Print a spare in the students\' view for your sub folder and a teacher\'s view for your desk.'],
        ['Start alphabetical, then mix', 'In the first weeks an A to Z chart helps you learn names. Once you know the class, mix the seats and lock or keep apart the students you have learned about.'],
    ],
    'faq' => [
        ['How do I make a seating chart for my class?',
            'Paste your class list, one name per line, choose rows, tables or a U-shape, and press Mix seats or Alphabetical. Swap any two students by tapping them, then press Print seating chart. The chart is made in your browser; your class list is not sent anywhere.'],
        ['How do I make a random seating chart?',
            'Press Mix seats. Every press gives a new random chart, keeping locked students where they are and keeping apart the pairs you added. If some seats stay empty, they are left at the back unless you untick Empty seats at the back.'],
        ['Can I keep certain students apart or seat a student at the front?',
            'Yes. Add pairs under Keep apart, and the random mix keeps them out of seats beside, in front of, behind or diagonal to each other, or at the same table. To keep a student at the front, tap them, move them to a front seat and choose Lock in this seat.'],
        ['What is the best seating arrangement for a classroom?',
            'It depends on how you teach. Rows facing the front suit direct teaching and tests. Tables of four to six suit group work and discussion. A U-shape lets everyone see each other and you, which suits class discussions, but it needs a large room for a big class; with more than about 22 students, add the inner U.'],
        ['How often should I change my seating chart?',
            'There is no fixed rule. A common choice is to change seats every few weeks, at the start of a new unit or grading period, and sooner when a seat is not working for a student.'],
        ['Is my class list saved or sent anywhere?',
            'Your class lists and charts are saved only in this browser on this device, so they are there when you come back. Nothing is sent to us or anyone else. Clearing your browser data removes them, so print or save a PDF of charts you want to keep.'],
        ['How does the random name picker avoid picking the same student twice?',
            'It picks only from the students not yet picked in this round. When everyone has had a turn, a new round starts, and its first pick is never the student picked last. Press Start over to begin a new round at any time.'],
        ['How do I make random groups for my class?',
            'Open the Random group maker under the chart, choose groups of a size or a number of groups, and press Make groups. The groups use the same class list, are kept within one student of each other in size, and can keep apart the pairs you added. Copy them or print them.'],
    ],
];
