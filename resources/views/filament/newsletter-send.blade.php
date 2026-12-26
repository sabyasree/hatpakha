{{-- D512: the Send question of a letter. Drawn with App\Filament\Support\Safe, so it can never stop the dialog. --}}
@php($n = fn ($v) => \App\Support\Bn::num((string) $v))
<div style="display:grid;gap:.75rem;font-size:1rem;line-height:1.55">
    @if ($blocked)
        <p role="alert" style="margin:0;padding:.75rem 1rem;border-radius:.75rem;border:2px solid #CB1B32;color:#CB1B32;font-weight:700">{{ __('এই চিঠি এখন পাঠানো যাবে না।') }}<br><span style="font-weight:400;color:inherit">{{ $blocked }}</span></p>
    @endif
    <div style="padding:.75rem 1rem;border-radius:.75rem;border:2px solid #13212C">
        <div>{{ __('কারা পাবেন') }}: <strong style="font-size:1.15rem">{{ $audience }}</strong></div>
        <div>{{ __('কত জন') }}: <strong style="font-size:1.15rem">{{ $n($count) }}</strong> {{ __('জন') }}</div>
        @if ($printables)
            <div style="margin-top:.35rem;font-weight:700;color:#CB1B32">{{ __('এটি ছাপার পাতার তালিকা: অভিভাবক ও শিক্ষক, অনেকে আমেরিকায়। এঁরা পত্রিকার পাঠক নন।') }}</div>
        @else
            <div style="margin-top:.35rem">{{ __('এটি পত্রিকার তালিকা। ছাপার পাতার তালিকার কেউ এই চিঠি পাবেন না।') }}</div>
        @endif
    </div>
    <div style="padding:.75rem 1rem;border-radius:.75rem;border:1px solid rgba(19,33,44,.35)">
        <strong>{{ __('পরীক্ষার চিঠি') }}:</strong>
        @if (! $test)
            <span style="color:#CB1B32;font-weight:700">{{ __('এই চিঠির কোনো পরীক্ষার চিঠি পাঠানো হয়নি।') }}</span>
        @elseif ($test['same'])
            {{ __('এই সংস্করণটিই পাঠানো হয়েছিল') }}: {{ \App\Support\Bn::date($test['at']) }}, {{ $n($test['at']->copy()->timezone('Asia/Kolkata')->format('g:i A')) }} · <span class="no-bn-digits">{{ $test['to'] }}</span>
        @else
            <span style="color:#CB1B32;font-weight:700">{{ __('পরীক্ষার চিঠির পরে চিঠিটি বদলেছে; এই সংস্করণের পরীক্ষা হয়নি।') }}</span>
            {{ __('শেষ পরীক্ষা') }}: {{ \App\Support\Bn::date($test['at']) }} · <span class="no-bn-digits">{{ $test['to'] }}</span>
        @endif
    </div>
    <p style="margin:0">{{ __('ফর্মে যা লেখা ছিল তা সংরক্ষণ করা হয়েছে। নিচে যা দেখছেন, ঠিক সেটিই যাবে।') }}</p>
    <iframe sandbox="" title="{{ __('ই-মেল দেখুন') }}" style="width:100%;height:42vh;border:1px solid rgba(19,33,44,.35);border-radius:.75rem;background:#fff"
        srcdoc="{{ view('emails.newsletter', ['newsletter' => $letter, 'unsubscribeUrl' => '#'])->render() }}"></iframe>
    <p style="margin:0;opacity:.85">{{ $real ? __('প্রতি মিনিটে কয়েকটি করে যাবে; এই পাতায় অগ্রগতি দেখা যাবে।') : __('এই সার্ভারে আসল ই-মেল চালু নেই; "হ্যাঁ, পাঠান" টিপলেও কিছু যাবে না।') }}</p>
</div>
