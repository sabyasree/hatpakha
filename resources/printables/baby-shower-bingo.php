<?php

// D432 Baby shower bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The gift list is the generator's own baby shower list ('first'); the nursery rhymes are traditional English ones and
// the baby animals are the usual names for the young of each animal.

return [
    'title' => 'Baby Shower Bingo: Free Printable Cards, All Different',
    'description' => 'Free baby shower bingo cards to print: baby gift words, nursery rhymes or baby animals, a different card for every guest, and a caller\'s sheet. No sign-up.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Baby Shower Bingo Cards',
    'lead' => 'Print baby shower bingo in a minute: the baby gift list is already in the box and every guest gets a different card. Play it while the gifts are opened, or try nursery rhyme or baby animal bingo.',
    'start' => 'baby',
    'count' => 20,
    'first' => ['baby'],
    'lists' => [
        'rhymes' => ['Nursery rhymes', ['Twinkle Twinkle Little Star', 'Humpty Dumpty', 'Hickory Dickory Dock', 'Baa Baa Black Sheep',
            'Jack and Jill', 'Little Miss Muffet', 'Mary Had a Little Lamb', 'Itsy Bitsy Spider', 'Rock-a-Bye Baby', 'Old MacDonald',
            'Hey Diddle Diddle', 'Little Bo Peep', 'Three Blind Mice', 'Pat-a-Cake', 'London Bridge', 'Row Row Row Your Boat',
            'The Wheels on the Bus', 'Hush Little Baby', 'Jack Be Nimble', 'Little Boy Blue', 'Ring Around the Rosie',
            'Pop Goes the Weasel', 'Hot Cross Buns', 'Old Mother Hubbard', 'This Little Piggy', 'Sing a Song of Sixpence',
            'The Muffin Man', 'Rain Rain Go Away', 'Polly Put the Kettle On', 'Five Little Monkeys'], 'Nursery Rhyme Bingo'],
        'animals' => ['Baby animals', ['Puppy', 'Kitten', 'Calf', 'Foal', 'Lamb', 'Piglet', 'Chick', 'Duckling', 'Gosling', 'Cub', 'Joey',
            'Fawn', 'Kid', 'Owlet', 'Tadpole', 'Cygnet', 'Eaglet', 'Caterpillar', 'Bunny', 'Hatchling', 'Cria', 'Leveret', 'Squab',
            'Hoglet', 'Pup'], 'Baby Animal Bingo'],
    ],
    'steps' => [
        ['Make the cards', [
            'The baby gift list is already in the box, with "Baby Shower Bingo" as the title. Add the gifts on the parents\' registry and take out what does not fit.',
            'Or press Nursery rhymes or Baby animals for a game that does not depend on the gifts.',
            'Set the number of cards to the number of guests plus a few, and press Print cards.',
        ]],
        ['Play', [
            'Gift bingo: guests mark each gift on their card as it is unwrapped. Nursery rhymes: the host sings or reads the first line. Baby animals: the host says the grown-up animal ("sheep") and guests look for its baby ("Lamb").',
            'Tick each word on the caller\'s sheet as it comes up.',
            'The first full line wins. Check it against the sheet, then play on for a full card.',
        ]],
    ],
    'faq' => [
        ['How do you play baby shower bingo?',
            'Every guest gets a card of baby gifts. As the parents-to-be open the presents, guests mark each gift on their card. The first one with a full row, column or diagonal calls "Bingo!" and wins a small prize. With the nursery rhyme or baby animal lists, a host calls the words from the caller\'s sheet instead.'],
        ['What do you write on baby shower bingo cards?',
            'The gifts that are likely to be opened: diapers, onesies, a baby monitor, a swaddle, board books, a bottle set and so on. Copy a few items from the baby registry so the cards really fill up. The page\'s list has 35 common baby gifts to start from.'],
        ['How do I make baby shower bingo quicker?',
            'Choose 4 × 4 cards (16 words each), or keep the word list short, close to the 24 words a 5 × 5 card needs. The fewer extra words there are, the sooner someone has a full line. Counting four corners as a win also ends a game sooner.'],
        ['Can children play baby shower bingo?',
            'Yes. Nursery rhyme bingo with 3 × 3 cards suits young children: the host sings the first line, and older brothers and sisters-to-be can find the rhyme on their card. One card to a page gives them big squares.'],
        ['What if two guests call bingo at the same time?',
            'Check both cards against the caller\'s sheet. If both are right, give each a small prize, or let them both carry on to a full card for the bigger prize.'],
        ['Can I send baby shower bingo cards for a virtual shower?',
            'Yes. Choose Save as PDF as the printer and e-mail the file. Each guest can print a card, or play on screen and count. Everyone needs a different card, so tell each guest which card number is theirs.'],
    ],
    'guide' => [
        ['Three ways to play at a baby shower', [], [
            ['Gift bingo', 'the classic. Hand out the cards when the gift opening starts; guests mark each present as it is unwrapped. It keeps the room watching every gift, not only the first few.'],
            ['Nursery rhyme bingo', 'the host sings or reads the first line of a rhyme ("Twinkle, twinkle, little star") and guests find its name. Grandparents tend to be quick at this one.'],
            ['Baby animal bingo', 'the host calls the grown-up animal and guests find the name of its baby: cow for Calf, goose for Gosling, kangaroo for Joey, swan for Cygnet. It is a small quiz as well as bingo.'],
        ]],
        ['A list for the thank-you notes', [
            'In gift bingo, ask one person to tick each gift on the caller\'s sheet as it is opened and write the giver\'s name next to it. When the shower is over, the parents-to-be have a list of who gave what, ready for the thank-you notes.',
        ], []],
        ['How many words and cards', [
            'Print one card per guest and two or three spare. A 5 × 5 card needs 24 words with the FREE space, so the 35-word gift list gives every card a different mix. If you add registry items, the list only gets better: more words means fewer guests win at the same moment.',
            'Small prizes work well: a candle, chocolates, a hand cream, a coffee gift card. Many hosts give the last prize for a full card.',
        ], []],
    ],
];
