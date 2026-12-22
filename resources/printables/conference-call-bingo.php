<?php

// Conference call bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Things said and seen on any phone or video meeting; the second list is common meeting phrases. No names of
// meeting software, companies or products. Words with an apostrophe are in double quotes.

return [
    'title' => 'Conference Call Bingo: Free Printable Cards',
    'description' => 'Free printable conference call bingo cards for video meetings and remote teams: "you\'re on mute", a frozen screen, a barking dog. Every card different.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Conference Call Bingo Cards',
    'lead' => 'A team game for the weekly video meeting: 46 conference call moments are in the box, from "you\'re on mute" to a cat on the keyboard, and every coworker gets a different card.',
    'start' => 'conference-call',
    'count' => 12,
    'first' => [],
    'lists' => [
        'conference-call' => ['On the call', ["\"You're on mute\"", '"Can you hear me?"', '"Can you see my screen?"', '"You go ahead"',
            '"Sorry, I was on mute"', '"I have a hard stop"', "\"Let's take that offline\"", '"Can everyone see this?"',
            '"I will share my screen"', '"Is everyone here?"', "\"Let's give them a minute\"", '"Next slide, please"',
            '"Sorry, go ahead"', '"You cut out"', '"Who just joined?"', '"I need to drop"', 'Frozen screen', 'Echo', 'Barking dog',
            'Cat on the keyboard', 'Child walks in', 'Doorbell rings', 'Someone eating', 'Loud typing', 'Background noise',
            'Wrong screen shared', 'Camera off', 'Camera pointed at the ceiling', 'Virtual background', 'Bad lighting', 'Someone joins late',
            'Someone leaves early', 'Two people talk at once', 'Long silence', 'Meeting runs over', 'Meeting ends early', 'Connection drops',
            'Dialing in from a car', 'Chat message by mistake', 'Unmuted by accident', 'Coffee sip', 'Pet on a lap', 'Wave goodbye',
            'Same question twice', 'Follow-up meeting planned', 'Screen share lag'], 'Conference Call Bingo'],
        'meeting-phrases' => ['Meeting phrases', ['Circle back', 'Touch base', 'Deep dive', 'Low-hanging fruit', 'Moving forward', 'Action items',
            'Bandwidth', 'On the same page', 'Big picture', 'Win-win', 'Game changer', 'Think outside the box', 'At the end of the day',
            'Quick question', 'Loop in', 'Heads-up', 'Ballpark figure', 'Bottom line', 'Next steps', 'Take it offline', 'Ping me',
            'Put a pin in it', 'Best practice', 'Hit the ground running', 'Raise the bar', 'Level set', 'Move the needle', 'Quick win'],
            'Meeting Phrase Bingo'],
    ],
    'steps' => [
        ['Before the meeting', [
            'The conference call list is in the box. Add the sayings your own team is known for, and remove any line that would single out one person.',
            'Set the number of cards to the number of people on the call. One card to a page is easiest to read on a screen.',
            'Press Print and choose "Save as PDF" in the print window, then send each coworker a different page.',
        ]],
        ['On the call', [
            'Everyone keeps their card beside the keyboard, on paper or open on a second screen.',
            'A square is marked when the thing is said or happens. No one may cause a square on purpose.',
            'The first full line types "Bingo" in the chat. The host checks it at the end, so the meeting is not stopped.',
        ]],
    ],
    'faq' => [
        ['What is conference call bingo?',
            'A light game for phone and video meetings. The squares hold the small things that happen on nearly every call: "you\'re on mute", a frozen screen, a barking dog, two people talking at once. Players mark them as they come up. Remote teams use it to add some fun to a weekly meeting.'],
        ['How do I share bingo cards with a remote team?',
            'Make one set with as many cards as there are players, press Print, and save the set as a PDF from the print window. Each page is a different card; send one page to each person, or share the whole file and give each player a page number. Nothing is sent to us or stored by this page.'],
        ['Is it rude to play bingo during a work meeting?',
            'It can be if it is done in secret. Played openly, with the manager\'s agreement and at a suitable meeting such as a team social or a Friday wrap-up, it is a shared joke and not a comment on anyone. Do not play it in a meeting with clients, in a review, or while someone is sharing hard news.'],
        ['Can the host call a game of bingo on a video call?',
            'Yes. For a called game, the host opens the on-screen caller on this page and shares that window with the meeting. It shows one word at a time in a mixed-up order. Players mark their cards and type "Bingo" in the chat. This works well for a virtual team party.'],
        ['What is the meeting phrases list for?',
            'It holds 28 well-worn office phrases such as "circle back", "touch base" and "low-hanging fruit". Players mark a phrase each time someone says it in earnest. It is best kept for a relaxed team that can laugh at its own habits; it is a game about the language of meetings, not about the people in them.'],
    ],
    'guide' => [
        ['Why remote teams play conference call bingo', [
            'People who work apart miss the small talk that happens on the way to a meeting room. A shared game gives a remote team a running joke of its own. The moments on the card are ones everybody causes sooner or later, the manager included, and that is what makes the game friendly: today\'s frozen screen is yours, next week\'s is mine.',
        ], []],
        ['Formats for a virtual team', [], [
            ['Weekly card', 'everyone keeps one card for a week of meetings and posts a photo of the first full line.'],
            ['Party round', 'a called game of ten minutes at a virtual celebration, with the host sharing the caller window.'],
            ['Phrase watch', 'the meeting phrases list, played quietly through one long planning meeting.'],
            ['Team card', 'one shared card for the whole team; when it is full, the team earns a meeting-free afternoon.'],
        ]],
        ['Prizes that can be sent from afar', [
            'With a team spread over several cities, choose prizes that need no shipping: the right to pick the next meeting\'s opening question, an early finish on Friday if the manager agrees, or a coffee gift card sent by email. The honor of holding the title until the next game is often enough.',
        ], []],
    ],
];
