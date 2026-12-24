{{-- D469: the printables library (/printables/library/?k=…): every coloring pack and (D471) every tracing
     and worksheet pack, grouped by family, for a subscriber of the list, each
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
                <p class="tl-lede">{{ $bn ? 'রং করা, লেখা বোলানো আর অঙ্কের পাতার প্রতিটি প্যাক: একটি খুলে সব পাতা একসঙ্গে ছাপুন। নতুন ছবি আঁকা হলে তালিকা বাড়ে।' : 'Every coloring, tracing and worksheet pack: open one to print the whole set in one go. The list grows as new pictures are drawn.' }}</p>
            @else
                <p class="tl-lede">{{ $badKey ? 'That link no longer opens the library. Enter your e-mail and we will send you a new one.' : 'Enter your e-mail to get your link. It opens every pack: all the coloring pictures of a theme, a whole set of tracing sheets, or worksheets with their answer keys, to print in one go.' }}</p>
            @endif
        </header>

        @if ($subscriber)
            @php
                $groups = ['coloring' => [$bn ? 'রং করার পাতা' : 'Coloring pages', count($packs)], 'tracing' => [$bn ? 'লেখা বোলানোর পাতা' : 'Tracing sheets', count($sheets['tracing'])], 'worksheets' => [$bn ? 'অঙ্কের পাতা ও শিক্ষকের ফর্ম' : 'Worksheets and forms', count($sheets['worksheets'])], 'puzzles' => [$bn ? 'ধাঁধা ও বিন্দু জোড়া' : 'Puzzles and dot to dot', count($sheets['puzzles'])]];
                $num = fn (int $n) => $bn ? \App\Support\Bn::num((string) $n) : (string) $n;
                // D484: the day the newest coloring picture was approved (a real date, or no line)
                $lastAdded = $packs ? rescue(fn () => \App\Models\ColoringPage::query()->approved()->whereIn('category', array_keys($packs))->max('approved_at'), null, false) : null;
            @endphp
            {{-- D471: three families and some sixty packs: the links jump to a family, the box narrows the list, a family folds away --}}
            <nav class="pl-lib-nav" aria-label="{{ $bn ? 'প্যাকের ধরন' : 'Kinds of pack' }}">
                @foreach ($groups as $key => [$label, $n])
                    @if ($n)<a href="#{{ $key }}">{{ $label }} <span>{{ $num($n) }}</span></a>@endif
                @endforeach
            </nav>
            <p class="pl-lib-filter">
                <label for="pl-filter">{{ $bn ? 'প্যাক খুঁজুন' : 'Find a pack' }}</label>
                <input id="pl-filter" type="search" class="pl-input" autocomplete="off" placeholder="{{ $bn ? 'যেমন: animals, addition' : 'For example: animals, addition' }}" data-pl-filter>
            </p>
            <p class="pl-lib-none" role="status" data-pl-filter-none hidden>{{ $bn ? 'এই নামে কোনো প্যাক নেই।' : 'No pack has that word in its name.' }}</p>

            @if ($packs)
                <details class="pl-lib-group" id="coloring" open data-pl-group>
                    <summary><h2>{{ $groups['coloring'][0] }}</h2><span>{{ $bn ? $num(count($packs)).'টি প্যাক' : count($packs).' packs' }}</span></summary>
                    @if ($lastAdded)
                        <p class="cl-added pl-lib-added">{{ $bn ? 'শেষ নতুন ছবি এসেছে: '.\App\Support\Bn::num(\Illuminate\Support\Carbon::parse($lastAdded)->format('j')).' '.\Illuminate\Support\Carbon::parse($lastAdded)->locale('bn')->translatedFormat('F Y') : 'Last added: '.\Illuminate\Support\Carbon::parse($lastAdded)->format('F j, Y') }}</p>
                    @endif
                    <ul class="cl-cats">
                        @foreach ($packs as $slug => $pack)
                            <li data-pl-name="{{ mb_strtolower($pack['title'].' '.$pack['name']) }}"><a href="{{ $L::packUrl($slug, $subscriber) }}" class="cl-cat">
                                <span class="cl-paper">@if ($covers[$slug] ?? null)<img src="{{ $covers[$slug]->webp(400) }}" alt="" width="425" height="550" loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}" decoding="async">@endif</span>
                                <b lang="en">{{ $pack['title'] }}</b>
                                <small>{{ $bn ? $num($pack['count']).'টি ছবি' : $pack['count'].' pictures' }}</small>
                            </a></li>
                        @endforeach
                    </ul>
                </details>
            @endif
            @foreach (['tracing', 'worksheets', 'puzzles'] as $family)
                <details class="pl-lib-group" id="{{ $family }}" open data-pl-group>
                    <summary><h2>{{ $groups[$family][0] }}</h2><span>{{ $bn ? $num(count($sheets[$family])).'টি প্যাক' : count($sheets[$family]).' packs' }}</span></summary>
                    {{-- D484: the same picture card as the list pages (two a row on a phone), each link carrying the key --}}
                    <ul class="pc-grid pc-grid-dense pl-lib-cards">
                        @foreach ($sheets[$family] as $id => $pack)
                            <li class="pc" data-pl-name="{{ mb_strtolower($pack['name'].' '.$pack['title']) }}"><a href="{{ $L::packUrl($id, $subscriber) }}" class="pc-a" lang="{{ $pack['lang'] }}">
                                <span class="pc-art" aria-hidden="true"><span class="pc-paper pc-paper-wide pc-paper-draw">{!! $pack['svg'] !!}</span></span>
                                <b class="pc-t">{{ $pack['name'] }}</b>
                                <span class="pc-b">{{ $pack['lang'] === 'bn' ? \App\Support\Bn::num((string) $pack['count']).'টি পাতা' : $pack['count'].' sheets'.($pack['keys'] ? ' + '.($pack['keysWord'] ?? 'answer keys') : '') }}</span>
                            </a></li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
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
                    <p>One e-mail with your own link to the library. Single pictures and sheets stay free to print with no sign-up.</p>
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
