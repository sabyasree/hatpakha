{{-- ভিজিটিং কার্ড (D337): ten cards (85 × 55 mm) on an A4 sheet; page 1 the fronts, page 2 the backs with the columns
     swapped, so a two-sided print lines up. Front: the writer's own line (when they chose one), name, short address,
     a blind fan. Back: the QR code to the writer page in a postage-stamp frame. Real data only; noindex. --}}
@php
    $short = preg_replace('~^https?://~', '', $author->shortUrl());
    $name = $author->publicName();
@endphp
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo :seo="$seo" />
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        @page { size: A4; margin: 11mm 15mm; }
        html { background: #FFFBF4; color: #13212C; }
        body { margin: 0; font-family: 'Anek Bangla', 'Noto Sans Bengali', sans-serif; }
        .help { max-width: 640px; margin: 0 auto; padding: 18px 16px 8px; font-size: 17px; line-height: 1.6; }
        .help h1 { font-size: 26px; margin: 0 0 6px; }
        .help button, .help a { display: inline-flex; align-items: center; min-height: 48px; padding: 0 22px; margin: 8px 8px 0 0; border: 2px solid #13212C; background: #fff; font: inherit; font-weight: 800; color: #13212C; text-decoration: none; cursor: pointer; }
        .help button { background: #CB1B32; color: #fff; border-color: #CB1B32; }
        .sheet { width: 180mm; margin: 6mm auto; display: grid; grid-template-columns: 85mm 85mm; gap: 0 10mm; }
        .page2 { break-before: page; }
        .card { width: 85mm; height: 55mm; box-sizing: border-box; position: relative; overflow: hidden; outline: .2mm dashed #E8DCCB; background: #FFFBF4; }
        .front { padding: 5mm 6mm; }
        .front .q { font-family: 'Galada', cursive; color: #CB1B32; font-size: 12pt; line-height: 1.3; max-width: 64mm; max-height: 17mm; overflow: hidden; }
        .front .n { margin-top: 2.5mm; font-size: 16pt; font-weight: 800; line-height: 1.1; text-shadow: 0 .3pt 0 rgba(255,255,255,.8), 0 -.3pt 0 rgba(19,33,44,.18); }
        .front .e { font-size: 8.5pt; color: #4D5A63; }
        .front .a { position: absolute; left: 6mm; bottom: 4mm; font-size: 9pt; font-weight: 800; }
        .front .fan { position: absolute; right: 4mm; bottom: 3mm; width: 22mm; }
        .back { display: flex; align-items: center; gap: 4mm; padding: 4mm 6mm; }
        .stamp { flex: none; width: 31mm; padding: 2.2mm; background: #fff; border: .35mm solid #13212C; outline: .35mm dashed #13212C; outline-offset: .9mm; text-align: center; }
        .stamp svg { display: block; width: 100%; height: auto; }
        .stamp p { margin: 1mm 0 0; font-size: 7pt; font-weight: 800; color: #CB1B32; }
        .back .t { font-size: 9.5pt; line-height: 1.45; }
        .back .t b { display: block; font-family: 'Galada', cursive; font-weight: 400; font-size: 17pt; color: #CB1B32; line-height: 1.1; }
        @media print { .help { display: none; } .sheet { margin: 0 auto; } }
    </style>
</head>
<body>
    <div class="help">
        <h1>ভিজিটিং কার্ড</h1>
        <p>এক পাতায় দশটা কার্ড; প্রথম পাতায় সামনের দিক, দ্বিতীয় পাতায় পেছন। A4, পুরু কাগজ, ১০০% মাপে ছাপুন; দু-পিঠে ছাপলে কার্ড মিলে যাবে। হালকা দাগ ধরে কাটুন।</p>
        @if ($line === '')<p>আপনার নিজের লাইন বাছলে কার্ডের ওপরে সেটা থাকবে: প্রোফাইলে “লেখকের ঘর সাজান”।</p>@endif
        <button type="button" data-print>ছাপুন বা PDF</button>
        <a href="{{ $author->url() }}">ঘরে ফিরুন</a>
    </div>
    <div class="sheet">
        @for ($i = 0; $i < 10; $i++)
            <div class="card front">
                @if ($line !== '')<p class="q" style="margin:0">“{{ $line }}”</p>@endif
                <p class="n" style="margin-bottom:0">{{ $name }}</p>
                <p class="e" style="margin:0">@if ($latin)<span lang="en">{{ $latin }}</span> · @endif হাতপাখার লেখক</p>
                <p class="a" style="margin:0" lang="en">{{ $short }}</p>
                <svg class="fan" viewBox="0 0 200 100" aria-hidden="true"><g fill="none" stroke="#E39A6A" stroke-width="2.5"><path d="M100 100L2 100A98 98 0 0 1 198 100Z"/><path d="M100 100L9 63M100 100L31 31M100 100L63 9M100 100L100 2M100 100L137 9M100 100L169 31M100 100L191 63"/></g></svg>
            </div>
        @endfor
    </div>
    <div class="sheet page2">
        @for ($i = 0; $i < 10; $i++)
            <div class="card back">
                <div class="stamp">{!! $qr !!}<p>ডাকটিকিট · হাতপাখা</p></div>
                <div class="t"><b>হাতপাখা</b>আমার সব লেখা এক ঘরে।<br>ফোনের ক্যামেরা ধরুন।<br><span lang="en" style="font-size:8pt">{{ $short }}</span></div>
            </div>
        @endfor
    </div>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.querySelector('[data-print]')?.addEventListener('click', function () { window.print(); });
    </script>
</body>
</html>
