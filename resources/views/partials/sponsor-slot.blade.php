{{-- D474: a sponsor's booked place, always labelled "সৌজন্যে". $spPlace: line (under a piece) | home (the home page card).
     Drawn from the running booking of that place, or, on /advertise/, as the preview of the booking form ($spPreview:
     the same markup, filled in by the form as the sponsor types). The link carries rel="sponsored nofollow noopener".
     A guest's page can be a shared copy made earlier (GuestPageCache), so the block says until when it may show
     (data-sp-until) and the script below removes it past that moment; it also counts a view and a click (totals only).
     Callers decide where it may appear: never on children's or printable pages, the editorial, or inside a piece's text. --}}
@php
    $spPreview = $spPreview ?? false;
    $spBooking = $spPreview || \App\Support\Ads::free() ? null : \App\Support\Sponsors::active($spPlace);   // D477: a reader who pays for no ads sees no sponsor place either
    $spName = $spBooking?->sponsor ?? 'আপনার নাম';
    $spText = $spBooking?->text ?? ($spPlace === 'home' ? 'আপনার শিরোনাম এখানে' : 'আপনার এক বাক্য এখানে দেখা যাবে।');
    $spHost = $spBooking?->host() ?? 'example.com';
@endphp
@if ($spBooking || $spPreview)
    @if ($spPlace === 'home')
        <aside data-sponsor="home" @if ($spBooking) data-sp-id="{{ $spBooking->id }}" data-sp-until="{{ \App\Support\Sponsors::until($spBooking) }}" @endif aria-label="সৌজন্যে"
            class="{{ $spClass ?? '' }}">
            <a @if ($spBooking) href="{{ \App\Http\Controllers\SponsorController::goUrl($spBooking) }}" target="_blank" rel="sponsored nofollow noopener" data-sp-link @endif
                class="flex flex-col overflow-hidden rounded-2xl border-2 border-rule bg-white text-navy hover:border-navy sm:flex-row sm:items-center">
                <span class="block aspect-[16/9] w-full flex-none bg-peach-light sm:w-[300px]">
                    @if ($spBooking?->imageUrl())<img src="{{ $spBooking->imageUrl() }}" width="1200" height="675" alt="" loading="lazy" decoding="async" class="block h-full w-full object-cover">
                    @elseif ($spPreview)<img data-sp-image alt="" hidden class="block h-full w-full object-cover">@endif
                </span>
                <span class="block min-w-0 p-4">
                    <span class="block text-sm font-bold text-ink2">সৌজন্যে · বিজ্ঞাপন</span>
                    <span class="mt-1 block break-words font-display text-2xl font-extrabold leading-snug" data-sp-text>{{ $spText }}</span>
                    <span class="mt-1 block break-words text-ink2"><span data-sp-name>{{ $spName }}</span> · <span data-sp-host>{{ $spHost }}</span><span class="sr-only"> (নতুন ট্যাবে)</span></span>
                </span>
            </a>
        </aside>
    @else
        <aside data-md-skip data-sponsor="line" @if ($spBooking) id="sponsor" data-sp-id="{{ $spBooking->id }}" data-sp-until="{{ \App\Support\Sponsors::until($spBooking) }}" @endif aria-label="সৌজন্যে"
            class="{{ $spClass ?? 'mt-8' }} rounded-2xl border-2 border-rule bg-white px-4 py-3">
            <span class="block text-sm font-bold text-ink2">সৌজন্যে · বিজ্ঞাপন</span>
            <a @if ($spBooking) href="{{ \App\Http\Controllers\SponsorController::goUrl($spBooking) }}" target="_blank" rel="sponsored nofollow noopener" data-sp-link @endif class="flex min-h-11 flex-wrap items-center gap-x-2 break-words text-navy hover:text-red-dark">
                <span class="min-w-0"><strong data-sp-name>{{ $spName }}</strong>: <span data-sp-text>{{ $spText }}</span></span>
                <span class="text-sm text-ink2"><span data-sp-host>{{ $spHost }}</span> ↗<span class="sr-only"> (নতুন ট্যাবে)</span></span>
            </a>
        </aside>
    @endif
    @if ($spBooking)
        @once
            <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
                document.querySelectorAll('[data-sponsor][data-sp-id]').forEach((box) => {
                    if (Date.now() >= Date.parse(box.dataset.spUntil)) { box.remove(); return; }
                    const count = (a) => { try { const d = new FormData(); d.append('b', box.dataset.spId); d.append('a', a); navigator.sendBeacon('/sponsor/count', d); } catch (e) {} };
                    if ('IntersectionObserver' in window) {
                        const seen = new IntersectionObserver((entries) => { if (entries.some((x) => x.isIntersecting)) { seen.disconnect(); count('view'); } }, { threshold: 0.5 });
                        seen.observe(box);
                    }
                    box.querySelector('[data-sp-link]')?.addEventListener('click', () => count('click'));
                });
            </script>
        @endonce
    @endif
@endif
