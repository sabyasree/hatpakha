<?php

// D393: study page for "The Road Not Taken" (Robert Frost, 1916). The text is Project Gutenberg eBook #29345,
// "Mountain Interval" (Henry Holt, 1916), copied word for word; Gutenberg's two-space indent and its _underscore_
// italics markers are removed (the book prints the whole poem in italics), in
// tests/fixtures/classics/the-road-not-taken-analysis.txt as well. "I--" is the plain-text file's dash; the page shows it as "—".

return [
    'text' => <<<'TEXT'
Two roads diverged in a yellow wood,
And sorry I could not travel both
And be one traveler, long I stood
And looked down one as far as I could
To where it bent in the undergrowth;

Then took the other, as just as fair,
And having perhaps the better claim,
Because it was grassy and wanted wear;
Though as for that the passing there
Had worn them really about the same,

And both that morning equally lay
In leaves no step had trodden black.
Oh, I kept the first for another day!
Yet knowing how way leads on to way,
I doubted if I should ever come back.

I shall be telling this with a sigh
Somewhere ages and ages hence:
Two roads diverged in a wood, and I--
I took the one less traveled by,
And that has made all the difference.
TEXT,
    'source' => 'Project Gutenberg eBook #29345, Mountain Interval by Robert Frost (1916)',
    'about' => '"The Road Not Taken" is a poem by Robert Frost (1874–1963). It was first published in The Atlantic Monthly in August 1915 and became the opening poem of his book Mountain Interval in 1916. It has four stanzas of five lines each. It is one of the most quoted poems in American literature, and also one of the most often misread: the famous last lines are usually taken as praise for choosing the unusual path, but the poem itself says the two roads were really about the same.',
    'summary' => [
        'A traveler comes to a place in a yellow, autumn wood where the road splits in two. He is sorry he cannot take both, so he stands for a long time looking down one road as far as he can see, to where it bends out of sight.',
        'He takes the other road, which seems just as good and perhaps a little better, because it was grassy and looked less used. But he immediately admits that this difference was not real: people passing had worn both roads "really about the same", and that morning both lay under fresh leaves that no one had stepped on.',
        'He tells himself he will come back for the first road another day, but he already doubts it, because one way leads on to another and people rarely return.',
        'In the last stanza he imagines himself far in the future, telling this story "with a sigh". In that future telling he will say he took the road "less traveled by" and that it "made all the difference". The joke and the sadness of the poem are that the older man will tell a neater story than what really happened: the roads were equal, and the choice only seems important when he looks back on it.',
    ],
    'lines' => [
        ['Two roads diverged in a yellow wood,', 'A road splits in two in a wood whose leaves have turned yellow: it is autumn. "Diverged" means went in different directions.'],
        ['And sorry I could not travel both And be one traveler, long I stood', 'He is one person, so he cannot take both roads. He stands for a long time, unable to decide. The regret begins before the choice is even made.'],
        ['And looked down one as far as I could To where it bent in the undergrowth;', 'He tries to see where the first road goes, but it bends into the bushes. He cannot know the future of either path.'],
        ['Then took the other, as just as fair, And having perhaps the better claim, Because it was grassy and wanted wear;', 'He picks the second road, which is "just as fair" (just as good). It may have "the better claim" because it was grassy and "wanted wear", meaning it seemed to need walking on, as if fewer people had used it.'],
        ['Though as for that the passing there Had worn them really about the same,', 'The key correction: in fact, people passing had worn the two roads "really about the same". The difference he used to choose was small or imagined.'],
        ['And both that morning equally lay In leaves no step had trodden black.', 'That morning both roads were covered with fresh leaves that no one had stepped on and turned dark. Again, the roads were equal.'],
        ['Oh, I kept the first for another day! Yet knowing how way leads on to way, I doubted if I should ever come back.', 'He tells himself he will try the first road another time, then admits he probably never will: each choice leads to more choices, and people seldom go back to where they started.'],
        ['I shall be telling this with a sigh Somewhere ages and ages hence:', 'The poem jumps to the future. Years from now he will tell this story "with a sigh". The poem does not say whether the sigh is of satisfaction, regret or simple nostalgia; readers argue about it.'],
        ['Two roads diverged in a wood, and I-- I took the one less traveled by, And that has made all the difference.', 'This is what he will say in the future: that he chose the road "less traveled by" and that it changed his life. But the poem has already told us the roads were about the same. The famous line is the story he will tell, not a plain fact, and the poem quietly shows how people turn ordinary choices into a meaningful life story.'],
    ],
    'characters' => [],
    'themes' => [
        ['Choice and its limits', 'A person can take only one road, so every choice means giving something up. The speaker regrets this before he even chooses.'],
        ['How we tell our own story', 'The last stanza is about the future retelling, not the choice itself. Looking back, people give their decisions more meaning than they had at the time. The poem shows this gap between what happened (two roads "about the same") and what will be said ("less traveled by").'],
        ['Regret and the unknown', 'He cannot see where either road goes, and he knows he will probably never come back to try the other one. The poem is about the paths we never find out about.'],
        ['Individualism, and the misreading', 'The poem is often read as praise for choosing the unusual path, and it is used that way in speeches and graduation cards. A careful reading shows the poem is more doubtful: the speaker only says he will claim that later.'],
    ],
    'devices' => [
        ['Extended metaphor', 'The two roads stand for choices in life. The whole poem is built on this one picture.'],
        ['Rhyme scheme', 'Each five-line stanza rhymes ABAAB: "wood", "both", "stood", "could", "undergrowth".'],
        ['Meter', 'The lines have four main beats each (mostly iambic tetrameter: "Two ROADS di-VERGED in a YEL-low WOOD"), with many extra syllables, which makes the poem sound like natural speech.'],
        ['Imagery', '"A yellow wood", the road that "bent in the undergrowth", "leaves no step had trodden black": simple pictures of an autumn morning.'],
        ['Repetition', '"Two roads diverged" opens the first and last stanzas, so the ending looks back at the beginning. "Ages and ages" stretches time.'],
        ['Irony', 'The speaker says the roads were "really about the same", then imagines himself saying he took the one "less traveled by". The difference between the two statements is the poem\'s quiet irony.'],
        ['Dash (caesura)', 'The break after "and I—" at the end of the third line of the last stanza makes the speaker pause, as if he is choosing how to tell the story.'],
    ],
    'qa' => [
        ['What is the main message of "The Road Not Taken"?', 'The poem is about making a choice without knowing where it leads, and about how we later tell the story of that choice. The two roads were "really about the same", but the speaker expects that, years later, he will say he took the one "less traveled by" and that it "made all the difference".'],
        ['Is "The Road Not Taken" about taking the less traveled road?', 'Not simply. That is the famous reading, but the poem says the roads were worn "really about the same" and both lay in untouched leaves that morning. The line "I took the one less traveled by" is what the speaker imagines saying "ages and ages hence", so the poem is as much about how people describe their choices as about the choice itself.'],
        ['Why will the speaker tell the story "with a sigh"?', 'The poem does not say. The sigh could be regret for the road he never took, satisfaction with his life, or just the feeling of an old man remembering. Its meaning is left open, which is why readers still argue about the poem.'],
        ['What do the two roads symbolize?', 'They stand for two choices in life. A person can follow only one, and each choice leads to other choices ("way leads on to way"), so it is rarely possible to go back and try the other.'],
        ['What is the rhyme scheme of "The Road Not Taken"?', 'Each of the four five-line stanzas rhymes ABAAB. In the first stanza the rhymes are wood, stood, could (A) and both, undergrowth (B).'],
        ['When was "The Road Not Taken" written and published?', 'It was first published in The Atlantic Monthly in August 1915 and then as the first poem of Robert Frost\'s book Mountain Interval in 1916.'],
        ['What season is it in the poem?', 'Autumn. The wood is "yellow" and the roads are covered with fallen leaves that "no step had trodden black".'],
        ['Does the speaker plan to come back for the other road?', 'He says "I kept the first for another day!", but in the next lines he doubts he will ever return, "knowing how way leads on to way".'],
    ],
    'quiz' => [
        ['What color is the wood where the roads diverge?', ['Green', 'Yellow', 'Dark', 'Snowy white'], 1, 'The first line says "Two roads diverged in a yellow wood": the leaves have turned, so it is autumn.'],
        ['Why does the speaker stand there for a long time?', ['He is lost', 'He is waiting for a friend', 'He is sorry he cannot travel both roads', 'He is tired'], 2, '"And sorry I could not travel both / And be one traveler, long I stood": he cannot take both and finds it hard to choose.'],
        ['What does he see when he looks down the first road?', ['A house', 'It bends into the undergrowth', 'A river', 'Another traveler'], 1, 'He looked "as far as I could / To where it bent in the undergrowth": he cannot see where it goes.'],
        ['Why might the second road have "the better claim"?', ['It was shorter', 'It was grassy and wanted wear', 'It went downhill', 'It led to town'], 1, '"Because it was grassy and wanted wear": it looked as if it needed walking on.'],
        ['How worn were the two roads, according to the poem?', ['The first was much more worn', 'The second was much more worn', 'Really about the same', 'Neither had ever been used'], 2, '"Had worn them really about the same": the difference he chose by was small.'],
        ['What covered both roads that morning?', ['Snow', 'Leaves no step had trodden black', 'Mud', 'Grass'], 1, '"And both that morning equally lay / In leaves no step had trodden black."'],
        ['What does the speaker doubt?', ['That he chose well', 'That he should ever come back', 'That the wood is real', 'That anyone will believe him'], 1, '"Yet knowing how way leads on to way, / I doubted if I should ever come back."'],
        ['How will the speaker tell this story in the future?', ['With a laugh', 'With a sigh', 'In a letter', 'He will never tell it'], 1, '"I shall be telling this with a sigh / Somewhere ages and ages hence."'],
        ['What is the rhyme scheme of each stanza?', ['AABBA', 'ABABA', 'ABAAB', 'ABCDE'], 2, 'For example wood, both, stood, could, undergrowth: A B A A B.'],
        ['In the future, which road will the speaker say he took?', ['The one more traveled by', 'The one less traveled by', 'The road back home', 'Both roads'], 1, '"I took the one less traveled by, / And that has made all the difference": this is the story he expects to tell, though the roads were really about the same.'],
    ],
];
