<?php

// Animal bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Plain animal names: wild animals a child may see at a zoo or an aquarium, then farm animals and pets.
// The clues suggested in the guide are simple facts (a bat is a mammal, a penguin is a bird that cannot fly).

return [
    'title' => 'Animal Bingo: Free Printable Cards for Kids',
    'description' => 'Free printable animal bingo: 48 animals from lion and penguin to octopus and sloth, plus a farm and pets list. Call by name, sound or clue.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Animal Bingo Cards',
    'lead' => 'Animal names for preschool to third grade, called by name, by sound or by a clue: the box holds 48 wild animals, from lion and penguin to octopus and sloth.',
    'start' => 'animal-wild',
    'count' => 24,
    'first' => [],
    'lists' => [
        'animal-wild' => ['Wild animals', ['Lion', 'Tiger', 'Elephant', 'Giraffe', 'Zebra', 'Monkey', 'Gorilla', 'Hippo', 'Rhino', 'Kangaroo',
            'Koala', 'Panda', 'Polar bear', 'Penguin', 'Seal', 'Walrus', 'Whale', 'Dolphin', 'Shark', 'Octopus', 'Crab', 'Sea turtle',
            'Jellyfish', 'Starfish', 'Crocodile', 'Alligator', 'Snake', 'Lizard', 'Frog', 'Owl', 'Eagle', 'Parrot', 'Flamingo', 'Ostrich',
            'Peacock', 'Bat', 'Fox', 'Wolf', 'Bear', 'Deer', 'Moose', 'Raccoon', 'Squirrel', 'Rabbit', 'Camel', 'Cheetah', 'Sloth',
            'Butterfly'], 'Animal Bingo'],
        'animal-farm-pets' => ['Farm animals and pets', ['Cow', 'Horse', 'Pig', 'Sheep', 'Goat', 'Chicken', 'Rooster', 'Duck', 'Goose', 'Turkey',
            'Donkey', 'Dog', 'Cat', 'Rabbit', 'Hamster', 'Guinea pig', 'Goldfish', 'Parakeet', 'Turtle', 'Mouse', 'Pony', 'Lamb', 'Calf',
            'Chick', 'Kitten', 'Puppy', 'Bee', 'Llama', 'Piglet', 'Foal'], 'Farm Animal Bingo'],
    ],
    'steps' => [
        ['Choose the animals', [
            'The wild animals are in the box. For toddlers and preschoolers, choose Farm animals and pets, whose sounds they know.',
            'Before a zoo or farm trip, delete the animals you will not see and add the ones you will.',
            'Choose 3 × 3 cards for children under five, and print 1 card to a page.',
        ]],
        ['Call the animals', [
            'Draw a slip from the cut-up caller\'s sheet. Say the name, make the sound or give a clue, as suits the age.',
            'Children cover the animal. Let a child who knows something about it tell the group.',
            'The winner names the animals in the line; young children can act one out for the others to guess.',
        ]],
    ],
    'faq' => [
        ['How do you play animal bingo?',
            'Every child has a card of animal names and some counters. The caller draws an animal and names it, makes its sound or describes it. Children cover the animal if it is on their card, and the first to cover a full line wins. With different cards for everyone, children have to look at their own.'],
        ['Can children who cannot read yet play animal bingo?',
            'Yes, with help. The cards from this page show words, not pictures, so sit a non-reader next to a reader or an adult, or show the slip so the child can match the word shape. Many children know the first letter of an animal\'s name ("L for lion") and can find it that way. Short cards of 3 × 3 keep it manageable.'],
        ['What clues can I give for animal bingo?',
            'Describe what a child can picture: "It has black and white stripes" for zebra, "It carries its baby in a pouch" for kangaroo, "It has eight arms" for octopus, "It sleeps hanging upside down" for bat. For older children, give the animal group and the home: "a bird that cannot fly and lives where it is cold" for penguin.'],
        ['How can I use animal bingo on a zoo field trip?',
            'Print one card for each child or pair and bring pencils. Children cross off an animal when they see it, so no caller is needed. Edit the list beforehand to match the animals the zoo keeps, and agree on a place and a time to compare cards.'],
        ['Is animal bingo good for a birthday party?',
            'It suits a zoo, farm or jungle party well. Use animal crackers or stickers as markers and small animal figures as prizes. Play three short rounds with a different winning pattern each time, so more children win something.'],
    ],
    'guide' => [
        ['Call by name, sound or clue', [], [
            ['Ages 2 to 4', 'the farm and pets list; make the sound ("moo") and let children call out the animal before they look for it.'],
            ['Ages 4 to 6', 'say the name and show the slip, then ask where the animal lives.'],
            ['Ages 6 to 8', 'give a clue with no name: what it eats, how it moves, what covers its body.'],
            ['Grades 2 and 3', 'give the animal group: mammal, bird, reptile, amphibian, fish or insect, plus one more detail.'],
        ]],
        ['Animal groups hiding in the list', [
            'The wild animal list is useful for sorting as well as for bingo. It holds mammals that live in water (whale, dolphin, seal, walrus), a mammal that flies (bat), birds that do not fly (penguin, ostrich), reptiles (crocodile, alligator, snake, lizard, sea turtle), an amphibian (frog) and an insect (butterfly). After the game, ask children to sort the cut-up slips into groups and explain their choices.',
            'Some names mislead: a starfish and a jellyfish are not fish, and a koala is not a bear. These make good questions for a class that is ready for them.',
        ], []],
        ['Play it as a movement game', [
            'When a class needs to move, the caller acts instead of speaking: hop for a kangaroo, flap for an eagle, walk slowly for a sloth. Children guess the animal aloud, then cover it. The winner chooses and acts the first animal of the next round.',
        ], []],
    ],
];
