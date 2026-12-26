{{-- Site health (owner, 2026-11-12: instead of an email). One verdict, what is waiting for a person, then each part. Logo palette only. --}}
@php
    use App\Support\Bn;
    use App\Support\HealthReport as H;
    $n = fn ($v) => Bn::num((string) $v);
    $verdict = [H::OK => ['✓', __('ঠিক আছে')], H::LOOK => ['!', __('একবার দেখুন')], H::URGENT => ['!!', __('এখনই দেখুন')]];
    $pct = fn ($a, $b) => $b > 0 ? (int) round(100 * $a / $b) : 0;
    $isWeek = $r['period'] === 'week';
    $label = $isWeek ? ($r['back'] === 0 ? __('এই সপ্তাহ') : ($r['back'] === 1 ? __('গত সপ্তাহ') : null)) : ($r['back'] === 0 ? __('এই মাস') : ($r['back'] === 1 ? __('গত মাস') : null));
@endphp
<x-filament-panels::page>
    <style>
        .hp-h-bar { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .hp-h-tab { min-height: 2.6rem; padding: 0 1rem; border-radius: 999px; border: 2px solid #13212C; font-weight: 700; background: transparent; cursor: pointer; }
        .hp-h-tab[aria-pressed="true"] { background: #13212C; color: #FFFBF4; }
        .dark .hp-h-tab { border-color: #EFC08D; } .dark .hp-h-tab[aria-pressed="true"] { background: #EFC08D; color: #13212C; }
        .hp-h-nav { min-height: 2.6rem; min-width: 2.6rem; border-radius: 999px; border: 1px solid rgba(127,127,127,.4); font-weight: 700; background: transparent; cursor: pointer; }
        .hp-h-nav:disabled { opacity: .35; cursor: default; }
        .hp-h-top { border-radius: 1rem; padding: 1.1rem 1.25rem; display: flex; gap: 1rem; align-items: center; }
        .hp-h-top b { font-size: 1.35rem; }
        .hp-ok { background: #13212C; color: #FFFBF4; } .hp-look { background: #EFC08D; color: #13212C; } .hp-urgent { background: #CB1B32; color: #fff; }
        .hp-h-mark { flex: none; width: 2.6rem; height: 2.6rem; border-radius: 999px; display: grid; place-items: center; font-weight: 800; background: rgba(255,255,255,.18); }
        .hp-h-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(19rem, 1fr)); }
        .hp-h-card { border: 1px solid rgba(127,127,127,.25); border-radius: 1rem; padding: 1rem 1.1rem; }
        .hp-h-card h3 { font-size: 1.1rem; font-weight: 800; display: flex; gap: .5rem; align-items: center; justify-content: space-between; }
        .hp-h-chip { font-size: .78rem; font-weight: 700; padding: .12rem .6rem; border-radius: 999px; white-space: nowrap; }
        .hp-h-big { font-size: 2rem; font-weight: 800; line-height: 1.1; margin-top: .4rem; font-variant-numeric: tabular-nums; }
        .hp-h-line { margin-top: .35rem; }
        .hp-muted { font-size: .85rem; opacity: .75; }
        .hp-up { font-weight: 800; } .hp-down { color: #CB1B32; font-weight: 800; }
        .hp-h-why { margin-top: .4rem; padding: .35rem .6rem; border-left: 4px solid #CB1B32; background: rgba(203,27,50,.07); font-weight: 700; font-size: .9rem; }
        .hp-h-split { display: flex; height: .6rem; border-radius: 999px; overflow: hidden; margin-top: .6rem; background: rgba(127,127,127,.2); }
        .hp-h-legend { display: flex; flex-wrap: wrap; gap: .3rem .9rem; font-size: .82rem; margin-top: .4rem; }
        .hp-h-legend i { display: inline-block; width: .7rem; height: .7rem; border-radius: 2px; margin-right: .25rem; vertical-align: -1px; }
        .hp-h-todo { display: grid; gap: .5rem; }
        .hp-h-todo a { display: flex; gap: .75rem; align-items: center; min-height: 3rem; padding: .5rem .9rem; border-radius: .8rem; border: 2px solid #CB1B32; font-weight: 700; }
        .hp-h-todo a:hover { background: rgba(203,27,50,.08); }
        .hp-h-todo span.n { min-width: 2.2rem; height: 2.2rem; border-radius: 999px; background: #CB1B32; color: #fff; display: grid; place-items: center; font-variant-numeric: tabular-nums; }
        .hp-h-card ol { margin-top: .4rem; padding-left: 1.2rem; list-style: decimal; }
        .hp-h-card ol li { margin-top: .2rem; }
        .hp-h-table { width: 100%; border-collapse: collapse; margin-top: .4rem; font-variant-numeric: tabular-nums; }
        .hp-h-table th { text-align: right; font-size: .8rem; opacity: .75; font-weight: 700; padding: .2rem .3rem; }
        .hp-h-table td { padding: .22rem .3rem; border-top: 1px solid rgba(127,127,127,.15); }
        .hp-h-table td + td { text-align: right; font-weight: 700; width: 4.5rem; }
        .hp-h-table tr.sep td { padding-top: .6rem; border-top: 0; }
        .hp-h-card a.link { color: #1A86C2; text-decoration: underline; font-weight: 700; }
    </style>

    {{-- Week / month, and which one --}}
    <div class="hp-h-bar" role="group" aria-label="{{ __('কোন সময়ের হিসাব') }}">
        <button type="button" class="hp-h-tab" aria-pressed="{{ $isWeek ? 'true' : 'false' }}" wire:click="show('week', 0)">{{ __('সাপ্তাহিক') }}</button>
        <button type="button" class="hp-h-tab" aria-pressed="{{ $isWeek ? 'false' : 'true' }}" wire:click="show('month', 0)">{{ __('মাসিক') }}</button>
        {{-- D515: the numbers of the period shown, as a file (admins only; the download is logged) --}}
        <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-down-tray" wire:click="export" wire:loading.attr="disabled" data-health-export>{{ __('CSV ফাইলে নামান') }}</x-filament::button>
        <span style="flex:1"></span>
        <button type="button" class="hp-h-nav" wire:click="show('{{ $r['period'] }}', {{ $r['back'] + 1 }})" @disabled($r['back'] >= 24) aria-label="{{ __('আগের') }}">‹</button>
        <span style="font-weight:700;min-width:10rem;text-align:center">
            @if ($label){{ $label }}<br>@endif
            <span class="hp-muted">{{ Bn::date($r['from']) }} – {{ Bn::date($r['to']) }}</span>
        </span>
        <button type="button" class="hp-h-nav" wire:click="show('{{ $r['period'] }}', {{ $r['back'] - 1 }})" @disabled($r['back'] <= 0) aria-label="{{ __('পরের') }}">›</button>
    </div>

    {{-- The verdict --}}
    <div class="hp-h-top hp-{{ $r['overall'] }}" role="status">
        <span class="hp-h-mark" aria-hidden="true">{{ $verdict[$r['overall']][0] }}</span>
        <div>
            <b>{{ $r['overall'] === H::OK ? __('সব ঠিক চলছে') : ($r['overall'] === H::LOOK ? __('মোটের ওপর ঠিক, কয়েকটি জিনিস একবার দেখুন') : __('কিছু জিনিস এখনই দেখা দরকার')) }}</b>
            <div>{{ __('পড়া হয়েছে') }} {{ $n($r['readers']['reads']) }} {{ __('বার') }}@if ($r['readers']['change'] !== null) ({{ $r['readers']['change'] >= 0 ? '+' : '−' }}{{ $n(abs($r['readers']['change'])) }}% {{ __('আগের তুলনায়') }})@endif · {{ __('প্রকাশ') }} {{ $n($r['publishing']['published']) }} · {{ __('নতুন জমা') }} {{ $n($r['publishing']['received']) }}</div>
        </div>
    </div>

    {{-- Waiting for a person --}}
    <x-filament::section>
        <x-slot name="heading">{{ __('আপনার জন্য অপেক্ষায়') }}</x-slot>
        @if ($r['todo'])
            <div class="hp-h-todo">
                @foreach ($r['todo'] as $t)
                    <a href="{{ url($t['url']) }}"><span class="n">{{ $n($t['n']) }}</span><span style="flex:1">{{ __($t['label']) }}</span><span aria-hidden="true">→</span></a>
                @endforeach
            </div>
        @else
            <p>✓ {{ __('এখন কিছুই আপনার অপেক্ষায় নেই।') }}</p>
        @endif
    </x-filament::section>

    <div class="hp-h-grid">
        {{-- Readers --}}
        @php($rd = $r['readers'])
        <section class="hp-h-card">
            <h3>{{ __('পাঠক') }} <span class="hp-h-chip hp-{{ $rd['status'] }}">{{ $verdict[$rd['status']][1] }}</span></h3>
            @foreach ($rd['why'] as $why)<p class="hp-h-why">⚠ {{ $why }}</p>@endforeach
            <div class="hp-h-big">{{ $n($rd['reads']) }}</div>
            <div class="hp-muted">{{ __('বার লেখা পড়া হয়েছে') }}
                @if ($rd['change'] !== null)<br><span class="{{ $rd['change'] >= 0 ? 'hp-up' : 'hp-down' }}">{{ $rd['change'] >= 0 ? '▲' : '▼' }} {{ $isWeek ? __('আগের সপ্তাহের চেয়ে') : __('আগের মাসের চেয়ে') }} {{ $n(abs($rd['change'])) }}% {{ $rd['change'] >= 0 ? __('বেশি') : __('কম') }}</span> ({{ __('আগে') }} {{ $n($rd['before']) }})@endif</div>
            @php($tot = max(1, $rd['search'] + $rd['social'] + $rd['internal'] + $rd['other']))
            <div class="hp-h-split" aria-hidden="true">
                <span style="width:{{ $pct($rd['search'], $tot) }}%;background:#1A86C2"></span><span style="width:{{ $pct($rd['social'], $tot) }}%;background:#CB1B32"></span><span style="width:{{ $pct($rd['internal'], $tot) }}%;background:#13212C"></span><span style="width:{{ $pct($rd['other'], $tot) }}%;background:#EFC08D"></span>
            </div>
            <div class="hp-h-legend">
                <span><i style="background:#1A86C2"></i>{{ __('গুগল') }} {{ $n($pct($rd['search'], $tot)) }}%</span>
                <span><i style="background:#CB1B32"></i>{{ __('ফেসবুক ইত্যাদি') }} {{ $n($pct($rd['social'], $tot)) }}%</span>
                <span><i style="background:#13212C"></i>{{ __('সাইটের ভেতর থেকে') }} {{ $n($pct($rd['internal'], $tot)) }}%</span>
                <span><i style="background:#EFC08D"></i>{{ __('সরাসরি') }} {{ $n($pct($rd['other'], $tot)) }}%</span>
            </div>
            @if ($rd['places'])
                <p class="hp-h-line" style="font-weight:700">{{ __('কোথা থেকে পড়ছেন (শুরু থেকে মোট)') }}</p>
                <p class="hp-muted">@foreach ($rd['places'] as $pl){{ $pl['name'] }} {{ $n($pl['n']) }}@if (! $loop->last) · @endif @endforeach</p>
            @endif
            @if ($rd['top'])
                <p class="hp-h-line" style="font-weight:700">{{ __('সবচেয়ে বেশি পড়া') }}</p>
                <ol>@foreach ($rd['top'] as $t)<li><a class="link" href="{{ $t['post']->url() }}" target="_blank">{{ $t['post']->title }}</a> <span class="hp-muted">{{ $n($t['n']) }}</span></li>@endforeach</ol>
            @endif
        </section>

        {{-- Publishing --}}
        @php($pb = $r['publishing'])
        <section class="hp-h-card">
            <h3>{{ __('লেখা ও জমা') }} <span class="hp-h-chip hp-{{ $pb['status'] }}">{{ $verdict[$pb['status']][1] }}</span></h3>
            @foreach ($pb['why'] as $why)<p class="hp-h-why">⚠ {{ $why }}</p>@endforeach
            <div class="hp-h-big">{{ $n($pb['published']) }}</div>
            <div class="hp-muted">{{ __('টি লেখা প্রকাশ হয়েছে') }}</div>
            <p class="hp-h-line">{{ __('নতুন জমা') }}: <b>{{ $n($pb['received']) }}</b> · {{ __('মনোনীত') }} {{ $n($pb['approved']) }} · {{ __('বদল চাওয়া') }} {{ $n($pb['changes']) }} · {{ __('ফেরত') }} {{ $n($pb['rejected']) }}</p>
            <p class="hp-h-line">{{ __('এখন পড়ার অপেক্ষায়') }}: <b>{{ $n($pb['waiting']) }}</b>@if ($pb['waiting']) · {{ __('সবচেয়ে পুরোনোটি') }} {{ $n($pb['oldest_days']) }} {{ __('দিন ধরে') }}@endif</p>
            @if ($pb['waiting_old'] ?? 0)<p class="hp-muted hp-h-line" data-health-old>{{ __('পুরনো জমা (আলাদা তালিকা, উপরের সংখ্যায় ধরা নেই)') }}: {{ $n($pb['waiting_old']) }}</p>@endif
            @if ($pb['oldest_days'] > \App\Support\Review::REPLY_WARN_DAYS)<p class="hp-muted hp-h-line">{{ __('লেখকেরা ২–৩ সপ্তাহের মধ্যে উত্তর আশা করেন।') }}</p>@endif
        </section>

        {{-- Comments --}}
        @php($cm = $r['comments'])
        <section class="hp-h-card">
            <h3>{{ __('মন্তব্য') }} <span class="hp-h-chip hp-{{ $cm['status'] }}">{{ $verdict[$cm['status']][1] }}</span></h3>
            @foreach ($cm['why'] as $why)<p class="hp-h-why">⚠ {{ $why }}</p>@endforeach
            <div class="hp-h-big">{{ $n($cm['new']) }}</div>
            <div class="hp-muted">{{ __('টি নতুন মন্তব্য') }}</div>
            <p class="hp-h-line">{{ __('অনুমোদনের অপেক্ষায়') }}: <b>{{ $n($cm['pending']) }}</b> @if ($cm['pending'])<a class="link" href="{{ url('/desk/comments') }}">{{ __('দেখুন') }}</a>@endif</p>
        </section>

        {{-- Letters --}}
        @php($ml = $r['mail'])
        <section class="hp-h-card">
            <h3>{{ __('চিঠি') }} <span class="hp-h-chip hp-{{ $ml['status'] }}">{{ $verdict[$ml['status']][1] }}</span></h3>
            @foreach ($ml['why'] as $why)<p class="hp-h-why">⚠ {{ $why }}</p>@endforeach
            <div class="hp-h-big">{{ $n($ml['sent']) }}</div>
            <div class="hp-muted">{{ __('জনের কাছে পৌঁছেছে') }} ({{ $n($ml['letters']) }} {{ __('টি চিঠি') }})</div>
            <p class="hp-h-line">{{ __('যায়নি') }}: <b>{{ $n($ml['failed']) }}</b> · {{ __('ফেরত এসেছে') }} {{ $n($ml['bounced']) }} · {{ __('লিংকে ছুঁয়েছেন') }} {{ $n($ml['clicked']) }}</p>
            @if ($ml['failed'])<p class="hp-h-line"><a class="link" href="{{ url('/desk/newsletters') }}">{{ __('কেন যায়নি, দেখুন') }}</a></p>@endif
        </section>

        {{-- Phones --}}
        @php($ph = $r['phones'])
        <section class="hp-h-card">
            <h3>{{ __('ফোনে খবর') }} <span class="hp-h-chip hp-{{ $ph['status'] }}">{{ $verdict[$ph['status']][1] }}</span></h3>
            @foreach ($ph['why'] as $why)<p class="hp-h-why">⚠ {{ $why }}</p>@endforeach
            <div class="hp-h-big">{{ $n($ph['phones']) }}</div>
            <div class="hp-muted">{{ __('টি ফোন/কম্পিউটারে চালু') }}</div>
            <p class="hp-h-line">{{ __('পাঠানো') }} {{ $n($ph['sent']) }} · {{ __('ছুঁয়ে খুলেছেন') }} {{ $n($ph['opened']) }}@if ($ph['sent']) ({{ $n($pct($ph['opened'], $ph['sent'])) }}%)@endif</p>
        </section>

        {{-- Part D: do signed-in readers come back? Our own count; a percentage only from ten members in the group. --}}
        @php($rt = $r['returning'])
        <section class="hp-h-card" data-health-returning>
            <h3>{{ __('পাঠক কি ফিরে আসছেন?') }}</h3>
            @foreach ([['week2', __('দ্বিতীয় সপ্তাহে ফিরেছেন'), __('১৫–২১ দিন আগে যাঁরা সদস্য হয়েছেন')], ['week4', __('চতুর্থ সপ্তাহে ফিরেছেন'), __('২৯–৩৫ দিন আগে যাঁরা সদস্য হয়েছেন')]] as [$key, $label, $who])
                <p class="hp-h-line"><b>{{ $label }}:</b>
                    @if (! $rt[$key] || ! $rt[$key]['joined']) {{ __('এই সময়ে কেউ সদস্য হননি') }}
                    @else {{ $n($rt[$key]['back']) }} / {{ $n($rt[$key]['joined']) }}@if ($rt[$key]['pct'] !== null) ({{ $n($rt[$key]['pct']) }}%)@else <span class="hp-muted">({{ __('দশ জনের কম, তাই শতাংশ নয়') }})</span>@endif
                    @endif
                    <span class="hp-muted" style="display:block">{{ $who }}</span></p>
            @endforeach
            <p class="hp-h-line"><b>{{ __('টানা পড়ছেন') }}:</b> {{ $n($rt['run2']) }} {{ __('জন (২ দিন বা বেশি)') }} · {{ $n($rt['run7']) }} {{ __('জন (৭ দিন বা বেশি)') }}</p>
            <p class="hp-h-line"><b>{{ __('এই সময়ে সাইন ইন করে এসেছেন') }}:</b> {{ $n($rt['came']) }} {{ __('জন') }} · {{ __('লেখককে এক টোকায় ধন্যবাদ') }}: {{ $n($rt['thanks']) }}</p>
            <p class="hp-muted" style="margin-top:.4rem">{{ __('“এসেছেন” মানে সাইন ইন করা অবস্থায় কোনো পাতা খুলেছেন, লেখা পড়েছেন বা খেলেছেন। পাতা খোলার হিসাব ২৫ ডিসেম্বর ২০২৬ থেকে রাখা হচ্ছে। চিঠি খোলা মাপা হয় না; লিংকে ছোঁয়ার সংখ্যা “চিঠি” ঘরে আছে।') }}</p>
        </section>

        {{-- D512: growth, the খেলাঘর, and income. Always the last 7 and 30 days up to today, whatever period is chosen above. --}}
        @php($gr = rescue(fn () => \App\Support\DeskNumbers::growth(), null, false))
        @if ($gr)
            <section class="hp-h-card" data-health-growth>
                <h3>{{ __('নতুন সদস্য ও গ্রাহক') }}</h3>
                <table class="hp-h-table">
                    <thead><tr><th></th><th>{{ __('৭ দিনে') }}</th><th>{{ __('৩০ দিনে') }}</th></tr></thead>
                    <tbody>
                        <tr><td><b>{{ __('নতুন সদস্য') }}</b></td><td>{{ $n($gr['members'][0]) }}</td><td>{{ $n($gr['members'][1]) }}</td></tr>
                        <tr class="sep"><td colspan="3"><b>{{ __('পত্রিকার চিঠির গ্রাহক') }}</b> <span class="hp-muted">({{ __('এখন') }} {{ $n($gr['lettersNow']) }} {{ __('জন') }})</span></td></tr>
                        @foreach ([['joined', __('ঠিকানা দিয়েছেন')], ['confirmed', __('নিশ্চিত করলেন')], ['left', __('ছেড়েছেন বা চিঠি ফেরত')]] as [$k, $label])
                            <tr><td>{{ $label }}</td><td>{{ $n($gr['letters'][$k][0]) }}</td><td>{{ $n($gr['letters'][$k][1]) }}</td></tr>
                        @endforeach
                        <tr class="sep"><td colspan="3"><b>{{ __('ছাপার পাতার তালিকা') }}</b> <span class="hp-muted">({{ __('এখন') }} {{ $n($gr['printablesNow']) }} {{ __('জন') }})</span></td></tr>
                        @foreach ([['joined', __('ঠিকানা দিয়েছেন')], ['confirmed', __('নিশ্চিত করলেন')], ['left', __('ছেড়েছেন')]] as [$k, $label])
                            <tr><td>{{ $label }}</td><td>{{ $n($gr['printables'][$k][0]) }}</td><td>{{ $n($gr['printables'][$k][1]) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="hp-muted" style="margin-top:.4rem">{{ __('আজ পর্যন্ত শেষ ৭ ও ৩০ দিন; উপরে যে সপ্তাহ বা মাসই বাছুন, এই ঘরটি একই থাকে।') }}</p>
            </section>
        @endif
        @php($ar = rescue(fn () => \App\Support\DeskNumbers::arcade(), null, false))
        @if ($ar)
            <section class="hp-h-card" data-health-arcade>
                <h3>{{ __('খেলাঘর') }}</h3>
                <div class="hp-h-big">{{ $n($ar['total']['week']) }}</div>
                <div class="hp-muted">{{ __('বার খেলা শুরু হয়েছে, ৭ দিনে') }} ({{ __('আজ') }} {{ $n($ar['total']['today']) }} · {{ __('৩০ দিনে') }} {{ $n($ar['total']['month']) }})</div>
                <p class="hp-h-line">{{ __('৩০ দিনে শেষ পর্যন্ত খেলা হয়েছে') }} <b>{{ $n($ar['total']['finished']) }}</b> {{ __('বার') }} · {{ __('সাইন ইন করে স্কোর রেখেছেন') }} <b>{{ $n($ar['total']['players']) }}</b> {{ __('জন') }}</p>
                @if ($ar['rows'])
                    <ol>@foreach (array_slice($ar['rows'], 0, 5) as $game)<li>{{ $game['name'] }} <span class="hp-muted">· {{ $n($game['month']) }} {{ __('বার') }}</span></li>@endforeach</ol>
                @else
                    <p class="hp-muted">{{ __('গত ৩০ দিনে খেলাঘরের কোনো খেলা হয়নি।') }}</p>
                @endif
                <a class="link" href="{{ \App\Filament\Pages\GameBoard::getUrl() }}#arcade">{{ __('খেলা ধরে ধরে দেখুন') }}</a>
            </section>
        @endif
        @php($inc = rescue(fn () => \App\Models\Sponsor::totals(), null, false))
        @if ($inc)
            <section class="hp-h-card" data-health-income>
                <h3>{{ __('স্পনসর ও আয়') }}</h3>
                <div class="hp-h-big">{{ \App\Filament\Resources\Sponsors\SponsorResource::rupees($inc['month']) }}</div>
                <div class="hp-muted">{{ __('এই মাসে পাওয়া') }}</div>
                <p class="hp-h-line">{{ __('এই বছরে') }}: <b>{{ \App\Filament\Resources\Sponsors\SponsorResource::rupees($inc['year']) }}</b></p>
                <p class="hp-h-line">{{ __('ঠিক হয়েছে, এখনও আসেনি') }}: <b>{{ \App\Filament\Resources\Sponsors\SponsorResource::rupees($inc['due']) }}</b> · {{ __('খোঁজ এসেছে') }}: <b>{{ $n($inc['open']) }}</b></p>
                <p class="hp-muted" style="margin-top:.4rem">{{ __('আপনি "স্পনসর ও আয়" খাতায় যা লিখেছেন তার যোগফল; টাকা পাওয়ার দিন ধরে গোনা।') }}</p>
                <a class="link" href="{{ \App\Filament\Resources\Sponsors\SponsorResource::getUrl('index') }}">{{ __('খাতা খুলুন') }}</a>
            </section>
        @endif

        {{-- AI team --}}
        @php($ai = $r['ai'])
        <section class="hp-h-card">
            <h3>{{ __('এআই দল') }} <span class="hp-h-chip hp-{{ $ai['status'] }}">{{ $verdict[$ai['status']][1] }}</span></h3>
            @foreach ($ai['why'] as $why)<p class="hp-h-why">⚠ {{ $why }}</p>@endforeach
            <div class="hp-h-big">${{ number_format($ai['cost'], 2) }}</div>
            <div class="hp-muted">{{ __('খরচ') }} ({{ __('আগে') }} ${{ number_format($ai['before'], 2) }})</div>
            <p class="hp-h-line">{{ __('কাজ শেষ') }} {{ $n($ai['done']) }} · {{ __('আটকে গেছে') }} <b>{{ $n($ai['failed']) }}</b> @if ($ai['failed'])<a class="link" href="{{ url('/desk/ai-team') }}">{{ __('দেখুন') }}</a>@endif</p>
        </section>

        {{-- The site --}}
        @php($st = $r['site'])
        <section class="hp-h-card">
            <h3>{{ __('সাইট') }} <span class="hp-h-chip hp-{{ $st['status'] }}">{{ $verdict[$st['status']][1] }}</span></h3>
            @foreach ($st['why'] as $why)<p class="hp-h-why">⚠ {{ $why }}</p>@endforeach
            <p class="hp-h-line">{{ __('ভাঙা লিংক বা হারানো ছবি') }}: <b>{{ $n($st['broken']) }}</b>@if ($st['checked_at']) <span class="hp-muted">({{ __('দেখা হয়েছে') }} {{ Bn::date($st['checked_at']) }})</span>@endif</p>
            <p class="hp-h-line">{{ __('পেছনের কাজে ভুল') }}: <b>{{ $n($st['queue_failed']) }}</b></p>
            <p class="hp-h-line">{{ __('শেষ ব্যাকআপ') }}: <b>{{ $st['backup_hours'] === null ? __('পাওয়া যায়নি') : ($st['backup_hours'] < 24 ? $n($st['backup_hours']).' '.__('ঘণ্টা আগে') : $n(intdiv($st['backup_hours'], 24)).' '.__('দিন আগে')) }}</b></p>
            <p class="hp-h-line">{{ __('মাসের পত্রিকা') }}: <b>{{ $st['issue_needs'] ? __('কাজ বাকি') : __('সব ঠিক') }}</b> @if ($st['issue_needs'])<a class="link" href="{{ url('/desk/ebooks') }}">{{ __('দেখুন') }}</a>@endif</p>

        </section>
    </div>
    <p class="hp-muted">{{ __('সব সংখ্যা সাইটের নিজের হিসাব থেকে; কোনো পাঠকের পরিচয় রাখা হয় না। এই পাতা কোথাও পাঠানো হয় না, শুধু এখানে দেখা যায়।') }}</p>
</x-filament-panels::page>
