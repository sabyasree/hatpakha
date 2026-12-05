{{-- D376: under every tool: the invitation to send writing, one ad, then how to use it. D379: first, a way to send the tool on --}}
@if ($nextSlug = (\App\Support\Tools::RELATED[$slug] ?? [])[0] ?? null)
    {{-- D379: the honest next step, right under the result --}}
    <p class="mt-4"><a href="{{ \App\Support\Tools::url($nextSlug) }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">এর পরে: {{ \App\Support\Tools::LIST[$nextSlug]['name'] }} →</a></p>
@endif
@include('tools.partials.share')
<a href="{{ \App\Support\Url::to('/submit') }}" class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-sky-tint p-4 text-sky-night">
    <span><b class="block text-lg">কবিতা বা গল্প লেখেন?</b>হাতপাখায় পাঠান। ছাপা হলে শংসাপত্র আর আপনার নিজের লেখকের পাতা।</span>
    <span class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">লেখা পাঠান →</span></a>
{{-- D379 (marketing review): tool visitors are mostly not writers; the daily games give them a reason to come back --}}
<p class="mt-3 text-center"><a href="{{ \App\Support\Url::to('/khela/aaj') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">একটু বিরতি? আজকের বাংলা শব্দের খেলা আর ধাঁধা →</a></p>

<x-ad-slot spot="tool" :height="250" />

@if ($steps)
    <h2 class="mt-10 font-display text-3xl font-extrabold">কীভাবে ব্যবহার করবেন</h2>
    <div class="mt-4 grid gap-4 {{ count($steps) > 1 ? 'md:grid-cols-3' : '' }}">
        @foreach ($steps as [$heading, $list])
            <section class="rounded-2xl border-2 border-rule bg-white p-4">
                @if ($heading)<h3 class="font-display text-xl font-extrabold">{{ $heading }}</h3>@endif
                <ol class="mt-2 list-decimal space-y-2 pl-6 font-serif text-lg leading-relaxed marker:font-sans marker:font-extrabold marker:text-red">
                    @foreach ($list as $s)<li>{{ $s }}</li>@endforeach
                </ol>
            </section>
        @endforeach
    </div>
@endif
