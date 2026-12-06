<?php

// D393: study page for "Stopping by Woods on a Snowy Evening" (Robert Frost, 1923). The text is Project Gutenberg
// eBook #58611, "New Hampshire: A Poem with Notes and Grace Notes" (Henry Holt, 1923), copied word for word;
// Gutenberg's two-space indent is removed, in tests/fixtures/classics/stopping-by-woods-analysis.txt as well.
// (Gutenberg's heading for the poem reads "Stopping by Woods on Snowy Evening"; its table of contents and later
// printing say "on a Snowy Evening", the title used here.)

return [
    'text' => <<<'TEXT'
Whose woods these are I think I know.
His house is in the village though;
He will not see me stopping here
To watch his woods fill up with snow.

My little horse must think it queer
To stop without a farmhouse near
Between the woods and frozen lake
The darkest evening of the year.

He gives his harness bells a shake
To ask if there is some mistake.
The only other sound's the sweep
Of easy wind and downy flake.

The woods are lovely, dark and deep,
But I have promises to keep,
And miles to go before I sleep,
And miles to go before I sleep.
TEXT,
    'source' => 'Project Gutenberg eBook #58611, New Hampshire by Robert Frost (1923)',
    'about' => '"Stopping by Woods on a Snowy Evening" is a poem by Robert Frost (1874–1963), published in his book New Hampshire in 1923. The book won the Pulitzer Prize for Poetry in 1924, the first of Frost\'s four Pulitzer Prizes. The poem has four stanzas of four lines and tells a very small story: a traveler stops his horse at night to watch snow falling in the woods, then goes on. Its quiet ending, with its repeated last line, is one of the best known in American poetry.',
    'summary' => [
        'A traveler with a little horse stops beside some woods on a snowy evening. He thinks he knows who owns the woods, but the owner lives in the village and will not see him stopping there to watch the snow.',
        'His little horse finds it strange to stop where there is no farmhouse, between the woods and a frozen lake, on "the darkest evening of the year". The horse shakes its harness bells as if to ask whether something is wrong. Apart from the bells, the only sound is the soft wind and the falling snow.',
        'The speaker finds the woods "lovely, dark and deep" and is tempted to stay. But he has "promises to keep" and a long way to go before he can sleep, so he must move on. The last line is said twice, which slows the poem down and makes "sleep" feel heavier, as if it could mean more than a night\'s rest.',
    ],
    'lines' => [
        ['Whose woods these are I think I know. His house is in the village though;', 'The speaker thinks he knows who owns the woods. The owner lives in the village, away from here.'],
        ['He will not see me stopping here To watch his woods fill up with snow.', 'No one will see him stop. The moment is private: just the speaker, the woods and the snow.'],
        ['My little horse must think it queer To stop without a farmhouse near', '"Queer" here means strange. The horse expects to stop only at a farm, so this stop makes no practical sense.'],
        ['Between the woods and frozen lake The darkest evening of the year.', 'The setting is cold, dark and lonely. "The darkest evening of the year" may be the winter solstice, the longest night, or simply a very dark night.'],
        ['He gives his harness bells a shake To ask if there is some mistake.', 'The horse shakes its bells, as if asking why they have stopped. The horse stands for the practical, everyday world.'],
        ['The only other sound\'s the sweep Of easy wind and downy flake.', 'Everything else is quiet: just a gentle wind and soft ("downy", like feathers) snowflakes.'],
        ['The woods are lovely, dark and deep,', 'The speaker is drawn to the woods. They are beautiful, but also dark and deep, words that suggest rest, mystery and perhaps danger.'],
        ['But I have promises to keep,', 'The turn of the poem: duties and other people pull him back to his life.'],
        ['And miles to go before I sleep, And miles to go before I sleep.', 'He has a long way to go before he can rest. Said once, it is about tonight\'s journey. Repeated, it can also be read as being about life: much to do before the final "sleep" of death. The poem does not say which; it allows both.'],
    ],
    'characters' => [],
    'themes' => [
        ['Duty and desire', 'The speaker wants to stay and watch the woods, but his "promises" call him on. The poem sets the pull of quiet beauty against the duties of life.'],
        ['Nature\'s beauty and stillness', 'The snow, the dark woods and the near silence create a calm, almost magical moment away from the village and its owners.'],
        ['Solitude', 'No one sees him; even the owner is far away. The poem is about a private moment that only the speaker (and his horse) share.'],
        ['Rest, and perhaps death', 'Many readers see "sleep" and the "dark and deep" woods as hints of death or of giving up. The poem never says so directly, and the speaker chooses to keep going.'],
    ],
    'devices' => [
        ['Rhyme scheme (chain rhyme)', 'The stanzas rhyme AABA, BBCB, CCDC, DDDD. The third line of each stanza sets up the rhyme of the next stanza ("here" leads to "queer", "near", "year"), linking the stanzas like a chain. The last stanza uses one rhyme for all four lines.'],
        ['Meter', 'Every line is iambic tetrameter: four beats, da-DUM da-DUM da-DUM da-DUM ("whose WOODS these ARE i THINK i KNOW"). The steady rhythm is like the horse\'s walk.'],
        ['Repetition', '"And miles to go before I sleep" is repeated as the last two lines, which slows the ending and invites a deeper meaning.'],
        ['Personification', 'The horse "must think it queer" and shakes its bells "to ask if there is some mistake", as if it had human thoughts.'],
        ['Imagery and sound', '"The sweep / Of easy wind and downy flake": soft "s" and "w" sounds imitate the hush of falling snow.'],
        ['Symbolism', 'The woods can stand for rest or escape, the "promises" for duty, and the journey for life itself.'],
    ],
    'qa' => [
        ['What is the meaning of "Stopping by Woods on a Snowy Evening"?', 'A traveler stops to watch snow falling in quiet woods and is tempted to stay, but he remembers his duties ("promises to keep") and goes on. The poem is about the pull between a moment of beauty and rest, and the responsibilities of life.'],
        ['Why is the last line repeated?', 'The repetition of "And miles to go before I sleep" slows the ending and changes how the line feels. The first time it is about the journey home; the second time it can also mean the rest of his life before the final "sleep" of death. Frost leaves both meanings open.'],
        ['Is "Stopping by Woods on a Snowy Evening" about death?', 'Some readers think so, because of the "dark and deep" woods, "the darkest evening of the year" and the word "sleep". The poem never says this directly. Either way, the speaker chooses to keep his promises and continue.'],
        ['What is the rhyme scheme?', 'AABA BBCB CCDC DDDD. The unrhymed third line of each stanza gives the main rhyme of the next stanza, and the last stanza rhymes on one sound: deep, keep, sleep, sleep.'],
        ['What does the horse represent?', 'The horse thinks it "queer" to stop where there is no farmhouse and shakes its bells "to ask if there is some mistake". It stands for practical, everyday sense, which reminds the speaker that he should not stay.'],
        ['Who owns the woods?', 'The poem does not name him. The speaker says "Whose woods these are I think I know" and that the owner\'s "house is in the village", so he will not see the speaker stopping.'],
        ['When was the poem published?', 'It was published in Robert Frost\'s book New Hampshire in 1923. The book won the Pulitzer Prize for Poetry in 1924.'],
    ],
    'quiz' => [
        ['Where does the owner of the woods live?', ['In the woods', 'In the village', 'On a farm by the lake', 'The poem does not say'], 1, '"His house is in the village though."'],
        ['What are the woods filling up with?', ['Leaves', 'Rain', 'Snow', 'Darkness'], 2, '"To watch his woods fill up with snow."'],
        ['Why does the horse think it is queer to stop?', ['It is hungry', 'There is no farmhouse near', 'It is afraid of the lake', 'It wants to go home'], 1, '"To stop without a farmhouse near."'],
        ['What lies beside the woods?', ['A river', 'A frozen lake', 'A church', 'A road sign'], 1, '"Between the woods and frozen lake."'],
        ['How does the horse "ask if there is some mistake"?', ['It neighs', 'It stamps its foot', 'It shakes its harness bells', 'It turns around'], 2, '"He gives his harness bells a shake / To ask if there is some mistake."'],
        ['Besides the bells, what is the only other sound?', ['The owner calling', 'The sweep of easy wind and downy flake', 'Church bells', 'A dog barking'], 1, '"The only other sound\'s the sweep / Of easy wind and downy flake."'],
        ['Which three words describe the woods in the last stanza?', ['Cold, dark and quiet', 'Lovely, dark and deep', 'Old, tall and still', 'Deep, white and silent'], 1, '"The woods are lovely, dark and deep."'],
        ['Why can\'t the speaker stay?', ['The horse runs away', 'It is too cold', 'He has promises to keep', 'The owner arrives'], 2, '"But I have promises to keep."'],
        ['Which line is repeated at the end?', ['Whose woods these are I think I know', 'The darkest evening of the year', 'And miles to go before I sleep', 'The woods are lovely, dark and deep'], 2, 'The last two lines are both "And miles to go before I sleep."'],
        ['What is the meter of the poem?', ['Iambic pentameter', 'Iambic tetrameter', 'Trochaic octameter', 'Free verse'], 1, 'Each line has four iambs: four beats of da-DUM.'],
    ],
];
