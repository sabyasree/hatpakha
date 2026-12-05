{{-- D377 বয়স ক্যালকুলেটর: worked out on the server (App\Support\Age); a plain GET form, so it works without JavaScript.
     An answer page is noindex. The Bengali birth date uses App\Support\BanglaDate (Bangladesh by rule, West Bengal if checked). --}}
@php
    use App\Support\Bn;
    $field = 'mt-1 w-full rounded-xl border-2 border-rule bg-paper p-3 text-lg focus:border-sky-deep focus:bg-white';
    $card = 'rounded-2xl border-2 border-rule bg-white p-4';
    $n = fn ($v) => Bn::num((string) $v);
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[1120px] px-5 py-6">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'জন্মতারিখ দিন: বয়স কত বছর, মাস আর দিন, আজ বা যেকোনো তারিখে, যেমন চাকরির বিজ্ঞপ্তির তারিখে। সঙ্গে বাংলা জন্মতারিখ আর পরের জন্মদিন।', 'leadEn' => 'Exact age in years, months and days on any date.'])

        <div class="mt-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6">
            <form method="get" data-bn-required action="{{ \App\Support\Tools::url('bangla-age-calculator') }}#age" class="grid gap-3 sm:grid-cols-[1fr_1fr_9rem_auto] sm:items-end">
                <div><label for="dob" class="text-sm font-extrabold text-ink2">জন্মতারিখ</label>
                    <input id="dob" type="date" name="dob" required min="1900-01-01" max="2100-12-31" value="{{ $born?->toDateString() }}" class="{{ $field }}"></div>
                <div><label for="on" class="text-sm font-extrabold text-ink2">কোন তারিখে বয়স <span class="font-normal">(না বদলালে আজ)</span></label>
                    <input id="on" type="date" name="on" required min="1900-01-01" max="2100-12-31" value="{{ $on->toDateString() }}" class="{{ $field }}"></div>
                <div><label for="limit" class="text-sm font-extrabold text-ink2">বয়সসীমা <span class="font-normal">(ঐচ্ছিক)</span></label>
                    <input id="limit" type="number" name="limit" min="10" max="80" inputmode="numeric" placeholder="যেমন ৩০" value="{{ request('limit') }}" class="{{ $field }}"></div>
                <button class="flex min-h-12 items-center justify-center rounded-full bg-red px-6 font-extrabold text-white">বয়স দেখুন</button>
            </form>
            @if ($error)<p class="mt-3 font-bold text-red" role="alert">{{ $error }}</p>@endif

            @if ($r)
                <div id="age" tabindex="-1" class="mt-5 scroll-mt-24">
                    <p class="text-sm font-extrabold text-ink2">{{ $r['isToday'] ? 'আজ' : $r['onText'].' তারিখে' }} বয়স</p>
                    <p class="mt-1 font-display text-4xl font-extrabold leading-tight sm:text-5xl" data-age>{{ $n($r['y']) }} বছর {{ $n($r['m']) }} মাস {{ $n($r['d']) }} দিন</p>
                    <button type="button" data-copy="বয়স: {{ $n($r['y']) }} বছর {{ $n($r['m']) }} মাস {{ $n($r['d']) }} দিন ({{ $r['onText'] }})" class="mt-2 flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper">কপি করুন</button>
                    @if ($l = $r['limit'])
                        {{-- D379: the circular's limit, as facts only; its own rule decides --}}
                        <p class="mt-3 rounded-2xl border-2 {{ $l['reached'] ? 'border-red' : 'border-navy' }} bg-white p-3 text-lg" data-limit>
                            <b>{{ $n($l['years']) }} বছর {{ $l['reached'] ? 'পূর্ণ হয়েছে' : 'পূর্ণ হবে' }}: {{ $l['date'] }}</b>
                            ({{ $l['gap'] === 0 ? 'ঠিক এই তারিখেই' : ($l['reached'] ? $n($l['gap']).' দিন আগে' : 'আর '.$n($l['gap']).' দিন পরে') }})।
                            <span class="block text-base text-ink2">বয়সসীমা কোন তারিখে ধরা হবে, বিজ্ঞপ্তির নিয়ম মিলিয়ে নিন।</span></p>
                    @endif
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="{{ $card }}"><dt class="text-sm font-extrabold text-ink2">মোট</dt>
                            <dd class="mt-1 font-serif text-xl">{{ $n(number_format($r['days'])) }} দিন<br>{{ $n(number_format($r['weeks'])) }} সপ্তাহ {{ $n($r['weekDays']) }} দিন<br>{{ $n(number_format($r['months'])) }} মাস {{ $n($r['d']) }} দিন</dd></div>
                        <div class="{{ $card }}"><dt class="text-sm font-extrabold text-ink2">জন্ম</dt>
                            <dd class="mt-1 font-serif text-xl">{{ $r['bornText'] }}</dd></div>
                        <div class="{{ $card }}"><dt class="text-sm font-extrabold text-ink2">পরের জন্মদিন</dt>
                            <dd class="mt-1 font-serif text-xl" data-next>@if ($r['nextIn'] === 0)আজ! শুভ জন্মদিন। ({{ $n($r['nextAge']) }} বছর)@else{{ $r['next'] }}<br>আর {{ $n($r['nextIn']) }} দিন বাকি ({{ $n($r['nextAge']) }} বছর হবে)@endif</dd></div>
                        <div class="{{ $card }} sm:col-span-2 lg:col-span-3"><dt class="text-sm font-extrabold text-ink2">বাংলা জন্মতারিখ</dt>
                            <dd class="mt-1 font-serif text-xl" data-bangla-birth>
                                @if ($r['bd'])বাংলাদেশ: {{ $r['bd'] }}@endif
                                @if ($r['bd'] && $r['wb']) · @endif
                                @if ($r['wb'])পশ্চিমবঙ্গ: {{ $r['wb'] }}@endif
                                @if (! $r['bd'] && ! $r['wb'])<span class="font-sans text-base text-ink2">এই তারিখের বাংলা তারিখ আমরা এখনও মিলিয়ে দেখিনি, তাই আন্দাজে দিচ্ছি না।</span>@endif
                            </dd></div>
                    </dl>
                </div>
            @endif
        </div>
        <p class="mt-2 text-sm text-ink2">জন্মতারিখ আমরা কোথাও রাখি না, নামও চাই না।</p>

        @include('tools.partials.guide')
        <p class="mt-6"><a href="{{ \App\Support\Tools::url('bangla-date-converter') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">যেকোনো দিনের বাংলা তারিখ দেখুন →</a></p>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
