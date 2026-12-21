<?php

// D455: the English page of /gpa-calculator/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'gpa',
    'title' => 'GPA Calculator: SSC, HSC with 4th Subject, and CGPA',
    'description' => 'Work out SSC and HSC GPA with the fourth subject’s extra points, and university CGPA by credits on the UGC grade scale. Enter marks or grades.',
    'h1' => 'GPA Calculator: SSC, HSC and CGPA',
    'lead' => 'The GPA of SSC and HSC, with the fourth subject; and university CGPA, by credits. Give marks or grades.',
    'steps' => [
        ['SSC / HSC', [
            'Choose “এসএসসি / এইচএসসি” (SSC / HSC) at the top.',
            'Write the marks (0 to 100) of each compulsory subject, or choose the grade. If you have more or fewer subjects, add or remove rows.',
            'Give the marks or grade of the fourth subject; if there is no fourth subject, remove the tick.',
            'The GPA, the grade and the full working show at once. You can press “ফল কপি করুন” (Copy result) to send it.',
        ]],
        ['University (CGPA)', [
            'Choose “বিশ্ববিদ্যালয়” (University).',
            'Give the credits of each course and its percentage marks or grade.',
            'To add earlier semesters, write your earlier CGPA and your earlier total credits.',
        ]],
    ],
    'faq' => [
        ['How are the fourth subject’s marks added?', 'From the points you get in the fourth subject, 2 is taken away and only what is left is added: 3 for an A+, 2 for an A, 1.5 for an A-, 1 for a B. Nothing is added for a C, D or F. That total is divided by the number of compulsory subjects only.'],
        ['Do I fail if I get an F in the fourth subject?', 'No. With an F in the fourth subject, only the extra points are not added. But with an F (below 33) in any compulsory subject, the whole result is a fail.'],
        ['Why is the GPA never more than 5?', 'Even when adding the fourth subject’s points brings the figure above 5, the GPA is taken as 5.00; that is the highest.'],
        ['How is CGPA worked out?', 'The credits of each course are multiplied by its grade point and all are added up, then divided by the total credits. The UGC’s uniform grades are used here (80% or more is A+, 4.00). Some private universities have their own grades, so check your own university’s rules.'],
        ['Is the result here an official result?', 'No. It is for working the figure out yourself by the rule the boards have published. Check the official result with your education board or university. Your marks do not reach us; the calculation happens in your browser.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
