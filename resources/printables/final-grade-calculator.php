<?php

// D393 Final grade calculator: the steps and the questions (the page's FAQPage data, word for word).
// The formula is the weighted average: needed = (desired − current × (1 − w)) / w (resources/js/tools/us-gpa.js).

return [
    'steps' => [
        [null, [
            'Type your current grade in the class as a percent, from your school\'s grade portal.',
            'Type how much the final exam counts toward your grade, from the syllabus (for example 20%).',
            'Type the grade you want to finish with. The score you need on the final shows at once.',
            'The table shows what you need for an A, B, C or D on the common 90/80/70/60 scale.',
            'Under "If I get this on the final", type a score to see the grade you would finish with.',
        ]],
    ],
    'faq' => [
        ['What do I need on my final to pass?',
            'Type your current grade and the final\'s weight, and look at the D row (60%) of the table, or type your school\'s passing grade as the grade you want. Passing is 60% at many US schools, 65% or 70% at others, so check your syllabus.'],
        ['How do I calculate what I need on my final?',
            'Use needed = (desired − current × (1 − w)) ÷ w, with w the final\'s weight as a decimal. With an 85% now, a final worth 20% and a target of 80%: (80 − 85 × 0.8) ÷ 0.2 = (80 − 68) ÷ 0.2 = 60. You need a 60% on the final.'],
        ['How much will my final exam affect my grade?',
            'Exactly as much as its weight. A final worth 20% can move your grade by at most 20 points: a 100% on it adds 20 points, a 0% adds none. If you have an 85% and the final is worth 20%, you will finish between 68% and 88%.'],
        ['What if I need more than 100% on my final?',
            'Then you cannot reach that grade on the final alone; only extra credit, or work that is still to be graded, could get you there. The calculator also shows the grade you would finish with if you got 100%.'],
        ['What happens if I get a 0 on my final?',
            'Your grade becomes your current grade times (1 − the final\'s weight). With an 85% and a final worth 20%, a 0 would leave you with 68%. Type 0 in the "If I get this on the final" box to see yours.'],
        ['What if my current grade does not count everything yet?',
            'The calculator assumes your current grade already includes everything except the final. If homework or a project is still to be graded, the number can be off; ask your teacher, or work it out again when those grades are in.'],
    ],
];
