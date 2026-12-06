{{-- D393: the classics hub (/classic-poems-and-stories/): every written study page, poems then short stories, each with
     its first line. Facts only from the pages' own data. Ads: the guide's and the questions' own spots, after the lists. --}}
@php
    $C = \App\Support\Classics::class;
    $first = function (array $p): string {
        $b = \App\Support\Classics::blocks($p['text'])[0] ?? '';
        $line = $p['kind'] === 'poem' ? strtok($b, "\n") : (preg_match('/^.+?[.!?](?=\s|$)/su', preg_replace('/\s+/', ' ', $b), $m) ? $m[0] : $b);

        return \Illuminate\Support\Str::limit(str_replace('--', '—', trim($line)), 120);
    };
    $groups = ['poem' => 'Poems', 'story' => 'Short stories'];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['crumbs' => [['Hatpakha', \App\Support\Url::to('/')], ['Free Printables', \App\Support\Printables::url()], [$tool['short'], \App\Support\Printables::url($slug)]]])
        <p class="mt-3 max-w-[70ch] font-serif text-lg leading-relaxed">Each page has the full text, copied word for word from a public-domain edition, then a summary in plain English, the meaning line by line, themes, literary devices, questions and answers, and a quiz. Every page prints as a worksheet with an answer key.</p>

        @foreach ($groups as $kind => $label)
            @php($list = array_values(array_filter($pages, fn ($p) => $p['kind'] === $kind)))
            @if ($list)
                <h2 class="mt-10 font-display text-3xl font-extrabold">{{ $label }}</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($list as $p)
                        <li><a href="{{ $C::url($p['slug']) }}" class="flex h-full min-h-11 flex-col rounded-2xl border-2 border-navy bg-white p-4 hover:bg-paper">
                            <b class="font-display text-xl leading-snug">{{ $p['title'] }} →</b>
                            <span class="text-sm font-bold text-red-dark">{{ $p['author'] }} · {{ $p['year'] }}</span>
                            <span class="mt-1 font-serif text-ink2">“{{ $first($p) }}”</span></a></li>
                    @endforeach
                </ul>
            @endif
        @endforeach

        @include('printables.partials.guide')
        @include('printables.partials.faq')
    </article>
</x-layouts.app>
