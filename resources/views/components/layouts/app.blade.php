@props(['seo', 'shareTags' => null])
<!doctype html>
<html lang="{{ $seo->lang }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#FFFBF4">
    <x-seo :seo="$seo" />
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    {{-- D127: installable as an app (home screen, full screen, offline reading of pieces already opened) --}}
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ asset('images/app/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-title" content="হাতপাখা">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    @if ($pushKey = \App\Support\WebPush::publicKey())<meta name="hp-push-key" content="{{ $pushKey }}">@endif
    {{-- Fonts are self-hosted (public/fonts/fonts.css, shared with the admin panel). Only the headline face is preloaded (docs/SEO.md §5, D482):
         its Bengali letters on a Bengali page, its Latin letters on an English one (an English page used to fetch 639 KB of Bengali fonts first). --}}
    <link rel="preload" href="{{ asset($seo->lang === 'en' ? 'fonts/anek-bangla-latin.woff2' : 'fonts/anek-bangla-bengali.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
    {{-- C1/C2: this reader's own text size and night page, and "has seen the home page before", set before the page draws (no flash). Kept in this browser only. --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">(function(){var d=document.documentElement;d.classList.add('hp-js');try{var s=localStorage,z=s.getItem('hp.size');if(z==='1'||z==='2')d.setAttribute('data-read-size',z);if(s.getItem('hp.night')==='1')d.setAttribute('data-read-night','');}catch(e){}})();</script>
    @include('partials.share-tags', ['line' => $shareTags])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head'){{-- D494: a page's own stylesheet (the খেলাঘর's), so it is there before the first paint --}}
    {{-- D354: a browser driven by a program (it says so in navigator.webdriver, or runs headless, or has the square window such programs use:
         1600×1600, 2000×2000 in Analytics) gets no Analytics, no ads and no read count. Real readers are never affected. --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        window.hpBot = navigator.webdriver === true || /HeadlessChrome|PhantomJS|Puppeteer|Playwright/i.test(navigator.userAgent) || (screen.width === screen.height && screen.width >= 1000);
        {{-- 2026-12-19 (owner: "don't count analytics for admin visits"): a desk account is not a reader. The browser remembers it,
             so the same browser is not counted after signing out either (guest pages come from the shared cache and cannot know). --}}
        @if (\App\Support\Analytics::staff())try { localStorage.setItem('hp.staff', '1'); } catch (e) {}@endif

        window.hpStaff = @json(\App\Support\Analytics::staff()) || (() => { try { return localStorage.getItem('hp.staff') === '1'; } catch (e) { return false; } })();
    </script>
    @if ($gaId = \App\Support\Analytics::id())
        {{-- D119: Google Analytics 4. Only the page's path (plus utm_ campaign labels) is sent, never the rest of the query: signed links stay private; no Google signals or ad
             personalisation from analytics; visitors in Europe are asked first (the consent message updates Google's consent mode). --}}
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            {{-- D246 (owner's PageSpeed, 2026-11-20): Google's scripts start after the page has drawn, never in its way. Calls made before are queued and sent then. --}}
            window.hpLater = window.hpLater || ((src, attrs) => { if (window.hpBot) return; const go = () => { const el = document.createElement('script'); el.src = src; el.async = true; el.nonce = @json(\Illuminate\Support\Facades\Vite::cspNonce()); Object.assign(el, attrs || {}); document.head.appendChild(el); };
                const idle = () => ('requestIdleCallback' in window ? requestIdleCallback(go, { timeout: 3000 }) : setTimeout(go, 1500)); document.readyState === 'complete' ? idle() : addEventListener('load', idle, { once: true }); });
            if (!window.hpStaff) hpLater('https://www.googletagmanager.com/gtag/js?id={{ $gaId }}');   {{-- staff: the tag is never fetched, so nothing is sent --}}
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('consent', 'default', {ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied', region: @json(\App\Support\Analytics::CONSENT_REGIONS)});
            gtag('js', new Date());
            const utm = new URLSearchParams([...new URLSearchParams(location.search)].filter(([k]) => k.startsWith('utm_'))).toString();
            gtag('config', @json($gaId), {page_location: location.origin + location.pathname + (utm ? '?' + utm : ''), page_referrer: document.referrer.split('?')[0], allow_google_signals: false, allow_ad_personalization_signals: false,
                content_group: @json(\App\Support\Analytics::group(request()->getPathInfo(), $seo->type ?? null))});   {{-- 2026-12-02: readers, players and writers apart --}}
            @if ($gaEvent = session('ga_event'))gtag('event', @json($gaEvent));@endif
            {{-- 2026-12-02: what readers do, as events: a share (which way), a piece read to its end, a game finished. Nothing about the person. --}}
            addEventListener('DOMContentLoaded', () => {
                const group = @json(\App\Support\Analytics::group(request()->getPathInfo(), $seo->type ?? null));
                document.addEventListener('click', (e) => {
                    const a = e.target.closest('a[href*="wa.me/"], a[href*="api.whatsapp.com"], a[href*="facebook.com/sharer"], a[href*="twitter.com/intent"], a[href*="x.com/intent"], a[href*="t.me/share"], [data-share], [data-khela-share], [data-copy-link], [data-copy], [data-badge-share]');
                    if (!a || (a.closest('[data-tool]') && !a.closest('[data-tool-share]') && a.matches('[data-copy]'))) return;   // D379: copying a tool's result is use, not a share
                    const h = a.getAttribute('href') || '';
                    const method = /wa\.me|whatsapp/.test(h) ? 'whatsapp' : /facebook/.test(h) ? 'facebook' : /twitter|x\.com/.test(h) ? 'x' : /t\.me/.test(h) ? 'telegram' : a.matches('[data-copy-link], [data-copy]') ? 'copy' : 'share_sheet';
                    gtag('event', 'share', {method, content_type: group, item_id: location.pathname});
                });
                const piece = document.querySelector('[data-view]');
                if (piece && 'IntersectionObserver' in window) {
                    const start = Date.now();
                    const end = document.createElement('span');
                    end.setAttribute('aria-hidden', 'true');
                    piece.appendChild(end);
                    new IntersectionObserver((entries, o) => {
                        if (entries.some((x) => x.isIntersecting) && Date.now() - start > 15000) {   // reached the end, not just scrolled past
                            gtag('event', 'read_complete', {content_group: group, item_id: location.pathname});
                            o.disconnect();
                        }
                    }).observe(end);
                }
                document.querySelectorAll('[data-khela-done], [data-jobdo-done], [data-jal-done], [data-probad-done]').forEach((card) => {
                    const game = location.pathname.split('/')[2] || 'shobdo';
                    const done = () => { if (!card.hidden) { gtag('event', 'game_complete', {game}); return true; } };
                    if (done()) return;
                    new MutationObserver((m, o) => { if (done()) o.disconnect(); }).observe(card, {attributes: true, attributeFilter: ['hidden']});
                });
            });
        </script>
    @endif
    @if (\App\Support\Ads::on())
        {{-- D111: only on page types that allow ads, on the live site --}}
        {{-- D246: started after the page has drawn (the ads themselves are only asked for when a reader scrolls near them) --}}
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            window.hpLater = window.hpLater || ((src, attrs) => { if (window.hpBot) return; const go = () => { const el = document.createElement('script'); el.src = src; el.async = true; el.nonce = @json(\Illuminate\Support\Facades\Vite::cspNonce()); Object.assign(el, attrs || {}); document.head.appendChild(el); };
                const idle = () => ('requestIdleCallback' in window ? requestIdleCallback(go, { timeout: 3000 }) : setTimeout(go, 1500)); document.readyState === 'complete' ? idle() : addEventListener('load', idle, { once: true }); });
            hpLater('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ \App\Support\Ads::client() }}', { crossOrigin: 'anonymous' });
        </script>
    @endif
</head>
@php
    // room for the phone's bottom bar; with the full footer the room is inside the footer, so its navy reaches the bar (D375)
    $hpBottomPad = ! (request()->is('sonkha/*/boi*') || request()->attributes->get('hp.no-bottom-nav'));
    $hpCompactFoot = (bool) request()->attributes->get('hp.compact-footer');
    // 2026-12-22 (owner: "whole English sections… need to look"): a page written in English (the English section and its
    // pieces, Gitanjali, Learn Bengali in English, a tool's English page…) gets the site's own labels in English and the
    // English footer, as the printables have had since D393; a page that brings no English menu of its own gets the small
    // one under the header. The sign-in and account pages keep each person's own choice (D169). A Bengali page: nothing changes.
    $hpEnglish = \App\Support\EnglishMenu::isEnglishPage(request(), $seo);
    if ($hpEnglish) {
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
    }
    // D484 (UX review 2026-12-24): a printable page brings the printables' own menu (printables.partials.bar); the other
    // English pages get the small magazine menu. The header drops the red "Send writing" on a printable page only.
    $hpOwnEnNav = $hpEnglish && str_contains((string) $slot, 'data-en-nav');
    // D488: on an English page the logo leads to an English page, never to the all-Bengali home page: the printables'
    // hub on a printable, coloring or kids page, the English home page on the other English pages
    $hpLogoHref = $hpOwnEnNav ? \App\Support\Printables::url() : ($hpEnglish ? \App\Support\EnglishMenu::englishHome() : url('/').'/');
    $hpLogoLabel = $hpOwnEnNav ? 'Hatpakha: all free printables' : ($hpEnglish ? 'Hatpakha in English: home' : __('হাতপাখা — প্রথম পাতা'));
@endphp
<body class="min-h-screen bg-paper text-navy antialiased {{ $hpBottomPad && $hpCompactFoot ? 'pb-[calc(5.5rem+env(safe-area-inset-bottom))]' : '' }} md:pb-0" @auth data-member @endauth>
    @if ($va = request()->attributes->get('view_as'))
        {{-- D85: the admin is looking through a writer's eyes --}}
        <div data-view-as class="sticky top-0 z-[60] flex flex-wrap items-center gap-x-3 gap-y-1 bg-red px-4 pb-2 pt-[max(0.5rem,env(safe-area-inset-top))] text-sm font-bold text-white" role="status">
            <span class="min-w-0 flex-1 leading-snug"><span class="block truncate">{{ __(':name-এর চোখে দেখছেন', ['name' => $va['name']]) }}</span><span class="block text-xs font-semibold">{{ __('শুধু দেখা, কিছু বদলাবে না · :min মিনিটে নিজে বন্ধ হবে', ['min' => \App\Support\Bn::num(30)]) }}</span></span>
            <form method="POST" action="{{ route('view-as.stop') }}">@csrf<button class="min-h-11 rounded-full bg-white px-4 text-red">{{ __('দেখা বন্ধ করুন') }}</button></form>
        </div>
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            // Look only: every save/send button is shown as off, so nothing invites a press that would be refused.
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('form[method="POST"] button, form[method="post"] button').forEach(function (b) {
                    if (b.closest('[data-view-as]')) return;
                    b.disabled = true; b.setAttribute('aria-disabled', 'true'); b.title = @json(__('শুধু দেখা')); b.classList.add('opacity-50', 'cursor-not-allowed');
                });
            });
        </script>
    @endif
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:bg-paper focus:p-2">{{ __('মূল লেখায় যান') }}</a>

    @php
        $menu = \App\Models\Section::menu();
        $hpIssue = \App\Models\Issue::latestLive();
        $hpIssueUrl = $hpIssue ? $hpIssue->url() : \App\Support\Url::to('/sonkha');
        // the reading pages (পড়ুন is marked on them) and "today's games not finished" (a red dot on খেলা): the phone bar and the computer header
        $hpReading = request()->is('category/*', 'dharabahik*', 'sonkha*', 'bishoy*', 'tak/*', 'archive*', 'sonkolon*', 'lekhok*')
            || (($seo->type ?? null) === 'article' && ! request()->is('janun*', 'khela*'));
        $hpGameDot = auth()->check() && rescue(fn () => \App\Support\GameScores::lifetime(auth()->user()) > 0
            && collect(\App\Support\GameScores::today(auth()->user())['groups'])->where('done', true)->count() < 3, false, false);
    @endphp
    <header data-dnav class="relative border-b-2 border-navy bg-paper md:z-40">
        {{-- phones (D369): logo, search and the account; everything else is in the bottom bar --}}
        <div class="mx-auto flex max-w-[1320px] items-center justify-between gap-5 px-5 py-3 max-[359px]:gap-2 max-[359px]:px-4 md:hidden">
            {{-- D369: only in the installed app (no browser bar there; iPhone has no back at all): back, left of the logo --}}
            <button type="button" data-back data-app-back hidden aria-label="{{ __('ফিরে যান') }}" class="-mr-2 flex h-11 w-11 flex-none items-center justify-center rounded-full border-2 border-navy bg-paper max-[359px]:-mr-1">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
            </button>
            <a href="{{ $hpLogoHref }}" class="relative flex flex-none flex-col items-end" aria-label="{{ $hpLogoLabel }}" data-logo>
                <img src="{{ asset('images/logo-wordmark.png') }}" alt="Hatpakha" width="367" height="90" class="h-9 w-auto max-[359px]:h-7"><span class="absolute -right-3 top-0 text-[10px] font-bold leading-none" aria-hidden="true">™</span>
                <span class="-mt-1 text-[11px] font-bold max-[359px]:text-[9px]">ISSN: 2321-3035</span>
            </a>
            <div class="flex min-w-0 items-center gap-1 max-[359px]:gap-0 sm:gap-3">
                {{-- D369: the installed app has no address bar to copy a link from --}}
                <button type="button" data-app-share hidden class="flex h-11 w-11 flex-none items-center justify-center rounded-full hover:bg-peach-light max-[359px]:w-10" aria-label="{{ __('শেয়ার') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 8l5-5 5 5"/><path d="M5 13v7h14v-7"/></svg>
                </button>
                <a href="{{ \App\Support\Url::to('/search') }}{{ $hpEnglish ? '?en=1' : '' }}" class="flex h-11 w-11 flex-none items-center justify-center rounded-full hover:bg-peach-light max-[359px]:w-10" aria-label="{{ __('সার্চ') }}" title="{{ __('সার্চ') }}">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.5-4.5"/></svg>
                </a>
                {{-- D166: a labelled way to one's own page ("আমার"), or "ঢুকুন" before signing in --}}
                @auth
                    @php $hdrAcct = \App\Support\AccountMenu::for(auth()->user()); @endphp
                    <a href="{{ \App\Support\Url::to('/account') }}" class="flex h-11 flex-none items-center gap-2 rounded-full border-2 border-navy bg-white py-0 pl-1 pr-1 font-bold hover:bg-peach-light min-[400px]:pr-4 {{ request()->is('account*') ? '!bg-navy text-white' : '' }}" aria-label="{{ __('আমার অ্যাকাউন্ট') }}">
                        @if ($hdrAcct['avatar'])<img src="{{ $hdrAcct['avatar'] }}" alt="" class="h-8 w-8 rounded-full border-2 border-navy object-cover">
                        @else<span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-navy bg-peach text-sm font-extrabold text-navy" aria-hidden="true">{{ $hdrAcct['initial'] }}</span>@endif
                        <span aria-hidden="true" class="hidden min-[400px]:inline">{{ __('অ্যাকাউন্ট') }}</span>{{-- D330: on a 360px phone the word pushed the page sideways --}}
                    </a>
                @else
                    <a href="{{ \App\Support\Url::to('/login') }}" class="flex h-11 flex-none items-center whitespace-nowrap rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ __('সাইন ইন') }}</a>
                @endauth
            </div>
        </div>
        @include('partials.desk-nav.header')
    </header>
    @if ($hpEnglish && ! $hpOwnEnNav)
        @include('partials.english-strip')
    @endif

    {{-- D439: a page that is not a piece carries what its visit counter needs (address, proof, what to measure) in a hidden
         marker; reference pages and tools end with one yes/no question. Totals only; nothing about the reader. The
         counter can never stop a page: any error here leaves the page without it. --}}
    @php
        $hpPage = rescue(fn () => \App\Support\ReaderSignals::page(request(), $seo), null, false);
    @endphp
    <main id="main">{{ $slot }}
        {{-- D469: the printables list's small e-mail card, on pages that asked for it (printables.partials.join); hidden until a print or download --}}
        {{-- D471: the full-pack block of a tracing or worksheet page (printables.partials.pack-teaser asks for it): under the page, outside the tool's article --}}
        @if ($hpPlPack = \App\Support\PrintablesList::pack(request()->attributes->get('hp.pl-pack')))
            <div class="pl-join-wrap">@include('printables.partials.pack-ask', ['plPack' => $hpPlPack, 'plToken' => false])</div>
        @endif
        @if (request()->attributes->get('hp.pl-join'))
            @include('printables.partials.join-card', ['plLang' => request()->attributes->get('hp.pl-join')])
        @endif
        {{-- D480: the box a printable page shows before a print or download (asked for by printables.partials.gate-ask) --}}
        @if (request()->attributes->get('hp.pl-gate'))
            @include('printables.partials.gate', ['plLang' => request()->attributes->get('hp.pl-gate')])
        @endif
        @if ($hpPage)
            @if ($hpPage['ask'])
                @include('partials.page-helpful', ['en' => str_starts_with((string) $seo->lang, 'en')])
            @endif
            <span hidden data-pv="{{ $hpPage['path'] }}" data-pv-k="{{ $hpPage['key'] }}" @if ($hpPage['depth']) data-pv-depth @endif></span>
        @endif
    </main>
    <x-print-credit />   {{-- D522: every page printed with the browser's own Print ends with the site's address --}}

    @if ($hpCompactFoot)
    {{-- D166: account pages end with one quiet line, not the whole footer --}}
    <footer class="mt-10 border-t-2 border-navy px-5 py-4 text-sm text-ink2">
        <div class="mx-auto flex max-w-[1000px] items-center justify-between gap-4"><span>{{ __('হাতপাখা') }} · ISSN 2321-3035</span><a href="{{ \App\Support\Url::to('/contact-us') }}" class="flex min-h-11 items-center font-bold text-sky-night underline">{{ __('সাহায্য') }}</a></div>
    </footer>
    @elseif (request()->attributes->get('hp.usa-footer'))
    @include('printables.partials.footer')   {{-- D393: the English printables --}}
    @else
    @include('partials.site-footer')
    @endif

    {{-- Mobile bottom tab bar (mobile UX review): icons, the current tab in red, the centre as a raised sticker, safe-area padding.
         D369 (owner, 2026-12-02, "build all of it" after the UX review; replaces D311's five tabs): হোম · পড়ুন · লিখুন · খেলা · আরও.
         কবিতা and গল্প became one "পড়ুন" sheet; খেলা took the free slot (the one thing that is new every day); the raised
         centre "লিখুন" opens a sheet (a plain link to the form without JavaScript). On a piece the bar gives way to the
         reading toolbar while the reader is inside the text (partials/read-bar). --}}
    @php
        $tabs = [
            [__('আজ'), url('/').'/', request()->is('/'), 'home'],   // D487: the home page opens with "আজ হাতপাখায়"; the address is the same
            [__('পড়ুন'), '#porun-sheet', $hpReading, 'read'],
            [__('লিখুন'), \App\Support\Url::to('/submit'), request()->is('submit*', 'submissions*', 'golpo-kobita-likhun*', 'lekhar-dak*', 'kolom*', 'adda*'), 'write'],
            [__('খেলুন'), \App\Support\Url::to('/khela/aaj'), request()->is('khela*'), 'game'],   // D487: named as the door; still one tap to today's games
            [__('আরও'), '#more-sheet', false, 'more'],   // D166: "আরও" opens one sheet with everything
        ];
        $icons = [
            'home' => '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>',
            'read' => '<path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2z"/><path d="M12 6v14"/>',
            'write' => '<path d="M12 5v14M5 12h14"/>',
            'game' => '<rect x="4" y="4" width="16" height="16" rx="3"/><circle cx="9" cy="9" r="1.2" fill="currentColor"/><circle cx="15" cy="9" r="1.2" fill="currentColor"/><circle cx="9" cy="15" r="1.2" fill="currentColor"/><circle cx="15" cy="15" r="1.2" fill="currentColor"/>',
            'more' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        ];
    @endphp
    @unless (request()->is('sonkha/*/boi*') || request()->attributes->get('hp.no-bottom-nav'))
    @if ($hpEnglish)
    {{-- D484 (UX review 2026-12-24, problem 1): an English page gets an English bar (Printables · Kids · Coloring · Search ·
         More) and a small English sheet, and none of the Bengali magazine's sheets (four of five thumb targets led away
         from the printables; the page also carried the whole Bengali menu, SEO audit defect 3). --}}
    @include('partials.more-sheet-en')
    <nav aria-label="Main" lang="en" data-bottom-nav data-bottom-nav-en class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t-2 border-navy bg-paper pb-[env(safe-area-inset-bottom)] text-[13px] font-bold transition-transform duration-200 ease-out motion-reduce:transition-none md:hidden">
        @foreach (\App\Support\EnglishMenu::phoneBar() as $enTab)
            @if ($enTab['sheet'])
                <button type="button" data-sheet-open="more" aria-controls="more-sheet" aria-expanded="false" class="flex h-16 flex-col items-center justify-center gap-0.5 font-bold aria-expanded:text-red">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $enTab['icon'] !!}</svg>
                    <span>{{ $enTab['label'] }}</span>
                </button>
            @else
                <a href="{{ $enTab['href'] }}" class="flex h-16 flex-col items-center justify-center gap-0.5 {{ $enTab['on'] ? 'text-red' : '' }}" @if ($enTab['on']) aria-current="{{ $enTab['on'] }}" @endif>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $enTab['icon'] !!}</svg>
                    <span>{{ $enTab['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>
    @else
    @include('partials.sheets.porun')
    @include('partials.sheets.likhun')
    @include('partials.more-sheet', ['menu' => $menu])
    <nav aria-label="{{ __('প্রধান') }}" data-bottom-nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t-2 border-navy bg-paper pb-[env(safe-area-inset-bottom)] text-[13px] font-bold transition-transform duration-200 ease-out motion-reduce:transition-none md:hidden">
        @foreach ($tabs as [$label, $href, $on, $ic])
            @if ($ic === 'write')
                <a href="{{ $href }}" data-tab-centre data-sheet-open="likhun" aria-controls="likhun-sheet" class="flex h-16 flex-col items-center justify-center" @if ($on) aria-current="page" @endif>
                    <span class="-mt-5 flex h-11 w-11 items-center justify-center rounded-full border-2 border-navy bg-red text-white shadow-[2px_2px_0_#13212C]"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true">{!! $icons[$ic] !!}</svg></span>
                    <span class="mt-0.5 text-red">{{ $label }}</span>
                </a>
            @elseif ($ic === 'more' || $ic === 'read')
                @php($sheet = $ic === 'more' ? 'more' : 'porun')
                <button type="button" data-sheet-open="{{ $sheet }}" aria-controls="{{ $sheet }}-sheet" aria-expanded="false" @if ($on) aria-current="page" @endif class="flex h-16 flex-col items-center justify-center gap-0.5 font-bold aria-expanded:text-red {{ $on ? 'text-red' : '' }}">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $ic === 'more' ? '2.4' : '2' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$ic] !!}</svg>
                    <span>{{ $label }}</span>
                </button>
            @else
                <a href="{{ $href }}" class="relative flex h-16 flex-col items-center justify-center gap-0.5 {{ $on ? 'text-red' : '' }}" @if ($on) aria-current="page" @endif>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$ic] !!}</svg>
                    @if ($ic === 'game' && $hpGameDot)<span data-game-dot class="absolute left-1/2 top-2.5 ml-2 h-2.5 w-2.5 rounded-full border-2 border-paper bg-red"></span><span class="sr-only">{{ __('আজকের খেলা বাকি') }}</span>@endif
                    <span>{{ $label }}</span>
                </a>
            @endif
        @endforeach
    </nav>
    @endif
    @if ($hpReadBar = request()->attributes->get('hp.read-bar'))
        @include('partials.read-bar', $hpReadBar)   {{-- set by the piece page (post.blade) --}}
    @endif
    @endunless
    {{-- D485: the three cards below and the "পরে পড়ব" bar are written in Bengali, so an English page does not carry them
         (they came up over English printables, once over the Print bar). resources/js/app.js also keeps every card off a
         page with a fixed Print bar, in either language. --}}
    @unless ($hpEnglish)
    {{-- D127: "keep Hatpakha on your phone" hint (phones only, from the third page, never again for 30 days after "পরে") --}}
    <div data-install hidden role="dialog" aria-labelledby="hp-install-h" class="fixed inset-x-3 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-50 mx-auto max-w-md rounded-2xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#CB1B32] md:hidden">
        <div class="flex items-start gap-3">
            <img src="{{ asset('images/app/icon-192.png') }}" alt="" width="48" height="48" class="h-12 w-12 flex-none rounded-xl">
            <div class="min-w-0 flex-1">
                <strong id="hp-install-h" class="block text-lg leading-snug">হাতপাখা রাখুন ফোনের হোম স্ক্রিনে</strong>
                <p class="text-sm text-ink2" data-install-android>অ্যাপের মতো এক ছোঁয়ায় খুলবে। আগে পড়া লেখা ইন্টারনেট ছাড়াও পড়া যাবে। কোনো ডাউনলোড বা জায়গা লাগে না। পরে চাইলে পাতার একেবারে নিচে "যোগ করুন" বোতাম আছে।</p>
                <p class="text-sm text-ink2" data-install-ios hidden>Safari-র <strong>শেয়ার</strong> বোতাম (□↑) ছুঁয়ে <strong>Add to Home Screen</strong> বাছুন, তারপর <strong>Add</strong>। এরপর হোম স্ক্রিনের হাতপাখা আইকন থেকে খুললে অ্যাপের মতো দেখাবে। <a href="{{ \App\Support\Url::to('/app') }}#iphone" class="underline">ছবিসহ দেখুন</a></p>
            </div>
        </div>
        <div class="mt-3 flex justify-end gap-2">
            <button type="button" class="h-11 rounded-full px-4 font-bold text-ink2" data-install-later>পরে</button>
            <button type="button" class="h-11 rounded-full bg-red px-5 font-bold text-white" data-install-go>যোগ করুন</button>
            <button type="button" class="h-11 rounded-full bg-navy px-5 font-bold text-white" data-install-ok hidden>বুঝেছি</button>
        </div>
    </div>
    {{-- D453 (owner: "for new users, make a popup to let them know what is there in hatpakha"; UX review): a small card,
         never a covering window. Only for a new browser, never on the first page opened, never on a piece, a game or a
         form; shown once. The same markup for every guest (pages are shared from the cache); the browser decides. --}}
    @guest
    <div data-welcome hidden role="dialog" aria-labelledby="hp-welcome-h" class="fixed inset-x-3 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-50 mx-auto max-w-md rounded-2xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#CB1B32] md:inset-x-auto md:bottom-6 md:right-6 md:mx-0">
        <div class="flex items-start justify-between gap-3">
            <strong id="hp-welcome-h" class="block text-xl leading-snug">হাতপাখায় স্বাগত। এখানে যা পাবেন:</strong>
            <button type="button" data-welcome-close class="-mr-1 -mt-1 flex h-11 w-11 flex-none items-center justify-center rounded-full text-xl font-bold" aria-label="বন্ধ করুন">✕</button>
        </div>
        <ul class="mt-1 text-lg font-bold">
            @foreach ([['/notun-lekha', 'গল্প, কবিতা, ধারাবাহিক পড়ুন'], ['/khela/aaj', 'রোজ নতুন বাংলা খেলা'], ['/submit', 'নিজের লেখা পাঠান, বিনামূল্যে'], ['/adda', 'আড্ডায় সবার সঙ্গে কথা বলুন'], ['/hatpakhay-ki-ache', 'বাংলা ক্যালেন্ডার, টুলস, ছোটদের বাংলা শেখা']] as [$wPath, $wLine])
                <li class="border-b border-rule last:border-b-0"><a href="{{ \App\Support\Url::to($wPath) }}" data-welcome-item="{{ trim($wPath, '/') }}" class="flex min-h-11 items-center justify-between gap-2 py-1"><span>{{ $wLine }}</span><span aria-hidden="true">›</span></a></li>
            @endforeach
        </ul>
        <div class="mt-3 flex justify-end gap-2">
            <button type="button" class="h-11 rounded-full bg-navy px-5 font-bold text-white" data-welcome-ok>বুঝেছি</button>
            <a href="{{ \App\Support\Url::to('/hatpakhay-ki-ache') }}" data-welcome-item="all" class="flex h-11 items-center rounded-full bg-red px-5 font-bold text-white">সব দেখুন →</a>
        </div>
    </div>
    @endguest
    @if (\App\Support\WebPush::publicKey())
    {{-- D128: right after adding Hatpakha to the phone (or on its first opening from the home screen), ask once about notifications --}}
    <div data-push-ask @auth data-account @endauth hidden role="dialog" aria-labelledby="hp-push-ask-h" class="fixed inset-x-3 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-50 mx-auto max-w-md rounded-2xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#CB1B32] md:bottom-6">
        <strong id="hp-push-ask-h" class="block text-lg leading-snug" data-push-ask-h>🔔 নতুন লেখা এলে ফোনে জানাব?</strong>
        <p class="mt-1 text-sm text-ink2" data-push-ask-p>দিনে একবার, সন্ধ্যায়: সেদিন যা নতুন লেখা বেরোল।@auth আর যাঁদের অনুসরণ করেন, তাঁদের নতুন লেখা।@endauth ছুঁয়ে দিলেই লেখা খুলবে। যে-কোনো সময় বন্ধ করা যায়।</p>
        <p class="mt-1 text-sm font-bold" data-push-ask-msg role="status"></p>
        <div class="mt-3 flex justify-end gap-2">
            <button type="button" class="h-11 rounded-full px-4 font-bold text-ink2" data-push-ask-no>এখন না</button>
            <button type="button" class="h-11 rounded-full bg-red px-5 font-bold text-white" data-push-ask-yes>হ্যাঁ, জানান</button>
        </div>
    </div>
    @endif
    {{-- D440: a piece the reader marked "পরে পড়ব" on a phone notification is offered once on the next page they open --}}
    <div data-later hidden role="status" class="fixed inset-x-3 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-40 mx-auto flex max-w-md items-center gap-3 rounded-2xl border-2 border-navy bg-white p-3 shadow-[4px_4px_0_#CB1B32] md:bottom-6">
        <a data-later-link href="/" class="min-w-0 flex-1 text-ink no-underline"><span class="block text-sm text-ink2">পরে পড়বেন বলেছিলেন</span><strong class="block truncate" data-later-title></strong></a>
        <button type="button" data-later-close class="grid h-11 w-11 shrink-0 place-items-center rounded-full border-2 border-navy font-bold" aria-label="বন্ধ করুন">✕</button>
    </div>
    @endunless
    @if (\App\Support\Ads::on())
        {{-- D111: request each ad only when the reader scrolls near it; hidden spots (e.g. the side ad on smaller screens) are never requested --}}
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (() => {
                // D361: a spot AdSense leaves unfilled is hidden, but only once it is off the screen, so nothing the reader is
                // looking at jumps (above the screen the browser's scroll anchoring keeps the text still)
                const away = (box) => { const o = new IntersectionObserver((es) => { if (!es[0].isIntersecting) { box.hidden = true; o.disconnect(); } }); o.observe(box); };
                const watch = new MutationObserver((ms) => ms.forEach((m) => { if (m.target.getAttribute('data-ad-status') === 'unfilled') { const box = m.target.closest('.hp-ad'); if (box) away(box); } }));
                const fill = (el) => { el.className = 'adsbygoogle'; watch.observe(el, { attributes: true, attributeFilter: ['data-ad-status'] }); try { (window.adsbygoogle = window.adsbygoogle || []).push({}); } catch (e) {} };
                if (window.hpBot) return;   // D354
                const spots = document.querySelectorAll('ins.hp-ad-pending');
                if (!('IntersectionObserver' in window)) { spots.forEach(fill); return; }
                const io = new IntersectionObserver((entries) => entries.forEach((e) => { if (e.isIntersecting) { io.unobserve(e.target); fill(e.target); } }), { rootMargin: '400px 0px' });
                spots.forEach((el) => io.observe(el));
            })();
        </script>
    @endif
    {{-- Owner (2026-11-08): remember pieces this reader opened (in their own browser only) and swap them out of the home shelves. --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (() => {
            let read = [];
            try { read = JSON.parse(localStorage.getItem('hp.read') || '[]'); } catch (e) {}
            const art = document.querySelector('article[data-view]');
            if (art) {
                const id = art.dataset.view;
                read = [id, ...read.filter((x) => x !== id)].slice(0, 400);
                try { localStorage.setItem('hp.read', JSON.stringify(read)); } catch (e) {}
                return;
            }
            const seen = new Set(read);
            // D289 (owner, UX review): the home shelves change per visit, not per load. The page holds a pool (the same for
            // every guest, so it can be cached); this browser picks the order with a seed kept for the visit (sessionStorage),
            // so going back shows the same order. A fresh piece in the first place stays there (data-pin). Read pieces last.
            // "নতুন করে দেখান ↻" moves that shelf on to a new order for the rest of the visit.
            const ss = { get: (k) => { try { return sessionStorage.getItem(k); } catch (e) { return null; } }, set: (k, v) => { try { sessionStorage.setItem(k, v); } catch (e) {} } };
            let seed = ss.get('hp.homeSeed');
            if (!seed) { seed = String(Math.floor(Math.random() * 1e9)); ss.set('hp.homeSeed', seed); }
            const hash = (s) => { let h = 2166136261; for (let i = 0; i < s.length; i++) { h ^= s.charCodeAt(i); h = Math.imul(h, 16777619); } return h >>> 0; };
            const rng = (a) => () => { a |= 0; a = (a + 0x6D2B79F5) | 0; let t = Math.imul(a ^ (a >>> 15), 1 | a); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; };
            const arrange = (box) => {
                const max = parseInt(box.dataset.rotate, 10) || 4;
                const items = [...box.querySelectorAll(':scope > [data-pid]')];
                items.sort((x, y) => (+x.dataset.pos || 0) - (+y.dataset.pos || 0));
                const pin = parseInt(box.dataset.pin || '0', 10);
                const shelf = box.dataset.shelf || '';
                const rand = rng(hash(seed + '|' + shelf + '|' + (ss.get('hp.shuf.' + shelf) || '0')));
                const rest = items.slice(pin);
                for (let i = rest.length - 1; i > 0; i--) { const j = Math.floor(rand() * (i + 1)); [rest[i], rest[j]] = [rest[j], rest[i]]; }
                let order = [...items.slice(0, pin), ...rest];
                if (!box.hasAttribute('data-no-read')) order = [...order.filter((el) => !seen.has(el.dataset.pid)), ...order.filter((el) => seen.has(el.dataset.pid))];
                const skip = box.hasAttribute('data-skip-first') ? 1 : 0;
                items.forEach((el) => { el.hidden = true; el.removeAttribute('data-first'); });
                order.slice(skip, skip + max).forEach((el, i) => { el.hidden = false; if (i === 0) el.setAttribute('data-first', ''); });
                order.forEach((el) => box.appendChild(el));
            };
            document.querySelectorAll('[data-rotate]').forEach((box) => {
                [...box.querySelectorAll(':scope > [data-pid]')].forEach((el, i) => { el.dataset.pos = String(i); });
                // the phone list under the stories' taped card follows the cards' order (the same seed and shelf)
                arrange(box);
            });
            document.addEventListener('click', (e) => {
                const b = e.target.closest('[data-reshuffle]');
                if (!b) return;
                const shelf = b.dataset.reshuffle;
                ss.set('hp.shuf.' + shelf, String((parseInt(ss.get('hp.shuf.' + shelf) || '0', 10) || 0) + 1));
                document.querySelectorAll('[data-rotate][data-shelf="' + shelf + '"]').forEach(arrange);
            });
        })();
    </script>
</body>
</html>
