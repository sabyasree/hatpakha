{{-- The computer's "পড়ুন" menu (board DNav1): the phone's পড়ুন sheet laid out wide. গল্প, কবিতা, ধারাবাহিক first; every section
     by group; the ways to find something; where the reader stopped and the latest issue. Full width under the header. --}}
@php
    use App\Support\Url;
    $prGroups = collect($menu['groups'] ?? []);
    $prLit = $prGroups->firstWhere('label', \App\Models\Section::GROUPS['literature']);
    $prRest = $prGroups->reject(fn ($g) => $g['label'] === \App\Models\Section::GROUPS['literature'])->values();
    $prResume = ($u = auth()->user()) && $u->reading_history ? rescue(fn () => \App\Support\ReadingHistory::unfinished($u, 1)->first(), null, false) : null;
    $prShelves = \App\Http\Controllers\ShelfController::live();
    $prFind = array_merge(
        \App\Support\Topics::live() !== [] ? [[Url::to('/bishoy'), __(\App\Support\Doors::nav('/bishoy')), __('ভূতের গল্প, প্রেমের কবিতা…')]] : [],   // D293: only when topics are live
        [[Url::to('/lekhok'), __(\App\Support\Doors::nav('/lekhok')), __('সব লেখক, নাম ধরে')], [Url::to('/pathoker-pochhondo'), __(\App\Support\Doors::nav('/pathoker-pochhondo')), __('পাঠকের ভালো লাগা লেখা')]],
        collect($prShelves)->map(fn ($name, $slug) => [Url::to('/tak/'.$slug), __(\App\Support\Doors::menuWord($name)), __(\App\Http\Controllers\ShelfController::SHELVES[$slug][1] ?? '')])->values()->all(),
        \App\Models\Collection::live() ? [[Url::to('/sonkolon'), __(\App\Support\Doors::nav('/sonkolon')), __('বিষয় ধরে বাছাই করা লেখা')]] : [],
        [[Url::to('/notun-lekha'), __(\App\Support\Doors::nav('/notun-lekha')), __('গত পাঁচ দিনের, দিন ধরে')]],
        [[Url::to('/archive'), __(\App\Support\Doors::nav('/archive')), __(':year থেকে, সংখ্যা ও সংকলন সহ', ['year' => \App\Support\Bn::num('2012')])]],
    );
    // D487: the English writing that has no section of its own in the lists, and the door's one live item
    $prFind[] = [\App\Support\Gitanjali::url(), 'Gitanjali', 'Tagore, song by song · in English'];
    $prLive = \App\Support\DoorsMenu::liveItem('read');
    $prDoor = collect(\App\Support\Doors::list())->firstWhere('key', 'read');
    $prIssue = $hpIssue ?? null;
    $prIssueCount = $prIssue ? (int) rescue(fn () => $prIssue->posts()->published()->count(), 0, false) : 0;
    $prThisMonth = $prIssue && $prIssue->slug === now('Asia/Kolkata')->format('Y-m');
    $prHead = 'mb-1.5 border-b-2 border-navy pb-2 text-sm font-extrabold text-ink2';
    $prLink = 'flex min-h-11 items-center border-b border-rule py-1 text-[17px] font-semibold leading-snug last:border-b-0 hover:text-red';
