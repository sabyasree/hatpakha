{{-- D393: the questions people ask (the same words feed the page's FAQPage data), one more ad, and the other printables --}}
@if ($faq)
    <h2 class="mt-10 font-display text-3xl font-extrabold" id="faq">Questions and answers</h2>
    <div class="mt-4 divide-y-2 divide-rule rounded-2xl border-2 border-rule bg-white">
        @foreach ($faq as [$q, $a])
            <details class="group p-4" @if ($loop->first) open @endif>
                <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 font-extrabold [&::-webkit-details-marker]:hidden">
                    <h3 class="text-lg">{{ $q }}</h3><span aria-hidden="true" class="text-2xl text-red transition group-open:rotate-45">+</span></summary>
                <p class="mt-2 font-serif text-lg leading-relaxed">{{ $a }}</p>
            </details>
        @endforeach
    </div>
@endif

<x-ad-slot spot="tool_faq" :height="250" />

<h2 class="mt-10 font-display text-2xl font-extrabold">More free printables</h2>
<ul class="mt-3 grid gap-3 sm:grid-cols-2">
    @foreach (array_slice(\App\Support\Printables::others($slug), 0, 4, true) as $s => $t)
        <li><a href="{{ \App\Support\Printables::link($s) }}" class="flex h-full min-h-11 flex-col rounded-2xl border-2 border-navy bg-white p-4 hover:bg-paper">
            <b class="font-display text-lg">{{ $t['name'] }} →</b><span class="text-sm text-ink2">{{ $t['what'] }}</span></a></li>
    @endforeach
</ul>
<p class="mt-3"><a href="{{ \App\Support\Printables::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">See all free printables →</a></p>
@include('printables.partials.about')
