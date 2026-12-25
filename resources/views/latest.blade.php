{{-- D382 নতুন লেখা: the last five days, newest first. A row of day chips (count in each; a day with nothing is shown but
     not a link), then the pieces under a heading per day (the heading repeats when a day runs onto the next page, marked
     "আগের পাতার পর"), 20 a page. Nothing in five days: the ten newest pieces, said plainly. Then ways on. --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    $total = array_sum(array_column($days, 'n'));
    $short = fn (string $key) => Bn::num((string) (int) substr($key, 8, 2)).' '.Bn::MONTHS[(int) substr($key, 5, 2) - 1];
    $row = 0;
    $ads = 0;
    $chip = 'inline-flex min-h-11 flex-none items-center gap-1.5 whitespace-nowrap rounded-full border-2 border-navy px-4 font-bold';
    $meta = fn ($p) => \App\Support\Bn::trim(($p->authors->first()?->publicName() ?? '').($p->section ? ' · '.$p->section->name_bn : '').' · '.Bn::num((string) $p->reading_minutes).' মিনিট', ' ·');
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[860px] px-4 py-8 sm:px-5 sm:py-12" data-latest>
        <nav class="text-sm font-semibold text-ink2" aria-label="পথ"><a href="{{ url('/') }}/" class="underline underline-offset-2 hover:text-red">হাতপাখা</a> / নতুন লেখা</nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">নতুন লেখা</h1>
        <p class="mt-2 font-serif text-lg leading-relaxed text-ink2">
            গত পাঁচ দিনে প্রকাশিত @if ($total > 0){{ Bn::num((string) $total) }}টি লেখা,@else লেখা,@endif নতুন থেকে পুরনো।
        </p>

        {{-- the days: a swipeable row on a phone --}}
        <nav class="-mx-4 mt-5 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="দিন ধরে" data-latest-days>
            <a href="{{ Url::to('/notun-lekha') }}" class="{{ $chip }} {{ ! $din ? 'bg-navy text-white' : 'bg-white hover:bg-peach-light' }}" @if (! $din) aria-current="page" @endif>সব <span class="text-sm opacity-80">{{ Bn::num((string) $total) }}</span></a>
            @foreach ($days as $key => $d)
                @if ($d['n'] > 0)
                    <a href="{{ Url::to('/notun-lekha') }}?din={{ $key }}" class="{{ $chip }} {{ $din === $key ? 'bg-navy text-white' : 'bg-white hover:bg-peach-light' }}" @if ($din === $key) aria-current="page" @endif>{{ $d['label'] }} <span class="text-sm opacity-80">{{ Bn::num((string) $d['n']) }}</span></a>
                @else
                    <span class="{{ $chip }} border-rule text-ink2" title="এই দিনে নতুন লেখা আসেনি">{{ $d['label'] }} <span class="text-sm">০</span></span>
                @endif
            @endforeach
        </nav>

        @if ($posts->total() > 0)
            @foreach ($groups as $key => $items)
                <h2 class="mt-8 flex flex-wrap items-baseline gap-x-2 border-b-2 border-navy pb-2 font-display text-2xl font-extrabold" id="din-{{ $key }}">
                    {{ $days[$key]['label'] ?? '' }}
                    <span class="text-base font-bold text-ink2">{{ $short($key) }}@if (($days[$key]['label'] ?? '') === 'আজ' || ($days[$key]['label'] ?? '') === 'গতকাল'), {{ \App\Http\Controllers\ArchiveController::WEEKDAYS[\Illuminate\Support\Carbon::parse($key)->dayOfWeek] }}@endif · {{ Bn::num((string) ($days[$key]['n'] ?? $items->count())) }}টি লেখা</span>
                    @if ($loop->first && $continued)<span class="text-sm font-semibold text-ink2">(আগের পাতার পর)</span>@endif
                </h2>
                <ul class="divide-y divide-rule">
                    @foreach ($items as $p)
                        @php $row++; @endphp
                        <li><x-post-row :post="$p" :meta="$meta($p)" /></li>
                        {{-- D383: one ad every 10 pieces (D167), never as the last row, at most 3 on a page (D354) --}}
                        @if ($row % 10 === 0 && $row < $posts->count() - 2 && $ads < 2)@php $ads++; @endphp<li class="list-none"><x-ad-slot spot="list" :height="250" /></li>@endif
                    @endforeach
                </ul>
            @endforeach
            @if ($posts->count() >= 6)<x-ad-slot spot="list" :height="250" />@endif
            <div class="mt-10">{{ $posts->links('pagination.hatpakha') }}</div>
        @elseif ($older->isNotEmpty())
            <p class="mt-8 rounded-2xl border-2 border-dashed border-navy p-5 font-serif text-lg">গত পাঁচ দিনে নতুন লেখা আসেনি। শেষ যে লেখাগুলো এসেছে:</p>
            <ul class="mt-4 divide-y divide-rule border-y border-rule">
                @foreach ($older as $p)
                    <li><x-post-row :post="$p" :meta="$meta($p).' · '.Bn::date($p->published_at)" /></li>
                @endforeach
            </ul>
        @endif

        {{-- ways on: older pieces, the sections, the month's issue --}}
        <div class="mt-12 grid gap-3 sm:grid-cols-2">
            <a href="{{ Url::to('/archive') }}" class="flex min-h-14 flex-col justify-center rounded-2xl border-2 border-navy bg-white px-4 py-3 hover:bg-peach-light"><span class="font-extrabold">আরও পুরনো লেখা →</span><span class="text-sm text-ink2">আর্কাইভ: {{ Bn::year(2012) }} থেকে, বছর আর সংখ্যা ধরে</span></a>
            <a href="{{ Url::to('/dharabahik') }}" class="flex min-h-14 flex-col justify-center rounded-2xl border-2 border-navy bg-white px-4 py-3 hover:bg-peach-light"><span class="font-extrabold">ধারাবাহিক →</span><span class="text-sm text-ink2">পর্বে পর্বে চলা লেখা</span></a>
            <a href="{{ Url::to('/category/poetry') }}" class="flex min-h-14 flex-col justify-center rounded-2xl border-2 border-navy bg-sky-tint px-4 py-3 hover:shadow-[3px_3px_0_#13212C]"><span class="font-extrabold">সব কবিতা →</span><span class="text-sm text-ink2">নতুন ও চেনা কবিদের</span></a>
            <a href="{{ Url::to('/category/short-stories') }}" class="flex min-h-14 flex-col justify-center rounded-2xl border-2 border-navy bg-peach-light px-4 py-3 hover:shadow-[3px_3px_0_#13212C]"><span class="font-extrabold">সব গল্প →</span><span class="text-sm text-ink2">ছোটগল্প, অণুগল্প</span></a>
        </div>
    </section>
</x-layouts.app>
