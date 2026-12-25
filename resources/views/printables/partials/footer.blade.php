{{-- The English pages' footer (the layout uses it when the request sets hp.usa-footer; D393/D433). Redrawn 2026-12-22
     (owner: "for English the footer is not matching with the normal one"): the same build as the main footer
     (partials/site-footer, D375): a hand-written sign-off and the ISSN line, five short groups that fold on a phone, the
     social links as icons, and the same bottom line with the trademark note. Left out on purpose: the weekly letter and
     "keep Hatpakha as an app" (both are the Bengali magazine's), and the WhatsApp channel (in Bengali).
     The groups: App\Support\EnglishMenu::footer(). Folding on a phone: resources/js/en-nav.js. --}}
@php
    $U = fn (string $p) => \App\Support\Url::to($p);
    $groups = \App\Support\EnglishMenu::footer();
    $legal = [['About these printables', \App\Support\KidsDoor::termsUrl(), 'en'], ['Privacy policy', $U('/privacy-policy'), 'en'], ['Terms', $U('/terms-conditions'), 'en'], ['হাতপাখা বাংলায় · Bengali magazine', url('/').'/', 'bn']];
    $icons = [
        'facebook' => ['on Facebook', '<path fill="currentColor" stroke="none" d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v7h4v-7h3l1-4h-4V8z"/>'],
        'instagram' => ['on Instagram', '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="1" fill="currentColor"/>'],
        'youtube' => ['on YouTube', '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path fill="currentColor" stroke="none" d="M10 9v6l5.2-3z"/>'],
        'linkedin' => ['on LinkedIn', '<rect x="3.5" y="3.5" width="17" height="17" rx="3"/><path d="M8 10.5V16M8 7.5v.01M11.5 16v-5.5M11.5 13a2.5 2.5 0 0 1 5 0V16"/>'],
        'telegram' => ['on Telegram', '<path d="M21 4 3 11.2l6.5 2.3L18 8l-6.2 6.6.3 5.4 3.2-3.6 4 3L21 4z"/>'],
        'pinterest' => ['on Pinterest', '<circle cx="12" cy="12" r="9"/><path d="M11 8.5c2.6-.8 5 .6 4.6 3.2-.3 2-1.8 3.2-3.3 2.8-.9-.2-1.3-.9-1.3-.9L9.8 20M10.4 15.3c-1.2-.5-1.8-1.7-1.6-3"/>'],
        'x' => ['on X (Twitter)', '<path fill="currentColor" stroke="none" d="M4 4h4.2l3.9 5.3L16.7 4h2.6l-6 6.9L20 20h-4.2l-4.2-5.7L6.6 20H4l6.4-7.3z"/>'],
    ];
    $social = array_filter(array_map(fn ($k) => config('services.social.'.$k), array_combine(array_keys($icons), array_keys($icons))), 'filled');
    $link = 'flex min-h-11 items-center hover:text-sky';
@endphp
@include('partials.doors.band', ['bandLang' => 'en'])   {{-- D487 --}}
<footer lang="en" class="mt-16 bg-navy text-paper {{ ($hpBottomPad ?? true) ? 'pb-[calc(5.5rem+env(safe-area-inset-bottom))] md:pb-0' : '' }}">
    <div class="mx-auto flex max-w-[1320px] flex-wrap items-end justify-between gap-x-8 gap-y-6 px-5 pt-10">
        <div>
            <div class="font-hand text-5xl leading-none text-sky max-[359px]:text-4xl md:text-7xl">Come back soon</div>
            <p class="mt-3 text-base text-peach-light">ISSN 2321-3035 · Since 2012 · Free to use, no sign-up needed</p>
            <p class="mt-1 text-sm text-peach-light">Hatpakha: an online Bengali literary magazine</p>
        </div>
        <div class="w-full max-w-[420px]">
            <p class="font-bold text-paper">Free printables and calculators. What you type stays in your browser.</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <a href="{{ \App\Support\Printables::url() }}" class="inline-flex h-12 items-center rounded-full bg-red px-5 font-bold text-white hover:bg-red-deep">All free printables →</a>
                {{-- D488: on a printable, coloring or kids page the two buttons stay with the children's pages (it was a book puzzle) --}}
                @if (\App\Support\KidsDoor::on() && \App\Support\EnglishMenu::live(\App\Support\EnglishMenu::KIDS_HOME))
                    <a href="{{ \App\Support\KidsHub::url() }}" class="inline-flex h-12 items-center rounded-full border-2 border-paper px-5 font-bold hover:bg-paper hover:text-navy">Everything for kids</a>
                    @if (\App\Support\EnglishMenu::live('/'.\App\Support\ColoringPages::HUB))<a href="{{ \App\Support\ColoringPages::url() }}" class="inline-flex h-12 items-center rounded-full border-2 border-paper px-5 font-bold hover:bg-paper hover:text-navy">Coloring pages</a>@endif
                @else
                    <a href="{{ \App\Support\Printables::url('first-lines') }}" class="inline-flex h-12 items-center rounded-full border-2 border-paper px-5 font-bold hover:bg-paper hover:text-navy">Today's First Lines</a>
                @endif
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-[1320px] px-5">
        <nav data-en-footer-cols aria-label="Footer" class="mt-8 grid border-t border-white/20 md:grid-cols-3 md:gap-x-8 md:gap-y-6 md:pt-8 lg:grid-cols-5">
            @foreach ($groups as $head => $links)
                <details data-en-foot-sec open @if ($head === 'Kids and classroom') data-en-foot-keep @endif class="group border-b border-white/20 md:border-0">
                    <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 md:min-h-0 md:cursor-default md:border-b md:border-white/20 md:pb-2 [&::-webkit-details-marker]:hidden">
                        <h2 class="font-display text-xl font-extrabold text-sky">{{ $head }}</h2>
                        <svg class="h-5 w-5 flex-none md:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M12 5v14" class="group-open:hidden"/></svg>
                    </summary>
                    <ul class="grid grid-cols-2 gap-x-6 pb-3 text-base md:grid-cols-1 md:pt-2">
                        @foreach ($links as [$name, $href])
                            <li><a href="{{ $href }}" class="{{ $link }}">{{ $name }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
        </nav>

        @if ($social)
            <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-6 border-t border-white/20 py-6 md:mt-8">
                <div>
                    <h2 class="font-bold text-peach-light">Follow Hatpakha</h2>
                    <ul class="mt-2 flex flex-wrap items-center gap-1">
                        @foreach ($social as $k => $href)
                            <li><a href="{{ $href }}" rel="noopener me" target="_blank" title="Hatpakha {{ $icons[$k][0] }}" class="flex h-11 w-11 items-center justify-center rounded-full hover:bg-paper hover:text-navy">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $icons[$k][1] !!}</svg>
                                <span class="sr-only">Hatpakha {{ $icons[$k][0] }} (opens in a new tab)</span></a></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-x-6 border-t border-white/20 py-3 text-sm text-peach-light {{ $social ? '' : 'md:mt-8' }}">
            <p>© 2012–{{ now('Asia/Kolkata')->year }} Hatpakha™ | Operated by Sabyasachi Mondal<br><span data-tm>The Hatpakha logo is a trademark of Sabyasachi Mondal.</span></p>
            <ul class="flex flex-wrap gap-x-5">
                @foreach ($legal as [$name, $href, $lang])
                    <li><a href="{{ $href }}" lang="{{ $lang }}" class="flex min-h-11 items-center hover:text-sky">{{ $name }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
</footer>
