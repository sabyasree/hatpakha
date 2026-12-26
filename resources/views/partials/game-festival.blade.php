{{-- D331: a festival's week, on the games' pages (partials.game-nav; the games home places it itself, D506) --}}
@php $hpFest = \App\Support\GameFestival::current(); @endphp
@if ($hpFest)
    {{-- D331: a festival's week --}}
    {{-- two lines are kept from the start on a wide screen: the line wraps only once the Bengali font has come, and pushed the page down --}}
    <p class="-mt-1 mb-4 rounded-2xl border-2 border-red bg-white px-4 py-2 font-bold text-red sm:flex sm:min-h-[68px] sm:items-center">{{ $hpFest['name'] }}-এর সপ্তাহ: {{ $hpFest['line'] }} · খেললেই {{ $hpFest['name'] }}-এর স্মারক</p>
@endif
