<?php

namespace App\Support;

/**
 * D393: free printables and calculators in English, for readers in the USA (owner, 2026-12-06: "I want to target all USA
 * people"; direct addresses, not /en/). Each tool has its own top-level address, like the Bengali tools (D376), and one
 * English hub (/free-printables/). A tool's steps and questions live in resources/printables/{slug}.php, so each tool's
 * words sit beside nothing else's. Everything a tool does with what the reader types or chooses happens in their browser.
 */
final class Printables
{
    public const HUB = 'free-printables';

    /** The calendar years with their own pages (/printable-calendar-2027/, /federal-holidays-2027/). */
    public const YEARS = [2026, 2027, 2028];

    /** slug => [name, short name, one line, group, the view's data-tool name] */
    public const LIST = [
        'printable-calendar' => [
            'name' => 'Printable Calendar with US Holidays',
            'short' => 'Printable calendar',
            'what' => 'A free calendar to print: the whole year on one page or a page per month, with US federal holidays and their observed days.',
            'group' => 'Calendars',
        ],
        'federal-holidays' => [
            'name' => 'US Federal Holidays',
            'short' => 'Federal holidays',
            'what' => 'Every US federal holiday with its date, weekday and the day it is observed when it falls on a weekend.',
            'group' => 'Calendars',
        ],
        'high-school-gpa-calculator' => [
            'name' => 'High School GPA Calculator',
            'short' => 'High school GPA',
            'what' => 'Weighted and unweighted GPA for honors, AP and IB classes, on the 4.0 or 5.0 scale, with your cumulative GPA.',
            'group' => 'School',
        ],
        'college-gpa-calculator' => [
            'name' => 'College GPA Calculator',
            'short' => 'College GPA',
            'what' => 'Semester and cumulative college GPA from your letter grades and credit hours, with plus and minus grades.',
            'group' => 'School',
        ],
        'final-grade-calculator' => [
            'name' => 'Final Grade Calculator',
            'short' => 'Final grade',
            'what' => 'What you need on the final exam to get the grade you want, from your current grade and the final\'s weight.',
            'group' => 'School',
        ],
        'name-tracing-worksheet' => [
            'name' => 'Name Tracing Worksheet Maker',
            'short' => 'Name tracing',
            'what' => 'Type a child\'s name and print a tracing sheet: dotted letters on handwriting lines, one page per name for a class.',
            'group' => 'Kids',
        ],
        'passport-photo-2x2' => [
            'name' => 'US Passport Photo Maker (2x2)',
            'short' => 'Passport photo 2x2',
            'what' => 'Crop your photo to the 2 x 2 inch US passport size and print six on one 4 x 6 photo. Your photo never leaves your phone.',
            'group' => 'Everyday',
        ],
        'bingo-card-generator' => [
            'name' => 'Bingo Card Generator',
            'short' => 'Bingo cards',
            'what' => 'Print bingo cards with numbers or your own words: baby shower, classroom, holiday or party bingo, every card different.',
            'group' => 'Bingo and word games',
        ],
        'word-search-maker' => [
            'name' => 'Word Search Maker',
            'short' => 'Word search',
            'what' => 'Type your words and print a word search puzzle, easy to hard, with its answer key.',
            'group' => 'Bingo and word games',
        ],
        // The stand-alone puzzle pages (App\Support\PuzzlePages): their own controller and views, drawn with the activity packs' code
        'printable-mazes' => [
            'name' => 'Printable Mazes for Kids',
            'short' => 'Printable mazes',
            'what' => 'Easy, medium and hard mazes to print, up to six different ones at a time, each with its solution page.',
            'group' => 'Kids',
        ],
        'color-by-number' => [
            'name' => 'Color by Number Printables',
            'short' => 'Color by number',
            'what' => 'Twenty-eight black-and-white pictures to color square by square, from a butterfly to a rocket, and a blank grid for a child\'s own.',
            'group' => 'Kids',
        ],
        'word-scramble-maker' => [
            'name' => 'Word Scramble Maker',
            'short' => 'Word scramble',
            'what' => 'Type your own words and print a word scramble worksheet, with a word box if you like and an answer key.',
            'group' => 'Kids',
        ],
        // The daily game of opening lines (App\Support\FirstLines): its own controller and view, listed here so the hub, the sitemap and the reserved addresses know it
        'first-lines' => [
            'name' => 'First Lines: the Daily Opening-Line Game',
            'short' => 'First Lines',
            'what' => 'A new puzzle every day: read the opening line of a classic book and name the book in five guesses, with a clue after each miss.',
            'group' => 'Bingo and word games',
        ],
        // D432 (owner, after the Keyword Planner check of 15 Dec 2026): themed bingo pages, raffle tickets, seating charts
        'bridal-shower-bingo' => [
            'name' => 'Bridal Shower Bingo',
            'short' => 'Bridal shower bingo',
            'what' => 'Printable bridal shower bingo cards with gift words, ready to print or change, every card different.',
            'group' => 'Bingo and word games',
        ],
        'baby-shower-bingo' => [
            'name' => 'Baby Shower Bingo',
            'short' => 'Baby shower bingo',
            'what' => 'Printable baby shower bingo cards with baby gift words, ready to print or change, every card different.',
            'group' => 'Bingo and word games',
        ],
        'christmas-bingo' => [
            'name' => 'Christmas Bingo',
            'short' => 'Christmas bingo',
            'what' => 'Printable Christmas bingo cards with holiday words for a class, family or office party, every card different.',
            'group' => 'Holidays and seasons',
        ],
        'classroom-bingo' => [
            'name' => 'Classroom Bingo',
            'short' => 'Classroom bingo',
            'what' => 'Printable bingo for the classroom: sight words, math facts or your own vocabulary, one different card per student.',
            'group' => 'Bingo and word games',
        ],
        // D452: three more themes; the two festival ones are not offered by the big bingo sites
        'music-bingo' => [
            'name' => 'Music Bingo',
            'short' => 'Music bingo',
            'what' => 'Printable music bingo cards with 50 well-known song titles, or your own playlist, every card different.',
            'group' => 'Bingo and word games',
        ],
        'diwali-bingo' => [
            'name' => 'Diwali Bingo',
            'short' => 'Diwali bingo',
            'what' => 'Printable Diwali bingo cards with festival words: diyas, rangoli, sweets and more, for a class, family or party.',
            'group' => 'South Asian celebrations',
        ],
        'durga-puja-bingo' => [
            'name' => 'Durga Puja Bingo',
            'short' => 'Durga Puja bingo',
            'what' => 'Printable Durga Puja bingo cards with the words of the festival, from dhak to bhog, for a puja association or family.',
            'group' => 'South Asian celebrations',
        ],
        // More ready-made themes: South Asian occasions, then the holidays and seasons of the year (own words each, D432)
        'mehndi-bingo' => [
            'name' => 'Mehndi Bingo',
            'short' => 'Mehndi bingo',
            'what' => 'Printable mehndi bingo cards for a henna night: henna cone, paisley, dholki and bangles, every card different.',
            'group' => 'South Asian celebrations',
        ],
        'sangeet-bingo' => [
            'name' => 'Sangeet Bingo',
            'short' => 'Sangeet bingo',
            'what' => 'Printable sangeet bingo cards: family dances, dhol, speeches and other moments for guests to spot through the night.',
            'group' => 'South Asian celebrations',
        ],
        'indian-wedding-bingo' => [
            'name' => 'Indian Wedding Bingo',
            'short' => 'Indian wedding bingo',
            'what' => 'Printable Indian wedding bingo cards for guests: baraat, mandap, varmala, pheras and vidaai, or your own ceremony\'s words.',
            'group' => 'South Asian celebrations',
        ],
        'holi-bingo' => [
            'name' => 'Holi Bingo',
            'short' => 'Holi bingo',
            'what' => 'Printable Holi bingo cards with words of the festival of colors: gulal, pichkari, thandai and gujiya.',
            'group' => 'South Asian celebrations',
        ],
        'eid-bingo' => [
            'name' => 'Eid Bingo',
            'short' => 'Eid bingo',
            'what' => 'Printable Eid bingo cards with words of the day: crescent moon, Eid prayer, eidi, new clothes and sheer khurma.',
            'group' => 'South Asian celebrations',
        ],
        'desi-baby-shower-bingo' => [
            'name' => 'Desi Baby Shower Bingo',
            'short' => 'Desi baby shower bingo',
            'what' => 'Printable bingo for a godh bharai, seemantham or shaad: bangles, blessings, sweets and baby gifts on every card.',
            'group' => 'South Asian celebrations',
        ],
        'valentines-bingo' => [
            'name' => 'Valentine\'s Day Bingo',
            'short' => 'Valentine\'s bingo',
            'what' => 'Printable Valentine\'s Day bingo cards with hearts, roses, cupid and candy, one different card per student.',
            'group' => 'Holidays and seasons',
        ],
        'easter-bingo' => [
            'name' => 'Easter Bingo',
            'short' => 'Easter bingo',
            'what' => 'Printable Easter bingo cards with eggs, bunny, basket and lilies, plus a spring list for the classroom.',
            'group' => 'Holidays and seasons',
        ],
        'st-patricks-day-bingo' => [
            'name' => 'St. Patrick\'s Day Bingo',
            'short' => 'St. Patrick\'s Day bingo',
            'what' => 'Printable St. Patrick\'s Day bingo cards with shamrock, leprechaun, pot of gold and rainbow for March 17.',
            'group' => 'Holidays and seasons',
        ],
        'new-years-eve-bingo' => [
            'name' => 'New Year\'s Eve Bingo',
            'short' => 'New Year\'s Eve bingo',
            'what' => 'Printable New Year\'s Eve bingo cards with countdown, confetti and fireworks, plus resolution bingo.',
            'group' => 'Holidays and seasons',
        ],
        'football-bingo' => [
            'name' => 'Football Bingo',
            'short' => 'Football bingo',
            'what' => 'Printable football bingo cards for a watch party: touchdown, fumble, penalty flag, and a list for the commercials.',
            'group' => 'Holidays and seasons',
        ],
        'road-trip-bingo' => [
            'name' => 'Road Trip Bingo',
            'short' => 'Road trip bingo',
            'what' => 'Printable car bingo for a long drive: things to spot from the window, plus license plate bingo with all 50 states.',
            'group' => 'Holidays and seasons',
        ],
        // D457: the library grows to 71 themes: the year's seasons, parties and gatherings, classroom bingo (own words each, D432)
        'winter-bingo' => [
            'name' => 'Winter Bingo',
            'short' => 'Winter bingo',
            'what' => 'Printable winter bingo cards with no holiday words: snowflake, mittens, sled and hot cocoa, every card different.',
            'group' => 'Holidays and seasons',
        ],
        '100-days-of-school-bingo' => [
            'name' => '100 Days of School Bingo',
            'short' => '100 days of school bingo',
            'what' => 'Printable bingo cards for the 100th day of school: hundred chart, counting by tens, ten frames and a paper chain.',
            'group' => 'Holidays and seasons',
        ],
        'lunar-new-year-bingo' => [
            'name' => 'Lunar New Year Bingo',
            'short' => 'Lunar New Year bingo',
            'what' => 'Printable Lunar New Year bingo cards: red envelope, lantern, dumplings, lion dance and the twelve zodiac animals.',
            'group' => 'Holidays and seasons',
        ],
        'mardi-gras-bingo' => [
            'name' => 'Mardi Gras Bingo',
            'short' => 'Mardi Gras bingo',
            'what' => 'Printable Mardi Gras bingo cards for a Fat Tuesday party: beads, king cake, masks, floats and a brass band.',
            'group' => 'Holidays and seasons',
        ],
        'spring-bingo' => [
            'name' => 'Spring Bingo',
            'short' => 'Spring bingo',
            'what' => 'Printable spring bingo cards for a class or a nature walk: tulip, robin, puddle, butterfly and kite.',
            'group' => 'Holidays and seasons',
        ],
        'earth-day-bingo' => [
            'name' => 'Earth Day Bingo',
            'short' => 'Earth Day bingo',
            'what' => 'Printable Earth Day bingo cards for April 22: recycle, compost, pollinator and solar panel, with a week of things to do.',
            'group' => 'Holidays and seasons',
        ],
        'mothers-day-bingo' => [
            'name' => 'Mother\'s Day Bingo',
            'short' => 'Mother\'s Day bingo',
            'what' => 'Printable Mother\'s Day bingo cards for brunch: flowers, breakfast in bed, hugs, and a list of things mom says.',
            'group' => 'Holidays and seasons',
        ],
        'cinco-de-mayo-bingo' => [
            'name' => 'Cinco de Mayo Bingo',
            'short' => 'Cinco de Mayo bingo',
            'what' => 'Printable Cinco de Mayo bingo cards: mariachi, papel picado, tamales and folk dance, with a list of Spanish words.',
            'group' => 'Holidays and seasons',
        ],
        'graduation-bingo' => [
            'name' => 'Graduation Bingo',
            'short' => 'Graduation bingo',
            'what' => 'Printable graduation bingo cards to mark quietly during the ceremony: tassel, diploma, long speech and the cap toss.',
            'group' => 'Holidays and seasons',
        ],
        'fathers-day-bingo' => [
            'name' => 'Father\'s Day Bingo',
            'short' => 'Father\'s Day bingo',
            'what' => 'Printable Father\'s Day bingo cards for the cookout: grill, toolbox, dad joke, and a list of things dad says.',
            'group' => 'Holidays and seasons',
        ],
        'fourth-of-july-bingo' => [
            'name' => 'Fourth of July Bingo',
            'short' => 'Fourth of July bingo',
            'what' => 'Printable Fourth of July bingo cards for the wait before the fireworks: flag, parade, sparkler and watermelon.',
            'group' => 'Holidays and seasons',
        ],
        'summer-bingo' => [
            'name' => 'Summer Bingo',
            'short' => 'Summer bingo',
            'what' => 'Printable summer bingo cards for camp and the last day of school: beach, ice cream, fireflies, and a summer bucket list.',
            'group' => 'Holidays and seasons',
        ],
        'fall-bingo' => [
            'name' => 'Fall Bingo',
            'short' => 'Fall bingo',
            'what' => 'Printable fall bingo cards for a harvest party: leaves, acorn, scarecrow, hayride and apple cider, no holiday words.',
            'group' => 'Holidays and seasons',
        ],
        'halloween-bingo' => [
            'name' => 'Halloween Bingo',
            'short' => 'Halloween bingo',
            'what' => 'Printable Halloween bingo cards for a class party: ghost, black cat, jack-o\'-lantern and candy corn, with a trick-or-treat walk list.',
            'group' => 'Holidays and seasons',
        ],
        'thanksgiving-bingo' => [
            'name' => 'Thanksgiving Bingo',
            'short' => 'Thanksgiving bingo',
            'what' => 'Printable Thanksgiving bingo cards for the family table: turkey, stuffing, pumpkin pie and the kids\' table.',
            'group' => 'Holidays and seasons',
        ],
        'ramadan-bingo' => [
            'name' => 'Ramadan Bingo',
            'short' => 'Ramadan bingo',
            'what' => 'Printable Ramadan bingo cards for children and families: crescent moon, iftar, dates and lantern, with a good deeds card.',
            'group' => 'South Asian celebrations',
        ],
        'navratri-bingo' => [
            'name' => 'Navratri Bingo',
            'short' => 'Navratri bingo',
            'what' => 'Printable Navratri bingo cards for garba night: dandiya sticks, chaniya choli, dhol and aarti, every card different.',
            'group' => 'South Asian celebrations',
        ],
        'haldi-bingo' => [
            'name' => 'Haldi Bingo',
            'short' => 'Haldi bingo',
            'what' => 'Printable haldi bingo cards for the turmeric ceremony: marigold, yellow outfits, turmeric paste and dhol.',
            'group' => 'South Asian celebrations',
        ],
        'human-bingo' => [
            'name' => 'Human Bingo',
            'short' => 'Human bingo',
            'what' => 'Printable "find someone who" icebreaker cards for a class, a team or a party: every card a different mix of prompts.',
            'group' => 'Parties and gatherings',
        ],
        'office-party-bingo' => [
            'name' => 'Office Party Bingo',
            'short' => 'Office party bingo',
            'what' => 'Printable bingo cards for a staff party: potluck table, gift swap, group photo and the boss\'s speech.',
            'group' => 'Parties and gatherings',
        ],
        'birthday-bingo' => [
            'name' => 'Birthday Bingo',
            'short' => 'Birthday bingo',
            'what' => 'Printable birthday bingo cards for kids and adults: cake, candles, balloons and presents, with the name on top.',
            'group' => 'Parties and gatherings',
        ],
        'family-reunion-bingo' => [
            'name' => 'Family Reunion Bingo',
            'short' => 'Family reunion bingo',
            'what' => 'Printable reunion bingo for all ages: group photo, potato salad, old stories, plus a "find a relative who" list.',
            'group' => 'Parties and gatherings',
        ],
        'retirement-party-bingo' => [
            'name' => 'Retirement Party Bingo',
            'short' => 'Retirement party bingo',
            'what' => 'Printable bingo cards for a retirement send-off: farewell speech, gold watch, last day and plans for what comes next.',
            'group' => 'Parties and gatherings',
        ],
        'bachelorette-bingo' => [
            'name' => 'Bachelorette Bingo',
            'short' => 'Bachelorette bingo',
            'what' => 'Clean printable bachelorette bingo: bride sash, group selfie, dance floor, plus a photo scavenger hunt list.',
            'group' => 'Parties and gatherings',
        ],
        'gender-reveal-bingo' => [
            'name' => 'Gender Reveal Bingo',
            'short' => 'Gender reveal bingo',
            'what' => 'Printable bingo cards for the wait before the reveal: team pink, team blue, the countdown and old wives\' tales.',
            'group' => 'Parties and gatherings',
        ],
        'wedding-bingo' => [
            'name' => 'Wedding Bingo',
            'short' => 'Wedding bingo',
            'what' => 'Printable reception bingo for wedding guests: first dance, cake cutting, bouquet toss, with an "I spy" list for kids.',
            'group' => 'Parties and gatherings',
        ],
        'housewarming-bingo' => [
            'name' => 'Housewarming Bingo',
            'short' => 'Housewarming bingo',
            'what' => 'Printable bingo cards for a new home party: house tour, moving boxes, new keys, plus housewarming gift bingo.',
            'group' => 'Parties and gatherings',
        ],
        'anniversary-bingo' => [
            'name' => 'Anniversary Bingo',
            'short' => 'Anniversary bingo',
            'what' => 'Printable bingo cards for a 25th, 50th or any wedding anniversary party: wedding photo, their song, the love story.',
            'group' => 'Parties and gatherings',
        ],
        'bible-bingo' => [
            'name' => 'Bible Bingo',
            'short' => 'Bible bingo',
            'what' => 'Printable Bible bingo for Sunday school and church groups: well-known people and stories, plus books of the Bible.',
            'group' => 'Parties and gatherings',
        ],
        'senior-bingo' => [
            'name' => 'Senior Bingo',
            'short' => 'Senior bingo',
            'what' => 'Large print word bingo for senior centers and care homes: familiar everyday words and a "finish the pair" round.',
            'group' => 'Parties and gatherings',
        ],
        'fundraiser-bingo' => [
            'name' => 'Fundraiser Bingo',
            'short' => 'Fundraiser bingo',
            'what' => 'Printable cards for a school or charity bingo night: up to 100 different cards, a caller\'s sheet and themed word rounds.',
            'group' => 'Parties and gatherings',
        ],
        'camping-bingo' => [
            'name' => 'Camping Bingo',
            'short' => 'Camping bingo',
            'what' => 'Printable campsite bingo for kids: tent, campfire, lantern and chipmunk, plus a night list for around the fire.',
            'group' => 'Parties and gatherings',
        ],
        'movie-night-bingo' => [
            'name' => 'Movie Night Bingo',
            'short' => 'Movie night bingo',
            'what' => 'Printable bingo that works with any film: a chase, a plot twist, a happy ending, plus a list for family films.',
            'group' => 'Parties and gatherings',
        ],
        'conference-call-bingo' => [
            'name' => 'Conference Call Bingo',
            'short' => 'Conference call bingo',
            'what' => 'Printable bingo for video meetings and remote teams: "you\'re on mute", a frozen screen, a barking dog.',
            'group' => 'Parties and gatherings',
        ],
        'travel-bingo' => [
            'name' => 'Travel Bingo',
            'short' => 'Travel bingo',
            'what' => 'Printable airport and plane bingo for kids: suitcase, pilot, boarding pass, window seat and clouds.',
            'group' => 'Parties and gatherings',
        ],
        'nature-walk-bingo' => [
            'name' => 'Nature Walk Bingo',
            'short' => 'Nature walk bingo',
            'what' => 'Printable nature scavenger hunt bingo for kids: acorn, feather, spider web, plus a five-senses list.',
            'group' => 'Parties and gatherings',
        ],
        'back-to-school-bingo' => [
            'name' => 'Back to School Bingo',
            'short' => 'Back to school bingo',
            'what' => 'A first-day icebreaker: students find classmates who fit each square and collect their signatures.',
            'group' => 'Classroom bingo',
        ],
        'reading-bingo' => [
            'name' => 'Reading Bingo',
            'short' => 'Reading bingo',
            'what' => 'A reading challenge card: places to read and kinds of books to try, colored in as each is done.',
            'group' => 'Classroom bingo',
        ],
        'sight-word-bingo' => [
            'name' => 'Sight Word Bingo',
            'short' => 'Sight word bingo',
            'what' => 'Common words for early readers on a different card for every child, with a caller\'s sheet.',
            'group' => 'Classroom bingo',
        ],
        'alphabet-bingo' => [
            'name' => 'Alphabet Bingo',
            'short' => 'Alphabet bingo',
            'what' => 'Letters Aa to Zz and a first word for each, for preschool and kindergarten.',
            'group' => 'Classroom bingo',
        ],
        'multiplication-bingo' => [
            'name' => 'Multiplication Bingo',
            'short' => 'Multiplication bingo',
            'what' => 'Times tables practice: the cards hold the answers and the teacher calls the facts.',
            'group' => 'Classroom bingo',
        ],
        'addition-bingo' => [
            'name' => 'Addition Bingo',
            'short' => 'Addition bingo',
            'what' => 'Addition facts for first and second grade: the cards hold the sums and the teacher calls the facts.',
            'group' => 'Classroom bingo',
        ],
        'vocabulary-bingo' => [
            'name' => 'Vocabulary Bingo',
            'short' => 'Vocabulary bingo',
            'what' => 'Paste any word list, read out the definitions and let students find the words.',
            'group' => 'Classroom bingo',
        ],
        'kindness-bingo' => [
            'name' => 'Kindness Bingo',
            'short' => 'Kindness bingo',
            'what' => 'A challenge card of small kind acts for school or home, marked off one square at a time.',
            'group' => 'Classroom bingo',
        ],
        'animal-bingo' => [
            'name' => 'Animal Bingo',
            'short' => 'Animal bingo',
            'what' => 'Wild animals, farm animals and pets, called by name, by sound or by a clue.',
            'group' => 'Classroom bingo',
        ],
        'science-bingo' => [
            'name' => 'Science Bingo',
            'short' => 'Science bingo',
            'what' => 'Science terms for review: general science, space and living things, called by clue.',
            'group' => 'Classroom bingo',
        ],
        'us-states-bingo' => [
            'name' => 'US States Bingo',
            'short' => 'US states bingo',
            'what' => 'All 50 states, or their capitals, on a different card for every student.',
            'group' => 'Classroom bingo',
        ],
        'music-class-bingo' => [
            'name' => 'Music Class Bingo',
            'short' => 'Music class bingo',
            'what' => 'Instruments and music terms for the music room, called by word, sound or symbol.',
            'group' => 'Classroom bingo',
        ],
        'esl-bingo' => [
            'name' => 'ESL Bingo',
            'short' => 'ESL bingo',
            'what' => 'Everyday English words for beginning learners: things, actions and describing words.',
            'group' => 'Classroom bingo',
        ],
        'spanish-bingo' => [
            'name' => 'Spanish Bingo',
            'short' => 'Spanish bingo',
            'what' => 'First Spanish words for beginners: greetings, numbers, colors, family, days and months.',
            'group' => 'Classroom bingo',
        ],
        'end-of-year-bingo' => [
            'name' => 'End of Year Bingo',
            'short' => 'End of year bingo',
            'what' => 'A last-week signing game: classmates sign squares about the year\'s memories and summer plans.',
            'group' => 'Classroom bingo',
        ],
        'summer-reading-bingo' => [
            'name' => 'Summer Reading Bingo',
            'short' => 'Summer reading bingo',
            'what' => 'A take-home reading challenge for the summer break, with a list for children not yet reading alone.',
            'group' => 'Classroom bingo',
        ],
        'raffle-ticket-generator' => [
            'name' => 'Raffle Ticket Generator',
            'short' => 'Raffle tickets',
            'what' => 'Printable raffle tickets with numbers: your event, prize and price on each ticket, a numbered stub to keep, cut lines.',
            'group' => 'Events',
        ],
        'seating-chart-maker' => [
            'name' => 'Seating Chart Maker',
            'short' => 'Seating chart',
            'what' => 'Make a classroom seating chart from your class list: rows or groups, mix seats at random, print. With a name picker and group maker.',
            'group' => 'School',
        ],
        'classic-poems-and-stories' => [
            'name' => 'Classic Poems and Short Stories',
            'short' => 'Classics study guides',
            'what' => 'The full text of poems and stories taught in American schools, with summary, line-by-line meaning, questions and answers, and a quiz.',
            'group' => 'Reading',
        ],
    ];

