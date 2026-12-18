{{-- D445 (owner: these pages should say there is a tool to make a card): from a greetings page to the নিমন্ত্রণপত্র tool
     with the occasion already chosen, or, for an occasion nobody is invited to, to "ছবিতে বাংলা লিখুন". --}}
@php
    $inviteKey = \App\Support\GreetingPlan::INVITE[$slug] ?? null;
    $inviteUrl = \App\Support\Tools::url('bangla-invitation-card').($inviteKey ? '?o='.$inviteKey : '');
@endphp
@if ($inviteKey)
    <aside data-card-tool="invitation" class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-2xl border-2 border-navy bg-sky-tint p-4">
        <div class="min-w-0 flex-1 basis-60">
            <h2 class="font-display text-xl font-extrabold">{{ $inviteKey === 'pujo' ? 'পুজোর নিমন্ত্রণপত্রও বানিয়ে নিন' : 'নিমন্ত্রণপত্রও এখানেই বানিয়ে নিন' }}</h2>
            <p class="mt-1 text-ink2">নাম, দিন আর ঠিকানা লিখলেই কার্ড তৈরি। হোয়াটসঅ্যাপে পাঠান বা ছাপিয়ে নিন। বিনামূল্যে, অ্যাকাউন্ট লাগে না।</p>
        </div>
        <a href="{{ $inviteUrl }}" class="flex min-h-11 items-center rounded-full bg-red px-5 font-bold text-white hover:bg-red-deep">নিমন্ত্রণপত্র বানান <span aria-hidden="true" class="ml-1">→</span></a>
    </aside>
@elseif (($tone ?? 'happy') === 'happy')
    <aside data-card-tool="photo" class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-2xl border-2 border-navy bg-sky-tint p-4">
        <div class="min-w-0 flex-1 basis-60">
            <h2 class="font-display text-xl font-extrabold">নিজের ছবিতে শুভেচ্ছা লিখুন</h2>
            <p class="mt-1 text-ink2">পছন্দের বার্তা কপি করে নিজের ছবির ওপর বসান, নিজের কার্ড বানান। বিনামূল্যে, অ্যাকাউন্ট লাগে না।</p>
        </div>
        <a href="{{ \App\Support\Tools::url('bangla-text-on-photo') }}" class="flex min-h-11 items-center rounded-full bg-red px-5 font-bold text-white hover:bg-red-deep">ছবিতে লিখুন <span aria-hidden="true" class="ml-1">→</span></a>
    </aside>
@endif
