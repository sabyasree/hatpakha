<?php

// D393 High school GPA calculator: the steps and the questions (the page's FAQPage data, word for word).
// The scale and weighting are those in resources/js/tools/us-gpa.js (sources in its header). Answers stay general and
// say "most schools", because every US school sets its own rules.

return [
    'steps' => [
        ['Enter your classes', [
            'Type each class\'s grade as a letter (A, B+, C-) or a percent (92). A percent is turned into a letter with the scale below.',
            'Pick the class type: Regular, Honors, AP, IB or Dual enrollment.',
            'Leave credits at 1 for a full-year class; use 0.5 for a one-semester class. Add or remove rows as you need.',
        ]],
        ['Match your school', [
            'Open "Your school\'s rules" if your school weights classes differently, for example +1 for honors, or uses no plus and minus grades.',
            'Choose 4.3 if your school counts an A+ as 4.3.',
            'To get your new cumulative GPA, type your GPA so far, the credits it covers, and whether it is weighted or unweighted.',
        ]],
        ['Read the result', [
            'Your unweighted GPA (out of 4.0) and weighted GPA show as you type, with the sums under them.',
            'Press Copy result to paste it into a message or a note. What you typed stays in this browser for next time; Clear all empties it.',
        ]],
    ],
    'faq' => [
        ['What is a good GPA in high school?',
            'It depends on your goals and your school, because schools grade and weight differently. A 3.0 unweighted is a B average, and many colleges and scholarships list 2.5 to 3.0 as a minimum. Selective colleges usually look for mostly A\'s in the hardest classes you can handle. Colleges also see how hard your classes were and how your grades changed over time, so a rising record counts for something.'],
        ['How do you calculate weighted GPA?',
            'Give each grade its usual points (A 4.0, B 3.0 and so on), then add a bonus for harder classes: most often 0.5 for honors and 1.0 for AP, IB or dual enrollment. Multiply each class\'s points by its credits, add them all up and divide by the total credits. An A in AP counts 5.0, and a B in honors 3.5. Most schools add no bonus to an F.'],
        ['What is the difference between weighted and unweighted GPA?',
            'Unweighted GPA counts every class the same on a 4.0 scale, so an A is 4.0 in any class. Weighted GPA adds extra points for honors, AP, IB or dual enrollment classes, so it can go above 4.0, usually up to 5.0. Your transcript may show one or both.'],
        ['Is a 3.5 GPA good?',
            'An unweighted 3.5 means mostly A\'s and B\'s, above a B+ average, and is a solid GPA for many colleges. A weighted 3.5 is a little less strong, because it already includes bonus points for harder classes. Whether it is enough depends on the colleges you are aiming for; check each college\'s admitted-student profile.'],
        ['Does an A+ count as 4.0 or 4.3?',
            'At most high schools an A+ counts 4.0, the same as an A. Some schools count it as 4.3. Choose 4.3 under "Your school\'s rules" if yours does; your school handbook or counselor can tell you.'],
        ['What is a 5.0 GPA scale?',
            'It is a weighted scale where an A in an AP or IB class counts 5.0 instead of 4.0. Only straight A\'s in weighted classes reach 5.0. Regular classes still top out at 4.0 on it, and honors classes often at 4.5.'],
        ['How do I calculate my cumulative GPA?',
            'Multiply your GPA so far by the credits it covers, add this year\'s grade points times credits, and divide by all the credits together. Type your GPA so far and its credits in the calculator and it does this for you. Use the same kind of GPA, weighted or unweighted, on both sides.'],
        ['Do colleges look at weighted or unweighted GPA?',
            'Colleges see what your transcript shows, and many recalculate GPAs their own way so that students from different schools can be compared, for example by using only core academic classes or removing the weighting. They also look at which classes you took, so a strong grade in a hard class carries weight beyond the number.'],
    ],
];
