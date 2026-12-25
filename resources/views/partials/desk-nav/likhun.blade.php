{{-- The computer's "লেখা ও আড্ডা" panel (board DNav2; D487: the second of the six doors, full width): the phone's লিখুন
     sheet (D369) side by side. A returning writer's unfinished draft first, then the red "লেখা পাঠান" card (the account is
     mentioned once, under its button, for guests); beside them the rooms and the writer's pages, the site's own pages
     (the old "আরও" menu held them), and this week's পাঠকের কলম question when one is open. --}}
@php
    use App\Support\Url;
    $lkMe = auth()->user();
    $lkAcct = $lkMe ? \App\Support\AccountMenu::for($lkMe) : null;
    // the same draft the phone's লিখুন sheet shows (partials/sheets/likhun)
    $lkDraft = $lkMe ? rescue(fn () => \App\Models\Post::query()->where('status', 'draft')
        ->where(fn ($q) => $q->where('submitted_by', $lkMe->id)->orWhereHas('authors', fn ($a) => $a->where('user_id', $lkMe->id)))
        ->latest('updated_at')->first(['id', 'title', 'updated_at']), null, false) : null;
    $lkRow = 'flex min-h-11 items-center justify-between gap-2 border-b border-rule py-1 text-[17px] font-semibold leading-snug last:border-b-0 hover:text-red';
    $lkHead = 'mb-1.5 border-b-2 border-navy pb-2 text-sm font-extrabold text-ink2';
    $lkLive = \App\Support\DoorsMenu::liveItem('write');
    $lkDoor = collect(\App\Support\Doors::list())->firstWhere('key', 'write');
    $lkSite = array_merge(
        [[Url::to('/about-hatpakha'), __(\App\Support\Doors::nav('/about-hatpakha'))], [Url::to('/hatpakhay-ki-ache'), __(\App\Support\Doors::nav('/hatpakhay-ki-ache'))], [Url::to('/contact-us'), __(\App\Support\Doors::nav('/contact-us'))], [Url::to('/advertise'), __(\App\Support\Doors::nav('/advertise'))]],
        filled(config('services.support.upi')) ? [[Url::to('/pashe-thakun'), __(\App\Support\Doors::nav('/pashe-thakun'))]] : [],
    );
@endphp
<section id="dnav-likhun" data-dnav-panel hidden aria-labelledby="dnav-likhun-h"
    class="absolute inset-x-0 top-full z-10 mt-0.5 overflow-y-auto overscroll-contain border-b-2 border-navy bg-paper text-navy shadow-[0_6px_0_rgb(19_33_44/0.12)]">
    <p id="dnav-likhun-h" class="sr-only">{{ __($lkDoor['name']) }}</p>
    <div class="mx-auto grid max-w-[1320px] grid-cols-2 gap-x-8 gap-y-5 px-5 pb-6 pt-7 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)] xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)_17rem]">
        <div class="col-span-2 grid grid-cols-2 content-start gap-3.5 lg:col-span-1">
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
                    <span class="block text-2xl font-extrabold">{{ __(\App\Support\Doors::nav('/submit')) }}</span>
                    <span class="block text-[15px]">{{ __('গল্প, কবিতা, প্রবন্ধ, ভ্রমণ: সম্পাদকমণ্ডলী পড়ে জানাবেন।') }}</span>
                    @guest<span class="mt-1 block text-xs">{{ __('পাঠাতে একটি বিনামূল্যের অ্যাকাউন্ট লাগে, লেখা মাঝপথে সেভ থাকে।') }}</span>@endguest
                </span>
                <span class="inline-flex h-11 flex-none items-center rounded-full bg-white px-4 font-extrabold text-red">{{ $lkDraft ? __('নতুন লেখা শুরু করুন') : __('লেখা শুরু করুন') }} →</span>
            </a>
            <a href="{{ Url::to('/lekhar-dak') }}" class="block rounded-2xl border-2 border-navy bg-sky-tint px-4 py-3 text-sky-night hover:shadow-[3px_3px_0_#13212C]"><span class="block text-[19px] font-extrabold">{{ __(\App\Support\Doors::nav('/lekhar-dak')) }}</span><span class="block text-sm">{{ __('চলতি বিষয় ও আহ্বান') }}</span></a>
            <a href="{{ Url::to('/kolom') }}" class="block rounded-2xl border-2 border-navy bg-peach-light px-4 py-3 hover:shadow-[3px_3px_0_#13212C]"><span class="block text-[19px] font-extrabold">{{ __(\App\Support\Doors::nav('/kolom')) }}</span><span class="block text-sm text-navy">{{ __('এ সপ্তাহের বিষয়ে এক মিনিটে, সাইন ইন ছাড়াই') }}</span></a>
        </div>
        <div>
            <p class="{{ $lkHead }}">{{ __('লেখকদের জন্য') }}</p>
            <ul aria-label="{{ __('লেখকদের জন্য') }}">
                <li><a href="{{ Url::to('/adda') }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/adda')) }}</a></li>
                @if ($lkAcct && $lkAcct['author'] && $lkAcct['author']->published_count > 0)
                    <li><a href="{{ Url::to('/adda/lekhok') }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/adda/lekhok')) }}</a></li>
                @endif
                @if ($lkAcct && $lkAcct['writer'])
                    <li><a href="{{ Url::to('/account/writings') }}{{ $lkAcct['act'] > 0 ? '?status=action' : '' }}" class="{{ $lkRow }}">{{ __('আমার জমা দেওয়া লেখা') }}
                        @if ($lkAcct['act'] > 0)<span class="flex-none rounded-full bg-red px-2 text-sm font-extrabold text-white">{{ \App\Support\Bn::num((string) $lkAcct['act']) }}<span class="sr-only"> {{ __('টি লেখায় সম্পাদকের নতুন কথা') }}</span></span>@endif</a></li>
                @endif
                <li><a href="{{ Url::to('/submissions') }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/submissions')) }}</a></li>
                <li><a href="{{ \App\Support\WriterPromise::url() }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/protisruti')) }}</a></li>
                <li><a href="{{ Url::to('/golpo-kobita-likhun') }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/golpo-kobita-likhun')) }}</a></li>
                <li><a href="{{ \App\Support\WallOfHonour::url() }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/lekhok/somman')) }}</a></li>
                <li><a href="{{ Url::to('/lekhoker-pata') }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/lekhoker-pata')) }}</a></li>
                <li><a href="{{ Url::to('/bangla-typing') }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/bangla-typing')) }}</a></li>
                <li><a href="{{ Url::to('/poribar') }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/poribar')) }}</a></li>
            </ul>
        </div>
        <div>
            <p class="{{ $lkHead }}">{{ __('হাতপাখা সম্পর্কে') }}</p>
            <ul aria-label="{{ __('হাতপাখা সম্পর্কে') }}">
                @foreach ($lkSite as [$lkHref, $lkName])
                    <li><a href="{{ $lkHref }}" class="{{ $lkRow }}">{{ $lkName }}</a></li>
                @endforeach
                <li><a href="{{ \App\Support\Tools::url() }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/tools')) }}</a></li>
                <li data-app-link><a href="{{ Url::to('/app') }}" class="{{ $lkRow }}">{{ __(\App\Support\Doors::nav('/app')) }}</a></li>
            </ul>
            @guest
                <p class="mt-2 flex flex-wrap items-center gap-x-1.5 rounded-2xl bg-peach-light px-4"><a href="{{ Url::to('/login') }}" class="inline-flex min-h-11 items-center font-extrabold">{{ __('সাইন ইন') }}</a><span aria-hidden="true">/</span><a href="{{ Url::to('/register') }}" class="inline-flex min-h-11 items-center font-extrabold">{{ __('নতুন অ্যাকাউন্ট') }}</a></p>
            @endguest
        </div>
        @if ($lkLive)
            {{-- this week's question, while it takes entries --}}
            <a href="{{ $lkLive['url'] }}" data-door-live="write" class="dn-live col-span-2 lg:col-span-3 xl:col-span-1">
                <span class="block text-[13px] font-extrabold text-peach">{{ __($lkLive['kicker']) }}</span>
                <span class="mt-1 block text-xl font-extrabold leading-tight">{{ $lkLive['title'] }}</span>
                <span class="mt-1 block text-sm">{{ __($lkLive['sub']) }}</span>
                <span class="mt-2 block font-bold underline underline-offset-2" aria-hidden="true">{{ __('লিখুন') }} →</span>
            </a>
        @endif
        <p class="col-span-full -mt-1 border-t-2 border-navy pt-1"><a href="{{ $lkDoor['url'] }}" class="inline-flex min-h-11 items-center font-extrabold text-red hover:underline">{{ __($lkDoor['all']) }} →</a></p>
    </div>
</section>
