{{-- D380 বাংলা ক্যালেন্ডার PDF: the whole year from the calendar's own data (ToolsController::calendarPdf), so the dates are
     the ones on /janun/bangla-calendar/. Without JavaScript the year still shows and the browser's print works; with it, a
     layout and paper choice and "ছাপুন" print only the sheet (printOnly in tools.js). --}}
@php
    use App\Support\BanglaDate;
    $N = fn ($n) => \App\Support\Bn::num((string) $n);
    $EN = ['জানু', 'ফেব্রু', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টে', 'অক্টো', 'নভে', 'ডিসে'];
    $where = $cal === 'wb' ? 'পশ্চিমবঙ্গ' : 'বাংলাদেশ';
    $chip = 'flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white';
    $field = 'mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base font-bold';
    $missing = collect($months)->filter(fn ($m) => ! $m['grid'])->count();
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <style>
        [data-cal-sheet] table, [data-print-copy] table { border-collapse: collapse; width: 100%; table-layout: fixed; }
        [data-cal-sheet] td, [data-cal-sheet] th, [data-print-copy] td, [data-print-copy] th { border: 1px solid #E8DCCB; vertical-align: top; }
        /* the print copy is built per layout (tools.js): one page per .cal-page, holding one month or six */
        @media print {
            [data-print-copy] { width: 100%; color: #13212C; font-size: 10pt; }
            [data-print-copy] .cal-page { break-after: page; page-break-after: always; }
            [data-print-copy] .cal-page:last-child { break-after: auto; page-break-after: auto; }
            [data-print-copy] .cal-page > h1 { font-size: 13pt; font-weight: 800; margin: 0 0 3mm; }
            [data-print-copy] .cal-month { break-inside: avoid; page-break-inside: avoid; }
            [data-print-copy][data-layout="one"] td { height: 25mm; }
            [data-print-copy][data-layout="one"] .cal-month h2 { font-size: 20pt; }
            [data-print-copy][data-layout="six"] .cal-six { display: grid; grid-template-columns: 1fr 1fr; gap: 5mm 6mm; }
            [data-print-copy][data-layout="six"] .cal-list, [data-print-copy][data-layout="six"] .cal-ev { display: none !important; }
            [data-print-copy][data-layout="six"] td { height: 7.5mm; padding: 0.5mm; }
            [data-print-copy][data-layout="six"] td span:first-child { font-size: 11pt; }
            [data-print-copy][data-layout="six"] td span + span { font-size: 6.5pt; }
            [data-print-copy][data-layout="six"] th { font-size: 8pt; padding: 0.5mm 0; }
            [data-print-copy][data-layout="six"] .cal-month h2 { font-size: 11pt; line-height: 1.2; }
            [data-print-copy][data-layout="six"] .cal-month h2 span { font-size: 8pt; }
            [data-print-copy] td, [data-print-copy] th { border-color: #13212C; border-width: 0.5px; }
            [data-print-copy][data-layout="one"] td span:first-child { font-size: 20pt; }
        }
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
                        <option value="bd" @selected($cal === 'bd')>বাংলাদেশ</option>
                        <option value="wb" @selected($cal === 'wb')>পশ্চিমবঙ্গ</option>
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
            </div>
            <p class="mt-3 text-sm text-ink2" data-msg role="status">ছাপার জানলায় “Save as PDF” বেছে নিলে PDF হয়। {{ $cal === 'bd' ? 'বাংলাদেশের তারিখ সরকারি নিয়মে (২০১৯ থেকে চালু) হিসাব করা।' : 'পশ্চিমবঙ্গের তারিখ প্রকাশিত পঞ্জিকার সঙ্গে মিলিয়ে।' }}</p>
            @if ($missing)
                <p class="mt-2 rounded-xl bg-peach-light p-3">{{ $where }}ের {{ $N($missing) }}টি মাস এখনও প্রকাশিত পঞ্জিকার সঙ্গে মেলানো হয়নি, তাই সেগুলো ফাঁকা রাখা হয়েছে। বাংলাদেশের ক্যালেন্ডার পুরোটা দেখা যায়।</p>
            @endif
        </div>

        <div data-cal-sheet data-layout="one" data-cal-title="বাংলা ক্যালেন্ডার {{ $N($year) }} · {{ $where }}" lang="bn" class="mt-6 grid gap-8 md:grid-cols-2">
            @foreach ($months as ['month' => $m, 'grid' => $g])
                <section class="cal-month min-w-0">
                    <h2 class="font-display text-2xl font-extrabold">{{ BanglaDate::MONTHS[$m - 1] }} {{ $N($year) }}
                        @if ($g)<span class="block text-base font-bold text-ink2">{{ $N($g['days'][0]['g']->day) }} {{ $EN[$g['days'][0]['g']->month - 1] }} – {{ $N(end($g['days'])['g']->day) }} {{ $EN[end($g['days'])['g']->month - 1] }} {{ $N(end($g['days'])['g']->year) }} · {{ $where }}</span>@endif</h2>
                    @if ($g)
                        @php
                            $cells = array_merge(array_fill(0, $g['lead'], null), $g['days']);
                            $cells = array_merge($cells, array_fill(0, (7 - count($cells) % 7) % 7, null));
                            $events = collect($g['days'])->filter(fn ($d) => $d['events']);
                        @endphp
                        <table class="mt-2 bg-white text-center" aria-label="{{ BanglaDate::MONTHS[$m - 1] }} {{ $N($year) }}">
                            <thead><tr>@foreach (['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র', 'শনি'] as $i => $w)<th scope="col" class="py-1 text-sm font-bold {{ $i === 0 ? 'text-red' : '' }}">{{ $w }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach (array_chunk($cells, 7) as $week)
                                    <tr>@foreach ($week as $i => $d)
                                        <td class="h-14 p-1">@if ($d)
                                            <span class="block font-display text-xl font-extrabold leading-none {{ $i === 0 || $d['events'] ? 'text-red' : '' }}">{{ $N($d['n']) }}</span>
                                            <span class="block text-[11px] leading-tight text-ink2">{{ $N($d['g']->day) }} {{ $EN[$d['g']->month - 1] }}</span>
                                            @if ($d['events'])<span class="cal-ev block text-[10px] font-bold leading-tight text-red">{{ $d['events'][0][0] }}</span>@endif
                                        @endif</td>
                                    @endforeach</tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if ($events->isNotEmpty())
                            <ul class="cal-list mt-2 space-y-0.5 text-sm">
                                @foreach ($events as $d)<li><b>{{ $N($d['n']) }} {{ BanglaDate::MONTHS[$m - 1] }}</b> ({{ $N($d['g']->day) }} {{ $EN[$d['g']->month - 1] }}): {{ collect($d['events'])->pluck(0)->join(', ') }}</li>@endforeach
                            </ul>
                        @endif
                    @else
                        <p class="mt-2 rounded-xl border-2 border-rule p-3 text-ink2">এই মাস এখনও প্রকাশিত পঞ্জিকার সঙ্গে মেলানো হয়নি।</p>
                    @endif
                </section>
            @endforeach
        </div>
        <p class="mt-4"><a href="{{ BanglaDate::url($year) }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">প্রতিটি মাসের পাতা, তিথি আর পার্বণের সময়: বঙ্গাব্দ {{ $N($year) }} →</a></p>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
