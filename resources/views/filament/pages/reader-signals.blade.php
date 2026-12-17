{{-- D438: what readers tell us without a form. Numbers are totals; nothing here names a reader. Logo palette only. --}}
@php
    use App\Support\Bn;
    use App\Support\ReaderSignals as S;
    $n = fn ($v) => Bn::num((string) $v);
    $pct = fn ($a, $b) => $b > 0 ? (int) round(100 * $a / $b) : 0;
    $when = fn ($t) => Bn::num(\Illuminate\Support\Carbon::parse($t)->timezone('Asia/Kolkata')->format('j/n'));
    $bar = function (array $counts, array $labels) use ($n, $pct) {
        $total = array_sum($counts);
        $rows = [];
        foreach ($labels as $key => $label) {
            $rows[] = [__($label), (int) ($counts[$key] ?? 0), $pct((int) ($counts[$key] ?? 0), $total)];
        }

        return [$total, $rows];
    };
    [$gateTotal, $gateRows] = $bar($r['gate']['answers'], S::GATE);
    [$writerTotal, $writerRows] = $bar($r['writer']['answers'], S::WRITER);
    $d = $r['depth'];
@endphp
<x-filament-panels::page>
    <style>
        .hp-s-bar { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .hp-s-tab { min-height: 2.6rem; padding: 0 1rem; border-radius: 999px; border: 2px solid #13212C; font-weight: 700; background: transparent; cursor: pointer; }
        .hp-s-tab[aria-pressed="true"] { background: #13212C; color: #FFFBF4; }
        .dark .hp-s-tab { border-color: #EFC08D; } .dark .hp-s-tab[aria-pressed="true"] { background: #EFC08D; color: #13212C; }
        .hp-s-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(21rem, 1fr)); }
        .hp-s-card { border: 1px solid rgba(127,127,127,.25); border-radius: 1rem; padding: 1rem 1.1rem; }
        .hp-s-card h3 { font-size: 1.15rem; font-weight: 800; }
        .hp-s-big { font-size: 2rem; font-weight: 800; line-height: 1.1; margin-top: .4rem; font-variant-numeric: tabular-nums; }
        .hp-s-muted { font-size: .85rem; opacity: .75; }
        .hp-s-row { display: grid; grid-template-columns: minmax(0, 1fr) 3.2rem; gap: .2rem .6rem; align-items: center; margin-top: .55rem; }
        .hp-s-row span.t { font-weight: 700; } .hp-s-row span.v { text-align: right; font-variant-numeric: tabular-nums; font-weight: 800; }
        .hp-s-track { grid-column: 1 / -1; height: .5rem; border-radius: 999px; background: rgba(127,127,127,.2); overflow: hidden; }
        .hp-s-track i { display: block; height: 100%; background: #13212C; } .dark .hp-s-track i { background: #EFC08D; }
        .hp-s-notes { margin-top: .8rem; display: grid; gap: .4rem; max-height: 16rem; overflow: auto; }
        .hp-s-notes p { padding: .4rem .6rem; border-left: 4px solid #CB1B32; background: rgba(203,27,50,.06); font-size: .92rem; overflow-wrap: anywhere; }
        .hp-s-table { width: 100%; border-collapse: collapse; margin-top: .6rem; font-size: .92rem; }
        .hp-s-table th, .hp-s-table td { padding: .35rem .4rem; border-bottom: 1px solid rgba(127,127,127,.2); text-align: right; font-variant-numeric: tabular-nums; }
        .hp-s-table th:first-child, .hp-s-table td:first-child { text-align: left; overflow-wrap: anywhere; }
        .hp-s-why { margin-top: .5rem; padding: .35rem .6rem; border-left: 4px solid #CB1B32; background: rgba(203,27,50,.07); font-weight: 700; font-size: .9rem; }
        .hp-s-scroll { overflow-x: auto; }
    </style>

    <div class="hp-s-bar" role="group" aria-label="{{ __('সময়') }}">
        @foreach ([7 => __('৭ দিন'), 30 => __('৩০ দিন'), 90 => __('৯০ দিন')] as $days => $label)
            <button type="button" class="hp-s-tab" wire:click="show({{ $days }})" aria-pressed="{{ $r['days'] === $days ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
        <span class="hp-s-muted">{{ __('সব সংখ্যা মোট হিসাব; কোন পাঠক, তা কোথাও রাখা হয় না।') }}</span>
    </div>

    <div class="hp-s-grid">
        {{-- 1. The sign-in box --}}
        <section class="hp-s-card">
            <h3>{{ __('ধারাবাহিকের সাইন ইন বাক্স') }}</h3>
            <div class="hp-s-big">{{ $n($pct($r['gate']['click'], $r['gate']['shown'])) }}%</div>
            <p class="hp-s-muted">{{ __('বাক্স দেখে সাইন ইন করতে চেয়েছেন') }}: {{ $n($r['gate']['click']) }} / {{ $n($r['gate']['shown']) }}</p>
            @if ($gateTotal)
                <p style="margin-top:.8rem;font-weight:800">{{ __('সাইন ইন না করার কারণ') }} ({{ $n($gateTotal) }})</p>
                @foreach ($gateRows as [$label, $count, $share])
                    <div class="hp-s-row"><span class="t">{{ $label }}</span><span class="v">{{ $n($count) }}</span><span class="hp-s-track"><i style="width:{{ $share }}%"></i></span></div>
                @endforeach
            @else
                <p class="hp-s-muted" style="margin-top:.8rem">{{ __('এখনও কেউ কারণ জানাননি।') }}</p>
            @endif
            @if ($r['gate']['notes'])
                <div class="hp-s-notes">
                    @foreach ($r['gate']['notes'] as $note)
                        <p><span class="hp-s-muted">{{ $when($note->created_at) }} · {{ __(S::GATE[$note->answer] ?? $note->answer) }}</span><br>{{ $note->note }}</p>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- 2. Searches that found nothing --}}
        <section class="hp-s-card">
            <h3>{{ __('যে খোঁজে কিছু মেলেনি') }}</h3>
            <p class="hp-s-muted">{{ __('পাঠকেরা যা খুঁজে পাননি: এগুলোই তাঁরা চান।') }}</p>
            @if ($r['misses'])
                <table class="hp-s-table">
                    <thead><tr><th>{{ __('খোঁজা শব্দ') }}</th><th>{{ __('কতবার') }}</th><th>{{ __('শেষ') }}</th></tr></thead>
                    <tbody>
                        @foreach ($r['misses'] as $miss)
                            <tr><td>{{ $miss->shown }}</td><td>{{ $n($miss->times) }}</td><td>{{ $when($miss->last_at) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="hp-s-muted" style="margin-top:.8rem">{{ __('এই সময়ে এমন কোনও খোঁজ নেই।') }}</p>
            @endif
        </section>

        {{-- 3. Writers --}}
        <section class="hp-s-card">
            <h3>{{ __('লেখা পাঠাতে লেখকদের কেমন লাগল') }}</h3>
            <p class="hp-s-muted">{{ __('লেখা জমার প্রাপ্তি-চিঠির প্রশ্নের উত্তর।') }}</p>
            @if ($writerTotal)
                @foreach ($writerRows as [$label, $count, $share])
                    <div class="hp-s-row"><span class="t">{{ $label }}</span><span class="v">{{ $n($count) }}</span><span class="hp-s-track"><i style="width:{{ $share }}%"></i></span></div>
                @endforeach
            @else
                <p class="hp-s-muted" style="margin-top:.8rem">{{ __('এখনও কোনও লেখক উত্তর দেননি।') }}</p>
            @endif
            @if ($r['writer']['notes'])
                <div class="hp-s-notes">
                    @foreach ($r['writer']['notes'] as $note)
                        <p><span class="hp-s-muted">{{ $when($note->created_at) }} · {{ __(S::WRITER[$note->answer] ?? $note->answer) }}</span><br>{{ $note->note }}</p>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- 4. How far readers get --}}
        <section class="hp-s-card">
            <h3>{{ __('পাঠকেরা কতটা পড়েন') }}</h3>
            <div class="hp-s-big">{{ $n($pct($d['q100'], $d['reads'])) }}%</div>
            <p class="hp-s-muted">{{ __('শেষ পর্যন্ত পড়েছেন') }} ({{ $n($d['reads']) }} {{ __('বার পড়ার মধ্যে') }})</p>
            @foreach ([[__('সিকিভাগ'), 'q25'], [__('অর্ধেক'), 'q50'], [__('তিন ভাগ'), 'q75'], [__('শেষ পর্যন্ত'), 'q100']] as [$label, $key])
                <div class="hp-s-row"><span class="t">{{ $label }}</span><span class="v">{{ $n($pct($d[$key], $d['reads'])) }}%</span><span class="hp-s-track"><i style="width:{{ $pct($d[$key], $d['reads']) }}%"></i></span></div>
            @endforeach
        </section>
    </div>

    {{-- Pieces left early / read to the end --}}
    <div class="hp-s-grid">
        @foreach ([[__('যে লেখা পাঠকেরা মাঝপথে ছাড়েন'), $r['left']], [__('যে লেখা শেষ পর্যন্ত পড়া হয়'), $r['kept']]] as [$heading, $list])
            <section class="hp-s-card">
                <h3>{{ $heading }}</h3>
                <p class="hp-s-muted">{{ __('অন্তত ২০ বার পড়া হয়েছে এমন লেখা।') }}</p>
                @if ($list)
                    <div class="hp-s-scroll"><table class="hp-s-table">
                        <thead><tr><th>{{ __('লেখা') }}</th><th>{{ __('পড়া') }}</th><th>{{ __('অর্ধেক') }}</th><th>{{ __('শেষ') }}</th></tr></thead>
                        <tbody>
                            @foreach ($list as $piece)
                                <tr><td>{{ $piece['title'] }}</td><td>{{ $n($piece['reads']) }}</td><td>{{ $n($piece['half']) }}%</td><td>{{ $n($piece['done']) }}%</td></tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @else
                    <p class="hp-s-muted" style="margin-top:.8rem">{{ __('এখনও যথেষ্ট পড়া জমেনি।') }}</p>
                @endif
            </section>
        @endforeach
    </div>

    {{-- D439: pages that are not pieces --}}
    <div class="hp-s-grid">
        <section class="hp-s-card">
            <h3>{{ __('লেখার বাইরের পাতা: কোনগুলো বেশি দেখা হয়') }}</h3>
            <p class="hp-s-muted">{{ __('জেনে রাখুন, টুল, ক্যালেন্ডার, তালিকা আর প্রথম পাতা। ঠিকানা ধরে মোট সংখ্যা।') }}</p>
            @if ($r['pages'])
                <div class="hp-s-scroll"><table class="hp-s-table">
                    <thead><tr><th>{{ __('পাতা') }}</th><th>{{ __('দেখা') }}</th><th>{{ __('খোঁজ থেকে') }}</th><th>{{ __('শেষ পর্যন্ত') }}</th></tr></thead>
                    <tbody>
                        @foreach ($r['pages'] as $page)
                            <tr><td><a href="{{ url($page['path']) }}" target="_blank" rel="noopener" style="text-decoration:underline">{{ $page['path'] }}</a></td><td>{{ $n($page['views']) }}</td><td>{{ $n($page['search']) }}</td><td>{{ $page['done'] === null ? '–' : $n($page['done']).'%' }}</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            @else
                <p class="hp-s-muted" style="margin-top:.8rem">{{ __('এখনও গোনা শুরু হয়নি।') }}</p>
            @endif
        </section>
        <section class="hp-s-card">
            <h3>{{ __('“এই পাতা কাজে লাগল?”') }}</h3>
            @php
                $helpTotal = array_sum($r['helpful']['answers']);
            @endphp
            <div class="hp-s-big">{{ $n($pct((int) ($r['helpful']['answers']['yes'] ?? 0), $helpTotal)) }}%</div>
            <p class="hp-s-muted">{{ __('হ্যাঁ বলেছেন') }} ({{ $n($helpTotal) }} {{ __('উত্তরের মধ্যে') }}). {{ __('নিচে যে পাতায় “না” বেশি, সেগুলো আগে।') }}</p>
            @if ($r['helpful']['rows'])
                <div class="hp-s-scroll"><table class="hp-s-table">
                    <thead><tr><th>{{ __('পাতা') }}</th><th>{{ __('না') }}</th><th>{{ __('হ্যাঁ') }}</th></tr></thead>
                    <tbody>
                        @foreach ($r['helpful']['rows'] as $row)
                            <tr><td><a href="{{ url($row['path']) }}" target="_blank" rel="noopener" style="text-decoration:underline">{{ $row['path'] }}</a></td><td>{{ $n($row['no']) }}</td><td>{{ $n($row['yes']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            @else
                <p class="hp-s-muted" style="margin-top:.8rem">{{ __('এখনও কেউ উত্তর দেননি।') }}</p>
            @endif
            @if ($r['helpful']['notes'])
                <div class="hp-s-notes">
                    @foreach ($r['helpful']['notes'] as $note)
                        <p><span class="hp-s-muted">{{ $when($note->created_at) }} · {{ $note->path }}</span><br>{{ $note->note }}</p>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- Serials, episode by episode --}}
    <section class="hp-s-card">
        <h3>{{ __('ধারাবাহিক: কোন পর্বে পাঠক কমছে') }}</h3>
        <p class="hp-s-muted">{{ __('পর্ব ধরে পাঠক, শেষ পর্যন্ত পড়া, আর চতুর্থ পর্ব থেকে সাইন ইন বাক্সের হিসাব।') }}</p>
        @forelse ($r['serials'] as $serial)
            <h4 style="margin-top:1rem;font-weight:800">{{ $serial['title'] }}</h4>
            @if ($serial['drop'])
                <p class="hp-s-why">{{ __('সবচেয়ে বেশি পাঠক কমেছে') }}: {{ __('পর্ব') }} {{ $n($serial['drop']['from']) }} → {{ $n($serial['drop']['to']) }} ({{ $n((int) round(100 * $serial['drop']['share'])) }}%)</p>
            @endif
            <div class="hp-s-scroll"><table class="hp-s-table">
                <thead><tr><th>{{ __('পর্ব') }}</th><th>{{ __('পাঠক') }}</th><th>{{ __('শেষ পর্যন্ত') }}</th><th>{{ __('বাক্স দেখেছেন') }}</th><th>{{ __('সাইন ইন চেয়েছেন') }}</th></tr></thead>
                <tbody>
                    @foreach ($serial['rows'] as $ep)
                        <tr>
                            <td>{{ $n($ep['no']) }}. {{ $ep['title'] }}</td>
                            <td>{{ $n($ep['views']) }}</td>
                            <td>{{ $ep['reads'] ? $n($pct($ep['done'], $ep['reads'])).'%' : '–' }}</td>
                            <td>{{ $ep['shown'] ? $n($ep['shown']) : '–' }}</td>
                            <td>{{ $ep['shown'] ? $n($ep['click']) : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @empty
            <p class="hp-s-muted" style="margin-top:.8rem">{{ __('এই সময়ে কোনও ধারাবাহিক পড়া হয়নি।') }}</p>
        @endforelse
    </section>
</x-filament-panels::page>
