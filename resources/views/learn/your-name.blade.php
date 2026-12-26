{{-- D359/D433 "Your name in Bengali" (owner approved the mockup, 2026-12-01; D433 look, "quiet bench, loud paper"): an English
     tool for anyone in the world. The form works without JavaScript (the name goes in the address); the share card is drawn
     in the browser like the quote card (D173, resources/js/app.js [data-yn-card]) and lies on the navy mat as the product.
     With no name yet, the mat shows the card blank, with a line where the name goes (no sample name). --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $C = \App\Support\LearnCourse::class;
    $shareUrl = $url.($name !== '' ? '?name='.rawurlencode($name) : '');
    $crumbs = [['Hatpakha', $U('/')], ['Learn Bengali', $C::url('english')], ['Your name in Bengali', $url]];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('learn-en')">
    <article class="tl-page" lang="en">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" h1="Your name in Bengali"
            lead="Type your name and see it written in Bengali script, letter by letter. Then share it as a card, or learn to read those letters yourself." />

        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-12">
            <section aria-labelledby="yn-form" class="min-w-0">
                <form method="GET" action="{{ $url }}" data-md-skip>
                    <label id="yn-form" for="yn-name" class="tl-label">Your name, in English letters</label>
                    <div class="mt-2 flex gap-2">
                        <input id="yn-name" name="name" value="{{ $name }}" maxlength="{{ \App\Support\NameScript::MAX }}" autocomplete="given-name" autocapitalize="words" spellcheck="false" required
                            aria-describedby="yn-name-hint" class="tl-input min-w-0 flex-1 !min-h-14 !text-xl">
                        {{-- the one red button: Show while there is no card; once there is, "Save the card" is --}}
                        <button class="{{ $result ? 'rounded-full bg-navy px-6 font-display text-lg font-extrabold text-white hover:bg-sky-night' : 'tl-print' }} flex-none !min-h-14">Show</button>
                    </div>
                    <p id="yn-name-hint" class="tl-hint mt-2">First name, or first and last. Spaces and hyphens are fine.</p>
                </form>

                @if ($result)
                    <p class="mt-6 tl-hint">Reads: <b class="text-base text-navy">{{ \App\Support\NameScript::sound($result['bn']) }}</b>@unless ($result['known']) · our best guess from the spelling @endunless</p>
                    @foreach ($result['notes'] as $note)<p class="tl-hint mt-1">{{ $note }}</p>@endforeach
                    <h2 class="tl-label mt-5 block">Letter by letter</h2>
                    <ol class="mt-2 flex flex-wrap gap-2" aria-label="The letters, one by one">
                        @foreach ($result['tiles'] as [$g, $s, $sign])
                            @if ($g === ' ')<li class="w-3" aria-hidden="true"></li>@continue @endif
                            <li class="grid w-[64px] justify-items-center rounded-lg bg-white px-1 pb-2 pt-1.5 text-center shadow-[0_1px_0_#E8DCCB,0_6px_12px_-8px_rgba(19,33,44,.5)] {{ $sign ? 'outline-1 outline-dashed outline-offset-[-4px] outline-ink2' : '' }}">
                                <span class="block font-serif text-[2rem] leading-snug text-navy" lang="bn">{{ $sign && $g !== '্' ? '◌'.$g : $g }}</span>
                                <span class="block text-sm leading-tight text-ink2">{{ $s }}{{ $sign && $g !== '্' ? ' sign' : '' }}</span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($result['others'])
                        <p class="mt-4 text-base text-ink2">Not quite how you say it? Other spellings:
                            @foreach ($result['others'] as $o)<b class="font-serif text-xl text-navy" lang="bn">{{ $o }}</b>@if (! $loop->last) · @endif @endforeach
                        </p>
                    @endif
                    <a href="{{ $C::url('english') }}" class="mt-5 block border-l-[3px] border-sky bg-white px-4 py-3 text-sky-night">
                        <b class="block font-display">Dashed letters are vowel signs: they never stand alone.</b>
                        <span class="text-[.9375rem]">They hang on the letter before them, and ি (i) is even written in front of it. Learn all the letters free, a few minutes a day →</span></a>
                @else
                    <p class="mt-5 text-ink2">Try one:
                        @foreach (array_slice(\App\Support\NameScript::POPULAR, 0, 4) as $p)<a href="{{ $url }}?name={{ $p }}" class="mx-1 inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">{{ $p }}</a>@endforeach</p>
                @endif
                <p class="tl-privacy">Your name is not stored: it only stays in this page's address.</p>
            </section>

            @if ($result)
                {{-- the share card, drawn in the browser; without JavaScript the WhatsApp link still works --}}
                <div class="min-w-0 -mx-4 sm:mx-0" data-yn-card data-bn="{{ $result['bn'] }}" data-en="{{ $name }}" data-url="{{ $shareUrl }}">
                    <x-tool.mat label="Your name card" :inches="6">
                        <div class="tl-front tl-paper mx-auto w-full max-w-[400px]">
                            <canvas width="1080" height="1080" class="block aspect-square w-full rounded-sm bg-peach-light" data-yn-canvas role="img" aria-label="{{ $name }} in Bengali: {{ $result['bn'] }}"></canvas>
                        </div>
                    </x-tool.mat>
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 px-4 pt-3 sm:px-0">
                        <x-tool.print-button icon="download" data-yn-download>Save the card</x-tool.print-button>
                        <a href="{{ \App\Support\ShareTags::whatsapp('My name in Bengali: '.$result['bn'].' — '.$shareUrl, 'learn-en') }}" rel="noopener" target="_blank" class="tl-textbtn">Send on WhatsApp</a>
                        <p data-yn-msg class="tl-hint basis-full" role="status"></p>
                    </div>
                </div>
            @else
                {{-- the card, blank: where your name will go --}}
                <div class="min-w-0 -mx-4 sm:mx-0">
                    <x-tool.mat label="Your name card, blank until you type a name" :inches="6">
                        <div class="tl-front tl-paper relative mx-auto aspect-square w-full max-w-[400px] overflow-hidden rounded-sm bg-peach-light" aria-hidden="true">
                            <svg viewBox="0 0 400 400" class="absolute inset-0 size-full" aria-hidden="true">
                                @foreach (range(0, 357, 7) as $a)
                                    <path d="M415 -15 L{{ round(415 + 207 * cos(deg2rad($a)), 1) }} {{ round(-15 + 207 * sin(deg2rad($a)), 1) }} A207 207 0 0 1 {{ round(415 + 207 * cos(deg2rad($a + 7)), 1) }} {{ round(-15 + 207 * sin(deg2rad($a + 7)), 1) }} Z" fill="{{ ($a / 7) % 2 ? '#F08D90' : '#CB1B32' }}"/>
                                @endforeach
                                <circle cx="415" cy="-15" r="74" fill="#EFC08D"/>
                                <text x="30" y="63" font-family="Galada, 'Anek Bangla', sans-serif" font-size="24" fill="#CB1B32">আমার নাম বাংলায়</text>
                                <rect x="30" y="200" width="300" height="2" fill="#4D5A63" opacity=".6"/>
                                <text x="31" y="236" font-family="'Anek Bangla', sans-serif" font-size="17" font-weight="700" fill="#4D5A63">Your name, in Bengali</text>
                                <rect x="0" y="344" width="400" height="56" fill="#13212C"/>
                                <text x="30" y="381" font-family="Galada, 'Anek Bangla', sans-serif" font-size="24" fill="#FFFBF4">হাতপাখা</text>
                            </svg>
                        </div>
                    </x-tool.mat>
                    <p class="tl-hint px-4 pt-3 sm:px-0">Type a name and press Show: your card is drawn here, ready to save or send.</p>
                </div>
            @endif
        </div>

        {{-- D359/D361: the first ad only after the tool and the card; on the empty page (just the form) it would be on the first screen, so it waits for the explanation below --}}
        @if ($result)<x-tool.ad spot="english" />@endif

        <div class="tl-after">
            <h2 class="tl-h2">How English names become Bengali</h2>
            <ol class="tl-steps tl-cols-3">
                <li><h3>Sounds, not spelling</h3><p class="leading-relaxed text-ink2">Bengali writes what you hear. "Sophia" and "Sofia" are both <span lang="bn" class="font-serif text-navy">সোফিয়া</span>.</p></li>
                <li><h3>Some sounds need a stand-in</h3><p class="leading-relaxed text-ink2">Bengali has no "v" or "z" of its own: v becomes <span lang="bn" class="font-serif text-navy">ভ</span> (bh), z becomes <span lang="bn" class="font-serif text-navy">জ</span> (j). "F" is written <span lang="bn" class="font-serif text-navy">ফ</span>.</p></li>
                <li><h3>Vowels attach to letters</h3><p class="leading-relaxed text-ink2">After a consonant, a vowel becomes a small sign on it. "Li" is <span lang="bn" class="font-serif text-navy">লি</span>: the sign ি comes first on paper, but is read after the ল.</p></li>
            </ol>
        </div>

        @unless ($result)<x-tool.ad spot="english" />@endunless
        <h2 class="tl-h2">Popular names in Bengali</h2>
        <ul class="grid grid-cols-1 gap-x-8 min-[420px]:grid-cols-2 lg:grid-cols-4">
            @foreach ($popular as $en => $bn)
                <li><a href="{{ $url }}?name={{ $en }}" class="group flex min-h-12 items-baseline justify-between gap-3 border-t border-rule py-2.5 text-navy">
                    <span class="font-display group-hover:underline group-hover:underline-offset-4">{{ $en }}</span><b class="font-serif text-xl" lang="bn">{{ $bn }}</b></a></li>
            @endforeach
        </ul>

        @if (\App\Support\NameEnglish::pages()->isNotEmpty())<a href="{{ \App\Support\NameEnglish::url() }}" class="tl-next mt-3">Choosing a name? Bengali baby names with meanings →</a>@endif
        {{-- D359: the second ad, between whole sections, after the reader has their name and the examples --}}
        <x-tool.ad spot="english" />

        <a href="{{ $C::url('english') }}" class="tl-invite">
            <span><b>Want to read Bengali yourself?</b>Hatpakha's free course teaches the whole script with English instructions, a few minutes a day, for children and grown-ups. No account needed.</span>
            <span class="tl-invite-go">How Bengali writing works →</span>
        </a>
        <p class="mt-4"><a href="{{ $C::url('charts/alphabet/print') }}" class="tl-next">Printable alphabet chart →</a></p>
        <p class="tl-about">Common names follow the spelling Bengali newspapers use; any other name is spelt by its sound. Made by <b>Hatpakha</b>, an online literary magazine published since 2012 (ISSN 2321-3035).</p>
    </article>
</x-layouts.app>