    /** The tools a person using this one most likely needs next, nearest first. */
    public const RELATED = [
        'printable-calendar' => ['federal-holidays', 'bingo-card-generator', 'word-search-maker'],
        'federal-holidays' => ['printable-calendar', 'bingo-card-generator'],
        'high-school-gpa-calculator' => ['final-grade-calculator', 'college-gpa-calculator', 'classic-poems-and-stories'],
        'college-gpa-calculator' => ['final-grade-calculator', 'high-school-gpa-calculator'],
        'final-grade-calculator' => ['high-school-gpa-calculator', 'college-gpa-calculator', 'classic-poems-and-stories'],
        'name-tracing-worksheet' => ['word-search-maker', 'bingo-card-generator', 'printable-calendar'],
        'passport-photo-2x2' => ['printable-calendar', 'federal-holidays'],
        'bingo-card-generator' => ['word-search-maker', 'name-tracing-worksheet', 'printable-calendar'],
        'word-search-maker' => ['bingo-card-generator', 'name-tracing-worksheet', 'classic-poems-and-stories'],
        'classic-poems-and-stories' => ['final-grade-calculator', 'word-search-maker'],
        'bridal-shower-bingo' => ['baby-shower-bingo', 'bingo-card-generator', 'raffle-ticket-generator'],
        'baby-shower-bingo' => ['bridal-shower-bingo', 'bingo-card-generator', 'raffle-ticket-generator'],
        'christmas-bingo' => ['classroom-bingo', 'bingo-card-generator', 'word-search-maker'],
        'classroom-bingo' => ['seating-chart-maker', 'word-search-maker', 'name-tracing-worksheet'],
        'music-bingo' => ['christmas-bingo', 'bingo-card-generator', 'raffle-ticket-generator'],
        'diwali-bingo' => ['durga-puja-bingo', 'holi-bingo', 'eid-bingo', 'indian-wedding-bingo', 'bingo-card-generator', 'printable-calendar'],
        'durga-puja-bingo' => ['diwali-bingo', 'holi-bingo', 'indian-wedding-bingo', 'bingo-card-generator', 'raffle-ticket-generator'],
        'mehndi-bingo' => ['sangeet-bingo', 'indian-wedding-bingo', 'desi-baby-shower-bingo', 'diwali-bingo', 'durga-puja-bingo', 'bridal-shower-bingo'],
        'sangeet-bingo' => ['mehndi-bingo', 'indian-wedding-bingo', 'music-bingo', 'diwali-bingo', 'durga-puja-bingo', 'holi-bingo'],
        'indian-wedding-bingo' => ['mehndi-bingo', 'sangeet-bingo', 'desi-baby-shower-bingo', 'diwali-bingo', 'durga-puja-bingo', 'bridal-shower-bingo'],
        'holi-bingo' => ['diwali-bingo', 'durga-puja-bingo', 'eid-bingo', 'indian-wedding-bingo', 'easter-bingo'],
        'eid-bingo' => ['holi-bingo', 'diwali-bingo', 'durga-puja-bingo', 'mehndi-bingo', 'desi-baby-shower-bingo'],
        'desi-baby-shower-bingo' => ['baby-shower-bingo', 'mehndi-bingo', 'indian-wedding-bingo', 'diwali-bingo', 'durga-puja-bingo', 'eid-bingo'],
        'valentines-bingo' => ['classroom-bingo', 'st-patricks-day-bingo', 'easter-bingo', 'word-search-maker'],
        'easter-bingo' => ['st-patricks-day-bingo', 'classroom-bingo', 'holi-bingo', 'word-search-maker'],
        'st-patricks-day-bingo' => ['easter-bingo', 'valentines-bingo', 'classroom-bingo', 'word-search-maker'],
        'new-years-eve-bingo' => ['christmas-bingo', 'music-bingo', 'football-bingo', 'printable-calendar'],
        'football-bingo' => ['music-bingo', 'new-years-eve-bingo', 'raffle-ticket-generator', 'bingo-card-generator'],
        'road-trip-bingo' => ['word-search-maker', 'classroom-bingo', 'music-bingo', 'printable-calendar'],
        'winter-bingo' => ['christmas-bingo', 'new-years-eve-bingo', '100-days-of-school-bingo', 'valentines-bingo', 'classroom-bingo', 'word-search-maker'],
        '100-days-of-school-bingo' => ['classroom-bingo', 'winter-bingo', 'valentines-bingo', 'word-search-maker', 'name-tracing-worksheet'],
        'lunar-new-year-bingo' => ['new-years-eve-bingo', 'winter-bingo', 'valentines-bingo', 'classroom-bingo', 'printable-calendar'],
        'mardi-gras-bingo' => ['music-bingo', 'valentines-bingo', 'st-patricks-day-bingo', 'easter-bingo', 'raffle-ticket-generator'],
        'spring-bingo' => ['easter-bingo', 'earth-day-bingo', 'st-patricks-day-bingo', 'mothers-day-bingo', 'classroom-bingo', 'word-search-maker'],
        'earth-day-bingo' => ['spring-bingo', 'classroom-bingo', 'easter-bingo', 'summer-bingo', 'word-search-maker'],
        'mothers-day-bingo' => ['fathers-day-bingo', 'spring-bingo', 'baby-shower-bingo', 'bridal-shower-bingo', 'graduation-bingo'],
        'cinco-de-mayo-bingo' => ['music-bingo', 'spring-bingo', 'mothers-day-bingo', 'classroom-bingo', 'word-search-maker'],
        'graduation-bingo' => ['summer-bingo', 'classroom-bingo', 'music-bingo', 'mothers-day-bingo', 'fathers-day-bingo', 'raffle-ticket-generator'],
        'fathers-day-bingo' => ['mothers-day-bingo', 'fourth-of-july-bingo', 'summer-bingo', 'graduation-bingo', 'football-bingo'],
        'fourth-of-july-bingo' => ['summer-bingo', 'fathers-day-bingo', 'road-trip-bingo', 'music-bingo', 'federal-holidays'],
        'summer-bingo' => ['road-trip-bingo', 'fourth-of-july-bingo', 'graduation-bingo', 'fall-bingo', 'classroom-bingo', 'word-search-maker'],
        'fall-bingo' => ['halloween-bingo', 'thanksgiving-bingo', 'football-bingo', 'classroom-bingo', 'summer-bingo', 'word-search-maker'],
        'halloween-bingo' => ['fall-bingo', 'thanksgiving-bingo', 'christmas-bingo', 'classroom-bingo', 'word-search-maker'],
        'thanksgiving-bingo' => ['fall-bingo', 'halloween-bingo', 'christmas-bingo', 'football-bingo', 'federal-holidays'],
        'ramadan-bingo' => ['eid-bingo', 'diwali-bingo', 'durga-puja-bingo', 'holi-bingo', 'classroom-bingo'],
        'navratri-bingo' => ['durga-puja-bingo', 'diwali-bingo', 'sangeet-bingo', 'holi-bingo', 'music-bingo', 'haldi-bingo'],
        'haldi-bingo' => ['mehndi-bingo', 'sangeet-bingo', 'indian-wedding-bingo', 'diwali-bingo', 'durga-puja-bingo', 'bridal-shower-bingo'],
        'human-bingo' => ['office-party-bingo', 'family-reunion-bingo', 'classroom-bingo', 'conference-call-bingo', 'birthday-bingo'],
        'office-party-bingo' => ['human-bingo', 'conference-call-bingo', 'retirement-party-bingo', 'christmas-bingo', 'music-bingo'],
        'birthday-bingo' => ['music-bingo', 'movie-night-bingo', 'human-bingo', 'anniversary-bingo', 'classroom-bingo'],
        'family-reunion-bingo' => ['human-bingo', 'anniversary-bingo', 'camping-bingo', 'road-trip-bingo', 'birthday-bingo'],
        'retirement-party-bingo' => ['office-party-bingo', 'anniversary-bingo', 'senior-bingo', 'human-bingo', 'music-bingo'],
        'bachelorette-bingo' => ['bridal-shower-bingo', 'wedding-bingo', 'music-bingo', 'mehndi-bingo', 'anniversary-bingo'],
        'gender-reveal-bingo' => ['baby-shower-bingo', 'desi-baby-shower-bingo', 'birthday-bingo', 'bridal-shower-bingo', 'family-reunion-bingo'],
        'wedding-bingo' => ['bridal-shower-bingo', 'bachelorette-bingo', 'anniversary-bingo', 'indian-wedding-bingo', 'music-bingo'],
        'housewarming-bingo' => ['human-bingo', 'birthday-bingo', 'anniversary-bingo', 'family-reunion-bingo', 'music-bingo'],
        'anniversary-bingo' => ['wedding-bingo', 'family-reunion-bingo', 'retirement-party-bingo', 'music-bingo', 'valentines-bingo'],
        'bible-bingo' => ['easter-bingo', 'christmas-bingo', 'classroom-bingo', 'senior-bingo', 'fundraiser-bingo'],
        'senior-bingo' => ['music-bingo', 'bible-bingo', 'retirement-party-bingo', 'christmas-bingo', 'fundraiser-bingo'],
        'fundraiser-bingo' => ['classroom-bingo', 'music-bingo', 'senior-bingo', 'bible-bingo', 'football-bingo'],
        'camping-bingo' => ['nature-walk-bingo', 'road-trip-bingo', 'travel-bingo', 'family-reunion-bingo', 'classroom-bingo'],
        'movie-night-bingo' => ['music-bingo', 'birthday-bingo', 'new-years-eve-bingo', 'football-bingo', 'camping-bingo'],
        'conference-call-bingo' => ['office-party-bingo', 'human-bingo', 'retirement-party-bingo', 'music-bingo', 'movie-night-bingo'],
        'travel-bingo' => ['road-trip-bingo', 'camping-bingo', 'nature-walk-bingo', 'movie-night-bingo', 'classroom-bingo'],
        'nature-walk-bingo' => ['camping-bingo', 'road-trip-bingo', 'travel-bingo', 'classroom-bingo', 'easter-bingo'],
        'back-to-school-bingo' => ['end-of-year-bingo', 'kindness-bingo', 'classroom-bingo', 'sight-word-bingo', 'seating-chart-maker', 'name-tracing-worksheet'],
        'reading-bingo' => ['summer-reading-bingo', 'sight-word-bingo', 'vocabulary-bingo', 'kindness-bingo', 'classroom-bingo', 'word-search-maker'],
        'sight-word-bingo' => ['alphabet-bingo', 'vocabulary-bingo', 'reading-bingo', 'classroom-bingo', 'esl-bingo', 'name-tracing-worksheet'],
        'alphabet-bingo' => ['sight-word-bingo', 'animal-bingo', 'addition-bingo', 'classroom-bingo', 'name-tracing-worksheet'],
        'multiplication-bingo' => ['addition-bingo', 'classroom-bingo', 'science-bingo', 'vocabulary-bingo', 'us-states-bingo'],
        'addition-bingo' => ['multiplication-bingo', 'alphabet-bingo', 'sight-word-bingo', 'classroom-bingo', 'bingo-card-generator'],
        'vocabulary-bingo' => ['science-bingo', 'sight-word-bingo', 'esl-bingo', 'spanish-bingo', 'classroom-bingo', 'word-search-maker'],
        'kindness-bingo' => ['back-to-school-bingo', 'reading-bingo', 'end-of-year-bingo', 'valentines-bingo', 'classroom-bingo'],
        'animal-bingo' => ['alphabet-bingo', 'science-bingo', 'road-trip-bingo', 'classroom-bingo', 'word-search-maker'],
        'science-bingo' => ['vocabulary-bingo', 'animal-bingo', 'us-states-bingo', 'multiplication-bingo', 'classroom-bingo', 'word-search-maker'],
        'us-states-bingo' => ['road-trip-bingo', 'science-bingo', 'vocabulary-bingo', 'multiplication-bingo', 'classroom-bingo', 'word-search-maker'],
        'music-class-bingo' => ['music-bingo', 'vocabulary-bingo', 'science-bingo', 'classroom-bingo', 'christmas-bingo'],
        'esl-bingo' => ['spanish-bingo', 'vocabulary-bingo', 'sight-word-bingo', 'alphabet-bingo', 'classroom-bingo', 'word-search-maker'],
        'spanish-bingo' => ['esl-bingo', 'vocabulary-bingo', 'us-states-bingo', 'classroom-bingo', 'word-search-maker'],
        'end-of-year-bingo' => ['summer-reading-bingo', 'back-to-school-bingo', 'kindness-bingo', 'road-trip-bingo', 'classroom-bingo'],
        'summer-reading-bingo' => ['reading-bingo', 'end-of-year-bingo', 'road-trip-bingo', 'kindness-bingo', 'classroom-bingo', 'printable-calendar'],
        'raffle-ticket-generator' => ['bingo-card-generator', 'bridal-shower-bingo', 'baby-shower-bingo'],
        'printable-mazes' => ['color-by-number', 'word-scramble-maker', 'word-search-maker', 'name-tracing-worksheet'],
        'color-by-number' => ['printable-mazes', 'word-scramble-maker', 'name-tracing-worksheet', 'word-search-maker'],
        'word-scramble-maker' => ['word-search-maker', 'printable-mazes', 'color-by-number', 'bingo-card-generator'],
        'seating-chart-maker' => ['classroom-bingo', 'word-search-maker', 'name-tracing-worksheet'],
    ];

