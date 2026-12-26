{{-- D453: one picked entry of পাঠকের কলম on its own page, made to be shared: the words large, the picture card and
     every way to send it, "ভালো লাগল", and the ways on (all the picks, the talk in the adda, this week's theme). --}}
@php
    use App\Models\ReaderPrompt;
    use App\Support\Bn;
    use App\Support\Url;
    $path = '/kolom/'.$prompt->slug.'/'.$e->id.'/';
    $text = '“'.\Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $e->body), 300).'” — '.$e->shownName()."\n".'হাতপাখার পাঠকের কলম: '.$e->url();
    $open = $current && $current->isOpen();
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('kolom')">
    <div class="mx-auto max-w-[720px] px-4 pb-16 pt-5 sm:px-5">
        <nav aria-label="অবস্থান"><a href="{{ $prompt->url() }}" class="inline-flex min-h-12 items-center text-lg font-bold text-sky-night hover:text-red">← পাঠকের কলম: সব বাছাই</a></nav>
        <p class="mt-2 text-lg font-bold text-red-dark">{{ ReaderPrompt::KINDS[$prompt->kind] }} · {{ Bn::date($prompt->published_at) }}</p>
        <h1 class="font-serif text-3xl font-extrabold leading-tight">{{ $prompt->title }}</h1>

        <article class="mt-5 rounded-3xl border-2 border-navy bg-peach-light p-6 shadow-[4px_4px_0_#CB1B32]" data-kolom-entry="{{ $e->id }}">
            <p class="whitespace-pre-line font-serif text-2xl leading-[1.8]"><span class="text-red" aria-hidden="true">“</span>{{ trim($e->body) }}<span class="text-red" aria-hidden="true">”</span></p>
            <p class="mt-4 text-xl font-bold">— {{ $e->shownName() }}</p>
            <div class="mt-3">@include('adda._like', ['action' => Url::to('/kolom/bhalo/'.$e->id), 'count' => (int) $e->likes, 'on' => in_array($e->id, $liked, true), 'own' => auth()->check() && $e->user_id === auth()->id(), 'next' => $path])</div>
        </article>

        <section class="mt-6" aria-labelledby="share-h">
            <h2 id="share-h" class="font-display text-2xl font-extrabold">বন্ধু আর পরিবারকে দেখান</h2>
            <div class="mt-3 grid gap-2 text-lg font-bold sm:grid-cols-3">
                @include('partials.kolom-share-button', ['e' => $e, 'theme' => $prompt->title])
                <a href="{{ \App\Support\ShareTags::whatsapp($text, 'kolom') }}" target="_blank" rel="noopener" class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy bg-white px-4">WhatsApp-এ পাঠান</a>
                <a href="{{ \App\Support\ShareTags::facebook($e->url()) }}" target="_blank" rel="noopener" class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy bg-white px-4">Facebook-এ শেয়ার</a>
            </div>
            <p class="mt-2 text-[17px] text-ink2">“শেয়ার করুন” টিপলে লেখাটি ছবির কার্ড হয়ে খুলবে: পাঠাতে বা নামিয়ে নিতে পারবেন।</p>
        </section>

        @if ($talk)
            <a href="{{ $talk->url() }}" class="mt-6 flex min-h-14 items-center justify-between gap-3 rounded-2xl border-2 border-navy bg-sky-tint p-4 text-lg font-bold hover:bg-white"><span>এ সপ্তাহের বাছাই নিয়ে আড্ডায় কথা চলছে</span><span aria-hidden="true">→</span></a>
        @endif
        @if ($open)
            <a href="{{ Url::to('/kolom') }}#form" class="mt-4 flex min-h-14 items-center justify-center rounded-full bg-red px-6 text-center text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">এ সপ্তাহের বিষয় “{{ $current->title }}”: আপনিও লিখুন</a>
        @endif
        <x-ad-slot spot="list" :height="250" />
        @include('partials.kolom-share-dialog')
    </div>
</x-layouts.app>
