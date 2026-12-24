{{-- D475: /printable-bundles/: paid printable bundles for parents and teachers in India (English). Every number on this
     page is counted from the generators (App\Support\Bundles::get); every single sheet and every single pack stays free,
     and the page says so. Checkout is Razorpay (India only for now). No ads on this page. --}}
@php
    $first = array_key_first($bundles);
    $input = 'mt-1 block h-12 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg focus:border-sky-deep';
@endphp
<x-layouts.app :seo="$seo">
    <article class="mx-auto max-w-[1000px] px-5 pb-16 pt-8" lang="en" data-bundles>
        <nav aria-label="Breadcrumb" class="text-sm text-ink2">
            @foreach ($crumbs as [$label, $href])
                @if (! $loop->last)<a href="{{ $href }}" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline">{{ $label }}</a> <span aria-hidden="true">›</span> @else<span aria-current="page">{{ $label }}</span>@endif
            @endforeach
        </nav>
        <p class="mt-3 inline-block rounded-full bg-peach-light px-3 py-1 text-sm font-bold">Paid bundles · India</p>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight md:text-5xl">Printable bundles for Nursery to Class 2</h1>
        <p class="mt-3 max-w-[720px] text-lg">A whole class's worth of sheets in one place, from ₹{{ min(array_column($bundles, 'rupees')) }}. Pay once with UPI, a card or net banking, and the link to your bundle is yours to keep.</p>

        <div class="mt-5 max-w-[720px] rounded-2xl border-2 border-navy bg-sky-tint p-4">
            <h2 class="font-display text-xl font-extrabold">Before you pay: what is free and what you pay for</h2>
            <ul class="mt-2 list-disc space-y-1 ps-6">
                <li><strong>Every sheet here is also free.</strong> You can print single sheets with no sign-up, and get any one set by e-mail, on the <a href="{{ \App\Support\KidsHub::url() }}" class="font-bold text-sky-night underline underline-offset-4">free kids printables</a> pages.</li>
                <li><strong>A bundle is the convenience:</strong> all the sets for a class together on your own page, each set printing in one go, with no ads and no mailing list.</li>
                <li>The sheets are drawn in your browser and printed from there. To keep a set as a PDF, choose “Save as PDF” in the print window. Where a ready PDF file exists, your page shows a Download button.</li>
            </ul>
        </div>

        <h2 class="mt-10 font-display text-3xl font-extrabold">Choose a bundle</h2>
        <ul class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ($bundles as $id => $b)
                <li id="{{ $id }}" class="flex scroll-mt-24 flex-col rounded-2xl border-2 border-navy bg-white p-5 shadow-[4px_4px_0_#13212C]" data-bundle="{{ $id }}">
                    <p class="text-sm font-bold text-ink2">{{ $b['for'] }}</p>
                    <h3 class="font-display text-2xl font-extrabold">{{ $b['name'] }}</h3>
                    <p class="mt-1">{{ $b['what'] }}</p>
                    <p class="mt-2 font-bold" data-bundle-size>{{ number_format($b['sheets']) }} printable sheets in {{ count($b['packs']) }} {{ count($b['packs']) === 1 ? 'set' : 'sets' }}@if ($b['pdf']) · ready PDF included @endif</p>
                    <details class="mt-2">
                        <summary class="flex min-h-11 cursor-pointer items-center font-bold text-sky-night underline underline-offset-4">What is inside</summary>
                        <ul class="mt-1 list-disc space-y-0.5 ps-6 text-ink2">
                            @foreach ($b['packs'] as $pack)
                                <li><span lang="{{ $pack['lang'] }}">{{ $pack['name'] }}</span>: {{ $pack['count'] }} {{ $pack['unit'] === 'picture' ? 'pictures' : 'sheets' }}@if ($pack['keys']) + {{ $pack['keys'] }} {{ $pack['keysWord'] ?? 'answer keys' }}@endif</li>
                            @endforeach
                        </ul>
                    </details>
                    <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-4">
                        <p class="font-display text-3xl font-extrabold">₹{{ $b['rupees'] }}</p>
                        <a href="#checkout" data-bundle-pick="{{ $id }}" class="inline-flex min-h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">Buy for ₹{{ $b['rupees'] }}</a>
                    </div>
                </li>
            @endforeach
        </ul>

        <section id="checkout" class="mt-10 max-w-[640px] scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-5 shadow-[4px_4px_0_#13212C] sm:p-7">
            <h2 class="font-display text-2xl font-extrabold">Checkout</h2>
            <form method="post" action="{{ \App\Support\Bundles::url('buy') }}" class="relative mt-3" data-pay data-pay-lang="en">
                <input type="hidden" name="_token" value="" autocomplete="off">
                <div aria-hidden="true" class="absolute -left-[9999px] h-px w-px overflow-hidden"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <label class="block font-bold" for="bd-bundle">Bundle</label>
                <select id="bd-bundle" name="bundle" required class="{{ $input }}">
                    @foreach ($bundles as $id => $b)<option value="{{ $id }}" @selected($id === $first)>{{ $b['name'] }}: ₹{{ $b['rupees'] }}</option>@endforeach
                </select>
                <label class="mt-4 block font-bold" for="bd-email">Your e-mail <span class="block text-sm font-medium text-ink2">Your link and receipt are sent here. Please check the spelling.</span></label>
                <input id="bd-email" name="email" type="email" required maxlength="190" autocomplete="email" autocapitalize="off" spellcheck="false" placeholder="name@example.com" class="{{ $input }}">
                <label class="mt-4 flex min-h-11 cursor-pointer items-start gap-3"><input type="checkbox" name="list" value="1" class="mt-0.5"><span>Also send me new free printables. <span class="block text-sm text-ink2">{{ \App\Support\PrintablesList::consent('en', 'card') }} Leave this unticked and you get only the link and the receipt.</span></span></label>
                <x-turnstile action="newsletter" class="mt-2" :lazy="true" appearance="interaction-only" />
                <button data-pay-button class="mt-4 flex min-h-12 w-full items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] disabled:opacity-60">Pay with UPI, card or net banking</button>
                <p data-pay-status role="status" aria-live="polite" class="mt-2 min-h-6 text-center font-bold text-sky-night"></p>
                <noscript><p class="mt-2 font-bold text-red-dark">The payment window needs JavaScript. Please turn it on to buy a bundle.</p></noscript>
            </form>
            <p data-pay-done hidden tabindex="-1" role="status" class="mt-4 rounded-xl bg-peach-light p-4 text-lg font-bold"></p>
            <ul class="mt-4 list-disc space-y-1 ps-6 text-sm text-ink2">
                <li>Payment is by Razorpay and works with Indian UPI, cards and net banking. India only for now; prices are in Indian rupees.</li>
                <li>Hatpakha never sees your card or bank details.</li>
                <li>Digital goods: once your link has been opened there is no refund, except for a page or file that does not work, or a double charge. <a href="{{ \App\Support\Url::to('/refund-policy') }}" class="font-bold text-sky-night underline underline-offset-4">Refund policy</a></li>
                <li>Already bought a bundle? Open the link in your e-mail. Lost it? <a href="{{ \App\Support\Url::to('/contact-us') }}" class="font-bold text-sky-night underline underline-offset-4">Write to us</a> with the address you paid with.</li>
            </ul>
            <p class="mt-3 text-sm text-ink2">{{ \App\Support\Payments::OPERATOR }}</p>
        </section>
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            document.querySelectorAll('[data-bundle-pick]').forEach((a) => a.addEventListener('click', () => {
                const pick = document.getElementById('bd-bundle'); if (pick) pick.value = a.dataset.bundlePick;
                setTimeout(() => document.getElementById('bd-email')?.focus({ preventScroll: true }), 400);
            }));
        </script>
        @include('partials.pay-checkout')
    </article>
</x-layouts.app>
