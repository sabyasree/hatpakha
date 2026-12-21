{{-- D453: who said it in the open room: picture or first letter, name, when. The desk's own posts say so. Needs $p, $people. --}}
@php
    $who = $p->user_id ? ($people[$p->user_id] ?? null) : null;
    $onNavy = ! $p->user_id && ! $p->parent_id;
@endphp
<div class="flex flex-wrap items-center gap-2.5">
    @if (! $p->user_id)
        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full {{ $onNavy ? 'bg-white text-navy' : 'bg-navy text-white' }} font-display text-lg font-extrabold" aria-hidden="true">হা</span>
        <span class="text-lg font-bold">{{ \App\Support\OpenAdda::DESK }}</span>
        <span class="rounded-full border-[1.5px] {{ $onNavy ? 'border-white bg-white text-navy' : 'border-navy bg-peach-light' }} px-2.5 text-[15px] font-bold">ডেস্ক · স্বয়ংক্রিয়</span>
    @else
        @if ($who['avatar'] ?? null)
            <img src="{{ $who['avatar'] }}" alt="" loading="lazy" class="h-10 w-10 flex-none rounded-full object-cover outline outline-2 outline-navy">
        @else
            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-white font-display text-lg font-extrabold outline outline-2 outline-navy" aria-hidden="true">{{ $who['initial'] ?? 'প' }}</span>
        @endif
        <span class="text-lg font-bold">@if ($who['url'] ?? null)<a href="{{ $who['url'] }}" class="underline decoration-1 underline-offset-4 hover:text-red">{{ $who['name'] }}</a>@else{{ $who['name'] ?? 'পাঠক' }}@endif</span>
        @if ($who['url'] ?? null)<span class="rounded-full border-[1.5px] border-navy bg-white px-2.5 text-[15px] font-bold">লেখক</span>@endif
        @if ($who['staff'] ?? false)<span class="rounded-full bg-navy px-2.5 text-[15px] font-bold text-white">সম্পাদক</span>@endif
    @endif
    <time datetime="{{ $p->created_at?->toAtomString() }}" class="ms-auto text-[17px] {{ $onNavy ? 'text-white' : 'text-ink2' }}">{{ \App\Support\WritersRoom::ago($p->created_at) }}</time>
</div>
