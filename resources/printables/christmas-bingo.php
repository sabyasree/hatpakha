<?php

// D432 Christmas bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The word list is the generator's own Christmas list ('first'); the carols are traditional carols and well-known
// Christmas songs, by title only.

return [
    'title' => 'Christmas Bingo Printable: Free Cards for Class & Parties',
    'description' => 'Free printable Christmas bingo cards: holiday words or Christmas songs, up to 100 cards, every one different. For a class, family or office party.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Christmas Bingo Cards',
    'lead' => 'Christmas bingo for the classroom, the family table or the office party: 35 holiday words are already in the box, every card is different, and the caller\'s sheet prints after the cards. Or switch to Christmas song bingo.',
    'start' => 'christmas',
    'count' => 24,
    'first' => ['christmas'],
    'lists' => [
        'carols' => ['Christmas songs', ['Jingle Bells', 'Silent Night', 'Deck the Halls', 'Joy to the World', 'O Holy Night',
            'We Wish You a Merry Christmas', 'The First Noel', 'Hark! The Herald Angels Sing', 'O Come, All Ye Faithful', 'Away in a Manger',
            'Up on the Housetop', 'Jolly Old Saint Nicholas', 'Good King Wenceslas', 'O Christmas Tree', 'It Came Upon the Midnight Clear',
            'Angels We Have Heard on High', 'God Rest Ye Merry, Gentlemen', 'The Twelve Days of Christmas', 'Go Tell It on the Mountain',
            'We Three Kings', 'O Little Town of Bethlehem', 'Frosty the Snowman', 'Rudolph the Red-Nosed Reindeer',
            'Santa Claus Is Comin\' to Town', 'White Christmas', 'Let It Snow', 'Winter Wonderland', 'Jingle Bell Rock', 'Silver Bells',
            'Feliz Navidad', 'Rockin\' Around the Christmas Tree', 'Here Comes Santa Claus', 'The Little Drummer Boy'], 'Christmas Song Bingo'],
    ],
    'steps' => [
        ['Make the cards', [
            'The Christmas word list is already in the box. Keep it, change a few words, or press Christmas songs for music bingo.',
            'For young children choose 3 × 3 or 4 × 4 cards and 1 card to a page; for grown-ups 5 × 5 and 2 to a page.',
            'Type how many players you have, then press Print cards. The caller\'s sheet comes after the cards.',
        ]],
        ['Call the game', [
            'Cut the caller\'s sheet into squares and put them in a bowl, a stocking or a Santa hat.',
            'Draw one at a time and read it out (or play a few seconds of the song). Players cover the word with a marker.',
            'First full line wins. For the last game, play on to a full card.',
        ]],
    ],
    'faq' => [
        ['How do you play Christmas bingo?',
            'Each player gets a card of Christmas words such as Santa, sleigh, candy cane and snowman. The caller draws the words one by one from the caller\'s sheet and reads them out; players cover each word they have. The first to cover a full row, column or diagonal shouts "Bingo!" and wins.'],
        ['How do I make Christmas bingo for kindergarten?',
            'Choose 3 × 3 cards and 1 card to a page, so the squares are big and the words easy to find. Hold up each word as you call it, so children can match the letters if they cannot read it yet. Candy or cereal pieces make good markers.'],
        ['How does Christmas song bingo work?',
            'Press Christmas songs to put 33 carols and holiday songs on the cards. Make a playlist of the same songs in a random order and play 15 to 20 seconds of each. Players who know the song mark its title. It works well at an office party, where people of all ages know the songs.'],
        ['What can I use as Christmas bingo markers?',
            'Mini marshmallows, chocolate chips, small candies, buttons or pieces of red and green paper. If you put the cards in clear sheet protectors, players can mark them with a dry-erase marker and you can use the same cards next year.'],
        ['Can I print Christmas bingo in color?',
            'The cards print in black, so they look sharp on any printer and use no color ink. For a festive look, print them on red, green or white card stock with a Christmas pattern.'],
        ['How many Christmas bingo cards can I print?',
            'Up to 100 in one set, all different. That is enough for a whole grade or a large office party. Every card shows its card number and the set number, so you can print the same set again next year.'],
    ],
    'guide' => [
        ['Christmas bingo for every kind of party', [], [
            ['In the classroom', 'a good last-day-before-winter-break game. One card per student, 1 to a page for kindergarten to second grade, 4 to a page for older students. Let the winner be the next caller.'],
            ['With the family', 'grandparents and toddlers can play the same game: give the youngest a 3 × 3 card and a helper. Cookies or candy as markers are part of the fun.'],
            ['At the office party', 'Christmas song bingo needs nothing but a playlist and a speaker. Keep the rounds short (one line), and play a full card for the last prize.'],
        ]],
        ['Running Christmas song bingo', [
            'Put the 33 songs from the list in a playlist and shuffle it. Play the start of each song, then tick it on the caller\'s sheet. Do not show the screen: the fun is in knowing the song from its first notes. Some songs, such as "Jingle Bells" and "Jingle Bell Rock", are easy to mix up; that is part of the game.',
            'To play with fewer songs, delete some titles from the box: a 5 × 5 card needs at least 24, a 4 × 4 card 16.',
        ], []],
        ['Prizes that fit the season', [
            'Candy canes, a chocolate bar, an ornament, a pair of fuzzy socks or a holiday mug. In a classroom, a small treat or being the next caller is prize enough.',
        ], []],
    ],
];
