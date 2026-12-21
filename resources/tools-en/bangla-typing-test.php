<?php

// D455: the English page of /bangla-typing-test/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'typingTest',
    'title' => 'Bangla Typing Speed Test: Words per Minute and Accuracy',
    'description' => 'See how many Bengali words you type in a minute and how accurately, with Avro, Bijoy, a phone keyboard or English letters. Practice for job tests.',
    'h1' => 'Bangla Typing Speed Test',
    'lead' => 'How many Bengali words do you type in a minute, and how accurately? Use Avro, Bijoy, a phone keyboard or English letters. Also practice for a job typing test.',
    'steps' => [
        [null, [
            'Choose how you will type: “বাংলা কিবোর্ডে” (On a Bengali keyboard: Avro, Bijoy or a phone keyboard) or “ইংরেজি অক্ষরে” (In English letters).',
            'Choose the time (1, 2 or 5 minutes) and the passage. The clock starts as soon as you begin typing in the box.',
            'Type the passage shown above as you read it. A wrong word turns red. When the time is over you see your speed (words per minute) and your accuracy.',
        ]],
    ],
    'faq' => [
        ['How is the speed measured?', 'The number of words you typed with the right spelling, divided by the minutes: words per minute. Wrong words are not counted in the speed; they show in the accuracy.'],
        ['Which keyboards can I type with?', 'Any Bengali keyboard: Avro, Bijoy, Gboard on a phone or another one. If you type Bijoy in the old (ANSI) mode the text comes as English-looking letters; the test converts it to Bengali by itself and compares it. If you have no Bengali keyboard, choose “ইংরেজি অক্ষরে” (In English letters): typing ami gives আমি.'],
        ['Can I practise for a job typing test?', 'Yes. Choose 5 minutes and practise on the keyboard you will use in the test. What speed is asked for and how it is measured is in the notice of that test; the rules are not the same everywhere.'],
        ['What happens when I make a mistake?', 'When you finish a word and press space, a wrong word turns red. If you go back and correct it, it is counted as right again.'],
        ['Where are the passages from?', 'They are practice passages written by Hatpakha: ordinary everyday Bengali, with conjunct letters and Bengali digits.'],
        ['Does my typing go anywhere?', 'No. The whole test runs in your browser; the result stays only on your device.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
