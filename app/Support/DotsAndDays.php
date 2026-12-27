<?php

namespace App\Support;

/**
 * Three pages in English for parents and teachers: dot-to-dot puzzles (/dot-to-dot-printables/, worded for the USA) and
 * the drawing and colouring kits for India's two national days (/republic-day-drawing/ and /independence-day-drawing/,
 * worded for India, with British and Indian spelling). Each has its own root address and is a page with a tool: the
 * adult picks pictures or sheets and prints. Everything is drawn in the reader's browser (resources/js/tools/dots-page.js
 * and dots-sheets.js; the rules in dots-rules.js, checked by tests/js/dots.check.mjs); there is no form and nothing to
 * type. The dot-to-dot pictures are data (resources/dots/pictures.php); a page's own words (title, lead, guide,
 * questions) are in resources/dots/{slug}.php, and no paragraph is shared between pages (D432).
 *
 * The flag of India is drawn as the rules say: three wide to two high, saffron above white above green, the navy wheel
 * of 24 spokes in the middle; nothing is written or drawn on it.
 */
final class DotsAndDays
{
    public const DOTS = 'dot-to-dot-printables';

    public const REPUBLIC = 'republic-day-drawing';

    public const INDEPENDENCE = 'independence-day-drawing';

    public const PUZZLES = 'Puzzles and games';

    public const DAYS = 'Festivals and national days';

    /**
     * The pages: slug => what the page script draws (kind), a short name, one line, the group, the ages it suits, the
     * country it is worded for (us, in, both) and the small drawing of it (THUMBS).
     */
    public const PAGES = [
        self::DOTS => ['kind' => 'dots', 'title' => 'Dot to dot printables', 'blurb' => '24 connect-the-dots pictures from 8 dots to 72, with numbers, letters or skip counting.', 'group' => self::PUZZLES, 'ages' => '3-9', 'country' => 'us', 'thumb' => 'dots'],
        self::REPUBLIC => ['kind' => 'day', 'title' => 'Republic Day drawing', 'blurb' => 'The flag, the Ashoka Chakra, India Gate, a poster and bunting to draw and colour for 26 January.', 'group' => self::DAYS, 'ages' => '4-12', 'country' => 'in', 'thumb' => 'flag'],
        self::INDEPENDENCE => ['kind' => 'day', 'title' => 'Independence Day drawing', 'blurb' => 'The flag, kites, badges, a poster and bunting to draw and colour for 15 August.', 'group' => self::DAYS, 'ages' => '4-12', 'country' => 'in', 'thumb' => 'kite'],
    ];

    /** The small drawings: line art in a 40 x 30 box. The flag's wheel is a ring here; the sheets draw its 24 spokes. */
    public const THUMBS = [
        'dots' => 'M20 3l4.4 9 9.6 1.3-7 6.7 1.7 9.5-8.7-4.6-8.7 4.6 1.7-9.5-7-6.7 9.6-1.3z M20 3v.1 M24.4 12v.1 M34 13.3v.1 M27 20v.1 M28.7 29.5v.1 M20 24.9v.1 M11.3 29.5v.1 M13 20v.1 M6 13.3v.1 M15.6 12v.1',
        'flag' => 'M5 4h30v20H5z M5 10.7h30 M5 17.3h30 M20 11.5a2.5 2.5 0 1 0 .01 0',
        'kite' => 'M17 2l9 9-9 12-9-12z M17 2v21 M8 11h18 M17 23c3 1 3 3 1 4s-1 2 2 2.5',
    ];

    /** The sheets of a national-day page, in the order they print: id => [name, one line]. Each page names its own in its file. */
    public const SHEETS = [
        'flag' => ['Colour the national flag', 'The flag as an outline, three wide to two high, with the colour names beside it.'],
        'steps' => ['How to draw the flag', 'Six small pictures, from an empty box to the wheel\'s 24 spokes.'],
        'chakra' => ['The Ashoka Chakra', 'The wheel drawn large to colour, and a ring with 24 marks to draw one.'],
        'dotflag' => ['Dot to dot: the flag', 'Join 31 dots to draw the flag on its pole, then colour it.'],
        'poster' => ['A poster in hollow letters', 'The day\'s greeting to colour, a box to draw in, and a line you choose.'],
        'bunting' => ['Tricolour bunting', 'Three strings of pennants to colour in turn, cut out and hang.'],
        'gate' => ['India Gate', 'The arch in New Delhi as an outline to colour.'],
        'book' => ['Our Constitution', 'An open book, with the Constitution\'s first words in hollow letters.'],
        'kites' => ['Kites in the sky', 'Three kites in saffron, white and green, with strings to draw.'],
        'badge' => ['Tricolour badges', 'Two round badges with ribbons to colour, cut out and pin on.'],
        // the drawing lessons (App\Support\DrawingLessons, D525): "draw-" and the lesson's name
        'draw-flagpole' => ['Draw it: the flag on its pole', 'Six steps, from the pole to the 24 spokes.'],
        'draw-gate' => ['Draw it: India Gate', 'Six steps with a ruler: boxes first, then the arch.'],
        'draw-child' => ['Draw it: a child with the flag', 'Six easy steps for the youngest.'],
        'draw-lotus' => ['Draw it: a lotus', 'The national flower, one petal at a time.'],
        'draw-wish' => ['Draw it: a poster', 'A Happy Republic Day poster in six steps.'],
    ];

