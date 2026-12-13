{{-- D424 (owner: "I need to see the difference… if I feel one is correct, I can choose"): each mantra that did not pass,
     the AI's wording beside what well-known websites print, the differences marked; one tap makes it the page's mantra. --}}
@php
    $asked = ! empty($compare['asked']) && empty($compare['done']);
    $any = collect($waiting)->contains(fn ($w) => $w['versions'] || $w['same']);
@endphp
<div class="hp-e-box hp-c-wrap" data-compare>
    <h2 class="hp-c-h">{{ __('যাচাই না হওয়া মন্ত্র: মিলিয়ে দেখে বেছে নিন') }}</h2>
    <p class="hp-c-p">{{ __('প্রতিটি মন্ত্রের পাশে এআই-এর লেখা আর পরিচিত ওয়েবসাইটে যেভাবে ছাপা আছে। ওয়েবসাইটের লেখায় যে শব্দগুলো এআই-এর লেখা থেকে আলাদা, সেগুলো রং দিয়ে দাগানো। যেটি ঠিক মনে হয়, তার নিচে "এটাই ঠিক" টিপুন: সেটি পাতার মন্ত্র হয়ে যাবে। তারপর নিচে "রেখে প্রকাশ করুন"।') }}</p>
    @if ($asked)
        <p class="hp-c-wait">{{ __('ওয়েবসাইটে খোঁজা চলছে। ১০–২০ মিনিট পরে এই পাতাটি আবার খুলুন।') }}</p>
    @elseif (! $any)
        <p class="hp-c-p">{{ ! empty($compare['done']) ? __('খোঁজা হয়েছে, কিন্তু কোনো পরিচিত ওয়েবসাইটে এই মন্ত্রগুলোর লেখা পাওয়া যায়নি। চাইলে আবার খুঁজুন, বা এআই-এর লেখা পড়ে ঠিক মনে হলে বেছে নিন।') : __('ওয়েবসাইটের লেখা এখনও আনা হয়নি। নিচের বোতাম টিপলে কয়েক মিনিটে খুঁজে আনা হবে।') }}</p>
    @endif
    @if (! $asked)
        <div class="hp-e-tools"><button type="button" class="hp-e-btn hp-e-navy" wire:click="askCompare">{{ $any || ! empty($compare['done']) ? __('ওয়েবসাইটে আবার খুঁজুন') : __('ওয়েবসাইটের লেখা খুঁজে আনুন') }}</button></div>
    @endif

    @foreach ($waiting as $w)
        <div class="hp-c-one" wire:key="cmp-{{ $rev }}-{{ $w['i'] }}-{{ $w['j'] }}">
            <h3 class="hp-c-name">{{ $loop->iteration }}. {{ $w['m']['name'] ?? '' }}</h3>
            @if ($w['note'] !== '')<p class="hp-c-p">{{ __('এআই-এর মন্তব্য:') }} {{ $w['note'] }}</p>@endif
            <p class="hp-c-note">{{ __('কোনোটিই ঠিক না মনে হলে মন্ত্রটি বাদ দিন; না দিলে পাতা প্রকাশের সময় এআই-এর লেখাটিই দেখাবে।') }} <button type="button" class="hp-e-btn hp-e-sm" wire:click="dropMantra({{ $w['i'] }}, {{ $w['j'] }})" wire:confirm="{{ __('এই মন্ত্রটি পাতা থেকে বাদ যাবে। ঠিক?') }}">{{ __('এই মন্ত্রটি বাদ দিন') }}</button></p>
            <div class="hp-c-grid">
                <div class="hp-c-card hp-c-ai">
                    <p class="hp-c-src">{{ __('এআই-এর লেখা') }}</p>
                    @if ($w['same'])<p class="hp-c-ok">{{ __('এই লেখাই আছে:') }} {{ implode(', ', $w['same']) }}</p>@endif
                    <p class="hp-c-text" lang="sa">{{ $w['m']['text'] ?? '' }}</p>
                    <button type="button" class="hp-e-btn hp-e-red" wire:click="chooseMantra({{ $w['i'] }}, {{ $w['j'] }}, -1)" wire:confirm="{{ __('এআই-এর লেখাটিই পাতার মন্ত্র হবে। ঠিক?') }}">{{ __('এটাই ঠিক') }}</button>
                </div>
                @foreach ($w['versions'] as $k => $v)
                    @php $marks = \App\Filament\Pages\JanunEdit::diff((string) ($w['m']['text'] ?? ''), (string) $v['text']); $changed = collect($marks)->where(1, true)->count(); @endphp
                    <div class="hp-c-card">
                        <p class="hp-c-src">{{ $v['site'] }} · <a href="{{ $v['url'] }}" target="_blank" rel="noopener nofollow" class="hp-c-link">{{ __('ওয়েবসাইটে দেখুন') }} ↗</a></p>
                        <p class="{{ $v['carries'] ? 'hp-c-ok' : 'hp-c-warn' }}">{{ $v['carries'] ? __('আমাদের সার্ভার পাতাটি খুলে এই লেখা অক্ষরে অক্ষরে পেয়েছে।') : ($v['opened'] ? __('পাতাটি খোলা গেছে, কিন্তু এই লেখা সেখানে হুবহু পাওয়া যায়নি। লিংক খুলে নিজে মিলিয়ে নিন।') : __('পাতাটি আমাদের সার্ভার খুলতে পারেনি। লিংক খুলে নিজে মিলিয়ে নিন।')) }}</p>
                        <p class="hp-c-note">{{ $changed ? __(':n জায়গায় আলাদা (দাগানো)', ['n' => \App\Support\Bn::num((string) $changed)]) : __('শব্দে কোনো তফাত নেই, শুধু যতিচিহ্ন বা ফাঁকে') }}</p>
                        <p class="hp-c-text" lang="sa">@foreach ($marks as [$word, $diff]){!! $word === "\n" ? '<br>' : ($diff ? '<mark class="hp-c-mark">'.e($word).'</mark>' : e($word)) !!}@if ($word !== "\n") @endif @endforeach</p>
                        <button type="button" class="hp-e-btn hp-e-red" wire:click="chooseMantra({{ $w['i'] }}, {{ $w['j'] }}, {{ $k }})" wire:confirm="{{ __(':site-এর লেখাটি পাতার মন্ত্র হবে। ঠিক?', ['site' => $v['site']]) }}">{{ __('এটাই ঠিক') }}</button>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
