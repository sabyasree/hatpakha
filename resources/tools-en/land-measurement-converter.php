<?php

// D455: the English page of /land-measurement-converter/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'land',
    'title' => 'Land Measurement Converter: Shatak, Katha, Bigha, Acre',
    'description' => 'Convert land area between shatak (decimal), katha, bigha, acre, square feet and square metres. Enter one and the rest follow. Set your local bigha.',
    'h1' => 'Land Measurement Converter: Shatak, Katha, Bigha, Acre',
    'lead' => 'From shatak to katha, bigha, acre, square feet and square metres: give any one measure and the others follow at once. You can also set the bigha or kani of your own area.',
    'steps' => [
        [null, [
            'Write the number in the box of the measure you know (for example 33 in the shatak box).',
            'All the other boxes show the same land at once: katha, bigha, acre, square feet, square metres.',
            'The line below breaks it down, for example “19 katha 15.44 chhatak”.',
            'If the bigha or kani of your area is a different size, open “আপনার এলাকার বিঘা বা কানি” (Your area’s bigha or kani) and write how many shatak make one bigha or one kani.',
            'Press “ফল কপি করুন” (Copy result) to keep the calculation on WhatsApp or in a notebook.',
        ]],
    ],
    'faq' => [
        ['How many square feet is 1 shatak?', '1 shatak (decimal) = 435.6 square feet. 100 shatak make 1 acre, so 1 acre = 43,560 square feet.'],
        ['How many shatak is 1 katha?', '1 katha = 720 square feet, about 1.65 shatak. 16 chhatak make 1 katha, and 20 katha make 1 bigha. But in some areas a different katha and bigha are in use.'],
        ['How many chhatak make 1 katha?', '16 chhatak make 1 katha. With a katha of 720 square feet, 1 chhatak is 45 square feet. Type a number in the chhatak box above and the same land is shown at once in katha, shatak and square feet.'],
        ['How many shatak is 1 bigha?', 'By the usual reckoning 1 bigha = 20 katha = 14,400 square feet, about 33 shatak. The size of a bigha differs from area to area; if you know the measure of your area, write it in the “আপনার এলাকার বিঘা” (Your area’s bigha) box.'],
        ['Why are kani and ganda not given?', 'How many shatak make one kani differs a great deal from place to place. So we have not put in a guess. If you know how many shatak the kani of your area is, write it: then kani, ganda (one 20th of a kani) and kara (one 4th of a ganda) are shown.'],
        ['How many bigha is 1 acre?', '1 acre = 43,560 square feet and the usual bigha is 14,400 square feet, so 1 acre is about 3.025 bigha.'],
        ['Can this calculation be used for a deed?', 'It is for checking a calculation. For buying and selling land, mutation or a deed, the government survey and the measure written in the deed are final.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
