{{-- D433 (UX review): the free tools, found from the front page: a light strip of the most used ones (each with a small drawing
     of what it makes) and the English printables, after "কী পড়বেন আজ?". A phone: one row to swipe; a computer: two rows of four. D484: the children's printables and the coloring pages are in it. --}}
@php
    $T = \App\Support\Tools::class;
    $homeTools = collect([
        ['bangla-application-letter', 'ছুটির দরখাস্ত, আবেদনপত্র'],
        ['bijoy-converter', 'বিজয় থেকে ইউনিকোড, উল্টোটাও'],
        ['bangla-typing', 'ইংরেজি অক্ষরে বাংলা লিখুন'],
        ['bangla-invitation-card', 'বিয়ে, অন্নপ্রাশন, জন্মদিন'],
    ])->filter(fn ($t) => isset($T::LIST[$t[0]]))->map(fn ($t) => ['slug' => $t[0], 'href' => $T::url($t[0]), 'name' => $T::LIST[$t[0]]['short'], 'line' => $t[1], 'lang' => null])
        ->push(['slug' => 'bingo-card-generator', 'href' => \App\Support\Printables::url(), 'name' => 'Free printables', 'line' => 'Kids worksheets, bingo, calendars', 'lang' => 'en'])
        // D484 (UX and SEO review 2026-12-24): the children's printables and the coloring pages were three and four taps from the front page
        ->push(['slug' => null, 'kind' => 'tracing', 'href' => \App\Support\KidsHub::url(), 'name' => 'ছোটদের ছাপার পাতা', 'line' => 'লেখা বোলানো, অঙ্ক, ধাঁধা (ইংরেজিতে)', 'lang' => null]);
    if (rescue(fn () => \App\Support\ColoringPages::listed() !== [], false, false)) {
        $homeTools->push(['slug' => null, 'kind' => 'paper', 'href' => \App\Support\ColoringPages::url(), 'name' => 'রং করার পাতা', 'line' => 'ছবি ছেপে রং করুন (ইংরেজিতে)', 'lang' => null]);
    }
@endphp
<section class="mx-auto max-w-[1320px] py-6 pl-4 sm:px-5 lg:order-4 lg:col-span-12 lg:mx-0 lg:max-w-none lg:p-0" aria-labelledby="tools-h" data-home="tools">
    <div class="flex items-baseline justify-between gap-3 pr-4 sm:pr-0 lg:border-t-2 lg:border-navy lg:pt-3">
        <h2 id="tools-h" class="font-display text-xl font-extrabold md:text-2xl lg:text-[26px]">কাজের টুল <span class="text-base font-bold text-ink2 md:text-lg">বিনামূল্যে</span></h2>
        <a href="{{ $T::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night" aria-label="সব বাংলা টুল">সব টুল →</a>
    </div>
    <ul class="mt-2 flex snap-x gap-3 overflow-x-auto pb-2 pr-4 [scrollbar-width:none] sm:pr-0 lg:grid lg:grid-cols-4 lg:gap-x-5 lg:gap-y-3 lg:overflow-visible lg:pb-0">
        @foreach ($homeTools as $t)
            <li class="w-[10rem] flex-none snap-start lg:w-auto">
                <a href="{{ $t['href'] }}"{!! $t['lang'] ? ' lang="en"' : '' !!} class="group flex h-full flex-col items-start gap-1.5 rounded-2xl border-2 border-navy bg-white p-3 hover:bg-peach-light lg:flex-row lg:items-center lg:gap-3">
                    @if ($t['slug'])<x-tool.picture :slug="$t['slug']" class="!h-[42px] !w-14 flex-none" />@else<x-tool.picture :kind="$t['kind']" class="!h-[42px] !w-14 flex-none" />@endif
                    <span class="min-w-0 leading-tight"><span class="block font-extrabold group-hover:text-red">{{ $t['name'] }}</span><span class="mt-0.5 block text-sm text-ink2">{{ $t['line'] }}</span></span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