    /** D432: the pages whose title and description live in their own words file (resources/printables/{slug}.php). */
    public const OWN_WORDS = [...self::BINGO_THEMES, 'raffle-ticket-generator', 'seating-chart-maker'];

    /** The themed bingo pages (D432; D452 adds music, Diwali and Durga Puja; then the South Asian occasions and the seasons): the generator opened on the theme's own words. */
    public const BINGO_THEMES = ['bridal-shower-bingo', 'baby-shower-bingo', 'christmas-bingo', 'classroom-bingo', 'music-bingo', 'diwali-bingo', 'durga-puja-bingo',
        'mehndi-bingo', 'sangeet-bingo', 'indian-wedding-bingo', 'holi-bingo', 'eid-bingo', 'desi-baby-shower-bingo',
        'valentines-bingo', 'easter-bingo', 'st-patricks-day-bingo', 'new-years-eve-bingo', 'football-bingo', 'road-trip-bingo',
        'winter-bingo', '100-days-of-school-bingo', 'lunar-new-year-bingo', 'mardi-gras-bingo', 'spring-bingo', 'earth-day-bingo',
        'mothers-day-bingo', 'cinco-de-mayo-bingo', 'graduation-bingo', 'fathers-day-bingo', 'fourth-of-july-bingo', 'summer-bingo',
        'fall-bingo', 'halloween-bingo', 'thanksgiving-bingo', 'ramadan-bingo', 'navratri-bingo', 'haldi-bingo',
        'human-bingo', 'office-party-bingo', 'birthday-bingo', 'family-reunion-bingo', 'retirement-party-bingo', 'bachelorette-bingo',
        'gender-reveal-bingo', 'wedding-bingo', 'housewarming-bingo', 'anniversary-bingo', 'bible-bingo', 'senior-bingo',
        'fundraiser-bingo', 'camping-bingo', 'movie-night-bingo', 'conference-call-bingo', 'travel-bingo', 'nature-walk-bingo',
        'back-to-school-bingo', 'reading-bingo', 'sight-word-bingo', 'alphabet-bingo', 'multiplication-bingo', 'addition-bingo',
        'vocabulary-bingo', 'kindness-bingo', 'animal-bingo', 'science-bingo', 'us-states-bingo', 'music-class-bingo',
        'esl-bingo', 'spanish-bingo', 'end-of-year-bingo', 'summer-reading-bingo'];

