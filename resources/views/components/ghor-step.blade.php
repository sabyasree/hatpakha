{{-- One step of "লেখকের ঘর সাজান" on the writer's profile (D337, owner: "very simple, users should not get
     confused"). A numbered card that opens and closes; the closed card says in one line what is set and what is left,
     so a writer sees the whole job at once and does one thing at a time. The number stays when a step is done (so
     "open step ৩" works on the phone), with a small ✓; "সেভ করা হয়নি" shows when a change is not saved yet. --}}
@props(['n', 'title', 'status', 'done' => false, 'open' => false, 'id'])
<details id="{{ $id }}" class="group mt-3 max-w-xl scroll-mt-24 rounded-xl border-2 border-navy bg-white" data-ghor-step @if ($open) open @endif>
    <summary class="flex min-h-16 cursor-pointer list-none items-center gap-3 px-4 py-3 [&::-webkit-details-marker]:hidden">
        <span class="relative flex h-10 w-10 flex-none items-center justify-center rounded-full font-hand text-2xl {{ $done ? 'bg-navy text-white' : 'border-2 border-red text-red' }}" aria-hidden="true">{{ $n }}
            @if ($done)<span class="absolute -right-1 -top-1 flex h-5 w-5 items-center justify-center rounded-full border-2 border-white bg-red font-sans text-xs font-extrabold text-white">✓</span>@endif</span>
        <span class="min-w-0 flex-1"><span class="block text-xl font-extrabold leading-snug"><span class="sr-only">{{ __('ধাপ') }} {{ $n }}: </span>{{ $title }}</span>
            <span class="block text-base text-ink2">{{ $done ? '✓ ' : '' }}{{ $status }}</span>
            <span class="hidden text-base font-bold text-red" data-unsaved>{{ __('বদল এখনো সেভ করা হয়নি') }}</span></span>
        <span class="flex min-h-11 flex-none items-center rounded-full border-2 border-navy px-3 text-base font-bold group-open:hidden">{{ $done ? __('বদলান') : __('খুলুন') }}</span>
        <span class="hidden min-h-11 flex-none items-center rounded-full border-2 border-navy px-3 text-base font-bold group-open:flex">{{ __('বন্ধ') }}</span>
    </summary>
    <div class="border-t-2 border-rule p-4">{{ $slot }}</div>
</details>
