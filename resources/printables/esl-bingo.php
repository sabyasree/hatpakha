<?php

// ESL bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Everyday English words for beginning learners of any age: things, action words and describing words.
// Plain American English; no idioms, no slang.

return [
    'title' => 'ESL Bingo: Free Printable English Word Cards',
    'description' => 'Free printable ESL bingo for beginners: 48 everyday English words such as water, bus, family and doctor, plus action and describing words. All different.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'ESL Bingo Cards',
    'lead' => 'Listening and reading practice for people who are new to English, children or adults: everyday words such as water, bus, family and doctor, heard and then found on the card.',
    'start' => 'esl-everyday',
    'count' => 20,
    'first' => [],
    'lists' => [
        'esl-everyday' => ['Everyday words', ['Book', 'Pen', 'Pencil', 'Paper', 'Desk', 'Chair', 'Door', 'Window', 'Table', 'Bed', 'House', 'School',
            'Teacher', 'Student', 'Friend', 'Family', 'Mother', 'Father', 'Water', 'Food', 'Bread', 'Rice', 'Apple', 'Milk', 'Bus', 'Car',
            'Street', 'Store', 'Money', 'Phone', 'Shirt', 'Shoes', 'Hat', 'Hand', 'Head', 'Eye', 'Sun', 'Rain', 'Day', 'Night', 'Morning',
            'Clock', 'Dog', 'Cat', 'Tree', 'Bathroom', 'Kitchen', 'Doctor'], 'English Word Bingo'],
        'esl-actions' => ['Action words', ['eat', 'drink', 'sleep', 'walk', 'run', 'sit', 'stand', 'read', 'write', 'speak', 'listen', 'look',
            'open', 'close', 'come', 'go', 'give', 'take', 'buy', 'cook', 'wash', 'play', 'work', 'study', 'help', 'ask', 'answer', 'sing',
            'drive', 'wait'], 'Action Word Bingo'],
        'esl-describing' => ['Describing words', ['big', 'small', 'hot', 'cold', 'new', 'old', 'happy', 'sad', 'fast', 'slow', 'good', 'bad',
            'long', 'short', 'clean', 'dirty', 'full', 'empty', 'open', 'closed', 'easy', 'hard', 'early', 'late', 'hungry', 'tired'],
            'Describing Word Bingo'],
    ],
    'steps' => [
        ['Choose words your learners need', [
            'The everyday words are in the box. Replace them with the words from this week\'s lesson if you follow a course book, one word per line.',
            'Choose 3 × 3 or 4 × 4 cards for true beginners; a small card finished gives more confidence than a large one half done.',
            'Set the number of cards to the size of your group and print with the caller\'s sheet.',
        ]],
        ['Call slowly and clearly', [
            'Read the cards together first: point to each word on the caller\'s sheet, say it and have the group repeat.',
            'Call each word twice at a natural speed. Do not show the slip unless a learner asks.',
            'The winner reads the line aloud; the group repeats each word after them.',
        ]],
    ],
    'faq' => [
        ['Why is bingo useful for English learners?',
            'It asks a beginner to do something real with very little language: hear a word, hold it in mind and find it in print. Nobody has to speak in front of the group until they win, so quiet learners take part from the first minute. The same game gives listening, reading and pronunciation practice.'],
        ['How do you play ESL bingo?',
            'Each learner has a card of English words. The teacher says a word twice, and learners cover it if they have it. A full line wins after the learner reads it aloud. To make it harder, show a picture or the real object in place of saying the word, or say a sentence and let learners catch the word inside it.'],
        ['Does ESL bingo work with adult learners?',
            'Yes. The everyday list avoids childish words, and adults often enjoy a game after a long day. Use words from their daily lives: add the names of local streets, bus lines, job words or foods. Offer a useful small prize, or simply let the winner choose the next activity.'],
        ['How many new words should one game have?',
            'Fewer than you might think. For beginners, mix about eight new words with words the group already knows well. Trim the list in the box so that the new words are sure to appear on most cards, and play the same set again later in the week.'],
        ['How can I practice pronunciation with bingo?',
            'Put pairs of words that differ in one sound in the box, such as ship and sheep, pen and pan, or light and right, and call them carefully. Learners must hear the difference to cover the right square. Then let learners take turns as caller, so the group has to understand their pronunciation.'],
        ['Can learners at different levels play together?',
            'Yes. Give newer learners a 3 × 3 card and stronger learners a 5 × 5 card from the same word list, and call as usual. You can also pair a beginner with a more fluent partner who shares the same first language, on one card.'],
    ],
    'guide' => [
        ['Four levels of calling', [], [
            ['Say and show', 'say the word and hold up the slip: learners match what they hear with what they see.'],
            ['Say only', 'say the word twice without showing it: a listening task.'],
            ['Picture or object', 'hold up the thing or a photo and say nothing: learners must recall the English word.'],
            ['In a sentence', 'say "I take the bus to work" and let learners find the word from the list in the sentence.'],
        ]],
        ['Opposites and actions', [
            'The Describing words list is built from pairs of opposites: big and small, hot and cold, full and empty, early and late. Call one word and ask learners to cover its opposite. For the Action words list, act the word without speaking, or give a command ("Open the door") that a learner carries out before everyone covers the verb.',
        ], []],
        ['Keep the room at ease', [
            'Many learners are anxious about making mistakes aloud. Let partners check each other\'s cards quietly, accept pointing as an answer early on, and praise the attempt when a winner reads the line. Play the first round as a practice round with no winner at all, so that everyone understands the rules before anything counts.',
        ], []],
    ],
];