    /** Every top-level address these pages own, so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return [self::HUB, ...array_keys(self::LIST),
            ...array_map(fn ($y) => 'printable-calendar-'.$y, self::YEARS),
            ...array_map(fn ($y) => 'federal-holidays-'.$y, self::YEARS),
            ...array_map(fn ($p) => $p[2], self::monthPages()),
            ...Classics::slugs()];
    }

    public static function url(?string $slug = null): string
    {
        return Url::to('/'.($slug ?? self::HUB));
    }

    /**
     * The address a link to a tool should use: the page that is indexed. /federal-holidays/ only redirects to this year's
     * page, so links go straight there (SEO review: no internal link through a redirect). D482: /printable-calendar/
     * names this year's page as its original (D393), so menus and breadcrumbs link that page too.
     */
    public static function link(string $slug): string
    {
        return self::url(in_array($slug, ['federal-holidays', 'printable-calendar'], true) ? $slug.'-'.self::calendarYear() : $slug);
    }

    /** The other tools, the related ones first. */
    public static function others(string $slug): array
    {
        $rest = array_diff_key(self::LIST, [$slug => true]);
        $first = [];
        foreach (self::RELATED[$slug] ?? [] as $s) {
            if (isset($rest[$s])) {
                $first[$s] = $rest[$s];
            }
        }

        return $first + $rest;
    }

