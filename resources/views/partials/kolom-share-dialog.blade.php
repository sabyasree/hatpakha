{{-- D453 (owner: "give more share options, which will share this as a card"): one dialog for the page. The entry is drawn
     as a picture card in the browser (logo colours, our own fonts), then shared through the phone's own share sheet, sent
     to WhatsApp or Facebook, saved as a picture, or its link copied. --}}
<div data-kolom-dialog hidden class="fixed inset-0 z-[70] flex items-end justify-center bg-navy/70 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="kolom-share-h">
    <div class="max-h-[94vh] w-full max-w-[460px] overflow-y-auto rounded-t-3xl border-2 border-navy bg-paper p-4 sm:rounded-3xl">
        <div class="flex items-center justify-between gap-3">
            <h2 id="kolom-share-h" class="font-display text-2xl font-extrabold">লেখাটি শেয়ার করুন</h2>
            <button type="button" data-kolom-close class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-navy bg-white text-xl font-bold" aria-label="বন্ধ করুন">✕</button>
        </div>
        <canvas data-kolom-canvas width="1080" height="1080" class="mt-3 block aspect-square w-full rounded-2xl border-2 border-navy bg-white" role="img" aria-label="লেখাটির ছবির কার্ড"></canvas>
        <button type="button" data-kolom-send class="mt-3 flex min-h-14 w-full items-center justify-center rounded-full bg-red px-6 text-xl font-bold text-white">ছবিসহ শেয়ার করুন</button>
        <div class="mt-2 grid grid-cols-2 gap-2 text-lg font-bold">
            <a data-kolom-wa target="_blank" rel="noopener" class="flex min-h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3">WhatsApp</a>
            <a data-kolom-fb target="_blank" rel="noopener" class="flex min-h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3">Facebook</a>
            <button type="button" data-kolom-download class="flex min-h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3">ছবি নামান</button>
            <button type="button" data-kolom-copy class="flex min-h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3">লিংক কপি</button>
        </div>
        <p data-kolom-msg class="mt-2 min-h-7 text-center text-[17px] font-bold" aria-live="polite" data-done="ছবিটি নামানো হয়েছে।" data-copied="লিংক কপি হয়েছে।"></p>
    </div>
</div>
