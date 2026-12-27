@props(['skip' => null])
{{-- D526: what American classrooms print now, linked by name from the pages visitors already find (the calendars, the GPA
     and raffle tools, the study pages). App\Support\KidsHub::SEASON decides; its India-only items stay on the kids pages. --}}
@php
    $seasonNow = collect((array) rescue(fn () => \App\Support\KidsHub::seasonal(now('America/New_York')), [], false))
        ->filter(fn ($it) => $it['for'] !== 'in' && $it['key'] !== $skip)->take(3);
@endphp
@if ($seasonNow->count() >= 2)
    <p {{ $attributes->merge(['class' => 'tl-season print:hidden']) }} data-season><b>In classrooms now:</b> @foreach ($seasonNow as $it)<a href="{{ $it['url'] }}">{{ $it['title'] }}{{ str_ends_with($it['key'], '-activities') ? ' activity sheets' : '' }}</a>@if (! $loop->last), @endif @endforeach</p>
@endif