    /** A tool's words: ['steps' => [[heading|null, [step, ...]], ...], 'faq' => [[question, answer], ...]]. */
    public static function content(string $slug): array
    {
        $file = resource_path('printables/'.$slug.'.php');
        $c = is_file($file) ? require $file : [];

        return ['steps' => $c['steps'] ?? [], 'faq' => $c['faq'] ?? [], 'words' => $c];
    }

    /** The year a calendar page opens on: this year, or next year from 1 November (when people print next year's). */
    public static function calendarYear(?\DateTimeInterface $now = null): int
    {
        $now = \Carbon\CarbonImmutable::instance($now ?? now('America/New_York'));
        $y = $now->month >= 11 ? $now->year + 1 : $now->year;

        return max(min($y, max(self::YEARS)), min(self::YEARS));
    }

    /**
     * For the sitemap: every indexed address, the year pages included. Not /federal-holidays/ (a redirect to this year's
     * page) nor /printable-calendar/ (it names this year's page as its canonical): a sitemap lists only canonical pages.
     */
    public static function sitemapUrls(): array
    {
        $now = now('America/New_York');
        return array_merge([self::url()], array_map(fn ($s) => self::url($s), array_diff(array_keys(self::LIST), ['federal-holidays', 'printable-calendar'])),
            array_map(fn ($y) => self::url('printable-calendar-'.$y), self::YEARS),
            array_map(fn ($y) => self::url('federal-holidays-'.$y), self::YEARS),
            array_map(fn ($p) => self::url($p[2]), array_values(array_filter(self::monthPages(), fn ($p) => sprintf('%d-%02d', $p[0], $p[1]) >= $now->format('Y-m')))),
            array_map(fn ($s) => self::url($s), Classics::slugs()),
            FirstLines::sitemapUrls());   // the game's past puzzles (/first-lines/12/); today's page is in LIST
    }

