<?php

namespace App\Support;

/**
 * Study pages for Tagore's own English Gitanjali (Song Offerings, 1912; public domain). The poem text is copied verbatim
 * from Project Gutenberg eBook #7164, with its line breaks; tests/Feature/TagorePagesTest.php checks every poem against
 * tests/fixtures/gitanjali.txt letter for letter. The book's lines are prose wrapped by Gutenberg, so a page joins the
 * lines of a stanza and keeps the stanzas.
 *
 * Commentary rules: only what is in the poem, or a well-known fact. No dates or stories of when or why a poem was written.
 * 'lines' quotes are checked to be in the poem (spaces aside); 'first' must be how the poem begins.
 */
final class Gitanjali
{
    /** The address the pages live under; no piece may take it (Post::saving). */
    public const RESERVED = 'tagore';

    /** When the pages' words last changed (the sitemap's lastmod; never the clock). */
    public const VERSION = '2026-12-05';

    /** How many poems the book has. */
    public const IN_BOOK = 103;

    /**
     * The poems with a page, in book order: number => data.
     *
     * @var array<int, array{slug:string, name:string, first:string, text:string, about:string, summary:list<string>, lines:list<array{0:string,1:string}>, themes:list<array{0:string,1:string}>, devices:list<array{0:string,1:string}>, qa:list<array{0:string,1:string}>}>
     */
    public const POEMS = [
        1 => [
            'slug' => 'thou-hast-made-me-endless',
            'name' => 'Thou Hast Made Me Endless',
            'first' => 'Thou hast made me endless, such is thy pleasure.',
            'text' => <<<'POEM'
Thou hast made me endless, such is thy pleasure. This frail vessel thou
emptiest again and again, and fillest it ever with fresh life.

This little flute of a reed thou hast carried over hills and dales, and
hast breathed through it melodies eternally new.

At the immortal touch of thy hands my little heart loses its limits in
joy and gives birth to utterance ineffable.

Thy infinite gifts come to me only on these very small hands of mine.
Ages pass, and still thou pourest, and still there is room to fill.
POEM,
            'about' => 'This is the first poem of Gitanjali (Song Offerings), the book of English prose poems that Rabindranath Tagore translated himself from his Bengali songs and poems. The speaker talks to God, whom he calls "thou", and thanks him for the gift of life.',
            'summary' => [
                'The poet says that God has made him endless, because that is what God wishes. His life is like a frail vessel: God empties it again and again and fills it each time with fresh life.',
                'He is also like a little flute made of reed. God has carried this flute over hills and valleys and played new tunes through it. When God touches him, his small heart forgets its limits in joy and speaks words too deep to describe.',
                'God\'s gifts have no end, yet the poet receives them in his very small hands. Ages pass, God keeps pouring, and there is still room for more.',
            ],
            'lines' => [
                ['Thou hast made me endless, such is thy pleasure.', 'God has given the poet a life without end. "Such is thy pleasure" means "because you wish it so". The poet does not claim this for himself; it is God\'s gift.'],
                ['This frail vessel thou emptiest again and again, and fillest it ever with fresh life.', 'The poet\'s body or self is a "frail vessel", a container that can easily break. God empties it and fills it again, so life keeps being renewed. Many readers take this as life passing through death and coming back new; it can also be read as the way life is refreshed day after day.'],
                ['This little flute of a reed thou hast carried over hills and dales, and hast breathed through it melodies eternally new.', 'The poet calls himself a small reed flute. A flute makes music only when someone breathes into it, so his songs really come from God. "Hills and dales" (hills and valleys) stand for all the places and turns of life.'],
                ['At the immortal touch of thy hands my little heart loses its limits in joy and gives birth to utterance ineffable.', 'God\'s touch is "immortal": it never dies. At that touch the poet\'s small heart forgets how small it is. "Utterance ineffable" means words that cannot be expressed: a joy too deep for ordinary speech.'],
                ['Thy infinite gifts come to me only on these very small hands of mine.', 'Here is the main contrast of the poem: endless gifts, and very small hands to hold them.'],
                ['Ages pass, and still thou pourest, and still there is room to fill.', 'God never stops giving, and the poet never becomes full. The giving and the receiving both go on for ever.'],
            ],
            'themes' => [
                ['God as the giver of life', 'Everything the poet has, his life, his songs and his joy, comes from God.'],
                ['Renewal', 'Life is emptied and filled again and again; it is always "fresh" and "eternally new".'],
                ['The poet as an instrument', 'Like a flute, the poet only carries the music; God is the player.'],
                ['The infinite and the small', 'A small human being receives gifts that have no end, and there is always room for more.'],
            ],
            'devices' => [
                ['Apostrophe', 'The poem speaks directly to God as "thou".'],
                ['Metaphor', 'The "frail vessel" is the poet\'s body or life; the "little flute of a reed" is the poet himself.'],
                ['Contrast', '"Infinite gifts" and "very small hands"; a "little heart" that "loses its limits".'],
                ['Repetition', '"still thou pourest, and still there is room to fill" stresses that the giving never ends.'],
                ['Archaic language', '"Thou", "hast", "thy", "emptiest", "fillest": the old forms of English used in prayer.'],
            ],
            'qa' => [
                ['Who is "thou" in "Thou hast made me endless"?', 'God. The poet speaks directly to God and thanks him for the endless gift of life.'],
                ['What is the "frail vessel" in Gitanjali poem 1?', 'The poet\'s body or life. It is frail because it can break, and God empties it again and again and fills it with fresh life.'],
                ['Why does the poet call himself a "little flute of a reed"?', 'A reed flute is simple and hollow and plays only when someone breathes through it. The poet means that his songs are God\'s music passing through him.'],
                ['What does "utterance ineffable" mean?', 'Words or expression that cannot be described. At God\'s touch the poet\'s heart is so full of joy that it speaks in a way beyond ordinary words.'],
                ['What contrast does the poet draw in the last stanza?', 'Between God\'s "infinite gifts" and his own "very small hands". Even so, ages pass, God keeps giving, and there is still room to receive.'],
                ['What is the central idea of "Thou hast made me endless"?', 'Life is God\'s endless gift. It is renewed again and again, and a small human being can keep receiving it with joy and gratitude.'],
                ['Which literary devices are used in Gitanjali poem 1?', 'Apostrophe (speaking to God as "thou"), metaphor (the frail vessel, the reed flute), contrast (infinite gifts, small hands) and repetition ("still thou pourest, and still there is room").'],
            ],
        ],
        2 => [
            'slug' => 'when-thou-commandest-me-to-sing',
            'name' => 'When Thou Commandest Me to Sing',
            'first' => 'When thou commandest me to sing it seems that my heart would break with pride;',
            'text' => <<<'POEM'
When thou commandest me to sing it seems that my heart would break with
pride; and I look to thy face, and tears come to my eyes.

All that is harsh and dissonant in my life melts into one sweet
harmony—and my adoration spreads wings like a glad bird on its flight
across the sea.

I know thou takest pleasure in my singing. I know that only as a singer
I come before thy presence.

I touch by the edge of the far-spreading wing of my song thy feet which
I could never aspire to reach.

Drunk with the joy of singing I forget myself and call thee friend who
art my lord.
POEM,
            'about' => 'This is poem 2 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. It is about singing for God, and the joy and closeness the poet feels when he sings.',
            'summary' => [
                'When God asks him to sing, the poet\'s heart almost breaks with pride, and tears come to his eyes as he looks at God\'s face.',
                'Everything harsh and out of tune in his life melts into one sweet harmony. His love for God spreads its wings like a happy bird flying across the sea.',
                'He knows that God enjoys his singing, and that he can come before God only as a singer. With the edge of his song\'s wide wing he touches God\'s feet, which he could never hope to reach by himself. Lost in the joy of singing, he forgets himself and calls his lord "friend".',
            ],
            'lines' => [
                ['When thou commandest me to sing it seems that my heart would break with pride; and I look to thy face, and tears come to my eyes.', 'Being asked to sing by God is the greatest honour for the poet. He feels so proud and moved that his heart seems ready to break, and tears come to his eyes.'],
                ['All that is harsh and dissonant in my life melts into one sweet harmony', '"Dissonant" means out of tune. All the rough and troubled parts of his life become one sweet harmony when he sings for God.'],
                ['and my adoration spreads wings like a glad bird on its flight across the sea.', 'His love and worship ("adoration") feel free and joyful, like a happy bird flying over the open sea.'],
                ['I know thou takest pleasure in my singing. I know that only as a singer I come before thy presence.', 'The poet is sure God enjoys his songs. Singing is his only way of coming near God.'],
                ['I touch by the edge of the far-spreading wing of my song thy feet which I could never aspire to reach.', 'His song is pictured as a wide wing. Touching someone\'s feet is a sign of deep respect. The song reaches God\'s feet, which the poet himself could never hope to reach.'],
                ['Drunk with the joy of singing I forget myself and call thee friend who art my lord.', 'Lost ("drunk") in the joy of song, the poet forgets the distance between himself and God and calls his lord a friend.'],
            ],
            'themes' => [
                ['Song as worship', 'Singing is the poet\'s way of praying and of coming before God.'],
                ['Joy and harmony', 'Song turns what is harsh in life into "one sweet harmony".'],
                ['Humility', 'God\'s feet are beyond the poet\'s reach; only his song can touch them.'],
                ['God as lord and friend', 'In the joy of singing the poet calls his lord "friend".'],
            ],
            'devices' => [
                ['Simile', '"my adoration spreads wings like a glad bird on its flight across the sea".'],
                ['Metaphor', '"the far-spreading wing of my song": the song is a wing.'],
                ['Musical imagery', '"harsh and dissonant" and "one sweet harmony" come from the language of music.'],
                ['Contrast', '"friend" and "lord": closeness and greatness at once.'],
                ['Apostrophe', 'The poem speaks directly to God as "thou".'],
            ],
            'qa' => [
                ['Why does the poet\'s heart "break with pride"?', 'Because God himself asks him to sing. The honour moves him so deeply that his heart seems ready to break, and tears come to his eyes.'],
                ['What happens to all that is "harsh and dissonant" in the poet\'s life?', 'It melts into "one sweet harmony" when he sings for God.'],
                ['What is the poet\'s adoration compared to?', 'To "a glad bird on its flight across the sea": joyful and free.'],
                ['How does the poet come before God?', 'Only as a singer. Singing is his way of reaching God.'],
                ['What does the poet touch with "the far-spreading wing of my song"?', 'God\'s feet, which he says he "could never aspire to reach" by himself.'],
                ['Why does the poet call God "friend"?', 'Lost in the joy of singing, he forgets himself and the distance between them, and calls his lord a friend.'],
            ],
        ],
        7 => [
            'slug' => 'my-song-has-put-off-her-adornments',
            'name' => 'My Song Has Put Off Her Adornments',
            'first' => 'My song has put off her adornments.',
            'text' => <<<'POEM'
My song has put off her adornments. She has no pride of dress and
decoration. Ornaments would mar our union; they would come between thee
and me; their jingling would drown thy whispers.

My poet’s vanity dies in shame before thy sight. O master poet, I have
sat down at thy feet. Only let me make my life simple and straight,
like a flute of reed for thee to fill with music.
POEM,
            'about' => 'This is poem 7 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. In it the poet gives up decoration and pride and asks for a simple life, open to God.',
            'summary' => [
                'The poet says that his song has taken off all its ornaments. It no longer takes pride in fine dress and decoration.',
                'Ornaments would spoil the union between the song and God. They would come between them, and their jingling would drown God\'s whispers.',
                'The poet\'s pride in his own art dies in shame before God. He calls God the "master poet" and sits at his feet. He asks only to make his life simple and straight, like a reed flute that God can fill with music.',
            ],
            'lines' => [
                ['My song has put off her adornments. She has no pride of dress and decoration.', 'The song is spoken of as a woman ("her", "she") who has taken off her jewellery and fine clothes. The poet\'s song no longer tries to impress with decoration.'],
                ['Ornaments would mar our union; they would come between thee and me; their jingling would drown thy whispers.', '"Mar" means spoil. Decoration would stand between the poet and God, and its noise, like the jingling of jewellery, would hide God\'s quiet voice.'],
                ['My poet’s vanity dies in shame before thy sight.', 'The poet\'s pride in his own skill feels shameful in front of God.'],
                ['O master poet, I have sat down at thy feet.', 'God is the "master poet", the greater artist. The poet sits at his feet like a pupil before a teacher.'],
                ['Only let me make my life simple and straight, like a flute of reed for thee to fill with music.', 'His only wish is a simple, honest life, open like a reed flute, so that God can make the music. The reed flute also appears in poem 1 of Gitanjali.'],
            ],
            'themes' => [
                ['Simplicity', 'True song, and a true life, need no ornaments.'],
                ['Humility', 'The poet\'s pride in his art "dies in shame"; he sits at God\'s feet.'],
                ['Closeness to God', 'Nothing should come between the poet and God, so that he can hear God\'s whispers.'],
                ['God as the true artist', 'God is the "master poet"; the poet is only a flute for God\'s music.'],
            ],
            'devices' => [
                ['Personification', 'The song is a woman who "has put off her adornments" and has "no pride of dress".'],
                ['Metaphor', 'Ornaments stand for show and pride; God is the "master poet".'],
                ['Simile', '"like a flute of reed for thee to fill with music".'],
                ['Sound imagery', 'The "jingling" of ornaments against God\'s "whispers".'],
                ['Apostrophe', '"O master poet": the poem speaks directly to God.'],
            ],
            'qa' => [
                ['What does "my song has put off her adornments" mean?', 'The poet\'s song has given up decoration and show. It is simple and plain, like a woman who has taken off her jewellery.'],
                ['Why would ornaments "mar our union"?', 'They would come between the poet and God, and their jingling would drown God\'s whispers. Show and pride would keep him from God.'],
                ['Whom does the poet call "master poet"?', 'God, the greater poet, at whose feet he sits.'],
                ['What happens to the poet\'s vanity?', 'It "dies in shame" before God.'],
                ['What does the poet ask for at the end?', 'To make his life "simple and straight, like a flute of reed" for God to fill with music.'],
                ['Which figure of speech is used for the song?', 'Personification: the song is "she", who has put off her adornments and has no pride of dress.'],
            ],
        ],
        11 => [
            'slug' => 'leave-this-chanting-and-singing',
            'name' => 'Leave This Chanting and Singing',
            'first' => 'Leave this chanting and singing and telling of beads!',
            'text' => <<<'POEM'
Leave this chanting and singing and telling of beads! Whom dost thou
worship in this lonely dark corner of a temple with doors all shut?
Open thine eyes and see thy God is not before thee!

He is there where the tiller is tilling the hard ground and where the
pathmaker is breaking stones. He is with them in sun and in shower, and
his garment is covered with dust. Put of thy holy mantle and even like
him come down on the dusty soil!

Deliverance? Where is this deliverance to be found? Our master himself
has joyfully taken upon him the bonds of creation; he is bound with us
all for ever.

Come out of thy meditations and leave aside thy flowers and incense!
What harm is there if thy clothes become tattered and stained? Meet him
and stand by him in toil and in sweat of thy brow.
POEM,
            'about' => 'This is poem 11 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. The speaker addresses a worshipper shut away in a dark temple and tells him where God is really to be found: among people who work.',
            'summary' => [
                'The poet tells a worshipper to stop chanting, singing and counting prayer beads in a lonely, dark corner of a temple with all its doors shut. God is not there in front of him.',
                'God is where the farmer is ploughing the hard ground and where the road-maker is breaking stones. He is with them in sun and rain, and his clothes are covered with dust. The worshipper should take off his holy robe and, like God, come down to the dusty earth.',
                'Some people seek "deliverance", freedom from the ties of the world. But God himself has gladly taken on the bonds of creation and is bound with all of us for ever. So the worshipper should leave his meditation, his flowers and incense. It does not matter if his clothes get torn and dirty. He should meet God and stand by him in hard work and sweat.',
            ],
            'lines' => [
                ['Leave this chanting and singing and telling of beads!', '"Telling of beads" means counting prayer beads while praying. The poet asks the worshipper to give up these rituals.'],
                ['Whom dost thou worship in this lonely dark corner of a temple with doors all shut?', 'A question that points out the problem: the worshipper has shut himself away from the world, in the dark.'],
                ['Open thine eyes and see thy God is not before thee!', 'The worshipper\'s eyes are closed in prayer. If he opened them, he would see that God is not in front of him.'],
                ['He is there where the tiller is tilling the hard ground and where the pathmaker is breaking stones.', 'God is with the farmer ("tiller") ploughing hard soil and the road-builder ("pathmaker") breaking stones: with ordinary working people.'],
                ['He is with them in sun and in shower, and his garment is covered with dust.', 'God shares their work in every weather, and his clothes are dusty like theirs.'],
                ['Put of thy holy mantle and even like him come down on the dusty soil!', 'The text here reads "Put of"; the sense is "put off", that is, take off. The "holy mantle" is the worshipper\'s religious robe. He should leave it and come down to the dusty earth as God has done.'],
                ['Deliverance? Where is this deliverance to be found?', '"Deliverance" means release: the freedom from worldly ties that many religious paths seek (in Indian thought, mukti or moksha). The poet questions whether it can be found by running away from the world.'],
                ['Our master himself has joyfully taken upon him the bonds of creation; he is bound with us all for ever.', 'God has not escaped the world. He has gladly accepted its ties and is bound together with all of us. So there is no need to seek freedom away from it.'],
                ['Come out of thy meditations and leave aside thy flowers and incense!', 'Flowers and incense are offerings in worship. The poet asks the worshipper to leave them, and his meditation, and come out.'],
                ['What harm is there if thy clothes become tattered and stained?', 'Torn and dirty clothes do not matter. Work is not unholy.'],
                ['Meet him and stand by him in toil and in sweat of thy brow.', 'The way to meet God is to work beside him, in hard labour ("toil") and sweat.'],
            ],
            'themes' => [
                ['God in work and in working people', 'God is found with the farmer and the road-builder, not in a closed temple.'],
                ['The dignity of labour', 'Hard work in the sun and rain, and dusty, torn clothes, are where God is met.'],
                ['Against empty ritual', 'Chanting, beads, flowers and incense, done in a shut-off corner, miss God.'],
                ['Being part of the world', 'God has accepted "the bonds of creation"; people should not run from the world to find him.'],
            ],
            'devices' => [
                ['Apostrophe and command', 'The poem speaks to the worshipper in commands: "Leave", "Open thine eyes", "Come out".'],
                ['Rhetorical questions', '"Whom dost thou worship…?", "Where is this deliverance to be found?", "What harm is there…?"'],
                ['Contrast', 'The "lonely dark corner of a temple with doors all shut" against the open field "in sun and in shower".'],
                ['Imagery', 'The tiller, the pathmaker breaking stones, the dusty garment.'],
                ['Symbol', 'The "holy mantle" stands for religious show; dust and sweat stand for honest work.'],
            ],
            'qa' => [
                ['Whom does the poet address in "Leave this chanting and singing"?', 'A worshipper who is praying, chanting and counting beads in a dark, closed corner of a temple.'],
                ['What does "telling of beads" mean?', 'Counting prayer beads, one by one, while praying.'],
                ['Where, according to the poet, is God?', 'With the tiller ploughing the hard ground and the pathmaker breaking stones, in sun and in shower, his garment covered with dust.'],
                ['What does the poet mean by "deliverance"?', 'Release or freedom from the ties of the world, which many religious people seek. The poet says God himself has joyfully accepted the bonds of creation and is bound with us all for ever.'],
                ['Why does the poet say it does not matter if the clothes become "tattered and stained"?', 'Because God is met in hard work. Torn and dirty clothes from honest labour are no shame.'],
                ['What is the message of "Leave this chanting and singing"?', 'God is not found by shutting oneself away in ritual, but among working people and in honest work. Real worship is to stand by God "in toil and in sweat of thy brow".'],
                ['Which literary devices are used in Gitanjali poem 11?', 'Commands and apostrophe to the worshipper, rhetorical questions, contrast (the dark closed temple and the open field), imagery (the tiller and the pathmaker) and symbols (the holy mantle, the dust).'],
            ],
        ],
        35 => [
            'slug' => 'where-the-mind-is-without-fear',
            'name' => 'Where the Mind is Without Fear',
            'first' => 'Where the mind is without fear and the head is held high;',
            'text' => <<<'POEM'
Where the mind is without fear and the head is held high;

Where knowledge is free;

Where the world has not been broken up into fragments by narrow
domestic walls;

Where words come out from the depth of truth;

Where tireless striving stretches its arms towards perfection;

Where the clear stream of reason has not lost its way into the dreary
desert sand of dead habit;

Where the mind is led forward by thee into ever-widening thought and
action—

Into that heaven of freedom, my Father, let my country awake.
POEM,
            'about' => 'This is poem 35 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems, and the best known of them. It is a prayer for the poet\'s country, addressed to God as "my Father". When Gitanjali was published in 1912, Tagore\'s country, India, was under British rule.',
            'summary' => [
                'The whole poem is one long prayer. The poet describes, line by line, the kind of country he wishes for, and at the end asks God to let his country wake up into it.',
                'In that country people\'s minds are free of fear and they hold their heads high. Knowledge is free for all. The world is not broken into small pieces by narrow walls between people. Words come from the depth of truth. People work tirelessly towards perfection. Clear reason has not lost its way in the dry desert of dead habit. And God leads people\'s minds forward into ever wider thought and action.',
                'The poet calls this "that heaven of freedom", and prays: "my Father, let my country awake."',
            ],
            'lines' => [
                ['Where the mind is without fear and the head is held high;', 'People are not afraid, and they live with self-respect. A head "held high" is a sign of dignity.'],
                ['Where knowledge is free;', 'Learning is open to everyone, not kept for a few.'],
                ['Where the world has not been broken up into fragments by narrow domestic walls;', 'People are not divided into small groups by narrow walls: of caste, religion, language, class or narrow ideas. "Domestic walls" are walls around one\'s own house; here they stand for small-minded divisions.'],
                ['Where words come out from the depth of truth;', 'People speak honestly, from what is truly in their hearts.'],
                ['Where tireless striving stretches its arms towards perfection;', 'People keep working hard, without tiring, to make things as good as they can be. Striving is pictured as reaching out its arms.'],
                ['Where the clear stream of reason has not lost its way into the dreary desert sand of dead habit;', 'Reason is a clear stream; old, meaningless customs ("dead habit") are a dull desert where a stream dries up. The poet wishes that clear thinking is not lost in blind habit.'],
                ['Where the mind is led forward by thee into ever-widening thought and action—', 'God ("thee") leads the mind to think and act more and more widely, always growing.'],
                ['Into that heaven of freedom, my Father, let my country awake.', 'The prayer itself. A country with all the above would be "that heaven of freedom". The poet asks God, "my Father", to let his country wake up into it.'],
            ],
            'themes' => [
                ['Freedom', 'Freedom of the mind first: from fear, from narrow walls, from dead habit. The poem calls it "that heaven of freedom".'],
                ['Dignity and courage', '"the mind is without fear and the head is held high".'],
                ['Knowledge and reason', 'Knowledge is free for all, and "the clear stream of reason" is kept alive.'],
                ['Unity', 'The world is not "broken up into fragments by narrow domestic walls".'],
                ['Truth and effort', 'Words "from the depth of truth" and "tireless striving" towards perfection.'],
                ['Prayer for the country', 'The poem ends by asking God to let "my country awake".'],
            ],
            'devices' => [
                ['Anaphora (repetition)', 'Seven lines begin with "Where", building up to the last line.'],
                ['Metaphor', '"narrow domestic walls", "the clear stream of reason", "the dreary desert sand of dead habit", "that heaven of freedom".'],
                ['Personification', '"tireless striving stretches its arms towards perfection".'],
                ['Alliteration', '"dreary desert sand of dead habit" repeats the d sound.'],
                ['Apostrophe', 'The poet speaks to God: "led forward by thee", "my Father".'],
                ['Climax', 'The whole poem is one sentence; the "Where" lines lead up to the prayer in the last line.'],
            ],
            'qa' => [
                ['What is the central idea of "Where the mind is without fear"?', 'It is a prayer for a free country: one where people are fearless and self-respecting, knowledge is free, there are no narrow divisions, people are truthful and hard-working, reason is not lost in dead habit, and God leads minds to grow. The poet asks God to let his country awaken into "that heaven of freedom".'],
                ['What does "the head is held high" mean?', 'Living with dignity and self-respect, not bowing out of fear.'],
                ['What are the "narrow domestic walls"?', 'Narrow divisions between people, such as those of caste, religion, class or small-minded ideas, which break the world "into fragments".'],
                ['Explain "the clear stream of reason has not lost its way into the dreary desert sand of dead habit".', 'Reason is compared to a clear stream and old, meaningless customs to a dull desert. A stream that runs into desert sand dries up; the poet wishes that clear thinking is not lost in blind habit.'],
                ['Whom does the poet call "my Father"?', 'God. The poem is a prayer to God.'],
                ['What is "that heaven of freedom"?', 'The country the poem describes: free from fear, ignorance, division, falsehood and dead habit. The poet prays that his country may wake up into it.'],
                ['Which figure of speech is the repetition of "Where"?', 'Anaphora: the same word begins line after line. It builds up the list of wishes towards the prayer at the end.'],
                ['Is "Where the mind is without fear" the title of the poem?', 'No. In Gitanjali the poems are numbered, not titled; this is poem 35, and it is known by its first line.'],
            ],
        ],
        36 => [
            'slug' => 'this-is-my-prayer-to-thee',
            'name' => 'This is My Prayer to Thee',
            'first' => 'This is my prayer to thee, my lord—strike, strike at the root of penury in my heart.',
            'text' => <<<'POEM'
This is my prayer to thee, my lord—strike, strike at the root of penury
in my heart.

Give me the strength lightly to bear my joys and sorrows.

Give me the strength to make my love fruitful in service.

Give me the strength never to disown the poor or bend my knees before
insolent might.

Give me the strength to raise my mind high above daily trifles.

And give me the strength to surrender my strength to thy will with
love.
POEM,
            'about' => 'This is poem 36 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. It comes straight after "Where the mind is without fear". The poet prays to God for strength: not for wealth or power, but for strength of heart.',
            'summary' => [
                'The poet asks God to strike at the root of the poverty ("penury") in his heart: the smallness and meanness inside him.',
                'Then he asks for strength in five ways: to bear his joys and sorrows lightly; to make his love useful by serving others; never to turn away from the poor or bow before proud, bullying power; to lift his mind above the small worries of every day; and, last, to give up his own strength to God\'s will, with love.',
            ],
            'lines' => [
                ['This is my prayer to thee, my lord—strike, strike at the root of penury in my heart.', '"Penury" means poverty. The poverty here is in the heart: meanness, weakness and selfishness. The poet asks God to destroy it at the root. "Strike, strike" shows how strongly he means it.'],
                ['Give me the strength lightly to bear my joys and sorrows.', 'He wants to stay calm and balanced, not carried away by happiness or broken by sorrow.'],
                ['Give me the strength to make my love fruitful in service.', 'Love should not stay a feeling only; it should bear fruit in helping others.'],
                ['Give me the strength never to disown the poor or bend my knees before insolent might.', 'He asks never to turn away from the poor, and never to bow down before power that is proud and rude ("insolent might").'],
                ['Give me the strength to raise my mind high above daily trifles.', '"Trifles" are small, unimportant things. He wants his mind to rise above petty everyday matters.'],
                ['And give me the strength to surrender my strength to thy will with love.', 'The last and highest strength: to give all his strength to God\'s will, willingly and lovingly.'],
            ],
            'themes' => [
                ['Inner strength', 'The poet asks not for riches but for strength of heart and mind.'],
                ['Service', 'Love must become "fruitful in service".'],
                ['Courage and fairness', 'Never "disown the poor", never "bend my knees before insolent might".'],
                ['Balance', 'To bear joys and sorrows "lightly".'],
                ['Surrender to God', 'The final strength is to give one\'s strength to God\'s will "with love".'],
            ],
            'devices' => [
                ['Anaphora (repetition)', '"Give me the strength" begins line after line.'],
                ['Repetition for emphasis', '"strike, strike".'],
                ['Metaphor', '"the root of penury in my heart": meanness pictured as a plant with a root.'],
                ['Paradox', '"the strength to surrender my strength": giving up strength is the greatest strength.'],
                ['Apostrophe', 'The poem speaks directly to God: "my lord", "thee".'],
            ],
            'qa' => [
                ['What is "penury in my heart"?', 'Poverty of the heart: meanness, weakness and selfishness. The poet asks God to strike at its root.'],
                ['What strengths does the poet ask for in "This is my prayer to thee"?', 'To bear joys and sorrows lightly; to make love fruitful in service; never to disown the poor or bow before insolent might; to rise above daily trifles; and to surrender his strength to God\'s will with love.'],
                ['What does "bend my knees before insolent might" mean?', 'To bow down before proud, rude power. The poet asks never to do so.'],
                ['What does "make my love fruitful in service" mean?', 'That love should show itself in serving and helping others, not stay only a feeling.'],
                ['Explain "the strength to surrender my strength to thy will with love".', 'It is a paradox: the highest strength is to give up one\'s own strength to God\'s will, and to do it lovingly.'],
                ['Which figure of speech is "Give me the strength" repeated?', 'Anaphora: the same words begin several lines in a row.'],
            ],
        ],
        57 => [
            'slug' => 'light-my-light',
            'name' => 'Light, My Light',
            'first' => 'Light, my light, the world-filling light, the eye-kissing light, heart-sweetening light!',
            'text' => <<<'POEM'
Light, my light, the world-filling light, the eye-kissing light,
heart-sweetening light!

Ah, the light dances, my darling, at the centre of my life; the light
strikes, my darling, the chords of my love; the sky opens, the wind
runs wild, laughter passes over the earth.

The butterflies spread their sails on the sea of light. Lilies and
jasmines surge up on the crest of the waves of light.

The light is shattered into gold on every cloud, my darling, and it
scatters gems in profusion.

Mirth spreads from leaf to leaf, my darling, and gladness without
measure. The heaven’s river has drowned its banks and the flood of joy
is abroad.
POEM,
            'about' => 'This is poem 57 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. It is a joyful song in praise of light, which fills the world, the poet\'s life and his love.',
            'summary' => [
                'The poet cries out in joy to the light: it fills the world, kisses the eyes and sweetens the heart.',
                'The light dances at the centre of his life and strikes the strings of his love. The sky opens, the wind runs wild, and laughter passes over the earth.',
                'Butterflies spread their wings like sails on a sea of light, and lilies and jasmines rise on its waves. The light breaks into gold on every cloud and scatters jewels everywhere. Happiness spreads from leaf to leaf without measure. The river of heaven has overflowed its banks, and a flood of joy has spread everywhere.',
            ],
            'lines' => [
                ['Light, my light, the world-filling light, the eye-kissing light, heart-sweetening light!', 'A cry of joy. The light fills the whole world, touches the eyes gently like a kiss, and makes the heart sweet.'],
                ['Ah, the light dances, my darling, at the centre of my life; the light strikes, my darling, the chords of my love;', 'The light is at the very heart of the poet\'s life, and it plays on his love like fingers on the strings of an instrument. The poem does not say who "my darling" is; it can be heard as the poet speaking to a loved one, or to God, whom Gitanjali often addresses with love.'],
                ['the sky opens, the wind runs wild, laughter passes over the earth.', 'All of nature seems to wake up and rejoice.'],
                ['The butterflies spread their sails on the sea of light.', 'Light is pictured as a sea, and the butterflies\' wings as sails of small boats.'],
                ['Lilies and jasmines surge up on the crest of the waves of light.', 'The flowers seem to rise on the waves of this sea of light.'],
                ['The light is shattered into gold on every cloud, my darling, and it scatters gems in profusion.', 'Sunlight breaks into gold on the clouds and sparkles like countless jewels ("in profusion" means in great plenty).'],
                ['Mirth spreads from leaf to leaf, my darling, and gladness without measure.', 'Joy ("mirth") passes from leaf to leaf as the light moves over them; the happiness has no limit.'],
                ['The heaven’s river has drowned its banks and the flood of joy is abroad.', 'A river in the sky has overflowed; joy floods everywhere ("abroad" here means spread all around).'],
            ],
            'themes' => [
                ['Joy', 'The whole poem is a burst of happiness; "gladness without measure".'],
                ['Light as life and love', 'Light dances "at the centre of my life" and strikes "the chords of my love".'],
                ['Nature', 'Sky, wind, butterflies, lilies, jasmines, clouds and leaves all share the joy.'],
                ['Abundance', 'Light "scatters gems in profusion"; the river of heaven "has drowned its banks".'],
            ],
            'devices' => [
                ['Repetition', '"light" again and again, and "my darling" four times.'],
                ['Compound epithets', '"world-filling", "eye-kissing", "heart-sweetening" light.'],
                ['Metaphor', '"the sea of light", "the waves of light", "the chords of my love", "the flood of joy".'],
                ['Personification', 'The light "dances" and "strikes"; the wind "runs wild"; laughter "passes over the earth".'],
                ['Hyperbole', '"gladness without measure", "The heaven’s river has drowned its banks".'],
                ['Visual imagery', 'Gold on every cloud, gems, butterflies, lilies and jasmines.'],
            ],
            'qa' => [
                ['What is "Light, my light" about?', 'It is a song of joy in praise of light, which fills the world and the poet\'s life and love, and makes all of nature rejoice.'],
                ['What does "eye-kissing light" mean?', 'Light that touches the eyes gently and lovingly, like a kiss.'],
                ['What does "the light strikes, my darling, the chords of my love" mean?', 'The light plays on the poet\'s love as fingers play on the strings of an instrument, making it sound and come alive.'],
                ['How is light described as a sea in the poem?', 'Butterflies "spread their sails on the sea of light", and lilies and jasmines "surge up on the crest of the waves of light".'],
                ['What are the compound words used to describe light?', '"world-filling", "eye-kissing" and "heart-sweetening".'],
                ['What does "the flood of joy is abroad" mean?', 'Joy has spread everywhere, like a river that has overflowed its banks.'],
                ['Which literary devices are used in "Light, my light"?', 'Repetition, compound epithets, metaphor (the sea of light), personification (the light dances, the wind runs wild), hyperbole and rich visual imagery.'],
            ],
        ],
        60 => [
            'slug' => 'on-the-seashore-of-endless-worlds',
            'name' => 'On the Seashore of Endless Worlds',
            'first' => 'On the seashore of endless worlds children meet.',
            'text' => <<<'POEM'
On the seashore of endless worlds children meet. The infinite sky is
motionless overhead and the restless water is boisterous. On the
seashore of endless worlds the children meet with shouts and dances.

They build their houses with sand and they play with empty shells. With
withered leaves they weave their boats and smilingly float them on the
vast deep. Children have their play on the seashore of worlds.

They know not how to swim, they know not how to cast nets. Pearl
fishers dive for pearls, merchants sail in their ships, while children
gather pebbles and scatter them again. They seek not for hidden
treasures, they know not how to cast nets.

The sea surges up with laughter and pale gleams the smile of the sea
beach. Death-dealing waves sing meaningless ballads to the children,
even like a mother while rocking her baby’s cradle. The sea plays with
children, and pale gleams the smile of the sea beach.

On the seashore of endless worlds children meet. Tempest roams in the
pathless sky, ships get wrecked in the trackless water, death is abroad
and children play. On the seashore of endless worlds is the great
meeting of children.
POEM,
            'about' => 'This is poem 60 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. It pictures children playing on the shore of a vast sea, happy and unafraid, while the busy world and even death go on around them.',
            'summary' => [
                'Children meet and play on the seashore of endless worlds. The endless sky is still above them and the restless water is noisy, but they shout and dance.',
                'They build houses of sand and play with empty shells. They make boats of dry leaves and float them, smiling, on the deep sea. They cannot swim or cast nets. Pearl divers dive for pearls and merchants sail in their ships, but the children only gather pebbles and scatter them again. They do not look for hidden treasure.',
                'The sea laughs and the beach smiles palely. Waves that bring death sing songs to the children, like a mother rocking her baby\'s cradle. Storms roam the sky, ships are wrecked, death is about, and the children play. On the seashore of endless worlds is the great meeting of children.',
            ],
            'lines' => [
                ['On the seashore of endless worlds children meet.', 'The scene is a shore at the edge of something endless, often read as the edge of eternity or of the universe. Children gather there to play.'],
                ['The infinite sky is motionless overhead and the restless water is boisterous.', 'The sky is still and endless; the sea is restless and loud. Both are huge next to the small children.'],
                ['They build their houses with sand and they play with empty shells.', 'Children\'s games: sand houses and empty shells. These things have no value to adults, but they make the children happy.'],
                ['With withered leaves they weave their boats and smilingly float them on the vast deep.', 'Their boats are made of dry leaves, yet they float them on the huge, deep sea without fear.'],
                ['They know not how to swim, they know not how to cast nets.', 'The children have none of the skills of grown-ups who work at sea.'],
                ['Pearl fishers dive for pearls, merchants sail in their ships, while children gather pebbles and scatter them again.', 'Adults work for profit, diving for pearls and trading by ship. The children collect pebbles only to scatter them again: they play for the joy of it.'],
                ['They seek not for hidden treasures, they know not how to cast nets.', 'They are not greedy and do not hunt for riches.'],
                ['The sea surges up with laughter and pale gleams the smile of the sea beach.', 'The sea and the beach seem to laugh and smile at the children\'s play.'],
                ['Death-dealing waves sing meaningless ballads to the children, even like a mother while rocking her baby’s cradle.', 'The same waves that can kill sing to the children like a mother singing to her baby. The "ballads" are "meaningless": like a lullaby, the sound matters more than the words.'],
                ['Tempest roams in the pathless sky, ships get wrecked in the trackless water, death is abroad and children play.', 'Storms, shipwrecks and death are all around, yet the children go on playing, unafraid.'],
                ['On the seashore of endless worlds is the great meeting of children.', 'The poem ends where it began: the shore is where children meet.'],
            ],
            'themes' => [
                ['Innocence and play', 'The children play for joy, not for gain, and are not afraid.'],
                ['Children and the adult world', 'Pearl fishers and merchants seek treasure; the children only gather pebbles and scatter them again.'],
                ['The vast and the small', 'Tiny children with sand houses and leaf boats before an infinite sky and a vast sea.'],
                ['Life and death', '"death is abroad and children play": danger is close, but joy goes on.'],
            ],
            'devices' => [
                ['Refrain', '"On the seashore of endless worlds children meet" opens and closes the poem; "pale gleams the smile of the sea beach" and "they know not how to cast nets" are repeated too.'],
                ['Contrast', 'The children against the pearl fishers and merchants; the motionless sky against the restless water; death and play.'],
                ['Personification', 'The sea "surges up with laughter", the beach smiles, the waves "sing".'],
                ['Simile', '"even like a mother while rocking her baby’s cradle".'],
                ['Imagery', 'Sand houses, empty shells, boats of withered leaves, pebbles.'],
                ['Paradox', '"Death-dealing waves" sing to the children like a loving mother.'],
            ],
            'qa' => [
                ['Where do the children meet in Gitanjali poem 60?', 'On "the seashore of endless worlds", under an infinite sky beside a restless sea.'],
                ['How do the children play?', 'They build houses of sand, play with empty shells, make boats of withered leaves and float them, and gather pebbles only to scatter them again.'],
                ['How are the children different from the pearl fishers and merchants?', 'The adults work for gain, diving for pearls and sailing to trade. The children do not seek hidden treasures; they play only for joy.'],
                ['What do the "death-dealing waves" do?', 'They sing "meaningless ballads" to the children, like a mother rocking her baby\'s cradle.'],
                ['What does "death is abroad and children play" mean?', 'Danger and death are all around, with storms and shipwrecks, yet the children go on playing, innocent and unafraid.'],
                ['Which line is repeated in the poem?', '"On the seashore of endless worlds children meet." It opens the poem, comes back with small changes at the end of the first stanza, and opens the last stanza, like a refrain.'],
                ['Which literary devices are used in "On the seashore of endless worlds"?', 'Refrain, contrast, personification (the laughing sea, the smiling beach), simile (like a mother rocking a cradle), imagery and paradox (death-dealing waves sing like a mother).'],
            ],
        ],
        63 => [
            'slug' => 'thou-hast-made-me-known-to-friends',
            'name' => 'Thou Hast Made Me Known to Friends',
            'first' => 'Thou hast made me known to friends whom I knew not.',
            'text' => <<<'POEM'
Thou hast made me known to friends whom I knew not. Thou hast given me
seats in homes not my own. Thou hast brought the distant near and made
a brother of the stranger.

I am uneasy at heart when I have to leave my accustomed shelter; I
forget that there abides the old in the new, and that there also thou
abidest.

Through birth and death, in this world or in others, wherever thou
leadest me it is thou, the same, the one companion of my endless life
who ever linkest my heart with bonds of joy to the unfamiliar.

When one knows thee, then alien there is none, then no door is shut.
Oh, grant me my prayer that I may never lose the bliss of the touch of
the one in the play of many.
POEM,
            'about' => 'This is poem 63 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. The poet thanks God for bringing strangers close, and prays that he may always feel the one God in the many people and things of the world.',
            'summary' => [
                'God has made the poet known to friends he did not know, and given him a place in homes that are not his own. God has brought the distant near and made a brother of the stranger.',
                'Yet the poet feels uneasy when he must leave his familiar shelter. He forgets that the old is also present in the new, and that God is there too.',
                'Through birth and death, in this world or in others, wherever God leads him, it is the same God, the one companion of his endless life, who joins his heart to the unfamiliar with bonds of joy. When one knows God, no one is a stranger and no door is shut. The poet prays that he may never lose the bliss of feeling the one God in the play of the many.',
            ],
            'lines' => [
                ['Thou hast made me known to friends whom I knew not. Thou hast given me seats in homes not my own.', 'Thanks to God, strangers have become the poet\'s friends and he has been welcomed in other people\'s homes.'],
                ['Thou hast brought the distant near and made a brother of the stranger.', 'People far away have come close, and a stranger has become like a brother.'],
                ['I am uneasy at heart when I have to leave my accustomed shelter;', 'Even so, the poet is anxious about leaving the place he is used to: he fears change.'],
                ['I forget that there abides the old in the new, and that there also thou abidest.', 'He forgets that what he loves in the old is also found in the new, and that God is present in the new place too. "Abides" means stays or lives.'],
                ['Through birth and death, in this world or in others, wherever thou leadest me it is thou, the same, the one companion of my endless life', 'In every life and every world, the same God goes with him as his one constant companion.'],
                ['who ever linkest my heart with bonds of joy to the unfamiliar.', 'God keeps joining the poet\'s heart, with ties of joy, to what is new and unknown.'],
                ['When one knows thee, then alien there is none, then no door is shut.', 'For someone who knows God, no one is a foreigner or outsider, and every door is open.'],
                ['Oh, grant me my prayer that I may never lose the bliss of the touch of the one in the play of many.', 'His prayer: always to feel the one God within all the many different people and things of the world.'],
            ],
            'themes' => [
                ['Brotherhood', 'God makes "a brother of the stranger"; "alien there is none".'],
                ['Fear of change', 'The poet is "uneasy at heart" to leave his "accustomed shelter".'],
                ['God as constant companion', 'Through birth and death, God is "the one companion of my endless life".'],
                ['The one in the many', 'The poet prays to feel "the touch of the one in the play of many": one God in a world of variety.'],
            ],
            'devices' => [
                ['Contrast and paradox', '"brought the distant near", "a brother of the stranger", "the old in the new", "the one in the play of many".'],
                ['Metaphor', '"bonds of joy", "no door is shut".'],
                ['Apostrophe', 'The poem speaks directly to God as "thou".'],
                ['Repetition', '"Thou hast" begins the first three sentences.'],
            ],
            'qa' => [
                ['What has God done for the poet in the first stanza?', 'Made him known to friends he did not know, given him seats in homes not his own, brought the distant near and made a brother of the stranger.'],
                ['Why is the poet "uneasy at heart"?', 'Because he has to leave his "accustomed shelter", the place he is used to. He forgets that the old is present in the new and that God is there too.'],
                ['Who is "the one companion of my endless life"?', 'God, who stays with the poet through birth and death, in this world or in others.'],
                ['What does "When one knows thee, then alien there is none" mean?', 'A person who knows God sees no one as a stranger or outsider; for him no door is shut.'],
                ['What is "the touch of the one in the play of many"?', 'The feeling of the one God present in the many different people and things of the world. The poet prays never to lose its bliss.'],
                ['What is the message of "Thou hast made me known to friends"?', 'God joins people together, so that strangers become brothers. If we know God, we need not fear the new and unfamiliar, because God is everywhere.'],
            ],
        ],
        69 => [
            'slug' => 'the-same-stream-of-life',
            'name' => 'The Same Stream of Life',
            'first' => 'The same stream of life that runs through my veins night and day runs through the world and dances in rhythmic measures.',
            'text' => <<<'POEM'
The same stream of life that runs through my veins night and day runs
through the world and dances in rhythmic measures.

It is the same life that shoots in joy through the dust of the earth in
numberless blades of grass and breaks into tumultuous waves of leaves
and flowers.

It is the same life that is rocked in the ocean-cradle of birth and of
death, in ebb and in flow.

I feel my limbs are made glorious by the touch of this world of life.
And my pride is from the life-throb of ages dancing in my blood this
moment.
POEM,
            'about' => 'This is poem 69 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. The poet feels that the life in his own body is the same life that flows through the whole world.',
            'summary' => [
                'The same stream of life that runs through the poet\'s veins day and night runs through the world and dances in rhythm.',
                'It is the same life that bursts with joy out of the dust of the earth as countless blades of grass, and breaks into great waves of leaves and flowers. It is the same life that is rocked in the cradle of the ocean of birth and death, in its ebb and flow.',
                'The poet feels his body made glorious by the touch of this world of life. He is proud that the life-throb of ages is dancing in his blood at this moment.',
            ],
            'lines' => [
                ['The same stream of life that runs through my veins night and day runs through the world and dances in rhythmic measures.', 'Life is pictured as a stream. The life flowing in the poet\'s blood is the same life flowing through the whole world, moving in rhythm like a dance.'],
                ['It is the same life that shoots in joy through the dust of the earth in numberless blades of grass', 'The same life pushes up joyfully out of the soil as countless blades of grass.'],
                ['and breaks into tumultuous waves of leaves and flowers.', 'It bursts out in leaves and flowers, so many that they are like rushing waves.'],
                ['It is the same life that is rocked in the ocean-cradle of birth and of death, in ebb and in flow.', 'Birth and death are pictured as an ocean that rocks life like a cradle. Like the tide going out ("ebb") and coming in ("flow"), birth and death are part of one rhythm.'],
                ['I feel my limbs are made glorious by the touch of this world of life.', 'Feeling one with all life makes the poet\'s own body feel glorious.'],
                ['And my pride is from the life-throb of ages dancing in my blood this moment.', 'He is proud because the pulse of life that has beaten through all the ages is beating in his blood right now.'],
            ],
            'themes' => [
                ['The oneness of life', 'The life in the poet\'s veins and the life in the world are "the same".'],
                ['Joy', 'Life "dances", "shoots in joy", breaks into "tumultuous waves".'],
                ['Birth and death as one rhythm', 'Life is rocked "in the ocean-cradle of birth and of death, in ebb and in flow".'],
                ['Man and nature', 'The poet feels one with grass, leaves, flowers and ocean.'],
            ],
            'devices' => [
                ['Metaphor', '"stream of life", "ocean-cradle of birth and of death", "waves of leaves and flowers".'],
                ['Personification', 'Life "dances in rhythmic measures" and "shoots in joy".'],
                ['Repetition', '"The same stream of life", "It is the same life", "It is the same life".'],
                ['Contrast', '"birth and of death", "ebb and in flow".'],
                ['Imagery', 'Blades of grass, leaves and flowers, the ocean.'],
            ],
            'qa' => [
                ['What is the central idea of "The same stream of life"?', 'The life that flows in the poet\'s body is the same life that flows through the whole world: in grass, leaves, flowers and in birth and death. Feeling this oneness fills him with joy and pride.'],
                ['Where does the poet see the same stream of life?', 'In his own veins, in the world that dances in rhythm, in the blades of grass, in the waves of leaves and flowers, and in the ocean-cradle of birth and death.'],
                ['What does "ocean-cradle of birth and of death" mean?', 'Birth and death are pictured as an ocean that rocks life gently like a cradle; they are part of one rhythm, like the ebb and flow of the tide.'],
                ['Why does the poet feel his limbs are "made glorious"?', 'Because of "the touch of this world of life": he feels one with all life.'],
                ['What is the poet\'s pride from?', 'From "the life-throb of ages dancing in my blood this moment": the pulse of life through all ages is alive in him now.'],
                ['Which literary devices are used in Gitanjali poem 69?', 'Metaphor (stream of life, ocean-cradle), personification (life dances), repetition ("the same life"), contrast (birth and death, ebb and flow) and imagery.'],
            ],
        ],
        96 => [
            'slug' => 'when-i-go-from-hence',
            'name' => 'When I Go from Hence',
            'first' => 'When I go from hence let this be my parting word, that what I have seen is unsurpassable.',
            'text' => <<<'POEM'
When I go from hence let this be my parting word, that what I have seen
is unsurpassable.

I have tasted of the hidden honey of this lotus that expands on the
ocean of light, and thus am I blessed—let this be my parting word.

In this playhouse of infinite forms I have had my play and here have I
caught sight of him that is formless.

My whole body and my limbs have thrilled with his touch who is beyond
touch; and if the end comes here, let it come—let this be my parting
word.
POEM,
            'about' => 'This is poem 96 of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. The poet thinks of leaving this world and says what his last word will be: thanks for all he has seen and felt.',
            'summary' => [
                'When the poet leaves this world, he wants his parting word to be that what he has seen cannot be bettered.',
                'He has tasted the hidden honey of the lotus that opens on the ocean of light, and so he is blessed. In this playhouse of endless forms he has had his play, and here he has caught sight of the one who has no form.',
                'His whole body has thrilled with the touch of the one who is beyond touch. If the end comes now, let it come: this is his parting word.',
            ],
            'lines' => [
                ['When I go from hence let this be my parting word, that what I have seen is unsurpassable.', '"Go from hence" means leave this place, that is, leave this world and die. His last word will be that what he has seen in life could not be better ("unsurpassable").'],
                ['I have tasted of the hidden honey of this lotus that expands on the ocean of light, and thus am I blessed', 'The world is pictured as a lotus opening on an ocean of light, with hidden honey inside. The lotus often stands for beauty and the sacred in Indian poetry. The poet has tasted that hidden sweetness, and feels blessed.'],
                ['In this playhouse of infinite forms I have had my play and here have I caught sight of him that is formless.', 'The world is a "playhouse" full of endless shapes and forms. In it the poet has lived and played, and in it he has glimpsed God, who has no form.'],
                ['My whole body and my limbs have thrilled with his touch who is beyond touch;', 'He has felt the touch of God, who cannot be touched in an ordinary way.'],
                ['and if the end comes here, let it come—let this be my parting word.', 'He is ready to die. He has seen and felt enough, and he is grateful.'],
            ],
            'themes' => [
                ['Acceptance of death', '"if the end comes here, let it come".'],
                ['Gratitude for life', '"what I have seen is unsurpassable"; "thus am I blessed".'],
                ['God in the world', 'The formless is seen in "this playhouse of infinite forms"; the one "beyond touch" is felt.'],
            ],
            'devices' => [
                ['Refrain', '"let this be my parting word" comes three times.'],
                ['Metaphor', '"this lotus that expands on the ocean of light", "this playhouse of infinite forms".'],
                ['Paradox', 'Seeing "him that is formless" among forms; the touch of one "who is beyond touch".'],
                ['Euphemism', '"When I go from hence" and "if the end comes" speak of death gently.'],
            ],
            'qa' => [
                ['What does "When I go from hence" mean?', 'When I leave this place, that is, when I leave this world and die.'],
                ['What does the poet want his parting word to be?', 'That what he has seen in life is "unsurpassable": nothing could be better.'],
                ['What is "this playhouse of infinite forms"?', 'The world, full of endless shapes and forms, where the poet has "had my play".'],
                ['Whom has the poet caught sight of?', '"him that is formless": God, who has no form, glimpsed in the world of forms.'],
                ['What paradox is there in "his touch who is beyond touch"?', 'God cannot be touched in an ordinary way, yet the poet says his whole body has thrilled with God\'s touch.'],
                ['What is the poet\'s attitude to death in Gitanjali poem 96?', 'Calm and grateful acceptance: he has seen and felt so much that, if the end comes, he says "let it come".'],
            ],
        ],
        103 => [
            'slug' => 'in-one-salutation-to-thee',
            'name' => 'In One Salutation to Thee',
            'first' => 'In one salutation to thee, my God, let all my senses spread out and touch this world at thy feet.',
            'text' => <<<'POEM'
In one salutation to thee, my God, let all my senses spread out and
touch this world at thy feet.

Like a rain-cloud of July hung low with its burden of unshed showers
let all my mind bend down at thy door in one salutation to thee.

Let all my songs gather together their diverse strains into a single
current and flow to a sea of silence in one salutation to thee.

Like a flock of homesick cranes flying night and day back to their
mountain nests let all my life take its voyage to its eternal home in
one salutation to thee.
POEM,
            'about' => 'This is poem 103, the last poem of Gitanjali (Song Offerings), Rabindranath Tagore\'s own English prose translations of his Bengali poems. It closes the book with one complete bow to God, of the senses, the mind, the songs and the whole of life.',
            'summary' => [
                'In one salutation, one bow to God, the poet asks that all his senses spread out and touch this world at God\'s feet.',
                'Like a July rain-cloud hanging low, heavy with rain it has not yet shed, he asks that his whole mind bend down at God\'s door.',
                'He asks that all his songs, with their many different tunes, gather into one current and flow into a sea of silence. And like a flock of homesick cranes flying day and night back to their mountain nests, he asks that his whole life travel to its eternal home: all in one salutation to God.',
            ],
            'lines' => [
                ['In one salutation to thee, my God, let all my senses spread out and touch this world at thy feet.', 'A "salutation" is a greeting or bow. The poet wants every sense he has to join in one bow, reaching out to the world that lies at God\'s feet.'],
                ['Like a rain-cloud of July hung low with its burden of unshed showers let all my mind bend down at thy door in one salutation to thee.', 'A July cloud in the rainy season hangs low because it is heavy with rain. In the same way, the poet\'s mind, full of feeling, should bow low at God\'s door.'],
                ['Let all my songs gather together their diverse strains into a single current and flow to a sea of silence in one salutation to thee.', 'His many songs, with their different tunes ("diverse strains"), should join like streams into one river and flow into a sea of silence: all music ending in silent worship.'],
                ['Like a flock of homesick cranes flying night and day back to their mountain nests let all my life take its voyage to its eternal home in one salutation to thee.', 'Cranes that miss home fly day and night back to their nests in the mountains. So his whole life should travel to its "eternal home", which can be read as God, or as the end of life itself.'],
            ],
            'themes' => [
                ['Complete surrender', 'Senses, mind, songs and life all join in "one salutation".'],
                ['Unity', 'Many strains become "a single current"; everything is gathered into one.'],
                ['Homecoming', 'Life\'s voyage to "its eternal home", like homesick cranes going back to their nests.'],
                ['Ending', 'The last poem of the book: the songs flow "to a sea of silence".'],
            ],
            'devices' => [
                ['Refrain', '"in one salutation to thee" ends every stanza.'],
                ['Simile', '"Like a rain-cloud of July hung low…", "Like a flock of homesick cranes…".'],
                ['Metaphor', '"a single current", "a sea of silence", "its voyage to its eternal home".'],
                ['Imagery', 'The heavy rain-cloud, the cranes flying to mountain nests.'],
                ['Apostrophe', 'The poem speaks directly to God: "my God", "thee".'],
            ],
            'qa' => [
                ['What does "salutation" mean in Gitanjali poem 103?', 'A greeting or a bow of respect. The poet wants his senses, mind, songs and whole life to bow to God together, in one salutation.'],
                ['Why is the poet\'s mind compared to a rain-cloud of July?', 'A July rain-cloud hangs low because it is heavy with rain not yet shed. The poet\'s mind, full of feeling, should bow low at God\'s door in the same way.'],
                ['What should happen to the poet\'s songs?', 'Their "diverse strains" should gather into "a single current" and flow "to a sea of silence".'],
                ['Why does the poet mention "homesick cranes"?', 'Homesick cranes fly night and day back to their mountain nests. The poet wants his life to travel in the same way to "its eternal home".'],
                ['Which line is repeated in every stanza?', '"in one salutation to thee". It is the poem\'s refrain.'],
                ['Why is "In one salutation to thee" a fitting end to Gitanjali?', 'It gathers everything into one final bow to God: the senses, the mind, the songs and the whole of life, ending in "a sea of silence" and a voyage home.'],
            ],
        ],
    ];

