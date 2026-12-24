{{-- D475: the one door to the paid bundles from the free kids and printables menus. Shown only while payments are on
     and a bundle is on sale; always says "paid" and that the single sheets stay free. --}}
@if (\App\Support\Bundles::enabled() && \App\Support\Bundles::onSale() !== [])
    <aside lang="en" class="mx-auto mt-8 flex max-w-[720px] flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-navy bg-white p-4" data-bundles-door>
        <p><strong>Want a whole class's sheets together?</strong> <span class="text-ink2">Paid bundles for India, from ₹{{ min(\App\Support\Bundles::PRICES) }}. Every single sheet here stays free.</span></p>
        <a href="{{ \App\Support\Bundles::url() }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-peach-light px-5 font-bold hover:bg-peach">Printable bundles (paid) →</a>
    </aside>
@endif
