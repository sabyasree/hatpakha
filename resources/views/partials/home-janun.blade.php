{{-- D311, D368: জেনে রাখুন at the end of the home page, as a short list (the same three ways in as partials.janun-strip) --}}
@php
    $janunToday = rescue(fn () => \App\Http\Controllers\BanglaCalendarController::todayLine(), null, false);
    $janunNext = rescue(fn () => \App\Http\Controllers\BanglaCalendarController::nextFestival(), null, false);
@endphp
<section aria-labelledby="janun-h" data-home="janun">
    <h2 id="janun-h" class="mb-1.5 font-display text-xl font-extrabold md:text-2xl">জেনে রাখুন</h2>
    <a href="{{ \App\Support\BanglaDate::url() }}" class="flex min-h-12 items-center justify-between gap-3 border-t border-rule py-2 hover:text-red">
        <span class="font-bold">বাংলা ক্যালেন্ডার</span><span class="text-right text-ink2">{{ $janunToday[0] ?? 'আজ বাংলা কত তারিখ?' }}</span>
    </a>
    <a href="{{ $janunNext[2] ?? \App\Support\Url::to('/janun/puja/pujor-somoy') }}" class="flex min-h-12 items-center justify-between gap-3 border-t border-rule py-2 hover:text-red">
        <span class="font-bold">পুজোর তিথি ও সময়</span><span class="text-right text-ink2">@if ($janunNext){{ $janunNext[0] }}: {{ \App\Http\Controllers\BanglaCalendarController::short($janunNext[1]) }}@else আপনার দেশের ঘড়িতে @endif</span>
    </a>
    <a href="{{ \App\Support\Url::to('/janun') }}" class="flex min-h-12 items-center justify-between gap-3 border-y border-rule py-2 hover:text-red">
        <span class="font-bold">ভাষার ভাণ্ডার</span><span class="text-right text-ink2">প্রবাদ, বানান, মন্ত্রের মানে</span>
    </a>
</section>
