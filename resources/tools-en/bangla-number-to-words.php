<?php

// D455: the English page of /bangla-number-to-words/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'numbers',
    'title' => 'Number to Bengali Words: Taka Amount in Words for Cheques',
    'description' => 'Write any number in Bengali words, as on a cheque or receipt: 12500 → বারো হাজার পাঁচ শত টাকা মাত্র. Lakh, crore and paisa, and in English too.',
    'h1' => 'Number to Bengali Words',
    'lead' => 'Any amount in Bengali words, as it is written on a cheque or a receipt: 12500 → বারো হাজার পাঁচ শত টাকা মাত্র.',
    'steps' => [
        [null, [
            'Write the number in the box, in Bengali digits (১২৫০০) or English digits (12500); commas are fine. If there is paisa, use a decimal point (12500.50).',
            'Choose “পশ্চিমবঙ্গ” (West Bengal) or “বাংলাদেশ” (Bangladesh): the spelling of a few numbers (চোদ্দো/চৌদ্দ, কুড়ি/বিশ, লক্ষ/লাখ) differs between the two.',
            'Press “কপি” (Copy) beside the line you need: in words only, as money written on a cheque, or in English.',
        ]],
    ],
    'faq' => [
        ['How do I write an amount of money in words on a cheque?', 'Give the amount and copy the line “চেক বা রসিদে লেখার মতো” (As written on a cheque or receipt): for example 12500 → “বারো হাজার পাঁচ শত টাকা মাত্র”. The word “মাত্র” (only) is written at the end, so that nobody can add anything later.'],
        ['লক্ষ (lokkho) or লাখ (lakh): which is right?', 'Both are right. In West Bengal “লক্ষ” is more usual in writing, in Bangladesh “লাখ”. Choose the place above and the words are written that way.'],
        ['চোদ্দো or চৌদ্দ, কুড়ি or বিশ?', 'The names of a few numbers differ between the two Bengals: in West Bengal চোদ্দো (14), কুড়ি (20), তিরিশ (30); in Bangladesh চৌদ্দ, বিশ, ত্রিশ. Both are in use.'],
        ['একশো or এক শত?', 'In speech we say একশো, পাঁচশো. On a cheque, a deed or a receipt the custom is to write “এক শত”, “পাঁচ শত”; this tool writes it that way.'],
        ['What if there is paisa or a decimal?', 'The two digits after the decimal point are taken as paisa: 250.50 → “দুই শত পঞ্চাশ টাকা পঞ্চাশ পয়সা মাত্র”. In words only, the digits after the decimal point are read one by one: “দুই শত পঞ্চাশ দশমিক পাঁচ শূন্য”.'],
        ['What about numbers larger than a crore?', 'After crore, thousand and lakh are used again: 100 crore = এক শত কোটি, 1 lakh crore and so on. This tool can write numbers up to 15 digits long.'],
        ['What about writing a cheque in English?', 'The English line is also written with lakh and crore, as on cheques in India and Bangladesh, for example One Lakh Twenty-Five Thousand Rupees Only. If you choose Bangladesh, it says Taka.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
