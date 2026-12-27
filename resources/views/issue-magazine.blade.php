{{-- D402: the printed monthly issue (from December 2026): A5, saddle-stitched, black-and-white inside, colour cover.
     Designed with the magazine designer and editor (mockup approved by the owner): title page, imprint, contents on one
     page, the editorial, real writers' pieces flowing on one after another (a section is a rule, not an empty page),
     justified text with a large first letter and an end mark, folios in the outer corners, a wider inner margin for the
     staples, Hatpakha's notices on the last page. public/js/hp-print.js lays it out into pages; the browser's "Save as
     PDF" makes the two files the printer needs. Only real data: the issue, its pieces, its writers and fixed notices. --}}
@php
    use App\Support\Bn;
    $c = \App\Support\IssueCover::of($issue, true);
    $bySection = $rest->groupBy(fn ($p) => $p->section?->name_bn ?? 'অন্যান্য');
    $runEnds = $rest->whereNotNull('serial_id')->groupBy('serial_id')->map(fn ($g) => $g->last()->id)->values()->all();
    $runStarts = $rest->whereNotNull('serial_id')->groupBy('serial_id')->map(fn ($g) => $g->first()->id)->values()->all();
    $byline = fn ($p) => $p->authors->map->publicName()->implode(', ');
    $date = $issue->published_at ? Bn::date($issue->published_at->copy()->setTimezone('Asia/Kolkata')) : null;
    $qr = fn (string $path) => \App\Support\IssueBook::qr(\App\Support\Url::to($path));
    // The imprint (D402, PRP Act 2023): real values from settings only; the page warns while one is missing
    $pr = \App\Support\PrintInfo::all() + ['price' => $issue->print_price];   // set in /desk (ছাপা → দাম ও ছাপার তথ্য); the price is this issue's
    $missing = collect(['editor' => 'সম্পাদকের নাম', 'publisher' => 'প্রকাশক ও স্বত্বাধিকারী', 'printer' => 'মুদ্রক ও মুদ্রণের স্থান', 'price' => 'এই সংখ্যার দাম'])
        ->filter(fn ($label, $k) => blank($pr[$k] ?? null))->values()->all();
    $signer = $editorial?->authors?->firstWhere('is_desk', false)?->publicName() ?: ($pr['editor'] ?? null) ?: 'হাতপাখা সম্পাদকমণ্ডলী';
    $tagline = 'বাংলা সাহিত্যের মাসিক পত্রিকা';
    $orn = '<svg class="orn" viewBox="0 0 40 28" aria-hidden="true"><path d="M20 19 L3.5 12.5 A18 18 0 0 1 36.5 12.5 Z" fill="none" stroke="#000000" stroke-width="1.5" stroke-linejoin="round"/><path d="M20 19 L9 4.6 M20 19 L15 2 M20 19 L25 2 M20 19 L31 4.6" stroke="#000000" stroke-width="1"/><path d="M20 19 L20 27" stroke="#000000" stroke-width="2.4" stroke-linecap="round"/><circle cx="20" cy="19" r="1.8" fill="#000000"/></svg>';
    $piecesOf = fn ($w) => $rest->filter(fn ($p) => $p->authors->contains('id', $w->id));
@endphp
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
    <title>ছাপা · {{ $issue->title }} · হাতপাখা</title>
    {{-- Static (non-variable) fonts, so the PDF embeds standard fonts a printer accepts --}}
    <link rel="stylesheet" href="{{ asset('fonts/print/fonts.css') }}?v=1">
    <style>
        @page { size: 148mm 210mm; margin: 0; }
        @page cover { size: 12.06in 8.67in; margin: 0; }
        @page covers2p { size: 302mm 216mm; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { background: #E8DCCB; color: #13212C; font-family: 'Noto Serif Bengali', serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .pr-panel { max-width: 760px; margin: 16px auto; padding: 16px 20px; background: #FFFBF4; border: 2px solid #13212C; border-radius: 12px; font-family: 'Anek Bangla', sans-serif; }
        .pr-panel h1 { font-size: 1.3rem; margin: 0 0 .4rem; }
        .pr-panel p { margin: .35rem 0; }
        .pr-big { font-size: 1.15rem; font-weight: 800; }
        .pr-over { background: #CB1B32; color: #fff; padding: .6rem .8rem; border-radius: 8px; font-weight: 700; }
        .pr-warn { border-left: 4px solid #CB1B32; background: #FFFBF4; padding: .5rem .8rem; } .pr-warn ul { margin: .3rem 0 0 1.2rem; padding: 0; }
        .pr-ok { background: #DDF1FA; border-left: 4px solid #2DAAE2; padding: .5rem .8rem; border-radius: 6px; }
        .pr-panel button { font: inherit; font-weight: 700; min-height: 44px; padding: 0 18px; border-radius: 999px; cursor: pointer; margin: .3rem .4rem .3rem 0; border: 0; color: #fff; }
        .pr-in { background: #13212C; } .pr-cv { background: #CB1B32; } .pr-al, .pr-po { background: #12304A; }
        .pr-panel table { border-collapse: collapse; width: 100%; font-size: .9rem; margin-top: .4rem; }
        .pr-panel td { border-top: 1px solid #E8DCCB; padding: .25rem .3rem; } .pr-panel td:last-child { text-align: right; white-space: nowrap; }
        .pr-label { max-width: 300mm; margin: 22px auto 6px; font: 700 .85rem 'Anek Bangla', sans-serif; text-align: center; }
        .pr-spreads { display: flex; flex-wrap: wrap; justify-content: center; gap: 14px; margin-bottom: 20px; }
        .pr-src { position: absolute; left: -99999px; top: 0; }

        /* A page: 148 × 210 mm. Pothi (the printer) wants nothing within 0.5 in (12.7 mm) of the edge and 0.25 in more on
           the stapled side: inner margin 19.5 mm, outer 13 mm; running head and folio 13 mm from the edge; text area
           115.5 × 169 mm. */
        .pg { width: 148mm; height: 210mm; background: #FFFFFF; color: #000000; position: relative; overflow: hidden; padding: 20mm 13mm 21mm 19.5mm; box-shadow: 0 4px 14px rgba(19,33,44,.25); }
        .pg.L { padding: 20mm 19.5mm 21mm 13mm; }
        .pg .box { height: 169mm; overflow: hidden; }
        .rh { position: absolute; top: 13mm; left: 19.5mm; right: 13mm; text-align: right; font: 600 8pt 'Anek Bangla', sans-serif; border-bottom: .25pt solid #000000; padding-bottom: 1.2mm; white-space: nowrap; overflow: hidden; }
        .L .rh { left: 13mm; right: 19.5mm; text-align: left; }
        .fo { position: absolute; bottom: 13mm; right: 13mm; font: 700 9pt 'Anek Bangla', sans-serif; }
        .L .fo { right: auto; left: 13mm; }

        /* Text */
        .box p, .flow p { margin: 0; font-size: 10.5pt; line-height: 16.5pt; text-align: justify; text-indent: 1em; orphans: 2; widows: 2; }
        .box p.first, .box p.cont, .box .op + p, .box p.noind { text-indent: 0; }
        .poem p { text-align: left; text-indent: 0; margin-bottom: 16.5pt; }
        .poem .poem-in { width: fit-content; max-width: 100%; margin: 0 auto; }
        .box blockquote { margin: 2mm 6mm; font-style: italic; }
        .box h3, .box h4 { font: 700 11pt/1.4 'Anek Bangla', sans-serif; margin: 3mm 0 1mm; }
        .box ul, .box ol { margin: 0 0 0 6mm; padding: 0; font-size: 10.5pt; line-height: 16.5pt; }
        .box a { color: #000000; text-decoration: none; }
        .box p.brk { text-align-last: justify; }   /* a line cut by the page end stays justified */
        /* The large first letter: exactly two lines deep, its top on the first line's top */
        .dc { float: left; font: 800 39pt/30pt 'Anek Bangla', sans-serif; height: 31pt; margin: 3.2pt 1.8mm 0 0; }
        .end { font-size: 7pt; vertical-align: 1px; margin-left: .4em; }
        .sign { text-align: right !important; font: 600 10.5pt 'Anek Bangla', sans-serif !important; margin-top: 3mm !important; text-indent: 0 !important; }

        /* How a piece opens */
        .op { break-inside: avoid; }
        .secrule { border-top: 1.5pt solid #000000; padding-top: 2mm; margin-bottom: 5mm; font: 700 10pt 'Anek Bangla', sans-serif; letter-spacing: .06em; }
        .op figure { margin: 0 0 4mm; }
        .op figure img, .box figure img { display: block; width: 100%; height: auto; max-height: 72mm; object-fit: cover; filter: grayscale(1) brightness(1.1) contrast(.92);   /* lighter mid-tones: uncoated paper darkens them */ }
        .op figure.up img { width: 62%; max-height: 80mm; margin: 0 auto; }
        .box figure { margin: 3mm 0; } .box figure img { max-height: 80mm; width: auto; max-width: 100%; margin: 0 auto; }
        figcaption, .credit { font: 400 7.5pt 'Anek Bangla', sans-serif; text-align: right; margin-top: 1mm; text-indent: 0 !important; }
        .kick { font: 700 8.5pt 'Anek Bangla', sans-serif !important; letter-spacing: .05em; text-indent: 0 !important; margin: 0 0 1mm !important; text-align: left !important; }
        .ttl { font: 700 20pt/1.25 'Anek Bangla', sans-serif; margin: 0 0 1.5mm; }
        .ttl.big { font-size: 24pt; }
        .by { font: 600 11pt 'Anek Bangla', sans-serif !important; margin-top: 1mm !important; text-align: left !important; text-indent: 0 !important; margin-bottom: 0 !important; }
        .op::after { content: ''; display: block; width: 12mm; border-bottom: 1.2pt solid #000000; margin: 2mm 0 5mm; }
        .poem .op { text-align: center; } .poem .op .by, .poem .op .kick { text-align: center !important; } .poem .op::after { margin-left: auto; margin-right: auto; }
        .next { text-align: center; margin: 7mm 0 5mm; } .orn { width: 12mm; }
        .serial-start { font: italic 9pt 'Anek Bangla', sans-serif !important; text-indent: 0 !important; margin-bottom: 3mm !important; }
        .serial-end { display: flex; gap: 4mm; align-items: center; margin-top: 4mm; padding: 3mm; border: .8pt solid #000000; break-inside: avoid; font-family: 'Anek Bangla', sans-serif; }
        .serial-end img { width: 26mm; height: 26mm; flex: none; filter: none !important; max-height: none !important; }
        .serial-end p { text-indent: 0 !important; text-align: left !important; font-size: 9.5pt !important; line-height: 1.45 !important; }

        /* Front matter */
        .title { display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; height: 169mm; font-family: 'Anek Bangla', sans-serif; }
        .mast, .box .mast { font: 400 54pt/1 'Galada', cursive; margin: 0; text-indent: 0; text-align: center; }
        .box .title p { text-indent: 0; text-align: center; font-family: 'Anek Bangla', sans-serif; line-height: 1.35; }
        .imp { position: absolute; left: 13mm; right: 19.5mm; bottom: 21mm; font: 400 8.5pt/1.55 'Anek Bangla', sans-serif; }
        .box .imp p { margin: 0 0 2.2mm; font: 400 8.5pt/1.55 'Anek Bangla', sans-serif; text-indent: 0; text-align: left; } .imp b { font-weight: 700; }
        .toc-h { font: 700 9pt 'Anek Bangla', sans-serif; margin: 0 0 1mm; }
        .toc-top { border-bottom: 1.5pt solid #000000; padding-bottom: 2mm; margin-bottom: 1mm; }
        .toc-l { display: flex; align-items: baseline; gap: 2mm; font: 500 11pt/1.3 'Anek Bangla', sans-serif; padding: 1.2mm 0; break-inside: avoid; }
        .toc-l .tt { max-width: 92mm; } .toc-l i { display: block; font-style: normal; font-weight: 400; font-size: 8.5pt; margin-top: .4mm; }
        .toc-l .dots { flex: 1; border-bottom: .75pt dotted #000000; transform: translateY(-1mm); min-width: 4mm; align-self: flex-start; margin-top: 4.6mm; }
        .toc-l b { font-weight: 700; font-size: 11pt; align-self: flex-start; }
        .toc-s { font: 700 8.5pt 'Anek Bangla', sans-serif; letter-spacing: .06em; margin-top: 5mm; }

        /* Writers and notices */
        .wr { break-inside: avoid; margin-bottom: 3.5mm; font-family: 'Anek Bangla', sans-serif; display: flex; gap: 3mm; }
        .wr img { width: 12mm; height: 12mm; border-radius: 50%; object-fit: cover; filter: grayscale(1); flex: none; }
        .wr b { display: block; font-size: 10.5pt; } .wr span { font-size: 9pt; line-height: 1.45; display: block; } .wr .wp { font-size: 8.5pt; margin-top: .6mm; } .wr .wp b { display: inline; font-size: 8.5pt; }
        .nt { border: .8pt solid #000000; padding: 4mm; margin-bottom: 5mm; display: flex; gap: 4mm; align-items: center; font-family: 'Anek Bangla', sans-serif; }
        .nt img { width: 26mm; height: 26mm; flex: none; }
        .nt h3 { font: 800 13pt 'Anek Bangla', sans-serif; margin: 0 0 1mm; } .nt p { margin: 0; font-size: 9.5pt; line-height: 1.45; text-indent: 0; text-align: left; } .nt .ad { font-weight: 700; margin-top: 1mm; }

        /* D523: the house page: one page, black only (partials/house-ad, 'print'). The box is 115.5 × 169 mm. */
        .hs { height: 169mm; display: flex; flex-direction: column; font-family: 'Anek Bangla', sans-serif; color: #000000; }
        .hs p, .box .hs p { margin: 0; text-indent: 0; text-align: left; font-family: 'Anek Bangla', sans-serif; }
        .hs-top { border-top: 3pt solid #000000; border-bottom: .8pt solid #000000; padding: 3mm 0 3.5mm; }
        .box .hs .hs-k { font: 400 15pt/1 'Galada', cursive; }
        .hs-h, .box .hs-h { font: 800 25pt/1.15 'Anek Bangla', sans-serif; margin: 1mm 0 1.5mm; }
        .box .hs .hs-l { font-size: 10pt; line-height: 1.4; }
        .hs-facts { display: flex; margin: 4mm 0 0; border: .8pt solid #000000; }
        .hs-facts div { flex: 1; text-align: center; padding: 2.2mm 1mm; } .hs-facts div + div { border-left: .8pt solid #000000; }
        .hs-facts b { display: block; font: 800 20pt/1 'Anek Bangla', sans-serif; } .hs-facts span { display: block; font-size: 9pt; font-weight: 600; margin-top: .8mm; }
        .hs-doors { flex: 1; display: grid; grid-template-columns: 1fr 1fr; column-gap: 6mm; align-content: space-evenly; margin: 2mm 0; }
        .hs-door { border-top: 1.5pt solid #000000; padding-top: 1.5mm; }
        .hs-door h3, .box .hs-door h3 { font: 800 13.5pt/1.2 'Anek Bangla', sans-serif; margin: 0 0 .8mm; }
        .box .hs .hs-door p { font-size: 9pt; line-height: 1.4; } .box .hs .hs-door .hs-a { font-weight: 700; font-size: 9pt; margin-top: .8mm; }
        .hs-foot { display: flex; gap: 4mm; align-items: center; border: .8pt solid #000000; padding: 3mm; }
        .hs-foot img { width: 24mm; height: 24mm; flex: none; }
        .hs-foot h3, .box .hs-foot h3 { font: 800 12pt/1.2 'Anek Bangla', sans-serif; margin: 0 0 1mm; } .box .hs .hs-foot p { font-size: 9pt; line-height: 1.45; } .hs-foot b { font-weight: 700; }

        /* The colour cover, as Pothi wants it for saddle stitching: one file, back on the left and front on the right, no
           spine, 0.2 in bleed on every side: 12.06 × 8.67 in (A5 panels 5.83 × 8.27 in; the fold at 6.03 in). */
        .spread { page: cover; position: relative; width: 12.06in; height: 8.67in; overflow: hidden; background: #13212C; box-shadow: 0 4px 14px rgba(19,33,44,.25); }
        .spread .bk { position: absolute; left: 0; top: 0; width: 6.03in; height: 8.67in; background: #13212C; }
        .spread .fr { position: absolute; left: 6.03in; top: 0; width: 6.03in; height: 8.67in; }
        .spread .fr > .hp-cv.fill { position: absolute; left: 0; top: .2in; width: 5.83in; height: 8.27in; display: block; }
        .back { position: absolute; left: .2in; top: .2in; width: 5.83in; height: 8.27in; color: #FFFFFF; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 16mm 14mm; font-family: 'Anek Bangla', sans-serif; }
        .back .mast { color: #FFFFFF; font-size: 40pt; }
        .back .qr { width: 28mm; height: 28mm; background: #FFFFFF; padding: 2mm; }
        .back p { margin: 0 0 4mm; }
        .back .bar { position: absolute; left: 14mm; bottom: 12mm; background: #FFFFFF; color: #000000; padding: 2mm 3mm; width: 40mm; text-align: center; font-size: 7.5pt; line-height: 1.3; }
        .back .bar svg { display: block; width: 100%; height: 14mm; }

        /* D531: the same cover for Send2Print, by their own cover calculator (A5, stapled): back | front, no spine, 3 mm
           bleed on every side = 302 × 216 mm. Shown on screen; Pothi's comes out only from its button. */
        .spread.s2p { page: covers2p; width: 302mm; height: 216mm; }
        .spread.s2p .bk { width: 151mm; height: 216mm; }
        .spread.s2p .fr { left: 151mm; width: 151mm; height: 216mm; }
        .spread.s2p .fr > .hp-cv.fill { top: 3mm; width: 148mm; height: 210mm; }
        .spread.s2p .back { left: 3mm; top: 3mm; width: 148mm; height: 210mm; }
        .pr-pothi { display: none; }

        /* D530: the third file, everything together: front cover, the inside, back cover, each one A5 page. On screen the
           cover is already shown as a spread, so these two pages come out only in that file. */
        .pr-whole { display: none; }
        .pg.cv { padding: 0; background: #13212C; color: #FFFFFF; }
        .pg.cv > .hp-cv.fill { position: absolute; left: 0; top: 0; width: 148mm; height: 210mm; display: block; }
        .pg.cv > .back { left: 0; top: 0; width: 148mm; height: 210mm; }

        @media print {
            body { background: #FFFFFF; }
            .pr-panel, .pr-label, .pr-src { display: none !important; }
            .pr-spreads { display: block; margin: 0; }
            .pr-whole, .pr-pothi { display: none !important; }
            .pg, .spread { box-shadow: none; break-after: page; }
            .pr-spreads:last-child .pg:last-child { break-after: auto; }
            .pr-only-cover .pr-inside, .pr-only-inside .pr-cover, .pr-only-all .pr-cover { display: none !important; }
            .pr-only-all .pr-whole { display: block !important; }
            .pr-only-pothi .pr-inside, .pr-only-pothi .pr-s2p { display: none !important; }
            .pr-only-pothi .pr-pothi { display: block !important; }
        }
    </style>
</head>
<body>
<div class="pr-panel">
    <h1>ছাপার জন্য: {{ $issue->title }}</h1>
    <p data-status>পাতা সাজানো হচ্ছে…</p>
    <noscript><p>পাতা সাজাতে জাভাস্ক্রিপ্ট চালু রাখুন।</p></noscript>
</div>
<div data-out data-max="{{ \App\Support\IssueBook::PRINT_PAGES }}" data-issue="{{ $issue->title }}" data-missing="{{ json_encode($missing, JSON_UNESCAPED_UNICODE) }}"></div>
<template data-orn>{!! $orn !!}</template>

<div class="pr-src" data-src>
    {{-- Colour cover: one spread with bleed (back | front) --}}
    <div data-unit="cover">
        <div class="spread">
            <div class="bk">
                <div class="back">
                    <p class="mast">হাতপাখা</p>
                    <p>{{ $tagline }} · ২০১২ থেকে</p>
                    <p><b>আপনার লেখাও পাঠান</b><br>লেখা ছাপতে লেখকের কোনো খরচ নেই<br>hatpakha.com/submit</p>
                    @if ($q = $qr('/submit'))<p><img class="qr" src="{{ $q }}" alt=""></p>@endif
                    <p style="font-size:.8em">{{ $issue->title }} · {{ $c['monthYear'] }} · hatpakha.com</p>
                    <div class="bar">{!! \App\Support\IssueCover::barcodeSvg() !!}Online ISSN {{ \App\Support\IssueCover::ISSN }}@if (filled($pr['price'] ?? null)) · মূল্য ₹{{ Bn::num((string) $pr['price']) }}@endif</div>
                </div>
            </div>
            <div class="fr" data-bleed>@include('partials.issue-cover', ['c' => array_merge($c, ['sub' => $c['monthYear']]), 'fill' => true, 'print' => true, 'price' => $pr['price'] ?? null])</div>
        </div>
    </div>

    {{-- p1: title page --}}
    <div data-unit="page" data-head="none">
        <div class="title">
            <p class="mast">হাতপাখা</p>
            <p style="font-size:11pt;margin:3mm 0 14mm">{{ $tagline }} · ২০১২ থেকে</p>
            <div style="width:24mm">{!! str_replace('class="orn"', 'class="orn" style="width:24mm"', $orn) !!}</div>
            <p style="font:800 22pt 'Anek Bangla',sans-serif;margin:10mm 0 2mm">{{ $issue->title }}</p>
            <p style="font-size:11pt;margin:0">{{ $c['ear'] }} · {{ $c['monthYear'] }}</p>
            <p style="font-size:10pt;margin:12mm 0 0">এই সংখ্যায় {{ Bn::num((string) $rest->count()) }}টি লেখা{{ $editorial ? ' ও সম্পাদকীয়' : '' }}</p>
        </div>
    </div>
    {{-- p2: imprint --}}
    <div data-unit="page" data-head="none">
        <div class="imp">
            <p><b>হাতপাখা</b> · {{ $tagline }}<br>{{ $issue->title }} · {{ $c['ear'] }} · {{ $c['monthYear'] }}</p>
            <p>@if ($date)প্রকাশ: {{ $date }}<br>@endif Online ISSN 2321-3035</p>
            <p>@if (filled($pr['editor'] ?? null))সম্পাদক: {{ $pr['editor'] }}@else সম্পাদনা: হাতপাখা সম্পাদকমণ্ডলী @endif
                @if (filled($pr['publisher'] ?? null))<br>প্রকাশক ও স্বত্বাধিকারী: {{ $pr['publisher'] }}@else<br>প্রকাশক: {{ \App\Support\IssueBook::PUBLISHER }}@endif
                @if (filled($pr['printer'] ?? null))<br>মুদ্রক: {{ $pr['printer'] }}@endif
                @if (filled($pr['price'] ?? null))<br>দাম: ₹{{ Bn::num((string) $pr['price']) }}@endif</p>
            <p>যোগাযোগ: @if (filled($pr['contact'] ?? null)){{ $pr['contact'] }} · @endif hatpakha.com</p>
            <p>প্রতিটি লেখার স্বত্ব সংশ্লিষ্ট লেখকের। লেখকের অনুমতি ছাড়া কোনো অংশ পুনর্মুদ্রণ করা যাবে না।<br>অলংকরণ: এআই-এর সাহায্যে তৈরি।</p>
            <p>লেখা পাঠান: hatpakha.com/submit · লেখা ছাপতে লেখকের কোনো খরচ নেই।</p>
        </div>
    </div>
    {{-- p3: contents (page numbers filled in after layout) --}}
    <div data-unit="flow" data-new="page" data-head="none">
        <div class="toc-top"><p class="kick">এই সংখ্যায়</p><h2 class="ttl" style="margin:0">সূচি</h2></div>
        @if ($editorial)
            <div class="toc-s">সম্পাদকীয়</div>
            <div class="toc-l"><span class="tt">{{ $editorial->title }}</span><span class="dots"></span><b data-pn="piece-{{ $editorial->id }}"></b></div>
        @endif
        @foreach ($bySection as $sec => $list)
            <div class="toc-s">{{ $sec }}</div>
            @foreach ($list as $p)
                <div class="toc-l"><span class="tt">{{ $p->serial_id && $p->serial ? $p->serial->title.' · '.$p->episodeLabel() : $p->title }}<i>{{ $byline($p) }}</i></span><span class="dots"></span><b data-pn="piece-{{ $p->id }}"></b></div>
            @endforeach
        @endforeach
        @if ($writers->isNotEmpty())
            <div class="toc-l" style="margin-top:4mm"><span class="tt">এই সংখ্যার লেখকেরা</span><span class="dots"></span><b data-pn="writers"></b></div>
        @endif
        <div class="toc-l" @if ($writers->isEmpty()) style="margin-top:4mm" @endif><span class="tt">{{ \App\Support\HouseAd::TITLE }}</span><span class="dots"></span><b data-pn="house"></b></div>
    </div>

    {{-- The editorial (the only piece by the desk) --}}
    @if ($editorial)
        @php
            $d = \App\Support\PageDesigner::design($editorial);
        @endphp
        <div data-unit="flow" data-new="page" data-section="সম্পাদকীয়" data-anchor="piece-{{ $editorial->id }}" data-prose="1">
            <div class="op">
                @if ($d['hero'])<figure class="{{ $d['layout'] === 'hero' ? '' : 'up' }}"><img src="{{ $d['hero']['src'] }}" alt="">@if ($d['credit'])<figcaption>{{ $d['credit'] }}</figcaption>@endif</figure>@endif
                <p class="kick">সম্পাদকীয়</p>
                <h2 class="ttl big">{{ $editorial->title }}</h2>
            </div>
            {!! $d['body'] !!}
            <p class="sign">— {{ $signer }}</p>
        </div>
    @endif

    {{-- Real writers' pieces, section by section, flowing on --}}
    @foreach ($bySection as $sec => $list)
        @foreach ($list as $i => $p)
            @php
                $d = \App\Support\PageDesigner::design($p);
                $title = $p->serial_id && $p->serial ? $p->episodeLabel() : $p->title;
                $kicker = $p->serial_id && $p->serial ? 'ধারাবাহিক · '.$p->serial->title : null;
                $end = in_array($p->id, $runEnds, true) ? \App\Support\IssueBook::serialEnd($p, $issue) : null;
                $start = in_array($p->id, $runStarts, true) ? \App\Support\IssueBook::serialStart($p) : null;
            @endphp
            <div data-unit="flow" data-new="{{ $loop->parent->first && $loop->first ? 'page' : ($loop->first ? 'section' : 'auto') }}" data-section="{{ $sec }}" data-anchor="piece-{{ $p->id }}" data-prose="{{ $p->isPoem() ? '' : '1' }}" class="{{ $p->isPoem() ? 'poem' : '' }}">
                <div class="op">
                    @if ($loop->first)<div class="secrule">{{ $sec }}</div>@endif
                    @if ($d['hero'])<figure class="{{ $d['layout'] === 'hero' ? '' : 'up' }}"><img src="{{ $d['hero']['src'] }}" alt="">@if ($d['credit'])<figcaption>{{ $d['credit'] }}</figcaption>@endif</figure>@endif
                    @if ($kicker)<p class="kick">{{ $kicker }}</p>@elseif (! $loop->first)<p class="kick">{{ $sec }}</p>@endif
                    <h2 class="ttl">{{ $title }}</h2>
                    <p class="by">{{ $byline($p) }}</p>
                </div>
                @if ($start)<p class="serial-start">{{ $start['text'] }} {{ $start['addr'] }}</p>@endif
                @if ($p->isPoem())<div class="poem-in">{!! $d['body'] !!}</div>@else{!! $d['body'] !!}@endif
                @if ($end)
                    <div class="serial-end">
                        @if ($q = \App\Support\IssueBook::qr($end['url']))<img src="{{ $q }}" alt="">@endif
                        <p><b>{{ $end['head'] }}</b> {{ $end['text'] }}<br><b>{{ $end['addr'] }}</b></p>
                    </div>
                @endif
            </div>
        @endforeach
    @endforeach

    {{-- The issue's writers --}}
    @if ($writers->isNotEmpty())
        <div data-unit="flow" data-new="auto" data-section="লেখকেরা" data-anchor="writers">
            <div class="op"><p class="kick">এই সংখ্যার</p><h2 class="ttl">লেখকেরা</h2></div>
            @foreach ($writers as $w)
                <div class="wr">@if ($w->avatar_path)<img src="{{ $w->avatar_path }}" alt="">@endif<div><b>{{ $w->publicName() }}</b>@if (filled($w->bio))<span>{{ \Illuminate\Support\Str::limit(strip_tags($w->bio), 220) }}</span>@endif<span class="wp">@foreach ($piecesOf($w) as $wp){{ $wp->serial_id && $wp->serial ? $wp->serial->title : $wp->title }} <b data-pn="piece-{{ $wp->id }}"></b>@if (! $loop->last) · @endif @endforeach</span></div></div>
            @endforeach
        </div>
    @endif

    {{-- D523: the house page: one whole page that says what Hatpakha has beyond this issue (counted in IssueBook::printPages) --}}
    <div data-unit="page" data-head="none" data-anchor="house">@include('partials.house-ad', ['houseAs' => 'print'])</div>

    {{-- Hatpakha's notices: the last inside page(s); used to make the page count a multiple of four --}}
    @php
        $notes = [
            ['আপনার লেখাও পাঠান', 'কবিতা, গল্প, প্রবন্ধ, ভ্রমণকথা। সম্পাদকের চোখ পেরিয়ে ছাপা হয়; লেখকের কোনো খরচ নেই।', '/submit', 'hatpakha.com/submit'],
            ['রোজের খেলা আর পত্রিকার কুইজ', 'শব্দের খেলা, ধাঁধা, আর প্রতি সপ্তাহে এই পত্রিকার লেখা নিয়ে কুইজ।', '/khela', 'hatpakha.com/khela'],
            ['প্রতি সপ্তাহে নতুন লেখার খবর', 'ফোনে হাতপাখা রাখুন, সপ্তাহের চিঠি পান।', '/app', 'hatpakha.com/app'],
        ];
    @endphp
    @foreach ($notes as $n)
        <div data-unit="note"><div class="nt">@if ($q = $qr($n[2]))<img src="{{ $q }}" alt="">@endif<div><h3>{{ $n[0] }}</h3><p>{{ $n[1] }}</p><p class="ad">{{ $n[3] }}</p></div></div></div>
    @endforeach
</div>
<script src="{{ asset('js/hp-print.js') }}?v=8" defer></script>
</body>
</html>
