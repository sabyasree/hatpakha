{{-- D469: the printables library (/printables/library/?k=…): every coloring pack for a subscriber of the list, each
     link carrying their key. Without a key: the form that sends the link. Never indexed, never in a shared cache. --}}
@php
    $C = \App\Support\ColoringPages::class;
    $L = \App\Support\PrintablesList::class;
@endphp
<x-layouts.app :seo="$seo">
    @vite(['resources/css/tools/coloring.css', 'resources/js/tools.js'])
    @if (! $bn)@include('printables.partials.bar', ['slug' => null])@endif
    <article class="tl-page cl-page" lang="{{ $bn ? 'bn' : 'en' }}" @if ($subscriber) data-pl-token="{{ $subscriber->token }}" @endif>
        <header class="tl-intro pl-library-head">
            <h1 class="tl-h1">{{ $bn ? 'আপনার ছাপার পাতার তালিকা' : 'Your free printables library' }}</h1>
            @if ($subscriber)
                <p class="tl-lede">{{ $bn ? 'রং করার পাতার প্রতিটি প্যাক: একটি খুলে সব ছবি একসঙ্গে ছাপুন বা নামিয়ে নিন। নতুন ছবি আঁকা হলে তালিকা বাড়ে।' : 'Every coloring pack: open one to print all its pictures in one go, or download them together. The list grows as new pictures are drawn.' }}</p>
            @else
                <p class="tl-lede">{{ $badKey ? 'That link no longer opens the library. Enter your e-mail and we will send you a new one.' : 'Enter your e-mail to get your link. It opens every coloring pack: all the pictures of a theme to print in one go.' }}</p>
            @endif
        </header>

        @if ($subscriber)
            <ul class="cl-cats">
                @foreach ($packs as $slug => $pack)
                    <li><a href="{{ $L::packUrl($slug, $subscriber) }}" class="cl-cat">
                        <span class="cl-paper">@if ($covers[$slug] ?? null)<img src="{{ $covers[$slug]->webp(400) }}" alt="" width="425" height="550" loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}" decoding="async">@endif</span>
                        <b lang="en">{{ $pack['title'] }}</b>
                        <small>{{ $bn ? \App\Support\Bn::num((string) $pack['count']).'টি ছবি' : $pack['count'].' pictures' }}</small>
                    </a></li>
                @endforeach
            </ul>
            <h2 class="tl-h2">{{ $bn ? 'আরও ছাপার পাতা' : 'More free printables' }}</h2>
            <p class="cl-back">
                @if ($bn)
                    <a href="{{ \App\Support\Tools::url() }}" class="tl-all">সব বাংলা টুল →</a>
                    <a href="{{ \App\Support\KidsHub::url() }}" class="tl-all" lang="en">Kids printables →</a>
                @else
                    <a href="{{ \App\Support\KidsHub::url() }}" class="tl-all">Kids printables →</a>
                    <a href="{{ \App\Support\Printables::url() }}" class="tl-all">All free printables →</a>
                @endif
            </p>
        @else
            <section id="pl-join" class="pl-pack" aria-label="Get your link">
                <div class="pl-pack-say">
                    <h2>Get your link by e-mail</h2>
                    <p>One e-mail with your own link to the library. Single pictures stay free to print with no sign-up.</p>
                </div>
                <div class="pl-pack-do">
                    @if (session('printables_list'))<p class="pl-done" role="status">✓ {{ session('printables_list') }}</p>@endif
                    @include('printables.partials.list-form', ['plKind' => 'card', 'plLang' => 'en', 'plButton' => 'E-mail me the link', 'plId' => 'pl-library', 'plToken' => true])
                </div>
            </section>
            <p class="cl-back"><a href="{{ $C::url() }}" class="tl-all">All coloring pages →</a></p>
        @endif
    </article>
</x-layouts.app>
