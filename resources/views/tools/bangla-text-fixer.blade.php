{{-- D378 ভাঙা বাংলা লেখা ঠিক করা: text copied from PDFs put right in the reader's browser (resources/js/tools/fixer.js).
     Each fix can be switched off; what was changed is counted; letters a PDF never gave as text are reported, not guessed. --}}
@php
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
    $opts = ['order' => 'উল্টো জায়গার ি-কার, ে-কার, ৈ-কার', 'spaces' => 'কার-চিহ্নের আগের বাড়তি ফাঁকা', 'lines' => 'অনুচ্ছেদের মাঝের ভাঙা লাইন জোড়া', 'invisible' => 'চোখে না-দেখা চিহ্ন', 'dari' => 'দাঁড়ির আগের ফাঁকা, | থেকে ।'];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="fixer">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'PDF বা পুরোনো ওয়েবসাইট থেকে কপি করা বাংলায় “িক” লেখা আসছে “কি”-র জায়গায়, ো-কার ভেঙে যাচ্ছে, প্রতিটা লাইন ছিঁড়ে যাচ্ছে? এখানে পেস্ট করুন।', 'leadEn' => 'Fix Bengali text broken by copying from a PDF.'])

        <div class="mt-5 grid grid-cols-1 overflow-hidden rounded-3xl border-2 border-navy bg-white shadow-[4px_4px_0_#13212C] md:grid-cols-2">
            <div class="grid grid-rows-[auto_1fr] gap-2 p-4">
                <label for="fx-in" class="text-sm font-extrabold text-ink2">কপি করা লেখা এখানে পেস্ট করুন</label>
                <textarea id="fx-in" data-in rows="5" lang="bn" spellcheck="false" placeholder="আিম েতামােক ভােলাবািস"
                    class="min-h-32 w-full resize-y rounded-xl border-2 border-rule bg-paper p-3 font-serif text-lg leading-relaxed focus:border-sky-deep focus:bg-white md:min-h-64"></textarea>
            </div>
            <div class="grid grid-rows-[auto_1fr_auto] gap-2 border-t-2 border-rule p-4 md:border-l-2 md:border-t-0">
                <span class="text-sm font-extrabold text-ink2" id="fx-out-h">ঠিক করা লেখা</span>
                <div data-out lang="bn" role="region" aria-labelledby="fx-out-h" tabindex="0"
                    class="max-h-[32rem] min-h-32 overflow-auto whitespace-pre-wrap break-words font-serif text-xl leading-relaxed md:min-h-64">
                    <noscript><span class="text-base text-ink2">এই টুলটি চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।</span></noscript>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-copy-out class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">কপি করুন</button>
                    <button type="button" data-save class="{{ $btn }}">টেক্সট ফাইল নামান</button>
                    <button type="button" data-clear class="{{ $btn }}">মুছে দিন</button>
                </div>
            </div>
        </div>
        <fieldset class="mt-3 rounded-2xl border-2 border-rule bg-white p-4">
            <legend class="px-1 text-sm font-extrabold text-ink2">কী কী ঠিক করব</legend>
            <div class="flex flex-wrap gap-x-5">
                @foreach ($opts as $k => $label)
                    <label class="flex min-h-11 items-center gap-2 font-bold"><input type="checkbox" data-opt="{{ $k }}" checked> {{ $label }} <span class="font-normal text-ink2" data-n="{{ $k }}"></span></label>
                @endforeach
            </div>
        </fieldset>
        <p class="mt-2 text-sm text-ink2" data-msg role="status">আপনার লেখা আমাদের কাছে আসে না: সবটাই আপনার ব্রাউজারে হয়।</p>
        <p data-ansi hidden class="mt-2 rounded-2xl bg-sky-tint p-3 font-bold text-sky-night">এটা মনে হচ্ছে বিজয়ে (ANSI) লেখা, ভাঙা ইউনিকোড নয়। <a href="{{ \App\Support\Tools::url('bijoy-converter') }}" class="underline">বিজয় থেকে ইউনিকোড কনভার্টারে দিন →</a></p>
        <p data-unknown hidden class="mt-2 rounded-2xl border-2 border-red p-3 font-bold text-red"></p>

        @include('tools.partials.guide')
        <h2 class="mt-10 font-display text-3xl font-extrabold">কেমন ভুল ঠিক হয়</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full min-w-[20rem] border-collapse text-left">
                <thead><tr class="border-b-2 border-navy"><th class="p-2">কপি করে যা আসে</th><th class="p-2">ঠিক করার পর</th></tr></thead>
                <tbody class="font-serif text-lg">
                    @foreach ([['আিম েতামােক ভােলাবািস', 'আমি তোমাকে ভালোবাসি'], ['িবেকেল মােঠ েখলেত যাব', 'বিকেলে মাঠে খেলতে যাব'], ['আম ার বাড়ি ফির ে এলাম', 'আমার বাড়ি ফিরে এলাম'], ["প্রথম লাইনের লেখা\nপরের লাইনে চলে গেল।", 'প্রথম লাইনের লেখা পরের লাইনে চলে গেল।'], ['শেষ হল |', 'শেষ হল।']] as [$a, $b])
                        <tr class="border-b border-rule"><td class="whitespace-pre-line p-2">{{ $a }}</td><td class="p-2">{{ $b }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
