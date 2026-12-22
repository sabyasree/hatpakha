<?php

// Halloween bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Its own 46-word list (the generator's shorter "halloween" list is offered after it). October 31. Generic costumes
// and candy only: no film, character or candy brand names.

return [
    'title' => 'Halloween Bingo: Free Printable Cards',
    'description' => 'Free printable Halloween bingo cards for a class party or family night: ghost, black cat, jack-o\'-lantern, candy corn and more. Up to 100 different cards.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Halloween Bingo Cards',
    'lead' => 'A not-too-scary game for October 31 and the parties before it: 46 Halloween words are in the box, from ghost and black cat to jack-o\'-lantern and candy corn, and every player gets a different card.',
    'start' => 'halloween-night',
    'count' => 30,
    'first' => ['halloween'],
    'lists' => [
        'halloween-night' => ['Halloween night', ['Jack-o\'-lantern', 'Pumpkin', 'Ghost', 'Witch', 'Witch hat', 'Broomstick', 'Black cat', 'Bat',
            'Spider', 'Spider web', 'Skeleton', 'Skull', 'Bones', 'Vampire', 'Fangs', 'Mummy', 'Zombie', 'Monster', 'Werewolf',
            'Haunted house', 'Graveyard', 'Tombstone', 'Coffin', 'Cauldron', 'Potion', 'Full moon', 'Owl', 'Crow', 'Scarecrow',
            'Candy corn', 'Candy bucket', 'Lollipop', 'Chocolate bar', 'Trick or treat', 'Costume', 'Mask', 'Cape', 'Face paint',
            'Flashlight', 'Doorbell', 'Porch light', 'Fog', 'Costume parade', 'Spooky music', 'Boo!', 'Glow stick'], 'Halloween Bingo'],
        'trick-or-treat' => ['Trick-or-treat walk', ['Princess', 'Pirate', 'Superhero', 'Dinosaur', 'Astronaut', 'Firefighter', 'Robot',
            'Fairy', 'Cowboy', 'Doctor', 'Clown', 'Ghost in a sheet', 'Baby in a costume', 'Dog in a costume', 'Group costume',
            'Homemade costume', 'Parent in a costume', 'Wagon', 'Pillowcase of candy', 'Bowl left on a porch', 'Full-size candy bar',
            'House with no lights', 'Fake spider web', 'Skeleton in a yard', 'Carved pumpkin', 'Orange lights', 'Fog machine',
            'Someone says "Boo!"'], 'Trick-or-Treat Bingo'],
    ],
    'steps' => [
        ['Before the party', [
            'The Halloween list is in the box. For very young children, take out the words that may frighten them (coffin, graveyard, zombie) and add friendly ones, one per line.',
            'Set the number of cards to the number of children and add a few spares.',
            'Press Print and keep the caller\'s sheet. Orange paper looks the part.',
        ]],
        ['Play the game', [
            'Hand out the cards with candy corn or plastic spider rings as markers.',
            'The caller reads a word in a spooky voice and players cover it.',
            'The first full line wins, and the winner shouts "Boo!" in place of "Bingo".',
        ]],
    ],
    'faq' => [
        ['What is Halloween bingo?',
            'Bingo with Halloween words in the squares in place of numbers: ghost, witch, black cat, skeleton, candy corn. It is a standard game at class parties, family nights, library events and senior centers at the end of October.'],
        ['Is Halloween bingo too scary for small children?',
            'The game itself is gentle, and you choose the words. For preschool and kindergarten, remove coffin, graveyard, zombie and skull, keep pumpkin, cat, bat, owl and candy, and use the 3 × 3 card. Nothing on the list comes from a horror film.'],
        ['How do I run Halloween bingo at a class party?',
            'Print one card per student and two spares, and pour a small cup of candy corn for each desk as markers. Call the words yourself or let students take turns. Three short rounds with different patterns (a line, four corners, a full card) fit in twenty minutes.'],
        ['What is trick-or-treat bingo?',
            'The second list on this page, a spotting game for the walk around the neighborhood. Each square is something to look for: a pirate, a dog in a costume, a house with orange lights. Bring a pencil and a flashlight, and check the cards when you get home.'],
        ['Can adults play Halloween bingo?',
            'Yes. At an adult party, play it as a spotting game with your own words: type in the costumes you expect and the things guests always say. For a group of seniors, the called game with the main list works as it is, with wrapped candy as prizes.'],
    ],
    'guide' => [
        ['Halloween bingo at school and at home', [
            'A class Halloween party needs one calm game between the costume parade and the snacks, and bingo is the usual choice: every child is seated, every child is busy, and it needs no setup beyond the cards.',
            'At home, it fills the hour before it is dark enough to go out, when children are already in costume and cannot wait.',
        ], []],
        ['Halloween bingo variations', [], [
            ['Spooky caller', 'each word is read in a different voice: a ghost, a witch, a creaky door.'],
            ['Neighborhood walk', 'the trick-or-treat list, marked by flashlight along the way.'],
            ['Candy swap', 'after trick-or-treating, play with the candy itself as markers; winners trade one piece with any player.'],
        ]],
        ['Prizes for Halloween bingo', [
            'Spider rings, stickers, glow sticks, small pumpkins and pencils are easy. Many schools ask for prizes that are not food because of allergies, so keep a bowl of small toys next to the candy.',
        ], []],
    ],
];
