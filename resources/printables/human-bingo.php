<?php

// Human bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// The "find someone who" icebreaker: each square is a prompt, and players collect names. The second list suits a
// workplace or a school. Prompts are kept short (the page cuts a square at 40 letters) and safe for any group.

return [
    'title' => 'Human Bingo: Free Printable Icebreaker Cards',
    'description' => 'Free printable human bingo cards: 48 "find someone who" prompts for a class, team or party. Every card different, and you can type in your own prompts.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Human Bingo Cards',
    'lead' => 'The "find someone who" icebreaker: 48 prompts are in the box, from "plays an instrument" to "has run a 5K", and every player gets a different card to fill with names.',
    'start' => 'human',
    'count' => 30,
    'first' => [],
    'lists' => [
        'human' => ['Find someone who...', ['Has a pet cat', 'Has a pet dog', 'Speaks two languages', 'Plays an instrument',
            'Was born in another state', 'Shares your birth month', 'Is left-handed', 'Has run a 5K', 'Can whistle a tune',
            'Drinks coffee black', 'Has been to another country', 'Has a younger sibling', 'Is an only child', 'Loves spicy food',
            'Has met someone famous', 'Can ride a horse', 'Bakes bread', 'Went camping this year', 'Has broken a bone', 'Knows how to knit',
            'Wears glasses', 'Grows vegetables', 'Can do a cartwheel', 'Has moved three times or more', 'Is reading a book right now',
            'Has been on TV', 'Does not like chocolate', 'Wakes up before 6 a.m.', 'Has flown in a helicopter', 'Plays a team sport',
            'Can juggle', 'Has lived on a farm', 'Loves to dance', 'Has three or more siblings', 'Has seen two oceans',
            'Has visited ten states', 'Likes pineapple on pizza', 'Is a twin or knows twins', 'Collects something', 'Can touch their toes',
            'Has sung karaoke', 'Volunteers somewhere', 'Wears your shoe size', 'Has climbed a mountain', 'Cooks without a recipe',
            'Still has a childhood toy', 'Has no middle name', 'Can say hello in three languages'], 'Find Someone Who...'],
        'human-work' => ['Find someone who: work and school', ['Started this month', 'Has been here five years or more', 'Takes the bus or train',
            'Brings lunch from home', 'Drinks tea, not coffee', 'Has had three or more jobs', 'Went to school in another state',
            'Studied a second language', 'Keeps a plant on their desk', 'Takes a walk at lunch', 'Uses a paper planner',
            'Has worked a night shift', 'Was in a school band', 'Played a school sport', 'Has taught a class', 'Has changed careers',
            'Has worked in a restaurant', 'Shares your first initial', 'Has a pet photo on their phone', 'Is on a different team than you',
            'Has given a speech', 'Likes mornings best', 'Has a hidden talent', 'Listens to podcasts', 'Types without looking',
            'Bikes to work or school', 'Was a scout', 'Has a nickname'], 'Human Bingo'],
    ],
    'steps' => [
        ['Make the human bingo cards', [
            'The "find someone who" prompts are already in the box, one per line. Delete any that do not fit your group and type in a few that do: a local team, a shared class, a hobby you know someone has.',
            'Set the number of cards to the number of players. One card to a page leaves room to write a name in each square.',
            'Press Print. No caller\'s sheet is needed for this game, so you can leave that page out.',
        ]],
        ['Run the icebreaker', [
            'Give everyone a card and a pen. On "go", players walk around and ask each other the prompts on their card.',
            'When a person fits a prompt, they sign that square or the player writes their name in it. Each person may sign one card only once.',
            'The first player with a full line of names calls "Bingo" and reads the line aloud, so the room hears who fits what.',
        ]],
    ],
    'faq' => [
        ['What is human bingo?',
            'An icebreaker in which the squares hold descriptions of people in place of numbers: "speaks two languages", "has a pet cat", "is left-handed". Players move around the room, find a person who fits each description and collect their name in the square. It is also called people bingo, get-to-know-you bingo or "find someone who".'],
        ['How do you play human bingo with no caller?',
            'Nobody draws words. Every player works on their own card at the same time by talking to the others. The usual rule is one square per person, so a player has to speak to at least five people to finish a line. Set a time limit of ten to fifteen minutes and stop the game when the first few players have a line.'],
        ['How many people do you need for human bingo?',
            'It works from about ten players up to a full hall. With a small group, allow the same person to sign two squares on a card, or play on 3 × 3 cards. With a large group, ask for a full card so that people keep meeting each other.'],
        ['What are good human bingo questions for adults at work?',
            'Choose the list "Find someone who: work and school" under Start from a list. It has prompts about the commute, lunch, past jobs and small habits. Stay away from prompts about age, money, health, religion, politics or family plans; nobody should have to share those to play a game.'],
        ['Can I use human bingo on the first day of school?',
            'Yes. Keep the prompts that suit children (has a pet, plays a sport, has a younger sibling, can whistle) and add ones about summer and favorite subjects. For young classes use 3 × 3 cards and let children draw a smiley face in a square when a classmate fits it.'],
    ],
    'guide' => [
        ['Why human bingo works as an icebreaker', [
            'Most people find it hard to walk up to a stranger with nothing to say. A card gives them a reason and a first question, and the answer usually leads to a second one: where did you run the 5K, what do you knit. After fifteen minutes each player has spoken to a handful of people and knows one small thing about each.',
            'Because the cards differ, two players standing together are looking for different people, which keeps the room moving.',
        ], []],
        ['Rules to settle before human bingo starts', [], [
            ['One name, one square', 'a person may sign a card once, so nobody fills a line with a single friendly neighbor.'],
            ['Ask, do not guess', 'a square counts only after the player has asked the question and heard the answer.'],
            ['Your own name', 'decide whether players may sign one square on their own card; many hosts allow the FREE square for it.'],
            ['Proof on request', 'for prompts such as "can whistle a tune" or "can juggle", the winner\'s line may be put to the test.'],
        ]],
        ['Writing your own find-someone-who prompts', [
            'A good prompt is true of a few people in the room, not of everyone and not of no one. Mix easy ones that are visible (wears glasses) with ones that need a conversation (has lived on a farm). Keep each to a few words so that it fits a square, and read the list once more with the shyest guest in mind before you print.',
        ], []],
    ],
];
