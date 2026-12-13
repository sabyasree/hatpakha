{{-- D422: a labelled drawing of a writer's page (লেখকের ঘর, D337), for /lekhoker-pata/ and /author-profile/.
     It only names the parts, in the order the real page shows them (name and photo, then the line "from my writing",
     then the four tabs); it shows no writer, real or invented. $l: the labels, in the page's language. --}}
<figure class="mt-5" aria-describedby="ghor-drawing-cap">
    <div class="overflow-hidden rounded-2xl border-2 border-navy bg-white shadow-[4px_4px_0_#13212C]" aria-hidden="true">
        <div class="flex items-center gap-2 border-b-2 border-navy bg-peach-light px-3 py-2 text-base font-bold">
            <span class="inline-block h-3 w-3 flex-none rounded-full bg-red"></span><span class="truncate">{{ $l['address'] }}</span>
        </div>
        <div class="p-4 sm:p-6">
            <div class="grid grid-cols-[1fr_6.5rem] items-start gap-3 sm:grid-cols-[1fr_11rem] sm:gap-6">
                <div class="flex items-start gap-2 pt-2"><span class="hp-gd-n">{{ $l['digits'][0] }}</span><p class="font-display text-3xl font-extrabold leading-tight sm:text-5xl" style="font-stretch: 80%">{{ $l['name'] }}</p></div>
                <div class="relative">
                    <span class="hp-gd-n absolute -left-3 -top-3 z-10">{{ $l['digits'][1] }}</span>
                    <div class="relative flex aspect-[1/1.1] w-full items-center justify-center border-4 border-white bg-sky-tint text-center text-base font-bold shadow-[0_2px_6px_rgba(19,33,44,.35)]" style="transform: rotate(2deg)">
                        <span class="absolute -top-2 left-1/2 h-4 w-12 -translate-x-1/2 bg-peach/80"></span>{{ $l['photo'] }}
                    </div>
                </div>
            </div>
            <div class="mt-4 flex items-start gap-2"><span class="hp-gd-n">{{ $l['digits'][2] }}</span>
                <div><p class="text-base font-extrabold text-red">{{ $l['kick'] }}</p><p class="font-hand text-2xl leading-snug text-red sm:text-3xl" style="transform: rotate(-1.5deg)">{{ $l['line'] }}</p></div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 border-t-2 border-dashed border-rule px-4 py-3 sm:px-6"><span class="hp-gd-n">{{ $l['digits'][3] }}</span>
            @foreach ($l['tabs'] as $i => $tab)
                <span class="rounded-t-lg border-2 border-b-0 border-navy px-3 py-1 font-bold {{ $i === 0 ? 'bg-navy text-white' : 'bg-peach-light' }}">{{ $tab }}</span>
            @endforeach
        </div>
        <div class="grid gap-2 px-4 pb-5 sm:px-6">
            @foreach ($l['rows'] as $row)
                <div class="flex items-baseline gap-3 border-b border-rule pb-2"><span class="font-display text-lg font-extrabold text-red">{{ $row[0] }}</span><span class="h-3 flex-1 rounded bg-rule"></span><span class="text-base text-ink2">{{ $row[1] }}</span></div>
            @endforeach
        </div>
    </div>
    <figcaption id="ghor-drawing-cap" class="mt-3 text-base text-ink2">{{ $l['caption'] }}</figcaption>
</figure>
