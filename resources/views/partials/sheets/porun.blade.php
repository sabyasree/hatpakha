{{-- D369 (owner, 2026-12-02; UX review): "পড়ুন" in the phone's bottom bar. কবিতা and গল্প were two tabs; one sheet now
     holds every way into reading: where the reader stopped (signed in), গল্প and কবিতা, serials, this month's issue,
     short reads, live topics. Opened and closed like the আরও sheet (resources/js/app.js, data-sheet). --}}
@php
    use App\Support\Url;
    $pIssue = \App\Models\Issue::latestLive();
    $pResume = ($u = auth()->user()) && $u->reading_history ? rescue(fn () => \App\Support\ReadingHistory::unfinished($u, 1)->first(), null, false) : null;
    $pShelves = \App\Http\Controllers\ShelfController::live();
    $pTopics = array_slice(\App\Support\Topics::liveIn(), 0, 5, true);
    $pRow = 'flex min-h-14 items-center gap-3 border-b border-rule px-1 py-2 hover:bg-peach-light';
@endphp
<div data-sheet="porun" hidden class="md:hidden">
    <button type="button" data-sheet-close class="fixed inset-0 z-30 block h-full w-full cursor-default bg-navy/55" aria-label="{{ __('বন্ধ করুন') }}" tabindex="-1"></button>
    <section id="porun-sheet" role="dialog" aria-modal="true" aria-labelledby="porun-sheet-h"
        class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-[35] flex max-h-[calc(100dvh-9rem-env(safe-area-inset-bottom))] flex-col rounded-t-3xl border-t-2 border-navy bg-paper">
        <div class="flex flex-none items-center justify-between px-4 pb-2 pt-3">
            <h2 id="porun-sheet-h" class="font-display text-2xl font-extrabold">{{ __('পড়ুন') }}</h2>
            <button type="button" data-sheet-close class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-navy bg-white text-lg font-extrabold" aria-label="{{ __('বন্ধ করুন') }}">✕</button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 pb-5">
            @guest
                {{-- a guest's unfinished piece, remembered on this device only (resources/js/app.js fills and shows it) --}}
                <a data-local-resume hidden href="#" class="mb-3 flex items-center gap-3 rounded-2xl bg-sky-tint p-3 text-sky-night">
                    <span class="min-w-0 flex-1"><span class="block text-sm font-bold">{{ __('পড়া চালিয়ে যান') }} · <span data-local-resume-pct></span>%</span><span data-local-resume-title class="block truncate font-serif text-lg font-bold"></span></span><span aria-hidden="true">›</span>
                </a>
            @endguest
            @if ($pResume)
                <a href="{{ $pResume->url() }}#resume-{{ $pResume->progress }}" class="mb-3 flex items-center gap-3 rounded-2xl bg-sky-tint p-3 text-sky-night">
                    <span class="min-w-0 flex-1"><span class="block text-sm font-bold">{{ __('পড়া চালিয়ে যান') }} · {{ \App\Support\Bn::num((string) $pResume->progress) }}%</span><span class="block truncate font-serif text-lg font-bold">{{ $pResume->title }}</span></span><span aria-hidden="true">›</span>
                </a>
            @endif
            <div class="grid grid-cols-2 gap-2.5">
                <a href="{{ Url::to('/category/short-stories') }}" class="flex min-h-20 flex-col justify-end rounded-2xl border-2 border-navy bg-peach-light p-3 shadow-[3px_3px_0_#13212C]"><span class="text-xl font-extrabold">{{ __('গল্প') }}</span><span class="text-sm text-ink2">{{ __('ছোটগল্প, অণুগল্প') }}</span></a>
                <a href="{{ Url::to('/category/poetry') }}" class="flex min-h-20 flex-col justify-end rounded-2xl border-2 border-navy bg-sky-tint p-3 shadow-[3px_3px_0_#13212C]"><span class="text-xl font-extrabold">{{ __('কবিতা') }}</span><span class="text-sm text-ink2">{{ __('নতুন ও পরিচিত কবিদের কবিতা') }}</span></a>
            </div>
            <div class="mt-3">
                <a href="{{ Url::to('/dharabahik') }}" class="{{ $pRow }}"><span class="min-w-0 flex-1 text-lg font-bold">{{ __(\App\Support\Doors::nav('/dharabahik')) }}<span class="block text-sm font-medium text-ink2">{{ __('পর্বে পর্বে গল্প ও উপন্যাস') }}</span></span><span class="text-ink2" aria-hidden="true">›</span></a>
                @if ($pIssue)
                    <a href="{{ $pIssue->url() }}" class="{{ $pRow }}"><span class="min-w-0 flex-1 text-lg font-bold">{{ __('এই মাসের সংখ্যা') }}<span class="block text-sm font-medium text-ink2">{{ $pIssue->title }}</span></span><span class="text-ink2" aria-hidden="true">›</span></a>
                @endif
                @foreach ($pShelves as $shelfSlug => $shelfName)
                    <a href="{{ Url::to('/tak/'.$shelfSlug) }}" class="{{ $pRow }}"><span class="min-w-0 flex-1 text-lg font-bold">{{ __(\App\Support\Doors::menuWord($shelfName)) }}</span><span class="text-ink2" aria-hidden="true">›</span></a>
                @endforeach
                {{-- D487 (UX review): the ways into reading the sheet did not list: new and old pieces, the writers, readers' picks, collections, English --}}
                @foreach (array_values(array_filter([
                    [Url::to('/notun-lekha'), __(\App\Support\Doors::nav('/notun-lekha')), __('গত পাঁচ দিনের, দিন ধরে')],
                    [Url::to('/lekhok'), __(\App\Support\Doors::nav('/lekhok')), null],
                    [Url::to('/pathoker-pochhondo'), __(\App\Support\Doors::nav('/pathoker-pochhondo')), null],
                    \App\Models\Collection::live() ? [Url::to('/sonkolon'), __(\App\Support\Doors::nav('/sonkolon')), __('বিষয় ধরে বাছাই করা লেখা')] : null,
                    [Url::to('/sonkha'), __('সব সংখ্যা'), null],
                    [Url::to('/archive'), __(\App\Support\Doors::nav('/archive')), __(':year থেকে, সংখ্যা ও সংকলন সহ', ['year' => \App\Support\Bn::year(2012)])],
                ])) as [$pHref, $pName, $pSub])
                    <a href="{{ $pHref }}" class="{{ $pRow }}"><span class="min-w-0 flex-1 text-lg font-bold">{{ $pName }}@if ($pSub)<span class="block text-sm font-medium text-ink2">{{ $pSub }}</span>@endif</span><span class="text-ink2" aria-hidden="true">›</span></a>
                @endforeach
                @if (\App\Support\DoorsMenu::liveFlags()['english'])
                    <a href="{{ \App\Support\EnglishMenu::englishHome() }}" lang="en" class="{{ $pRow }}"><span class="min-w-0 flex-1 text-lg font-bold">English writing</span><span class="text-ink2" aria-hidden="true">›</span></a>
                @endif
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($pTopics as $tSlug => $tName)
                    <a href="{{ \App\Support\Topics::url($tSlug) }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy px-3.5 font-bold">{{ $tName }}</a>
                @endforeach
                <a href="{{ $pTopics ? Url::to('/bishoy') : Url::to('/archive') }}" data-nav-other class="inline-flex min-h-11 items-center rounded-full bg-navy px-3.5 font-bold text-white">{{ __('সব বিভাগ') }} →</a>
            </div>
        </div>
    </section>
</div>
