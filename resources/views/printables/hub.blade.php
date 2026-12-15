{{-- D393: the English printables' hub, for readers in the USA: every tool, grouped --}}
<x-layouts.app :seo="$seo">
    @include('printables.partials.bar', ['slug' => null])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" lang="en">
        <nav aria-label="Breadcrumb" class="text-sm text-ink2">
            <a href="{{ \App\Support\Url::to('/') }}" class="inline-flex min-h-11 items-center underline hover:text-navy">Hatpakha</a> <span aria-hidden="true">›</span> <span aria-current="page">Free Printables</span>
        </nav>
        <h1 class="mt-1 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Free Printables &amp; Calculators</h1>
        <p class="mt-2 max-w-[70ch] text-lg text-ink2">Calendars with US holidays, school calculators and seating charts, worksheets for kids, bingo for showers and parties, raffle tickets and study guides. Free, no sign-up, and what you type stays in your browser.</p>
        @foreach (collect(\App\Support\Printables::LIST)->groupBy('group', true) as $group => $tools)
            <h2 class="mt-8 font-display text-2xl font-extrabold">{{ $group }}</h2>
            <ul class="mt-3 grid gap-4 sm:grid-cols-2">
                @foreach ($tools as $s => $t)
                    <li><a href="{{ $s === 'federal-holidays' ? \App\Support\Printables::url('federal-holidays-'.\App\Support\Printables::calendarYear()) : \App\Support\Printables::url($s) }}" class="flex h-full min-h-11 flex-col gap-1 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] hover:bg-paper">
                        <h3 class="flex items-baseline justify-between gap-2 font-display text-2xl font-extrabold">{{ $t['name'] }}<span aria-hidden="true" class="shrink-0 text-base text-red">Open →</span></h3>
                        <span class="font-serif text-lg leading-relaxed">{{ $t['what'] }}</span></a></li>
                @endforeach
            </ul>
            @if ($loop->index === 1)<x-ad-slot spot="english" :height="250" />@endif
        @endforeach
        <h2 class="mt-8 font-display text-2xl font-extrabold">Calendars by year</h2>
        <ul class="mt-3 flex flex-wrap gap-2">
            @foreach (\App\Support\Printables::YEARS as $y)
                <li><a href="{{ \App\Support\Printables::url('printable-calendar-'.$y) }}" class="flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-paper">{{ $y }} calendar</a></li>
                <li><a href="{{ \App\Support\Printables::url('federal-holidays-'.$y) }}" class="flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-paper">{{ $y }} federal holidays</a></li>
            @endforeach
        </ul>
        @include('printables.partials.about')
    </article>
</x-layouts.app>
