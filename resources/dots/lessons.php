<?php

// The drawing lessons on /republic-day-drawing/ (D525; App\Support\DrawingLessons): each picture is built line by line
// in a 120 x 100 box, and the page, the printed sheet and the finished picture are all drawn from these same lines.
// A step is [what to do, pieces]; a piece is [layer, svg markup]: a higher layer is drawn over a lower one, so a petal
// added later can stand behind one drawn before. Every line takes its colour from the group round it (currentColor).
// The flag is three wide to two high with a wheel of 24 spokes, and nothing is written or drawn on it.

$n = fn (float $v): string => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
$path = fn (string $d, float $w = 0.9, string $fill = '#fff') => '<path d="'.$d.'" fill="'.$fill.'" stroke-width="'.$n($w).'"/>';
$line = fn (array $pts, float $w = 0.9) => $path('M'.implode('L', array_map(fn ($q) => $n($q[0]).' '.$n($q[1]), $pts)), $w, 'none');
$shape = fn (array $pts, float $w = 0.9) => $path('M'.implode('L', array_map(fn ($q) => $n($q[0]).' '.$n($q[1]), $pts)).'Z', $w);
$ring = fn (float $x, float $y, float $r, float $w = 0.9, string $fill = '#fff') => '<circle cx="'.$n($x).'" cy="'.$n($y).'" r="'.$n($r).'" fill="'.$fill.'" stroke-width="'.$n($w).'"/>';
$words = fn (float $x, float $y, float $size, string $text, float $width) => '<text x="'.$n($x).'" y="'.$n($y).'" text-anchor="middle" font-family="Anek Bangla, sans-serif" font-weight="800" font-size="'.$n($size).'" fill="#fff" stroke-width="1.5" paint-order="stroke" textLength="'.$n($width).'" lengthAdjust="spacingAndGlyphs">'.$text.'</text>';
// an arm or a leg: a thick line with a white one on top, so it reads as a shape
$limb = fn (array $pts, float $w) => '<g fill="none" stroke-linecap="round">'.$line($pts, $w).str_replace('/>', ' stroke="#fff"/>', $line($pts, $w - 1.8)).'</g>';

// the flag, waving a little ($wave) or straight (0): its parts, for the steps to add one after another
$flag = function (float $x, float $y, float $w, float $wave, float $s = 0.9) use ($line, $ring, $n, $path) {
    $h = $w * 2 / 3;
    $at = fn (float $down) => array_map(fn ($i) => [$x + $w * $i / 24, $y + $down + $wave * sin(2 * M_PI * $i / 24)], range(0, 24));
    $pts = fn (array $a) => implode('L', array_map(fn ($q) => $n($q[0]).' '.$n($q[1]), $a));
    [$cx, $cy, $r] = [$x + $w / 2, $y + $h / 2, $h / 8];
    $spokes = '';
    for ($i = 0; $i < 24; $i++) {
        $a = $i * M_PI / 12;
        $spokes .= 'M'.$n($cx + cos($a) * $r * 0.18).' '.$n($cy + sin($a) * $r * 0.18).'L'.$n($cx + cos($a) * $r).' '.$n($cy + sin($a) * $r);
    }

    return [
        'edges' => $line($at(0), $s).$line($at($h), $s),
        'end' => $line([[$x + $w, $y], [$x + $w, $y + $h]], $s),
        'bands' => $line($at($h / 3), $s).$line($at(2 * $h / 3), $s),
        'wheel' => $ring($cx, $cy, $r, $s * 0.8),
        'spokes' => $path($spokes, $s * 0.45, 'none').$ring($cx, $cy, $r * 0.18, $s * 0.45),
        'whole' => $path('M'.$pts($at(0)).'L'.$pts(array_reverse($at($h))).'Z', $s),
    ];
};
$arch = function (float $cx, float $base, float $half, float $spring) use ($n) {
    return 'M'.$n($cx - $half).' '.$n($base).'V'.$n($spring).'A'.$n($half).' '.$n($half).' 0 0 1 '.$n($cx + $half).' '.$n($spring).'V'.$n($base).'Z';
};
$box = fn (float $x0, float $y0, float $x1, float $y1, float $w = 0.9) => $shape([[$x0, $y0], [$x1, $y0], [$x1, $y1], [$x0, $y1]], $w);
// a petal of the lotus, from the middle of the flower outwards
$petal = function (float $deg, float $len, float $wide) use ($n, $path) {
    $a = deg2rad($deg);
    $p = fn (float $up, float $side) => $n(60 + sin($a) * $up + cos($a) * $side).' '.$n(74 - cos($a) * $up + sin($a) * $side);

    return $path('M'.$p(0, 0).'C'.$p($len * 0.25, -$wide).' '.$p($len * 0.7, -$wide).' '.$p($len, 0).'C'.$p($len * 0.7, $wide).' '.$p($len * 0.25, $wide).' '.$p(0, 0).'Z');
};
$vein = function (float $deg, float $len) use ($n) {
    $a = deg2rad($deg);

    return 'M'.$n(60 + sin($a) * $len * 0.45).' '.$n(74 - cos($a) * $len * 0.45).'L'.$n(60 + sin($a) * $len * 0.8).' '.$n(74 - cos($a) * $len * 0.8);
};
$pennants = function () use ($shape, $line) {
    $out = $line([[8, 30], [112, 30]], 0.7);
    for ($i = 0; $i < 9; $i++) {
        $x = 10.4 + $i * 11.4;
        $out .= $shape([[$x, 30], [$x + 8, 30], [$x + 4, 36.5]], 0.7);
    }

    return $out;
};

