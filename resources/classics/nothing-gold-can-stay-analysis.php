<?php

// D393: study page for "Nothing Gold Can Stay" (Robert Frost, 1923). The text is Project Gutenberg eBook #58611,
// "New Hampshire: A Poem with Notes and Grace Notes" (Henry Holt, 1923), copied word for word; Gutenberg's two-space
// indent is removed, in tests/fixtures/classics/nothing-gold-can-stay-analysis.txt as well.

return [
    'text' => <<<'TEXT'
Nature's first green is gold,
Her hardest hue to hold.
Her early leaf's a flower;
But only so an hour.
Then leaf subsides to leaf.
So Eden sank to grief,
So dawn goes down to day.
Nothing gold can stay.
TEXT,
    'source' => 'Project Gutenberg eBook #58611, New Hampshire by Robert Frost (1923)',
    'about' => '"Nothing Gold Can Stay" is an eight-line poem by Robert Frost (1874–1963), published in his book New Hampshire in 1923, which won the Pulitzer Prize for Poetry in 1924. In a few short lines it moves from the first color of spring leaves to the Garden of Eden and the dawn, to say that the most precious things do not last. Many students first meet it in S. E. Hinton\'s novel The Outsiders (1967), where Ponyboy recites it to Johnny.',
    'summary' => [
        'In early spring, the first buds and leaves of many trees look golden rather than green. Frost says this first "green" is gold, and that it is nature\'s "hardest hue to hold": it does not last.',
        'For a short time a new leaf is as beautiful as a flower, "but only so an hour". Then it settles into an ordinary leaf, one leaf after another.',
        'The poem widens this small fact into a rule: in the same way, the Garden of Eden "sank to grief" when innocence was lost, and the golden light of dawn turns into ordinary day. The last line sums it up: "Nothing gold can stay." The most beautiful and precious moments, like youth and innocence, are always brief.',
    ],
    'lines' => [
        ['Nature\'s first green is gold,', 'The first buds and leaves of spring often have a golden or yellow-green color before they turn fully green. The first stage of anything is its most precious.'],
        ['Her hardest hue to hold.', 'Nature (called "her") cannot keep this color for long. "Hue" means color.'],
        ['Her early leaf\'s a flower; But only so an hour.', 'A new leaf is as lovely as a flower, but only for a very short time ("an hour" means a brief while, not exactly sixty minutes).'],
        ['Then leaf subsides to leaf.', '"Subsides" means sinks or settles down. The special early leaf becomes just an ordinary leaf.'],
        ['So Eden sank to grief,', 'In the Bible, Adam and Eve lose the perfect Garden of Eden. In the same way, every first perfect state gives way to sorrow.'],
        ['So dawn goes down to day.', 'The golden light of sunrise turns into plain daylight. "Goes down" is surprising, because the sun is rising: the beauty is going down even as the day goes on.'],
        ['Nothing gold can stay.', 'The conclusion: everything precious and beautiful is short-lived. The title repeats this line.'],
    ],
    'characters' => [],
    'themes' => [
        ['Everything beautiful is brief', 'From a spring leaf to the dawn, the poem shows that the best moments do not last.'],
        ['Loss of innocence', 'The mention of Eden links the fading gold to the fall of humanity: youth and innocence are lost as time passes.'],
        ['The cycle of nature', 'Leaves, days and seasons change in a steady pattern. Change is natural, even when it is sad.'],
        ['Youth', 'Many readers take the golden first green as a picture of youth. This is how the poem is used in The Outsiders, where Johnny tells Ponyboy to "stay gold".'],
    ],
    'devices' => [
        ['Rhyming couplets', 'The eight lines rhyme in pairs, AABBCCDD: gold/hold, flower/hour, leaf/grief, day/stay.'],
        ['Meter', 'The lines are short, with three beats each (mostly iambic trimeter: "her HARD-est HUE to HOLD"). The short lines match the subject: everything is over quickly.'],
        ['Paradox', '"Nature\'s first green is gold" seems to contradict itself; it makes sense when we picture the golden color of the first spring buds.'],
        ['Alliteration', '"Her hardest hue to hold" repeats the "h" sound; "dawn goes down to day" repeats "d".'],
        ['Allusion', '"So Eden sank to grief" refers to the Garden of Eden in the Book of Genesis.'],
        ['Symbolism', 'Gold stands for what is precious, new and pure: spring, dawn, youth, innocence.'],
        ['Personification', 'Nature is "her", as if a woman trying and failing to "hold" her colors.'],
    ],
    'qa' => [
        ['What is the meaning of "Nothing Gold Can Stay"?', 'The poem says that the most precious and beautiful things, like the first golden leaves of spring, the dawn and innocence, never last. Everything "gold" turns ordinary with time.'],
        ['Why does Frost say "Nature\'s first green is gold"?', 'In early spring the first buds and leaves of many trees look gold or yellow-green before they turn fully green. Frost uses this real color to say that the first stage of something is the most precious.'],
        ['What does "So Eden sank to grief" mean?', 'It refers to the Garden of Eden in the Bible, where Adam and Eve lived in a perfect state and then lost it. Like the golden leaf, paradise and innocence could not last.'],
        ['What is the rhyme scheme of "Nothing Gold Can Stay"?', 'It rhymes in couplets, AABBCCDD: gold and hold, flower and hour, leaf and grief, day and stay.'],
        ['How is "Nothing Gold Can Stay" used in The Outsiders?', 'In S. E. Hinton\'s novel The Outsiders (1967), Ponyboy recites the poem to Johnny. Later, in a letter, Johnny tells Ponyboy to "stay gold", meaning to keep his goodness and innocence.'],
        ['How many lines does "Nothing Gold Can Stay" have?', 'Eight lines, each with three beats, in four rhyming pairs. It is one of Robert Frost\'s shortest well-known poems.'],
    ],
    'quiz' => [
        ['According to the poem, what color is nature\'s first green?', ['Silver', 'Gold', 'Brown', 'Bright green'], 1, 'The first line: "Nature\'s first green is gold."'],
        ['What is nature\'s "hardest hue to hold"?', ['The red of autumn', 'The first gold', 'The white of snow', 'The blue of the sky'], 1, 'The gold is "Her hardest hue to hold": it fades soonest.'],
        ['For how long is the early leaf a flower?', ['A season', 'A day', 'Only so an hour', 'A year'], 2, '"Her early leaf\'s a flower; / But only so an hour."'],
        ['What happens to the leaf next?', ['It falls', 'Leaf subsides to leaf', 'It turns red', 'It becomes a flower'], 1, '"Then leaf subsides to leaf": it becomes an ordinary leaf.'],
        ['What "sank to grief"?', ['Eden', 'The sun', 'The garden of the speaker', 'The forest'], 0, '"So Eden sank to grief" refers to the Garden of Eden.'],
        ['What does dawn go down to?', ['Night', 'Evening', 'Day', 'Darkness'], 2, '"So dawn goes down to day."'],
        ['What is the rhyme scheme?', ['ABAB CDCD', 'AABBCCDD', 'ABBA ABBA', 'No rhyme'], 1, 'The poem is four rhyming couplets.'],
        ['What does the poem compare the early leaf to?', ['A jewel', 'A star', 'A flower', 'A bird'], 2, '"Her early leaf\'s a flower."'],
        ['Which word in the poem means "color"?', ['Hue', 'Gold', 'Leaf', 'Grief'], 0, '"Her hardest hue to hold": a hue is a color.'],
    ],
];
