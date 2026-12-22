@props(['slug' => null, 'kind' => null])
{{-- D433: a small drawing of what a tool makes (a ticket, a bingo card, a calendar…), in the logo palette, for the hubs and
     the "more tools" lists. Decorative: the link next to it carries the name. Static markup only (no user text).
     kind: one of the names below; otherwise it is found from the tool's slug (English printables, Bengali tools). --}}
@php
    $N = '#13212C'; $R = '#CB1B32'; $P = '#F08D90'; $PE = '#EFC08D'; $PL = '#FBEBD8'; $S = '#2DAAE2'; $SL = '#7CCBEE'; $ST = '#DDF1FA'; $I = '#4D5A63'; $RU = '#E8DCCB';
    $bySlug = [
        'printable-calendar' => 'calendar', 'federal-holidays' => 'holidays', 'bangla-calendar-pdf' => 'calendar-bn',
        'high-school-gpa-calculator' => 'gpa', 'college-gpa-calculator' => 'gpa', 'gpa-calculator' => 'gpa-bn', 'final-grade-calculator' => 'grade',
        'name-tracing-worksheet' => 'tracing', 'passport-photo-2x2' => 'passport', 'photo-signature-resizer' => 'resize',
        'bingo-card-generator' => 'bingo', 'bridal-shower-bingo' => 'bingo-pink', 'baby-shower-bingo' => 'bingo-sky', 'christmas-bingo' => 'bingo-red', 'classroom-bingo' => 'bingo-class', 'music-bingo' => 'bingo', 'diwali-bingo' => 'bingo-red', 'durga-puja-bingo' => 'bingo-pink',
        'mehndi-bingo' => 'bingo-red', 'sangeet-bingo' => 'bingo-pink', 'indian-wedding-bingo' => 'bingo-red', 'holi-bingo' => 'bingo-pink', 'eid-bingo' => 'bingo-sky', 'desi-baby-shower-bingo' => 'bingo-sky',
        'valentines-bingo' => 'bingo-pink', 'easter-bingo' => 'bingo-sky', 'st-patricks-day-bingo' => 'bingo', 'new-years-eve-bingo' => 'bingo', 'football-bingo' => 'bingo-red', 'road-trip-bingo' => 'bingo-sky',
        'word-search-maker' => 'wordsearch', 'raffle-ticket-generator' => 'raffle', 'seating-chart-maker' => 'seating', 'classic-poems-and-stories' => 'book', 'first-lines' => 'book',
        'printable-mazes' => 'maze', 'color-by-number' => 'colorgrid', 'word-scramble-maker' => 'scramble',
        'bijoy-converter' => 'swap', 'unicode-to-bijoy' => 'swap', 'bangla-typing' => 'keyboard', 'bangla-typing-test' => 'stopwatch',
        'bangla-text-on-photo' => 'photo', 'bangla-text-fixer' => 'fix', 'bangla-number-to-words' => 'number', 'bangla-word-counter' => 'count',
        'bangla-date-converter' => 'date', 'bangla-handwriting-sheet' => 'handwriting', 'bangla-age-calculator' => 'age', 'land-measurement-converter' => 'land',
        'bangla-invitation-card' => 'invitation', 'bangla-application-letter' => 'letter', 'bengali-alphabet' => 'handwriting',
    ];
    // a themed bingo page without a drawing of its own gets a bingo card, in one of the four colours (the same one every time)
    $k = $kind ?? ($bySlug[$slug] ?? (str_ends_with((string) $slug, '-bingo') ? ['bingo', 'bingo-pink', 'bingo-sky', 'bingo-red'][crc32((string) $slug) % 4] : 'paper'));
    // a sheet of paper lying a little crooked, with a soft shadow
    $sheet = fn ($x, $y, $w, $h, $fill = '#fff', $rot = -3) => "<g transform=\"rotate($rot ".($x + $w / 2).' '.($y + $h / 2).")\"><rect x=\"".($x + 1.5)."\" y=\"".($y + 2.5)."\" width=\"$w\" height=\"$h\" rx=\"2\" fill=\"$N\" opacity=\".16\"/><rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"2\" fill=\"$fill\" stroke=\"$N\" stroke-width=\"1\"/>";
    $end = '</g>';
    $lines = function ($x, $y, $w, $n, $gap = 6, $c = null) use ($RU) { $o = ''; for ($i = 0; $i < $n; $i++) { $ww = $i === $n - 1 ? $w * .6 : $w; $o .= "<rect x=\"$x\" y=\"".($y + $i * $gap)."\" width=\"$ww\" height=\"2\" rx=\"1\" fill=\"".($c ?? $RU).'"/>'; } return $o; };
    $fan = function ($cx, $cy, $r, $rays = 10) use ($R, $P, $PE) { $o = ''; for ($i = 0; $i < $rays; $i++) { $a1 = M_PI + M_PI * $i / $rays; $a2 = M_PI + M_PI * ($i + 1) / $rays; $p = fn ($a) => round($cx + $r * cos($a), 2).' '.round($cy + $r * sin($a), 2); $o .= "<path d=\"M$cx $cy L{$p($a1)} A$r $r 0 0 1 {$p($a2)} Z\" fill=\"".($i % 2 ? $P : $R).'"/>'; } return $o."<path d=\"M".($cx - $r * .38)." $cy A".($r * .38).' '.($r * .38)." 0 0 1 ".($cx + $r * .38)." $cy Z\" fill=\"$PE\"/>"; };
    $grid = function ($x, $y, $cols, $rows, $cw, $ch, $c) { $o = ''; for ($r = 0; $r < $rows; $r++) for ($q = 0; $q < $cols; $q++) $o .= "<rect x=\"".($x + $q * $cw)."\" y=\"".($y + $r * $ch)."\" width=\"".($cw - 1.4)."\" height=\"".($ch - 1.4)."\" rx=\".6\" fill=\"$c\"/>"; return $o; };
    $text = fn ($x, $y, $t, $size, $fill, $weight = 800, $anchor = 'middle', $family = "'Anek Bangla', sans-serif") => "<text x=\"$x\" y=\"$y\" font-family=\"$family\" font-size=\"$size\" font-weight=\"$weight\" fill=\"$fill\" text-anchor=\"$anchor\">$t</text>";
    $bingo = function ($head) use ($sheet, $end, $grid, $fan, $N, $RU, $PL) {
        $o = $sheet(24, 6, 48, 60, '#fff', -4);
        for ($q = 0; $q < 5; $q++) $o .= "<rect x=\"".(28 + $q * 8.2)."\" y=\"10\" width=\"7.2\" height=\"7\" rx=\".8\" fill=\"$head\"/>";
        $o .= $grid(28, 19.5, 5, 5, 8.2, 8.6, $PL)."<rect x=\"44.4\" y=\"36.7\" width=\"6.8\" height=\"7.2\" fill=\"#fff\"/>".$fan(47.8, 42.5, 3.6, 8);
        return $o.$end;
    };
    $svg = match ($k) {
        'calendar', 'calendar-bn', 'holidays' => $sheet(22, 6, 52, 60, '#fff', -3)
            ."<rect x=\"22\" y=\"6\" width=\"52\" height=\"13\" rx=\"2\" fill=\"$R\"/><rect x=\"22\" y=\"15\" width=\"52\" height=\"4\" fill=\"$R\"/>"
            ."<circle cx=\"33\" cy=\"6\" r=\"2.2\" fill=\"$N\"/><circle cx=\"63\" cy=\"6\" r=\"2.2\" fill=\"$N\"/>"
            .$text(48, 16, $k === 'calendar-bn' ? 'বৈশাখ' : ($k === 'holidays' ? 'JULY' : '2027'), 8, '#fff', 800)
            .$grid(26, 23, 7, 5, 6.4, 8, $RU)
            .($k === 'holidays' ? "<path d=\"M45.5 37.5l1.6 3.3 3.6.5-2.6 2.5.6 3.6-3.2-1.7-3.2 1.7.6-3.6-2.6-2.5 3.6-.5z\" fill=\"$R\"/>" : "<circle cx=\"48.6\" cy=\"42.6\" r=\"4.6\" fill=\"none\" stroke=\"$R\" stroke-width=\"1.6\"/>")
            .($k === 'calendar-bn' ? $text(36, 63, '১ ২ ৩', 6, $I, 700, 'middle', "'Anek Bangla', sans-serif") : '').$end,
        'gpa', 'gpa-bn' => $sheet(24, 5, 48, 62, '#fff', 3)
            .$text(48, 17, $k === 'gpa-bn' ? 'জিপিএ' : 'REPORT', 7, $I, 700).$lines(30, 24, 22, 5, 7)
            ."<circle cx=\"62\" cy=\"32\" r=\"9\" fill=\"$PL\" stroke=\"$R\" stroke-width=\"1.6\"/>".$text(62, 35.6, $k === 'gpa-bn' ? '৫.০' : '4.0', 9, $R, 800)
            .$text(62, 52, 'A', 10, $N, 800).$text(62, 61, 'A−', 7, $I, 700).$end,
        'grade' => $sheet(22, 6, 50, 60, '#fff', -2).$lines(28, 16, 30, 6, 7)
            ."<path d=\"M28 61l3 3 6-7\" fill=\"none\" stroke=\"$R\" stroke-width=\"2\" stroke-linecap=\"round\"/>"
            ."<ellipse cx=\"60\" cy=\"52\" rx=\"10\" ry=\"8\" fill=\"none\" stroke=\"$R\" stroke-width=\"1.8\" transform=\"rotate(-10 60 52)\"/>".$text(60, 56, '92', 11, $R, 800).$end,
        'tracing', 'handwriting' => $sheet(14, 12, 68, 48, '#fff', -2)
            ."<rect x=\"20\" y=\"22\" width=\"56\" height=\"1\" fill=\"$SL\"/><rect x=\"20\" y=\"38\" width=\"56\" height=\"1\" fill=\"$SL\"/><path d=\"M20 30h56\" stroke=\"$R\" stroke-width=\".8\" stroke-dasharray=\"2 2\"/>"
            .'<text x="48" y="37" font-family="\'Anek Bangla\', sans-serif" font-size="'.($k === 'tracing' ? 17 : 15).'" font-weight="700" fill="none" stroke="'.$N.'" stroke-width=".7" stroke-dasharray="1.2 1" text-anchor="middle">'.($k === 'tracing' ? 'Abc' : 'অ আ').'</text>'
            ."<rect x=\"20\" y=\"48\" width=\"56\" height=\"1\" fill=\"$SL\"/>".$end,
        'passport' => "<rect x=\"27\" y=\"12\" width=\"44\" height=\"50\" fill=\"$N\" opacity=\".16\" transform=\"rotate(3 49 37)\"/><g transform=\"rotate(-3 48 36)\"><rect x=\"26\" y=\"10\" width=\"44\" height=\"50\" fill=\"#fff\" stroke=\"$N\"/><rect x=\"29\" y=\"13\" width=\"38\" height=\"38\" fill=\"$ST\"/>"
            ."<circle cx=\"48\" cy=\"28\" r=\"7.5\" fill=\"$N\"/><path d=\"M35 51c1.5-9 7-12 13-12s11.5 3 13 12z\" fill=\"$N\"/><path d=\"M29 13h4M29 13v4M67 13h-4M67 13v4\" stroke=\"$R\" stroke-width=\"1.2\"/>".$text(48, 58, '2 × 2', 5.5, $I, 700).'</g>',
        'resize' => $sheet(20, 12, 50, 40, $ST, -3)."<path d=\"M24 46l12-14 9 9 6-6 15 11z\" fill=\"$S\"/><circle cx=\"58\" cy=\"22\" r=\"4\" fill=\"$PE\"/>".$end
            ."<path d=\"M14 8v10M14 8h10M82 64v-10M82 64h-10\" stroke=\"$R\" stroke-width=\"2.4\" stroke-linecap=\"round\"/>".$text(76, 22, 'KB', 8, $N, 800),
        'bingo' => $bingo($N), 'bingo-pink' => $bingo($P), 'bingo-sky' => $bingo($S), 'bingo-red' => $bingo($R),
        'bingo-class' => $bingo($N).$text(48, 70, 'A B C', 5, $I, 700),
        'wordsearch' => $sheet(22, 6, 52, 60, '#fff', 2)
            .implode('', array_map(fn ($r) => $text(48, 18 + $r * 8.5, ['K T W O R D','S E A R C H','P L M A Z E','F I N D Q U'][$r] ?? '', 6.6, $N, 700), [0, 1, 2, 3]))
            ."<rect x=\"27.5\" y=\"20.5\" width=\"41\" height=\"9.5\" rx=\"4.7\" fill=\"none\" stroke=\"$R\" stroke-width=\"1.5\"/>".$lines(30, 52, 34, 2, 6).$end,
        'raffle' => "<g transform=\"rotate(4 50 34)\"><rect x=\"14\" y=\"20\" width=\"72\" height=\"28\" rx=\"2\" fill=\"$PL\" stroke=\"$N\" opacity=\".9\"/></g>"
            ."<g transform=\"rotate(-4 48 40)\"><rect x=\"10.5\" y=\"29.5\" width=\"76\" height=\"30\" rx=\"2\" fill=\"$N\" opacity=\".16\"/><rect x=\"9\" y=\"27\" width=\"76\" height=\"30\" rx=\"2\" fill=\"#fff\" stroke=\"$N\"/>"
            ."<rect x=\"30\" y=\"27\" width=\"55\" height=\"30\" fill=\"$PL\" stroke=\"$N\"/><rect x=\"32.5\" y=\"29.5\" width=\"50\" height=\"25\" fill=\"none\" stroke=\"$R\" stroke-width=\".8\"/>"
            ."<path d=\"M30 29v26\" stroke=\"$N\" stroke-width=\"1.2\" stroke-dasharray=\"1 1.6\"/><circle cx=\"30\" cy=\"27\" r=\"2.4\" fill=\"#fff\" stroke=\"$N\"/><circle cx=\"30\" cy=\"57\" r=\"2.4\" fill=\"#fff\" stroke=\"$N\"/>"
            .$text(19.5, 38, '0001', 6, $R, 800).$lines(13, 46, 13, 2, 5, $I).$text(56, 43, 'Raffle', 10, $N, 700, 'middle', "'Noto Serif Bengali', serif")
            ."<rect x=\"68\" y=\"46\" width=\"11\" height=\"6\" rx=\"1\" fill=\"$R\" transform=\"rotate(-6 73 49)\"/>".$text(64, 36, '0001', 4.6, $R, 800).'</g>',
        'seating' => $sheet(10, 10, 76, 52, '#fff', -2)
            .$grid(18, 16, 4, 3, 15, 10, $PL)
            ."<rect x=\"18\" y=\"16\" width=\"58\" height=\"28\" fill=\"none\"/><rect x=\"37\" y=\"48\" width=\"22\" height=\"6\" rx=\"1\" fill=\"$PE\" stroke=\"$N\" stroke-width=\".6\"/><rect x=\"14\" y=\"58\" width=\"68\" height=\"2.2\" fill=\"$N\"/>"
            ."<rect x=\"48\" y=\"26\" width=\"13.6\" height=\"8.6\" rx=\".6\" fill=\"none\" stroke=\"$R\" stroke-width=\"1\"/>".$end,
        'book' => "<path d=\"M48 18c-9-5-21-6-32-4v44c11-2 23-1 32 4z\" fill=\"#fff\" stroke=\"$N\"/><path d=\"M48 18c9-5 21-6 32-4v44c-11-2-23-1-32 4z\" fill=\"$PL\" stroke=\"$N\"/>"
            .$lines(21, 24, 22, 5, 6).$lines(53, 24, 22, 5, 6, $PE)."<path d=\"M70 12v14l3-2.5 3 2.5V13\" fill=\"$R\"/>",
        'swap' => $sheet(12, 14, 34, 42, '#fff', -4).$text(29, 43, 'অ', 22, $N, 700).$end.$sheet(50, 14, 34, 42, $ST, 4).$text(67, 43, 'A', 22, $N, 700, 'middle', "'Anek Bangla', sans-serif").$end
            ."<path d=\"M40 30h16m-4-4 4 4-4 4M56 42H40m4-4-4 4 4 4\" fill=\"none\" stroke=\"$R\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/>",
        'keyboard' => "<rect x=\"9.5\" y=\"24.5\" width=\"78\" height=\"36\" rx=\"5\" fill=\"$N\" opacity=\".16\"/><rect x=\"8\" y=\"22\" width=\"78\" height=\"36\" rx=\"5\" fill=\"#fff\" stroke=\"$N\"/>".$grid(13, 27, 9, 3, 7.6, 7.6, $PL)
            ."<rect x=\"25\" y=\"50\" width=\"44\" height=\"5\" rx=\"1\" fill=\"$PL\"/><rect x=\"20.6\" y=\"27\" width=\"6.2\" height=\"6.2\" rx=\".6\" fill=\"$R\"/>".$text(23.7, 32.3, 'ক', 5.5, '#fff', 700).$text(68, 16, 'ami → আমি', 7, $N, 700),
        'stopwatch' => "<circle cx=\"49.5\" cy=\"40.5\" r=\"22\" fill=\"$N\" opacity=\".16\"/><circle cx=\"48\" cy=\"38\" r=\"22\" fill=\"#fff\" stroke=\"$N\" stroke-width=\"1.4\"/><rect x=\"44\" y=\"10\" width=\"8\" height=\"5\" rx=\"1\" fill=\"$N\"/>"
            ."<path d=\"M48 38 L48 22 A16 16 0 0 1 62 31 Z\" fill=\"$PL\"/><path d=\"M48 38l9-9\" stroke=\"$R\" stroke-width=\"2.2\" stroke-linecap=\"round\"/><circle cx=\"48\" cy=\"38\" r=\"2\" fill=\"$N\"/>".$text(48, 54, '৪০', 7, $N, 800),
        'photo' => $sheet(14, 10, 68, 52, $ST, -3)."<path d=\"M18 58l18-22 12 12 8-8 22 18z\" fill=\"$S\"/><circle cx=\"66\" cy=\"22\" r=\"5\" fill=\"$PE\"/>"
            ."<rect x=\"22\" y=\"36\" width=\"52\" height=\"14\" rx=\"2\" fill=\"$N\" opacity=\".85\"/>".$text(48, 46.5, 'শুভ সকাল', 9, '#fff', 700).$end,
        'fix' => $sheet(16, 8, 52, 56, '#fff', -2).$text(42, 26, 'ি ক  ে ক', 9, $I, 700).$text(42, 44, 'কি  কে', 11, $N, 700)
            ."<path d=\"M30 31h24\" stroke=\"$R\" stroke-width=\"1.4\"/><path d=\"M42 32v3m-2-2 2 2 2-2\" stroke=\"$R\" stroke-width=\"1.4\" fill=\"none\"/>".$lines(24, 52, 36, 2, 5).$end
            ."<circle cx=\"74\" cy=\"52\" r=\"9\" fill=\"$R\"/><path d=\"M69.5 52l3 3 6-6\" fill=\"none\" stroke=\"#fff\" stroke-width=\"2\" stroke-linecap=\"round\"/>",
        'number' => $sheet(10, 22, 30, 26, $PL, -4).$text(25, 40, '১২৫', 11, $N, 800).$end
            ."<path d=\"M44 35h8m-3-3 3 3-3 3\" fill=\"none\" stroke=\"$R\" stroke-width=\"2\" stroke-linecap=\"round\"/>".$sheet(56, 12, 32, 48, '#fff', 3).$text(72, 26, 'একশো', 6.5, $N, 700).$text(72, 34, 'পঁচিশ', 6.5, $N, 700).$lines(61, 42, 22, 2, 6).$end,
        'count' => $sheet(14, 8, 52, 58, '#fff', -2).$lines(20, 18, 40, 6, 7).$end
            ."<rect x=\"56\" y=\"40\" width=\"30\" height=\"18\" rx=\"9\" fill=\"$N\"/>".$text(71, 52.5, '২৫০', 9, '#fff', 800),
        'date' => $sheet(10, 12, 40, 46, '#fff', -5)."<rect x=\"10\" y=\"12\" width=\"40\" height=\"10\" fill=\"$S\"/>".$text(30, 44, '14', 16, $N, 800, 'middle', "'Anek Bangla', sans-serif").$end
            .$sheet(46, 14, 40, 46, '#fff', 4)."<rect x=\"46\" y=\"14\" width=\"40\" height=\"10\" fill=\"$R\"/>".$text(66, 46, '১লা', 14, $N, 800).$end,
        'age' => "<rect x=\"24\" y=\"36\" width=\"48\" height=\"24\" rx=\"3\" fill=\"$PE\" stroke=\"$N\"/><rect x=\"28\" y=\"26\" width=\"40\" height=\"12\" rx=\"3\" fill=\"$PL\" stroke=\"$N\"/>"
            ."<path d=\"M24 46c6 3 10-3 16 0s10 3 16 0 10-3 16 0\" fill=\"none\" stroke=\"$R\" stroke-width=\"1.6\"/><rect x=\"46.5\" y=\"14\" width=\"3\" height=\"12\" fill=\"$S\"/><path d=\"M48 6c3 3 3 6 0 7-3-1-3-4 0-7z\" fill=\"$R\"/>",
        'land' => "<path d=\"M12 54 L26 20 L70 14 L86 46 L46 60 Z\" fill=\"$PL\" stroke=\"$N\" stroke-width=\"1.2\"/><path d=\"M26 20 L46 60\" stroke=\"$N\" stroke-width=\".8\" stroke-dasharray=\"2 2\"/>"
            ."<path d=\"M14 62h70\" stroke=\"$R\" stroke-width=\"1.4\"/><path d=\"M14 59v6M84 59v6\" stroke=\"$R\" stroke-width=\"1.4\"/>".$text(56, 38, 'বিঘা', 9, $N, 800),
        'invitation' => $sheet(16, 10, 64, 52, $PL, -3)."<rect x=\"20\" y=\"14\" width=\"56\" height=\"44\" fill=\"none\" stroke=\"$R\" stroke-width=\".8\"/>".$fan(48, 30, 11, 12)
            .$text(48, 42, 'শুভ বিবাহ', 7.5, $N, 700, 'middle', "'Noto Serif Bengali', serif").$lines(32, 47, 32, 2, 5, $PE).$end,
        'letter' => $sheet(22, 5, 48, 62, '#fff', 2).$text(28, 15, 'বরাবর', 6, $N, 700, 'start').$lines(28, 19, 20, 2, 5)
            ."<rect x=\"28\" y=\"32\" width=\"30\" height=\"2.4\" rx=\"1\" fill=\"$N\"/>".$lines(28, 39, 36, 4, 5)."<path d=\"M50 62c3-4 6 1 9-2s4 0 6-1\" fill=\"none\" stroke=\"$S\" stroke-width=\"1.2\"/>".$end,
        // the puzzle pages (App\Support\PuzzlePages): a small maze with its way through, a numbered grid half colored, mixed-up letters
        'maze' => $sheet(22, 6, 52, 60, '#fff', -2)
            ."<path d=\"M34 14H68V58H28V14M40 14v8M28 30h12M40 30v8M52 14v16h8M46 38h14v-8M34 38v12h12M52 46v12M60 46h8\" fill=\"none\" stroke=\"$N\" stroke-width=\"1.6\" stroke-linecap=\"square\"/>"
            ."<path d=\"M31 12v14h6v-8h9v16h-9v8h9v8h14\" fill=\"none\" stroke=\"$R\" stroke-width=\"1.4\" stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-dasharray=\"2.4 2.4\"/>".$end,
        'colorgrid' => $sheet(22, 6, 52, 60, '#fff', 3).$grid(28, 12, 5, 5, 8.2, 8.2, $PL)
            ."<rect x=\"36.2\" y=\"20.2\" width=\"6.8\" height=\"6.8\" fill=\"$R\"/><rect x=\"52.6\" y=\"20.2\" width=\"6.8\" height=\"6.8\" fill=\"$R\"/><rect x=\"36.2\" y=\"28.4\" width=\"23.2\" height=\"6.8\" fill=\"$R\"/><rect x=\"44.4\" y=\"36.6\" width=\"6.8\" height=\"6.8\" fill=\"$R\"/><rect x=\"44.4\" y=\"20.2\" width=\"6.8\" height=\"6.8\" fill=\"$P\"/>"
            .$text(31.5, 18, '1', 5, $I, 700).$text(64.2, 18, '1', 5, $I, 700).$text(31.5, 42.6, '2', 5, $I, 700).$text(64.2, 42.6, '2', 5, $I, 700).$text(39.6, 50.8, '1', 5, $I, 700).$text(56, 50.8, '1', 5, $I, 700)
            ."<rect x=\"30\" y=\"57\" width=\"5\" height=\"5\" fill=\"$R\"/><rect x=\"38\" y=\"58.5\" width=\"10\" height=\"2\" rx=\"1\" fill=\"$RU\"/><rect x=\"52\" y=\"57\" width=\"5\" height=\"5\" fill=\"$P\"/><rect x=\"60\" y=\"58.5\" width=\"8\" height=\"2\" rx=\"1\" fill=\"$RU\"/>".$end,
        'scramble' => $sheet(20, 8, 56, 56, '#fff', -2)
            .$text(26, 22, 'T A C', 7.5, $N, 800, 'start')."<rect x=\"50\" y=\"21\" width=\"20\" height=\"1.2\" fill=\"$N\"/>"
            .$text(26, 35, 'G O D', 7.5, $N, 800, 'start').$text(60, 34, 'DOG', 7, $R, 700)."<rect x=\"50\" y=\"36\" width=\"20\" height=\"1.2\" fill=\"$N\"/>"
            .$text(26, 48, 'N U S', 7.5, $N, 800, 'start')."<rect x=\"50\" y=\"49\" width=\"20\" height=\"1.2\" fill=\"$N\"/>".$lines(26, 56, 30, 1, 5).$end,
        default => $sheet(24, 6, 48, 60, '#fff', -3).$lines(30, 16, 36, 7, 6).$end,
    };
@endphp
<svg viewBox="0 0 96 72" width="96" height="72" aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => 'tl-pic']) }}>{!! $svg !!}</svg>
