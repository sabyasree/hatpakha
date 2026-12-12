{{-- D420: the writer's own words that others do not see yet: calm, and says nothing more is needed. Needs $p. --}}
@if ($p->status !== 'shown')
    <p class="mt-3 rounded-xl bg-peach-light px-3 py-2 text-lg font-bold">⏳ আপনার কথা জমা হয়েছে। {{ $p->status === 'held' ? 'সম্পাদক একবার দেখে নেবেন, তারপর সবাই দেখবেন।' : 'একটু পরে সবাই দেখবেন।' }} আপনাকে আর কিছু করতে হবে না।</p>
@endif
