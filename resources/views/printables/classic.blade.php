{{-- D393: a classic poem's or short story's study page (data: resources/classics/{slug}.php, App\Support\Classics).
     The exact text first, then notes, a quiz and a printable worksheet. Ads only after the summary and at the end: never on
     the first screen, never inside the text (as on the Gitanjali pages). The questions are the page's FAQPage data, word for
     word. A plain-text "--" in a source is shown as a dash "—"; nothing else in the text is changed. --}}
@php
    $C = \App\Support\Classics::class;
    $poem = $p['kind'] === 'poem';
    $show = fn (string $s) => str_replace('--', '—', $s);
    $L = ['A', 'B', 'C', 'D'];
    $crumbs = [['Hatpakha', \App\Support\Url::to('/')], ['Free Printables', \App\Support\Printables::url()], ['Classics', \App\Support\Printables::url('classic-poems-and-stories')], [$p['title'], $C::url($p['slug'])]];
    $sections = ['about' => 'About', 'summary' => 'Summary', 'meaning' => $poem ? 'Line by line' : 'Key passages']
        + ($p['characters'] ?? [] ? ['characters' => 'Characters'] : [])
        + ['themes' => 'Themes', 'devices' => 'Literary devices', 'questions' => 'Questions', 'quiz' => 'Quiz', 'worksheet' => 'Printable worksheet'];
    $n = 0;
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => 'classic-poems-and-stories'])
    <article class="relative mx-auto max-w-[780px] px-5 py-6" data-tool="classic-quiz" lang="en">
        <x-side-ad />
        @include('printables.partials.head', ['crumbs' => $crumbs, 'h1' => $p['title'].': Summary and Analysis',
            'lead' => 'The full '.($poem ? 'poem' : 'short story').', with a summary, '.($poem ? 'line-by-line meaning' : 'key passages explained').', themes, literary devices, questions and answers, and a quiz with a printable answer key.'])
        <p class="mt-2 text-sm font-bold uppercase tracking-wide text-red-dark">{{ $poem ? 'Poem' : 'Short story' }} · {{ $p['author'] }} · {{ $p['year'] }}</p>

        <nav aria-label="On this page" class="mt-3 flex flex-wrap gap-x-4 text-sm">
            @foreach ($sections as $id => $label)
                <a href="#{{ $id }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">{{ $label }}</a>
            @endforeach
        </nav>

        <section aria-label="The {{ $poem ? 'poem' : 'story' }}" class="mt-4 rounded-2xl border-2 border-rule bg-white px-4 py-6 sm:px-8">
            <h2 class="font-display text-2xl font-extrabold">{{ $p['title'] }}</h2>
            <p class="text-ink2">by {{ $p['author'] }}</p>
            @if ($poem)
                <div class="mt-5 space-y-5 pl-6 font-serif text-[1.0625rem] leading-relaxed sm:pl-8 sm:text-xl" data-text>
                    @foreach ($blocks as $stanza)
                        <p>
                            @foreach (explode("\n", $stanza) as $line)
                                @php($n++)
                                <span class="relative block pl-4 -indent-4 before:absolute before:-left-6 sm:before:-left-8 before:top-[0.35em] before:indent-0 before:font-sans before:text-xs before:text-ink2 before:content-[attr(data-n)]" @if ($n % 5 === 0) data-n="{{ $n }}" @endif>{{ $show(trim($line)) }}</span>
                            @endforeach
                        </p>
                    @endforeach
                </div>
            @else
                <div class="mt-5 space-y-4 font-serif text-lg leading-relaxed" data-text>
                    @foreach ($blocks as $para)
                        <p>{{ $show(preg_replace('/\s*\n\s*/', ' ', $para)) }}</p>
                    @endforeach
                </div>
            @endif
            <p class="mt-5 border-t border-rule pt-3 text-sm text-ink2">{{ $p['author'] }}, “{{ $p['title'] }}” ({{ $p['year'] }}). Text: {{ $p['source'] }}. Published before 1931, so it is in the public domain in the United States.@if (! empty($p['note'])) {{ $p['note'] }}@endif</p>
        </section>

        <h2 id="about" class="mt-10 font-display text-3xl font-extrabold">About the {{ $poem ? 'poem' : 'story' }}</h2>
        <p class="mt-3 font-serif text-lg leading-relaxed">{{ $p['about'] }}</p>

        <h2 id="summary" class="mt-10 font-display text-3xl font-extrabold">Summary</h2>
        <div class="mt-3 space-y-3 font-serif text-lg leading-relaxed">
            @foreach ($p['summary'] as $para)
                <p>{{ $para }}</p>
            @endforeach
        </div>

        <x-ad-slot spot="english" :height="250" />

        <h2 id="meaning" class="mt-10 font-display text-3xl font-extrabold">{{ $poem ? 'Line-by-line meaning' : 'Key passages explained' }}</h2>
        <ol class="mt-4 space-y-5">
            @foreach ($p['lines'] as [$line, $meaning])
                <li>
                    <blockquote class="border-l-4 border-sky pl-4 font-serif text-lg italic leading-relaxed text-sky-night">{{ $show($line) }}</blockquote>
                    <p class="mt-2 pl-5 leading-relaxed">{{ $meaning }}</p>
                </li>
            @endforeach
        </ol>

        @if ($p['characters'] ?? [])
            <h2 id="characters" class="mt-10 font-display text-3xl font-extrabold">Characters</h2>
            <dl class="mt-3 divide-y divide-rule rounded-2xl border-2 border-rule bg-white">
                @foreach ($p['characters'] as [$t, $d])
                    <div class="p-3"><dt class="font-bold">{{ $t }}</dt><dd class="mt-1 text-ink2">{{ $d }}</dd></div>
                @endforeach
            </dl>
        @endif

        <h2 id="themes" class="mt-10 font-display text-3xl font-extrabold">Themes</h2>
        <dl class="mt-3 divide-y divide-rule rounded-2xl border-2 border-rule bg-white">
            @foreach ($p['themes'] as [$t, $d])
                <div class="p-3"><dt class="font-bold">{{ $t }}</dt><dd class="mt-1 text-ink2">{{ $d }}</dd></div>
            @endforeach
        </dl>

        <h2 id="devices" class="mt-10 font-display text-3xl font-extrabold">Literary devices</h2>
        <dl class="mt-3 divide-y divide-rule rounded-2xl border-2 border-rule bg-white">
            @foreach ($p['devices'] as [$t, $d])
                <div class="p-3"><dt class="font-bold">{{ $t }}</dt><dd class="mt-1 text-ink2">{{ $show($d) }}</dd></div>
            @endforeach
        </dl>

        <h2 id="questions" class="mt-10 font-display text-3xl font-extrabold">Questions and answers</h2>
        <div class="mt-4 space-y-5 [&_h3]:font-bold">
            @foreach ($p['qa'] as [$q, $a])
                <div><h3 class="text-lg">{{ $q }}</h3><p class="mt-1 font-serif text-lg leading-relaxed">{{ $a }}</p></div>
            @endforeach
        </div>

        {{-- the quiz: classic-quiz.js enables the choices; without it, the answers are in the <details> below --}}
        <section id="quiz" aria-labelledby="quiz-h" class="mt-10 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6">
            <h2 id="quiz-h" class="font-display text-3xl font-extrabold">Quiz</h2>
            <p class="mt-1 text-ink2" data-score aria-live="polite">{{ count($p['quiz']) }} questions. Choose an answer for each.</p>
            <ol class="mt-4 space-y-6" data-quiz>
                @foreach ($p['quiz'] as $i => [$q, $choices, $answer, $why])
                    <li data-q data-answer="{{ $answer }}">
                        <p class="font-bold leading-snug">{{ $i + 1 }}. {{ $q }}</p>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2" role="group" aria-label="Choices for question {{ $i + 1 }}">
                            @foreach ($choices as $c => $choice)
                                <button type="button" data-choice="{{ $c }}" disabled
                                        class="flex min-h-11 items-center gap-2 rounded-2xl border-2 border-rule bg-white px-3 py-2 text-left hover:enabled:border-navy data-[state=off]:opacity-60 data-[state=right]:border-navy data-[state=right]:bg-sky-tint data-[state=wrong]:border-red data-[state=wrong]:bg-peach-light">
                                    <b class="shrink-0 text-red-dark">{{ $L[$c] }}.</b><span>{{ $choice }}</span></button>
                            @endforeach
                        </div>
                        <p class="mt-2 rounded-2xl bg-paper p-3 leading-relaxed" data-feedback hidden><b data-verdict></b>{{ $why }}</p>
                    </li>
                @endforeach
            </ol>
            <div class="mt-6 rounded-2xl bg-sky-tint p-4 text-center" data-done hidden>
                <p class="font-display text-2xl font-extrabold text-sky-night" data-done-text></p>
                <button type="button" data-again class="mt-3 min-h-11 rounded-full border-2 border-navy bg-white px-5 font-bold">Try again</button>
            </div>
            <details class="mt-6" data-key>
                <summary class="flex min-h-11 cursor-pointer items-center font-bold text-sky-night underline">Show the answers</summary>
                <ol class="mt-2 space-y-2">
                    @foreach ($p['quiz'] as $i => [$q, $choices, $answer, $why])
                        <li>{{ $i + 1 }}. <b>{{ $L[$answer] }}. {{ $choices[$answer] }}</b> {{ $why }}</li>
                    @endforeach
                </ol>
            </details>
        </section>

        <section id="worksheet" class="mt-8 rounded-2xl border-2 border-rule bg-white p-4 print:hidden">
            <h2 class="font-display text-2xl font-extrabold">Printable worksheet</h2>
            <p class="mt-1 leading-relaxed text-ink2">The questions and the quiz on one worksheet, with space to write, and the answer key on a separate page.</p>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <button type="button" data-print class="min-h-11 rounded-full bg-red px-5 font-extrabold text-white">Print questions and answer key</button>
                <label class="flex min-h-11 items-center gap-2 text-sm font-bold">Paper
                    <select data-paper class="min-h-11 rounded-full border-2 border-navy bg-white px-3"><option value="letter">US Letter</option><option value="a4">A4</option></select></label>
            </div>
        </section>

        {{-- what gets printed (classic-quiz.js prints only this): plain black on white --}}
        <div class="hidden font-serif text-[11.5pt] leading-snug text-navy print:block" data-worksheet>
            <div>
                <p class="text-[9pt] uppercase tracking-wide">Worksheet</p>
                <p class="text-[18pt] font-bold leading-tight">{{ $p['title'] }}</p>
                <p>by {{ $p['author'] }} ({{ $p['year'] }})</p>
                <p class="mt-3 flex gap-6"><span class="flex-1 border-b border-navy pb-1">Name:</span><span class="w-[45mm] border-b border-navy pb-1">Date:</span></p>
                <p class="mt-5 text-[13pt] font-bold">Part 1. Answer in your own words.</p>
                <ol class="mt-1">
                    @foreach ($p['qa'] as $i => [$q, $a])
                        <li class="mt-3 break-inside-avoid">{{ $i + 1 }}. {{ $q }}
                            @for ($k = 0; $k < 3; $k++)<span class="block h-[8mm] border-b border-ink2"></span>@endfor
                        </li>
                    @endforeach
                </ol>
                <p class="mt-6 text-[13pt] font-bold break-after-avoid">Part 2. Circle the best answer.</p>
                <ol class="mt-1">
                    @foreach ($p['quiz'] as $i => [$q, $choices])
                        <li class="mt-3 break-inside-avoid">{{ $i + 1 }}. {{ $q }}
                            <span class="mt-1 grid grid-cols-2 gap-x-4 pl-4">
                                @foreach ($choices as $c => $choice)<span>{{ $L[$c] }}. {{ $choice }}</span>@endforeach
                            </span>
                        </li>
                    @endforeach
                </ol>
                <p class="mt-6 border-t border-ink2 pt-1 text-[8.5pt] text-ink2">Free worksheet from hatpakha.com · {{ $C::url($p['slug']) }}</p>
            </div>
            <div class="break-before-page">
                <p class="text-[9pt] uppercase tracking-wide">Answer key</p>
                <p class="text-[16pt] font-bold leading-tight">{{ $p['title'] }}, by {{ $p['author'] }}</p>
                <p class="mt-4 text-[13pt] font-bold">Part 1</p>
                <ol class="mt-1 space-y-2">
                    @foreach ($p['qa'] as $i => [$q, $a])
                        <li class="break-inside-avoid"><b>{{ $i + 1 }}. {{ $q }}</b> {{ $a }}</li>
                    @endforeach
                </ol>
                <p class="mt-4 text-[13pt] font-bold">Part 2</p>
                <ol class="mt-1 space-y-1">
                    @foreach ($p['quiz'] as $i => [$q, $choices, $answer, $why])
                        <li class="break-inside-avoid"><b>{{ $i + 1 }}. {{ $L[$answer] }}</b> ({{ $choices[$answer] }}). {{ $why }}</li>
                    @endforeach
                </ol>
                <p class="mt-6 border-t border-ink2 pt-1 text-[8.5pt] text-ink2">Free worksheet from hatpakha.com · {{ $C::url($p['slug']) }}</p>
            </div>
        </div>

        <x-ad-slot spot="english" :height="250" />

        <nav aria-label="More classics" class="mt-8 grid gap-3 sm:grid-cols-2">
            @if ($prev)
                <a href="{{ $C::url($prev['slug']) }}" class="flex min-h-11 flex-col rounded-2xl border-2 border-rule bg-white p-4 hover:border-navy" rel="prev">
                    <span class="text-sm text-ink2">← Previous</span><b class="font-display text-lg">{{ $prev['title'] }}</b><span class="text-sm text-ink2">{{ $prev['author'] }}</span></a>
            @else
                <span class="hidden sm:block"></span>
            @endif
            @if ($next)
                <a href="{{ $C::url($next['slug']) }}" class="flex min-h-11 flex-col rounded-2xl border-2 border-rule bg-white p-4 text-right hover:border-navy" rel="next">
                    <span class="text-sm text-ink2">Next →</span><b class="font-display text-lg">{{ $next['title'] }}</b><span class="text-sm text-ink2">{{ $next['author'] }}</span></a>
            @endif
        </nav>
        <p class="mt-4"><a href="{{ \App\Support\Printables::url('classic-poems-and-stories') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">All classic poems and stories →</a></p>
        @include('printables.partials.about')
    </article>
</x-layouts.app>
