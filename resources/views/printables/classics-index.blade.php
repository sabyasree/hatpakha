{{-- D393/D433: the classics hub (/classic-poems-and-stories/), set as the contents page of a book: every written study page,
     poems then short stories, each with its year, author and first line. Facts only from the pages' own data. Ads: the
     guide's and the questions' own spots, after the lists. Look: resources/css/tools/classics.css (loaded by classic-quiz.js,
     which does nothing else here). --}}
@php
    $C = \App\Support\Classics::class;
    $first = function (array $p): string {
        $b = \App\Support\Classics::blocks($p['text'])[0] ?? '';
        $line = $p['kind'] === 'poem' ? strtok($b, "\n") : (preg_match('/^.+?(?<!Mrs)(?<!Mr)(?<!Dr)(?<!St)[.!?](?=\s|$)/su', preg_replace('/\s+/', ' ', $b), $m) ? $m[0] : $b);

        return \Illuminate\Support\Str::limit(str_replace('--', '—', trim($line)), 120);
    };
    $groups = ['poem' => 'Poems', 'story' => 'Short stories'];
    $count = fn ($k) => count(array_filter($pages, fn ($p) => $p['kind'] === $k));
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="classic-quiz" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['crumbs' => [['Hatpakha', \App\Support\Url::to('/')], ['Free Printables', \App\Support\Printables::url()], [$tool['short'], \App\Support\Printables::url($slug)]],
            'h1' => $tool['name'], 'h1More' => 'Summaries, Analysis and Quizzes',
            'lead' => 'Poems and stories taught in American schools, each with the full text and a study guide you can print.',
            'facts' => [[$count('poem').' poems', 'and '.$count('story').' short stories'], ['Full text', 'public domain'], ['Free', 'worksheet and answer key']]])

        <p class="cl-intro">Each page has the full text, copied word for word from a public-domain edition, then a summary in plain English, the meaning line by line, themes, literary devices, questions and answers, and a quiz. Every page prints as a worksheet with an answer key.</p>

        @foreach ($groups as $kind => $label)
            @php($list = array_values(array_filter($pages, fn ($p) => $p['kind'] === $kind)))
            @if ($list)
                <h2 class="tl-h2" id="{{ $kind === 'poem' ? 'poems' : 'stories' }}">{{ $label }}</h2>
                <ul class="cl-toc">
                    @foreach ($list as $p)
                        <li><a href="{{ $C::url($p['slug']) }}">
                            <span class="cl-year" aria-hidden="true">{{ $p['year'] }}</span>
                            <b>{{ $p['title'] }}</b>
                            <span class="cl-by">{{ $p['author'] }}, {{ $p['kind'] === 'poem' ? 'poem' : 'short story' }}</span>
                            <q>{{ $first($p) }}</q></a></li>
                    @endforeach
                </ul>
            @endif
        @endforeach
        <ul class="cl-what" aria-label="On every page">
            <li>Full text</li><li>Summary</li><li>Line-by-line meaning</li><li>Themes and devices</li><li>Questions and answers</li><li>Quiz</li><li>Printable worksheet</li>
        </ul>

        @include('printables.partials.guide', ['h1' => $tool['name']])
        @include('printables.partials.faq')
    </article>
</x-layouts.app>
