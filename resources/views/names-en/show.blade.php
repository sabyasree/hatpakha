{{-- US readers plan, item 3: one English first letter of the checked Bengali baby names (D316), for parents who search in
     English. Only the fields the Bengali page prints: English spelling, Bengali script, English meaning, origin. Ads as on
     the Bengali name page: after the 12th name and after the list, none among filtered results. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $E = \App\Support\NameEnglish::class;
    $L = strtoupper($letter);
    $gEn = strtolower(\App\Support\NamePlan::GENDERS[$gender][1]);
    $origins = collect($names)->countBy(fn ($n) => $E::ORIGIN[$n['origin']] ?? 'Other')->sortDesc();
@endphp
<x-layouts.app :seo="$seo">
    <article class="mx-auto max-w-[760px] px-5 py-8" lang="en">
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $U('/') }}" class="inline-flex min-h-11 items-center underline">Hatpakha</a> › <a href="{{ $E::url() }}" class="inline-flex min-h-11 items-center underline">Bengali baby names</a> › <span aria-current="page">{{ ucfirst($gEn) }} names: {{ $L }}</span></nav>
        <h1 class="mt-2 font-display text-3xl font-extrabold leading-tight sm:text-5xl">Bengali {{ $gEn }} names starting with {{ $L }}</h1>
        <p class="mt-2 text-sm text-ink2">Meanings checked in two dictionaries · {{ \Carbon\Carbon::parse(collect($names)->max(fn ($n) => $n['from']->checked_at))->format('j M Y') }}</p>
        <p class="mt-4 font-serif text-lg leading-relaxed"><b>{{ count($names) }} names</b> whose English spelling starts with {{ $L }}, each with the name in Bengali script, its meaning and where it comes from:
            {{ $origins->map(fn ($c, $o) => $c.' '.$o)->implode(', ') }}.</p>
        <p class="mt-2 text-base">In Bengali: @foreach ($sources as $s)<a href="{{ $s->url() }}" lang="bn" class="inline-flex min-h-11 items-center font-bold underline">{{ $s->title() }}</a>@if (! $loop->last), @endif @endforeach</p>

        <label class="mt-5 block font-bold" for="name-q">Search a name or meaning</label>
        <input id="name-q" type="search" data-name-q autocomplete="off" enterkeyhint="search" inputmode="search" class="mt-1 block min-h-12 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg" placeholder="e.g. light, sun">
        @if ($origins->count() > 1)
            <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Show by origin">
                <button type="button" data-origin-chip="" aria-pressed="true" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white">All</button>
                @foreach ($origins as $o => $c)<button type="button" data-origin-chip="{{ $o }}" aria-pressed="false" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white">{{ $o }} ({{ $c }})</button>@endforeach
            </div>
        @endif
        <p class="mt-2 text-sm text-ink2" data-name-count role="status">{{ count($names) }} names</p>
        <div class="mt-2 overflow-x-auto">
            <table class="w-full text-left">
                <thead><tr class="border-b-2 border-navy text-sm"><th class="py-2 pr-2">Name</th><th class="py-2 pr-2">Meaning</th><th class="py-2">Origin</th></tr></thead>
                <tbody>
                    @foreach ($names as $n)
                        @php($o = $E::ORIGIN[$n['origin']] ?? 'Other')
                        <tr class="border-b border-rule" data-origin="{{ $o }}" data-name-row="{{ mb_strtolower(\Normalizer::normalize($n['roman'].' '.$n['bn'].' '.$n['meaning_en'], \Normalizer::FORM_C) ?: '') }}">
                            <th scope="row" class="py-2 pr-2 align-top"><span class="text-lg font-extrabold">{{ $n['roman'] }}</span><span lang="bn" class="block font-display text-xl font-extrabold text-ink2">{{ $n['bn'] }}</span></th>
                            <td class="py-2 pr-2 align-top font-serif text-lg">{{ $n['meaning_en'] }}</td>
                            <td class="py-2 align-top text-sm">{{ $o }}</td>
                        </tr>
                        @if ($loop->iteration === 12)<tr data-name-ad><td colspan="3"><x-ad-slot spot="english" :height="250" /></td></tr>@endif
                    @endforeach
                </tbody>
            </table>
        </div>
        <p data-name-none hidden class="mt-3 font-bold">No name found. Try another spelling, or a meaning (e.g. light).</p>
        <p class="mt-3 text-sm text-ink2">Each meaning is checked against at least two of: the Bangla Academy Bengali–English dictionary (accessibledictionary.gov.bd), English Wiktionary and Bengali Wiktionary. Names the dictionaries do not list are left out. Before choosing a name, check the spelling and your family's customs too.</p>
        <x-ad-slot spot="english" :height="250" />
        <div class="mt-4 flex flex-wrap gap-2">
            @if ($other)<a href="{{ $E::url($other['gender'], $other['letter']) }}" class="flex min-h-11 items-center rounded-full bg-red px-4 font-bold text-white hover:bg-red-deep">{{ ucfirst(strtolower(\App\Support\NamePlan::GENDERS[$other['gender']][1])) }} names: {{ $L }}</a>@endif
            @foreach ($same as $s)@if ($s['letter'] !== $letter)<a href="{{ $E::url($s['gender'], $s['letter']) }}" class="flex min-h-11 min-w-11 items-center justify-center rounded-full border-2 border-navy px-3 text-lg font-extrabold hover:bg-peach-light" title="Bengali {{ $gEn }} names starting with {{ strtoupper($s['letter']) }}">{{ strtoupper($s['letter']) }}<span class="sr-only"> ({{ $gEn }} names)</span></a>@endif @endforeach
            <a href="{{ $E::url() }}" class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-peach-light">All letters</a>
        </div>
        <div class="mt-6 flex flex-wrap gap-x-4">
            <a href="{{ $U('/your-name-in-bengali') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Your name in Bengali →</a>
            <a href="{{ \App\Support\LearnCourse::url('english') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Learn to read Bengali, free →</a>
        </div>
    </article>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (() => {
        const q = document.querySelector('[data-name-q]'), rows = [...document.querySelectorAll('[data-name-row]')], count = document.querySelector('[data-name-count]');
        const ad = document.querySelector('[data-name-ad]'), none = document.querySelector('[data-name-none]'), head = document.querySelector('thead');
        let origin = '';
        const apply = () => {
            const t = q.value.trim().normalize('NFC').toLowerCase(); let n = 0;
            rows.forEach((r) => { const ok = (!t || r.dataset.nameRow.includes(t)) && (!origin || r.dataset.origin === origin); r.hidden = !ok; n += ok; });
            if (ad) ad.hidden = t !== '' || origin !== '';   // no ad among filtered results (accidental clicks)
            none.hidden = n > 0; head.hidden = n === 0;
            count.textContent = n + (n === 1 ? ' name' : ' names');
        };
        q.addEventListener('input', apply);
        document.querySelectorAll('[data-origin-chip]').forEach((b) => b.addEventListener('click', () => {
            origin = b.dataset.originChip;
            document.querySelectorAll('[data-origin-chip]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
            apply();
        }));
    })();
    </script>
</x-layouts.app>