    public static function url(?string $slug = null): string
    {
        return Url::to('/tagore/gitanjali'.($slug ? '/'.$slug : ''));
    }

    /** The number of the poem with this slug, or null. */
    public static function number(string $slug): ?int
    {
        foreach (self::POEMS as $n => $p) {
            if ($p['slug'] === $slug) {
                return $n;
            }
        }

        return null;
    }

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_column(self::POEMS, 'slug');
    }

    /** The poem's stanzas, each one paragraph (Gutenberg's wrapped lines joined). @return list<string> */
    public static function stanzas(int $n): array
    {
        return array_map(fn ($s) => preg_replace('/\s*\n\s*/', ' ', trim($s)), preg_split('/\n\s*\n/', self::POEMS[$n]['text']));
    }

    /** The page title (at most 60 characters before " | হাতপাখা"). */
    public static function title(int $n): string
    {
        $name = self::POEMS[$n]['name'];
        foreach ([$name.' (Gitanjali '.$n.'): Summary & Meaning', $name.': Summary & Meaning', $name.': Meaning'] as $t) {
            if (mb_strlen($t) <= 60) {
                return $t;
            }
        }

        return $name;
    }

    /** The previous and next poems that have a page: [number|null, number|null]. */
    public static function around(int $n): array
    {
        $keys = array_keys(self::POEMS);
        $i = array_search($n, $keys, true);

        return [$keys[$i - 1] ?? null, $keys[$i + 1] ?? null];
    }

    /** For the sitemap: the hub and every poem page. */
    public static function sitemap(): array
    {
        $mod = \Illuminate\Support\Carbon::parse(self::VERSION);

        return array_merge([['loc' => self::url(), 'lastmod' => $mod, 'image' => null]],
            array_map(fn ($p) => ['loc' => self::url($p['slug']), 'lastmod' => $mod, 'image' => null], array_values(self::POEMS)));
    }
}
