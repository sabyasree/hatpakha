{{-- D376/D433: under every tool, the reading part begins (one navy rule): the next step and a way to send it on (D379), the
     invitation to send writing, the daily games, the first in-content ad (after the tool, never beside its buttons), how to use it. --}}
@php($nextSlug = (\App\Support\Tools::RELATED[$slug] ?? [])[0] ?? null)
<div class="tl-after print:hidden">
    <div class="tl-onward">
        @if ($nextSlug)<a href="{{ \App\Support\Tools::url($nextSlug) }}" class="tl-next">এর পরে: {{ \App\Support\Tools::LIST[$nextSlug]['name'] }} →</a>@endif
        @include('tools.partials.share')
    </div>
    <a href="{{ \App\Support\Url::to('/submit') }}" class="tl-invite">
        <span><b>কবিতা বা গল্প লেখেন?</b>হাতপাখায় পাঠান। ছাপা হলে শংসাপত্র আর আপনার নিজের লেখকের পাতা।</span>
        <span class="tl-invite-go">লেখা পাঠান →</span></a>
    {{-- D379 (marketing review): tool visitors are mostly not writers; the daily games give them a reason to come back --}}
    <a href="{{ \App\Support\Url::to('/khela/aaj') }}" class="tl-next mt-2">একটু বিরতি? আজকের বাংলা শব্দের খেলা আর ধাঁধা →</a>
</div>

<x-tool.ad spot="tool" />

<x-tool.steps :steps="$steps ?? []" heading="কীভাবে ব্যবহার করবেন" />
