{{-- D414: the AI team's office. The 3D room is drawn by resources/js/office.js from the JSON below; the list under it
     holds the same facts as plain HTML. Logo palette only. --}}
@php
    $n = fn ($v) => \App\Support\Bn::num((string) $v);
    $usd = fn ($v) => '$'.\App\Support\Bn::num(number_format((float) $v, 2));
    $members = collect($office['members']);
    $t = $office['team'];
@endphp
<x-filament-panels::page>
    @vite(['resources/js/office.js'])
    <div data-hp-office data-team-url="{{ $teamUrl }}">
        <div wire:ignore data-office-stage></div>
        <p class="hp-o-nowebmsg">{{ __('এই ব্রাউজারে ত্রিমাত্রিক ঘরটি আঁকা গেল না। নিচের তালিকায় সব তথ্য আছে।') }}</p>

        {{-- no ".visible": this block sits under the room, and the room must stay fresh while the list is off screen --}}
        <div wire:poll.30s>
            <div data-office-json="{{ json_encode($office, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}" hidden></div>
            <section class="hp-o-listing" aria-labelledby="hp-o-list-h">
                <h2 id="hp-o-list-h">{{ __('তালিকা হিসেবে') }}</h2>
                <p class="hp-o-sum">
                    @if (! $t['enabled']) {{ __('এআই বন্ধ আছে।') }}
                    @elseif ($t['paused']) {{ __('পুরো দল থামানো আছে।') }}
                    @else {{ __('এখন কাজ করছে') }}: {{ $n($t['working']) }} ·
                    @endif
                    {{ __('আপনাকে দরকার') }}: {{ $n($t['needs']) }} ·
                    {{ __('আজ') }} {{ $usd($t['today']) }} · {{ __('৭ দিন') }} {{ $usd($t['week']) }} · {{ __('এই মাসে') }} {{ $usd($t['month']) }} ·
                    {{ __('মাস শেষে আনুমানিক') }} {{ $usd($t['forecast']) }}
                </p>
                @foreach ($office['rooms'] as $room)
                    <table class="hp-o-rows">
                        <caption>{{ $room['name'] }}</caption>
                        <thead><tr><th scope="col">{{ __('সদস্য') }}</th><th scope="col">{{ __('অবস্থা') }}</th><th scope="col">{{ __('শেষ কাজ') }}</th><th scope="col" class="n">{{ __('বাকি') }}</th><th scope="col" class="n">{{ __('আজ') }}</th><th scope="col" class="n">{{ __('এই মাসে') }}</th></tr></thead>
                        <tbody>
                            @foreach ($members->where('room', $room['key']) as $m)
                                <tr>
                                    <th scope="row">{{ $m['name'] }}</th>
                                    <td><span aria-hidden="true">{{ $m['mark'] }}</span> {{ $m['word'] }}</td>
                                    <td>@if ($j = $m['jobs'][0] ?? null){{ $j['what'] }}@if ($j['title']) · {{ $j['title'] }}@endif · {{ \Illuminate\Support\Carbon::parse($j['at'])->locale('bn')->diffForHumans() }}@else{{ __('এখনও কোনো কাজ হয়নি') }}@endif</td>
                                    <td class="n">{{ $n($m['waiting']) }}</td>
                                    <td class="n">{{ $usd($m['cost']['today']['usd']) }}</td>
                                    <td class="n">{{ $usd($m['cost']['month']['usd']) }} <small>({{ $n($m['cost']['month']['jobs']) }})</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
                <p><a class="hp-o-go" href="{{ $teamUrl }}">{{ __('কাজ দিন, থামান বা চালু করুন: এআই দলের পাতা') }} →</a></p>
            </section>
        </div>
    </div>
</x-filament-panels::page>