    /** Every page's address, in the order above. */
    public static function slugs(): array
    {
        return array_keys(self::PAGES);
    }

    /** Every top-level address these pages own, so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return self::slugs();
    }

    public static function url(string $slug): string
    {
        return Url::to('/'.$slug);
    }

    /** For the sitemap: every page. */
    public static function sitemapUrls(): array
    {
        return array_map(fn ($s) => self::url($s), self::slugs());
    }

    /**
     * The catalogue, for the children's landing page and the hubs: one entry per page with slug, url, title (short),
     * blurb (one line), group, ages ("3-9"), country (us, in, both), thumb (the drawing's name) and svg (the drawing
     * itself: an <svg> of line art, to be styled by the page that shows it).
     */
    public static function pages(): array
    {
        $out = [];
        foreach (self::PAGES as $slug => $p) {
            $out[] = ['slug' => $slug, 'url' => self::url($slug)] + $p + ['svg' => self::thumb($p['thumb'])];
        }

        return $out;
    }

    /** A page's small drawing as an <svg> element (path data from THUMBS; no reader's words). */
    public static function thumb(string $name): string
    {
        return '<svg viewBox="0 0 40 30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.self::THUMBS[$name].'"/></svg>';
    }

    /** A page's own words (resources/dots/{slug}.php), with its address and what PAGES says of it. */
    public static function load(string $slug): array
    {
        return ['slug' => $slug] + self::PAGES[$slug] + require resource_path('dots/'.$slug.'.php');
    }

    /**
     * The dot-to-dot pictures (resources/dots/pictures.php): id => ['id', 'title' ("Pine tree"), 'name' ("a pine tree"),
     * 'level', 'closed', 'points', 'extra', 'rings'], in the file's order: easy first.
     */
    public static function pictures(): array
    {
        $out = [];
        foreach (require resource_path('dots/pictures.php') as $id => $pic) {
            $out[$id] = ['id' => $id, 'title' => ucfirst(preg_replace('/^(an?|the) /', '', $pic['name']))] + $pic;
        }

        return $out;
    }

    /** A picture's finished outline as a small <svg>, for its button and the list (the picture's own numbers only). */
    public static function outline(array $pic): string
    {
        $xs = $ys = [];
        foreach ([...$pic['points'], ...array_merge([], ...$pic['extra'])] as [$x, $y]) {
            $xs[] = $x;
            $ys[] = $y;
        }
        foreach ($pic['rings'] as [$x, $y, $r]) {
            array_push($xs, $x - $r, $x + $r);
            array_push($ys, $y - $r, $y + $r);
        }
        [$x0, $y0, $w, $h] = [min($xs), min($ys), max($xs) - min($xs), max($ys) - min($ys)];
        $pts = fn (array $line) => implode(' ', array_map(fn ($q) => round($q[0] - $x0, 1).','.round($q[1] - $y0, 1), $line));
        $sw = round(max($w, $h) / 34, 2);
        $svg = '<svg viewBox="'.(-$sw).' '.(-$sw).' '.round($w + 2 * $sw, 1).' '.round($h + 2 * $sw, 1).'" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">';
        foreach ($pic['extra'] as $line) {
            $svg .= '<polyline points="'.$pts($line).'" stroke-width="'.round($sw * 0.55, 2).'"/>';
        }
        foreach ($pic['rings'] as [$x, $y, $r]) {
            $svg .= '<circle cx="'.round($x - $x0, 1).'" cy="'.round($y - $y0, 1).'" r="'.$r.'" stroke-width="'.round($sw * 0.55, 2).'"/>';
        }

        return $svg.'<'.($pic['closed'] ? 'polygon' : 'polyline').' points="'.$pts($pic['points']).'" stroke-width="'.$sw.'"/></svg>';
    }

    /** What the page script needs; nothing here comes from a reader. */
    public static function forScript(array $p): array
    {
        $paper = $p['country'] === 'in' ? 'a4' : 'letter';
        if ($p['kind'] === 'dots') {
            return ['slug' => $p['slug'], 'paper' => $paper, 'pictures' => array_values(self::pictures())];
        }

        return ['slug' => $p['slug'], 'paper' => $paper, 'lessons' => empty($p['lessons']) ? null : DrawingLessons::forScript(), 'kick' => $p['kick'], 'poster' => $p['poster'], 'captions' => $p['captions'],
            'sheets' => array_map(fn ($id) => ['id' => $id, 'name' => self::SHEETS[$id][0]], $p['sheets'])];
    }
}
