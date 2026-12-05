{{-- A Gitanjali poem's study page: the exact text first, then notes. Ads only after the summary and at the end (never on
     the poem's first screen, never inside the poem). The questions are the page's FAQPage data, word for word. --}}
@php($G = \App\Support\Gitanjali::class)
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[760px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ \App\Support\Url::to('/') }}" class="inline-flex min-h-11 items-center underline">হাতপাখা</a> › <a href="{{ $G::url() }}" class="inline-flex min-h-11 items-center underline">Gitanjali by Tagore</a> › <span>Poem {{ $n }}</span></nav>
        <p class="mt-2 text-sm font-bold uppercase tracking-wide text-red-dark">Gitanjali · Poem {{ $n }} · Rabindranath Tagore</p>
        <h1 class="mt-1 font-display text-4xl font-extrabold leading-tight sm:text-5xl">{{ $p['name'] }}</h1>
        <p class="mt-2 text-ink2">The full poem, with summary, meaning, themes and questions and answers.</p>

        <section aria-label="The poem" class="mt-6 rounded-2xl border-2 border-rule bg-white px-5 py-6 sm:px-8">
            <div class="space-y-4 font-serif text-xl leading-relaxed" data-poem>
                @foreach ($stanzas as $s)
                    <p>{{ $s }}</p>
                @endforeach
            </div>
            <p class="mt-5 border-t border-rule pt-3 text-sm text-ink2">Rabindranath Tagore, <i>Gitanjali (Song Offerings)</i>, poem {{ $n }} (1912).</p>
        </section>

        <nav aria-label="On this page" class="mt-4 flex flex-wrap gap-x-4 text-sm">
            @foreach (['about' => 'About', 'summary' => 'Summary', 'meaning' => 'Line by line', 'themes' => 'Themes', 'devices' => 'Literary devices', 'questions' => 'Questions'] as $id => $label)
                <a href="#{{ $id }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">{{ $label }}</a>
            @endforeach
        </nav>

        <h2 id="about" class="mt-8 font-display text-3xl font-extrabold">About the poem</h2>
        <p class="mt-3 font-serif text-lg leading-relaxed">{{ $p['about'] }}</p>

        <h2 id="summary" class="mt-10 font-display text-3xl font-extrabold">Summary</h2>
        <div class="mt-3 space-y-3 font-serif text-lg leading-relaxed">
            @foreach ($p['summary'] as $para)
                <p>{{ $para }}</p>
            @endforeach
        </div>

        <x-ad-slot spot="english" :height="250" />

        <h2 id="meaning" class="mt-10 font-display text-3xl font-extrabold">Line-by-line meaning</h2>
        <ol class="mt-4 space-y-5">
            @foreach ($p['lines'] as [$line, $meaning])
                <li>
                    <blockquote class="border-l-4 border-sky pl-4 font-serif text-lg italic leading-relaxed text-sky-night">{{ $line }}</blockquote>
                    <p class="mt-2 pl-5 leading-relaxed">{{ $meaning }}</p>
                </li>
            @endforeach
        </ol>

        <h2 id="themes" class="mt-10 font-display text-3xl font-extrabold">Themes</h2>
        <dl class="mt-3 divide-y divide-rule rounded-2xl border-2 border-rule">
            @foreach ($p['themes'] as [$t, $d])
                <div class="p-3"><dt class="font-bold">{{ $t }}</dt><dd class="mt-1 text-ink2">{{ $d }}</dd></div>
            @endforeach
        </dl>

        <h2 id="devices" class="mt-10 font-display text-3xl font-extrabold">Literary devices</h2>
        <dl class="mt-3 divide-y divide-rule rounded-2xl border-2 border-rule">
            @foreach ($p['devices'] as [$t, $d])
                <div class="p-3"><dt class="font-bold">{{ $t }}</dt><dd class="mt-1 text-ink2">{{ $d }}</dd></div>
            @endforeach
        </dl>

        <h2 id="questions" class="mt-10 font-display text-3xl font-extrabold">Questions and answers</h2>
        <div class="mt-4 space-y-5">
            @foreach ($p['qa'] as [$q, $a])
                <div><h3 class="font-display text-xl font-extrabold leading-snug">{{ $q }}</h3><p class="mt-1 font-serif text-lg leading-relaxed">{{ $a }}</p></div>
            @endforeach
        </div>

        <x-ad-slot spot="english" :height="250" />

        <nav aria-label="More poems" class="mt-8 grid gap-3 sm:grid-cols-2">
            @if ($prev)
                <a href="{{ $G::url($G::POEMS[$prev]['slug']) }}" class="flex min-h-11 flex-col rounded-2xl border-2 border-rule bg-white p-4 hover:border-navy" rel="prev">
                    <span class="text-sm text-ink2">← Previous: poem {{ $prev }}</span><b class="font-display text-lg">{{ $G::POEMS[$prev]['name'] }}</b></a>
            @else
                <span class="hidden sm:block"></span>
            @endif
            @if ($next)
                <a href="{{ $G::url($G::POEMS[$next]['slug']) }}" class="flex min-h-11 flex-col rounded-2xl border-2 border-rule bg-white p-4 text-right hover:border-navy" rel="next">
                    <span class="text-sm text-ink2">Next: poem {{ $next }} →</span><b class="font-display text-lg">{{ $G::POEMS[$next]['name'] }}</b></a>
            @endif
        </nav>
        <p class="mt-4"><a href="{{ $G::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">All Gitanjali poems →</a></p>
    </article>
</x-layouts.app>
