{{-- Part D: ONE box where a piece ends, in place of three (App\Support\PieceEnd::box): "আজ হাতপাখায়" (today's piece,
     today's games), part B's links into the other doors ("হাতপাখায় আরও", "আপনিও লিখুন") and one quiet line for a home with
     children. A children's piece gets only that line (D101). Never on paper. Needs $pe (null: nothing is drawn). --}}
@if ($pe && ! $pe['today'] && ! $pe['groups'] && $pe['kids'])
    <p class="mt-8 text-lg print:hidden" data-kids-line data-md-skip>{{ $pe['kids']['lead'] }} <a href="{{ $pe['kids']['url'] }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">{{ $pe['kids']['link'] }} →</a></p>
@elseif ($pe)
    <aside class="xl xl-piece print:hidden" data-piece-end data-md-skip aria-labelledby="pe-h">
        <div class="xl-box">
            @if ($pe['today'])
                <section data-pe="today">
                    <h2 class="xl-h" id="pe-h"><a href="{{ \App\Support\Morning::url() }}" class="underline-offset-4 hover:underline">আজ হাতপাখায়</a></h2>
                    <ul class="xl-list">
                        @foreach ($pe['today'] as $l)
                            <li><a href="{{ $l['url'] }}"><b>{{ $l['label'] }}</b><span class="xl-door">{{ $l['door'] }}</span></a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @foreach ($pe['groups'] as $g)
                <section data-cross-links="{{ $g['key'] }}" class="{{ $pe['today'] || ! $loop->first ? 'mt-3' : '' }}">
                    <h2 class="xl-h" @if (! $pe['today'] && $loop->first) id="pe-h" @endif>{{ $g['title'] }}</h2>
                    <ul class="xl-list">
                        @foreach ($g['links'] as $l)
                            <li><a href="{{ $l['url'] }}" @if ($l['lang']) lang="{{ $l['lang'] }}" @endif><b>{{ $l['label'] }}</b><span class="xl-door">{{ $l['door'] }}</span></a></li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
            @if ($pe['kids'])
                <p class="flex min-h-12 flex-wrap items-center gap-x-2 border-t border-rule py-2 text-navy {{ $pe['today'] || $pe['groups'] ? 'mt-1' : '' }}" data-kids-line>
                    @if (! $pe['today'] && ! $pe['groups'])<span id="pe-h" class="sr-only">ছোটদের হাতপাখা</span>@endif
                    <span>{{ $pe['kids']['lead'] }}</span> <a href="{{ $pe['kids']['url'] }}" class="font-bold underline underline-offset-4">{{ $pe['kids']['link'] }} →</a></p>
            @endif
        </div>
    </aside>
@endif
