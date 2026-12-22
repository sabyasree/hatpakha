<?php

// Shapes worksheets (/shapes-worksheets/): this page's own words and controls (builder "shapes" in learn-sheets.js; the
// shapes and their sides and corners are in learn-math.js SHAPES). Each basic shape has its own sheet and its own named
// section below the tool. No sentence here is used on another page (D432).

$topic = fn (string $id, string $Name, string $text) => [
    'id' => $id.'-worksheets', 'name' => $Name, 'h' => $Name.' worksheets for preschool', 'text' => $text,
    'set' => 'shape='.$id, 'go' => 'Make the '.strtolower($Name).' sheet',
];

return [
    'short' => 'Shapes worksheets',
    'blurb' => 'A sheet for each shape (trace, find, count sides), and mixed sheets to name and trace.',
    'ages' => '3-6',
    'country' => 'both',
    'thumb' => 'shapes',
    'title' => 'Shapes Worksheets for Preschool and Kindergarten: Free',
    'description' => 'Free printable shapes worksheets for preschool and kindergarten: a sheet each for circle, square, rectangle, triangle, oval, star, heart and diamond.',
    'h1' => 'Shapes Worksheets',
    'h1More' => 'Trace, Find and Count: One Sheet for Each Shape',
    'lead' => 'Pick one shape for a sheet all about it, or keep "All shapes" for a mixed page to name, trace or count. Every shape is drawn as a clean outline that can be colored in.',
    'random' => true,
    'sections' => [
        ['The sheet', [
            ['t' => 'select', 'k' => 'shape', 'label' => 'Shape', 'value' => 'all', 'options' => ['all' => 'All shapes (mixed sheet)', 'circle' => 'Circle', 'square' => 'Square', 'rectangle' => 'Rectangle', 'triangle' => 'Triangle', 'oval' => 'Oval', 'star' => 'Star', 'heart' => 'Heart', 'diamond' => 'Diamond (rhombus)'], 'hint' => 'One shape: trace it, find it, count its sides and corners.'],
            ['t' => 'select', 'k' => 'type', 'label' => 'Mixed sheet', 'value' => 'name', 'options' => ['name' => 'Name the shapes', 'trace' => 'Trace the shapes', 'sides' => 'Count sides and corners', 'chart' => 'Shapes chart'], 'when' => 'shape=all'],
            ['t' => 'select', 'k' => 'set', 'label' => 'Which shapes', 'value' => 'pre', 'options' => ['first' => 'First four: circle, square, triangle, rectangle', 'more' => 'Six: add oval and diamond', 'pre' => 'Eight: add star and heart', 'all' => 'Eleven: add pentagon, hexagon, octagon'], 'when' => 'shape=all'],
            ['t' => 'step', 'k' => 'pages', 'label' => 'How many sheets', 'min' => 1, 'max' => 10, 'value' => 1, 'hint' => 'More sheets mix the shapes in a new order.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key at the end', 'value' => true, 'hint' => 'Shapes shaded, names and numbers written in.'],
        ]],
    ],
    'topicsTitle' => 'A worksheet for each shape',
    'topicsLead' => 'Each sheet has three parts on one page: the shape with three dashed copies to trace, fifteen mixed shapes in which to find and color it, and a box to draw one. Tap a shape to read about its sheet.',
    'topics' => [
        $topic('circle', 'Circle', 'A circle is perfectly round, with no straight sides and no corners. On the sheet the child traces three circles, then hunts for the circles hidden among ovals and other shapes. Telling a circle from an oval is the real work here: the oval is stretched, the circle is the same all the way around.'),
        $topic('square', 'Square', 'A square has four sides of the same length and four corners. The tracing part gives practice in stopping and turning at each corner. In the finding part, rectangles sit among the squares on purpose, so the child has to look at whether all four sides match.'),
        $topic('rectangle', 'Rectangle', 'A rectangle has four sides and four corners, with two long sides and two short ones. Doors, books and phones are rectangles, which makes this an easy shape to spot around the room after the sheet is done. The answer boxes ask for the number of sides and of corners: four and four.'),
        $topic('triangle', 'Triangle', 'A triangle has three sides and three corners. Tracing it means two slanted lines, which are harder for small hands than the lines of a square, so the dashed triangles are good pencil practice. The child then colors every triangle in the mixed rows and counts its sides.'),
        $topic('oval', 'Oval', 'An oval looks like a stretched circle or an egg lying on its side. It has no straight sides and no corners, and the sheet says so by asking for the number of each: zero and zero. Finding ovals among circles trains the eye to notice a small difference in shape.'),
        $topic('star', 'Star', 'The star on the sheet has five points. Counted all the way around, it has ten short sides and ten corners, five pointing out and five pointing in, which makes a fine counting challenge for an older preschooler. Younger children can simply trace and color.'),
        $topic('heart', 'Heart', 'A heart is made of two curves that meet in a point at the bottom. Because its edge is curved, this sheet leaves out the counting and gives a box to draw a heart instead. It is a popular sheet in February and before Mother\'s Day.'),
        $topic('diamond', 'Diamond', 'The diamond, which older children will call a rhombus, has four equal sides and four corners and stands on a point. Squares are always mixed into its finding rows, so the child sees that a shape standing on its point, with slanted sides, has a name of its own.'),
    ],
    'insideTitle' => 'The mixed shape sheets',
    'insideLead' => 'With "All shapes" chosen, one page carries four, six, eight or eleven shapes together.',
    'inside' => [
        ['Name the shapes', 'Each shape has a line under it for its name, and a word box at the bottom lists the names in alphabetical order for children who are still learning to spell them.'],
        ['Trace the shapes', 'All the shapes in dashed lines with their names printed underneath. For three- and four-year-olds this is the place to begin.'],
        ['Count sides and corners', 'Two small boxes under each shape, one for sides and one for corners. The heart, which is all curve, is left off this sheet.'],
        ['Shapes chart', 'Every shape with its name and its number of sides and corners, to put on a wall or in a folder.'],
    ],
    'steps' => [
        'Choose one shape for its own sheet, or leave "All shapes" and pick a mixed sheet.',
        'For a mixed sheet, choose how many shapes it should hold.',
        'Press Print. On a one-shape sheet, New sheet rearranges the shapes in the finding part.',
    ],
    'guideTitle' => 'Teaching shapes to young children',
    'guide' => [
        ['One shape at a time',
            'For preschool and Nursery, a week on one shape works better than a page of eight. Print that shape\'s sheet, look for the shape on a walk or around the classroom, and cut one from colored paper. Add the next shape when the first is known without hesitation.'],
        ['Tracing is pencil practice',
            'Tracing a square teaches stopping at a corner. Tracing a circle teaches one smooth movement. Both are the same skills letters need later. Thick crayons or short pencils are easier for three- and four-year-olds than long thin ones.'],
        ['Sides and corners in kindergarten',
            'By kindergarten, LKG and UKG, children can describe a shape as well as name it: how many straight sides, how many corners. Let them touch each corner as they count. The answer for a circle and an oval, none, is worth a conversation of its own.'],
        ['The same shape, turned',
            'A triangle pointing down is still a triangle, and a square tipped on its corner is still a square. Children often doubt this. Turn the printed sheet around and ask again; it settles the question better than an explanation.'],
    ],
    'faq' => [
        ['Which shapes have their own worksheet?',
            'Eight: circle, square, rectangle, triangle, oval, star, heart and diamond. Choose one from the Shape list and the whole page is about that shape.'],
        ['Are these shape worksheets suitable for preschool?',
            'Yes. The one-shape sheets and the tracing sheet are made for ages three to five. Naming shapes in writing and counting sides suit kindergarten and above.'],
        ['How many sides does each shape have?',
            'A triangle has 3, a square, a rectangle and a diamond have 4, a pentagon 5, a hexagon 6 and an octagon 8. A circle and an oval have no straight sides. A five-pointed star has 10.'],
        ['Is a diamond the same as a rhombus?',
            'For these sheets, yes. Diamond is the everyday name young children use for a rhombus standing on one corner: four equal sides and four corners. The sheet uses the word diamond.'],
        ['What does the "find the shape" part look like?',
            'Fifteen shapes in three rows of five. Between four and seven of them are the shape being learned and the rest are other shapes. The child colors the right ones; the answer key shows them shaded.'],
        ['Can I print all the shapes on one page?',
            'Yes. Leave Shape on "All shapes", choose "Shapes chart" or "Trace the shapes", and pick up to eleven shapes for the page.'],
    ],
    'related' => ['kindergarten-math-worksheets', 'counting-worksheets', 'before-after-between-worksheets', 'visual-schedule-cards', 'circle-time-calendar-printable', 'hundred-chart-printable'],
];
