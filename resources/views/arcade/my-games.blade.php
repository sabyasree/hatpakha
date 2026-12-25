{{-- D495 (PLAN 2, B): "আমার খেলা" on the account page, under the level and the titles: the collection (how many of the
     games a player has tried: the older games count), the collection's medals, the one-time "প্রথম দিনের খেলোয়াড়"
     mark, the month as a calendar with the forgiven day, the player's best in each game with its mastery ring (the
     stars are kept in the browser), and this week's places. Needs $user. Nothing here is sent to anyone. --}}
@php
    use App\Support\Arcade;
    use App\Support\ArcadeMine;
    use App\Support\ArcadeStage;
    use App\Support\Badges;
    use App\Support\Bn;
    use App\Support\Url;
    $col = ArcadeMine::collection($user);
    $cal = ArcadeMine::calendar($user);
    $mineBests = ArcadeMine::bests($user);
    $places = ArcadeStage::places($user);
    $firstDay = ArcadeMine::firstDay($user);
    $seasons = ArcadeMine::seasons($user);
    $stamps = \App\Support\ArcadeDaily::stamps($user);
    $steps = array_values(array_filter(ArcadeMine::STEPS, fn ($s) => $s <= max($col['total'], ArcadeMine::STEPS[0])));
    $tier = count(array_filter(ArcadeMine::STEPS, fn ($s) => $col['tried'] >= $s));
    $week = ['র', 'সো', 'ম', 'বু', 'বৃ', 'শু', 'শ'];
@endphp
@push('head')
    @vite('resources/css/arcade.css')
@endpush
<div class="max-w-xl" data-my-games>
    <h3 id="songroho" class="mt-8 scroll-mt-24 font-display text-xl font-extrabold">{{ __('খেলার সংগ্রহ') }}</h3>
    <div class="hp-mine-box">
        <p class="hp-mine-n"><b>{{ Bn::num((string) $col['tried']) }}</b> টি খেলেছেন, {{ Bn::num((string) $col['total']) }}-এর মধ্যে</p>
        <div class="hp-mine-bar" role="img" aria-label="{{ Bn::num((string) $col['total']) }}টির মধ্যে {{ Bn::num((string) $col['tried']) }}টি খেলা খেলে দেখেছেন">
            <i style="width: {{ $col['total'] ? min(100, round(100 * $col['tried'] / $col['total'])) : 0 }}%"></i>
        </div>
        <ul class="hp-mine-tiles">
            @foreach ($col['games'] as $c)
                <li class="{{ $c['tried'] ? '' : 'is-not' }}"><a href="{{ $c['game']['url'] }}" title="{{ Arcade::name($c['game']) }}" aria-label="{{ Arcade::name($c['game']) }}{{ $c['tried'] ? ': খেলেছেন' : ': এখনও খেলেননি' }}">@include('arcade.tile', ['g' => $c['game']])</a></li>
            @endforeach
        </ul>
        <p class="mt-2 text-[15px]">যেটি খেলেননি সেটি ফিকে। একবার খেললেই রঙে ভরে ওঠে।@if ($col['next']) <b>আর {{ Bn::num((string) $col['left']) }}টি নতুন খেলা খেললে {{ Bn::num((string) $col['next']) }}-এর পদক।</b>@elseif ($col['left']) <b>আর {{ Bn::num((string) $col['left']) }}টি বাকি।</b>@else <b>সব খেলা খেলে ফেলেছেন!</b>@endif</p>
    </div>

    <h3 class="mt-8 font-display text-xl font-extrabold">{{ __('সংগ্রহের পদক') }}</h3>
    <ul class="mt-2 grid grid-cols-3 gap-2 text-center" data-my-medals>
        @foreach (ArcadeMine::STEPS as $i => $step)
            @php $got = $col['tried'] >= $step; @endphp
            <li class="rounded-2xl border-2 {{ $got ? 'border-navy bg-white' : 'border-dashed border-ink2 bg-sky-tint' }} px-1 py-3">
                <span class="mx-auto block w-fit">{!! Badges::medalSvg('collector', $got ? $i + 1 : 0, 72) !!}</span>
                <span class="mt-1 block font-extrabold leading-tight">{{ Bn::num((string) $step) }}-এর পদক</span>
                <span class="block text-sm text-ink2">{{ $got ? Bn::num((string) $step).'টি খেলা খেলেছেন' : ($step > $col['total'] ? 'আরও খেলা এলে' : 'আর '.Bn::num((string) ($step - $col['tried'])).'টি খেলা বাকি') }}</span>
            </li>
        @endforeach
    </ul>
    @if ($firstDay || $seasons || $stamps['count'])
        <ul class="mt-3 flex flex-wrap gap-2" data-my-marks>
            @if ($firstDay)
                <li class="flex items-center gap-2 rounded-full border-2 border-navy bg-red px-3 py-1 font-bold text-white" data-first-day>★ প্রথম দিনের খেলোয়াড়</li>
            @endif
            @foreach (array_slice($seasons, 0, 6) as $season)
                <li class="rounded-full border-2 border-navy bg-peach-light px-3 py-1 font-bold" data-season="{{ $season }}">মরসুম: {{ Bn::MONTHS[(int) substr($season, 5, 2) - 1] }} {{ Bn::year((int) substr($season, 0, 4)) }}</li>
            @endforeach
            @if ($stamps['count'])
                <li class="rounded-full border-2 border-navy bg-white px-3 py-1 font-bold">এ মাসে {{ Bn::num((string) $stamps['count']) }}টি ছাপ</li>
            @endif
        </ul>
        @if ($firstDay)<p class="mt-1 text-sm text-ink2">খেলাঘর খোলার আগে থেকেই যাঁরা খেলছেন, "প্রথম দিনের খেলোয়াড়" চিহ্নটি শুধু তাঁদের।</p>@endif
    @endif

    <h3 id="khata" class="mt-8 scroll-mt-24 font-display text-xl font-extrabold">{{ __('টানা খেলার খাতা') }}</h3>
    <div class="hp-mine-box is-white">
        <p class="flex items-baseline justify-between gap-2"><b class="font-display text-lg">{{ $cal['label'] }}</b><span class="font-bold">@if ($cal['streak'] >= 2){{ Bn::num((string) $cal['streak']) }} দিন টানা@else সেরা ধারা {{ Bn::num((string) $cal['best']) }} দিন@endif</span></p>
        <ol class="hp-mine-cal" aria-label="{{ $cal['label'] }}: কোন কোন দিন খেলেছেন">
            @foreach ($week as $w)<li class="is-head" aria-hidden="true">{{ $w }}</li>@endforeach
            @for ($i = 0; $i < $cal['lead']; $i++)<li aria-hidden="true"></li>@endfor
            @foreach ($cal['days'] as $d)
                <li class="is-{{ $d['state'] }} {{ $d['today'] ? 'is-today' : '' }}"><span>{{ Bn::num((string) $d['n']) }}</span><span class="sr-only">{{ ['played' => 'খেলেছেন', 'rest' => 'ছাড়ের দিন', 'missed' => 'খেলা হয়নি', 'ahead' => ''][$d['state']] }}{{ $d['today'] ? ' (আজ)' : '' }}</span></li>
            @endforeach
        </ol>
        <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm"><span class="hp-mine-key is-played">খেলেছেন</span><span class="hp-mine-key is-today">আজ</span><span class="hp-mine-key is-rest">ছাড়ের দিন: সপ্তাহে এক দিন বাদ গেলেও ধারা থাকে</span></p>
    </div>

    <h3 id="nijer-sera" class="mt-8 scroll-mt-24 font-display text-xl font-extrabold">{{ __('নিজের সেরা') }}</h3>
    @if ($mineBests)
        <ul class="mt-2 grid gap-2" data-my-bests>
            @foreach ($mineBests as $b)
                <li><a href="{{ $b['game']['url'] }}" class="hp-mine-row" data-arc-card="{{ $b['game']['slug'] }}">
                    @include('arcade.tile', ['g' => $b['game']])
                    <span class="min-w-0 flex-1 leading-tight"><b class="hp-arc-card-n block font-display text-lg" @if ($b['game']['lang'] === 'en') lang="en" @endif>{{ Arcade::name($b['game']) }}</b><span class="block text-sm text-ink2">{{ $b['note'] }}</span></span>
                    <span class="flex-none text-right font-display text-lg font-extrabold">{{ $b['say'] }}</span>
                </a></li>
            @endforeach
        </ul>
        <p class="mt-1 text-sm text-ink2">নামের পাশের গোল দাগ খেলাটায় আপনার দক্ষতা (তারা): এই ফোন বা কম্পিউটারে যা জমেছে।</p>
    @else
        <p class="mt-2 rounded-2xl border-2 border-dashed border-navy bg-white p-4 text-lg">এখনও কোনো খেলা খেলেননি। <a href="{{ Url::to('/khela/aaj') }}" class="font-bold text-sky-night underline">খেলাঘরে যান →</a></p>
    @endif

    <h3 id="soptaho" class="mt-8 scroll-mt-24 font-display text-xl font-extrabold">{{ __('এ সপ্তাহে কোথায় আছেন') }}</h3>
    @if ($places)
        <ul class="mt-2 grid gap-2" data-my-places>
            @foreach ($places as $p)
                <li><a href="{{ $p['game'] ? $p['game']['url'] : Url::to('/khela/board') }}" class="hp-mine-row">
                    @if ($p['game']) @include('arcade.tile', ['g' => $p['game']]) @else <span class="hp-arc-tile" style="background:#CB1B32;color:#fff" aria-hidden="true"><span class="hp-arc-tile-t">সব</span></span> @endif
                    <span class="min-w-0 flex-1 leading-tight"><b class="block font-display text-lg">{{ $p['name'] }}</b><span class="block text-sm text-ink2">{{ $p['say'] }}@if (! $p['rank']) · নাম লুকোনো আছে @elseif ($p['rank'] === 1) · সবার আগে আছেন @elseif ($p['gap']) · আর {{ Bn::num(number_format($p['gap'])) }} পেলে {{ Bn::num((string) ($p['rank'] - 1)) }} নম্বরে @endif</span></span>
                    <span class="flex-none text-center font-display text-2xl font-extrabold leading-none">{{ $p['rank'] ? Bn::num((string) $p['rank']) : '–' }}<span class="block text-xs font-bold text-ink2">নম্বরে</span></span>
                </a></li>
            @endforeach
        </ul>
    @else
        <p class="mt-2 rounded-2xl border-2 border-dashed border-navy bg-white p-4 text-lg">এ সপ্তাহে এখনও খেলেননি। আজ একটা খেললেই তালিকায় নাম উঠবে।</p>
    @endif
    <p class="mt-3"><a href="{{ Url::to('/khela/board') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">সেরাদের মঞ্চ দেখুন →</a></p>
</div>
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
(function () {
    // the mastery ring: a game's stars are kept in this browser (as on the games home)
    [].forEach.call(document.querySelectorAll('[data-my-games] [data-arc-card]'), function (c) {
        var s; try { s = JSON.parse(localStorage.getItem('hp.arc.' + c.dataset.arcCard)) || {}; } catch (e) { s = {}; }
        if (s.mastery) { c.style.setProperty('--arc-mastery', Math.min(100, s.mastery) + '%'); c.setAttribute('data-mastery', s.mastery >= 100 ? 'full' : 'some'); }
    });
})();
</script>
