<?php

// D452 Music bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The songs are named by title only: 50 hits from the 1960s to the 2020s that most adults in the USA know by ear.

return [
    'title' => 'Music Bingo Cards: Free Printable Song Bingo Generator',
    'description' => 'Free printable music bingo cards: 50 well-known song titles or your own playlist, up to 100 cards, every one different, with a host\'s sheet. No sign-up.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Music Bingo Cards',
    'lead' => 'Song titles in place of numbers: play a few seconds of each song and guests mark the ones they know. Use the 50 hits in the box or paste your own playlist.',
    'start' => 'party-hits',
    'count' => 30,
    'first' => [],
    'lists' => [
        'party-hits' => ['Party hits', ['Bohemian Rhapsody', 'Dancing Queen', 'Sweet Caroline', 'Don\'t Stop Believin\'', 'Billie Jean',
            'Livin\' on a Prayer', 'I Will Survive', 'Respect', 'Hey Jude', 'Y.M.C.A.', 'September', 'Uptown Funk', 'Happy', 'Shake It Off',
            'Rolling in the Deep', 'I Wanna Dance with Somebody', 'Girls Just Want to Have Fun', 'Sweet Home Alabama', 'Hotel California',
            'Stayin\' Alive', 'Twist and Shout', 'Brown Eyed Girl', 'Sweet Child o\' Mine', 'Take On Me', 'Eye of the Tiger', 'Africa',
            'Wonderwall', 'Mr. Brightside', 'Hey Ya!', 'Crazy in Love', 'Old Town Road', 'Shape of You', 'Bad Guy', 'Levitating', 'Firework',
            'Thriller', 'Purple Rain', 'Imagine', 'Stand by Me', 'My Girl', 'Footloose', 'Macarena', 'Wannabe', 'I Want It That Way', 'Yeah!',
            'Call Me Maybe', 'Single Ladies', 'Dancing in the Dark', 'Walking on Sunshine', 'Don\'t Stop Me Now'], 'Music Bingo'],
        'instruments' => ['Musical instruments', ['Piano', 'Guitar', 'Violin', 'Cello', 'Flute', 'Clarinet', 'Trumpet', 'Trombone', 'Tuba',
            'Saxophone', 'Drums', 'Harp', 'Banjo', 'Ukulele', 'Harmonica', 'Accordion', 'Xylophone', 'Tambourine', 'Triangle', 'Maracas',
            'Cymbals', 'Bass guitar', 'Organ', 'Oboe', 'French horn', 'Recorder', 'Bongos', 'Mandolin', 'Bagpipes', 'Keyboard'], 'Instrument Bingo'],
    ],
    'steps' => [
        ['Before the night', [
            'The 50 party hits are already in the box. To use your own songs, delete them and paste your playlist, one title per line.',
            'Build a playlist with exactly the songs on the cards and switch shuffle on. Set the number of cards to the number of players or teams.',
            'Press Print. The host\'s sheet with every song comes after the cards: keep it by the speaker.',
        ]],
        ['Running a round', [
            'Play 20 to 30 seconds of a song, without saying its name. Players who recognize it mark the title on their card.',
            'Tick the song on the host\'s sheet, then move to the next one.',
            'When someone shouts "Bingo!", read their line back against your ticked songs before you hand over the prize.',
        ]],
    ],
    'faq' => [
        ['How does music bingo work?',
            'Every player has a card with song titles in the squares. The host plays a short clip of each song in a random order, and players mark the title if it is on their card. The first to finish a row, column or diagonal wins the round. Nobody calls out numbers: the music is the caller.'],
        ['How many songs do I need for music bingo?',
            'A 5 × 5 card holds 24 songs plus the free space, so 40 to 60 songs in the list give every card a different mix and a round of about 30 to 45 minutes. The list on this page has 50. With fewer than 30 songs many players win at the same moment.'],
        ['How long should I play each song?',
            'Around 20 to 30 seconds, starting where the song is easy to know, which is often the chorus and not the first seconds. Shorter clips make the game harder; in a noisy bar give a little longer.'],
        ['Can I make music bingo cards with my own playlist?',
            'Yes. Clear the box and type or paste your song titles, one per line. Add the artist after the title if two songs share a name. The page then deals a different card for every player from your list.'],
        ['Do players need to know the song title?',
            'They need to match what they hear to a title on the card, so yes, which is why well-known songs work best. For a mixed crowd, choose hits from several decades so every age group has songs it knows.'],
        ['Is music bingo good for a fundraiser or a bar night?',
            'It is popular for both because it needs only a speaker, a playlist and printed cards, and people sing along. Sell cards at the door for a fundraiser, or play three short rounds with a different winning pattern each time on a bar night. If you play recorded music in a public place, check that the venue has its music license.'],
    ],
    'guide' => [
        ['Choosing songs people can name', [
            'The game is only fun if most players know most songs. Pick hits, not album tracks, and spread them over the decades: a few from the 1960s and 1970s for the older guests, the 1980s and 1990s for the middle, and recent ones for the young.',
            'Avoid two songs with nearly the same title, and songs known mainly by a line that is not the title. If you keep one, write the title the way people say it.',
        ], []],
        ['Themes for a music bingo night', [], [
            ['One decade', 'only the 1980s, or only the 2000s. Good for a birthday of someone born in that time.'],
            ['Movie and TV songs', 'theme songs and soundtrack hits; players mark the film or the show.'],
            ['Sing the next line', 'stop the clip in the middle and let the table sing on before anyone may mark the square.'],
            ['Instrument bingo for music class', 'choose the Musical instruments list and play the sound of each instrument; students mark the one they hear.'],
        ]],
        ['Winning patterns for more rounds', [
            'One printed card can last a whole evening if each round asks for a new pattern: a single line first, then the four corners, then an X, then the full card for the big prize. Give each player a pencil and have them use a new mark (a tick, a circle, a cross) each round.',
        ], []],
    ],
];