$big = $flag(26, 14, 75, 3.5);
$small = $flag(79, 13, 33, 1.4, 0.8);
$mid = $flag(36, 42, 48, 0, 0.8);

return [
    'flagpole' => [
        'title' => 'The Indian flag on its pole',
        'h' => 'Indian flag drawing for Republic Day, step by step',
        'text' => 'The picture most schools ask for. The pole comes first, and the two wavy edges make the cloth look as if it is moving in the wind.',
        'colour' => 'Saffron on top, white left as paper, green below, and the wheel in navy blue. A pale blue sky behind makes the white band stand out.',
        'steps' => [
            ['Draw a tall, thin pole with a round knob on top and a stepped base.', [[1, $box(22.5, 11, 26, 88)], [1, $ring(24.25, 8, 3)], [1, $box(16, 88, 32.5, 92)], [1, $box(11, 92, 37.5, 96)]]],
            ['From the top of the pole draw a long wavy line. Draw the same wave lower down.', [[2, $big['edges']]]],
            ['Join the two waves at the far end with a straight line.', [[2, $big['end']]]],
            ['Draw two more waves between them, so the flag has three equal bands.', [[2, $big['bands']]]],
            ['Draw a circle in the middle of the white band. It should touch neither line.', [[3, $big['wheel']]]],
            ['Fill the circle with 24 thin spokes: 4 like a plus sign, then 4 between them, then 2 in every gap.', [[4, $big['spokes']]]],
        ],
    ],
    'gate' => [
        'title' => 'India Gate',
        'h' => 'India Gate drawing, step by step',
        'text' => 'It looks hard and is only boxes and arches. Use a ruler for the boxes and draw the arch by hand.',
        'colour' => 'The stone is a pale yellow-brown. Shade the inside of the arch darker, and add green lawns and a row of people in front for a full page.',
        'steps' => [
            ['Draw a wide box, and a long flat box under it for the base.', [[1, $box(20, 38, 100, 90)], [1, $box(12, 90, 108, 96)]]],
            ['Add a long thin box on top, a little wider than the first.', [[2, $box(17, 33, 103, 38)]]],
            ['Build the steps of the roof: three boxes, each shorter than the one below, and a shallow bowl on top.', [[2, $box(23, 25, 97, 33)], [2, $box(30, 17.5, 90, 25)], [2, $box(39, 11, 81, 17.5)], [2, $shape([[50, 11], [47, 7], [73, 7], [70, 11]])]]],
            ['Draw the big arch in the middle: two straight lines joined by a half circle.', [[3, $path($arch(60, 90, 15, 60))]]],
            ['Draw a small doorway with a round top on each side.', [[3, $path($arch(32.5, 90, 4.6, 76))], [3, $path($arch(87.5, 90, 4.6, 76))]]],
            ['Add a second line inside the big arch, a line across the wall and the ground.', [[4, $path('M48 90V60A12 12 0 0 1 72 60V90', 0.7, 'none')], [2, $line([[20, 44], [100, 44]], 0.7)], [2, $line([[20, 66], [45, 66]], 0.7)], [2, $line([[75, 66], [100, 66]], 0.7)], [1, $line([[2, 96], [118, 96]])]]],
        ],
    ],
    'child' => [
        'title' => 'A child with the flag',
        'h' => 'Easy Republic Day drawing for kids: a child with the flag',
        'text' => 'A good first drawing for nursery to Class 2. Every part is a circle, a box or a thick line, and the child can be a girl or a boy.',
        'colour' => 'White clothes are usual on Republic Day; a coloured scarf or a badge makes them brighter. Finish with grass below and a few birds above.',
        'steps' => [
            ['Draw a big circle for the head and two small ears.', [[3, $ring(34.6, 29, 2.8)], [3, $ring(61.4, 29, 2.8)], [4, $ring(48, 28, 13)]]],
            ['Add the hair, two eyes, a nose and a smile.', [[5, $path('M35.2 25.5C34 11 62 11 60.8 25.5C55 24 52 21.5 50 18.5C46 23 40 25 35.2 25.5Z')], [5, '<g fill="currentColor" stroke="none"><circle cx="43.4" cy="29.5" r="1.3"/><circle cx="52.6" cy="29.5" r="1.3"/></g>'], [5, $path('M48 31.2V33M43.6 35.4Q48 39 52.4 35.4', 0.8, 'none')]]],
            ['Draw a shirt: narrow at the neck, wider at the bottom, with a small collar.', [[2, $path('M40 41.5H56L63 70H33Z')], [3, $path('M43 41.5L48 47L53 41.5M48 47V70', 0.7, 'none')]]],
            ['Draw two legs and two shoes.', [[1, $limb([[42.5, 68], [42.5, 88]], 8)], [1, $limb([[53.5, 68], [53.5, 88]], 8)], [2, $path('M46.5 88H38C34.5 88 34.5 93.5 38 93.5H46.5Z')], [2, $path('M49.5 88H58C61.5 88 61.5 93.5 58 93.5H49.5Z')]]],
            ['Draw one arm resting at the side and one arm held up, with round hands.', [[3, $limb([[38.5, 47], [29, 56], [31, 65]], 7)], [4, $ring(31, 66.5, 3.4)], [3, $limb([[57.5, 47], [68, 56], [76, 50]], 7)]]],
            ['Put a pole in the raised hand and draw the flag on it, with its three bands and its wheel.', [[4, $box(77, 11, 79, 66, 0.8)], [4, $ring(78, 9.4, 1.7, 0.8)], [4, $small['whole'].$small['bands'].$small['wheel'].$small['spokes']], [5, $ring(77.6, 49, 3.6)]]],
        ],
    ],
    'lotus' => [
        'title' => 'A lotus, the national flower',
        'h' => 'Lotus drawing: the national flower of India',
        'text' => 'A calm picture that stands out among many flags. Every petal is the same leaf shape, turned a little more each time.',
        'colour' => 'Pink at the tips and almost white near the middle. Blue water and round green leaves finish the page.',
        'steps' => [
            ['Draw one tall petal: a leaf shape with a pointed top.', [[9, $petal(0, 52, 13)]]],
            ['Add a petal on each side, leaning out from behind the first.', [[8, $petal(-24, 51, 13)], [8, $petal(24, 51, 13)]]],
            ['Add two more behind those, leaning further.', [[7, $petal(-47, 49, 12)], [7, $petal(47, 49, 12)]]],
            ['Add the last two petals, almost lying on the water.', [[6, $petal(-70, 47, 11)], [6, $petal(70, 47, 11)]]],
            ['Draw a line down the middle of each petal.', [[10, $path($vein(0, 52).$vein(-24, 51).$vein(24, 51).$vein(-47, 49).$vein(47, 49).$vein(-70, 47).$vein(70, 47), 0.6, 'none')]]],
            ['Draw a flat round leaf under the flower and a few lines of water.', [[1, '<ellipse cx="60" cy="78" rx="46" ry="10" fill="#fff" stroke-width=".9"/>'], [1, $path('M4 88Q11 85 18 88T32 88M88 90Q95 87 102 90T116 90M44 94Q51 91 58 94T72 94', 0.8, 'none')]]],
        ],
    ],
    'wish' => [
        'title' => 'A Happy Republic Day poster',
        'h' => 'Happy Republic Day poster drawing',
        'text' => 'A tidy poster is mostly planning. Mark the places for the words and the flag in light pencil before you draw anything dark.',
        'colour' => 'Colour the hollow letters in turn, saffron and green, and leave a white gap round the flag so that nothing touches it.',
        'steps' => [
            ['Draw a frame near the edge of the paper, and a second one just inside it.', [[1, $box(3, 3, 117, 97)], [1, $box(6, 6, 114, 94, 0.6)]]],
            ['Write “Happy Republic Day” at the top in big hollow letters.', [[2, $words(60, 23, 14, 'Happy Republic Day', 96)]]],
            ['Hang a string of small pennants under the words.', [[2, $pennants()]]],
            ['Draw the flag in the middle: 3 parts wide, 2 parts high, in three equal bands.', [[3, $mid['whole'].$mid['bands']]]],
            ['Draw the wheel with its 24 spokes in the white band.', [[4, $mid['wheel'].$mid['spokes']]]],
            ['Write “26 January” under the flag, never on it.', [[2, $words(60, 88, 11, '26 January', 52)]]],
        ],
    ],
];
