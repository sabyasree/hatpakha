{{-- D362: one piece as an A4 sheet, saved as PDF from the browser (like the issue book, D68). On screen it looks like a sheet of
     paper with clear steps; in print only the sheet. Logo, ISSN, the piece, the writer's card with a QR to their page, the
     piece's own address and QR, a citation line, and on every page a running foot naming the piece with the page number.
     Reworked after a UX review: the poem set as a block, a book measure for prose, print-like closing (rules, not boxes),
     each QR says what it does. Colours from the logo only. --}}
@php
    $N = fn ($n) => \App\Support\Bn::num((string) $n);
    $isPoem = $post->isPoem();
    $kind = $post->section?->name_bn;
    $name = $author?->publicName() ?? 'হাতপাখা';
    // shown as people read it (Bengali letters, not %E0%A6…); the QR codes carry the exact address
    $addr = rawurldecode(preg_replace('~^https?://(www\.)?~', '', rtrim($post->url(), '/')));
    $authorAddr = $author ? rawurldecode(preg_replace('~^https?://(www\.)?~', '', rtrim($author->shortUrl(), '/'))) : null;
    $date = $post->published_at ? \App\Support\Bn::date($post->published_at) : null;
    // a CSS string for the running foot: escape \ and " and drop line breaks
    $css = fn (string $s) => str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', ' ', ''], $s);
    $foot = $css(\Illuminate\Support\Str::limit($post->title, 60).' · '.$name.' · hatpakha.com');   // D522: the address on every sheet, not the first alone
