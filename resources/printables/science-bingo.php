<?php

// Science bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Elementary and middle school science terms in three lists: general science, space, and living things.
// The sample clues in the questions are plain textbook facts.

return [
    'title' => 'Science Bingo: Free Printable Vocabulary Cards',
    'description' => 'Free science bingo: 48 terms such as gravity, habitat, evaporation and hypothesis, plus space and living things lists. Call the clue, cover the term.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Science Bingo Cards',
    'lead' => 'Science vocabulary review for grades 3 to 8: read a clue such as "the force that pulls objects toward Earth" and students cover the term, here gravity.',
    'start' => 'science-terms',
    'count' => 30,
    'first' => [],
    'lists' => [
        'science-terms' => ['Science terms', ['Atom', 'Molecule', 'Energy', 'Force', 'Gravity', 'Friction', 'Magnet', 'Motion', 'Matter', 'Solid',
            'Liquid', 'Gas', 'Mass', 'Volume', 'Temperature', 'Evaporation', 'Condensation', 'Precipitation', 'Water cycle', 'Weather',
            'Climate', 'Habitat', 'Ecosystem', 'Food chain', 'Producer', 'Consumer', 'Decomposer', 'Predator', 'Prey', 'Adaptation',
            'Photosynthesis', 'Cell', 'Organism', 'Fossil', 'Mineral', 'Rock cycle', 'Erosion', 'Volcano', 'Earthquake', 'Planet', 'Orbit',
            'Hypothesis', 'Experiment', 'Observation', 'Data', 'Variable', 'Conclusion', 'Electricity'], 'Science Bingo'],
        'science-space' => ['Space', ['Sun', 'Moon', 'Earth', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Uranus', 'Neptune', 'Star', 'Planet',
            'Comet', 'Asteroid', 'Meteor', 'Galaxy', 'Orbit', 'Gravity', 'Telescope', 'Astronaut', 'Rocket', 'Satellite', 'Crater', 'Eclipse',
            'Constellation', 'Solar system', 'Axis', 'Rotation'], 'Space Bingo'],
        'science-life' => ['Living things', ['Root', 'Stem', 'Leaf', 'Flower', 'Seed', 'Pollen', 'Fruit', 'Petal', 'Mammal', 'Bird', 'Reptile',
            'Amphibian', 'Fish', 'Insect', 'Life cycle', 'Egg', 'Larva', 'Pupa', 'Adult', 'Herbivore', 'Carnivore', 'Omnivore', 'Vertebrate',
            'Invertebrate', 'Skeleton', 'Lungs', 'Heart', 'Brain'], 'Life Science Bingo'],
    ],
    'steps' => [
        ['Fit the list to your unit', [
            'The general science terms are in the box. Choose Space or Living things for those units, or paste the key terms from your own unit, one per line.',
            'Delete terms you have not taught yet. The count under the box shows whether enough are left for the card size.',
            'Type the unit name as the title, set the number of cards and print.',
        ]],
        ['Play for review', [
            'Write a one-line clue beside each term on the caller\'s sheet, taken from your notes or the textbook glossary.',
            'Read the clue. Students cover the term it describes.',
            'A student with a line reads each term and explains it in their own words before winning.',
        ]],
    ],
    'faq' => [
        ['How do you play science bingo?',
            'The cards hold science terms. The teacher reads a definition or describes an example, and students cover the matching term. The first full line wins once the student has explained each covered term. It works as a review before a test or as a warm-up at the start of a unit to find out what the class already knows.'],
        ['What are some clues for science bingo?',
            'Use short, plain definitions. Evaporation: a liquid changes into a gas. Condensation: a gas changes into a liquid. Habitat: the place where a plant or an animal lives. Photosynthesis: how green plants make food using sunlight. Friction: a force that slows things down when surfaces rub. Hypothesis: an idea you can test with an experiment.'],
        ['What grade level are these science words?',
            'The Science terms list mixes words taught in upper elementary and middle school: states of matter, the water cycle, food chains, Earth science and the steps of an investigation. Younger classes can use the Living things list, with words such as root, stem, mammal and insect. Take out what you have not covered.'],
        ['How do I play space bingo?',
            'Choose the Space list: the Sun, the Moon, the eight planets and words such as orbit, comet and eclipse. Call by clue: "the planet closest to the Sun" for Mercury, "the largest planet" for Jupiter, "the planet we live on" for Earth, "a planet known for its rings" for Saturn.'],
        ['Can students call the game?',
            'Yes, and it is good practice. Give the caller the sheet with clues written in, or ask them to make up clues from their notes. The class may challenge a clue that fits more than one term; settling the challenge is a short science discussion in itself.'],
        ['Can I show pictures or do demonstrations as clues?',
            'Yes. Hold up a magnet, a rock sample or a leaf, point to a part of a diagram, or do a ten-second demonstration, such as rubbing your hands together for friction. Students name what they saw by covering the term. This helps students who know the idea but not yet the word.'],
    ],
    'guide' => [
        ['Clues that test understanding', [
            'A definition read from the glossary checks whether students remember the sentence. An example checks whether they understand it. In place of "a liquid changes into a gas", try "a puddle is gone by the afternoon". In place of the definition of predator, name a hawk hunting a mouse and ask which word fits the hawk; later ask which fits the mouse.',
            'Terms that students confuse are worth calling one after the other: weather and climate, evaporation and condensation, producer and consumer, mass and volume. A student who covers both correctly has the difference clear.',
        ], []],
        ['Science bingo through a unit', [], [
            ['First day', 'play with clues read slowly and no penalty for guessing, to see which terms are already known.'],
            ['Midway', 'play with notebooks open; students may look a term up before covering.'],
            ['Before the test', 'notebooks closed, clues as examples, full card to win.'],
            ['After the test', 'students write new clues for the terms most often missed.'],
        ]],
        ['Lab-friendly markers', [
            'Dried beans, paper clips or small squares of scrap paper are cheap and safe at lab tables. If cards sit in sheet protectors, students can mark with dry-erase pens and wipe them clean for the next class period.',
        ], []],
    ],
];
