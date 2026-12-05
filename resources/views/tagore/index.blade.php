{{-- Gitanjali study pages: the hub. Facts only where they are well known; the list is every poem with a page. One ad, after the list. --}}
@php($G = \App\Support\Gitanjali::class)
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[860px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ \App\Support\Url::to('/') }}" class="inline-flex min-h-11 items-center underline">হাতপাখা</a> › <span>Gitanjali by Tagore</span></nav>
        <p class="mt-2 text-sm font-bold uppercase tracking-wide text-red-dark">Rabindranath Tagore · Study notes</p>
        <h1 class="mt-1 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Gitanjali: Tagore’s poems in English</h1>
        <div class="mt-4 max-w-[62ch] space-y-3 font-serif text-lg leading-relaxed">
            <p><i>Gitanjali (Song Offerings)</i> is a book of 103 short prose poems by Rabindranath Tagore (1861–1941). Tagore translated them into English himself, from his own Bengali poems and songs: the book calls them “prose translations made by the author from the original Bengali”.</p>
            <p>It was published in London in 1912 by the India Society, with an introduction by the poet W. B. Yeats. In 1913 Tagore received the Nobel Prize in Literature.</p>
            <p>The poems in the book have numbers, not titles, so each is known by its first line. Below are the poems people look for most, each with the full text, a summary in simple English, the meaning line by line, themes and literary devices, and questions and answers of the kind asked in school.</p>
        </div>

        <h2 class="mt-10 font-display text-3xl font-extrabold">The poems</h2>
        <ol class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($poems as $n => $p)
                <li><a href="{{ $G::url($p['slug']) }}" class="flex h-full min-h-11 flex-col rounded-2xl border-2 border-rule bg-white p-4 hover:border-navy">
                    <span class="text-sm font-bold text-red-dark">Poem {{ $n }}</span>
                    <b class="font-display text-xl leading-snug">{{ $p['name'] }} →</b>
                    <span class="mt-1 font-serif text-ink2">{{ $p['first'] }}</span></a></li>
            @endforeach
        </ol>

        <x-ad-slot spot="english" :height="250" />

        <p class="mt-6 max-w-[62ch] text-sm text-ink2">The poems are given exactly as in the 1912 English text, from Project Gutenberg’s edition of <i>Gitanjali</i> (eBook #7164), where all 103 poems can be read: <a href="https://www.gutenberg.org/ebooks/7164" class="underline" rel="noopener">gutenberg.org/ebooks/7164</a>. The book’s lines run on like prose; here each stanza is one paragraph.</p>
    </article>
</x-layouts.app>
