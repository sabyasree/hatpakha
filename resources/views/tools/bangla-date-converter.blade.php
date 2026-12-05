{{-- D376 ইংরেজি ⇄ বাংলা তারিখ: worked out on the server with App\Support\BanglaDate (Bangladesh by rule; West Bengal only
     for months checked against published calendars, D303). Works without JavaScript: plain GET forms. Answer pages are noindex. --}}
@php
    use App\Support\BanglaDate;
    use App\Support\Bn;
    $field = 'mt-1 w-full rounded-xl border-2 border-rule bg-paper p-3 text-lg focus:border-sky-deep focus:bg-white';
    $card = 'rounded-2xl border-2 border-rule bg-white p-4';
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[1120px] px-5 py-6">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'যেকোনো ইংরেজি তারিখের বাংলা তারিখ, বার আর ঋতু: বাংলাদেশ আর পশ্চিমবঙ্গ, দুই ক্যালেন্ডারেই। নিচে বাংলা থেকে ইংরেজিও।', 'leadEn' => 'English to Bengali date, and back.'])

        <div class="mt-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6">
            <form method="get" data-bn-required action="{{ \App\Support\Tools::url('bangla-date-converter') }}#fol" class="flex flex-wrap items-end gap-3">
                <div class="min-w-0 flex-1 basis-56">
                    <label for="date-in" class="text-sm font-extrabold text-ink2">ইংরেজি তারিখ</label>
                    <input id="date-in" type="date" name="date" value="{{ $day->toDateString() }}" min="{{ \App\Http\Controllers\ToolsController::BD_FROM }}" max="{{ \App\Http\Controllers\ToolsController::BD_TO }}" class="{{ $field }}">
                </div>
                <button class="flex min-h-12 items-center rounded-full bg-red px-6 font-extrabold text-white">বাংলা তারিখ দেখুন</button>
            </form>
            @if ($error)<p class="mt-3 font-bold text-red" role="alert">{{ $error }}</p>@endif
            {{-- D379 (SEO review): the month-by-month calendar is the page for "আজ বাংলা কত তারিখ"; send people there, don't compete --}}
            <p class="mt-2"><a href="{{ \App\Support\Url::to('/janun/bangla-calendar') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">পুরো মাসের বাংলা ক্যালেন্ডার, তিথি আর পার্বণ →</a></p>

            <h2 id="fol" tabindex="-1" class="mt-5 scroll-mt-24 font-display text-2xl font-extrabold">{{ $forward['english'] }}@if ($forward['iso'] === $today->toDateString()) <span class="text-base font-bold text-ink2">(আজ)</span>@endif</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <section class="{{ $card }}">
                    <h3 class="text-sm font-extrabold text-ink2">বাংলাদেশ</h3>
                    <p class="mt-1 font-serif text-3xl font-bold" data-bd>{{ $forward['bd'] }}</p>
                    <p class="text-ink2">{{ $forward['weekday'] }} · {{ $forward['bdSeason'] }}কাল</p>
                    @if ($forward['bdOld'])<p class="mt-1 text-sm text-ink2" data-bd-old>২০১৯-এর আগের তারিখ, তখনকার নিয়মে (১৯৮৭ সালের বাংলা একাডেমি পঞ্জিকা)।</p>@endif
                    @if ($forward['bdUrl'])<a href="{{ $forward['bdUrl'] }}" class="mt-1 inline-flex min-h-11 items-center font-bold text-sky-night underline">পুরো মাসের ক্যালেন্ডার →</a>@endif
                </section>
                <section class="{{ $card }}">
                    <h3 class="text-sm font-extrabold text-ink2">পশ্চিমবঙ্গ</h3>
                    @if ($forward['wb'])
                        <p class="mt-1 font-serif text-3xl font-bold" data-wb>{{ $forward['wb'] }}</p>
                        <p class="text-ink2">{{ $forward['weekday'] }} · {{ $forward['wbSeason'] }}কাল</p>
                        @if ($forward['wbUrl'])<a href="{{ $forward['wbUrl'] }}" class="mt-1 inline-flex min-h-11 items-center font-bold text-sky-night underline">পুরো মাসের ক্যালেন্ডার →</a>@endif
                    @else
                        <p class="mt-1 text-ink2" data-wb-none>এই মাসটা এখনও পঞ্জিকার সঙ্গে মেলানো হয়নি, তাই আন্দাজে তারিখ দিচ্ছি না। <a href="{{ \App\Support\Url::to('/janun/bangla-calendar') }}" class="font-bold text-sky-night underline">মেলানো মাসগুলো ক্যালেন্ডারে দেখুন</a>।</p>
                    @endif
                </section>
            </div>
        </div>

        <h2 class="mt-8 font-display text-2xl font-extrabold" id="bangla-theke">বাংলা তারিখ থেকে ইংরেজি</h2>
        <form method="get" data-bn-required action="{{ \App\Support\Tools::url('bangla-date-converter') }}#fol-back" class="mt-3 grid grid-cols-2 gap-3 rounded-2xl border-2 border-navy bg-white p-4 sm:grid-cols-[1fr_1.4fr_1fr_1.4fr_auto] sm:items-end">
            <div><label for="r-din" class="text-sm font-extrabold text-ink2">তারিখ</label>
                <input id="r-din" name="din" type="text" inputmode="numeric" maxlength="2" value="{{ $reverse ? Bn::num((string) $reverse['d']) : '' }}" placeholder="যেমন ১" required class="{{ $field }}"></div>
            <div><label for="r-mas" class="text-sm font-extrabold text-ink2">মাস</label>
                <select id="r-mas" name="mas" class="{{ $field }}">
                    @foreach (BanglaDate::MONTHS as $i => $mName)<option value="{{ $i + 1 }}" @selected(($reverse['m'] ?? 0) === $i + 1)>{{ $mName }}</option>@endforeach
                </select></div>
            <div><label for="r-sal" class="text-sm font-extrabold text-ink2">সন</label>
                <input id="r-sal" name="sal" type="text" inputmode="numeric" maxlength="4" value="{{ Bn::num((string) ($reverse['y'] ?? BanglaDate::bd($today)[0])) }}" required class="{{ $field }}"></div>
            <div><label for="r-where" class="text-sm font-extrabold text-ink2">কোন ক্যালেন্ডার</label>
                <select id="r-where" name="where" class="{{ $field }}">
                    <option value="bd" @selected(($reverse['where'] ?? 'bd') === 'bd')>বাংলাদেশ</option>
                    <option value="wb" @selected(($reverse['where'] ?? '') === 'wb')>পশ্চিমবঙ্গ</option>
                </select></div>
            <button class="col-span-2 flex min-h-12 items-center justify-center rounded-full bg-navy px-6 font-extrabold text-white sm:col-span-1">ইংরেজি তারিখ দেখুন</button>
        </form>
        @if ($reverse)
            <div class="mt-3 {{ $card }}" id="fol-back" tabindex="-1">
                @if ($reverse['error'])
                    <p class="font-bold text-red" role="alert">{{ $reverse['error'] }}</p>
                @else
                    <p class="text-sm font-extrabold text-ink2">{{ Bn::num((string) $reverse['d']) }} {{ BanglaDate::MONTHS[$reverse['m'] - 1] }} {{ Bn::num((string) $reverse['y']) }} ({{ $reverse['where'] === 'bd' ? 'বাংলাদেশ' : 'পশ্চিমবঙ্গ' }}) =</p>
                    <p class="mt-1 font-serif text-3xl font-bold" data-reverse>{{ $reverse['text'] }}</p>
                @endif
            </div>
        @endif

        @include('tools.partials.guide')
        <p class="mt-6"><a href="{{ BanglaDate::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">বাংলা ক্যালেন্ডার: আজ বাংলা কত তারিখ, তিথি আর পুজো-পার্বণ →</a></p>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
