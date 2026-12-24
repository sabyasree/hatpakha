<?php

// Multiplication chart (/multiplication-chart/, for readers in the USA): this page's own words and controls (builder
// "tables" in resources/js/tools/learn-sheets.js). The chart is also on the page as a real table (screen => 'grid'), so
// it can be read on a phone without printing. No sentence here is used on another page (D432).

return [
    'short' => 'Multiplication chart',
    'blurb' => 'The 1-12 and 1-20 charts, a blank chart, and times tables to print or fill in.',
    'ages' => '7-10',
    'country' => 'us',
    'thumb' => 'grid',
    'title' => 'Multiplication Chart 1-12 and 1-20: Free Printable',
    'description' => 'Multiplication chart to read on screen or print free: 1-12, 1-10 and 1-20 grids, a blank multiplication chart, times tables 1-12 and fill-in practice.',
    'h1' => 'Multiplication Chart',
    'h1More' => 'Printable 1-12 and 1-20, Blank Chart and Times Tables',
    'lead' => 'A clean multiplication chart for a binder, a desk or the fridge door. Print it filled in, blank, or half filled for practice; the full 1 to 12 chart is also further down this page to read on your phone.',
    'random' => true,
    'screen' => 'grid',
    'screenTitle' => 'Multiplication chart 1 to 12',
    'screenLead' => 'Find one number in the left column and the other in the top row; the answer is where the row and the column meet. The shaded squares running corner to corner are the square numbers, 1 × 1 to 12 × 12.',
    'sections' => [
        ['The chart', [
            ['t' => 'seg', 'k' => 'style', 'label' => 'Layout', 'value' => 'grid', 'options' => ['grid' => 'Square chart', 'lists' => 'Times tables'], 'hint' => 'Square chart: one grid. Times tables: each table written out, 3 × 1 = 3.'],
            ['t' => 'seg', 'k' => 'size', 'label' => 'Chart size', 'value' => '12', 'options' => ['10' => '1 to 10', '12' => '1 to 12', '20' => '1 to 20'], 'when' => 'style=grid'],
            ['t' => 'seg', 'k' => 'range', 'label' => 'Tables', 'value' => '1-12', 'options' => ['1-10' => '1 to 10', '1-12' => '1 to 12'], 'when' => 'style=lists'],
            ['t' => 'seg', 'k' => 'version', 'label' => 'Answers on the sheet', 'value' => 'filled', 'options' => ['filled' => 'All', 'half' => 'Half', 'blank' => 'None'], 'hint' => 'All: a chart to keep. Half or None: a sheet to fill in.'],
            ['t' => 'switch', 'k' => 'answers', 'label' => 'Answer key for practice sheets', 'value' => true, 'hint' => 'Added after a half-filled or blank sheet.'],
        ]],
    ],
    'insideTitle' => 'What you can print',
    'insideLead' => 'Five sheets come out of the same three choices. Every one is black and white with gray headings, and fills one page.',
    'inside' => [
        ['Multiplication chart 1-12', 'The standard grid: 1 to 12 across the top and down the side, 144 answers inside. The one most 3rd and 4th grade classrooms hang on the wall.'],
        ['Multiplication chart 1-20', 'A 20 by 20 grid with 400 answers, up to 20 × 20 = 400. The numbers are small but sharp on Letter or A4 paper.'],
        ['Blank multiplication chart', 'Only the headings are printed. A child fills in every square, row by row or in any order, which is a good timed challenge once the facts are known.'],
        ['Half-filled chart', 'About half the answers are left out at random. New sheet leaves out a different half, so the page can be used again and again.'],
        ['Times tables 1-12', 'Each table in its own box, from 1 × 1 = 1 to 12 × 12 = 144, twelve boxes on one page, with or without the answers.'],
    ],
    'steps' => [
        'Choose the square chart or the written-out times tables, then the size.',
        'Leave all answers on for a chart to keep, or choose Half or None for a practice sheet.',
        'Press Print. A practice sheet is followed by its answer key if the switch is on.',
    ],
    'guideTitle' => 'Learning the times tables with a chart',
    'guide' => [
        ['How to read the chart',
            'Put one finger on 7 in the left column and another on 8 in the top row. Slide them along the row and down the column until they meet at 56. Then swap: 8 at the left and 7 at the top meet at 56 too. Seeing that the chart is the same on both sides of the diagonal halves the facts a child has to learn.'],
        ['An order that works',
            'Most children find the 2s, 5s and 10s easiest, since they follow skip counting. Next come the 3s and 4s, then the 9s, where the two digits of each answer up to 9 × 10 add up to 9. That leaves 6s, 7s and 8s, and by then only a handful of new facts remain, such as 6 × 7, 6 × 8 and 7 × 8.'],
        ['From chart to memory',
            'Start with the full chart beside the homework. After a week or two, switch to the half-filled sheet, then to the blank one. Covering one row of the full chart with a strip of paper and saying it aloud is a quick check that needs no printing at all.'],
        ['When it is usually taught',
            'In the USA, multiplication facts are mostly learned in 3rd grade and used heavily from 4th grade on. Some schools stop at 10 × 10 and others go to 12 × 12; the chart sizes here cover both, and the 1 to 20 chart is there for children who want to go further. In India the same facts are usually learned as written-out tables from Class 2, and schools often go up to the table of 20.'],
    ],
    'faq' => [
        ['Is this multiplication chart free to print?',
            'Yes. Every version on this page prints free, as many copies as you need, with no account and no e-mail address needed (a box may offer our e-mail list before a print; you can skip it).'],
        ['What is on a 1-12 multiplication chart?',
            'The numbers 1 to 12 along the top and down the left side, and inside the grid the 144 products from 1 × 1 = 1 to 12 × 12 = 144. Each answer sits where its row and column cross.'],
        ['Can I print a blank multiplication chart?',
            'Yes. Set "Answers on the sheet" to None. The headings stay and every square inside is empty, in the 1 to 10, 1 to 12 or 1 to 20 size.'],
        ['What is the difference between a multiplication chart and times tables?',
            'They hold the same facts in two layouts. A chart is one square grid where a row and a column meet at the answer. Times tables list each number\'s facts in a column: 4 × 1 = 4, 4 × 2 = 8, and so on. This page prints both.'],
        ['Does the chart go up to 20?',
            'Yes. Choose the 1 to 20 size for a 20 by 20 chart that ends at 20 × 20 = 400. It prints on one page.'],
        ['How do I save the chart as a PDF?',
            'Press Print and pick "Save as PDF" where you would normally pick a printer. The PDF can be kept on a phone or sent to a class.'],
    ],
    'related' => ['tables-2-to-20', 'skip-counting-worksheets', 'hundred-chart-printable', 'addition-worksheets', 'subtraction-worksheets', 'telling-time-worksheets'],
];
