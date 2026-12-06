<?php

// D393: the passport photo tool's steps and questions. The FAQ is the page's FAQPage data word for word. Facts checked on
// 2026-12-06 (sources in the comment at the top of resources/views/printables/passport-photo-2x2.blade.php and passport.js).

return [
    'steps' => [
        ['Take the photo', [
            'Stand in front of a plain white or off-white wall, in even daylight, with no shadows on your face or behind you.',
            'Take off your glasses. Look straight at the camera with a neutral expression or a natural smile, both eyes open.',
            'Ask someone else to take the photo, straight on, with your head and shoulders in it. Do not use filters or beauty modes.',
        ]],
        ['Crop it', [
            'Tap "Choose a photo" (or "Take a photo" on a phone). The photo opens on your own device; it is not uploaded.',
            'Drag the photo and zoom until your chin and the top of your hair sit between the two ovals, with your eyes in the band at the sides.',
            'Check the 2 x 2 photo on the right. If the head looks too big or too small, zoom again.',
        ]],
        ['Save or print', [
            'Download the 2 x 2 photo as a JPEG (600 x 600 or 1200 x 1200 pixels) for an online application.',
            'Or download the 4 x 6 print and order it as a regular 4 x 6 photo print at a photo counter, then cut out the photos.',
            'Or print on Letter-size photo paper at home at 100% ("Actual size"), and check that the 1 inch line measures 1 inch.',
        ]],
    ],
    'faq' => [
        ['Can I take my own passport photo?',
            'Yes. You can take a passport photo at home if it follows the rules: a plain white or off-white background, even light, no glasses, a neutral expression or natural smile, and taken in the last 6 months. The State Department asks that someone else takes it rather than a selfie. This tool then crops it to 2 x 2 inches with the right head size and lays it out for printing.'],
        ['What size is a US passport photo in pixels?',
            'A printed US passport photo is 2 x 2 inches. At 300 dots per inch, the usual photo print quality, that is 600 x 600 pixels. For a digital photo, the State Department\'s rules ask for a square image from 600 x 600 up to 1200 x 1200 pixels, in JPEG. This tool saves either size.'],
        ['How big should my head be in a passport photo?',
            'From the bottom of your chin to the top of your head, including your hair, your head must measure 1 to 1 3/8 inches on the 2 inch photo (25 to 35 mm). That is 50% to 69% of the photo\'s height. The two ovals in the tool show the smallest and the largest head allowed.'],
        ['Can I print a passport photo at CVS or Walgreens?',
            'Yes. Download the 4 x 6 print from this tool and order it as a regular 4 x 6 photo print at CVS, Walgreens, Walmart or any photo counter, in the store or through their app. If the order screen offers to crop or fit, choose the option that keeps the whole picture. Then cut out the photos along the lines; each one is exactly 2 x 2 inches.'],
        ['Can I smile in a passport photo?',
            'Yes, a natural smile is fine. The State Department asks for a neutral expression or a natural smile, with both eyes open. A relaxed smile with your mouth closed is the safest choice.'],
        ['Can I wear glasses in a passport photo?',
            'No. Glasses have not been allowed in US passport photos since November 1, 2016. If you cannot take them off for medical reasons, you need to send a signed statement from your doctor with your application.'],
        ['Can I wear a hat or head covering in a passport photo?',
            'Only if you wear it every day for religious reasons, with a signed statement saying so, or for medical reasons, with a signed statement from your doctor. Your full face must be visible, and the covering must not cast shadows on your face.'],
        ['Is a US visa photo the same size as a passport photo?',
            'Yes. A US visa photo is also 2 x 2 inches, with the head 1 to 1 3/8 inches from chin to top, so the same crop works. Visa applications usually ask for a digital photo, so use the 600 x 600 or 1200 x 1200 pixel download, and check the visa photo rules on travel.state.gov.'],
    ],
];
