{{-- A hub of the children's section (App\Support\KidsHub::hub, KidsHubController::hub): /preschool-worksheets/,
     /lkg-worksheets/, /tracing-worksheets/ and the rest. Its own lead, then the real items in the hub's own groups (each
     with the hub's own note and an anchor; D484: a find box, the kinds as chips and the shared picture card), then its guide, its questions and the ways on to the other hubs and back to
     /kids/. Ads between groups and before the questions, never inside a grid. Look: resources/css/tools/kids.css. --}}
@php
    $K = \App\Support\KidsHub::class;
    $PC = \App\Support\PrintableCards::class;
    $india = $h['country'] === 'in';
    // D484: the kinds on this page, as the filter's chips (only kinds the page has), and the other age pages for the top row
    $hubItems = array_merge(...array_column($h['groups'], 'items'));
    $hubTypes = array_filter($PC::TYPES, fn ($k) => collect($hubItems)->contains(fn ($it) => in_array($k, $PC::types($it), true)), ARRAY_FILTER_USE_KEY);
    $ageSiblings = array_values(array_filter($siblings, fn ($s) => $s['kind'] === 'age' && $s['country'] === $h['country']));   // the top row: this country's; all of them are at the foot
    $n = count($h['groups']);
    // ads between groups, never inside a grid: the first once six tiles have been shown, a second ten tiles further on,
    // and neither unless six more tiles follow it (on a phone that keeps two screens between one ad and the next)
    $adAfter = [];
    $seen = 0;
    $total = $h['count'];
    $shown = 0;
    foreach ($h['groups'] as $i => $g) {
        $seen += count($g['items']);
        $shown += count($g['items']);
        if (count($adAfter) < 2 && $i < $n - 1 && $seen >= 6 && $total - $shown >= 6) {
            $adAfter[$i] = ['english', 'tool'][count($adAfter)];
            $seen = -4;
        }
    }
@endphp
<x-layouts.app :seo="$seo">
    @vite(['resources/css/tools/kids.css', 'resources/js/tools.js'])
    @include('printables.partials.bar', ['slug' => $h['slug']])
    <article class="tl-page kd kd-hub" lang="{{ $india ? 'en-IN' : 'en' }}" data-tl-hub>
        <x-tool.head :crumbs="$crumbs" :h1="$h['h1']" :h1-more="$h['h1More']" :lead="$h['lead'].(stripos($h['lead'], 'free') === false ? ' Free to print or save as PDF, no sign-up needed.' : '')">
            @if ($n > 1)
                <nav aria-label="On this page"><ul class="tl-jump kd-jump">@foreach ($h['groups'] as $g) <li><a href="#{{ $g['id'] }}">{{ $g['h'] }}</a></li>@endforeach</ul></nav>
            @endif
        </x-tool.head>
        {{-- D484 (UX review 2026-12-24): a find box and the kinds as chips (the page was eight phone screens with no way to narrow it), and the other ages at the top as well as the bottom --}}
        @include('printables.partials.filter-bar', ['lfId' => 'kd-find', 'lfLabel' => 'Find on this page', 'lfPlaceholder' => 'Find on this page: tracing, numbers…', 'lfSticky' => true, 'lfTotal' => $h['count'].' printables',
            'lfFacets' => count($hubTypes) > 1 ? ['type' => ['Type', $hubTypes]] : []])
        {{-- D485: the "nothing matches" card sits right under the count (it was at the foot of the lists, a screen and a half of blank below on a phone) --}}
        @include('printables.partials.filter-empty', ['feCards' => [], 'feSearch' => \App\Support\Url::to('/search').'?en=1&q='])
        @if ($ageSiblings)
            <nav aria-labelledby="other-ages-h" data-lf-shelf>
                <p class="lf-links-h" id="other-ages-h">{{ $india ? 'Other classes and ages' : 'Other ages and grades' }}</p>
                <ul class="lf-links">
                    @foreach ($ageSiblings as $s)<li><a href="{{ $s['url'] }}">{{ $s['name'] }}</a></li>@endforeach
                </ul>
            </nav>
        @endif

        @foreach ($h['groups'] as $i => $g)
            <section class="kd-sec {{ $i === 0 ? 'kd-sec-first' : '' }}" id="{{ $g['id'] }}" aria-labelledby="{{ $g['id'] }}-h" data-tl-group>
                <h2 class="kd-h2" id="{{ $g['id'] }}-h">{{ $g['h'] }}</h2>
                @if (! empty($g['note']))<p class="kd-note">{{ $g['note'] }}</p>@endif
                <ul class="pc-grid pc-grid-dense">
                    @foreach ($g['items'] as $it)
                        @include('printables.partials.card', ['card' => $PC::card($it, ['more' => $g['h']]), 'pcEager' => $i === 0 && $loop->index < 2, 'pcShelf' => false, 'pcHref' => null])
                    @endforeach
                </ul>
                @if (! empty($g['chips']) && ($singles = $K::singles($g['chips'])))
                    <p class="kd-chips-h" id="{{ $g['id'] }}-each">{{ $g['chipsLabel'] ?? 'One at a time' }}</p>
                    <ul class="kd-chips" aria-labelledby="{{ $g['id'] }}-each">
                        @foreach ($singles as [$short, $href, $full])<li data-tl-item data-type="tracing worksheets" data-words="{{ strtolower($full) }} tracing {{ $g['chips'] }}s"><a href="{{ $href }}" title="{{ $full }}"><span class="tl-sr">{{ ucfirst($g['chips']) }} </span>{{ $short }}</a></li>@endforeach
                    </ul>
                @endif
            </section>
            @isset($adAfter[$i])<x-tool.ad :spot="$adAfter[$i]" />@endisset
        @endforeach


        <section class="kd-sec kd-words" aria-labelledby="guide-h">
            <h2 class="tl-h2" id="guide-h">{{ $india ? 'For parents and class teachers' : 'A guide for parents and teachers' }}</h2>
            @foreach ($h['guide'] as [$heading, $paras])
                <h3 class="kd-h3 kd-guide-h">{{ $heading }}</h3>
                @foreach ($paras as $para)<p class="tl-body-p">{{ $para }}</p>@endforeach
            @endforeach
            <p class="kd-print">{{ $h['print'] }}</p>
        </section>
        <x-tool.ad spot="tool_faq" />
        <section class="kd-words" aria-label="Questions">
            <x-tool.faq :faq="$h['faq']" heading="Questions and answers" />
        </section>

        <nav class="kd-sec" aria-labelledby="more-h">
            <h2 class="tl-h2" id="more-h">{{ $india ? 'Other classes and ages' : 'Other ages and grades' }}</h2>
            <ul class="tl-chiplinks kd-pages">
                @foreach ($siblings as $s)<li><a href="{{ $s['url'] }}">{{ $s['name'] }}</a></li>@endforeach
            </ul>
            <a href="{{ $K::url() }}" class="tl-all">All free printables for kids →</a>
        </nav>
        @include('partials.cross-links', ['xl' => \App\Support\CrossLinks::forEnglish('kids')])   {{-- D487 --}}
        @include('printables.partials.about')
    </article>
</x-layouts.app>
