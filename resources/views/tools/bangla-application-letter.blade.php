{{-- D432 দরখাস্ত ও চিঠি: the main page (/bangla-application-letter/: the rules and every purpose) and a page per purpose
     (/bangla-application-letter/{purpose}/: its sample in both styles, its rules, its questions), all with the same tool.
     The letters, fields and samples come from App\Support\Dorkhasto; the tool fills them in the reader's browser
     (resources/js/tools/application.js + application-page.js), nothing is sent. --}}
@php
    $D = \App\Support\Dorkhasto::class;
    $chip = 'min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
    $field = 'mt-1 w-full rounded-xl border-2 border-rule bg-paper p-3 text-lg focus:border-sky-deep focus:bg-white';
    $label = 'text-sm font-extrabold text-ink2';
    $paper = 'rounded-xl border-2 border-rule bg-white p-5 font-serif text-[15px] leading-[1.9] shadow-[3px_3px_0_#E8DCCB] sm:p-10 sm:text-[17px]';
    $current = $data['slug'];
    $fields = $D::fields($current, 'bd');
    $byGroup = collect($D::PURPOSES)->groupBy('group', true);
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="application">
        <x-side-ad :wide="true" />
        @if ($p)
            <nav aria-label="ব্রেডক্রাম্ব" class="text-sm text-ink2">
                <a href="{{ \App\Support\Url::to('/') }}" class="inline-flex min-h-11 items-center underline hover:text-navy">হাতপাখা</a> <span aria-hidden="true">›</span>
                <a href="{{ \App\Support\Tools::url() }}" class="inline-flex min-h-11 items-center underline hover:text-navy">বাংলা টুলস</a> <span aria-hidden="true">›</span>
                <a href="{{ $D::url() }}" class="inline-flex min-h-11 items-center underline hover:text-navy">{{ $tool['short'] }}</a> <span aria-hidden="true">›</span>
                <span aria-current="page">{{ $p['name'] }}</span>
            </nav>
            <h1 class="mt-1 font-display text-3xl font-extrabold leading-tight sm:text-5xl">{{ $p['name'] }}: নিয়ম ও নমুনা</h1>
            <p class="mt-2 max-w-[70ch] text-ink2">{{ $p['lead'] }} বাংলাদেশ বা পশ্চিমবঙ্গের নিয়ম বেছে নিন; নিচে দুই নিয়মের নমুনাও আছে।</p>
        @else
            @include('tools.partials.head', ['h1' => 'দরখাস্ত ও চিঠি লিখুন: নিয়ম আর নমুনা',
                'lead' => 'ছুটির দরখাস্ত, প্রশংসাপত্র, চাকরির আবেদন, মানপত্র, শোক প্রস্তাব বা বন্ধুকে চিঠি: কী লিখবেন বেছে নিন, বাংলাদেশ বা পশ্চিমবঙ্গের নিয়মে। নাম আর তারিখ দিলেই চিঠি তৈরি, ছাপুন বা কপি করুন।',
                'leadEn' => 'Application and letter writing in Bangla.'])
        @endif

        <div class="mt-5 grid gap-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            {{-- on a phone: what to write and how, then the letter, then the fields; on a computer the letter stays in view --}}
            <div class="flex min-w-0 flex-col gap-4 lg:col-start-1 lg:row-start-1">
                <div>
                    <label for="dk-purpose" class="{{ $label }}">কী লিখবেন</label>
                    <select id="dk-purpose" data-dk-purpose class="{{ $field }} min-h-[3.25rem] font-bold">
                        @foreach ($byGroup as $g => $list)
                            <optgroup label="{{ $D::GROUPS[$g] }}">
                                @foreach ($list as $s => $x)
                                    <option value="{{ $D::url($s) }}" @selected($s === $current)>{{ $x['name'] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div role="group" aria-labelledby="dk-style-label" class="flex flex-wrap gap-2">
                    <span id="dk-style-label" class="{{ $label }} w-full">কোন নিয়মে</span>
                    @foreach ($D::STYLES as $k => $name)
                        <button type="button" data-dk-style="{{ $k }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="{{ $chip }}">{{ $name }}</button>
                    @endforeach
                </div>
            </div>

            <div class="flex min-w-0 flex-col gap-3 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:sticky lg:top-24 lg:self-start">
                <p class="text-sm text-ink2"><mark class="rounded bg-peach-light px-1 text-navy">রং করা</mark> লেখা নমুনা: নিজের তথ্য দিলে বদলে যায়, ফাঁকা রাখলে ছাপা কাগজে দাগ থাকে। <a href="#dk-fields" class="font-bold text-sky-night underline lg:hidden">তথ্য দিন ↓</a></p>
                <div id="dk-paper" data-dk-paper lang="bn" class="{{ $paper }} lg:max-h-[calc(100vh-12rem)] lg:overflow-y-auto">
                    <noscript><p class="font-sans text-base text-ink2">এই টুলটি চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার। নিচে নমুনা আর লেখার নিয়ম আছে।</p></noscript>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-dk-print class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">ছাপুন</button>
                    <button type="button" data-dk-copy class="{{ $btn }}">কপি করুন</button>
                    <button type="button" data-dk-whatsapp class="{{ $btn }}">WhatsApp-এ পাঠান</button>
                </div>
                <p class="text-sm text-ink2" data-dk-msg role="status">যা লেখেন তা আমাদের কাছে আসে না: চিঠি আপনার ফোন বা কম্পিউটারেই তৈরি হয়; নাম, শ্রেণি আর প্রতিষ্ঠান শুধু এই ব্রাউজারে মনে রাখা হয়।</p>
            </div>

            <div id="dk-fields" class="grid min-w-0 content-start gap-3 sm:grid-cols-2 lg:col-start-1 lg:row-start-2">
                @foreach ($fields as $key => $f)
                    <div data-dk-wrap="{{ $key }}" @class(['sm:col-span-2' => in_array($f['type'], ['long', 'gender', 'choice'])])>
                        @if (in_array($f['type'], ['gender', 'choice']))
                            <div role="group" aria-labelledby="dk-l-{{ $key }}" class="flex flex-wrap gap-2">
                                <span id="dk-l-{{ $key }}" class="{{ $label }} w-full" data-dk-label="{{ $key }}">{{ $f['label'] }}</span>
                                @foreach ($f['type'] === 'gender' ? [['m', 'ছাত্র'], ['f', 'ছাত্রী']] : $f['options'] as $o)
                                    <button type="button" data-dk-choice="{{ $key }}" data-value="{{ $o[0] }}" aria-pressed="{{ $o[0] === $f['sample'] ? 'true' : 'false' }}" class="{{ $chip }}">{{ $o[1] }}</button>
                                @endforeach
                            </div>
                        @else
                            <label for="dk-{{ $key }}" class="{{ $label }}" data-dk-label="{{ $key }}">{{ $f['label'] }}@if ($f['optional'] && ! str_contains($f['label'], 'ঐচ্ছিক') && ! str_contains($f['label'], 'ফাঁকা'))<span class="font-normal"> (ঐচ্ছিক)</span>@endif</label>
                            @if ($f['type'] === 'long')
                                <textarea id="dk-{{ $key }}" data-dk-field="{{ $key }}" rows="3" maxlength="600" lang="bn" class="{{ $field }} resize-y font-serif leading-relaxed"></textarea>
                            @elseif ($f['type'] === 'date')
                                <input id="dk-{{ $key }}" data-dk-field="{{ $key }}" type="date" class="{{ $field }} min-h-[3.25rem]">
                            @else
                                <input id="dk-{{ $key }}" data-dk-field="{{ $key }}" type="text" maxlength="120" lang="bn" autocomplete="off" class="{{ $field }}">
                            @endif
                            @if ($f['hint'])<span class="mt-1 block text-sm text-ink2" data-dk-hint="{{ $key }}">{{ $f['hint'] }}</span>@endif
                        @endif
                    </div>
                    @if ($key === 'to' && isset($fields['from']))
                        {{-- D432 review: an end date before the start is said aloud, and the letter leaves the dates blank --}}
                        <p data-dk-warn role="alert" hidden class="rounded-xl border-2 border-red bg-white p-3 font-bold text-red sm:col-span-2"></p>
                    @endif
                @endforeach
                <div class="flex flex-wrap gap-2 sm:col-span-2">
                    <a href="#dk-paper" class="{{ $btn }} lg:hidden">↑ চিঠিটা দেখুন</a>
                    <button type="button" data-dk-reset class="{{ $btn }}">সব মুছে নতুন করে</button>
                </div>
            </div>
        </div>
        <script type="application/json" data-dk-data>{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

        @include('tools.partials.guide')

        @if ($p)
            {{-- D432 review: the general how-to lives once, on the main page --}}
            <p class="mt-6 text-ink2">টুলটা কীভাবে চালাবেন আর দরখাস্তের প্রতিটি অংশের নিয়ম: <a href="{{ $D::url() }}" class="font-bold text-sky-night underline">দরখাস্ত লেখার নিয়ম, ধাপে ধাপে →</a></p>

            <h2 class="mt-10 font-display text-3xl font-extrabold">নমুনা: {{ $p['name'] }}</h2>
            <p class="mt-2 max-w-[70ch] text-ink2">“ক খ গ” নমুনার নাম; নিজের নাম, প্রতিষ্ঠান আর তারিখ বসিয়ে লিখুন, বা ওপরের টুলে তথ্য দিয়ে তৈরি চিঠি ছাপুন।</p>
            <div class="mt-4 grid gap-5 lg:grid-cols-2">
                @foreach ($D::STYLES as $style => $name)
                    <section class="min-w-0">
                        <h3 class="font-display text-xl font-extrabold">{{ $name }}ের নিয়মে</h3>
                        <div class="{{ $paper }} mt-2" lang="bn">@include('tools.partials.letter', ['blocks' => $D::sample($current, $style, $today)])</div>
                    </section>
                @endforeach
            </div>

            <h2 class="mt-10 font-display text-3xl font-extrabold">লেখার নিয়ম</h2>
            <ul class="mt-4 max-w-[75ch] list-disc space-y-2 pl-6 font-serif text-lg leading-relaxed marker:text-red">
                @foreach ($p['guide'] as $g)<li>{{ $g }}</li>@endforeach
            </ul>
        @else
            <h2 class="mt-10 font-display text-3xl font-extrabold">দরখাস্ত লেখার নিয়ম</h2>
            <p class="mt-2 max-w-[75ch] font-serif text-lg leading-relaxed">দরখাস্ত বা আবেদনপত্র কোনো পদের মানুষের কাছে কিছু চেয়ে লেখা হয়, তাই এর একটা বাঁধা ধাঁচ আছে। ওপর থেকে নিচে পরপর এই অংশগুলো থাকে। বাংলাদেশ আর পশ্চিমবঙ্গে কয়েকটা কথা আলাদা:</p>
            <div class="mt-4 overflow-x-auto rounded-2xl border-2 border-rule bg-white">
                <table class="w-full min-w-[640px] text-left">
                    <thead class="bg-paper font-display"><tr><th class="p-3">অংশ</th><th class="p-3">বাংলাদেশ</th><th class="p-3">পশ্চিমবঙ্গ</th></tr></thead>
                    <tbody class="divide-y-2 divide-rule font-serif">
                        @foreach ([
                            ['১. প্রাপক', 'বরাবর / প্রধান শিক্ষক / বিদ্যালয়ের নাম / ঠিকানা।', 'মাননীয় প্রধান শিক্ষক মহাশয় সমীপেষু, / বিদ্যালয়ের নাম, / ঠিকানা।'],
                            ['২. বিষয়', 'বিষয়: অসুস্থতার জন্য ছুটির আবেদন।', 'বিষয়: অসুস্থতার জন্য ছুটির আবেদন।'],
                            ['৩. সম্ভাষণ', 'জনাব,', 'মহাশয়,'],
                            ['৪. মূল অংশ', 'বিনীত নিবেদন এই যে, … (কে আপনি, কী হয়েছে)', 'সবিনয় নিবেদন এই যে, … (কে আপনি, কী হয়েছে)'],
                            ['৫. প্রার্থনা', 'অতএব, মহোদয়ের কাছে বিনীত প্রার্থনা, … দিয়ে বাধিত করবেন।', 'অতএব, মহাশয়ের কাছে আমার বিনীত অনুরোধ, … দিয়ে বাধিত করবেন।'],
                            ['৬. বিদায় সম্ভাষণ', 'বিনীত নিবেদক / আপনার একান্ত বাধ্যগত ছাত্র', 'বিনীত / আপনার একান্ত অনুগত ছাত্র'],
                            ['৭. পরিচয়', 'নাম, শ্রেণি, শাখা, রোল', 'নাম, শ্রেণি, বিভাগ, রোল'],
                            ['৮. তারিখ', 'নিচে বাঁ দিকে, “বিনীত নিবেদক”-এর পাশে', 'নিচে বাঁ দিকে, তার নিচে স্থান'],
                        ] as [$part, $bd, $wb])
                            <tr><th class="p-3 font-display whitespace-nowrap">{{ $part }}</th><td class="p-3">{{ $bd }}</td><td class="p-3">{{ $wb }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <h3 class="mt-6 font-display text-xl font-extrabold">ভালো দরখাস্তের কয়েকটি কথা</h3>
            <ul class="mt-2 max-w-[75ch] list-disc space-y-2 pl-6 font-serif text-lg leading-relaxed marker:text-red">
                <li>এক দরখাস্তে এক বিষয়। বিষয়ের লাইন পড়েই যেন বোঝা যায় কী চাইছেন।</li>
                <li>কে আপনি, কী হয়েছে, কী চান: এই তিনটে কথা ছোট ছোট বাক্যে। অপ্রয়োজনীয় বর্ণনা বাদ দিন।</li>
                <li>দিন, তারিখ আর সংখ্যা স্পষ্ট লিখুন; দিনের সংখ্যা অঙ্কে ও কথায়, যেমন ৩ (তিন) দিন।</li>
                <li>চলিত ভাষায় লিখুন, সাধু আর চলিত মেশাবেন না। জমা দেওয়ার আগে বানান আর নাম একবার মিলিয়ে নিন।</li>
                <li>কাগজের বাঁ দিকে আর ওপরে-নিচে খানিকটা জায়গা ছাড়ুন; হাতে লিখলে পরিষ্কার অক্ষরে, কাটাকুটি ছাড়া।</li>
            </ul>
            <h3 class="mt-6 font-display text-xl font-extrabold">চিঠি লেখার নিয়ম</h3>
            <p class="mt-2 max-w-[75ch] font-serif text-lg leading-relaxed">ব্যক্তিগত চিঠির ধাঁচ আলাদা: ওপরে ডানে স্থান ও তারিখ, তারপর সম্বোধন (“প্রিয় …”, বড়দের “শ্রদ্ধেয় …”), কুশল, মূল কথা, আর শেষে ডানে “ইতি” ও নাম। বিষয় লাগে না। নমুনা দেখুন: <a href="{{ $D::url('bondhuke-chithi') }}" class="font-bold text-sky-night underline">বন্ধুকে চিঠি</a>। মানপত্র আর শোক প্রস্তাবেরও নিজস্ব ধাঁচ আছে, তাদের পাতায় নিয়ম দেওয়া আছে।</p>
        @endif

        <h2 class="mt-10 font-display text-3xl font-extrabold">{{ $p ? 'আরও দরখাস্ত ও চিঠির নমুনা' : 'সব দরখাস্ত ও চিঠির নমুনা' }}</h2>
        <div class="mt-4 grid gap-5 md:grid-cols-2">
            @foreach ($byGroup as $g => $list)
                <section>
                    <h3 class="font-display text-xl font-extrabold">{{ $D::GROUPS[$g] }}</h3>
                    <ul class="mt-2 grid gap-2">
                        @foreach ($list as $s => $x)
                            <li><a href="{{ $D::url($s) }}" @if ($s === $purpose) aria-current="page" @endif
                                class="flex min-h-11 flex-col justify-center rounded-2xl border-2 px-4 py-2 hover:bg-paper {{ $s === $purpose ? 'border-rule bg-paper' : 'border-navy bg-white' }}">
                                <b class="font-display text-lg">{{ $x['name'] }} →</b>@unless ($p)<span class="text-sm text-ink2">{{ $x['lead'] }}</span>@endunless</a></li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
        @if ($p)
            <p class="mt-3"><a href="{{ $D::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">দরখাস্ত লেখার নিয়ম: সব অংশ, বাংলাদেশ ও পশ্চিমবঙ্গের তফাত →</a></p>
        @endif

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
