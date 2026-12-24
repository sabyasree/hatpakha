{{-- D454: one calm line where a piece ends, for a reader who liked it. Only when the owner set a UPI address (D237);
     never on the children's pages; nothing is unlocked by paying. $post. --}}
@if (filled(config('services.support.upi')) && $post->isLive() && ! $post->isKids())
    <aside data-md-skip data-support-nudge class="mt-8 flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-rule bg-white px-4 py-3">
        <p class="w-full min-w-0 sm:w-auto sm:flex-1"><span class="block font-bold">হাতপাখা পড়তে আর লিখতে বিনামূল্যে।</span><span class="block text-ink2">ভালো লাগলে এক কাপ চায়ের দামে পাশে থাকতে পারেন। পুরোটাই আপনার ইচ্ছে।</span></p>
        <a href="{{ \App\Support\Url::to('/pashe-thakun') }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-full border-2 border-navy bg-peach-light px-5 font-bold hover:bg-peach"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/></svg>পাশে থাকুন</a>
    </aside>
@endif
