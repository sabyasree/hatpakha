{{-- D311, D368: জেনে রাখুন at the end of the home page, as a short list: the calendar, festival times, the language pages --}}
@php
    $janunToday = rescue(fn () => \App\Http\Controllers\BanglaCalendarController::todayLine(), null, false);
    $janunNext = rescue(fn () => \App\Http\Controllers\BanglaCalendarController::nextFestival(), null, false);
@endphp
<section aria-labelledby="janun-h" data-home="janun" class="lg:order-11 lg:col-span-5 lg:self-start">
    <div class="flex items-baseline justify-between gap-3 lg:mb-2 lg:border-t-2 lg:border-navy lg:pt-3">
        <h2 id="janun-h" class="mb-1.5 font-display text-xl font-extrabold md:text-2xl lg:mb-0 lg:text-[26px]">জেনে রাখুন</h2>
        <a href="{{ \App\Support\Url::to('/janun') }}" class="hidden min-h-11 items-center font-bold text-sky-night lg:inline-flex" aria-label="জেনে রাখুন: সব">সব →</a>
    </div>
    <a href="{{ \App\Support\BanglaDate::url() }}" class="flex min-h-12 items-center justify-between gap-3 border-t border-rule py-2 hover:text-red">
        <span class="font-bold">বাংলা ক্যালেন্ডার</span><span class="text-right text-ink2">{{ $janunToday[0] ?? 'আজ বাংলা কত তারিখ?' }}</span>
    </a>
    @if (now('America/New_York')->month >= 11)
        {{-- D393 (owner, 2026-12-06): in November and December, when next year's calendar is printed, the English printables --}}
        @php($usYear = \App\Support\Printables::calendarYear())
        <a href="{{ \App\Support\Printables::url('printable-calendar-'.$usYear) }}" lang="en" data-home="us-calendar" class="flex min-h-12 items-center justify-between gap-3 border-t border-rule py-2 hover:text-red">
            <span class="font-bold">{{ $usYear }} printable calendar</span><span class="text-right text-ink2">US holidays · free printables</span>
        </a>
    @endif
    {{-- D490: the times page exists only once two festivals have checked times; before that the row is not shown --}}
    @if ($janunNext || \App\Support\FestivalPlan::pageLive())
    <a href="{{ $janunNext[2] ?? \App\Support\Url::to('/janun/puja/pujor-somoy') }}" data-home="puja-times" class="flex min-h-12 items-center justify-between gap-3 border-t border-rule py-2 hover:text-red">
        <span class="font-bold">পুজোর তিথি ও সময়</span><span class="text-right text-ink2">@if ($janunNext){{ $janunNext[0] }}: {{ \App\Http\Controllers\BanglaCalendarController::short($janunNext[1]) }}@else আপনার দেশের ঘড়িতে @endif</span>
    </a>
    @endif
    {{-- D433: the দরখাস্ত writer moved to the tools strip; D487: the strip is gone, the tools are behind the "বানিয়ে ছাপুন" door (partials.home-doors) --}}
    {{-- D413: straight to the part once it has a live page (its address is 404 before that) --}}
    <a href="{{ \App\Support\Url::to(\App\Http\Controllers\JanunController::sectionLive('bhasha') ? '/janun/bhasha' : '/janun') }}" class="flex min-h-12 items-center justify-between gap-3 border-y border-rule py-2 hover:text-red">
        <span class="font-bold">ভাষার ভাণ্ডার</span><span class="text-right text-ink2">প্রবাদ, বানান, মন্ত্রের মানে</span>
    </a>
</section>
