{{-- D420: who wrote it: picture or first letter, name (to their page), when. Needs $who, $at; $small for replies. --}}
<div class="flex items-center gap-3">
    @if ($who['avatar'])
        <img src="{{ $who['avatar'] }}" alt="" loading="lazy" class="{{ ($small ?? false) ? 'h-10 w-10' : 'h-12 w-12' }} flex-none rounded-full object-cover outline outline-2 outline-navy">
    @else
        <span class="{{ ($small ?? false) ? 'h-10 w-10 text-lg' : 'h-12 w-12 text-xl' }} flex flex-none items-center justify-center rounded-full bg-sky-tint font-display font-extrabold text-sky-night outline outline-2 outline-navy" aria-hidden="true">{{ $who['initial'] }}</span>
    @endif
    <div class="min-w-0 flex-1 leading-tight">
        <p class="truncate text-lg font-bold">
            @if ($who['url'])<a href="{{ $who['url'] }}" class="hover:text-red hover:underline">{{ $who['name'] }}</a>@else{{ $who['name'] }}@endif
            @if ($who['staff'])<span class="ms-1 rounded-full bg-navy px-2 py-0.5 align-middle text-xs font-bold text-white">সম্পাদক</span>@endif
        </p>
        <p class="text-sm text-ink2">{{ \App\Support\WritersRoom::ago($at) }}</p>
    </div>
</div>
