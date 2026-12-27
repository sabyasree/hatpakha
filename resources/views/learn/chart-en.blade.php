{{-- US readers plan, item 1: the English printables, to print or save as PDF (the deploy job saves them, scripts/learn-pdfs.mjs).
     alphabet-english: page 1 every letter with its Roman reading, page 2 the vowel signs and how each letter sounds; colour or
     black and white (?ink=bw). flashcards: 12 cards a page with dashed cut lines. Paper: ?size=letter|a4. No ads, no layout. --}}
@php
    $C = \App\Support\LearnCourse::class;
    $letter = $size === 'letter';
    $groups = ['vowels' => ['Vowels', 'স্বরবর্ণ'], 'consonants' => ['Consonants', 'ব্যঞ্জনবর্ণ'], 'signs' => ['Small signs', 'চিহ্ন']];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, follow">
    <title>{{ $seo->title }}{{ $chart === 'alphabet-english' && $bw ? ' (black and white)' : '' }} · {{ $letter ? 'US Letter' : 'A4' }} · হাতপাখা</title>
    <link rel="canonical" href="{{ $seo->canonical }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
    @vite(['resources/css/app.css'])
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        @page { size: {{ $letter ? 'letter' : 'A4' }}; margin: {{ $letter ? '0.4in' : '9mm' }}; }
        html, body { background: #fff !important; color: #13212C; }
        .ink { --line: {{ $bw ? '#13212C' : '#E39A6A' }}; --fill: {{ $bw ? '#fff' : '#FBEBD8' }}; --accent: {{ $bw ? '#13212C' : '#CB1B32' }}; --text: #13212C; color: var(--text); }
        .page { width: {{ $letter ? '7.7in' : '192mm' }}; margin: 0 auto; }
        .page + .page { break-before: page; }
        .cell { break-inside: avoid; border: 1px solid var(--line); border-radius: 2mm; padding: 1.2mm 1mm; text-align: center; }
        .cell.v { background: var(--fill); }
        .bl { font-family: 'Anek Bangla', sans-serif; font-weight: 700; line-height: 1.05; }
        .gl { display: grid; gap: 1.6mm; }
        .rom { font-weight: 700; font-size: 4mm; line-height: 1.1; }
        .hd { font-family: 'Anek Bangla', sans-serif; font-weight: 800; font-size: 4.6mm; margin: 2.6mm 0 1.2mm; color: var(--accent); }
        .snd { columns: 2; column-gap: 5mm; font-size: 2.85mm; line-height: 1.25; }
        .snd p { break-inside: avoid; margin: 0 0 .9mm; }
        .sheet { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); grid-template-rows: repeat(4, minmax(0, 1fr)); height: {{ $letter ? '10.1in' : '276mm' }}; }
        .sheet + .sheet { break-before: page; }
        .card { outline: 1px dashed #4D5A63; outline-offset: -0.5px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 2mm; overflow: hidden; position: relative; }
        .card .big { font-family: 'Anek Bangla', sans-serif; font-weight: 800; font-size: 24mm; line-height: 1; color: #CB1B32; }
        .card.sg .big { font-size: 18mm; margin-top: 4mm; }
        .card .pic { font-size: 9mm; line-height: 1.1; min-height: 9mm; margin-top: 1mm; }
        .card .w { font-family: 'Anek Bangla', sans-serif; font-weight: 700; font-size: 7mm; line-height: 1.15; }
        .card .r { font-size: 3.4mm; line-height: 1.2; }
        .card .r b { font-size: 3.8mm; }
        .card .tag { position: absolute; top: 1.5mm; left: 2mm; font-size: 2.6mm; color: #4D5A63; }
        .card .site { position: absolute; bottom: 1.2mm; right: 2mm; font-size: 2.2mm; color: #4D5A63; }
        .t26 { font-size: 2.6mm; } .t28 { font-size: 2.8mm; } .t3 { font-size: 3mm; } .t4 { font-size: 4mm; } .t7 { font-size: 7mm; }
        .l10 { font-size: 10mm; } .l11 { font-size: 13.5mm; } .l12 { font-size: 15mm; } .acc { color: var(--accent); }
        @media print { .no-print { display: none !important; } body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
        @media screen { .page, .sheet { margin-bottom: 8mm; } .sheet { max-width: {{ $letter ? '7.7in' : '192mm' }}; margin-left: auto; margin-right: auto; } }
    </style>
</head>
<body>
    <div class="no-print mx-auto max-w-[194mm] p-4"><div class="rounded-2xl border-2 border-sky-deep bg-sky-tint p-4">
        <button type="button" data-print hidden class="min-h-11 rounded-full bg-red px-5 font-bold text-white">Print / save as PDF</button>
        <a href="{{ $seo->canonical }}" class="ml-3 inline-flex min-h-11 items-center underline">← Back</a>
        <p class="mt-2 text-base">Paper:
            <a href="{{ $C::url('charts/'.$chart.'/print').'?'.http_build_query(array_filter(['size' => 'letter', 'ink' => $bw ? 'bw' : null])) }}" @if ($letter) aria-current="true" class="font-bold" @else class="underline" @endif data-paper="letter">US Letter</a> ·
            <a href="{{ $C::url('charts/'.$chart.'/print').'?'.http_build_query(array_filter(['size' => 'a4', 'ink' => $bw ? 'bw' : null])) }}" @if (! $letter) aria-current="true" class="font-bold" @else class="underline" @endif data-paper="a4">A4</a>
            @if ($chart === 'alphabet-english')
                · <a href="{{ $C::url('charts/'.$chart.'/print').'?'.http_build_query(['size' => $size]) }}" @if (! $bw) aria-current="true" class="font-bold" @else class="underline" @endif>Colour</a> ·
                <a href="{{ $C::url('charts/'.$chart.'/print').'?'.http_build_query(['size' => $size, 'ink' => 'bw']) }}" @if ($bw) aria-current="true" class="font-bold" @else class="underline" @endif>Black and white</a>
            @endif
        </p>
        @if ($chart === 'flashcards')<p class="mt-1 text-base">Print on card stock if you can, then cut along the dashed lines.</p>@endif
    </div></div>

    <main data-print-area class="ink">
    @if ($chart === 'flashcards')
        @foreach (array_chunk($cards, 12) as $sheet)
            <div class="sheet">
                @foreach ($sheet as $c)
                    <div class="card {{ $c['group'] === 'signs' ? 'sg' : '' }}">
                        <span class="tag">{{ ['vowels' => 'vowel', 'consonants' => 'consonant', 'signs' => 'sign'][$c['group']] }}</span>
                        <span class="big" lang="bn">{{ $c['letter'] }}</span>
                        <span class="r"><b>{{ $c['roman'] }}</b></span>
                        @if ($w = $c['word'])
                            <span class="pic" aria-hidden="true">{{ $w[3] ?? '' }}</span>
                            <span class="w" lang="bn">{{ $w[0] }}</span>
                            <span class="r">{{ $w[1] }} · {{ $w[2] }}</span>
                        @endif
                        <span class="site">hatpakha.com</span>
                    </div>
                @endforeach
            </div>
        @endforeach
    @else
        <div class="page">
            <p class="acc text-center t3 font-bold">hatpakha.com · Learn Bengali</p>
            <h1 class="text-center t7 font-extrabold leading-tight">The Bengali alphabet <span class="bl" lang="bn">বর্ণমালা</span></h1>
            <p class="text-center t3">Each letter with its reading in English letters. Consonants carry an "o" sound: ক is said "ko".</p>
            @foreach ($groups as $g => [$en, $bn])
                <h2 class="hd">{{ $en }} <span lang="bn">{{ $bn }}</span></h2>
                <div class="gl" style="grid-template-columns: repeat({{ $g === 'vowels' ? 6 : 7 }}, minmax(0, 1fr))">
                    @foreach ($sounds[$g] as $l => [$roman])
                        <div class="cell {{ $g === 'vowels' ? 'v' : '' }}"><p class="bl {{ $g === 'vowels' ? 'l12 acc' : 'l11' }}" lang="bn">{{ $l }}</p><p class="rom">{{ $roman }}</p></div>
                    @endforeach
                </div>
            @endforeach
            <p class="mt-3 text-center t26">hatpakha.com/janun/learn-bengali/alphabet-chart/ · free to print and share · Online ISSN 2321-3035</p>
        </div>
        <div class="page">
            <h2 class="hd" style="margin-top: 0">Vowel signs (kar) <span lang="bn">কার</span></h2>
            <p class="t3">After a consonant, a vowel is written as a small sign. Here each sign is shown with ক (k).</p>
            <div class="gl mt-1" style="grid-template-columns: repeat(5, minmax(0, 1fr))">
                @foreach ($kar as [$v, $sign, $name, $rname, $ka, $kaRoman, $ex])
                    <div class="cell v"><p class="bl l10" lang="bn">{{ $ka }}</p><p class="rom">{{ $kaRoman }}</p><p class="t26 leading-tight"><span lang="bn">{{ $v }} → {{ $sign }}</span> {{ $rname }}</p><p class="t28 leading-tight"><span lang="bn" class="bl">{{ $ex[0] }}</span> {{ $ex[1] }}, {{ $ex[2] }}</p></div>
                @endforeach
            </div>
            <h2 class="hd">How each letter sounds</h2>
            <p class="mb-1 t28">English comparisons are only approximate. Soft ত দ: tongue on the teeth. Hard ট ড: tongue curled back. ক and খ: the second has a puff of air.</p>
            <div class="snd">
                @foreach ($groups as $g => [$en])
                    @foreach ($sounds[$g] as $l => [$roman, $hint])
                        <p><b class="bl t4" lang="bn">{{ $l }}</b> <b>{{ $roman }}</b>: {{ $hint }}</p>
                    @endforeach
                @endforeach
            </div>
            <p class="mt-2 text-center t26">hatpakha.com/janun/learn-bengali/ · Online ISSN 2321-3035</p>
        </div>
    @endif
    </main>
    @vite(['resources/js/learn.js'])
    @include('learn.partials.print-gate', ['plLang' => 'en', 'plPathAs' => $seo->canonical])
</body>
</html>
