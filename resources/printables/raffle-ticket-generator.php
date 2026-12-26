<?php

// D432/D433 Raffle ticket generator: the page's title and description (written for "printable raffle tickets", "raffle ticket template",
// "raffle ticket generator" and "numbered raffle tickets"), the steps, a short guide to running a raffle, and the questions
// (the page's FAQPage data, word for word). No legal claims: raffle rules differ by place, so the page says to check them.

return [
    'title' => 'Printable Raffle Tickets: Numbered Raffle Ticket Generator',
    'description' => 'Free raffle ticket template: add your event, prize, draw date and price, number the tickets 0001 up and print 8, 10 or 12 a page with stubs.',
    'steps' => [
        ['Fill in the ticket', [
            'Type the event name, the prize, the draw date and time, the place and the price. Leave out what you do not need.',
            'Choose where the numbers start, how many tickets you need (up to 1,000) and how the number looks: 1, 001 or 0001, with letters in front if you like.',
            'Tick the lines the buyer fills in on the stub: name, phone, email or address. Leave the prize or the draw date empty and the ticket gets a line to write it by hand.',
        ]],
        ['Choose the look', [
            'Pick a design: Classic, Bold, Festive, or Ink saver for a plain black-and-white ticket.',
            'Choose 8, 10 or 12 tickets per page and US Letter or A4. Eight to a page prints sideways and gives the biggest tickets, with the most room on the stub.',
            'Add draw slips or a back side if you want them. The ticket preview shows every change as you type.',
        ]],
        ['Print and cut', [
            'Press Print, or choose Save as PDF to print at a copy shop. Keep the scale at 100%.',
            'The tickets meet edge to edge: line a ruler up with the small crop marks at the edges of the sheet and cut, so each cut separates two rows. Fold the dotted line between the stub and the ticket a few times before tearing, or cut it.',
            'Give the buyer the ticket, keep the stub with their details, and put the stubs (or the draw slips) in the drum.',
        ]],
    ],
    // a short, plain guide (the page's own words, not copied from anywhere)
    'guide' => [
        ['Before you sell', [
            'Decide the prize, the price, how many tickets you will sell and when and where the draw takes place, and put all of it on the ticket. Buyers want to know what they can win and when they will hear. A contact line (a phone number or an email for the organizer) saves you many questions later.',
            'Print a few more tickets than you think you will sell, but number them all in one run so no number appears twice. If several people sell tickets, give each seller a block of numbers (1–100, 101–200…) and write down who has which block.',
        ]],
        ['Selling and keeping the stubs', [
            'Ask each buyer to fill in the stub before you tear it off, and check that the phone number is readable: it is how you reach a winner who has gone home. Keep the stubs together in an envelope or box for each seller, and count them against the money at the end of each day.',
            'If you sell tickets for a set of prizes, say on the ticket or at the draw whether a stub goes back into the drum after it wins.',
        ]],
        ['The draw', [
            'Fold every stub the same way so none can be felt in the drum, mix them well and ask someone with no tickets of their own, or a child from the audience, to draw. Read the number out, check it against the winner\'s ticket, and write the winning numbers down with the time of the draw.',
            'Draw slips help when the stubs must stay with the organizer: print the slips with the same numbers, cut them apart and put those in the drum instead. Put in only the slips for tickets that were sold.',
        ]],
        ['Printing tips', [
            'Card stock (65–110 lb cover, or 176–300 g/m²) makes tickets that feel real and do not tear. Most home printers take card stock through the single-sheet or rear tray. Print one test page first and check that the cut lines sit where you expect.',
            'A paper trimmer or a metal ruler with a craft knife cuts faster and straighter than scissors. Cut the long lines first, then the short ones. For many sheets, turn on Number down the stack and cut the whole pile at once: each pile then holds tickets in order. A second print run in another color paper, with letters before the number (A-, B-), keeps two batches apart.',
        ]],
    ],
    'rules' => 'A note on the rules: raffles are regulated differently from one state or country to another, and charity raffles often need a permit or have limits on prizes and who may sell tickets. Check the rules where you live before you sell. This page only prints the tickets.',
    'faq' => [
        ['How do I number raffle tickets?',
            'Type the first number and how many tickets you need, and every ticket and its stub get the same number automatically, counting up by one. Choose 0001 for leading zeros so all numbers are the same width, and add letters in front (for example A-) if you run two batches. Nothing is numbered by hand.'],
        ['How many raffle tickets fit on one page?',
            'This page prints 8, 10 or 12 tickets on a US Letter or A4 sheet, in two columns, each with its stub. Eight to a page prints sideways and gives the biggest tickets, close to the usual 5.5 by 2 inch shape, with the most room on the stub for a name and phone number; 12 to a page saves paper and card stock.'],
        ['What should a raffle ticket say?',
            'The name of the event or cause, the prize, the date, time and place of the draw, the price, the ticket number and a way to contact the organizer. The stub repeats the number and has lines for the buyer\'s name and phone number, so you can reach the winner. Add any small print such as "Need not be present to win".'],
        ['Can I print raffle tickets double-sided?',
            'Yes. Turn on Print a back side and type the text for the back, such as the rules or where to collect the prize. Each sheet is followed by its back, laid out so it lines up when the paper is flipped on the edge the sheet names: the long edge for 10 or 12 to a sheet, the short edge for 8 (they print sideways). Printers shift the back a little, so print one test sheet first.'],
        ['What paper should I print raffle tickets on?',
            'Plain paper works, but light card stock (65–110 lb cover in the US, 176–300 g/m² elsewhere) feels like a real ticket and survives a pocket. Colored paper helps you tell batches apart. Choose Ink saver if you print many sheets on a home printer.'],
        ['What are draw slips?',
            'Small slips with only the ticket number (and the event name), 24 to a sheet, printed after the tickets or on their own. Cut them apart and put them in the drum when the organizer keeps the stubs, or when the stubs are too big to fold. Put in only the slips for tickets that were sold.'],
        ['How do I cut raffle tickets?',
            'The tickets meet edge to edge, so one cut separates two of them. Line a paper trimmer or a ruler up with the small crop marks at the edges of the sheet and cut the long lines first. The dotted line between the stub and the ticket is where they separate: fold it back and forth before tearing, or cut it. To cut a pile of sheets at once, turn on Number down the stack first.'],
        ['Is this raffle ticket generator free?',
            'Yes, it is free, with no watermark beyond a small hatpakha.com line at the foot of each page; we ask for your e-mail address the first time you print. What you type on the tickets stays in your browser and is never sent to us.'],
    ],
];
