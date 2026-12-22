<?php

// Music class bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// For the music room: 24 instruments and 24 words of notation and ensemble in the opening list, and a second list
// of Italian tempo and dynamics terms with their standard meanings (forte = loud, adagio = slow).

return [
    'title' => 'Music Class Bingo: Instruments & Music Terms',
    'description' => 'Free printable bingo for music class: 24 instruments and 24 music words such as treble clef, quarter note and tempo, plus dynamics and tempo terms.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Music Class Bingo Cards',
    'lead' => 'For the elementary music room: instruments from piano to tambourine and the words of reading music, from treble clef to quarter note, called by name, by sound or by a symbol on the board.',
    'start' => 'music-room',
    'count' => 30,
    'first' => [],
    'lists' => [
        'music-room' => ['Instruments and music words', ['Piano', 'Guitar', 'Violin', 'Cello', 'Flute', 'Clarinet', 'Trumpet', 'Trombone', 'Tuba',
            'Saxophone', 'Snare drum', 'Bass drum', 'Xylophone', 'Triangle', 'Tambourine', 'Maracas', 'Recorder', 'Harp', 'Ukulele',
            'Cymbals', 'Hand bells', 'Rhythm sticks', 'Oboe', 'French horn', 'Beat', 'Rhythm', 'Melody', 'Harmony', 'Tempo', 'Forte',
            'Crescendo', 'Staff', 'Treble clef', 'Bass clef', 'Quarter note', 'Half note', 'Whole note', 'Eighth note', 'Rest', 'Measure',
            'Bar line', 'Repeat sign', 'Sharp', 'Flat', 'Conductor', 'Choir', 'Solo', 'Duet'], 'Music Class Bingo'],
        'music-terms' => ['Dynamics and tempo terms', ['Forte', 'Piano (soft)', 'Mezzo forte', 'Mezzo piano', 'Fortissimo', 'Pianissimo',
            'Crescendo', 'Decrescendo', 'Allegro', 'Adagio', 'Andante', 'Presto', 'Largo', 'Staccato', 'Legato', 'Fermata', 'Accent',
            'Tempo', 'Dynamics', 'Pitch', 'Scale', 'Chord', 'Octave', 'Time signature', 'Key signature', 'Tie', 'Slur', 'Coda', 'Verse',
            'Chorus', 'Round', 'Ostinato'], 'Music Terms Bingo'],
    ],
    'steps' => [
        ['Get the cards ready', [
            'The instruments and music words are in the box. Delete the ones your classes have not met, and add the instruments you keep in your own room.',
            'Music teachers see many classes: print one set of 30 cards on card stock and reuse it all week.',
            'Print the caller\'s sheet too, and cut it into slips.',
        ]],
        ['Play in the music room', [
            'Draw a slip. Say the word, play the instrument, or draw the symbol on the board.',
            'Students cover the matching square.',
            'The winner names each covered square and, for a symbol or a term, says what it tells a musician to do.',
        ]],
    ],
    'faq' => [
        ['How do you play bingo in music class?',
            'Students have cards with instruments and music words. The teacher calls by saying the word, by playing a recording or a real instrument, or by drawing a symbol such as a treble clef or a quarter note on the board. Students cover what they hear or see. The first full line wins after the student explains the squares.'],
        ['What is instrument bingo?',
            'A listening game. The teacher plays the sound of an instrument, live or recorded, without showing it, and students cover the instrument they think they heard. Start with sounds that are far apart, such as tuba and flute, before asking students to tell a clarinet from an oboe.'],
        ['How do I use bingo to teach music symbols?',
            'Draw the symbol on the board without naming it: a treble clef, a sharp, a repeat sign, a quarter note. Students find its name on their card. For note values, clap or play the rhythm in place of drawing it and ask which note lasts that long.'],
        ['What do the Italian music terms mean?',
            'Forte means loud and piano means soft; fortissimo and pianissimo mean very loud and very soft; mezzo forte and mezzo piano are medium loud and medium soft. Crescendo is getting louder, decrescendo getting softer. For speed, largo and adagio are slow, andante is a walking pace, allegro is fast and presto is very fast. Staccato is short and detached; legato is smooth and connected.'],
        ['What grades can play music class bingo?',
            'Kindergarten to second grade can play with classroom instruments only, on 3 × 3 cards, called by sound. Third to fifth grade can use the full opening list. The Dynamics and tempo terms list suits upper elementary and beginning band, choir and orchestra.'],
        ['Is music bingo a good plan for a substitute teacher?',
            'Yes. A substitute who does not read music can still call the words from the caller\'s sheet, and students explain the terms to win. Leave the printed cards, counters and the sheet in the sub folder with a note on which list each grade uses.'],
    ],
    'guide' => [
        ['Call with sound, not only words', [
            'Music class is the one room where a bingo call can be a sound. Play four beats on the tambourine behind a screen. Sing a phrase forte, then the same phrase softly, and ask which word describes the first. Play a scale and stop; play a chord and stop. Students who cover the right square have used their ears, which is the skill the lesson is for.',
        ], []],
        ['The instrument families on the card', [], [
            ['Strings', 'violin, cello, harp, guitar and ukulele: sound comes from strings that are bowed or plucked.'],
            ['Woodwinds', 'flute, clarinet, oboe, saxophone and recorder: the player blows across an opening or through a reed.'],
            ['Brass', 'trumpet, trombone, tuba and French horn: the player buzzes the lips into a metal mouthpiece.'],
            ['Percussion', 'drums, xylophone, triangle, tambourine, maracas, cymbals and rhythm sticks: struck, shaken or scraped.'],
        ]],
        ['A family round', [
            'For a quick variation, call a family and not an instrument: "any brass instrument". Each student may cover one square that fits. Students with several brass instruments on the card must choose, and the choice changes which line they are building. The saxophone is a good test: it is made of metal but uses a reed, so it belongs with the woodwinds.',
        ], []],
    ],
];
