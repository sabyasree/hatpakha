{{-- D393: under every English tool: the next step, a way to send it on, one ad, then how to use it --}}
@if ($nextSlug = (\App\Support\Printables::RELATED[$slug] ?? [])[0] ?? null)
    <p class="mt-4"><a href="{{ \App\Support\Printables::link($nextSlug) }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Next: {{ \App\Support\Printables::LIST[$nextSlug]['name'] }} →</a></p>
@endif
@php
    $u = $shareUrl ?? \App\Support\Printables::url($slug);
    $tag = fn (string $src) => $u.'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = ($h1 ?? $tool['name']).': free, no sign-up';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 px-4 font-bold';
@endphp
<div class="mt-6 rounded-2xl border-2 border-rule bg-white p-4 print:hidden" data-tool-share>
    <p class="text-center text-sm font-bold text-ink2">Found it useful? Send it to a friend</p>
    <div class="mt-2 flex flex-wrap items-center justify-center gap-2">
        <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($tag('facebook')) }}" rel="noopener" target="_blank" class="{{ $btn }} border-navy bg-white">Facebook</a>
        <a href="https://pinterest.com/pin/create/button/?url={{ rawurlencode($tag('pinterest')) }}&description={{ rawurlencode($line) }}" rel="noopener" target="_blank" class="{{ $btn }} border-red bg-white text-red">Pinterest</a>
        <a href="mailto:?subject={{ rawurlencode($line) }}&body={{ rawurlencode($tag('email')) }}" class="{{ $btn }} border-navy bg-white">Email</a>
        <button type="button" data-copy="{{ $tag('copy') }}" data-copied="✓ Copied" class="{{ $btn }} border-navy bg-white">Copy link</button>
    </div>
</div>

<x-ad-slot spot="english" :height="250" />

@if ($steps)
    <h2 class="mt-10 font-display text-3xl font-extrabold">How to use it</h2>
    <div class="mt-4 grid gap-4 {{ [1 => '', 2 => 'md:grid-cols-2'][count($steps)] ?? 'md:grid-cols-3' }}">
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
