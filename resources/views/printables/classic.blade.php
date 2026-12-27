{{-- D393/D433: a classic poem's or short story's study page (data: resources/classics/{slug}.php, App\Support\Classics), set
     for reading: the work first, as a page of a book, then the notes in a calm serif column, a quiz and a printable
     worksheet; a contents rail beside it on wide screens (this page's parts, then every written work). Ads only after the
     summary and at the end: never on the first screen, never inside the text (as on the Gitanjali pages). The questions are
     the page's FAQPage data, word for word. A plain-text "--" in a source is shown as a dash "—"; nothing else in the text
     is changed. Look: resources/css/tools/classics.css (loaded by resources/js/tools/classic-quiz.js). --}}
@php
    $C = \App\Support\Classics::class;
    $poem = $p['kind'] === 'poem';
    $show = fn (string $s) => str_replace('--', '—', $s);
    $L = ['A', 'B', 'C', 'D'];
    $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', \App\Support\Printables::url()], ['Classics', \App\Support\Printables::url('classic-poems-and-stories')], [$p['title'], $C::url($p['slug'])]];
    $sections = ['text' => $poem ? 'The poem' : 'The story', 'about' => 'About', 'summary' => 'Summary', 'meaning' => $poem ? 'Line by line' : 'Key passages']
        + ($p['characters'] ?? [] ? ['characters' => 'Characters'] : [])
        + ['themes' => 'Themes', 'devices' => 'Literary devices', 'questions' => 'Questions', 'quiz' => 'Quiz', 'worksheet' => 'Printable worksheet'];
    $works = array_map(fn ($s) => array_merge([$s], \App\Support\Classics::LIST[$s]), $C::slugs());
    $h1 = $p['title'].': Summary and Analysis';
    $lead = 'The full '.($poem ? 'poem' : 'short story').', with a summary, '.($poem ? 'line-by-line meaning' : 'key passages explained').', themes, literary devices, questions and answers, and a quiz with a printable answer key.';
    $n = 0;
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => 'classic-poems-and-stories'])
    <article class="tl-page" data-tool="classic-quiz" lang="en">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" :h1="$h1" :lead="$lead">
            <p class="cl-kicker">{{ $poem ? 'Poem' : 'Short story' }} · {{ $p['author'] }} · {{ $p['year'] }}</p>
        </x-tool.head>

        <div class="cl-layout">
            <aside class="cl-rail" aria-label="Contents">
                <nav aria-labelledby="cl-on-h">
                    <h2 id="cl-on-h">On this page</h2>
                    <ul class="cl-on" data-cl-on>
                        @foreach ($sections as $id => $label)
                            <li><a href="#{{ $id }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
                <nav class="cl-works" aria-labelledby="cl-works-h">
                    <h2 id="cl-works-h">All the classics</h2>
                    <ul>
                        @foreach ($works as [$s, $title, $author])
                            <li><a href="{{ $C::url($s) }}" @if ($s === $p['slug']) aria-current="page" @endif>{{ $title }}<small>{{ $author }}</small></a></li>
                        @endforeach
                    </ul>
                </nav>
            </aside>

            <div class="cl-main">
                <section id="text" aria-label="The {{ $poem ? 'poem' : 'story' }}" class="cl-book">
                    <h2>{{ $p['title'] }}</h2>
                    <p class="cl-byline">by {{ $p['author'] }}</p>
                    <span class="cl-orn" aria-hidden="true"></span>
                    @if ($poem)
                        <div class="cl-poem" data-text>
                            @foreach ($blocks as $stanza)
                                <p>
                                    @foreach (explode("\n", $stanza) as $line)
                                        @php($n++)
                                        <span @if ($n % 5 === 0) data-n="{{ $n }}" @endif>{{ $show(trim($line)) }}</span>
                                    @endforeach
                                </p>
                            @endforeach
                        </div>
                    @else
                        <div class="cl-prose" data-text>
                            @foreach ($blocks as $para)
                                <p>{{ $show(preg_replace('/\s*\n\s*/', ' ', $para)) }}</p>
                            @endforeach
                        </div>
                    @endif
                    <p class="cl-source">{{ $p['author'] }}, “{{ $p['title'] }}” ({{ $p['year'] }}). Text: {{ $p['source'] }}. Published before 1931, so it is in the public domain in the United States.@if (! empty($p['note'])) {{ $p['note'] }}@endif</p>
                </section>

                <h2 id="about" class="tl-h2">About the {{ $poem ? 'poem' : 'story' }}</h2>
                <div class="cl-read"><p>{{ $p['about'] }}</p></div>

                <h2 id="summary" class="tl-h2">Summary</h2>
                <div class="cl-read">
                    @foreach ($p['summary'] as $para)
                        <p>{{ $para }}</p>
                    @endforeach
                </div>

                <x-tool.ad spot="english" />

                <h2 id="meaning" class="tl-h2">{{ $poem ? 'Line-by-line meaning' : 'Key passages explained' }}</h2>
                <ol class="cl-lines">
                    @foreach ($p['lines'] as [$line, $meaning])
                        <li>
                            <blockquote>{{ $show($line) }}</blockquote>
                            <p>{{ $meaning }}</p>
                        </li>
                    @endforeach
                </ol>

                @if ($p['characters'] ?? [])
                    <h2 id="characters" class="tl-h2">Characters</h2>
                    <dl class="cl-dl">
                        @foreach ($p['characters'] as [$t, $d])
                            <div><dt>{{ $t }}</dt><dd>{{ $d }}</dd></div>
                        @endforeach
                    </dl>
                @endif

                <h2 id="themes" class="tl-h2">Themes</h2>
                <dl class="cl-dl">
                    @foreach ($p['themes'] as [$t, $d])
                        <div><dt>{{ $t }}</dt><dd>{{ $d }}</dd></div>
                    @endforeach
                </dl>

                <h2 id="devices" class="tl-h2">Literary devices</h2>
                <dl class="cl-dl">
                    @foreach ($p['devices'] as [$t, $d])
                        <div><dt>{{ $t }}</dt><dd>{{ $show($d) }}</dd></div>
                    @endforeach
                </dl>

                <h2 id="questions" class="tl-h2">Questions and answers</h2>
                <div class="cl-qa">
                    @foreach ($p['qa'] as [$q, $a])
                        <div><h3 class="text-lg">{{ $q }}</h3><p>{{ $a }}</p></div>
                    @endforeach
                </div>

                {{-- the quiz: classic-quiz.js enables the choices; without it, the answers are in the <details> below --}}
                <section id="quiz" aria-labelledby="quiz-h">
                    <h2 id="quiz-h" class="tl-h2">Quiz</h2>
                    <p class="cl-score" data-score aria-live="polite">{{ count($p['quiz']) }} questions. Choose an answer for each.</p>
                    <ol class="cl-quiz" data-quiz>
                        @foreach ($p['quiz'] as $i => [$q, $choices, $answer, $why])
                            <li data-q data-answer="{{ $answer }}">
                                <p class="cl-q"><span>{{ $i + 1 }}</span>{{ $q }}</p>
                                <div class="cl-choices" role="group" aria-label="Choices for question {{ $i + 1 }}">
                                    @foreach ($choices as $c => $choice)
                                        <button type="button" data-choice="{{ $c }}" disabled><b>{{ $L[$c] }}</b><span>{{ $choice }}</span></button>
                                    @endforeach
                                </div>
                                <p class="cl-why" data-feedback hidden><b data-verdict></b>{{ $why }}</p>
                            </li>
                        @endforeach
                    </ol>
                    <div class="cl-done" data-done hidden>
                        <p data-done-text></p>
                        <button type="button" data-again>Try again</button>
                    </div>
                    <details class="cl-key" data-key>
                        <summary>Show the answers</summary>
                        <ol>
                            @foreach ($p['quiz'] as $i => [$q, $choices, $answer, $why])
                                <li><b>{{ $L[$answer] }}. {{ $choices[$answer] }}</b> {{ $why }}</li>
                            @endforeach
                        </ol>
                    </details>
                </section>

                <section id="worksheet" class="cl-sheet print:hidden" aria-labelledby="worksheet-h">
                    <div class="cl-mini" aria-hidden="true"><i class="k"></i><i class="t"></i><i></i><i></i><i></i><i class="s"></i><i></i><i></i><i></i><i class="s"></i><i></i><i></i></div>
                    <div>
                        <h2 id="worksheet-h" class="tl-h2">Printable worksheet</h2>
                        <p>The questions and the quiz on one worksheet, with lines to write on, and the answer key on a separate page.</p>
                        <div class="cl-actions">
                            <x-tool.segmented name="cl-paper" label="Paper" :options="['letter' => 'US Letter', 'a4' => 'A4']" value="letter" data-paper />
                            <x-tool.print-button data-print><span>Print questions and answer key</span></x-tool.print-button>
                        </div>
                    </div>
                </section>

                <x-tool.season />

                {{-- what gets printed (classic-quiz.js prints only this): the site's fonts, lines to write on, the key on its own page --}}
                <div class="hidden print:block" data-worksheet>
                    <div class="cl-ws hp-credit-pages">   {{-- D522: a worksheet runs over two or three sheets; the address is in the margin of each --}}
                        <div class="cl-ws-page">
                            <div class="cl-ws-head">
                                <div><div class="cl-ws-kick">Worksheet · {{ $poem ? 'Poem' : 'Short story' }}</div><div class="cl-ws-title">{{ $p['title'] }}</div><div class="cl-ws-by">by {{ $p['author'] }} ({{ $p['year'] }})</div></div>
                                <div class="cl-ws-who"><span>Name</span><span>Date</span></div>
                            </div>
                            <p class="cl-ws-part">Part 1. Answer in your own words.</p>
                            <ol>
                                @foreach ($p['qa'] as $i => [$q, $a])
                                    <li><span class="n">{{ $i + 1 }}</span>{{ $q }}
                                        @for ($k = 0; $k < 3; $k++)<span class="wl"></span>@endfor
                                    </li>
                                @endforeach
                            </ol>
                            <p class="cl-ws-part">Part 2. Circle the best answer.</p>
                            <ol>
                                @foreach ($p['quiz'] as $i => [$q, $choices])
                                    <li><span class="n">{{ $i + 1 }}</span>{{ $q }}
                                        <span class="ch">@foreach ($choices as $c => $choice)<span>{{ $L[$c] }}. {{ $choice }}</span>@endforeach</span>
                                    </li>
                                @endforeach
                            </ol>
                            <p class="cl-ws-foot">Free worksheet from hatpakha.com · {{ $C::url($p['slug']) }}</p>
                        </div>
                        <div class="cl-ws-page cl-ws-key">
                            <div class="cl-ws-head"><div><div class="cl-ws-kick">Answer key</div><div class="cl-ws-title">{{ $p['title'] }}</div><div class="cl-ws-by">by {{ $p['author'] }}</div></div></div>
                            <p class="cl-ws-part">Part 1 <small>(sample answers)</small></p>
                            <ol>
                                @foreach ($p['qa'] as $i => [$q, $a])
                                    <li><span class="n">{{ $i + 1 }}</span><b>{{ $q }}</b> {{ $a }}</li>
                                @endforeach
                            </ol>
                            <p class="cl-ws-part">Part 2</p>
                            <ol>
                                @foreach ($p['quiz'] as $i => [$q, $choices, $answer, $why])
                                    <li><span class="n">{{ $i + 1 }}</span><b>{{ $L[$answer] }}</b> ({{ $choices[$answer] }}). {{ $why }}</li>
                                @endforeach
                            </ol>
                            <p class="cl-ws-foot">Free worksheet from hatpakha.com · {{ $C::url($p['slug']) }}</p>
                        </div>
                    </div>
                </div>

                <x-tool.ad spot="english" />

                <nav aria-label="More classics" class="cl-next">
                    @if ($prev)
                        <a href="{{ $C::url($prev['slug']) }}" rel="prev"><span>← Previous</span><b>{{ $prev['title'] }}</b><small>{{ $prev['author'] }}</small></a>
                    @endif
                    @if ($next)
                        <a href="{{ $C::url($next['slug']) }}" rel="next"><span>Next →</span><b>{{ $next['title'] }}</b><small>{{ $next['author'] }}</small></a>
                    @endif
                </nav>
                <a href="{{ \App\Support\Printables::url('classic-poems-and-stories') }}" class="cl-all">All classic poems and stories →</a>
                @include('printables.partials.about')
            </div>
        </div>
    </article>
</x-layouts.app>
