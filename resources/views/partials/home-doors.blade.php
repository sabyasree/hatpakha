{{-- D487: the six doors as picture tiles: "হাতপাখায় যা আছে" on the Bengali home page, "What is on Hatpakha" on the
     English one. Names, hubs and the short lines come ONLY from App\Support\Doors. Pictures: this month's cover, a
     printable's preview and a coloring picture when the files are there (real pictures only), drawn motifs for the rest.
     A computer: one row of six with the line and a way in; a phone: three across (two under 360px), picture and name
     only, the whole tile one link (UX review). $drLang: 'bn' | 'en'. The look: resources/css/platform.css (.dr). --}}
@php
    $drEn = ($drLang ?? 'bn') === 'en';
    $drIssue = $drEn ? null : ($issue ?? null);
    $drFile = fn (string $path) => is_file(public_path($path)) ? asset($path) : null;
    $drSheet = $drFile($drEn ? 'images/previews/circle-time-calendar-printable.webp' : 'images/previews/bangla-bornomala-worksheet.webp');
    $drColor = $drFile('images/coloring/owl-coloring-page-share.jpg');
    // what the way in says on a computer (the tile itself leads to the door's hub)
    $drMore = $drEn
        ? ['read' => 'Read in English', 'write' => 'How to send it', 'play' => 'Today\'s puzzle', 'learn' => 'Start learning', 'make' => 'All printables', 'kids' => 'Kids pages']
        : ['read' => 'নতুন লেখা', 'write' => 'লেখা পাঠানোর নিয়ম', 'play' => 'আজকের খেলা', 'learn' => 'জেনে রাখুন', 'make' => 'সব টুলস', 'kids' => 'ছোটদের পাতা'];
@endphp
<section class="dr {{ $drEn ? 'dr-en' : '' }}" id="{{ $drEn ? 'doors' : 'ja-ache' }}" aria-labelledby="{{ $drEn ? 'doors' : 'ja-ache' }}-h" data-home="doors" @if ($drEn) lang="en" @endif>
    <div class="dr-in">
        <h2 class="dr-h" id="{{ $drEn ? 'doors' : 'ja-ache' }}-h">{{ $drEn ? 'What is on Hatpakha' : 'হাতপাখায় যা আছে' }}</h2>
        <p class="dr-s">{{ $drEn ? 'Read, write, play, learn Bengali and print. Reading is free, and so is publishing your writing.' : 'পড়া, লেখা, খেলা, শেখা, ছাপা। পড়া ও লেখা প্রকাশ বিনামূল্যে, ২০১২ থেকে।' }}</p>
        <ul class="dr-g">
            @foreach (\App\Support\Doors::list($drEn ? 'en' : 'bn') as $d)
                <li>
                    <a href="{{ $d['url'] }}" class="dr-d" data-door="{{ $d['key'] }}">
                        @switch($d['key'])
                            @case('read')
                                <span class="dr-a dr-a-navy" aria-hidden="true">
                                    @if ($drIssue?->cover_path)<picture class="contents">{!! \App\Support\Images::source($drIssue->cover_path, '120px') !!}<img class="dr-pg" src="{{ asset(ltrim($drIssue->cover_path, '/')) }}" alt="" width="120" height="169" loading="lazy" decoding="async"></picture>
                                    @else<x-fan class="dr-fan" stroke="#FFFBF4" />@endif
                                </span>
                                @break
                            @case('write')
                                <span class="dr-a dr-a-lined" aria-hidden="true"><span class="dr-q">{{ $drEn ? 'Your words…' : 'আপনার লেখা…' }}</span></span>
                                @break
                            @case('play')
                                <span class="dr-a dr-a-peach" aria-hidden="true"><span class="dr-tiles">@foreach ($drEn ? ['A', '?'] : ['শ', 'ব্দ'] as $t)<span class="dr-tile">{{ $t }}</span>@endforeach</span><x-fan class="dr-fan hidden sm:block" :hub="null" /></span>
                                @break
                            @case('learn')
                                <span class="dr-a dr-a-tint" aria-hidden="true"><span class="dr-abc" lang="bn">ক খ গ</span></span>
                                @break
                            @case('make')
                                <span class="dr-a dr-a-pink" aria-hidden="true">
                                    @if ($drSheet)<img class="dr-pg dr-pg-r" src="{{ $drSheet }}" alt="" width="{{ $drEn ? 160 : 110 }}" height="{{ $drEn ? 120 : 160 }}" loading="lazy" decoding="async">
                                    @else<x-fan class="dr-fan" :colors="['#13212C', '#CB1B32']" :hub="null" />@endif
                                </span>
                                @break
                            @default
                                <span class="dr-a dr-a-sky" aria-hidden="true">
                                    @if ($drColor)<img class="dr-pg dr-pg-wide" src="{{ $drColor }}" alt="" width="1200" height="630" loading="lazy" decoding="async">
                                    @else<span class="dr-abc" lang="bn">অ আ</span>@endif
                                </span>
                        @endswitch
                        <span class="dr-t">
                            <span class="dr-n">{{ $d['name'] }}</span>
                            <span class="dr-l">{{ $d['line'] }}</span>
                            <span class="dr-more">{{ $drMore[$d['key']] }} <span aria-hidden="true">→</span></span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>
