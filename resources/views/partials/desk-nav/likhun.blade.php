{{-- The computer's "লিখুন" menu (board DNav2), anchored under its button: the phone's লিখুন sheet (D369) side by side. A returning
     writer's unfinished draft first, then the red "লেখা পাঠান" card (the account is mentioned once, under its button, for guests). --}}
@php
    use App\Support\Url;
    $lkMe = auth()->user();
    $lkAcct = $lkMe ? \App\Support\AccountMenu::for($lkMe) : null;
    // the same draft the phone's লিখুন sheet shows (partials/sheets/likhun)
    $lkDraft = $lkMe ? rescue(fn () => \App\Models\Post::query()->where('status', 'draft')
        ->where(fn ($q) => $q->where('submitted_by', $lkMe->id)->orWhereHas('authors', fn ($a) => $a->where('user_id', $lkMe->id)))
        ->latest('updated_at')->first(['id', 'title', 'updated_at']), null, false) : null;
    $lkRow = 'flex min-h-11 items-center justify-between gap-2 border-b border-rule py-1 text-[17px] font-semibold hover:text-red';
@endphp
<section id="dnav-likhun" data-dnav-panel data-dnav-anchor="left" hidden aria-labelledby="dnav-likhun-h"
    class="absolute left-5 top-full z-10 mt-0.5 w-[44rem] max-w-[calc(100vw-2.5rem)] overflow-y-auto overscroll-contain rounded-b-[22px] border-2 border-t-0 border-navy bg-paper text-navy shadow-[5px_5px_0_#13212C]">
    <h2 id="dnav-likhun-h" class="sr-only">{{ __('লিখুন হাতপাখায়') }}</h2>
    <div class="grid grid-cols-2 gap-3.5 p-6">
        @if ($lkDraft)
            <a href="{{ Url::to('/submit/'.$lkDraft->id) }}" class="col-span-2 flex items-center justify-between gap-4 rounded-2xl border-2 border-navy bg-white px-4 py-3 hover:shadow-[3px_3px_0_#13212C]">
                <span class="min-w-0">
                    <span class="block text-[13px] font-extrabold text-red">{{ __('আপনার অসমাপ্ত লেখা') }}</span>
                    <span class="block truncate text-xl font-extrabold">{{ filled($lkDraft->title) ? $lkDraft->title : __('শিরোনাম এখনও দেওয়া হয়নি') }}</span>
                    <span class="block text-[13px] text-ink2">{{ __('শেষ সম্পাদনা') }}: {{ \App\Support\Bn::date($lkDraft->updated_at) }}</span>
                </span>
                <span class="inline-flex h-11 flex-none items-center rounded-full border-2 border-navy bg-white px-4 font-bold">{{ __('লেখা চালিয়ে যান') }} →</span>
            </a>
        @endif
        <a href="{{ Url::to('/submit') }}" class="col-span-2 flex items-center justify-between gap-4 rounded-[18px] bg-red px-5 py-4 text-white shadow-[4px_4px_0_#13212C]">
            <span class="min-w-0">
                <span class="block text-2xl font-extrabold">{{ __('লেখা পাঠান') }}</span>
                <span class="block text-[15px]">{{ __('গল্প, কবিতা, প্রবন্ধ, ভ্রমণ: সম্পাদকমণ্ডলী পড়ে জানাবেন।') }}</span>
                @guest<span class="mt-1 block text-xs">{{ __('পাঠাতে একটি বিনামূল্যের অ্যাকাউন্ট লাগে, লেখা মাঝপথে সেভ থাকে।') }}</span>@endguest
            </span>
            <span class="inline-flex h-11 flex-none items-center rounded-full bg-white px-4 font-extrabold text-red">{{ $lkDraft ? __('নতুন লেখা শুরু করুন') : __('লেখা শুরু করুন') }} →</span>
        </a>
        <a href="{{ Url::to('/lekhar-dak') }}" class="block rounded-2xl border-2 border-navy bg-sky-tint px-4 py-3 text-sky-night hover:shadow-[3px_3px_0_#13212C]"><span class="block text-[19px] font-extrabold">{{ __('লেখার ডাক') }}</span><span class="block text-sm">{{ __('চলতি বিষয় ও আহ্বান') }}</span></a>
        <a href="{{ Url::to('/kolom') }}" class="block rounded-2xl border-2 border-navy bg-peach-light px-4 py-3 hover:shadow-[3px_3px_0_#13212C]"><span class="block text-[19px] font-extrabold">{{ __('পাঠকের কলম') }}</span><span class="block text-sm text-ink2">{{ __('এ সপ্তাহের বিষয়ে এক মিনিটে, সাইন ইন ছাড়াই') }}</span></a>
        <ul class="col-span-2 grid grid-cols-2 gap-x-6">
            @if ($lkAcct && $lkAcct['writer'])
                <li><a href="{{ Url::to('/account/writings') }}{{ $lkAcct['act'] > 0 ? '?status=action' : '' }}" class="{{ $lkRow }}">{{ __('আমার জমা দেওয়া লেখা') }}
                    @if ($lkAcct['act'] > 0)<span class="flex-none rounded-full bg-red px-2 text-sm font-extrabold text-white">{{ \App\Support\Bn::num((string) $lkAcct['act']) }}<span class="sr-only"> {{ __('টি লেখায় সম্পাদকের নতুন কথা') }}</span></span>@endif</a></li>
            @endif
            @if ($lkAcct && $lkAcct['author'] && $lkAcct['author']->published_count > 0)
                <li><a href="{{ Url::to('/adda/lekhok') }}" class="{{ $lkRow }}">{{ __('লেখকের আড্ডা') }}</a></li>
            @endif
            <li><a href="{{ Url::to('/submissions') }}" class="{{ $lkRow }}">{{ __('লেখা পাঠানোর নিয়ম') }}</a></li>
            <li><a href="{{ Url::to('/hatpakhay-ki-ache') }}" class="{{ $lkRow }}">{{ __('হাতপাখায় কী কী আছে') }}</a></li>
            <li><a href="{{ Url::to('/bangla-typing') }}" class="{{ $lkRow }}">{{ __('বাংলা টাইপিং') }}</a></li>
            <li><a href="{{ \App\Support\Tools::url() }}" class="{{ $lkRow }}">{{ __('বাংলা টুলস') }}</a></li>
        </ul>
    </div>
</section>
