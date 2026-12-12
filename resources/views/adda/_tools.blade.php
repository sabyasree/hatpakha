{{-- D420: under a post: take back your own words, or tell the editor about someone else's. Folded away; asks once more. Needs $p, $me, $reported. --}}
<div class="flex justify-end">
    @if ($p->user_id === $me->id)
        <details class="text-right">
            <summary class="{{ $tool }}">আমার কথা মুছুন</summary>
            <form method="POST" action="{{ \App\Support\Url::to('/adda/'.$p->id.'/muchhun') }}" class="mt-2 rounded-2xl border-2 border-navy bg-peach-light p-3 text-left">@csrf
                <p class="font-bold">কথাটা মুছে দেবেন? মুছলে আর ফেরানো যাবে না।</p>
                <button class="mt-2 flex min-h-12 items-center rounded-full bg-navy px-5 font-bold text-white">হ্যাঁ, মুছে দিন</button>
            </form>
        </details>
    @elseif ($p->status === 'shown')
        @if (in_array($p->id, $reported, true))
            <span class="inline-flex min-h-11 items-center text-base font-bold text-ink2">✓ সম্পাদককে জানানো হয়েছে</span>
        @else
            <details class="text-right">
                <summary class="{{ $tool }}">আপত্তি আছে? সম্পাদককে জানান</summary>
                <form method="POST" action="{{ \App\Support\Url::to('/adda/'.$p->id.'/janan') }}" class="mt-2 rounded-2xl border-2 border-navy bg-peach-light p-3 text-left">@csrf
                    <p class="font-bold">কথাটা আড্ডায় বেমানান মনে হচ্ছে? সম্পাদক দেখবেন। যিনি লিখেছেন, তিনি জানবেন না কে জানাল।</p>
                    <button class="mt-2 flex min-h-12 items-center rounded-full bg-navy px-5 font-bold text-white">হ্যাঁ, সম্পাদককে জানান</button>
                </form>
            </details>
        @endif
    @endif
</div>
