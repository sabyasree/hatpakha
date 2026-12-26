{{-- A tracing sheet page (App\Support\TracingSheets; the page's words in resources/trace/): the alphabet set, a letter
     page, the numbers set, a number page, pre-writing lines, cutting practice, the Hindi varnamala, the Bengali alphabet
     (English page and Bengali page), in the tool pages' look (D433). The sheets are drawn in the browser by
     resources/js/tools/trace-page.js (rules in trace.js, checked by tests/js/trace.check.mjs; look in
     resources/css/tools/trace.css and packs.css) from the JSON block below, which holds the letters and nothing from a
     reader. Options are on the page only: no address per choice. Ads come only after the tool and its controls (D379). --}}
@php
    $T = \App\Support\TracingSheets::class;
    $kind = $script['kind'];
    $cut = ! empty($script['cut']);
    $letter = $p['letter'] ?? null;
    $number = $p['number'] ?? null;
    $one = $letter !== null || $number !== null;   // a page for one letter or one number
    $india = in_array($slug, [$T::HINDI, $T::BENGALI_EN, $T::BENGALI_BN], true);
    $url = $T::url($slug);
    $tag = fn (string $src) => $url.'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = $p['h1'].($bn ? '' : ': free printable');
    $thing = $cut ? 'line' : ['latin' => 'letter', 'numbers' => 'number', 'pattern' => 'pattern', 'font' => 'letter'][$kind];
    // the labels of the controls, in the page's language
    $L = $bn ? [
        'preview' => 'পাতার নমুনা', 'before' => 'আগের পাতা', 'after' => 'পরের পাতা', 'print' => 'ছাপুন', 'js' => 'পাতা আপনার ব্রাউজারেই তৈরি হয়: জাভাস্ক্রিপ্ট চালু করুন।',
        'note' => 'ছাপার জানলায় “Save as PDF” বেছে নিলে PDF হয়। পরিষ্কার পাতার জন্য ব্রাউজারের নিজের হেডার-ফুটার বন্ধ রাখুন।',
        's1' => 'কোন অক্ষর', 's2' => 'পাতার সাজ', 's3' => 'লাইন আর কাগজ', 'set' => 'কী লিখবে', 'items' => 'অক্ষর (টোকা দিয়ে বাদ দিন বা ফেরান)', 'all' => 'সব', 'none' => 'কোনোটা নয়',
        'layout' => 'এক পাতায়', 'single' => 'একটা অক্ষর', 'rows' => 'অনেক অক্ষর', 'lines' => 'পাতায় কটা লাইন', 'linesHint' => '৪ থেকে ১০। লাইন কম হলে অক্ষর বড় হয়।', 'less' => 'একটা লাইন কম', 'more' => 'একটা লাইন বেশি',
        'blank' => 'নিজে লেখার ফাঁকা লাইন', 'blankHint' => 'এক পাতায় একটা অক্ষর থাকলে।', 'words' => 'শব্দের একটা লাইন', 'wordsHint' => 'অক্ষরের সঙ্গের শব্দটা ফুটকি-অক্ষরে, বোলানোর জন্য।',
        'guide' => 'লাইনের ধরন', 'guides' => ['lines' => 'মাত্রা আর পা', 'four' => 'চার লাইন', 'none' => 'লাইন ছাড়া'], 'style' => 'বোলানোর অক্ষর', 'styles' => ['outline' => 'ফুটকি-অক্ষর', 'gray' => 'হালকা ধূসর'],
        'paper' => 'কাগজ', 'privacy' => 'কিছু লিখতে হয় না, কিছু আমাদের কাছে আসেও না: পাতা আপনার ফোন বা কম্পিউটারেই তৈরি হয়।',
        'share' => 'কাউকে পাঠান:', 'copy' => 'লিংক কপি', 'copied' => '✓ কপি হয়েছে', 'how' => 'কীভাবে ব্যবহার করবেন', 'with' => 'এর সঙ্গে', 'faq' => 'সাধারণ প্রশ্ন', 'more' => 'আরও লেখার পাতা',
    ] : [
        'preview' => 'Preview of the worksheet', 'before' => 'Show the page before', 'after' => 'Show the next page', 'print' => 'Print', 'js' => 'The sheets are drawn in your browser: please turn on JavaScript.',
        'note' => 'To keep a PDF, choose “Save as PDF” as the printer. Turn off the browser\'s own headers and footers for a clean page.',
        's1' => $one ? 'Sheets to print' : ucfirst($thing).'s', 's2' => 'The page', 's3' => $cut ? 'Paper' : 'Lines and paper',
        'set' => $kind === 'numbers' ? 'Which numbers' : 'Which set',
        'items' => ucfirst($thing).'s (tap to leave one out or put it back)', 'all' => 'All', 'none' => 'None',
        'layout' => 'On each page', 'single' => $cut ? 'One kind of line' : 'One '.$thing,
        'rows' => $cut ? 'Mixed lines' : ['latin' => 'Whole alphabet', 'numbers' => 'Several numbers', 'pattern' => 'Mixed patterns', 'font' => 'Several letters'][$kind],
        'lines' => $cut ? 'Strips to a page' : ($kind === 'pattern' ? 'Rows to a page' : 'Lines to a page'),
        'linesHint' => $cut ? '4 to 10. Fewer strips are taller and easier to hold.' : '4 to 10. Fewer lines make bigger '.($kind === 'pattern' ? 'paths' : $thing.'s').'.', 'less' => 'One fewer', 'more' => 'One more',
        'blank' => $kind === 'pattern' ? 'Rows with only the start dots' : 'Empty lines to write alone', 'blankHint' => $kind === 'pattern' ? 'For one pattern to a page: the last rows are left for the child to draw alone.' : ($one ? 'On the tracing sheet.' : 'For one to a page.'),
        'words' => $kind === 'numbers' ? 'A line of the number\'s name' : 'A line of words', 'wordsHint' => ['latin' => 'Short words with the letter, in dotted letters, after the letter rows.', 'numbers' => 'The name (one, two, three) in dotted letters, after the number rows.', 'font' => 'The word that goes with the letter, in dotted letters, after the letter rows.', 'pattern' => ''][$kind],
        'guide' => 'Guide lines',
        'guides' => ['latin' => ['lines' => 'Three lines', 'base' => 'Bottom line only', 'none' => 'No lines'], 'numbers' => ['lines' => 'Three lines', 'base' => 'Bottom line only', 'none' => 'No lines'], 'pattern' => ['lines' => 'Two lines', 'none' => 'No lines'], 'font' => ['lines' => 'Top line and base', 'four' => 'Four lines', 'none' => 'No lines']][$kind],
        'style' => 'Letters to trace', 'styles' => ['outline' => 'Dotted outline', 'gray' => 'Light gray'],
        'paper' => 'Paper', 'privacy' => 'Nothing to type and nothing is sent to us: the sheets are drawn in this browser.',
        'share' => 'Send it to a friend:', 'copy' => 'Copy link', 'copied' => '✓ Copied', 'how' => 'How to use it', 'with' => 'Goes well with', 'faq' => 'Questions and answers', 'more' => 'More worksheets to trace and write',
    ];
    $sets = collect($script['sets'] ?? [])->mapWithKeys(fn ($s) => [$s['key'] => $s['label']])->all();
    $others = array_values(array_filter($T::pages(), fn ($o) => ! in_array($o['group'], ['Letter pages', 'Number pages'], true) && $o['slug'] !== $slug && ($bn || $o['slug'] !== $T::BENGALI_BN || $slug === $T::BENGALI_EN)));
    if ($letter) {
        $az = array_map('strtoupper', $T::letters());
        $next = $az[(array_search($letter, $az, true) + 1) % 26];
        $before = $az[(array_search($letter, $az, true) + 25) % 26];   // shown from B on
    }
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @unless ($bn) @include('printables.partials.bar', ['slug' => $slug]) @endunless
    <article class="tl-page tr-page" data-tool="trace" lang="{{ $bn ? 'bn' : 'en' }}">
        @if ($bn) @include('tools.partials.bar', ['here' => 'bangla-handwriting-sheet']) @endif   {{-- the Bengali tools' bar sits inside the article (its CSS makes it full width from there) --}}
        <x-side-ad :wide="true" />
        <x-tool.head :crumb-label="$bn ? 'ব্রেডক্রাম্ব' : 'Breadcrumb'" :crumbs="$crumbs" :h1="$p['h1']" :h1-more="$p['h1More']" :lead="$p['lead'].($bn ? '' : (stripos($p['lead'], 'free') === false ? ' Free to print or save as PDF.' : ''))" :lead-en="$p['leadEn'] ?? null">
            {{-- UX review 2026-12-22: the way to the next sheet, seen before the tool (the same link is repeated after it) --}}
            <p class="tl-seq">
                @if ($letter)
                    @if ($letter !== 'A')<a href="{{ $T::url($T::letterSlug($before)) }}">← Previous: Letter {{ $before }}</a>@endif
                    <a href="{{ $T::url($T::letterSlug($next)) }}">Next: Letter {{ $next }} →</a>
                @elseif ($number)
                    @if ($number > 1)<a href="{{ $T::url($T::numberSlug($number - 1)) }}">← Previous: Number {{ $number - 1 }}</a>@endif
                    <a href="{{ $T::url($T::numberSlug($number % 10 + 1)) }}">Next: Number {{ $number % 10 + 1 }} →</a>
                @else
                    <a href="{{ \App\Support\Url::to($p['links'][0][0]) }}">{{ $bn ? 'এর পরে: ' : 'Next: ' }}{{ $p['links'][0][1] }} →</a>
                @endif
            </p>
        </x-tool.head>
        <script type="application/json" data-tr-data>@json($script, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench id="tool">
            <x-slot:desk>
                <x-tool.mat :label="$L['preview']">
                    <div class="pk-desk">
                        <div class="pk-stack" data-tr-box style="aspect-ratio: 192 / 254; --pk-ar: .756">
                            <div class="tl-front tl-paper pk-sheet" data-tr-preview></div>
                        </div>
                        <div class="pk-aside">
                            <p class="tl-count" data-tr-info aria-live="polite">{{ $p['h1'] }}</p>
                            <p class="tl-count-sub" data-tr-info-sub></p>
                        </div>
                    </div>
                    <div class="pk-nav">
                        <button type="button" data-tr-step="-1" aria-label="{{ $L['before'] }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
                        <p data-tr-where aria-live="polite"></p>
                        <button type="button" data-tr-step="1" aria-label="{{ $L['after'] }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-tr-mini-b>{{ $p['h1'] }}</b><span data-tr-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-tr-print><span data-tr-print-label>{{ $L['print'] }}</span></x-tool.print-button>
                    <x-slot:status><span data-tr-msg></span></x-slot:status>
                    <x-slot:note>{{ $L['note'] }}</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">{{ $L['js'] }}</p></noscript>

            <x-tool.section :n="$bn ? '১' : '1'" :title="$L['s1']">
                @if ($one)
                    <div class="tl-checks pk-sheets">
                        @foreach ($p['sheets'] as $k => [$label, $what])
                            <label class="tl-check"><input type="checkbox" data-tr-sheet="{{ $k }}" checked><span>{{ $label }}<small>{{ $what }}</small></span></label>
                        @endforeach
                    </div>
                @endif
                @if ($kind === 'latin')
                    <x-tool.segmented name="tr-case" :label="$letter ? 'Capital '.$letter.' or small '.strtolower($letter) : 'Capital or small'" :options="$letter ? ['both' => $letter.strtolower($letter), 'cap' => $letter, 'small' => strtolower($letter)] : ['both' => 'Aa', 'cap' => 'ABC', 'small' => 'abc']" value="both" />
                @endif
                @if (count($sets) > 1)
                    <x-tool.segmented name="tr-set" :label="$L['set']" :options="$sets" :value="array_key_first($sets)" />
                @endif
                @unless ($one)
                    <div class="tl-f">
                        <span class="tl-label" id="tr-items-l">{{ $L['items'] }}</span>
                        <div class="tr-chips" data-tr-items role="group" aria-labelledby="tr-items-l"></div>
                        <p class="tr-pickall"><button type="button" class="tl-textbtn" data-tr-all>{{ $L['all'] }}</button> <button type="button" class="tl-textbtn" data-tr-none>{{ $L['none'] }}</button></p>
                    </div>
                @endunless
            </x-tool.section>

            <x-tool.section :n="$bn ? '২' : '2'" :title="$L['s2']">
                @unless ($one)
                    <x-tool.segmented name="tr-layout" :label="$L['layout']" :options="['single' => $L['single'], 'rows' => $L['rows']]" value="single">
                        @if ($slug === $T::HINDI)<p class="tl-hint" data-tr-table-note hidden>Barakhadi prints as rows: one consonant with its twelve forms on each line.</p>@endif
                    </x-tool.segmented>
                @endunless
                <x-tool.stepper id="tr-lines" :label="$L['lines']" min="4" max="10" value="6" :less="$L['less']" :more="$L['more']" :hint="$L['linesHint']" data-tr-lines />
                @unless ($cut)
                    <x-tool.segmented name="tr-blank" :label="$L['blank']" :options="$bn ? ['0' => '০', '1' => '১', '2' => '২', '3' => '৩'] : ['0' => '0', '1' => '1', '2' => '2', '3' => '3']" :value="$kind === 'pattern' ? '0' : '2'" :hint="$L['blankHint']" />
                @endunless
                @if ($kind !== 'pattern')
                    <div><x-tool.switch id="tr-words" :label="$L['words']" :hint="$L['wordsHint']" data-tr-words :checked="true" /></div>
                @endif
            </x-tool.section>

            <x-tool.section :n="$bn ? '৩' : '3'" :title="$L['s3']">
                @unless ($cut)
                    <x-tool.segmented name="tr-guide" :label="$L['guide']" :options="$L['guides']" value="lines" />
                @endunless
                @if ($kind === 'font')
                    <x-tool.segmented name="tr-style" :label="$L['style']" :options="$L['styles']" value="outline" />
                @endif
                <x-tool.segmented name="tr-paper" :label="$L['paper']" :options="$india ? ['a4' => 'A4', 'letter' => 'Letter'] : ['letter' => 'Letter', 'a4' => 'A4']" :value="$india ? 'a4' : 'letter'" />
                <x-tool.privacy>{{ $L['privacy'] }}</x-tool.privacy>
            </x-tool.section>
        </x-tool.bench>

        {{-- the reading part: send it on, the first ad (after the tool and its controls), then how to use it --}}
        <div class="tl-after print:hidden">
            {{-- D471: the page's whole set in one print job comes by e-mail; the sheets made here stay free --}}
            @include('printables.partials.pack-teaser', ['plPackId' => $T::packFor($slug)])
            <div class="tl-onward">
                @if ($letter)
                    <a href="{{ $T::url($T::letterSlug($next)) }}" class="tl-next">Next: Letter {{ $next }} tracing worksheet →</a>
                @elseif ($number)
                    <a href="{{ $T::url($T::numberSlug($number % 10 + 1)) }}" class="tl-next">Next: Number {{ $number % 10 + 1 }} worksheet →</a>
                @else
                    <a href="{{ \App\Support\Url::to($p['links'][0][0]) }}" class="tl-next">{{ $bn ? 'এর পরে: ' : 'Next: ' }}{{ $p['links'][0][1] }} →</a>
                @endif
                <x-tool.share :label="$L['share']" :copy="$tag('copy')" :copy-label="$L['copy']" :copied="$L['copied']" :links="[
                    ['WhatsApp', \App\Support\ShareTags::whatsapp($line.' '.$tag('whatsapp'), $bn ? 'learn' : 'printable'), $bn ? 'হোয়াটসঅ্যাপে পাঠান' : 'Send on WhatsApp'],
                    ['Facebook', \App\Support\ShareTags::facebook($tag('facebook')), $bn ? 'ফেসবুকে শেয়ার করুন' : 'Share on Facebook'],
                    ['Pinterest', 'https://pinterest.com/pin/create/button/?url='.rawurlencode($tag('pinterest')).'&description='.rawurlencode(\App\Support\ShareTags::add($line, $bn ? 'learn' : 'printable')), $bn ? 'পিন্টারেস্টে রাখুন' : 'Save to Pinterest'],
                ]" />
            </div>
        </div>

        <x-tool.ad :spot="$bn ? 'tool' : 'english'" />

        <x-tool.steps :steps="$p['steps']" :heading="$L['how']" />

        @if ($slug === $T::ALPHABET)
            <h2 class="tl-h2" id="letters">A worksheet for every letter</h2>
            <p class="tl-lede">Each letter has a page of its own: tracing, a find-and-circle sheet, a sheet to write alone, how the letter is formed and words that start with it.</p>
            <ul class="tr-az">
                @foreach ($T::letters() as $l)
                    <li><a href="{{ $T::url($T::letterSlug($l)) }}"><b>{{ strtoupper($l) }}{{ $l }}</b><span>Letter {{ strtoupper($l) }} tracing worksheet</span></a></li>
                @endforeach
            </ul>
        @endif
        @if ($slug === $T::NUMBERS)
            <h2 class="tl-h2" id="each">A worksheet for each number, 1 to 10</h2>
            <p class="tl-lede">Each number from 1 to 10 has a page of its own, with a tracing sheet and a counting sheet: find the numeral, circle that many shapes, fill a ten frame.</p>
            <ul class="tr-az">
                @foreach (range(1, 10) as $n)
                    <li><a href="{{ $T::url($T::numberSlug($n)) }}"><b>{{ $n }}</b><span>Number {{ $n }} worksheet</span></a></li>
                @endforeach
            </ul>
        @endif

        @if ($slug === $T::HINDI)
            {{-- matra has its own part of the page, with a button that opens that set in the tool above --}}
            <h2 class="tl-h2" id="matra">{{ $p['matra'][0] }}</h2>
            <p class="tl-lede">{{ $p['matra'][1] }}</p>
            <p class="tr-open"><a href="#tool" class="tl-next" data-tr-open="matra">{{ $p['matra'][2] }} →</a> <a href="#tool" class="tl-next" data-tr-open="barakhadi">{{ $p['matra'][3] }} →</a></p>
            <div class="tr-table-wrap">
                <table class="tr-table" lang="hi">
                    <caption lang="en">The twelve forms of क: the first line of barakhadi</caption>
                    <thead lang="en"><tr><th scope="col">Sign</th><th scope="col">On क</th><th scope="col">Name</th><th scope="col">Word</th></tr></thead>
                    <tbody>
                        @foreach ($T::hindi()['matra'] as [$sign, $say, $name, $word])
                            <tr><td>{{ '◌'.$sign }}</td><td>क{{ $sign }} <small lang="en">{{ $say }}</small></td><td>{{ $name }}</td><td>{{ $word }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @include('partials.kids-preview', ['slug' => $p['slug'], 'name' => $p['h1'], 'lang' => $bn ? 'bn' : 'en'])
        <h2 class="tl-h2" id="guide">{{ $p['guideTitle'] }}</h2>
        <div class="pk-ideas">
            @foreach ($p['guide'] as [$h, $text])
                <section><h3>{{ $h }}</h3><p>{{ $text }}</p></section>
            @endforeach
        </div>

        @if ($letter)
            @php($d = $T::letterData()[$letter])
            <h2 class="tl-h2" id="words">Words that {{ isset($d['ends']) ? 'use' : 'start with' }} {{ $letter }}</h2>
            <ul class="tr-words">@foreach ($d['words'] as $w)<li>{{ $w }}</li>@endforeach</ul>
            <h2 class="tl-h2" id="letters">Other letters</h2>
            <ul class="tr-az tr-az-small">
                @foreach ($az as $U)
                    <li>@if ($U === $letter)<span aria-current="page"><b>{{ $U }}{{ strtolower($U) }}</b></span>@else<a href="{{ $T::url($T::letterSlug($U)) }}" title="Letter {{ $U }} tracing worksheet"><b>{{ $U }}{{ strtolower($U) }}</b></a>@endif</li>
                @endforeach
            </ul>
            <p><a href="{{ $T::url($T::ALPHABET) }}" class="tl-all">All alphabet tracing worksheets, A to Z →</a></p>
        @elseif ($number)
            <h2 class="tl-h2" id="each">Other numbers</h2>
            <ul class="tr-az tr-az-small">
                @foreach (range(1, 10) as $n)
                    <li>@if ($n === $number)<span aria-current="page"><b>{{ $n }}</b></span>@else<a href="{{ $T::url($T::numberSlug($n)) }}" title="Number {{ $n }} worksheet"><b>{{ $n }}</b></a>@endif</li>
                @endforeach
            </ul>
            <p><a href="{{ $T::url($T::NUMBERS) }}" class="tl-all">Number tracing worksheets, 1 to 20 →</a></p>
        @else
            <h2 class="tl-h2" id="goes-with">{{ $L['with'] }}</h2>
            <ul class="pk-links">
                @foreach ($p['links'] as [$path, $name, $what])
                    <li><a href="{{ \App\Support\Url::to($path) }}"><b>{{ $name }}</b><span>{{ $what }}</span></a></li>
                @endforeach
            </ul>
        @endif

        <x-tool.ad spot="tool_faq" />

        <x-tool.faq :faq="$p['faq']" :heading="$L['faq']" />

        <h2 class="tl-h2" id="more">{{ $L['more'] }}</h2>
        <ul class="tl-tiles">
            @foreach (array_slice($others, 0, 6) as $o)
                <li><a href="{{ $T::url($o['slug']) }}" class="tl-tile"><span class="pk-pic tr-pic" aria-hidden="true">{!! $o['thumb'] !!}</span><span><b>{{ $o['title'] }}</b><span>{{ $o['blurb'] }}</span></span></a></li>
            @endforeach
        </ul>
        @if ($bn)
            <a href="{{ \App\Support\Tools::url() }}" class="tl-all">সব বাংলা টুল দেখুন →</a>
        @else
            <a href="{{ \App\Support\Printables::url() }}" class="tl-all">See all free printables →</a>
            @include('printables.partials.about', ['plNoJoin' => true])
        @endif
    </article>
</x-layouts.app>
