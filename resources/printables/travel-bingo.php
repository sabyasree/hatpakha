<?php

// Travel bingo: the bingo card generator opened on this theme (see bridal-shower-bingo.php for the keys).
// Things seen in an airport; the second list is for the flight itself. No airline, airport or brand names.
// (Road trip bingo covers the car; the generator's own short road list is offered next, see 'first'.)

return [
    'title' => 'Travel Bingo: Free Airport and Plane Cards',
    'description' => 'Free printable travel bingo cards for kids at the airport and on the plane: suitcase, pilot, boarding pass, window seat and more. Every card different.',
    'view' => 'printables.bingo-card-generator',
    'h1' => 'Travel Bingo Cards for the Airport and the Plane',
    'lead' => 'A spotting game for the wait at the gate: 48 airport sights are in the box, from a rolling suitcase to the control tower, and every traveler gets a different card.',
    'start' => 'travel-airport',
    'count' => 4,
    'first' => ['road'],
    'lists' => [
        'travel-airport' => ['At the airport', ['Rolling suitcase', 'Backpack', 'Boarding pass', 'Passport', 'Pilot', 'Flight attendant',
            'Check-in desk', 'Baggage scale', 'Luggage tag', 'Security line', 'Gray bin', 'Conveyor belt', 'Departures board', 'Gate number',
            'Moving walkway', 'Escalator', 'Elevator', 'Luggage cart', 'Wheelchair', 'Stroller', 'Service dog', 'Neck pillow',
            'Headphones', 'Charging station', 'Water fountain', 'Coffee line', 'Gift shop', 'Bookstore', 'Postcard', 'Souvenir T-shirt',
            'Control tower', 'Runway', 'Plane taking off', 'Plane landing', 'Jet bridge', 'Baggage truck', 'Fuel truck', 'Orange vest',
            'Someone running', 'Someone sleeping', 'Crying baby', 'Family in matching shirts', 'Uniformed crew', 'Announcement',
            'Delayed flight', 'Baggage carousel', 'Sign with a name', 'Hug at arrivals'], 'Airport Bingo'],
        'travel-plane' => ['On the plane', ['Window seat', 'Aisle seat', 'Seat belt', 'Tray table', 'Overhead bin', 'Safety card', 'Call button',
            'Reading light', 'Air vent', 'Window shade', 'Wing', 'Engine', 'Clouds', 'Cart in the aisle', 'Pretzels', 'Cookie', 'Juice',
            'Ice cubes', 'Blanket', 'Seat-back screen', 'Seat belt sign', 'Safety demonstration', 'Captain speaking', 'Bumpy air',
            'Ears pop', 'River from above', 'City lights', 'Mountains', 'Line for the restroom', 'Applause on landing'], 'Plane Bingo'],
    ],
    'steps' => [
        ['Before the trip', [
            'The airport list is in the box. Print a second set from the On the plane list for the flight itself.',
            'Set the number of cards to the number of travelers. One card to a page folds in half to fit a seat pocket.',
            'Press Print, and pack the cards in the carry-on with a pencil or a crayon for each child.',
        ]],
        ['At the airport and in the air', [
            'Bring out the airport cards once you are through security and settled at the gate.',
            'Children mark what they can see from where the family is sitting or walking together; nobody goes off alone to find a square.',
            'On board, switch to the plane cards. The first full line picks the first snack.',
        ]],
    ],
    'faq' => [
        ['What is travel bingo?',
            'A spotting game for a journey. On this page the squares name things seen in an airport and on a plane, such as a rolling suitcase, a pilot, the departures board and a window seat, and travelers mark them as they see them. It needs no caller, no screen and no battery.'],
        ['How does airport bingo keep kids busy before a flight?',
            'An airport is full of things a child has not seen before, and most of them can be seen from a seat at the gate: baggage trucks, the jet bridge, crews in uniform, planes taking off. The card turns the wait into a hunt. Play for a line on a short wait and for a full card on a long layover.'],
        ['Is there a bingo card for the plane ride itself?',
            'Yes. Choose On the plane under Start from a list. It has thirty things seen and heard from a seat: the tray table, the safety card, clouds, the cart in the aisle, the captain speaking. Everything on it can be marked without leaving the seat or bothering the row in front.'],
        ['Can I take a pencil and printed cards through airport security?',
            'Paper, pencils and crayons are ordinary carry-on items for most flights, but rules can differ by country and can change, so check your airline\'s and the airport\'s current guidance before you fly. Skip scissors and anything sharp; fold the cards and do not cut them.'],
        ['Does travel bingo work for trains, buses and cruise ships?',
            'Yes, with your own words. Clear the box and type what the trip will show: for a train, the conductor, a tunnel, a crossing gate and a dining car; for a ship, a lifeboat, a deck chair and the horn. For a car journey, there is a separate road trip bingo page with its own lists.'],
    ],
    'guide' => [
        ['The long wait at the gate', [
            'Flying with children is mostly waiting: in line, at the gate, on the runway, in the seat. A screen helps for some of it, but batteries run down and little eyes tire. A paper card weighs nothing and works in every one of those waits, and it makes the airport itself the thing to watch.',
        ], []],
        ['Travel bingo for each part of the journey', [], [
            ['At the gate', 'the airport list, marked from a seat by the window where the planes can be seen.'],
            ['In the air', 'the plane list, with squares that can all be marked from a buckled seat.'],
            ['On a layover', 'a full-card game, with a walk through the terminal as a family to find the last squares.'],
            ['At the destination', 'your own list of things in the place you are visiting: a landmark, a local food, a sign in another language.'],
        ]],
        ['Good manners for a spotting game in public', [
            'Remind young players that they are spotting things, not pointing at people. A square such as "someone sleeping" is marked with a quiet pencil, not announced. Keep voices low on the plane, and keep the cards out of the aisle during boarding and when the cart comes through.',
        ], []],
    ],
];