@endphp
<section id="dnav-porun" data-dnav-panel hidden aria-labelledby="dnav-porun-h"
    class="absolute inset-x-0 top-full z-10 mt-0.5 overflow-y-auto overscroll-contain border-b-2 border-navy bg-paper text-navy shadow-[0_6px_0_rgb(19_33_44/0.12)]">
    <p id="dnav-porun-h" class="sr-only">{{ __('পড়ুন') }}</p>
    <div class="mx-auto grid max-w-[1320px] grid-cols-4 gap-6 px-5 pb-8 pt-7 lg:grid-cols-[13rem_1fr_1fr_1fr_16rem] xl:grid-cols-[15rem_1fr_1fr_1fr_18rem] xl:gap-8">
        <div class="flex flex-col gap-2.5">
            <a href="{{ Url::to('/category/short-stories') }}" class="block rounded-2xl border-2 border-navy bg-peach-light px-4 py-3 hover:shadow-[3px_3px_0_#13212C]"><span class="block text-[22px] font-extrabold">{{ __('গল্প') }}</span><span class="block text-sm text-ink2">{{ __('ছোটগল্প, অণুগল্প') }}</span></a>
            <a href="{{ Url::to('/category/poetry') }}" class="block rounded-2xl border-2 border-navy bg-sky-tint px-4 py-3 hover:shadow-[3px_3px_0_#13212C]"><span class="block text-[22px] font-extrabold">{{ __('কবিতা') }}</span><span class="block text-sm text-ink2">{{ __('নতুন ও পরিচিত কবিদের কবিতা') }}</span></a>
            <a href="{{ Url::to('/dharabahik') }}" class="block rounded-2xl border-2 border-navy bg-white px-4 py-3 hover:shadow-[3px_3px_0_#13212C]"><span class="block text-[19px] font-extrabold">{{ __(\App\Support\Doors::nav('/dharabahik')) }}</span><span class="block text-sm text-ink2">{{ __('পর্বে পর্বে গল্প ও উপন্যাস') }}</span></a>
        </div>
        <div>
            @if ($prLit)
                <p class="{{ $prHead }}">{{ __($prLit['label']) }}</p>
                <ul aria-label="{{ __($prLit['label']) }}">
                    @foreach ($prLit['links'] as [$name, $href, $lang])
                        <li><a href="{{ $href }}" @if ($lang === 'en') lang="en" @endif class="{{ $prLink }}">{{ $name }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div>
            @foreach ($prRest as $g)
                <p class="{{ $prHead }} {{ $loop->first ? '' : 'mt-4' }}">{{ __(\App\Support\Doors::menuWord($g['label'])) }}</p>
                <ul aria-label="{{ __(\App\Support\Doors::menuWord($g['label'])) }}">
                    @foreach ($g['links'] as [$name, $href, $lang])
                        <li><a href="{{ $href }}" @if ($lang === 'en') lang="en" @endif class="{{ $prLink }}">{{ $name }}</a></li>
                    @endforeach
                </ul>
            @endforeach
        </div>
        <div>
            <p class="{{ $prHead }}">{{ __('খুঁজে পড়ুন') }}</p>
            <ul aria-label="{{ __('খুঁজে পড়ুন') }}">
                @foreach ($prFind as [$href, $name, $sub])
                    <li><a href="{{ $href }}" class="{{ $prLink }}"><span>{{ $name }}@if (filled($sub))<span class="block text-[13px] font-medium text-ink2">{{ $sub }}</span>@endif</span></a></li>
                @endforeach
            </ul>
        </div>
        {{-- where the reader stopped, and the latest issue; on a tablet a strip under the four columns --}}
        <div class="col-span-4 flex flex-row items-start gap-3 lg:col-span-1 lg:flex-col">
            @if ($prResume)
                <a href="{{ $prResume->url() }}#resume-{{ $prResume->progress }}" class="block min-w-0 flex-1 rounded-2xl border-2 border-navy bg-white p-3 hover:shadow-[3px_3px_0_#13212C] lg:w-full lg:flex-none">
                    <span class="block text-[13px] font-extrabold text-red">{{ __('পড়া চালিয়ে যান') }} · {{ \App\Support\Bn::num((string) $prResume->progress) }}%</span>
                    <span class="block truncate font-serif text-[17px] font-bold">{{ $prResume->title }}</span>
                    <span class="mt-1.5 block h-1.5 rounded-full bg-rule"><span class="block h-1.5 rounded-full bg-red" style="width: {{ max(0, min(100, (int) $prResume->progress)) }}%"></span></span>
                </a>
            @endif
            @guest
                {{-- a guest's unfinished piece, remembered on this device only (resources/js/desk-nav.js fills and shows it) --}}
                <a data-dnav-resume hidden href="#" class="block min-w-0 flex-1 rounded-2xl border-2 border-navy bg-white p-3 hover:shadow-[3px_3px_0_#13212C] lg:w-full lg:flex-none">
                    <span class="block text-[13px] font-extrabold text-red">{{ __('পড়া চালিয়ে যান') }} · <span data-dnav-resume-pct></span>%</span>
                    <span data-dnav-resume-title class="block truncate font-serif text-[17px] font-bold"></span>
                    <span class="mt-1.5 block h-1.5 rounded-full bg-rule"><span data-dnav-resume-bar class="block h-1.5 w-0 rounded-full bg-red"></span></span>
                </a>
            @endguest
            @if ($prLive)
                {{-- D487: the newest episode of a running serial --}}
                <a href="{{ $prLive['url'] }}" data-door-live="read" class="block min-w-0 flex-1 rounded-2xl border-2 border-navy bg-peach-light p-3 hover:shadow-[3px_3px_0_#13212C] lg:w-full lg:flex-none">
                    <span class="block text-[13px] font-extrabold text-ink2">{{ __($prLive['kicker']) }}</span>
                    <span class="block font-serif text-[17px] font-bold leading-snug">{{ $prLive['title'] }}</span>
                    <span class="block truncate text-sm text-ink2">{{ $prLive['sub'] }}</span>
                </a>
            @endif
            <div class="flex min-w-0 flex-1 items-center gap-3.5 rounded-2xl bg-navy p-3.5 text-white lg:w-full lg:flex-none">
                @if ($prIssue)
                    <a href="{{ $prIssue->url() }}" class="flex-none" tabindex="-1" aria-hidden="true"><x-issue-cover :issue="$prIssue" size="sm" class="!h-[7.5rem] !w-[5.25rem] !shadow-none" /></a>
                    <span class="min-w-0">
                        <span class="block text-[13px] font-extrabold text-peach">{{ $prThisMonth ? __('এই মাসের সংখ্যা') : __('সাম্প্রতিক সংখ্যা') }}</span>
                        <a href="{{ $prIssue->url() }}" class="my-1 block text-xl font-extrabold leading-tight hover:underline">{{ $prIssue->title }}</a>
                        @if ($prIssueCount > 0)<span class="block text-sm">{{ __(':countটি লেখা', ['count' => \App\Support\Bn::num((string) $prIssueCount)]) }}</span>@endif
                        <a href="{{ Url::to('/sonkha') }}" class="inline-flex min-h-11 items-center font-bold underline underline-offset-2">{{ __('সব সংখ্যা') }} →</a>
                    </span>
                @else
                    <x-fan class="h-12 w-24 flex-none" />
                    <a href="{{ Url::to('/sonkha') }}" class="inline-flex min-h-11 items-center font-bold underline underline-offset-2">{{ __('সব সংখ্যা') }} →</a>
                @endif
            </div>
        </div>
        <p class="col-span-full -mt-2 border-t-2 border-navy pt-1"><a href="{{ $prDoor['url'] }}" class="inline-flex min-h-11 items-center font-extrabold text-red hover:underline">{{ __($prDoor['all']) }} →</a></p>
    </div>
</section>
