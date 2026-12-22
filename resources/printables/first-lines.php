<?php

// First Lines (/first-lines/): how to play, why first lines, and the questions (the page's FAQPage data, word for word).
// No book is named here: any title on the page could be the day's answer. Every statement describes what the page does
// (App\Support\FirstLines, resources/js/tools/first-lines-page.js); change the words when the game changes.

return [
    'steps' => [
        ['Play', [
            'Read the line. It is the opening of a classic book, poem, play or speech, word for word.',
            'Type a title in the box and pick it from the list, then press Guess. You have five guesses.',
            'After each miss a new clue appears: the year it was first published, what kind of work it is and where its author was from, the author\'s initials, and last the author\'s name.',
            'Not sure? Press Skip to take the next clue. A skip uses up a guess.',
        ]],
        ['When you finish', [
            'You see the answer, a few words about the book, and a link to read it free.',
            'Press Share to send your result as a row of squares. It shows how many guesses you took, never the answer.',
            'A new line arrives every night at midnight Eastern Time. Solve it day after day to build a streak.',
        ]],
    ],
    'why' => [
        'A first line is a promise. Before you know a single character or what will happen, one sentence sets the voice. Many of these openings are quoted by people who have never read past the first page.',
        'That is what makes them a good puzzle. Some lines you will know at once. Others feel familiar and stay just out of reach, and a year or a pair of initials is enough to bring them back. And when you miss one, you have found something to read next: every answer links to the full text, free.',
    ],
    'faq' => [
        ['Is First Lines free?',
            'Yes. It is free to play, with no sign-up, no account and no app to install. Your guesses, streak and statistics are kept in your own browser, on your own device.'],
        ['What time does a new puzzle come out?',
            'At midnight Eastern Time (New York) every night. Everyone gets the same line on the same day, so you can compare results with friends. The page counts down to the next one when you finish.'],
        ['Can I play past puzzles?',
            'Yes. Every earlier puzzle stays in the archive at the bottom of the page, by number and date, and you can play any of them. Past puzzles do not count toward your streak. Yesterday\'s line and its answer are one tap away.'],
        ['Can teachers use First Lines in class?',
            'Yes. There is nothing to sign up for and nothing to install, and every line comes from a book that is in the public domain. Turn on Project view to make the line large enough to read from the back of the room, let the class guess together, and reveal one clue at a time. The archive gives you a puzzle for any day.'],
        ['Where do the lines come from?',
            'From public-domain texts, mostly the free editions at Project Gutenberg. Every work was first published before 1929. Each line was copied from the text itself, and the answer links to the edition it came from. For a book first written in another language, the answer names the translator.'],
        ['How are my results compared with other players?',
            'When you finish, the page sends only the puzzle number and how many guesses you took, and adds it to a total. No name, account or cookie is involved. Once enough people have played a puzzle, you see what share of players solved it in as many guesses as you, or fewer.'],
    ],
];
