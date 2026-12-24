{{-- D475: /printable-bundles/mine/?k=…: a buyer's own bundles. Opens only with the key from their mail; never indexed,
     never kept by a shared cache, no ads. Each set opens the same pack page a subscriber gets (drawn in the browser,
     "Print all", one sheet to a page, A4 or Letter), by the buyer's key. A ready PDF shows only when the owner has
     uploaded one for that bundle. --}}
<x-layouts.app :seo="$seo">
    <article class="mx-auto max-w-[900px] px-5 pb-16 pt-8" lang="en" data-my-bundles>
        <h1 class="font-display text-4xl font-extrabold leading-tight">Your printable bundles</h1>
        @if (! $buyer)
            <p role="alert" class="mt-4 rounded-2xl border-2 border-red p-4 text-lg font-bold text-red-dark">This link does not open any bundles.</p>
            <p class="mt-3 text-lg">Please open the link from your e-mail again, exactly as it is. If you paid and cannot find the e-mail, <a href="{{ \App\Support\Url::to('/contact-us') }}" class="font-bold text-sky-night underline underline-offset-4">write to us</a> with the address you paid with.</p>
            @if ($shop)<a href="{{ \App\Support\Bundles::url() }}" class="mt-5 inline-flex min-h-12 items-center rounded-full border-2 border-navy bg-white px-6 font-bold hover:bg-peach-light">See the bundles</a>@endif
        @elseif ($bought === [])
            <p class="mt-4 text-lg">There is no bundle on this link now. A refunded bundle no longer opens.</p>
            @if ($shop)<a href="{{ \App\Support\Bundles::url() }}" class="mt-5 inline-flex min-h-12 items-center rounded-full border-2 border-navy bg-white px-6 font-bold hover:bg-peach-light">See the bundles</a>@endif
        @else
            <p class="mt-3 text-lg">Bought with <strong>{{ $buyer->email }}</strong>. Keep the e-mail with this link: it opens this page any time. Please do not share it.</p>
            @foreach ($bought as $id => $b)
                <section id="{{ $id }}" class="mt-8 scroll-mt-24 rounded-2xl border-2 border-navy bg-white p-5 shadow-[4px_4px_0_#13212C]" data-my-bundle="{{ $id }}">
                    <h2 class="font-display text-2xl font-extrabold">{{ $b['name'] }}</h2>
                    <p class="mt-1 text-ink2">{{ number_format($b['sheets']) }} printable sheets in {{ count($b['packs']) }} {{ count($b['packs']) === 1 ? 'set' : 'sets' }}. Open a set and press “Print all”: one sheet to a page, on A4 or Letter.</p>
                    @if ($b['pdf'])
                        <a href="{{ \App\Support\Bundles::url('pdf/'.$id) }}?k={{ $buyer->token }}" class="mt-3 inline-flex min-h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]" data-bundle-pdf>Download PDF</a>
                    @else
                        <p class="mt-2 text-sm text-ink2">To keep a set as one PDF file, open it, press “Print all” and choose “Save as PDF” as the printer.</p>
                    @endif
                    <ul class="mt-4 grid gap-2 sm:grid-cols-2">
                        @foreach ($b['packs'] as $packId => $pack)
                            <li><a href="{{ \App\Support\Bundles::packUrl($packId, $buyer) }}" class="flex min-h-14 items-center justify-between gap-3 rounded-xl border-2 border-navy bg-white px-4 py-2 hover:bg-peach-light">
                                <span><span class="block font-bold" lang="{{ $pack['lang'] }}">{{ $pack['name'] }}</span>
                                    <span class="block text-sm text-ink2">{{ $pack['count'] }} {{ $pack['unit'] === 'picture' ? 'pictures' : 'sheets' }}@if ($pack['keys']) + {{ $pack['keys'] }} {{ $pack['keysWord'] ?? 'answer keys' }}@endif</span></span>
                                <span class="whitespace-nowrap font-bold text-sky-night">Open →</span>
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
            @if ($shop)<p class="mt-8"><a href="{{ \App\Support\Bundles::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">See the other bundles →</a></p>@endif
            <p class="mt-4 text-sm text-ink2">Something not printing right? <a href="{{ \App\Support\Url::to('/contact-us') }}" class="font-bold text-sky-night underline underline-offset-4">Write to us</a>. <a href="{{ \App\Support\Url::to('/refund-policy') }}" class="font-bold text-sky-night underline underline-offset-4">Refund policy</a></p>
        @endif
    </article>
</x-layouts.app>
