{{-- Dot to dot printables (/dot-to-dot-printables/, App\Support\DotsAndDays): 24 pictures (resources/dots/pictures.php)
     to print one or several at a time, with numbers, letters or skip counting. Drawn in the browser by
     resources/js/tools/dots-page.js (sheets: dots-sheets.js; rules: dots-rules.js, checked by tests/js/dots.check.mjs)
     from the JSON block, which holds the pictures and nothing from a reader. A picture's button shows its finished
     outline in navy on white: the logo palette only. Ads come only after the tool and its controls (D379). --}}
@php
    $C = \App\Support\DotsAndDays::class;
    $pics = $C::pictures();
    $first = array_key_first($pics);
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="dots" data-dots="dots" lang="en">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" :h1="$p['h1']" :h1-more="$p['h1More']" :lead="$p['lead'].(stripos($p['lead'], 'free') === false ? ' Free to print or save as PDF, no sign-up needed.' : '')" />
        <script type="application/json" data-dt-data>@json($C::forScript($p), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench>
            <x-slot:desk>@include('dots.desk')</x-slot:desk>

            <noscript><p class="font-bold text-red">The sheets are drawn in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="Pick the pictures">
                <x-tool.segmented name="dt-level" label="Show" :options="['all' => 'All', 'easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard']" value="all" hint="Easy: up to 20 dots. Medium: 21 to 40. Hard: 41 to 72." />
                <div class="tl-f">
                    <span class="tl-label" id="dt-pic-l">{{ count($pics) }} pictures: tick one or several</span>
                    <div class="dt-gallery" role="group" aria-labelledby="dt-pic-l">
                        @foreach ($pics as $id => $pic)
                            <label><input type="checkbox" data-dt-pic value="{{ $id }}" @checked($id === $first)><span class="dt-thumb" aria-hidden="true">{!! $C::outline($pic) !!}</span><span class="dt-name">{{ $pic['title'] }}</span><small>{{ count($pic['points']) }} dots</small></label>
                        @endforeach
                    </div>
                    <div class="dt-row">
                        <p class="tl-hint" data-dt-count aria-live="polite">1 picture picked: one to a page.</p>
                        <button type="button" class="tl-textbtn" data-dt-all>Pick all shown</button>
                        <button type="button" class="tl-textbtn" data-dt-none>Clear</button>
                    </div>
                </div>
            </x-tool.section>

            <x-tool.section n="2" title="Numbers, letters and paper">
                <div class="dt-modes">
                    <x-tool.segmented name="dt-mode" label="Beside the dots" :options="['1' => '1, 2, 3', '2' => 'By 2s', '5' => 'By 5s', '10' => 'By 10s', 'abc' => 'A, B, C']" value="1" hint="Skip counting keeps the picture and changes the labels: 2, 4, 6 or 5, 10, 15. Letters are for pictures with 26 dots or fewer; larger ones keep numbers." />
                </div>
                <x-tool.switch id="dt-guide" label="Faint lines to trace" hint="For the youngest: the finished picture in light gray under the dots." data-dt-guide />
                <x-tool.switch id="dt-answers" label="Add the finished pictures" hint="One more page with every picked picture drawn small, for checking." data-dt-answers />
                <x-tool.segmented name="dt-paper" label="Paper" :options="['letter' => ['Letter', 'USA, Canada'], 'a4' => ['A4', 'India, UK']]" value="letter" />
                <x-tool.privacy>{{ $p['privacy'] }}</x-tool.privacy>
            </x-tool.section>
        </x-tool.bench>

        @include('dots.after', ['next' => $C::REPUBLIC])

        @include('partials.kids-preview', ['slug' => $p['slug'], 'name' => $p['h1']])
        <h2 class="tl-h2" id="guide">{{ $p['guideTitle'] }}</h2>
        <div class="pk-ideas">
            @foreach ($p['guide'] as [$h, $text])
                <section><h3>{{ $h }}</h3><p>{{ $text }}</p></section>
            @endforeach
        </div>

        @foreach ($p['levels'] as $level => [$name, $what])
            <h2 class="tl-h2" id="{{ $level }}">{{ $name }} dot to dot: {{ $what }}</h2>
            <ul class="dt-all">
                @foreach ($pics as $pic)
                    @continue($pic['level'] !== $level)
                    <li><span class="dt-thumb" aria-hidden="true">{!! $C::outline($pic) !!}</span><span><b>{{ $pic['title'] }}</b><span>1 to {{ count($pic['points']) }}@if (count($pic['points']) <= 26), or A to {{ chr(64 + count($pic['points'])) }}@endif</span></span></li>
                @endforeach
            </ul>
        @endforeach

        @include('dots.end')
    </article>
</x-layouts.app>
