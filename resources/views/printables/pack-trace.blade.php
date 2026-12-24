{{-- D471: a tracing page's full pack for a subscriber of the printables list (/printables/pack/{set page}/?k=…): every
     letter, number or pattern the page's own chooser offers, one sheet each, drawn in the browser by the page's own
     script (resources/js/tools/trace-page.js with "pack" set in the JSON block) and printed in one go, one sheet to a
     page (sheet-fit). Only the paper is chosen here. Never indexed, never kept by a shared cache; no ads on this page. --}}
@php
    $n = $pack['count'];
    $crumbs = [[$bn ? 'হাতপাখা' : 'Hatpakha', \App\Support\Url::to('/')], [$pack['name'], $pack['page']], [$bn ? 'পুরো প্যাক' : 'Full pack', \App\Support\PrintablesList::packUrl($pack['id'])]];
    $L = $bn ? [
        'more' => 'পুরো প্যাক', 'lead' => $pack['what'].' একবার ছাপুন চাপলেই সব পাতা, প্রতি কাগজে একটি।',
        'preview' => 'পাতার নমুনা', 'before' => 'আগের পাতা', 'after' => 'পরের পাতা', 'print' => 'সব ছাপুন', 'js' => 'পাতা আপনার ব্রাউজারেই তৈরি হয়: জাভাস্ক্রিপ্ট চালু করুন।',
        'note' => 'সব পাতা একটি PDF ফাইলে রাখতে ছাপার জানলায় “Save as PDF” বেছে নিন। কয়েকটি পাতা ছাপতে সেখানে পাতার নম্বর দিন।',
        'paper' => 'কাগজ', 'one' => 'এই প্যাকে', 'back' => $pack['name'].': একটি করে পাতা বানান →', 'library' => 'আপনার ছাপার পাতার তালিকা →',
        'moreH' => 'আরও প্যাক', 'moreP' => 'আপনার তালিকায় সব প্যাক আছে। ই-মেলের লিংকটি দিয়ে যখন খুশি খোলা যায়।',
    ] : [
        'more' => 'The full pack', 'lead' => $pack['what'].' Press Print once for the whole set, one sheet to a page.',
        'preview' => 'Preview of the pack', 'before' => 'Show the page before', 'after' => 'Show the next page', 'print' => 'Print all', 'js' => 'The sheets are drawn in your browser: please turn on JavaScript.',
        'note' => 'To keep the whole pack as one PDF file, choose “Save as PDF” as the printer. To print only some sheets, give the page numbers there.',
        'paper' => 'Paper', 'one' => 'In this pack', 'back' => 'Change the lines or the letters: make single sheets →', 'library' => 'Open your printables library →',
        'moreH' => 'More packs', 'moreP' => 'Your printables library lists every pack. The link in your e-mail opens it any time.',
    ];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @unless ($bn) @include('printables.partials.bar', ['slug' => null]) @endunless
    <article class="tl-page tr-page pl-sheets" data-tool="trace" lang="{{ $bn ? 'bn' : 'en' }}" data-pl-token="{{ $token }}" data-pl-sheets="{{ $n }}">
        <x-tool.head :crumb-label="$bn ? 'ব্রেডক্রাম্ব' : 'Breadcrumb'" :crumbs="$crumbs" :h1="$pack['name']" :h1-more="$L['more']" :lead="$L['lead']" />
        <script type="application/json" data-tr-data>@json($script, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench id="tool">
            <x-slot:desk>
                <x-tool.mat :label="$L['preview']">
                    <div class="pk-desk">
                        <div class="pk-stack" data-tr-box style="aspect-ratio: 192 / 254; --pk-ar: .756">
                            <div class="tl-front tl-paper pk-sheet" data-tr-preview></div>
                        </div>
                        <div class="pk-aside">
                            <p class="tl-count" data-tr-info aria-live="polite">{{ $pack['name'] }}</p>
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
                    <x-slot:mini><b data-tr-mini-b>{{ $pack['name'] }}</b><span data-tr-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-tr-print><span data-tr-print-label>{{ $L['print'] }}</span></x-tool.print-button>
                    <x-slot:status><span data-tr-msg></span></x-slot:status>
                    <x-slot:note>{{ $L['note'] }}</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">{{ $L['js'] }}</p></noscript>

            <x-tool.section :n="$bn ? '১' : '1'" :title="$L['paper']">
                <x-tool.segmented name="tr-paper" :label="$L['paper']" :options="$india ? ['a4' => 'A4', 'letter' => 'Letter'] : ['letter' => 'Letter', 'a4' => 'A4']" :value="$india ? 'a4' : 'letter'" />
                <p class="tl-hint">{{ $L['note'] }}</p>
            </x-tool.section>
        </x-tool.bench>

        <div class="tl-after print:hidden">
            <h2 class="tl-h2" id="more">{{ $L['moreH'] }}</h2>
            <p class="tl-lede">{{ ($bought ?? false) ? 'Your bundles page lists every set you bought. The link in your e-mail opens it any time.' : $L['moreP'] }}</p>
            <p class="pl-back"><a href="{{ $library }}" class="tl-all">{{ ($bought ?? false) ? 'Back to your bundles →' : $L['library'] }}</a> <a href="{{ $pack['page'] }}" class="tl-all">{{ $L['back'] }}</a></p>
        </div>
    </article>
</x-layouts.app>
