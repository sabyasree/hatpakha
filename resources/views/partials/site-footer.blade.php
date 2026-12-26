{{-- D375 (owner shared an outside proposal: "work with UX teams for this"; UX and accessibility reviews, 2026-12-03):
     a shorter footer. The same four groups as the header's menus (D370), পড়ুন two lists wide so the columns balance;
     social links as icons with the WhatsApp channel beside them; privacy, terms and RSS in a bottom line with the
     year. On a phone each group folds (<details>, closed by a small script; without JavaScript all stay open; every
     link is in the page once, so search engines still see them). Logo palette only: no lighter card fill. --}}
@php
    $U = fn (string $p) => \App\Support\Url::to($p);
    $legal = [['গোপনীয়তা', $U('/privacy-policy')], ['শর্তাবলি', $U('/terms-conditions')], ['RSS', $U('/feed')]];
    // D493 (owner: "keep the menu names identical across the homepage cards, header, mobile navigation and footer"): a
    // page's name here is the one the header's panels and the phone's sheets use (App\Support\Doors::NAV; a tool's short
    // name through Doors::menuWord), and the লেখা ও আড্ডা column carries the door's name
    $N = fn (string $p) => \App\Support\Doors::navLink($p);
    $T = fn (string $slug) => [\App\Support\Doors::menuWord(\App\Support\Tools::LIST[$slug]['short']), \App\Support\Tools::url($slug)];
    $about = [$N('/about-hatpakha'), $N('/hatpakhay-ki-ache'), $N('/contact-us'), $N('/advertise')];
    $write = [$N('/submit'), $N('/lekhar-dak'), $N('/kolom'), $N('/golpo-kobita-likhun'), $N('/submissions'), $N('/bangla-typing'), $T('bijoy-converter'), ['বাংলা টাইপিং টেস্ট', $U('/bangla-typing-test')], $T('bangla-application-letter'), ['সব '.\App\Support\Doors::nav('/tools'), $U('/tools')]];   // D376, D379
    $taken = array_column(array_merge($legal, $about, $write), 1);
    $issueLabel = $hpIssue && $hpIssue->slug === now('Asia/Kolkata')->format('Y-m') ? 'এই মাসের সংখ্যা' : 'সাম্প্রতিক সংখ্যা';
    $groups = [
        'পড়ুন' => array_merge(
                array_map(fn ($l) => [$l[0], $l[1], $l[2] ?? 'bn'], array_values(array_filter($menu['top'], fn ($l) => $l[1] !== $U('/dharabahik')))),
                [$N('/dharabahik'), [$hpIssue ? $issueLabel : 'পত্রিকার সংখ্যা', $hpIssueUrl]],
            ),
        // D375b (second review): its own column, not a sub-list under পড়ুন
        'খুঁজে পড়ুন' => array_merge(
                \App\Support\Topics::live() !== [] ? [$N('/bishoy')] : [],   // D293
                [$N('/lekhok')],
                rescue(fn () => \App\Models\Collection::where('status', 'approved')->whereNotNull('slug')->exists(), false, false) ? [$N('/sonkolon')] : [],
                collect(\App\Http\Controllers\ShelfController::live())->map(fn ($t, $slug) => [\App\Support\Doors::menuWord($t), $U('/tak/'.$slug)])->values()->all(),
                [$N('/pathoker-pochhondo'), $N('/notun-lekha'), $N('/archive')],   // D383: নতুন লেখা
            ),
        \App\Support\Doors::ALL['write'][0] => $write,
        // D375b: named for what it holds (the header's menu is still "আরও", which holds more than this)
        'প্রতিদিন' => [
            $N('/aaj'),   // D441
            $N('/adda'),   // D453
            $N('/janun/bangla-calendar'),   // D303
            $N('/janun'),   // D301
            $N('/janun/learn-bengali'),
            $N('/poribar'),   // D443
            $N('/khela/aaj'),
            array_slice(\App\Support\Doors::arcade()[0], 0, 2),   // D506: the খেলাঘর by name ("খেলাঘর: সব খেলা")
            $N('/khela/purono'),
        ],
        'হাতপাখা সম্পর্কে' => array_merge($about,
            // pages the owner chose for the footer in /desk, that are not shown already
            array_values(array_filter(\App\Models\Page::footerLinks(), fn ($l) => ! in_array($l[1], $taken, true))),
            filled(config('services.support.upi')) ? [$N('/pashe-thakun')] : []),
    ];
    // D484 (UX review 2026-12-24): the English doors were three small links at the very end of the bottom line; they are a
    // named line of their own now (as the genres' line), with the coloring pages added
    $printLinks = array_values(array_filter([
        ['English Pages', \App\Support\EnglishMenu::englishHome()],
        ['Free printables', \App\Support\Printables::url()],   // D393: the English printables, for the USA
        ['Kids printables', \App\Support\KidsHub::url()],
        \App\Support\EnglishMenu::live('/'.\App\Support\ColoringPages::HUB) ? ['Coloring pages', \App\Support\ColoringPages::url()] : null,
    ]));
    $icons = [
        'facebook' => ['ফেসবুকে', '<path fill="currentColor" stroke="none" d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v7h4v-7h3l1-4h-4V8z"/>'],
        'instagram' => ['ইনস্টাগ্রামে', '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="1" fill="currentColor"/>'],
        'youtube' => ['ইউটিউবে', '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path fill="currentColor" stroke="none" d="M10 9v6l5.2-3z"/>'],
        'linkedin' => ['লিংকডইনে', '<rect x="3.5" y="3.5" width="17" height="17" rx="3"/><path d="M8 10.5V16M8 7.5v.01M11.5 16v-5.5M11.5 13a2.5 2.5 0 0 1 5 0V16"/>'],
        'telegram' => ['টেলিগ্রামে', '<path d="M21 4 3 11.2l6.5 2.3L18 8l-6.2 6.6.3 5.4 3.2-3.6 4 3L21 4z"/>'],
        'pinterest' => ['পিন্টারেস্টে', '<circle cx="12" cy="12" r="9"/><path d="M11 8.5c2.6-.8 5 .6 4.6 3.2-.3 2-1.8 3.2-3.3 2.8-.9-.2-1.3-.9-1.3-.9L9.8 20M10.4 15.3c-1.2-.5-1.8-1.7-1.6-3"/>'],
        'x' => ['এক্স (টুইটার)-এ', '<path fill="currentColor" stroke="none" d="M4 4h4.2l3.9 5.3L16.7 4h2.6l-6 6.9L20 20h-4.2l-4.2-5.7L6.6 20H4l6.4-7.3z"/>'],
    ];
    $social = array_filter(array_map(fn ($k) => config('services.social.'.$k), array_combine(array_keys($icons), array_keys($icons))), 'filled');
    $whatsapp = config('services.social.whatsapp');
    $year = \App\Support\Bn::num((string) now('Asia/Kolkata')->year);
    $link = 'flex min-h-11 items-center hover:text-sky';
