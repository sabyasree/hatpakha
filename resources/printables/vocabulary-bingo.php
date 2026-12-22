<?php

// Vocabulary bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The opening list is general school words used across subjects (analyze, compare, evidence); the second list is
// words for talking about stories and poems. Teachers are expected to paste in their own unit words.

return [
    'title' => 'Vocabulary Bingo: Free Printable Word Cards',
    'description' => 'Free vocabulary bingo: paste your unit words or start from 48 school words like analyze, infer and evidence. Call the definition; students find the word.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Vocabulary Bingo Cards',
    'lead' => 'Review any word list as a game: paste the words from your unit, read out a definition, and students cover the word that fits it.',
    'start' => 'vocab-school',
    'count' => 30,
    'first' => [],
    'lists' => [
        'vocab-school' => ['School words', ['analyze', 'compare', 'contrast', 'describe', 'explain', 'predict', 'summarize', 'infer', 'conclude',
            'evidence', 'example', 'define', 'identify', 'estimate', 'observe', 'classify', 'sequence', 'cause', 'effect', 'main idea',
            'detail', 'opinion', 'fact', 'argue', 'support', 'evaluate', 'illustrate', 'organize', 'revise', 'edit', 'draft', 'source',
            'quote', 'paraphrase', 'context', 'synonym', 'antonym', 'prefix', 'suffix', 'root word', 'topic', 'theme', 'purpose',
            'audience', 'claim', 'reason', 'review', 'demonstrate'], 'Vocabulary Bingo'],
        'vocab-story' => ['Story and poem words', ['character', 'setting', 'plot', 'conflict', 'resolution', 'narrator', 'dialogue',
            'point of view', 'moral', 'hero', 'villain', 'chapter', 'stanza', 'rhyme', 'rhythm', 'simile', 'metaphor', 'alliteration',
            'personification', 'onomatopoeia', 'hyperbole', 'idiom', 'fiction', 'nonfiction', 'author', 'illustrator', 'title', 'climax',
            'flashback', 'mood', 'summary', 'symbol'], 'Story Words Bingo'],
    ],
    'steps' => [
        ['Put in your words', [
            'Select everything in the box and paste your own vocabulary list over it, one word per line. Or keep the School words that are there.',
            'Check the count under the box: 24 words fill a 5 × 5 card, 16 fill a 4 × 4 card. More words than squares means cards with different words on them.',
            'Type a title such as "Unit 4 Vocabulary", set the number of cards and print.',
        ]],
        ['Call by meaning', [
            'Before the game, write a short definition or clue beside each word on the caller\'s sheet.',
            'Read the clue, not the word. Students decide which word it describes and cover it.',
            'To win, a student reads each word in the line and gives its meaning or uses it in a sentence.',
        ]],
    ],
    'faq' => [
        ['How do you play vocabulary bingo?',
            'The cards hold the vocabulary words. The teacher reads a definition, a synonym or a sentence with the word missing, and students find and cover the word that fits. Because students must connect meaning to word on every call, one game reviews the whole list several times over.'],
        ['How many vocabulary words do I need?',
            'At least 24 for a 5 × 5 card with a free square, 16 for a 4 × 4 card and 8 for a 3 × 3 card. A weekly list of 10 to 15 words fits a 3 × 3 card well; a unit or semester review with 30 or more words fits 5 × 5.'],
        ['What clues can I call besides the definition?',
            'A synonym or an antonym, a sentence with a blank, an example ("guessing how many jelly beans are in a jar" for estimate), a picture held up, or the word in another language for language classes. Changing the kind of clue from round to round stops students from memorizing one fixed phrase.'],
        ['Can students make their own vocabulary bingo cards?',
            'Yes. Print the caller\'s sheet as a word bank and give students a blank grid to copy words into, wherever they like. Copying the words is spelling practice. The printed cards from this page are quicker when time is short and are certain to be different.'],
        ['Does vocabulary bingo work for science and social studies?',
            'It works for any subject with terms to learn. Paste the unit\'s key terms into the box and call by definition or by pointing to a diagram. For social studies, call the event and let students find the person, place or date.'],
        ['What are the words in the School words list?',
            'They are 48 words students meet in directions and questions across subjects: analyze, compare, contrast, infer, summarize, evidence, claim and others. Students who know exactly what these words ask them to do find it easier to answer test and homework questions in every class.'],
    ],
    'guide' => [
        ['The clue is where the learning happens', [
            'If you read out the word itself, students only match letters, which a much younger child could do. Read the meaning and they must recall the word. Prepare the clues before the lesson and write them on the caller\'s sheet, because good definitions are hard to invent on the spot.',
            'Better still, let students write the clues. Give each pair three words from the list a day ahead and ask for a one-sentence clue for each. On game day the pairs take turns calling their own clues.',
        ], []],
        ['Vocabulary bingo across the week', [], [
            ['Monday', 'introduce the words; call the word itself and show its definition, so students just get to know the list.'],
            ['Midweek', 'call definitions; allow notebooks open.'],
            ['Before the quiz', 'call sentences with a blank, notebooks closed.'],
            ['Unit review', 'combine several weeks of lists in the box for a 5 × 5 game.'],
        ]],
        ['Words with more than one meaning', [
            'Some words on a list have two meanings, as draft and review do. Decide which meaning your clue points to and say so if students raise it. A disagreement about whether a clue fits two words on the card is worth stopping the game for: it shows who understands the difference.',
        ], []],
    ],
];
