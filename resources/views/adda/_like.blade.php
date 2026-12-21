{{-- D453: "ভালো লাগল" under a post of the open room or a picked entry of পাঠকের কলম. A plain form (no script needed);
     a guest is sent to sign in and comes back. Needs $action, $count, $on, $own, $next; $dark on navy. --}}
@php
    $likeCls = 'inline-flex min-h-11 items-center gap-1.5 rounded-full px-3 text-[17px] font-bold '.(($dark ?? false) ? 'text-white' : 'text-navy');
    $likeN = $count > 0 ? ' · '.\App\Support\Bn::num((string) $count) : '';
@endphp
@if ($own ?? false)
    @if ($count > 0)<span class="{{ $likeCls }}"><span aria-hidden="true">♥</span> {{ \App\Support\Bn::num((string) $count) }} জনের ভালো লেগেছে</span>@endif
@elseif (auth()->check())
    <form method="POST" action="{{ $action }}" data-adda-like>@csrf
        <button class="{{ $likeCls }} {{ $on ? (($dark ?? false) ? 'border-2 border-white' : 'bg-sky-tint') : '' }}" aria-pressed="{{ $on ? 'true' : 'false' }}"><span aria-hidden="true">{{ $on ? '♥' : '♡' }}</span> ভালো লাগল{{ $likeN }}</button>
    </form>
@else
    <a href="{{ \App\Support\Url::to('/login') }}?next={{ rawurlencode($next) }}" rel="nofollow" class="{{ $likeCls }}"><span aria-hidden="true">♡</span> ভালো লাগল{{ $likeN }}</a>
@endif