@endphp
@include('partials.doors.band', ['bandLang' => 'bn'])   {{-- D487 --}}
<footer class="mt-16 bg-navy text-paper {{ $hpBottomPad ? 'pb-[calc(5.5rem+env(safe-area-inset-bottom))] md:pb-0' : '' }}">
    <div class="mx-auto flex max-w-[1320px] flex-wrap items-end justify-between gap-x-8 gap-y-6 px-5 pt-10">
        <div>
            <div class="font-hand text-5xl leading-none text-sky max-[359px]:text-4xl md:text-7xl">আবার আসবেন</div>
            <p class="mt-3 text-base text-peach-light">ISSN 2321-3035 · ২০১২ থেকে · লেখা প্রকাশ সবসময় বিনামূল্যে</p>
            <p lang="en" class="mt-1 text-sm text-peach-light">Hatpakha: an online Bengali literary magazine</p>
        </div>
        @if (! auth()->check() && ! request()->attributes->get('hp.newsletter.card'))<x-newsletter-signup variant="footer" />@endif
    </div>

    <div class="mx-auto max-w-[1320px] px-5">
        <nav data-footer-cols aria-label="{{ __('ফুটার') }}" class="mt-8 grid border-t border-white/20 md:grid-cols-2 md:gap-x-8 md:gap-y-6 md:pt-8 md:grid-cols-3 lg:grid-cols-5">
            @foreach ($groups as $head => $links)
                <details data-foot-sec open class="group border-b border-white/20 md:border-0">
                    <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 md:min-h-0 md:cursor-default md:border-b md:border-white/20 md:pb-2 [&::-webkit-details-marker]:hidden">
                        <h2 class="font-display text-xl font-extrabold text-sky">{{ $head }}</h2>
                        <svg class="h-5 w-5 flex-none md:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M12 5v14" class="group-open:hidden"/></svg>
                    </summary>
                    <ul class="grid grid-cols-2 gap-x-6 pb-3 text-base md:grid-cols-1 md:pt-2">
                        @foreach ($links as $l)
                            <li><a href="{{ $l[1] }}" @if (($l[2] ?? 'bn') === 'en') lang="en" @endif class="{{ $link }}">{{ $l[0] }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
        </nav>

        @if ($genreLinks = \App\Support\Genres::links())
            {{-- D435: the genre pages, one line --}}
            <nav data-footer-genres aria-label="গল্পের ধরন" class="flex flex-wrap items-center gap-x-5 border-b border-white/20 py-2 text-base md:mt-8 md:border-b-0 md:border-t md:pb-0 md:pt-4">
                <span class="font-bold text-peach-light">গল্পের ধরন</span>
                @foreach ($genreLinks as $gSlug => $gName)<a href="{{ \App\Support\Genres::url($gSlug) }}" class="{{ $link }}">{{ $gName }}</a>@endforeach
            </nav>
        @endif

        {{-- D506: the খেলাঘর's shelves, one line (App\Support\Doors::arcade: the names of its own chip row) --}}
        <nav data-footer-arcade aria-label="খেলাঘরের তাক" class="flex flex-wrap items-center gap-x-5 border-b border-white/20 py-2 text-base md:border-b-0 md:pb-0 {{ $genreLinks ? 'md:pt-1' : 'md:mt-8 md:border-t md:pt-4' }}">
            <span class="font-bold text-peach-light">খেলাঘরের তাক</span>
            @foreach (array_slice(\App\Support\Doors::arcade(), 1) as [$faName, $faHref, $faLang])<a href="{{ $faHref }}" @if ($faLang === 'en') lang="en" @endif class="{{ $link }}">{{ $faName }}</a>@endforeach
        </nav>

        <nav data-footer-print aria-label="ছাপার পাতা ও English" class="flex flex-wrap items-center gap-x-5 border-b border-white/20 py-2 text-base md:border-b-0 md:pb-0 md:pt-1">
            <span class="font-bold text-peach-light">ছাপার পাতা ও English</span>
            @foreach ($printLinks as [$plName, $plHref])<a href="{{ $plHref }}" lang="en" class="{{ $link }}">{{ $plName }}</a>@endforeach
        </nav>

        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-6 border-t border-white/20 py-6 md:mt-8">
            @if ($social || filled($whatsapp))
                <div>
                    <h2 class="font-bold text-peach-light">{{ __('হাতপাখার সঙ্গে থাকুন') }}</h2>
                    <ul class="mt-2 flex flex-wrap items-center gap-1">
                        @foreach ($social as $k => $href)
                            <li><a href="{{ $href }}" rel="noopener me" target="_blank" title="{{ __('হাতপাখা') }} {{ $icons[$k][0] }}" class="flex h-11 w-11 items-center justify-center rounded-full hover:bg-paper hover:text-navy">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $icons[$k][1] !!}</svg>
                                <span class="sr-only">{{ __('হাতপাখা') }} {{ $icons[$k][0] }} ({{ __('নতুন ট্যাবে') }})</span></a></li>
                        @endforeach
                        @if (filled($whatsapp))
                            <li class="ml-1"><a href="{{ $whatsapp }}" rel="noopener me" target="_blank" class="inline-flex h-11 items-center rounded-full border-2 border-paper px-4 font-bold hover:bg-paper hover:text-navy">{{ __('হোয়াটসঅ্যাপ চ্যানেল') }}<span class="sr-only"> ({{ __('নতুন ট্যাবে') }})</span></a></li>
                        @endif
                    </ul>
                </div>
            @endif
            {{-- D128: always a way to keep Hatpakha on a phone (hidden inside the installed app, app.js). D375b: app.js shows only
                 the button for this device (all three without JavaScript); each opens the browser's own install offer when there
                 is one, or the steps on /app/ --}}
            <div data-app-badges>
                <h2 class="font-bold text-peach-light">হাতপাখা অ্যাপের মতো রাখুন · বিনামূল্যে</h2>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ([['android', 'Android ফোনে', 'যোগ করুন', '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/>'], ['iphone', 'iPhone-এ', 'যোগ করুন', '<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 4.5h4"/>'], ['computer', 'কম্পিউটারে', 'ইনস্টল করুন', '<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/>']] as [$id, $name, $verb, $icon])
                        <a href="{{ $U('/app') }}#{{ $id }}" data-app-badge="{{ $id }}" @if ($id !== 'iphone') data-install-now @endif class="inline-flex h-12 items-center gap-2.5 rounded-2xl bg-paper px-3.5 text-navy hover:bg-peach-light">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false">{!! $icon !!}</svg>
                            <span class="font-extrabold">{{ $name }} {{ $verb }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-x-6 border-t border-white/20 py-3 text-sm text-peach-light">
            <p>© ২০১২–{{ $year }} {{ __('হাতপাখা') }} | Hatpakha™ | Operated by Sabyasachi Mondal<br><span lang="en" data-tm>The Hatpakha logo is a trademark of Sabyasachi Mondal.</span></p>
            <ul class="flex flex-wrap gap-x-5">
                @foreach ($legal as $l)
                    <li><a href="{{ $l[1] }}" @if (($l[2] ?? 'bn') === 'en') lang="en" @endif class="flex min-h-11 items-center hover:text-sky">{{ $l[0] }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
    {{-- Phones: the groups start folded; computers: always open (the heading is not a button there) --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            const wide = window.matchMedia('(min-width: 768px)');
            const secs = document.querySelectorAll('[data-foot-sec]');
            const set = () => secs.forEach((d) => {
                d.open = wide.matches;
                const s = d.querySelector('summary');
                if (wide.matches) s.setAttribute('tabindex', '-1'); else s.removeAttribute('tabindex');
            });
            secs.forEach((d) => d.querySelector('summary').addEventListener('click', (e) => { if (wide.matches) e.preventDefault(); }));
            set();
            wide.addEventListener('change', set);
        })();
    </script>
</footer>
