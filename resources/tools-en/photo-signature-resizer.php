<?php

// D455: the English page of /photo-signature-resizer/. A faithful English telling of Tools::steps() and Tools::faq() for this tool.
return [
    'method' => 'resizer',
    'title' => 'Photo and Signature Resizer: Any Pixel Size, Under Any KB',
    'description' => 'Resize a photo or signature to the pixel size and KB limit you need: type the size or pick a known one, crop and download. The photo stays on your phone.',
    'h1' => 'Photo and Signature Resizer',
    'lead' => 'A photo or signature in the size you want: write the pixels and the KB, or pick a known size. The photo stays on your phone.',
    'steps' => [
        [null, [
            'Choose “ছবি” (Photo) or “স্বাক্ষর” (Signature), then write the width, the height (in pixels) and the largest size in KB. If you press one of the known sizes, the boxes fill themselves.',
            'Press “ছবি বেছে নিন” (Choose photo) to give a photo from your phone or computer, or “ক্যামেরায় তুলুন” (Take with camera).',
            'Drag the photo with your finger inside the frame, and bring it nearer or further with + and −: only what is inside the frame becomes the picture.',
            'For a signature, keep “সাদা কাগজ আরও সাদা করুন” (Make white paper whiter) switched on; the grey of the paper goes away.',
            'Check the size and the KB of the finished picture below; then press “নামিয়ে নিন” (Download) and give it in the application form.',
        ]],
    ],
    'faq' => [
        ['Can I make a picture of any size?', 'Yes. Whatever width and height you write between 10 and 4000 pixels, the picture will be exactly that size. If you want no KB limit, leave the box “সবচেয়ে বেশি” (At most) empty.'],
        ['How do I make a photo smaller than 100 KB?', 'Write 100 in the box “সবচেয়ে বেশি” (At most). The tool keeps the quality of the picture as good as it can and brings it under 100 KB. The size in KB is written right under the picture.'],
        ['How do I make a picture of my signature smaller?', 'Sign on white paper and photograph it in good light, choose “স্বাক্ষর” (Signature) and write the size (for example 300×80), give the picture, and keep only the signature in the frame. With “সাদা কাগজ আরও সাদা করুন” (Make white paper whiter) on, the grey of the paper goes away.'],
        ['What if the notice asks for another size?', 'Choose “নিজের মাপ” (Own size) and write the width and height (in pixels), the largest size in KB and, if needed, the smallest size in KB. The picture is made in that size.'],
        ['Is my photo uploaded anywhere?', 'No. Cropping, resizing and making the picture smaller all happen in the browser of your phone or computer; the photo does not reach us and is not kept anywhere.'],
        ['Are the tool’s buttons in English?', 'The buttons and labels are in Bengali; the steps above name each one with its meaning in English.'],
    ],
];
