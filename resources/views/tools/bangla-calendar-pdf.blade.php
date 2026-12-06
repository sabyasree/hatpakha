{{-- D380 বাংলা ক্যালেন্ডার PDF: the whole year from the calendar's own data (ToolsController::calendarPdf), so the dates are
     the ones on /janun/bangla-calendar/. Without JavaScript the year still shows and the browser's print works; with it, a
     layout and paper choice and "ছাপুন" print only the sheet (printOnly in tools.js).
     D388: the printed sheets are designed pages kept in <template data-cal-print="one|six">: a cover, a header band per month
     with an alpana border and the fan, both dates in every cell, the weekly holiday in red (Friday in Bangladesh, Sunday in
     West Bengal), the month's festivals at the foot, and Hatpakha's logo, address and a QR code to the daily calendar on
     every sheet. Presentation only: the dates and festivals are the grids' own. --}}
@php
    use App\Support\BanglaDate;
    $N = fn ($n) => \App\Support\Bn::num((string) $n);
    $EN = ['জানু', 'ফেব্রু', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টে', 'অক্টো', 'নভে', 'ডিসে'];
    $ENF = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    $ENL = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $WD = ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র', 'শনি'];
    $where = $cal === 'wb' ? 'পশ্চিমবঙ্গ' : 'বাংলাদেশ';
    $hol = $cal === 'bd' ? 5 : 0;   // the weekly holiday: Friday in Bangladesh, Sunday in West Bengal
    $chip = 'flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white';
    $field = 'mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base font-bold';
    $missing = collect($months)->filter(fn ($m) => ! $m['grid'])->count();
    $gyBn = $N($year + 593).'–'.$N(substr((string) ($year + 594), 2));

    // the presentation of the grids' own days
    $span = function (array $g) use ($ENF, $N) {
        $a = $g['days'][0]['g'];
        $b = end($g['days'])['g'];

        return $a->year === $b->year ? $ENF[$a->month - 1].' – '.$ENF[$b->month - 1].' '.$N($b->year) : $ENF[$a->month - 1].' '.$N($a->year).' – '.$ENF[$b->month - 1].' '.$N($b->year);
    };
    $cellsOf = function (array $g) {
        $cells = array_merge(array_fill(0, $g['lead'], null), $g['days']);

        return array_chunk(array_merge($cells, array_fill(0, (7 - count($cells) % 7) % 7, null)), 7);
    };
    // the English date in a cell: the month's short name where it changes, the number elsewhere
    $enDay = fn (array $d) => $d['g']->day.($d['n'] === 1 || $d['g']->day === 1 ? ' '.$ENL[$d['g']->month - 1] : '');
    $moon = function (array $d) {
        $t = $d['tithi'] ? \Normalizer::normalize($d['tithi']) : '';

        return $t === '' ? null : (str_starts_with($t, \Normalizer::normalize('পূর্ণিমা')) ? 'full' : (str_starts_with($t, \Normalizer::normalize('অমাবস্যা')) ? 'new' : null));
    };
    $moonSvg = fn (string $kind) => $kind === 'full'
        ? '<svg class="pc-moon" viewBox="0 0 10 10" aria-hidden="true"><circle cx="5" cy="5" r="4" fill="#FFFBF4" stroke="#13212C" stroke-width="1.1"/></svg>'
        : '<svg class="pc-moon" viewBox="0 0 10 10" aria-hidden="true"><circle cx="5" cy="5" r="4" fill="#13212C"/></svg>';

    // ornaments, drawn here (no copied artwork): an alpana border of petals and dots, and an alpana medallion
    $strip = function (int $n = 48) {
        $o = '<svg class="pc-strip" viewBox="0 0 '.($n * 12).' 12" preserveAspectRatio="none" aria-hidden="true">';
        for ($i = 0; $i < $n; $i++) {
            $x = $i * 12 + 6;
            $o .= '<path d="M'.($x - 4.2).' 6 Q'.$x.' 0.6 '.($x + 4.2).' 6 Q'.$x.' 11.4 '.($x - 4.2).' 6Z" fill="'.($i % 2 ? '#F08D90' : '#CB1B32').'"/>'
                .'<circle cx="'.($x + 6).'" cy="6" r="1.2" fill="#E39A6A"/>';
        }

        return $o.'</svg>';
    };
    $medallion = function (string $class = 'pc-medal') {
        $o = '<svg class="'.$class.'" viewBox="0 0 120 120" aria-hidden="true">';
        $o .= '<circle cx="60" cy="60" r="57" fill="none" stroke="#E39A6A" stroke-width="1.2" stroke-dasharray="1.5 3.2"/>';
        for ($k = 0; $k < 24; $k++) {   // outer ring of small petals
            $o .= '<ellipse cx="60" cy="10" rx="3.2" ry="7" fill="'.($k % 2 ? '#F08D90' : '#EFC08D').'" transform="rotate('.($k * 15).' 60 60)"/>';
        }
        for ($k = 0; $k < 12; $k++) {   // the lotus
            $o .= '<path d="M60 22 Q71 38 60 54 Q49 38 60 22Z" fill="'.($k % 2 ? '#CB1B32' : '#B0162B').'" transform="rotate('.($k * 30).' 60 60)"/>';
        }
        for ($k = 0; $k < 12; $k++) {
            $o .= '<circle cx="60" cy="25" r="1.6" fill="#FFFBF4" transform="rotate('.($k * 30 + 15).' 60 60)"/>';
        }

        return $o.'<circle cx="60" cy="60" r="9" fill="#FFFBF4" stroke="#7A1022" stroke-width="1.6"/><circle cx="60" cy="60" r="3.4" fill="#EFC08D"/></svg>';
    };

    // the QR code to the daily calendar (chillerlan/php-qrcode is already here, D73), drawn navy instead of the library's black
    $qrUrl = BanglaDate::url();
    $qr = rescue(fn () => str_replace(['fill="#'.'000"', 'class="qr-svg qrcode"'], ['fill="#13212C"', 'class="pc-qr-svg" aria-hidden="true"'], (string) (new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions([
        'outputInterface' => \chillerlan\QRCode\Output\QRMarkupSVG::class, 'outputBase64' => false, 'svgAddXmlHeader' => false,
        'drawLightModules' => false, 'connectPaths' => true, 'addQuietzone' => true, 'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M,
    ])))->render($qrUrl)), null, false);
    $wordmark = asset('images/logo-wordmark.png');
    $site = 'hatpakha.com';   // the magazine's own address, as printed (the QR code carries the full link)
    // a small neighbouring month for the empty cells of a month's first or last week, as wall calendars have
    $mini = function (?array $x, string $label) use ($N, $cellsOf, $hol) {
        if (! $x || ! $x['grid']) {
            return '';
        }
        $o = '<div class="pc-nb"><p><span>'.$label.'</span> '.e(BanglaDate::MONTHS[$x['month'] - 1]).'</p><div class="pc-nbg">';
        foreach (['র', 'সো', 'ম', 'বু', 'বৃ', 'শু', 'শ'] as $i => $w) {
            $o .= '<i'.($i === $hol ? ' class="pc-hol"' : '').'>'.$w.'</i>';
        }
        foreach ($cellsOf($x['grid']) as $week) {
            foreach ($week as $i => $d) {
                $o .= '<i'.($d && ($i === $hol || $d['events']) ? ' class="pc-hol"' : '').'>'.($d ? $N($d['n']) : '').'</i>';
            }
        }

        return $o.'</div></div>';
    };
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <style>
        /* ---- the year on screen (also what prints without JavaScript) ---- */
        [data-cal-sheet] table { border-collapse: collapse; width: 100%; table-layout: fixed; }
        [data-cal-sheet] td, [data-cal-sheet] th { border: 1px solid #E8DCCB; vertical-align: top; }
        [data-cal-sheet] thead th { background: #13212C; color: #FFFFFF; border-color: #13212C; }
        [data-cal-sheet] thead th.cal-hol { background: #CB1B32; border-color: #CB1B32; }
        [data-cal-sheet] td.cal-hol { background: #FBEBD8; }

        /* ---- the designed print copy (D388): built from <template data-cal-print>, shown only on paper ---- */
        @media screen { [data-print-copy].pc-doc { display: none !important; } }
        .pc-doc { color: #13212C; font-family: 'Anek Bangla', 'Noto Sans Bengali', sans-serif; font-size: 9pt; line-height: 1.3; }
        .pc-doc * { box-sizing: border-box; }
        .pc-page { display: flex; flex-direction: column; height: 274mm; overflow: hidden; break-after: page; page-break-after: always; position: relative; }
        .pc-doc[data-paper="letter"] .pc-page { height: 256mm; }
        .pc-page:last-child { break-after: auto; page-break-after: auto; }
        .pc-hand { font-family: 'Galada', 'Anek Bangla', cursive; font-weight: 400; }
        .pc-strip { display: block; width: 100%; height: 3mm; }

        /* header band of a month */
        .pc-head { position: relative; display: flex; align-items: center; gap: 5mm; padding: 4mm 6mm 3mm; background: #FBEBD8; border-radius: 4mm 4mm 0 0; border-top: 1.2mm solid #CB1B32; }
        .pc-medal { width: 26mm; height: 26mm; flex: none; }
        .pc-title { flex: 1; min-width: 0; }
        .pc-title .pc-month-name { font-size: 50pt; line-height: 1; color: #CB1B32; margin: 1mm 0 0; }
        .pc-title .pc-sub { margin-top: 1.5mm; font-size: 12pt; font-weight: 700; color: #4D5A63; }
        .pc-title .pc-sub b { color: #13212C; }
        .pc-year { text-align: right; flex: none; }
        .pc-year .pc-y { font-size: 36pt; font-weight: 800; line-height: .95; color: #7A1022; letter-spacing: -.5pt; }
        .pc-year .pc-yl { font-size: 10pt; font-weight: 700; color: #4D5A63; }
        .pc-year .pc-where { display: inline-block; margin-top: 1.5mm; padding: .4mm 3mm; border-radius: 9mm; background: #13212C; color: #FFFFFF; font-size: 9pt; font-weight: 700; }
        .pc-head-rule { background: #FBEBD8; padding: 0 6mm 2.5mm; }

        /* the month grid */
        .pc-grid { flex: 1; min-height: 0; display: grid; grid-template-columns: repeat(7, 1fr); grid-auto-rows: 1fr; grid-template-rows: 9mm; margin-top: 3mm; border-left: .3mm solid #E39A6A; border-top: .3mm solid #E39A6A; }
        .pc-grid > div { border-right: .3mm solid #E39A6A; border-bottom: .3mm solid #E39A6A; min-width: 0; min-height: 0; overflow: hidden; }
        .pc-wd { display: flex; align-items: center; justify-content: center; background: #13212C; color: #FFFFFF; font-weight: 700; font-size: 11pt; border-color: #13212C !important; }
        .pc-wd.pc-hol { background: #CB1B32; border-color: #CB1B32 !important; }
        .pc-day { position: relative; padding: 1.5mm 2mm; display: flex; flex-direction: column; }
        .pc-day.pc-hol { background: #FBEBD8; }
        .pc-day .pc-bn { font-size: 27pt; font-weight: 700; line-height: 1; }
        .pc-day.pc-hol .pc-bn, .pc-day.pc-fest .pc-bn { color: #CB1B32; font-weight: 800; }
        .pc-day .pc-en { position: absolute; top: 1.6mm; right: 2mm; font-size: 8.5pt; font-weight: 600; color: #4D5A63; }
        .pc-day .pc-moon { position: absolute; top: 6.2mm; right: 2mm; width: 3.4mm; height: 3.4mm; }
        .pc-day .pc-ev { margin-top: auto; font-size: 8pt; font-weight: 700; line-height: 1.2; color: #7A1022; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .pc-day .pc-ev::before { content: ''; display: inline-block; width: 1.6mm; height: 1.6mm; margin-right: .8mm; border-radius: 50%; background: #CB1B32; vertical-align: .2mm; }
        .pc-blank { background: #FFFBF4; display: flex; align-items: center; justify-content: center; }
        .pc-nb { width: 100%; max-width: 44mm; padding: 1mm 2mm; }
        .pc-nb p { margin: 0 0 .8mm; font-size: 9pt; font-weight: 800; color: #13212C; }
        .pc-nb p span { font-size: 7pt; font-weight: 600; color: #4D5A63; }
        .pc-nbg { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; font-size: 6.6pt; line-height: 1.45; font-style: normal; color: #4D5A63; }
        .pc-nbg i { font-style: normal; }
        .pc-nbg i:nth-child(-n+7) { font-weight: 800; color: #13212C; border-bottom: .2mm solid #E39A6A; }
        .pc-nbg i.pc-hol { color: #CB1B32; font-weight: 700; }
        .pc-none { flex: 1; display: flex; align-items: center; justify-content: center; margin-top: 3mm; border: .4mm dashed #E39A6A; border-radius: 3mm; padding: 10mm; text-align: center; font-size: 13pt; color: #4D5A63; }

        /* festivals and the key at the foot */
        .pc-fests { margin-top: 3mm; display: grid; grid-template-columns: auto 1fr; gap: 0 4mm; align-items: start; }
        .pc-fests h3 { margin: 0; font-size: 10pt; font-weight: 800; color: #CB1B32; white-space: nowrap; }
        .pc-fests ul { margin: 0; padding: 0; list-style: none; columns: 2; column-gap: 6mm; font-size: 8.6pt; }
        .pc-fests li { break-inside: avoid; padding: .3mm 0; border-bottom: .2mm dotted #E39A6A; }
        .pc-fests li b { color: #7A1022; }
        .pc-fests li span { color: #4D5A63; }
        .pc-key { margin-top: 1.5mm; font-size: 7.5pt; color: #4D5A63; display: flex; gap: 4mm; flex-wrap: wrap; align-items: center; }
        .pc-key i { display: inline-block; width: 3mm; height: 3mm; vertical-align: -.5mm; margin-right: 1mm; border-radius: .6mm; background: #FBEBD8; border: .3mm solid #CB1B32; }
        .pc-key .pc-moon { width: 3mm; height: 3mm; vertical-align: -.5mm; margin-right: .8mm; }

        /* Hatpakha on every sheet */
        .pc-foot { margin-top: 3mm; padding-top: 2.5mm; border-top: .5mm solid #CB1B32; display: flex; align-items: center; gap: 4mm; }
        .pc-foot .pc-logo { height: 8.5mm; width: auto; flex: none; }
        .pc-foot .pc-say { flex: 1; min-width: 0; line-height: 1.35; }
        .pc-foot .pc-say b { font-size: 11pt; color: #13212C; }
        .pc-foot .pc-say .pc-url { color: #CB1B32; font-weight: 800; }
        .pc-foot .pc-say small { display: block; font-size: 7.5pt; color: #4D5A63; }
        .pc-qr { flex: none; display: flex; align-items: center; gap: 2mm; font-size: 7pt; line-height: 1.25; color: #4D5A63; text-align: right; }
        .pc-qr .pc-qr-svg { width: 20mm; height: 20mm; display: block; margin: -1.5mm -1.5mm -1.5mm 0; }

        /* the cover */
        .pc-cover { align-items: center; text-align: center; }
        .pc-cover .pc-cover-top { width: 100%; }
        .pc-cover .pc-big-logo { height: 15mm; width: auto; margin: 9mm auto 0; display: block; }
        .pc-cover .pc-tag { margin-top: 2mm; font-size: 10pt; color: #4D5A63; font-weight: 600; }
        .pc-cover .pc-big-medal { width: 62mm; height: 62mm; margin: 9mm auto 0; display: block; }
        .pc-cover .pc-k { margin-top: 5mm; font-size: 30pt; line-height: 1.1; color: #13212C; }
        .pc-cover .pc-yr { font-size: 92pt; font-weight: 800; line-height: .95; color: #CB1B32; letter-spacing: -2pt; }
        .pc-cover .pc-gy { margin-top: 2mm; font-size: 15pt; font-weight: 700; color: #4D5A63; }
        .pc-cover .pc-where { display: inline-block; margin-top: 3mm; padding: 1mm 6mm; border-radius: 9mm; background: #13212C; color: #FFFFFF; font-size: 13pt; font-weight: 700; }
        .pc-index { width: 100%; margin-top: auto; display: grid; grid-template-columns: repeat(4, 1fr); gap: 2mm; text-align: left; }
        .pc-index div { padding: 2mm 3mm; border-radius: 2mm; background: #FBEBD8; border-left: 1mm solid #CB1B32; }
        .pc-index b { display: block; font-size: 12pt; color: #13212C; }
        .pc-index span { font-size: 7.8pt; color: #4D5A63; }
        .pc-cover .pc-foot { width: 100%; text-align: left; }

        /* six months to a sheet */
        .pc-shead { display: flex; align-items: center; gap: 4mm; padding: 2.5mm 5mm 2mm; background: #FBEBD8; border-top: 1.2mm solid #CB1B32; border-radius: 3mm 3mm 0 0; }
        .pc-shead .pc-medal { width: 13mm; height: 13mm; }
        .pc-shead h2 { flex: 1; margin: 0; font-size: 20pt; font-weight: 800; line-height: 1.05; }
        .pc-shead h2 small { display: block; font-size: 9.5pt; font-weight: 700; color: #4D5A63; }
        .pc-shead .pc-range { font-size: 22pt; color: #CB1B32; line-height: 1; }
        .pc-six { flex: 1; min-height: 0; display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: repeat(3, 1fr); gap: 4mm 7mm; margin-top: 3.5mm; }
        .pc-mini { display: flex; flex-direction: column; min-height: 0; }
        .pc-mini h3 { margin: 0 0 1mm; display: flex; align-items: baseline; justify-content: space-between; gap: 2mm; border-bottom: .5mm solid #CB1B32; padding-bottom: .5mm; }
        .pc-mini h3 b { font-size: 16pt; color: #CB1B32; line-height: 1.1; }
        .pc-mini h3 span { font-size: 8pt; font-weight: 700; color: #4D5A63; }
        .pc-mgrid { flex: 1; min-height: 0; display: grid; grid-template-columns: repeat(7, 1fr); grid-template-rows: 5mm; grid-auto-rows: 1fr; }
        .pc-mgrid > div { min-width: 0; min-height: 0; overflow: hidden; text-align: center; border-bottom: .2mm solid #E8DCCB; }
        .pc-mgrid .pc-wd { font-size: 7.5pt; border: 0 !important; }
        .pc-mgrid .pc-day { padding: .4mm 0 0; display: block; }
        .pc-mgrid .pc-day .pc-bn { display: block; font-size: 12.5pt; line-height: 1.1; }
        .pc-mgrid .pc-day .pc-en { position: static; display: block; font-size: 6pt; line-height: 1.1; font-weight: 600; }
        .pc-mgrid .pc-day .pc-moon { top: .5mm; right: .6mm; width: 2.2mm; height: 2.2mm; }
        .pc-mgrid .pc-day.pc-fest .pc-bn { text-decoration: underline; text-decoration-color: #CB1B32; text-decoration-thickness: .35mm; text-underline-offset: .6mm; }
        .pc-mgrid .pc-blank { background: transparent; }
        .pc-mini .pc-none { margin-top: 1mm; padding: 3mm; font-size: 9pt; }
        .pc-sfests { margin-top: 3mm; display: grid; grid-template-columns: 1fr 1fr; gap: .6mm 7mm; font-size: 8pt; line-height: 1.3; }
        .pc-sfests p { margin: 0; }
        .pc-sfests b { color: #CB1B32; }
    </style>
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="calendar-pdf">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['h1' => 'বাংলা ক্যালেন্ডার '.$N($year).' PDF', 'lead' => 'বৈশাখ থেকে চৈত্র, পুরো বছরের বাংলা ক্যালেন্ডার: প্রতিটি বাংলা তারিখের পাশে ইংরেজি তারিখ, পুজো-পার্বণ। ছেপে নিন বা PDF রাখুন।', 'leadEn' => 'Bengali calendar '.$year.' ('.$gy.'), printable or as PDF.'])

        <div class="mt-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6">
            <form method="get" action="{{ \App\Support\Tools::url('bangla-calendar-pdf') }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div><label for="cal-year" class="text-sm font-extrabold text-ink2">বঙ্গাব্দ</label>
                    <select id="cal-year" name="sal" class="{{ $field }}">
                        @foreach ($years as $y)<option value="{{ $y }}" @selected($y === $year)>{{ $N($y) }} ({{ ($y + 593).'-'.substr((string) ($y + 594), 2) }})</option>@endforeach
                    </select></div>
                <div><label for="cal-where" class="text-sm font-extrabold text-ink2">কোন ক্যালেন্ডার</label>
                    <select id="cal-where" name="cal" class="{{ $field }}">
                        <option value="wb" @selected($cal === 'wb')>পশ্চিমবঙ্গ</option>
                        <option value="bd" @selected($cal === 'bd')>বাংলাদেশ</option>
                    </select></div>
                <button class="flex min-h-12 items-center justify-center rounded-full border-2 border-navy px-6 font-extrabold hover:bg-paper">দেখুন</button>
            </form>
            <div class="mt-4 flex flex-wrap items-center gap-2" data-cal-tools hidden>
                <span class="w-full text-sm font-extrabold text-ink2">ছাপার ধরন</span>
                <button type="button" data-cal-layout="one" aria-pressed="true" class="{{ $chip }}">প্রতি পাতায় এক মাস</button>
                <button type="button" data-cal-layout="six" aria-pressed="false" class="{{ $chip }}">এক পাতায় ছয় মাস</button>
                <button type="button" data-cal-paper="a4" aria-pressed="true" class="{{ $chip }}">A4</button>
                <button type="button" data-cal-paper="letter" aria-pressed="false" class="{{ $chip }}" lang="en">US Letter</button>
                <button type="button" data-cal-go class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">ছাপুন বা PDF রাখুন</button>
                <span class="w-full text-sm text-ink2">এক মাস করে ছাপলে আগে একটি মলাট-পাতা থাকে (মোট ১৩ পাতা); ছয় মাস করে ছাপলে ২ পাতা। রঙিন ছাপা সবচেয়ে সুন্দর, সাদা-কালোতেও পড়া যায়।</span>
            </div>
            <p class="mt-3 text-sm text-ink2" data-msg role="status" @if ($missing === count($months)) hidden @endif>ছাপার জানলায় “Save as PDF” বেছে নিলে PDF হয়। {{ $cal === 'bd' ? 'বাংলাদেশের তারিখ সরকারি নিয়মে (২০১৯ থেকে চালু) হিসাব করা।' : 'পশ্চিমবঙ্গের তারিখ প্রকাশিত পঞ্জিকার সঙ্গে মিলিয়ে।' }}</p>
            {{-- UX review: a calendar with no checked month would print 13 empty pages; say so, and offer the one that is ready --}}
            @if ($missing === count($months))
                <p class="mt-2 rounded-xl bg-peach-light p-3" data-cal-none>{{ $where }}ের {{ $N($year) }} সনের মাসগুলো এখনও প্রকাশিত পঞ্জিকার সঙ্গে মেলানো হয়নি, তাই এই ক্যালেন্ডার এখন ছাপার মতো তৈরি নয়।
                    <a href="{{ \App\Support\Tools::url('bangla-calendar-pdf') }}?sal={{ $year }}&amp;cal=bd" class="font-bold text-sky-night underline">বাংলাদেশের ক্যালেন্ডার {{ $N($year) }} পুরোটা দেখুন →</a></p>
            @elseif ($missing)
                <p class="mt-2 rounded-xl bg-peach-light p-3">{{ $where }}ের {{ $N($missing) }}টি মাস এখনও প্রকাশিত পঞ্জিকার সঙ্গে মেলানো হয়নি, তাই সেগুলো ফাঁকা রাখা হয়েছে।
                    <a href="{{ \App\Support\Tools::url('bangla-calendar-pdf') }}?sal={{ $year }}&amp;cal=bd" class="font-bold text-sky-night underline">বাংলাদেশের ক্যালেন্ডার পুরোটা দেখুন →</a></p>
            @endif
        </div>

        <div data-cal-sheet data-layout="one" data-cal-title="বাংলা ক্যালেন্ডার {{ $N($year) }} · {{ $where }}" lang="bn" class="mt-6 grid gap-6 md:grid-cols-2">
            @foreach ($months as ['month' => $m, 'grid' => $g])
                <section class="cal-month min-w-0 overflow-hidden rounded-2xl border-2 border-rule bg-white">
                    <h2 class="flex items-end justify-between gap-3 border-t-4 border-red bg-peach-light px-4 pb-2 pt-3">
                        <span class="font-hand text-4xl leading-none text-red">{{ BanglaDate::MONTHS[$m - 1] }}</span>
                        <span class="text-right font-display text-sm font-bold leading-tight text-ink2"><span class="block text-xl font-extrabold text-red-dark">{{ $N($year) }}</span>@if ($g){{ $span($g) }}@endif</span>
                    </h2>
                    @if ($g)
                        @php $events = collect($g['days'])->filter(fn ($d) => $d['events']); @endphp
                        <table class="bg-white text-center" aria-label="{{ BanglaDate::MONTHS[$m - 1] }} {{ $N($year) }}">
                            <thead><tr>@foreach ($WD as $i => $w)<th scope="col" class="py-1 text-sm font-bold {{ $i === $hol ? 'cal-hol' : '' }}">{{ $w }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach ($cellsOf($g) as $week)
                                    <tr>@foreach ($week as $i => $d)
                                        <td class="h-16 p-1 {{ $d && $i === $hol ? 'cal-hol' : '' }}">@if ($d)
                                            <span class="block font-display text-2xl font-extrabold leading-none {{ $i === $hol || $d['events'] ? 'text-red' : '' }}">{{ $N($d['n']) }}</span>
                                            <span class="block text-[11px] leading-tight text-ink2">{{ $N($d['g']->day) }} {{ $EN[$d['g']->month - 1] }}</span>
                                            @if ($d['events'])<span class="cal-ev block text-[10px] font-bold leading-tight text-red-dark">{{ $d['events'][0][0] }}</span>@endif
                                        @endif</td>
                                    @endforeach</tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if ($events->isNotEmpty())
                            <ul class="cal-list space-y-0.5 border-t-2 border-rule px-3 py-2 text-sm">
                                @foreach ($events as $d)<li><b class="text-red-dark">{{ $N($d['n']) }} {{ BanglaDate::MONTHS[$m - 1] }}</b> ({{ $N($d['g']->day) }} {{ $EN[$d['g']->month - 1] }}): {{ collect($d['events'])->pluck(0)->join(', ') }}</li>@endforeach
                            </ul>
                        @endif
                    @else
                        <p class="m-3 rounded-xl border-2 border-dashed border-rule p-3 text-ink2">এই মাস এখনও প্রকাশিত পঞ্জিকার সঙ্গে মেলানো হয়নি।</p>
                    @endif
                </section>
            @endforeach
        </div>
        <div class="mt-6 flex flex-wrap items-center gap-4 rounded-2xl bg-peach-light p-4">
            <img src="{{ $wordmark }}" alt="Hatpakha" width="367" height="90" class="h-8 w-auto">
            <p class="min-w-0 flex-1 text-sm text-ink2">ছাপা প্রতিটি পাতার নিচে হাতপাখার নাম, ঠিকানা আর একটি QR কোড থাকে: ফোনে স্ক্যান করলেই আজকের বাংলা তারিখ, তিথি আর পার্বণ।</p>
        </div>
        <p class="mt-4"><a href="{{ BanglaDate::url($year) }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">প্রতিটি মাসের পাতা, তিথি আর পার্বণের সময়: বঙ্গাব্দ {{ $N($year) }} →</a></p>

        {{-- ---------- D388: the printed sheets ---------- --}}
        @php
            $foot = '<footer class="pc-foot"><img class="pc-logo" src="'.e($wordmark).'" alt="Hatpakha" width="367" height="90">'
                .'<div class="pc-say"><b>প্রতিদিনের বাংলা তারিখ, তিথি ও পার্বণ: <span class="pc-url" lang="en">'.e($site).'</span></b>'
                .'<small>হাতপাখা · বাংলা সাহিত্যের ওয়েব পত্রিকা, ২০১২ থেকে · গল্প, কবিতা, প্রবন্ধ আর বাংলা টুলস</small></div>'
                .($qr ? '<div class="pc-qr"><span>ফোনে স্ক্যান করুন:<br>আজকের বাংলা তারিখ</span>'.$qr.'</div>' : '').'</footer>';
            $key = function (bool $moons) use ($hol, $moonSvg) {
                return '<div class="pc-key"><span><i></i>লাল তারিখ: '.($hol === 5 ? 'শুক্রবার (সাপ্তাহিক ছুটি)' : 'রবিবার').' ও পার্বণের দিন</span>'
                    .($moons ? '<span>'.$moonSvg('full').'পূর্ণিমা</span><span>'.$moonSvg('new').'অমাবস্যা</span><span>(তিথি ভারতের সময়ে)</span>' : '').'</div>';
            };
        @endphp
        <template data-cal-print="one">
            <div class="pc-doc" data-layout="one" lang="bn">
                {{-- the cover --}}
                <section class="pc-page pc-cover">
                    <div class="pc-cover-top">{!! $strip(60) !!}</div>
                    <img class="pc-big-logo" src="{{ $wordmark }}" alt="Hatpakha" width="367" height="90">
                    <p class="pc-tag">বাংলা সাহিত্যের ওয়েব পত্রিকা · {{ $site }}</p>
                    {!! $medallion('pc-big-medal') !!}
                    <p class="pc-k pc-hand">বাংলা ক্যালেন্ডার</p>
                    <p class="pc-yr">{{ $N($year) }}</p>
                    <p class="pc-gy">বঙ্গাব্দ · {{ $gyBn }} খ্রিস্টাব্দ</p>
                    <p><span class="pc-where">{{ $where }}</span></p>
                    <div class="pc-index">
                        @foreach ($months as ['month' => $m, 'grid' => $g])
                            <div><b>{{ BanglaDate::MONTHS[$m - 1] }}</b><span>@if ($g){{ $N($g['days'][0]['g']->day) }} {{ $EN[$g['days'][0]['g']->month - 1] }} থেকে · {{ $N(count($g['days'])) }} দিন @else এখনও মেলানো হয়নি @endif</span></div>
                        @endforeach
                    </div>
                    {!! $foot !!}
                </section>
                @foreach ($months as ['month' => $m, 'grid' => $g])
                    @php $moons = $g ? collect($g['days'])->contains(fn ($d) => $moon($d)) : false; @endphp
                    <section class="pc-page">
                        <header>
                            <div class="pc-head">
                                {!! $medallion() !!}
                                <div class="pc-title">
                                    <h2 class="pc-month-name pc-hand">{{ BanglaDate::MONTHS[$m - 1] }}</h2>
                                    <p class="pc-sub">{{ BanglaDate::SEASONS[$m - 1] }} ঋতু @if ($g)· <b>{{ $span($g) }}</b> · {{ $N(count($g['days'])) }} দিন @endif</p>
                                </div>
                                <div class="pc-year"><div class="pc-y">{{ $N($year) }}</div><div class="pc-yl">বঙ্গাব্দ</div><span class="pc-where">{{ $where }}</span></div>
                            </div>
                            <div class="pc-head-rule">{!! $strip() !!}</div>
                        </header>
                        @if ($g)
                            @php $events = collect($g['days'])->filter(fn ($d) => $d['events']); @endphp
                            <div class="pc-grid">
                                @foreach (BanglaDate::WEEKDAYS as $i => $w)<div class="pc-wd {{ $i === $hol ? 'pc-hol' : '' }}">{{ $w }}</div>@endforeach
                                @php
                                    $weeks = $cellsOf($g);
                                    $lead = $g['lead'];
                                    $trail = 7 - count(array_filter(end($weeks)));
                                    $prev = $loop->index > 0 ? $months[$loop->index - 1] : null;
                                    $next = $months[$loop->index + 1] ?? null;
                                @endphp
                                @foreach ($weeks as $w => $week)
                                    @foreach ($week as $i => $d)
                                        @if (! $d && $w === 0 && $i === 0 && $lead >= 2 && $prev && $prev['grid'])
                                            <div class="pc-blank" style="grid-column: span {{ $lead }}">{!! $mini($prev, 'আগের মাস') !!}</div>
                                        @elseif (! $d && $w === 0 && $lead >= 2 && $prev && $prev['grid'])
                                        @elseif (! $d && $w === count($weeks) - 1 && $trail >= 2 && $next && $next['grid'] && $i === 7 - $trail)
                                            <div class="pc-blank" style="grid-column: span {{ $trail }}">{!! $mini($next, 'পরের মাস') !!}</div>
                                        @elseif (! $d && $w === count($weeks) - 1 && $trail >= 2 && $next && $next['grid'])
                                        @elseif ($d)
                                            <div class="pc-day {{ $i === $hol ? 'pc-hol' : '' }} {{ $d['events'] ? 'pc-fest' : '' }}">
                                                <span class="pc-bn">{{ $N($d['n']) }}</span><span class="pc-en" lang="en">{{ $enDay($d) }}</span>
                                                @if ($moon($d)){!! $moonSvg($moon($d)) !!}@endif
                                                @if ($d['events'])<span class="pc-ev">{{ collect($d['events'])->pluck(0)->join(', ') }}</span>@endif
                                            </div>
                                        @else
                                            <div class="pc-blank"></div>
                                        @endif
                                    @endforeach
                                @endforeach
                            </div>
                            @if ($events->isNotEmpty())
                                <div class="pc-fests"><h3>এ মাসের পার্বণ</h3>
                                    <ul>@foreach ($events as $d)<li><b>{{ $N($d['n']) }} {{ BanglaDate::MONTHS[$m - 1] }}</b> <span>({{ $N($d['g']->day) }} {{ $EN[$d['g']->month - 1] }}, {{ $WD[$d['g']->dayOfWeek] }})</span> {{ collect($d['events'])->pluck(0)->join(', ') }}</li>@endforeach</ul>
                                </div>
                            @endif
                            {!! $key($moons) !!}
                        @else
                            <p class="pc-none">{{ $where }}ের এই মাস এখনও প্রকাশিত পঞ্জিকার সঙ্গে মেলানো হয়নি।<br>মেলানো হলে এই পাতায় তারিখ আসবে: {{ $site }}</p>
                        @endif
                        {!! $foot !!}
                    </section>
                @endforeach
            </div>
        </template>
        <template data-cal-print="six">
            <div class="pc-doc" data-layout="six" lang="bn">
                @foreach (array_chunk($months, 6) as $half)
                    @php $anyMoon = collect($half)->contains(fn ($x) => $x['grid'] && collect($x['grid']['days'])->contains(fn ($d) => $moon($d))); @endphp
                    <section class="pc-page">
                        <header class="pc-shead">
                            {!! $medallion() !!}
                            <h2>বাংলা ক্যালেন্ডার {{ $N($year) }}<small>বঙ্গাব্দ · {{ $gyBn }} খ্রিস্টাব্দ · {{ $where }}</small></h2>
                            <span class="pc-range pc-hand">{{ BanglaDate::MONTHS[$half[0]['month'] - 1] }} – {{ BanglaDate::MONTHS[end($half)['month'] - 1] }}</span>
                        </header>
                        <div class="pc-head-rule">{!! $strip() !!}</div>
                        <div class="pc-six">
                            @foreach ($half as ['month' => $m, 'grid' => $g])
                                <div class="pc-mini">
                                    <h3><b class="pc-hand">{{ BanglaDate::MONTHS[$m - 1] }}</b>@if ($g)<span>{{ $span($g) }}</span>@endif</h3>
                                    @if ($g)
                                        <div class="pc-mgrid">
                                            @foreach ($WD as $i => $w)<div class="pc-wd {{ $i === $hol ? 'pc-hol' : '' }}">{{ $w }}</div>@endforeach
                                            @foreach ($cellsOf($g) as $week)
                                                @foreach ($week as $i => $d)
                                                    @if ($d)
                                                        <div class="pc-day {{ $i === $hol ? 'pc-hol' : '' }} {{ $d['events'] ? 'pc-fest' : '' }}"><span class="pc-bn">{{ $N($d['n']) }}</span><span class="pc-en" lang="en">{{ $enDay($d) }}</span>@if ($moon($d)){!! $moonSvg($moon($d)) !!}@endif</div>
                                                    @else
                                                        <div class="pc-blank"></div>
                                                    @endif
                                                @endforeach
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="pc-none">এখনও প্রকাশিত পঞ্জিকার সঙ্গে মেলানো হয়নি</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="pc-sfests">
                            @foreach ($half as ['month' => $m, 'grid' => $g])
                                @php $events = $g ? collect($g['days'])->filter(fn ($d) => $d['events']) : collect(); @endphp
                                @if ($events->isNotEmpty())
                                    <p><b>{{ BanglaDate::MONTHS[$m - 1] }}:</b> @foreach ($events as $d){{ $N($d['n']) }} ({{ $N($d['g']->day) }} {{ $EN[$d['g']->month - 1] }}) {{ collect($d['events'])->pluck(0)->join(', ') }}@if (! $loop->last) · @endif @endforeach</p>
                                @endif
                            @endforeach
                        </div>
                        {!! $key($anyMoon) !!}
                        {!! $foot !!}
                    </section>
                @endforeach
            </div>
        </template>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
