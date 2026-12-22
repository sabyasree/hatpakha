<?php

// Bible bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Only well-known people, places and things from the Bible, and thirty of its best-known books. No verse is quoted.

return [
    'title' => 'Bible Bingo: Free Printable Cards for Church',
    'description' => 'Free printable Bible bingo cards for Sunday school and church groups: Noah, Moses, David, Mary and more. Every card different, plus books of the Bible.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Bible Bingo Cards',
    'lead' => 'A review game for Sunday school and church groups: 48 well-known Bible people, places and things are in the box, from Noah and the ark to the empty tomb, and every player gets a different card.',
    'start' => 'bible',
    'count' => 20,
    'first' => [],
    'lists' => [
        'bible' => ['Bible people and stories', ['Adam', 'Eve', 'Garden of Eden', 'Noah', 'Ark', 'Rainbow', 'Dove', 'Abraham', 'Sarah', 'Isaac',
            'Jacob', 'Joseph', 'Moses', 'Burning bush', 'Red Sea', 'Ten Commandments', 'Manna', 'Joshua', 'Jericho', 'Ruth', 'Samuel',
            'David', 'Goliath', 'Harp', 'Solomon', 'Temple', 'Elijah', 'Esther', 'Daniel', 'Lions\' den', 'Jonah', 'Great fish', 'Mary',
            'Bethlehem', 'Manger', 'Shepherds', 'Angel', 'Star', 'Wise men', 'John the Baptist', 'Jordan River', 'Disciples', 'Peter',
            'Loaves and fishes', 'Good Samaritan', 'Cross', 'Empty tomb', 'Paul'], 'Bible Bingo'],
        'bible-books' => ['Books of the Bible', ['Genesis', 'Exodus', 'Leviticus', 'Numbers', 'Deuteronomy', 'Joshua', 'Judges', 'Ruth',
            'Psalms', 'Proverbs', 'Ecclesiastes', 'Isaiah', 'Jeremiah', 'Ezekiel', 'Daniel', 'Jonah', 'Micah', 'Matthew', 'Mark', 'Luke',
            'John', 'Acts', 'Romans', 'Galatians', 'Ephesians', 'Philippians', 'Colossians', 'Hebrews', 'James', 'Revelation'],
            'Books of the Bible Bingo'],
    ],
    'steps' => [
        ['Preparing the lesson', [
            'The Bible list is in the box. Remove names your class has not met yet, and add words from this month\'s lessons, one per line.',
            'Set the number of cards to the size of the class. For children who are just starting to read, choose 3 × 3 cards.',
            'Press Print. Keep the caller\'s sheet with your lesson notes.',
        ]],
        ['In Sunday school or at a church night', [
            'Give each player a card and markers: buttons, dried beans or small paper squares.',
            'Instead of reading the word, give a clue ("He built a large boat") and let the class say the answer before they mark it.',
            'The first full line wins. Ask the winner to tell one thing about a name in their line.',
        ]],
    ],
    'faq' => [
        ['What is Bible bingo?',
            'Bingo with names, places and things from the Bible in the squares in place of numbers: Noah, the ark, Moses, David, Mary, the manger. The leader calls a word or gives a clue, and players mark it. Churches use it in Sunday school, at vacation Bible school, at youth nights and at family suppers.'],
        ['How do I use Bible bingo to review a lesson?',
            'Call by clue, not by word. Say "She became queen and saved her people" and wait for the class to answer "Esther" before anyone marks the square. Every call is then a short review question. Write your clues next to the words on the caller\'s sheet before class.'],
        ['What age is Bible bingo for?',
            'It works from about five years old, with 3 × 3 cards and the simplest words (ark, star, angel, dove), to adult groups. For teens and adults, use the Books of the Bible list, or call by harder clues. Mixed-age family nights do well in teams of one adult and one child.'],
        ['How does the books of the Bible bingo work?',
            'Choose Books of the Bible under Start from a list. It holds thirty well-known books from both Testaments. To make it a learning game, ask players to say whether a called book is in the Old or the New Testament before they mark it. You can type in the remaining books if your group is learning them all.'],
        ['Can I change the words to fit my church or my lesson plan?',
            'Yes. Everything in the box can be edited. Type the words your own tradition and translation use, add this week\'s memory words, or build a card for one story only. The page needs 24 words for a 5 × 5 card and 8 for a 3 × 3 card with the FREE square.'],
    ],
    'guide' => [
        ['A quiet review game for church groups', [
            'Teachers of Sunday school classes often have a few minutes left at the end of a lesson and a room of children who have been sitting. Bingo uses those minutes for review: each call brings back a name the class has learned. The game needs no screen and no preparation beyond one print run.',
            'It is also a friendly game for a church supper or a seniors\' afternoon, where players of all ages sit at the same tables.',
        ], []],
        ['Ways to call Bible bingo', [], [
            ['By clue', 'the leader describes the person or thing, and the class names it before marking.'],
            ['By story', 'the leader tells a story in a few sentences; players mark every word from their card that they hear.'],
            ['By Testament', 'with the books list, players call out "Old" or "New" for each book that is drawn.'],
            ['By the class', 'the winner of each round becomes the next caller and makes up the clues.'],
        ]],
        ['Choosing words with care', [
            'The words on this page are among the most widely known and are spelled as most English Bibles spell them. Churches differ in which translation they read and in how they teach certain stories, so read the list before you print and change what does not fit your group. Small prizes such as bookmarks, stickers or pencils suit a church setting.',
        ], []],
    ],
];
