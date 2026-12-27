{{-- D531: one certificate as a printer's file (editors only): A4 landscape, 220 GSM. Two files from the same design: with 3 mm
     bleed on every side (303 × 216 mm: the page's own colour runs on past the cut), or exactly A4 (297 × 210 mm). One page
     each, static fonts, so the PDF embeds standard ones. The browser's "Save as PDF" makes the file. --}}
@php $page = ['publication' => '#FBEBD8', 'issue' => '#13212C', 'contest' => '#CB1B32', 'honour' => '#DDF1FA'][$c->theme()]; @endphp
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
    <title>শংসাপত্র-{{ $c->code }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/print/fonts.css') }}?v=1">
    <style>
        @page bleed { size: 303mm 216mm; margin: 0; }
        @page exact { size: 297mm 210mm; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { background: #E8DCCB; color: #13212C; font-family: 'Anek Bangla', sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .panel { max-width: 760px; margin: 16px auto; padding: 16px 20px; background: #FFFBF4; border: 2px solid #13212C; border-radius: 12px; }
        .panel h1 { font-size: 1.3rem; margin: 0 0 .4rem; } .panel p { margin: .4rem 0; line-height: 1.55; }
        .panel button { font: inherit; font-weight: 700; min-height: 44px; padding: 0 18px; border-radius: 999px; cursor: pointer; margin: .3rem .4rem .3rem 0; border: 0; color: #fff; background: #CB1B32; }
        .panel button + button { background: #13212C; }
        .out { width: 303mm; height: 216mm; margin: 0 auto 24px; position: relative; overflow: hidden; background: {{ $page }}; }
        .out > .hp-cert-sheet { position: absolute !important; left: 3mm; top: 3mm; transform-origin: 0 0; transform: scale(.70157); }
        .out { page: bleed; }
        .exact .out { page: exact; width: 297mm; height: 210mm; }
        .exact .out > .hp-cert-sheet { left: 0; top: 0; }
        @media print { html, body { background: {{ $page }}; }   /* no white hairline where the paper size is rounded */ .panel { display: none; } .out { margin: 0; break-inside: avoid; } }
    </style>
</head>
<body>
<div class="panel">
    <h1>ছাপার জন্য: শংসাপত্র {{ $c->code }}</h1>
    <p><b>{{ $c->author_name_snapshot }}</b> · {{ $c->title_snapshot }}</p>
    @if (! $c->isValid())<p style="background:#CB1B32;color:#fff;padding:.6rem .8rem;border-radius:8px;font-weight:700">এই শংসাপত্রটি বাতিল করা আছে; ছাপতে দেবেন না।</p>@endif
    <p>ছাপার ফর্মে: A4 আড়াআড়ি (297 × 210 mm) · এক পিঠ · রঙিন · 220 GSM।</p>
    <p>বোতাম চাপুন → গন্তব্য "Save as PDF" → Margins "None" → "Background graphics" চালু → Save। প্রথমটি চারদিকে ৩ মিমি বাড়তি রঙ-সহ; ছাপাখানা ঠিক A4 চাইলে দ্বিতীয়টি।</p>
    <button type="button" data-print="">PDF, বাড়তি রঙ-সহ (303 × 216 mm)</button><button type="button" data-print="exact">PDF, ঠিক A4 (297 × 210 mm)</button>
</div>
<div class="out"><x-certificate-sheet :certificate="$c" /></div>
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', async () => {
        if (document.fonts) await document.fonts.ready;
        document.body.className = b.dataset.print;
        window.print();
        document.body.className = '';
    }));
</script>
</body>
</html>
