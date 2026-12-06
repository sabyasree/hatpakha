<?php

// D393 College GPA calculator: the steps and the questions (the page's FAQPage data, word for word).
// Points are the usual US plus/minus 4.0 scale in resources/js/tools/us-gpa.js; P/NP and W never count in the GPA.

return [
    'steps' => [
        ['This semester', [
            'For each course, type its credit hours (most courses are 3) and pick your letter grade.',
            'Pick P, NP or W for pass/no pass and withdrawn courses: they are left out of the GPA.',
            'If your college counts an A+ as 4.33, choose that under the courses.',
        ]],
        ['Your cumulative GPA', [
            'Type your cumulative GPA so far and the credits that count in it, from your transcript or student portal.',
            'The calculator shows your semester GPA and your new cumulative GPA, with the sums.',
        ]],
        ['Plan ahead', [
            'Under Target GPA, type the cumulative GPA you want and the credits you still have to take.',
            'It tells you the average you need over those credits, or that the target cannot be reached in them.',
            'Press Copy result to keep it. What you typed stays in this browser; Clear all empties it.',
        ]],
    ],
    'faq' => [
        ['How do I calculate my college GPA?',
            'Multiply each course\'s grade points by its credit hours to get quality points (a B+, 3.3, in a 3-credit course is 9.9). Add up the quality points and divide by the total credit hours of graded courses. Pass/no pass and withdrawn courses are not counted.'],
        ['How do I calculate my cumulative GPA?',
            'Multiply your cumulative GPA so far by the credits it covers, add this semester\'s quality points, and divide by the credits of both together. For example, a 3.2 over 45 credits plus 30.7 quality points over 10 credits gives 174.7 ÷ 55 = 3.18.'],
        ['Is a 3.0 GPA good in college?',
            'A 3.0 is a B average. Many scholarships, honor societies and graduate programs ask for at least a 3.0, and some employers ask for one on applications. Competitive graduate and professional programs often look for 3.5 or higher, so check the programs you are interested in.'],
        ['Do pass/fail classes affect GPA?',
            'At most colleges a pass (P) earns credit but does not count in the GPA, and a no pass (NP) earns no credit and is not counted either. Some colleges count a failed pass/fail course as an F, so check your college\'s catalog.'],
        ['Does a W affect your GPA?',
            'No. A W (withdrawn) stays on your transcript but carries no grade points, so it does not change your GPA. Many W\'s can still matter for financial aid, which usually expects you to complete most of the credits you attempt.'],
        ['How many credits do I need to raise my GPA?',
            'It depends on how many credits you already have: the more credits behind you, the more it takes to move the average. Type your target GPA and the credits you still have in the Target GPA box to see the average you need. If you would need more than a 4.0, it says the target cannot be reached in those credits.'],
        ['What is an A- worth on the 4.0 scale?',
            'At most US colleges an A- is worth 3.7, a B+ 3.3, a B- 2.7, a C+ 2.3, and so on, each step 0.3 or 0.4 apart. An A and an A+ are usually both 4.0, though some colleges count an A+ as 4.33.'],
    ],
];