    /**
     * D452: a page for each month of each calendar year (/january-2027-calendar/): [year, month 1-12, slug]. The address
     * of a past month stays; only the sitemap leaves it out.
     */
    public static function monthPages(): array
    {
        $out = [];
        foreach (self::YEARS as $y) {
            for ($m = 1; $m <= 12; $m++) {
                $out[] = [$y, $m, self::monthSlug($y, $m)];
            }
        }

        return $out;
    }

    public static function monthSlug(int $year, int $month): string
    {
        return strtolower(\Carbon\CarbonImmutable::create($year, $month, 1)->format('F')).'-'.$year.'-calendar';
    }

    /**
     * The Bengali festival days of a month, from the checked times only (D302/D304): [[day, English name, the festival's
     * English page], ...]. The day is the day in Kolkata, as on the festival pages; a festival whose year has no page yet
     * is left out.
     */
    public static function festivalDays(int $year, int $month): array
    {
        $out = [];
        $live = [];
        $rows = \App\Models\FestivalTime::where('status', 'verified')->whereYear('day', $year)->whereMonth('day', $month)->orderBy('day')->orderBy('position')->get();
        foreach ($rows as $t) {
            if (! isset(FestivalPlan::PAGES[$t->festival])) {
                continue;
            }
            $live[$t->festival.$t->cycle] ??= FestivalPlan::yearRows($t->festival, (int) $t->cycle) !== null;
            $many = count(FestivalPlan::FESTIVALS[$t->festival][2]) > 1;
            if (! $live[$t->festival.$t->cycle] || ($many && ! isset(FestivalEnglish::LABELS[$t->label]))) {
                continue;
            }
            $name = $many ? FestivalEnglish::label($t->label) : FestivalPlan::PAGES[$t->festival][1];
            $out[$t->day->toDateString().$name] = [\Carbon\CarbonImmutable::parse($t->day->toDateString()), $name, FestivalEnglish::url($t->festival, (int) $t->cycle)];
        }

        return array_values($out);
    }
}
