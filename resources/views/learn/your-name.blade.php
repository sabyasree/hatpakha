{{-- D359 "Your name in Bengali" (owner approved the mockup, 2026-12-01): an English tool for anyone in the world. The form
     works without JavaScript (the name goes in the address); the share card is drawn in the browser like the quote card (D173). --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $C = \App\Support\LearnCourse::class;
    $shareUrl = $url.($name !== '' ? '?name='.rawurlencode($name) : '');
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[1120px] px-5 py-8" lang="en">
        <x-side-ad :wide="true" />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $U('/') }}" class="inline-flex min-h-11 items-center underline">Hatpakha</a> › <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center underline">Learn Bengali</a> › <span>Your name in Bengali</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Your name in Bengali</h1>
        <p class="mt-3 max-w-[60ch] font-serif text-lg leading-relaxed text-ink2">Type your name and see it written in Bengali script, letter by letter. Then share it as a card, or learn to read those letters yourself.</p>

        <div class="mt-6 grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)] lg:items-start">
            <section class="rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6" aria-labelledby="yn-form">
                <form method="GET" action="{{ $url }}" data-md-skip>
                    <label id="yn-form" for="yn-name" class="text-base font-extrabold">Your name, in English letters</label>
                    <div class="mt-2 flex gap-2">
                        <input id="yn-name" name="name" value="{{ $name }}" maxlength="{{ \App\Support\NameScript::MAX }}" autocomplete="given-name" autocapitalize="words" spellcheck="false" required
                            placeholder="e.g. Olivia" class="h-14 min-w-0 flex-1 rounded-2xl border-2 border-navy bg-paper px-4 text-xl font-semibold focus:border-sky-deep focus:bg-white">
                        <button class="h-14 flex-none rounded-full bg-red px-6 text-lg font-extrabold text-white">Show</button>
                    </div>
                </form>

                @if ($result)
                    <p class="mt-5 text-center font-serif font-bold leading-[1.25] text-red [font-size:clamp(2.5rem,12vw,5rem)] [overflow-wrap:anywhere]" lang="bn" data-yn-bn>{{ $result['bn'] }}</p>
                    <p class="mt-1 text-center text-ink2">Reads: <b class="text-navy">{{ \App\Support\NameScript::sound($result['bn']) }}</b>@unless ($result['known']) · <span class="font-semibold">our best guess from the spelling</span>@endunless</p>
                    @foreach ($result['notes'] as $note)<p class="mt-1 text-center text-sm text-ink2">{{ $note }}</p>@endforeach
                    <ol class="mt-4 flex flex-wrap justify-center gap-2" aria-label="The letters, one by one">
                        @foreach ($result['tiles'] as [$g, $s, $sign])
                            @if ($g === ' ')<li class="w-3" aria-hidden="true"></li>@continue @endif
                            <li class="w-[62px] rounded-2xl border-2 {{ $sign ? 'border-dashed' : '' }} border-navy bg-paper px-1 pb-2 pt-1 text-center">
                                <span class="block font-serif text-3xl leading-snug" lang="bn">{{ $sign && $g !== '্' ? '◌'.$g : $g }}</span>
                                <span class="block text-xs leading-tight text-ink2">{{ $s }}{{ $sign && $g !== '্' ? ' sign' : '' }}</span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($result['others'])
                        <p class="mt-4 text-base">Not quite how you say it? Other spellings:
                            @foreach ($result['others'] as $o)<span class="m-1 inline-flex min-h-10 items-center rounded-full border-2 border-navy px-3 font-serif" lang="bn">{{ $o }}</span>@endforeach
                        </p>
                    @endif
                    <a href="{{ $C::url('english') }}" class="mt-4 block rounded-2xl bg-sky-tint p-4 text-sky-night">
                        <b class="block">Dashed letters are vowel signs: they never stand alone.</b>
                        They hang on the letter before them, and ি (i) is even written in front of it. Learn all the letters free, a few minutes a day →</a>
                @else
                    <p class="mt-5 text-center text-ink2">Try one: @foreach (array_slice(\App\Support\NameScript::POPULAR, 0, 4) as $p)<a href="{{ $url }}?name={{ $p }}" class="mx-1 inline-flex min-h-11 items-center font-bold text-sky-night underline">{{ $p }}</a>@endforeach</p>
                @endif
            </section>

            @if ($result)
                {{-- the share card, drawn in the browser; without JavaScript the WhatsApp link still works --}}
                <section class="grid justify-items-center gap-3" aria-label="Share your name" data-yn-card data-bn="{{ $result['bn'] }}" data-en="{{ $name }}" data-url="{{ $shareUrl }}">
                    <canvas width="1080" height="1080" class="aspect-square w-full max-w-[380px] rounded-3xl bg-peach-light" data-yn-canvas role="img" aria-label="{{ $name }} in Bengali: {{ $result['bn'] }}"></canvas>
                    <div class="grid w-full max-w-[380px] grid-cols-2 gap-2">
                        <button type="button" data-yn-download class="flex min-h-12 items-center justify-center rounded-full bg-red px-3 font-extrabold text-white">Save the card</button>
                        <a href="https://wa.me/?text={{ rawurlencode('My name in Bengali: '.$result['bn'].' — '.$shareUrl) }}" rel="noopener" target="_blank" class="flex min-h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3 font-extrabold">Send on WhatsApp</a>
                    </div>
                    <p data-yn-msg class="text-sm text-ink2" role="status"></p>
                </section>
            @endif
        </div>

        {{-- D359/D361: the first ad only after the tool and the card; on the empty page (just the form) it would be on the first screen, so it waits for the explanation below --}}
        @if ($result)<x-ad-slot spot="english" :height="250" />@endif

        <h2 class="mt-10 font-display text-3xl font-extrabold">How English names become Bengali</h2>
        <div class="mt-4 grid gap-6 sm:grid-cols-3">
            <div class="border-t-4 border-red pt-2"><h3 class="text-lg font-extrabold">Sounds, not spelling</h3><p class="mt-1 text-ink2">Bengali writes what you hear. "Sophia" and "Sofia" are both <span lang="bn" class="font-serif">সোফিয়া</span>.</p></div>
            <div class="border-t-4 border-red pt-2"><h3 class="text-lg font-extrabold">Some sounds need a stand-in</h3><p class="mt-1 text-ink2">Bengali has no "v" or "z" of its own: v becomes <span lang="bn" class="font-serif">ভ</span> (bh), z becomes <span lang="bn" class="font-serif">জ</span> (j). "F" is written <span lang="bn" class="font-serif">ফ</span>.</p></div>
            <div class="border-t-4 border-red pt-2"><h3 class="text-lg font-extrabold">Vowels attach to letters</h3><p class="mt-1 text-ink2">After a consonant, a vowel becomes a small sign on it. "Li" is <span lang="bn" class="font-serif">লি</span>: the sign ি comes first on paper, but is read after the ল.</p></div>
        </div>

        @unless ($result)<x-ad-slot spot="english" :height="250" />@endunless
        <h2 class="mt-10 font-display text-3xl font-extrabold">Popular names in Bengali</h2>
        <ul class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
            @foreach ($popular as $en => $bn)
                <li><a href="{{ $url }}?name={{ $en }}" class="flex min-h-12 items-center justify-between gap-2 rounded-xl border-2 border-rule px-3 py-2 hover:border-navy"><span>{{ $en }}</span><b class="font-serif text-xl" lang="bn">{{ $bn }}</b></a></li>
            @endforeach
        </ul>

        @if (\App\Support\NameEnglish::pages()->isNotEmpty())<p class="mt-4"><a href="{{ \App\Support\NameEnglish::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Choosing a name? Bengali baby names with meanings →</a></p>@endif
        {{-- D359: the second ad, between whole sections, after the reader has their name and the examples --}}
        <x-ad-slot spot="english" :height="250" />

        <section class="mt-10 rounded-3xl bg-peach-light p-5 sm:p-6">
            <h2 class="font-display text-2xl font-extrabold">Want to read Bengali yourself?</h2>
            <p class="mt-2 font-serif text-lg leading-relaxed">Hatpakha's free course teaches the whole script with English instructions, a few minutes a day, for children and grown-ups. No account needed.</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ $C::url('english') }}" class="inline-flex min-h-12 items-center rounded-full bg-red px-5 font-extrabold text-white">How Bengali writing works →</a>
                <a href="{{ $C::url('charts/alphabet/print') }}" class="inline-flex min-h-12 items-center rounded-full border-2 border-navy bg-white px-5 font-extrabold">Printable alphabet chart</a>
            </div>
        </section>
        <p class="mt-6 text-sm text-ink2">Your name is not stored: it only stays in this page's address. Common names follow the spelling Bengali newspapers use; any other name is spelt by its sound.</p>
    </article>
</x-layouts.app>
