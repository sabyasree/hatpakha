{{-- "আমার পাঠক" (owner, 2026-11-12): a writer's own numbers, plainly, and a card to share each piece on Facebook.
     Totals only: nothing about any reader is kept or shown. --}}
@php
    use App\Support\Bn;
    $n = fn ($v) => Bn::num((string) $v);
    $max = max(1, $s['days']->max());
    $writerName = $authors->first()?->publicName() ?? $user->name;
    $shares = \App\Support\ShareKit::counts($s['rows']->map(fn ($r) => $r['post']->id)->all());   // D374
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('writer')">
    <x-account-shell tab="writings" :user="$user" :author="$author" :counts="$counts" :two-factor-on="$twoFactorOn" :cert-count="$certCount">
        <a href="{{ \App\Support\Url::to('/account/writings') }}" class="inline-flex min-h-11 items-center text-sm font-bold text-sky-night underline">← {{ __('আমার লেখা') }}</a>
        <h2 class="font-display text-3xl font-extrabold">{{ __('আমার পাঠক') }}</h2>
        <p class="mt-1 text-ink2">{{ __('আপনার লেখা কতবার পড়া হচ্ছে, কতজন লাইক করছেন।') }}</p>

        @if ($s['rows']->isEmpty())
            <div class="mt-6 rounded-3xl border-2 border-dashed border-navy p-6 text-center">
                <p class="text-lg font-bold">{{ __('এখনও আপনার কোনো লেখা প্রকাশিত হয়নি।') }}</p>
                <p class="mt-1 text-ink2">{{ __('লেখা প্রকাশ হলেই এখানে তার পাঠকের হিসাব দেখা যাবে।') }}</p>
                <a href="{{ \App\Support\Url::to('/submit') }}" class="mt-4 inline-flex h-12 items-center rounded-full bg-red px-6 font-bold text-white">{{ __('লেখা পাঠান') }}</a>
            </div>
        @else
            {{-- The four numbers that matter --}}
            <dl class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([['মোট পড়া হয়েছে', $s['reads'], 'বার'], ['গত ৩০ দিনে', $s['month'], 'বার'], ['লাইক করেছেন', $s['likes'], 'জন'], ['সেভ করেছেন', $s['saves'], 'জন']] as [$label, $value, $unit])
                    <div class="rounded-2xl border-2 border-navy bg-white p-4">
                        <dt class="text-sm text-ink2">{{ __($label) }}</dt>
                        <dd class="mt-1 font-display text-3xl font-extrabold leading-none tabular-nums">{{ $n($value) }} <span class="text-base font-bold text-ink2">{{ __($unit) }}</span></dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-3 text-ink2">@if ($s['followers'])<b class="text-navy">{{ __(':count জন', ['count' => $n($s['followers'])]) }}</b> {{ __('আপনাকে ফলো করছেন: নতুন লেখা বেরোলেই তাঁরা জানতে পারেন।') }}@else {{ __('এখনও কেউ ফলো করেননি; লেখক-পাতাটি শেয়ার করলে পাঠকেরা ফলো করতে পারবেন।') }}@endif</p>

            @if ($s['best'] && $s['best']['reads'] > 0)
                <div class="mt-5 flex flex-wrap items-center gap-3 rounded-3xl bg-navy p-5 text-paper">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-peach">{{ __('সবচেয়ে বেশি পড়া') }}</p>
                        <p class="font-serif text-xl font-bold leading-snug">{{ $s['best']['post']->title }}</p>
                        <p class="text-sm text-peach-light">{{ __(':count বার পড়া হয়েছে', ['count' => $n($s['best']['reads'])]) }}</p>
                    </div>
                    <button type="button" class="h-12 rounded-full bg-red px-5 font-bold text-white" data-share-card
                        data-title="{{ $s['best']['post']->title }}" data-by="{{ $writerName }}" data-section="{{ $s['best']['post']->section?->name_bn }}" data-url="{{ \App\Support\ShareKit::link($s['best']['post'], 'l') }}">{{ __('শেয়ার কার্ড বানান') }}</button>
                </div>
            @endif

            {{-- D374: readers the writer's own shares brought (the counted links in the kit) --}}
            @if (array_sum($shares))
                <p class="mt-4 rounded-2xl bg-sky-tint p-4 text-sky-night"><b class="font-display text-2xl tabular-nums">{{ $n(array_sum($shares)) }}</b> {{ __('জন পাঠক আপনার শেয়ার করা লিংক থেকে এসেছেন।') }}</p>
            @else
                <p class="mt-4 text-ink2">{{ __('“শেয়ার-কিট” থেকে লেখা শেয়ার করলে, সেই লিংক থেকে কতজন এলেন তা এখানে দেখবেন।') }}</p>
            @endif

            {{-- 30 days --}}
            <section class="mt-8" aria-labelledby="st-days">
                <h3 id="st-days" class="text-lg font-extrabold">{{ __('গত ৩০ দিন') }}</h3>
                <p class="mt-2 text-sm text-ink2">{{ __('সবচেয়ে বেশি একদিনে:') }} <b class="text-navy">{{ __(':count বার', ['count' => $n($max)]) }}</b> · {{ __('আজ এখনও পর্যন্ত:') }} <b class="text-red">{{ __(':count বার', ['count' => $n($s['days']->last())]) }}</b></p>
                <div class="mt-2 flex h-32 items-end gap-[2px] rounded-2xl border-2 border-rule bg-white p-3" aria-hidden="true">
                    @foreach ($s['days'] as $day => $v)
                        <span class="flex-1 rounded-t-sm {{ $loop->last ? 'bg-red' : 'bg-navy' }}" style="height: {{ max(2, round(100 * $v / $max)) }}%" title="{{ Bn::date(\Illuminate\Support\Carbon::parse($day)) }}: {{ $n($v) }}"></span>
                    @endforeach
                </div>
                <p class="mt-1 flex justify-between text-xs text-ink2"><span>{{ __('৩০ দিন আগে') }}</span><span>{{ __('আজ') }}</span></p>
                <p class="sr-only">{{ __('গত ৩০ দিনে মোট :count বার পড়া হয়েছে; সবচেয়ে বেশি একদিনে :max বার।', ['count' => $n($s['month']), 'max' => $n($max)]) }}</p>
            </section>

            {{-- Each piece --}}
            <section class="mt-8" aria-labelledby="st-pieces">
                <h3 id="st-pieces" class="text-lg font-extrabold">{{ __('প্রতিটি লেখা') }}</h3>
                <ul class="mt-2 divide-y divide-rule border-y border-rule">
                    @foreach ($s['rows'] as $r)
                        <li class="flex flex-wrap items-center gap-3 py-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ $r['post']->url() }}" class="block font-serif text-lg font-bold leading-snug hover:text-red">{{ $r['post']->title }}</a>
                                <p class="text-sm text-ink2">{{ Bn::date($r['post']->published_at) }} · {{ $r['post']->section?->name_bn }}</p>
                                <p class="mt-1 text-sm"><b class="tabular-nums">{{ $n($r['reads']) }}</b> {{ __('বার পড়া · গত ৩০ দিনে :count', ['count' => $n($r['month'])]) }}</p>
                                <p class="text-sm text-ink2">{{ __(':likes জন লাইক করেছেন · :saves জন সেভ করেছেন', ['likes' => $n($r['likes']), 'saves' => $n($r['saves'])]) }}</p>
                                @if (! empty($r['feelings']))<p class="text-sm font-semibold text-sky-night">{{ $r['feelings'] }}</p>@endif
                                @if ($shares[$r['post']->id] ?? 0)<p class="text-sm font-bold text-sky-night">{{ __('আপনার শেয়ার থেকে :count জন পড়তে এসেছেন', ['count' => $n($shares[$r['post']->id])]) }}</p>@endif
                                @if ($r['post']->readers_choice)<p class="text-sm font-bold text-red">পাঠকের পছন্দ · {{ \App\Support\Feelings::monthLabel($r['post']->readers_choice) }}</p>@endif
                            </div>
                            <a href="{{ \App\Support\ShareKit::page($r['post']) }}" class="flex h-11 flex-none items-center rounded-full bg-red px-4 font-bold text-white">{{ __('শেয়ার-কিট') }}</a>
                            <button type="button" class="h-11 flex-none rounded-full border-2 border-navy px-4 font-bold hover:bg-peach-light" data-share-card
                                data-title="{{ $r['post']->title }}" data-by="{{ $writerName }}" data-section="{{ $r['post']->section?->name_bn }}" data-url="{{ \App\Support\ShareKit::link($r['post'], 'l') }}">{{ __('শেয়ার কার্ড') }}</button>
                        </li>
                    @endforeach
                </ul>
            </section>
            <p class="mt-6 text-sm text-ink2">{{ __('কীভাবে গোনা হয়: লেখার পাতা কয়েক সেকেন্ড খোলা থাকলে একবার গোনা হয়। একই জন আধ ঘণ্টার মধ্যে আবার খুললে আর গোনা হয় না। কে পড়েছেন, তা আমরা রাখি না; শুধু মোট সংখ্যা।') }}</p>
            @include('account.partials.special', ['specialPosts' => $s['rows']->map(fn ($r) => $r['post']->id)->all()])
        @endif

        {{-- The share card ("আমার লেখা হাতপাখায়"): drawn in the browser, so Bengali letters come out right. --}}
        @include('partials.share-card-dialog')
    </x-account-shell>
    <script src="{{ asset('js/hp-share-card.js') }}?v=5" defer></script>
</x-layouts.app>
