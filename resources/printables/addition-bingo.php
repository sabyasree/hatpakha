<?php

// Addition bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The squares hold sums; the teacher calls the addition facts. Both lists are worked out here: every whole number
// from 0 to 40 (two numbers up to 20 added together) and from 0 to 24 (two numbers up to 12).

return [
    'title' => 'Addition Bingo: Free Printable Math Fact Cards',
    'description' => 'Free printable addition bingo: squares hold the sums from 0 to 40 and you call facts such as 8 + 7. A different math fact card for every student.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Addition Bingo Cards',
    'lead' => 'Addition facts as a game for first and second grade: the squares hold sums, the teacher calls "eight plus seven", and students add before they cover.',
    'start' => 'add-40',
    'count' => 30,
    'first' => [],
    'lists' => [
        'add-40' => ['Sums 0 to 40 (adding numbers up to 20)', array_map('strval', range(0, 40)), 'Addition Bingo'],
        'add-24' => ['Sums 0 to 24 (adding numbers up to 12)', array_map('strval', range(0, 24)), 'Addition Bingo'],
    ],
    'steps' => [
        ['Match the sums to your class', [
            'The sums from 0 to 40 are in the box. For facts with numbers up to 12, choose the 0 to 24 list.',
            'For sums to 20 only, delete the lines above 20 from the box and choose 4 × 4 cards; for sums to 10, choose 3 × 3.',
            'Type your class size and print, with the caller\'s sheet.',
        ]],
        ['Call the facts', [
            'Choose a sum from the caller\'s sheet and say two numbers that make it: for 15, "eight plus seven" or "nine plus six".',
            'Students add, then cover the sum. Tick it on your sheet and write the fact you used.',
            'The winner reads the line back, giving an addition fact for each covered sum.',
        ]],
    ],
    'faq' => [
        ['How do you play addition bingo?',
            'Students have cards with sums on them, such as 9, 15 and 23. The teacher calls an addition fact ("six plus nine") and students work it out and cover 15 if it is on their card. A full row, column or diagonal wins. The teacher ticks each sum on the caller\'s sheet to check the winning card.'],
        ['What grade is addition bingo for?',
            'Kindergarten students can play with sums to 10 on 3 × 3 cards and counters to add with. First and second grade suit sums to 20 and then to 40. Older students who still count on their fingers benefit from the same cards called at a quicker pace.'],
        ['How do I call a sum that can be made many ways?',
            'Pick the pair your students need to practice. The sum 12 can be called as 6 + 6 when you are teaching doubles, as 10 + 2 when you are teaching tens, or as 7 + 5 when you want them to cross ten. Zero has only one way, 0 + 0, and makes a good surprise call.'],
        ['Can the same cards be used for subtraction?',
            'Yes. Call a subtraction fact whose answer is on the list: "seventeen minus nine" for 8. Tell the class before the round that you are subtracting, or mix the two and say the sign clearly, which makes students listen for it.'],
        ['What can students use to work out the sums?',
            'Whatever they use in your lessons: counters, a number line taped to the desk, ten frames or fingers. Bingo is practice, not a test. As facts become familiar, take the tools away one round at a time.'],
    ],
    'guide' => [
        ['Call with a strategy in mind', [], [
            ['Doubles', 'call 4 + 4, 7 + 7, 9 + 9: the sums are all even numbers.'],
            ['Doubles plus one', 'call 6 + 7 or 8 + 9, and ask the winner which double helped.'],
            ['Making ten', 'call pairs that make 10, then 10 plus a number: 10 + 6, 10 + 9.'],
            ['Three addends', 'call "four plus six plus five" for a class that is ready for more.'],
        ]],
        ['Sums to 10, 20 and beyond', [
            'The box opens with every number from 0 to 40, which is every possible answer when two numbers up to 20 are added. That is more than most first graders need. Cut the list to fit what you have taught: 0 to 10 gives 11 numbers for 3 × 3 cards, and 0 to 20 gives 21 numbers for 4 × 4 cards. With a short list, cards hold many of the same numbers in different places, which is fine for a young class.',
        ], []],
        ['Show the fact for students who need to see it', [
            'Write each fact on the board as you say it, or hold up two dice or two ten-frame cards. Students who lose track of spoken numbers can then work from what they see, and the written facts stay up as your record of what was called.',
        ], []],
    ],
];
