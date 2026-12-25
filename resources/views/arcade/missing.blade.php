{{-- D507: /khela/{a word that is no game, a planned game, a held one}/: the খেলাঘর's own "not found" (status 404, never
     indexed): one line, the way back to the games home, three games to play now. --}}
@php
    use App\Support\Url;
@endphp
<x-layouts.app :seo="$seo">
    @push('head')
        @vite('resources/css/arcade.css')
    @endpush
    <div class="hp-arc-page hp-arc-missing">
        <section class="hp-arc-sec hp-arc-missing-top">
            <p class="font-hand hp-arc-missing-k">৪০৪</p>
            <h1>এই খেলাটা এখন নেই</h1>
            <p>@if ($known && ! $known['ready'])“{{ $known['bn'] }}” এখনও তৈরি হচ্ছে, বা আপাতত তুলে রাখা হয়েছে।@elseif ($known)“{{ $known['bn'] }}” আছে, তবে অন্য ঠিকানায়: নিচে প্রথমেই পাবেন।@else ঠিকানাটা হয়তো ভুল লেখা হয়েছে, বা খেলাটা সরে গেছে।@endif খেলাঘরে আরও অনেক খেলা আছে।</p>
            <a class="hp-arc-btn hp-arc-missing-go" href="{{ Url::to('/khela/aaj') }}">খেলাঘরে ফিরুন</a>
        </section>
        @if ($three)
            <section class="hp-arc-sec" aria-labelledby="hp-arc-missing-h">
                <h2 id="hp-arc-missing-h">এগুলো খেলে দেখুন</h2>
                <div class="hp-arc-grid">
                    @foreach ($three as $o)
                        @include('arcade.card', ['g' => $o, 'lang' => 'bn', 'eager' => true])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
