{{-- D376/D433 ইংরেজি ⇄ বাংলা তারিখ: worked out on the server with App\Support\BanglaDate (Bangladesh by rule; West Bengal only
     for months checked against published calendars, D303). Works without JavaScript: plain GET forms. Answer pages are noindex.
     D433 look: the two forms on the bench, the answer as calendar leaves (Bangladesh, West Bengal) on the mat. --}}
@php
    use App\Support\BanglaDate;
    use App\Support\Bn;
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    <article class="tl-page">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'যেকোনো ইংরেজি তারিখের বাংলা তারিখ, বার আর ঋতু: বাংলাদেশ আর পশ্চিমবঙ্গ, দুই ক্যালেন্ডারেই। বাংলা থেকে ইংরেজিও।', 'leadEn' => 'English to Bengali date, and back.',
            'facts' => [['১৯৮৮–২১০০', 'যেকোনো তারিখ'], ['দুই ক্যালেন্ডার', 'বাংলাদেশ ও পশ্চিমবঙ্গ'], ['বিনামূল্যে', 'জাভাস্ক্রিপ্ট ছাড়াও চলে']]])

        <x-tool.bench class="tx-bench tx-in-first">
            <x-slot:desk>
                <x-tool.mat label="বাংলা তারিখ" :inches="8">
                    <h2 id="fol" tabindex="-1" class="dc-head">{{ $forward['english'] }}@if ($forward['iso'] === $today->toDateString()) <small>(আজ)</small>@endif</h2>
                    <div class="dc-leaves">
                        <section class="tx-sheet dc-leaf" aria-labelledby="dc-bd">
                            <h3 id="dc-bd">বাংলাদেশ</h3>
                            <p class="dc-date" data-bd>{{ $forward['bd'] }}</p>
                            <p class="text-ink2">{{ $forward['weekday'] }} · {{ $forward['bdSeason'] }}কাল</p>
                            @if ($forward['bdOld'])<p class="tl-hint" data-bd-old>২০১৯-এর আগের তারিখ, তখনকার নিয়মে (১৯৮৭ সালের বাংলা একাডেমি পঞ্জিকা)।</p>@endif
                            @if ($forward['bdUrl'])<a href="{{ $forward['bdUrl'] }}">পুরো মাসের ক্যালেন্ডার →</a>@endif
                        </section>
                        <section class="tx-sheet dc-leaf is-wb" aria-labelledby="dc-wb">
                            <h3 id="dc-wb">পশ্চিমবঙ্গ</h3>
                            @if ($forward['wb'])
                                <p class="dc-date" data-wb>{{ $forward['wb'] }}</p>
                                <p class="text-ink2">{{ $forward['weekday'] }} · {{ $forward['wbSeason'] }}কাল</p>
                                @if ($forward['wbUrl'])<a href="{{ $forward['wbUrl'] }}">পুরো মাসের ক্যালেন্ডার →</a>@endif
                            @else
                                <p class="tl-hint" data-wb-none>এই মাসটা এখনও পঞ্জিকার সঙ্গে মেলানো হয়নি, তাই আন্দাজে তারিখ দিচ্ছি না। <a href="{{ \App\Support\Url::to('/janun/bangla-calendar') }}">মেলানো মাসগুলো ক্যালেন্ডারে দেখুন</a>।</p>
                            @endif
                        </section>
                    </div>
                    @if ($reverse)
                        <div class="tx-sheet is-peach dc-back" id="fol-back" tabindex="-1">
                            @if ($reverse['error'])
                                <p class="relative font-bold text-red" role="alert">{{ $reverse['error'] }}</p>
                            @else
                                <p class="tx-sheet-h"><b>{{ Bn::num((string) $reverse['d']) }} {{ BanglaDate::MONTHS[$reverse['m'] - 1] }} {{ Bn::num((string) $reverse['y']) }} ({{ $reverse['where'] === 'bd' ? 'বাংলাদেশ' : 'পশ্চিমবঙ্গ' }}) =</b></p>
                                <p class="dc-date relative" data-reverse>{{ $reverse['text'] }}</p>
                            @endif
                        </div>
                    @endif
                </x-tool.mat>
            </x-slot:desk>

            <x-tool.section n="১" title="ইংরেজি থেকে বাংলা">
                <form method="get" data-bn-required action="{{ \App\Support\Tools::url('bangla-date-converter') }}#fol">
                    <x-tool.field for="date-in" label="ইংরেজি তারিখ">
                        <input id="date-in" type="date" name="date" value="{{ $day->toDateString() }}" min="{{ \App\Http\Controllers\ToolsController::BD_FROM }}" max="{{ \App\Http\Controllers\ToolsController::BD_TO }}" class="tl-input">
                    </x-tool.field>
                    <button class="tl-print tx-submit">বাংলা তারিখ দেখুন</button>
                </form>
                @if ($error)<p class="tl-hint mt-3 font-bold text-red" role="alert">{{ $error }}</p>@endif
                {{-- D379 (SEO review): the month-by-month calendar is the page for "আজ বাংলা কত তারিখ"; send people there, don't compete --}}
                <p class="mt-2"><a href="{{ \App\Support\Url::to('/janun/bangla-calendar') }}" class="tl-next">পুরো মাসের বাংলা ক্যালেন্ডার, তিথি আর পার্বণ →</a></p>
            </x-tool.section>

            <x-tool.section n="২" title="বাংলা তারিখ থেকে ইংরেজি" id="bangla-theke" class="tx-late">
                <form method="get" data-bn-required action="{{ \App\Support\Tools::url('bangla-date-converter') }}#fol-back">
                    <div class="tl-row2 tl-keep">
                        <x-tool.field for="r-din" label="তারিখ">
                            <input id="r-din" name="din" type="text" inputmode="numeric" maxlength="2" value="{{ $reverse ? Bn::num((string) $reverse['d']) : '' }}" placeholder="১–৩১" required class="tl-input">
                        </x-tool.field>
                        <x-tool.field for="r-mas" label="মাস">
                            <select id="r-mas" name="mas" class="tl-input">
                                @foreach (BanglaDate::MONTHS as $i => $mName)<option value="{{ $i + 1 }}" @selected(($reverse['m'] ?? 0) === $i + 1)>{{ $mName }}</option>@endforeach
                            </select>
                        </x-tool.field>
                    </div>
                    <div class="tl-row2 tl-keep">
                        <x-tool.field for="r-sal" label="সন">
                            <input id="r-sal" name="sal" type="text" inputmode="numeric" maxlength="4" value="{{ Bn::num((string) ($reverse['y'] ?? BanglaDate::bd($today)[0])) }}" required class="tl-input">
                        </x-tool.field>
                        <x-tool.field for="r-where" label="কোন ক্যালেন্ডার">
                            <select id="r-where" name="where" class="tl-input">
                                <option value="bd" @selected(($reverse['where'] ?? 'bd') === 'bd')>বাংলাদেশ</option>
                                <option value="wb" @selected(($reverse['where'] ?? '') === 'wb')>পশ্চিমবঙ্গ</option>
                            </select>
                        </x-tool.field>
                    </div>
                    <button class="tx-btn-navy tx-submit">ইংরেজি তারিখ দেখুন</button>
                </form>
            </x-tool.section>
        </x-tool.bench>

        @include('tools.partials.guide')
        <p class="mt-6"><a href="{{ BanglaDate::url() }}" class="tl-next">বাংলা ক্যালেন্ডার: আজ বাংলা কত তারিখ, তিথি আর পুজো-পার্বণ →</a></p>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
