<?php

// D455: the English page of /bangla-word-counter/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'counter',
    'title' => 'Bengali Word Counter: Words, Letters, Sentences, Lines',
    'description' => 'Count the words, letters, characters, sentences and lines in Bengali text as you type, and see which words repeat. A free Bangla word counter.',
    'h1' => 'Bengali Word Counter',
    'lead' => 'How many words, letters, sentences and lines a piece of writing has, and which words come again and again.',
    'steps' => [
        [null, [
            'Paste the text into the box, or write it there.',
            'The counts of words, letters, sentences, lines and paragraphs show at once.',
            'Look below to see which words come again and again; change one or two if you need to.',
        ]],
    ],
    'faq' => [
        ['How are words counted?', 'Whatever lies between two spaces is one word if it has at least one letter or digit. A dash (—) or a dari (।) alone is not counted as a word.'],
        ['What is the difference between a letter and a character?', 'A letter is what the eye sees: “ক্ষ” is one letter, “কি” is one. But a computer counts “ক্ষ” as three characters (ক + ্ + ষ). If a form has a “character limit”, look at the character count.'],
        ['How are sentences counted?', 'A sentence is taken to end at a dari (।), a question mark (?) or an exclamation mark (!), and in English text at a full stop. Going to a new line alone does not make a new sentence, so for poems look at the line count.'],
        ['Why does it not match the count in Word?', 'Word often counts a dash or a mark as a word too; here they are not counted. So there can be a difference of a word or two.'],
        ['Does my writing reach you?', 'No. All the counting happens in your browser. Unfinished writing stays only in this browser, so that it is not lost if the page is closed; pressing “মুছে দিন” (Clear) removes it.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