@endphp
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="canonical" href="{{ $post->url() }}">
    <title>{{ $post->title }} · {{ $name }} · হাতপাখা</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        @page { size: A4; margin: 17mm 20mm 20mm 20mm;
            @bottom-left { content: "{{ $foot }}"; font-family: 'Anek Bangla', sans-serif; font-size: 8pt; color: #4D5A63; }
            @bottom-right { content: "পৃষ্ঠা " counter(page, bengali) " / " counter(pages, bengali); font-family: 'Anek Bangla', sans-serif; font-size: 8pt; color: #4D5A63; } }
        @page :first { @bottom-left { content: "হাতপাখা · Online ISSN 2321-3035 · hatpakha.com"; } }
        :root { --red: #CB1B32; --navy: #13212C; --ink2: #4D5A63; --rule: #E8DCCB; --peach: #FBEBD8; --sky: #2DAAE2; --paper: #FFFBF4; }
        * { box-sizing: border-box; }
        html { background: #E8DCCB; color: var(--navy); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; font-family: 'Noto Serif Bengali', serif; }

        /* on screen: a sticky bar with the steps, then the sheet */
        .bar { position: sticky; top: 0; z-index: 2; background: #FFFBF4; border-bottom: 2px solid var(--navy); font-family: 'Anek Bangla', sans-serif; }
        .bar .in { max-width: 210mm; margin: 0 auto; padding: 10px 16px; display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: center; justify-content: space-between; }
        .bar ol { margin: 0; padding-left: 1.2em; font-size: 14px; line-height: 1.45; color: var(--navy); max-width: 52ch; }
        .bar .btns { display: flex; gap: 8px; flex-wrap: wrap; }
        .bar button, .bar a { font: 700 16px 'Anek Bangla', sans-serif; min-height: 46px; padding: 0 20px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; text-decoration: none; }
        .bar button { background: var(--red); color: #fff; border: 0; box-shadow: 3px 3px 0 var(--navy); }
        .bar a { border: 2px solid var(--navy); color: var(--navy); background: #fff; }
        .bar .hint { width: 100%; font-size: 13px; color: var(--ink2); margin: 0; }
        @media (max-width: 600px) { .bar .btns { width: 100%; } .bar button { flex: 1; } }
        .sheet { background: #fff; width: 210mm; max-width: 100%; min-height: 297mm; margin: 20px auto 32px; padding: 17mm 20mm 20mm; box-shadow: 0 1px 0 rgba(19,33,44,.15), 0 10px 30px rgba(19,33,44,.12); }
        @media print { html { background: #fff; } .bar { display: none; } .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; } }
        @media (max-width: 220mm) { .sheet { padding: 10mm 6mm 14mm; margin-top: 12px; } }

        /* the masthead: the logo, the magazine's Bengali name, ISSN; a rule with the fan's colours */
        .mast { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; padding-bottom: 7px; border-bottom: 2.2pt solid var(--navy); }
        .mast img { height: 12mm; width: auto; display: block; }
        .mast .who { text-align: right; font-family: 'Anek Bangla', sans-serif; font-size: 8.5pt; line-height: 1.4; color: var(--ink2); }
        .mast .who .bn { font-family: 'Galada', cursive; color: var(--red); font-size: 15pt; line-height: 1; display: block; }
        .fanrule { height: 3px; background: linear-gradient(90deg, var(--red) 0 12%, #F08D90 12% 18%, #EFC08D 18% 22%, transparent 22%); margin-top: 2px; }

        /* the head of the piece */
        .kicker { margin: 10mm 0 0; font-family: 'Anek Bangla', sans-serif; font-weight: 700; font-size: 9.5pt; color: var(--red); }
        h1 { font-family: 'Anek Bangla', sans-serif; font-weight: 800; font-size: 27pt; line-height: 1.15; margin: 1.5mm 0 3mm; font-stretch: 85%; }
        .byline { font-family: 'Anek Bangla', sans-serif; font-size: 11pt; color: var(--ink2); margin: 0 0 9mm; }
        .byline b { color: var(--navy); }
        .poem .head { text-align: center; }

        /* prose: a book measure (about 140mm), book paragraphs, a serif drop capital */
        .text { font-size: 12pt; line-height: 1.75; }
        .prose .text { max-width: 140mm; margin: 0 auto; text-align: justify; }
        .prose .text p { margin: 0; orphans: 3; widows: 3; }
        .prose .text p + p { text-indent: 1.5em; }
        .prose .text > p:first-of-type::first-letter { font-family: 'Noto Serif Bengali', serif; font-weight: 700; color: var(--red); font-size: 3.1em; float: left; line-height: .85; margin: .05em .1em 0 0; }
        /* a poem: one block in the middle of the page, lines set left (a stanza is one paragraph with line breaks), stanzas kept whole */
        .poem .text { display: table; margin: 0 auto; text-align: left; font-size: 12.5pt; line-height: 1.6; }
        .poem .text p { margin: 0 0 1.2em; break-inside: avoid; }
        .text h2, .text h3 { font-family: 'Anek Bangla', sans-serif; font-size: 13pt; margin: 1.2em 0 .4em; text-indent: 0; break-after: avoid; }
        .text blockquote { margin: 1em 1.5em; color: var(--ink2); }
        .end { text-align: center; font-family: 'Galada', cursive; color: var(--red); font-size: 14pt; margin: 7mm 0 0; }
        .end::before { content: ""; display: block; width: 14mm; height: 3px; margin: 0 auto 3mm; background: linear-gradient(90deg, var(--red) 0 50%, #F08D90 50% 75%, #EFC08D 75%); }

        /* the closing, printed like a magazine page: a hairline rule, two equal columns, no boxes */
        .close { display: grid; grid-template-columns: 1fr 1fr; gap: 8mm; margin-top: 10mm; padding-top: 5mm; border-top: .6pt solid var(--navy); break-inside: avoid; font-family: 'Anek Bangla', sans-serif; }
        .lbl { margin: 0 0 2.5mm; font-size: 8.5pt; font-weight: 700; color: var(--red); }
        .who2 { display: flex; gap: 3.5mm; align-items: flex-start; }
        .face { width: 15mm; height: 15mm; border-radius: 50%; overflow: hidden; background: var(--red); color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 16pt; flex: none; }
        .face img { width: 100%; height: 100%; object-fit: cover; }
        .nm { margin: 0; font-size: 13pt; font-weight: 800; line-height: 1.2; }
        .bio { margin: 1mm 0 0; font-family: 'Noto Serif Bengali', serif; font-size: 9pt; line-height: 1.55; color: var(--ink2); }
        .scan { display: flex; gap: 3mm; align-items: center; margin-top: 4mm; }
        .qr { width: 21mm; height: 21mm; flex: none; }
        .qr svg { width: 100%; height: 100%; display: block; }
        .scan p { margin: 0; font-size: 8.5pt; line-height: 1.45; }
        .scan b { display: block; font-size: 9pt; color: var(--navy); }
        .scan .addr { font-weight: 700; color: var(--navy); word-break: break-all; }
        .rights { max-width: 150mm; margin: 7mm auto 0; font-family: 'Anek Bangla', sans-serif; font-size: 7.5pt; line-height: 1.55; color: var(--ink2); text-align: center; text-wrap: balance; break-inside: avoid; }
        .rights .cite { display: block; margin-bottom: 1.5mm; color: var(--navy); }
        @media (max-width: 160mm) { .close { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="bar">
        <div class="in">
            <ol>
                <li>নিচের লাল বোতাম “PDF হিসেবে রাখুন” টিপুন।</li>
                <li>কম্পিউটার ও অ্যান্ড্রয়েডে: “Save as PDF” বা “PDF হিসেবে সেভ” বেছে নিন। আইফোনে: শেয়ার থেকে “Save to Files”।</li>
                <li>চাইলে কাগজে ছাপুন: একই জায়গা থেকে প্রিন্টার বেছে নিন।</li>
            </ol>
            <div class="btns">
                <button type="button" data-print>PDF হিসেবে রাখুন</button>
                <a href="{{ $post->url() }}">লেখায় ফিরুন</a>
            </div>
            <p class="hint">নিচে ছাপার পাতাটি যেমন দেখাবে।</p>
        </div>
    </div>

    <main class="sheet {{ $isPoem ? 'poem' : 'prose' }}">
        <header class="mast">
            <img src="{{ asset('images/logo-wordmark.png') }}" alt="হাতপাখা (Hatpakha)">
            <div class="who"><span class="bn">হাতপাখা</span>বাংলা সাহিত্যের অনলাইন পত্রিকা<br>Online ISSN 2321-3035 · hatpakha.com</div>
        </header>
        <div class="fanrule" aria-hidden="true"></div>

        <div class="head">
            <p class="kicker">{{ $kind }}@if ($post->issue) · {{ $post->issue->title }}@endif</p>
            <h1>{{ $post->title }}</h1>
            <p class="byline">লিখেছেন <b>{{ $name }}</b>@if ($date) · {{ $date }}@endif</p>
        </div>

        <article class="text" lang="{{ $post->language }}">{!! $body !!}</article>
        <p class="end">সমাপ্ত</p>

        <section class="close">
            <div>
                <p class="lbl">লেখক পরিচিতি</p>
                <div class="who2">
                    <div class="face">@if ($author?->avatar_path)<img src="{{ $author->avatar_path }}" alt="">@else{{ $author?->initial() ?? 'হ' }}@endif</div>
                    <div><p class="nm">{{ $name }}</p>@if ($bio !== '')<p class="bio">{{ $bio }}</p>@endif</div>
                </div>
                @if ($authorAddr)
                    <div class="scan">
                        @if ($authorQr)<div role="img" class="qr" aria-label="লেখকের পাতার QR কোড">{!! $authorQr !!}</div>@endif
                        <p><b>স্ক্যান করে লেখকের সব লেখা</b><span class="addr">{{ $authorAddr }}</span></p>
                    </div>
                @endif
            </div>
            <div>
                <p class="lbl">লেখাটি অনলাইনে</p>
                <p class="bio" style="margin:0">ভালো লাগলে লেখককে জানান, বন্ধুকে পাঠান। অনলাইনে পাঠকের মতামতও পড়তে পারবেন।</p>
                <div class="scan">
                    @if ($pieceQr)<div role="img" class="qr" aria-label="এই লেখার QR কোড">{!! $pieceQr !!}</div>@endif
                    <p><b>স্ক্যান করে লেখাটি অনলাইনে পড়ুন</b><span class="addr">{{ $addr }}</span></p>
                </div>
            </div>
        </section>
        <p class="rights">
            <span class="cite">উদ্ধৃতি: {{ $name }}, “{{ $post->title }}”, হাতপাখা (Online ISSN 2321-3035){{ $date ? ', '.$date : '' }}, {{ $addr }}</span>
            লেখার স্বত্ব লেখকের। ব্যক্তিগত পড়া ও শেয়ারের জন্য; লেখক ও হাতপাখার অনুমতি ছাড়া বাণিজ্যিক ব্যবহার বা অন্য কোথাও ছাপা যাবে না। যোগাযোগ: hatpakha.com/contact-us · PDF তৈরি {{ \App\Support\Bn::date(now()) }}
        </p>
    </main>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.querySelector('[data-print]').addEventListener('click', () => window.print());
    </script>
</body>
</html>
