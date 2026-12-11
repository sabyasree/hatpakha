{{-- D414: the AI team's office. The 3D room is drawn by resources/js/office.js from the JSON below; the list under it
     holds the same facts as plain HTML. Logo palette only. --}}
@php
    $n = fn ($v) => \App\Support\Bn::num((string) $v);
    $usd = fn ($v) => '$'.\App\Support\Bn::num(number_format((float) $v, 2));
    $members = collect($office['members']);
    $t = $office['team'];
    // every word the room and its side panel show (resources/js/office.js); English comes from lang/en.json (D45)
    $words = [
            'justNow' => __('এইমাত্র'),
            'minAgo' => __(':n মিনিট আগে'),
            'hourAgo' => __(':n ঘণ্টা আগে'),
            'dayAgo' => __(':n দিন আগে'),
            'waitingN' => __(':nটি কাজ বাকি'),
            'clockStopped' => __('ঘড়ি থেমে আছে · শেষ কাজ :ago'),
            'stOff' => __('এআই বন্ধ'),
            'stPaused' => __('দল থামানো'),
            'stWorking' => __('দল কাজ করছে · এখন :n জন ব্যস্ত'),
            'needs' => __('আপনাকে দরকার'),
            'noNeed' => __('আপনাকে এখন দরকার নেই'),
            'monthJobs' => __('এই মাসে কাজ :n'),
            'nJobs' => __(':nটি কাজ'),
            'share' => __('দলের মোট খরচের :n%'),
            'batch' => __('অর্ধেক দামের রাতের কাজে অপেক্ষায়: :n'),
            'canvasLabel' => __('অফিসের ত্রিমাত্রিক ছবি। তীর চিহ্নে ঘোরান, + আর − চেপে বড়-ছোট করুন, 0 চাপলে পুরো ঘর। সব তথ্য নিচের তালিকায় আছে।'),
            'hint' => __('টেনে ঘুরে দেখুন (Shift চেপে টানলে ঘর সরে), চাকা ঘুরিয়ে বড়-ছোট করুন। কোনো টেবিলে টিপলে তার রিপোর্ট, প্রধান সম্পাদকে টিপলে পুরো দল।'),
            'aiOff' => __('এআই বন্ধ আছে। দল এখন কোনো কাজ করছে না।'),
            'teamPaused' => __('পুরো দল থামানো আছে।'),
            'slowly' => __('দল এগুলো ধীরে ধীরে শেষ করছে; আপনাকে কিছু করতে হবে না।'),
            'goTeam' => __('কাজ দিন, থামান বা চালু করুন: এআই দলের পাতা'),
            'avgNote' => __('(গত ৭ দিনের গড় ধরে হিসাব)'),
            'forecast' => __('মাস শেষে আনুমানিক'),
            'noWorkDot' => __('এখনও কোনো কাজ হয়নি।'),
            'noWork' => __('এখনও কোনো কাজ হয়নি'),
            'noCost' => __('এই সময়ে কোনো খরচ নেই।'),
            'noQueue' => __('কোনো কাজ জমে নেই।'),
            'noSchedule' => __('সূচি পাওয়া যায়নি।'),
            'rDone' => __('আপনার দেখার জন্য তৈরি'),
            'rAsking' => __('আপনার উত্তর চাই'),
            'rFailed' => __('কাজ হয়নি'),
            'rRunning' => __('কাজ চলছে'),
            'rQueued' => __('অপেক্ষায়'),
            'yourJobs' => __('আপনার দেওয়া কাজ'),
            'answer' => __('উত্তর দিন / দেখুন'),
            'byMember' => __('সদস্য অনুযায়ী'),
            'byKind' => __('কাজ অনুযায়ী'),
            'howView' => __('কীভাবে দেখবেন'),
            'recent' => __('সাম্প্রতিক কাজ'),
            'pending' => __('যে কাজ বাকি'),
            'nextJob' => __('পরের কাজ'),
            'onWhat' => __('কোন কাজে'),
            'lastJob' => __('শেষ কাজ'),
            'motionOn' => __('নড়াচড়া চালু'),
            'motionOff' => __('নড়াচড়া বন্ধ'),
            'wholeRoom' => __('পুরো ঘর'),
            'wholeTeam' => __('পুরো দল'),
            'thisMonth' => __('এই মাসে'),
            'month' => __('এই মাস'),
            'week' => __('৭ দিন'),
            'alert' => __('সতর্কতা'),
            'member' => __('সদস্য'),
            'times' => __('কতবার'),
            'cost' => __('খরচ'),
            'time' => __('সময়'),
            'isNew' => __('নতুন'),
            'close' => __('এই রিপোর্ট বন্ধ করুন'),
            'today' => __('আজ'),
            'now' => __('এখন'),
            'job' => __('কাজের ধরন'),
    ];
@endphp
<x-filament-panels::page>
    @vite(['resources/js/office.js'])
    <div data-hp-office data-team-url="{{ $teamUrl }}" data-latin="{{ \App\Support\Bn::$latin ? 1 : 0 }}" data-words="{{ json_encode($words, JSON_UNESCAPED_UNICODE) }}">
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
