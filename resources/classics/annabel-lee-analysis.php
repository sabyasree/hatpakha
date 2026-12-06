<?php

// D393: study page for "Annabel Lee" (Edgar Allan Poe, 1849). The text is "The Works of the Late Edgar Allan Poe", vol. II
// (New York: Redfield, 1859), pp. 27–28, as transcribed and proofread twice on Wikisource
// (en.wikisource.org/wiki/The_Works_of_the_Late_Edgar_Allan_Poe_(1859)/Volume_2/Annabel_Lee), copied word for word with the
// wiki's layout markup, small capitals and italics removed; tests/fixtures/classics/annabel-lee-analysis.txt holds the
// same text. The variant readings named in 'note' are those of Gutenberg eBook #10031 (The Complete Poetical Works).

return [
    'text' => <<<'TEXT'
It was many and many a year ago,
In a kingdom by the sea,
That a maiden there lived whom you may know
By the name of Annabel Lee;
And this maiden she lived with no other thought
Than to love and be loved by me.

I was a child and she was a child,
In this kingdom by the sea:
But we loved with a love that was more than love—
I and my Annabel Lee;
With a love that the winged seraphs of heaven
Coveted her and me.

And this was the reason that, long ago,
In this kingdom by the sea,
A wind blew out of a cloud, chilling
My beautiful Annabel Lee;
So that her highborn kinsman came
And bore her away from me,
To shut her up in a sepulchre
In this kingdom by the sea.

The angels, not half so happy in heaven,
Went envying her and me—
Yes!—that was the reason (as all men know,
In this kingdom by the sea)
That the wind came out of the cloud by night,
Chilling and killing my Annabel Lee.

But our love it was stronger by far than the love
Of those who were older than we—
Of many far wiser than we—
And neither the angels in heaven above,
Nor the demons down under the sea,
Can ever dissever my soul from the soul
Of the beautiful Annabel Lee:

For the moon never beams, without bringing me dreams
Of the beautiful Annabel Lee;
And the stars never rise, but I feel the bright eyes
Of the beautiful Annabel Lee;
And so, all the night-tide, I lie down by the side
Of my darling—my darling—my life and my bride,
In the sepulchre there by the sea,
In her tomb by the sounding sea.
TEXT,
    'source' => 'The Works of the Late Edgar Allan Poe, Volume II (New York, 1859), pages 27–28, from the proofread transcription on Wikisource',
    'note' => 'Given exactly as printed in 1859. Other early printings differ in a few words, for example "kinsmen" for "kinsman", "I see the bright eyes" for "I feel the bright eyes", and "In her tomb by the side of the sea" for the last line.',
    'about' => '"Annabel Lee" is the last complete poem by Edgar Allan Poe (1809–1849). He wrote it in 1849, and it was first printed in newspapers in October 1849, just after his death. The speaker remembers a girl he loved when they were both children "in a kingdom by the sea", who died, and he insists that their love is stronger than death. Many readers connect the poem with Poe\'s young wife, Virginia, who died of tuberculosis in 1847, but the poem itself names no one but Annabel Lee.',
    'summary' => [
        'Many years ago, in a kingdom by the sea, there lived a girl named Annabel Lee, whose only thought was to love the speaker and be loved by him. They were both children, but their love was "more than love", so strong that even the winged seraphs (angels) in heaven envied it.',
        'Because of that envy, the speaker says, a wind blew out of a cloud by night, chilling Annabel Lee. She died, and her "highborn kinsman" (a relative of noble birth) came and carried her away to shut her in a tomb by the sea.',
        'But their love, he says, is stronger than the love of people older and wiser than they were. Neither the angels above nor the demons under the sea can ever separate his soul from hers.',
        'He dreams of her whenever the moon shines and feels her bright eyes whenever the stars rise. And every night he lies down beside her, "my darling, my life and my bride", in her tomb by the sounding sea.',
    ],
    'lines' => [
        ['It was many and many a year ago, In a kingdom by the sea,', 'The opening sounds like a fairy tale ("once upon a time"). The "kingdom by the sea" is a dreamlike place, not a real country.'],
        ['I was a child and she was a child, In this kingdom by the sea:', 'They were both young; the 1859 book prints "I" and "she" in italics, stressing the two of them. Their love began in childhood.'],
        ['But we loved with a love that was more than love— I and my Annabel Lee;', 'Their love was greater than ordinary love. The repeated word "love" makes the point by sound.'],
        ['With a love that the winged seraphs of heaven Coveted her and me.', 'Seraphs are the highest angels. Even they "coveted" (envied and wanted) the children\'s love.'],
        ['A wind blew out of a cloud, chilling My beautiful Annabel Lee;', 'A cold wind makes her ill. The poem treats her death as something sent by jealous heaven, not as an ordinary illness.'],
        ['So that her highborn kinsman came And bore her away from me, To shut her up in a sepulchre In this kingdom by the sea.', 'A noble relative takes her body away and places it in a "sepulchre" (a tomb). The speaker is separated from her.'],
        ['The angels, not half so happy in heaven, Went envying her and me—', 'The speaker blames the angels: they were less happy than the two children, so they were jealous.'],
        ['Can ever dissever my soul from the soul Of the beautiful Annabel Lee:', 'Nothing, not angels or demons, can "dissever" (cut apart) their souls. This is the speaker\'s main claim: love is stronger than death.'],
        ['For the moon never beams, without bringing me dreams Of the beautiful Annabel Lee;', 'Moonlight always makes him dream of her. Notice the rhyme inside the line: "beams" and "dreams".'],
        ['And so, all the night-tide, I lie down by the side Of my darling—my darling—my life and my bride, In the sepulchre there by the sea, In her tomb by the sounding sea.', 'The ending is haunting: every night he lies beside her in her tomb by the sea. He calls her his "bride". Readers differ on whether this is meant literally, as grief turned to obsession, or as a picture of his spirit staying with her.'],
    ],
    'characters' => [
        ['The speaker', 'The man telling the story, who loved Annabel Lee when they were both children. He is still devoted to her years after her death.'],
        ['Annabel Lee', 'The girl he loved, who "lived with no other thought / Than to love and be loved by me". She dies young and is placed in a tomb by the sea.'],
        ['Her highborn kinsman', 'A relative of noble birth who carries her body away to the sepulchre. He is not named.'],
        ['The angels (seraphs) and demons', 'The angels envy the children\'s love and, the speaker says, cause her death. Neither angels nor demons can separate the lovers\' souls.'],
    ],
    'themes' => [
        ['Love stronger than death', 'The speaker insists that death has not ended their love: "neither the angels in heaven above, / Nor the demons down under the sea, / Can ever dissever my soul from the soul" of Annabel Lee.'],
        ['The death of a beautiful young woman', 'As in "The Raven", the poem mourns a beautiful woman who died young, a subject Poe returned to often.'],
        ['Childhood and innocence', 'The lovers were children, and the "kingdom by the sea" is like the setting of a fairy tale, a perfect world that was lost.'],
        ['Grief and devotion', 'Years later the speaker still dreams of her and lies beside her tomb every night. His love has become a lasting mourning.'],
        ['Envy of heaven', 'The speaker blames the jealous angels for her death, a bold way of showing how perfect he believes their love was.'],
    ],
    'devices' => [
        ['Repetition and refrain', '"In this kingdom by the sea" and "Annabel Lee" return again and again, like the chorus of a song or the steady sound of waves.'],
        ['Rhyme', 'The poem keeps coming back to one rhyme sound: sea, Lee, me, we. This makes it feel like a ballad.'],
        ['Internal rhyme', '"The moon never beams, without bringing me dreams", "the stars never rise, but I feel the bright eyes", "all the night-tide, I lie down by the side".'],
        ['Meter', 'Mostly anapests (da-da-DUM: "it was MAN-y and MAN-y a YEAR a-GO"), with longer lines followed by shorter ones, which gives the poem a rocking, musical rhythm.'],
        ['Hyperbole', 'Saying the angels in heaven were jealous of two children is a deliberate exaggeration that shows how great the speaker believes their love was.'],
        ['Alliteration', '"Many and many", "sepulchre there by the sea", "sounding sea".'],
        ['Setting as symbol', 'The sea surrounds the whole story: the kingdom, the tomb and the last line. It can suggest something endless and unchanging, like the speaker\'s love and grief.'],
    ],
    'qa' => [
        ['What is "Annabel Lee" about?', 'The speaker remembers a girl, Annabel Lee, whom he loved when they were both children in "a kingdom by the sea". She died, he says, because the angels envied their love. He insists their souls can never be separated, and every night he lies beside her tomb by the sea.'],
        ['Who is Annabel Lee based on?', 'Poe never said. Many readers connect the poem with his wife, Virginia Clemm, who died of tuberculosis in 1847 at the age of 24. Others have suggested other women Poe knew. The poem itself only names Annabel Lee.'],
        ['How does Annabel Lee die in the poem?', 'A wind blows "out of a cloud by night", chilling her. The speaker says the angels sent it because they envied the children\'s love.'],
        ['What is the main theme of "Annabel Lee"?', 'Love that is stronger than death. Neither angels in heaven nor demons under the sea, the speaker says, "can ever dissever my soul from the soul / Of the beautiful Annabel Lee".'],
        ['What does "sepulchre" mean?', 'A sepulchre is a tomb or burial place. Annabel Lee\'s kinsman shuts her up in a sepulchre by the sea, and the speaker lies beside it every night.'],
        ['Why does the poem repeat "in this kingdom by the sea"?', 'The repetition gives the poem the sound of a song or ballad, like the regular sound of waves, and keeps the dreamlike, fairy-tale setting before the reader.'],
        ['When was "Annabel Lee" written?', 'Poe wrote it in 1849, the year he died. It was his last complete poem and was first printed in newspapers in October 1849, just after his death.'],
    ],
    'quiz' => [
        ['Where does the story take place?', ['In a castle in the mountains', 'In a kingdom by the sea', 'In a forest', 'In a city'], 1, '"In a kingdom by the sea" is repeated through the poem.'],
        ['What was Annabel Lee\'s only thought?', ['To become a queen', 'To love and be loved by the speaker', 'To see the sea', 'To go to heaven'], 1, '"And this maiden she lived with no other thought / Than to love and be loved by me."'],
        ['How old were the two lovers when they loved each other?', ['They were children', 'They were old', 'They were in college', 'The poem does not say'], 0, '"I was a child and she was a child."'],
        ['Who coveted their love?', ['The kinsman', 'The winged seraphs of heaven', 'The people of the kingdom', 'The demons'], 1, '"With a love that the winged seraphs of heaven / Coveted her and me."'],
        ['What chilled Annabel Lee?', ['The sea', 'A wind out of a cloud', 'Snow', 'A fever from the village'], 1, '"A wind blew out of a cloud, chilling / My beautiful Annabel Lee."'],
        ['Who came and bore her away?', ['The angels', 'Her highborn kinsman', 'The speaker', 'A king'], 1, '"So that her highborn kinsman came / And bore her away from me."'],
        ['Where was she shut up?', ['In a tower', 'In a sepulchre by the sea', 'In a church', 'In a ship'], 1, '"To shut her up in a sepulchre / In this kingdom by the sea."'],
        ['Who can never dissever the speaker\'s soul from hers?', ['Only the angels', 'Neither the angels nor the demons', 'Only time', 'Her family'], 1, '"And neither the angels in heaven above, / Nor the demons down under the sea, / Can ever dissever my soul."'],
        ['What does the moon bring the speaker?', ['Light to read by', 'Dreams of Annabel Lee', 'Sad songs', 'Sleep'], 1, '"For the moon never beams, without bringing me dreams / Of the beautiful Annabel Lee."'],
        ['Where does the speaker lie down all the night-tide?', ['In his own bed', 'On the beach', 'By the side of his darling in her sepulchre', 'In the kingdom\'s castle'], 2, '"I lie down by the side / Of my darling... / In the sepulchre there by the sea."'],
    ],
];
