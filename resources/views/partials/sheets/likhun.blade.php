{{-- D369 (owner, 2026-12-02; UX review): the raised "লিখুন" in the bottom bar opens this sheet instead of the form, so a
     new visitor meets "write for Hatpakha", not a sign-in wall. The account is mentioned once, under the button that
     needs it; পাঠকের কলম needs none. A signed-in writer also finds their drafts and the pieces with the editors. --}}
@php
    use App\Support\Url;
    $lMe = auth()->user();
    $lAcct = $lMe ? \App\Support\AccountMenu::for($lMe) : null;
    // UX review (2026-12-02): a returning writer's unfinished draft comes first, without scrolling
    $lDraft = $lMe ? rescue(fn () => \App\Models\Post::query()->where('status', 'draft')
        ->where(fn ($q) => $q->where('submitted_by', $lMe->id)->orWhereHas('authors', fn ($a) => $a->where('user_id', $lMe->id)))
        ->latest('updated_at')->first(['id', 'title', 'updated_at']), null, false) : null;
    $lRow = 'flex min-h-14 items-center gap-3 border-b border-rule px-1 py-2 hover:bg-peach-light';
    $lIcon = fn (string $d) => '<svg class="h-5 w-5 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
@endphp
<div data-sheet="likhun" hidden class="md:hidden">
    <button type="button" data-sheet-close class="fixed inset-0 z-30 block h-full w-full cursor-default bg-navy/55" aria-label="{{ __('বন্ধ করুন') }}" tabindex="-1"></button>
    <section id="likhun-sheet" role="dialog" aria-modal="true" aria-labelledby="likhun-sheet-h"
        class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-[35] flex max-h-[calc(100dvh-9rem-env(safe-area-inset-bottom))] flex-col rounded-t-3xl border-t-2 border-navy bg-paper">
        <div class="flex flex-none items-start justify-between gap-3 px-4 pb-2 pt-3">
            <div>
                <h2 id="likhun-sheet-h" class="font-display text-2xl font-extrabold">{{ __('লিখুন হাতপাখায়') }}</h2>
                <p class="text-sm text-ink2">{{ __('সকল লেখকের জন্য উন্মুক্ত, বিনামূল্যে।') }}</p>
            </div>
            <button type="button" data-sheet-close class="flex h-11 w-11 flex-none items-center justify-center rounded-full border-2 border-navy bg-white text-lg font-extrabold" aria-label="{{ __('বন্ধ করুন') }}">✕</button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 pb-5">
            @if ($lDraft)
                <a href="{{ Url::to('/submit/'.$lDraft->id) }}" class="mb-3 flex flex-col gap-0.5 rounded-2xl border-2 border-navy bg-peach-light p-4">
                    <span class="text-sm font-bold text-ink2">{{ __('আপনার অসমাপ্ত লেখা') }}</span>
                    <span class="text-lg font-extrabold">{{ filled($lDraft->title) ? $lDraft->title : __('শিরোনাম এখনও দেওয়া হয়নি') }}</span>
                    <span class="text-sm text-ink2">{{ __('শেষ সম্পাদনা') }}: {{ \App\Support\Bn::date($lDraft->updated_at) }}</span>
                    <span class="mt-1 font-extrabold text-red">{{ __('লেখা চালিয়ে যান') }} →</span>
                </a>
            @endif
            <a href="{{ Url::to('/submit') }}" class="flex flex-col gap-1 rounded-2xl bg-red p-4 text-white shadow-[4px_4px_0_#13212C]">
                <span class="text-2xl font-extrabold">{{ __(\App\Support\Doors::nav('/submit')) }}</span>
                <span class="text-sm">{{ __('গল্প, কবিতা, প্রবন্ধ, ভ্রমণ: সম্পাদকমণ্ডলী পড়ে জানাবেন।') }}</span>
                <span class="mt-1 inline-flex min-h-11 w-fit items-center rounded-full bg-white px-4 font-extrabold text-red">{{ $lDraft ? __('নতুন লেখা শুরু করুন') : __('লেখা শুরু করুন') }} →</span>
                @guest<span class="text-xs">{{ __('পাঠাতে একটি বিনামূল্যের অ্যাকাউন্ট লাগে, লেখা মাঝপথে সেভ থাকে।') }}</span>@endguest
            </a>
            <div class="mt-3 grid grid-cols-2 gap-2.5">
                <a href="{{ Url::to('/lekhar-dak') }}" class="flex min-h-24 flex-col justify-end gap-0.5 rounded-2xl bg-sky-tint p-3 text-sky-night"><span class="text-lg font-extrabold">{{ __(\App\Support\Doors::nav('/lekhar-dak')) }}</span><span class="text-sm">{{ __('চলতি বিষয় ও আহ্বান') }}</span></a>
                <a href="{{ Url::to('/kolom') }}" class="flex min-h-24 flex-col justify-end gap-0.5 rounded-2xl bg-peach-light p-3"><span class="text-lg font-extrabold">{{ __(\App\Support\Doors::nav('/kolom')) }}</span><span class="text-sm text-ink2">{{ __('এ সপ্তাহের বিষয়ে এক মিনিটে, সাইন ইন ছাড়াই') }}</span></a>
            </div>
            <div class="mt-3">
                @if ($lAcct && $lAcct['writer'])
                    <a href="{{ Url::to('/account/writings') }}{{ $lAcct['act'] > 0 ? '?status=action' : '' }}" class="{{ $lRow }}">{!! $lIcon('<path d="M4 12l16-8-6 16-2-6z"/>') !!}<span class="min-w-0 flex-1 text-lg font-bold">{{ __('আমার জমা দেওয়া লেখা') }}<span class="block text-sm font-medium text-ink2">{{ __('সম্পাদকের নোট ও লেখার অবস্থা') }}</span></span>
                        @if ($lAcct['act'] > 0)<span class="flex-none rounded-full bg-red px-2 text-sm font-extrabold text-white">{{ \App\Support\Bn::num((string) $lAcct['act']) }}<span class="sr-only"> {{ __('টি লেখায় সম্পাদকের নতুন কথা') }}</span></span>@else<span class="text-ink2" aria-hidden="true">›</span>@endif</a>
                @endif
                @if ($lAcct && $lAcct['author'] && $lAcct['author']->published_count > 0)
                    {{-- D420: the writers-only room --}}
                    <a href="{{ Url::to('/adda/lekhok') }}" class="{{ $lRow }}">{!! $lIcon('<path d="M4 5h16v11H9l-5 4z"/>') !!}<span class="min-w-0 flex-1 text-lg font-bold">{{ __(\App\Support\Doors::nav('/adda/lekhok')) }}<span class="block text-sm font-medium text-ink2">{{ __('অন্য লেখকদের সঙ্গে কথা বলুন') }}</span></span><span class="text-ink2" aria-hidden="true">›</span></a>
                @endif
                {{-- D487: the door is "লেখা ও আড্ডা": the open room, which only the আরও sheet listed --}}
                <a href="{{ Url::to('/adda') }}" class="{{ $lRow }}">{!! $lIcon('<path d="M4 4h16v12H8l-4 4z"/>') !!}<span class="min-w-0 flex-1 text-lg font-bold">{{ __(\App\Support\Doors::nav('/adda')) }}<span class="block text-sm font-medium text-ink2">{{ __('সবাই পড়তে পারেন, লিখতে সাইন ইন') }}</span></span><span class="text-ink2" aria-hidden="true">›</span></a>
                <a href="{{ Url::to('/submissions') }}" class="{{ $lRow }}">{!! $lIcon('<path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2z"/>') !!}<span class="flex-1 text-lg font-bold">{{ __(\App\Support\Doors::nav('/submissions')) }}</span><span class="text-ink2" aria-hidden="true">›</span></a>
                <a href="{{ \App\Support\WriterPromise::url() }}" class="{{ $lRow }}">{!! $lIcon('<path d="M5 12l4 4 10-10"/>') !!}<span class="min-w-0 flex-1 text-lg font-bold">{{ __(\App\Support\Doors::nav('/protisruti')) }}<span class="block text-sm font-medium text-ink2">{{ __('উত্তর, স্বত্ব, খরচ: সোজা ভাষায়') }}</span></span><span class="text-ink2" aria-hidden="true">›</span></a>
                <a href="{{ \App\Support\WallOfHonour::url() }}" class="{{ $lRow }}">{!! $lIcon('<path d="M12 3l2.6 5.6 6 .8-4.4 4.2 1.1 6L12 16.8 6.7 19.6l1.1-6L3.4 9.4l6-.8z"/>') !!}<span class="flex-1 text-lg font-bold">{{ __(\App\Support\Doors::nav('/lekhok/somman')) }}</span><span class="text-ink2" aria-hidden="true">›</span></a>
                <a href="{{ Url::to('/hatpakhay-ki-ache') }}" class="{{ $lRow }} border-b-0">{!! $lIcon('<circle cx="12" cy="9" r="5"/><path d="M9 13l-1 8 4-2 4 2-1-8"/>') !!}<span class="flex-1 text-lg font-bold">{{ __(\App\Support\Doors::nav('/hatpakhay-ki-ache')) }}</span><span class="text-ink2" aria-hidden="true">›</span></a>
            </div>
        </div>
    </section>
</div>
