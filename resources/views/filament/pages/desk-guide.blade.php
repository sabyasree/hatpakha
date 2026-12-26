{{-- D512: ডেস্ক সহায়িকা. What a person can do by hand, by job; where it is; when to use it; whether it also runs by
     itself; and the reports. All text comes from App\Filament\Support\DeskHelp. Logo palette only. --}}
@php
    $g = $this->guide();
@endphp
<x-filament-panels::page>
    <style>
        .hp-g-intro { font-size: 1rem; line-height: 1.7; max-width: 60rem; }
        .hp-g-jump { display: flex; flex-wrap: wrap; gap: .5rem; }
        .hp-g-jump a { border: 2px solid #13212C; border-radius: 999px; padding: .35rem 1rem; font-weight: 700; min-height: 2.6rem; display: inline-flex; align-items: center; text-decoration: none; }
        .dark .hp-g-jump a { border-color: #2DAAE2; }
        .hp-g-about { opacity: .8; margin-bottom: .8rem; }
        .hp-g-list { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(21rem, 1fr)); }
        .hp-g-card { border: 1px solid rgba(127,127,127,.28); border-radius: .9rem; padding: .9rem 1rem; line-height: 1.6; }
        .hp-g-card h3 { font-size: 1.05rem; font-weight: 800; }
        .hp-g-card dl { margin-top: .45rem; display: grid; gap: .35rem; }
        .hp-g-card dt { font-size: .78rem; font-weight: 800; opacity: .7; }
        .hp-g-card dd { margin: 0; }
        .hp-g-where a { color: #1A86C2; text-decoration: underline; font-weight: 700; }
        .hp-g-auto { border-left: 4px solid #2DAAE2; padding: .3rem .6rem; background: rgba(45,170,226,.09); border-radius: 0 .4rem .4rem 0; }
        .hp-g-hand { opacity: .75; }
        .hp-g-tag { font-size: .72rem; font-weight: 700; padding: .05rem .45rem; border-radius: .35rem; background: #13212C; color: #fff; margin-left: .35rem; white-space: nowrap; }
        .hp-g-table { width: 100%; border-collapse: collapse; }
        .hp-g-table th { text-align: left; font-size: .8rem; opacity: .7; padding: .45rem .5rem; border-bottom: 2px solid rgba(127,127,127,.3); }
        .hp-g-table td { padding: .55rem .5rem; border-bottom: 1px solid rgba(127,127,127,.15); vertical-align: top; line-height: 1.55; }
        @media (max-width: 640px) { .hp-g-table thead { display: none; } .hp-g-table td { display: block; border: 0; padding: .15rem 0; } .hp-g-table tr { display: block; padding: .6rem 0; border-bottom: 1px solid rgba(127,127,127,.2); } }
    </style>

    <p class="hp-g-intro">{{ __('ডেস্কে হাতে যা করা যায়, কাজ ধরে সাজানো: কী, কোথায়, কখন লাগে, আর কাজটি নিজে থেকেও হয় কি না। নিচে ডেস্কের রিপোর্টগুলোর তালিকা। এই পাতা কিছু বদলায় না; প্রতিটি "কোথায়" সেই পাতাটি খোলে।') }}</p>

    <nav class="hp-g-jump" aria-label="{{ __('এই পাতায়') }}">
        @foreach ($g['jobs'] as $key => $job)
            <a href="#guide-{{ $key }}">{{ $job['title'] }}</a>
        @endforeach
        <a href="#guide-reports">{{ __('ডেস্কের রিপোর্ট') }}</a>
    </nav>

    @foreach ($g['jobs'] as $key => $job)
        <x-filament::section id="guide-{{ $key }}" data-guide-job="{{ $key }}">
            <x-slot name="heading">{{ $job['title'] }}</x-slot>
            <p class="hp-g-about">{{ $job['about'] }}</p>
            <div class="hp-g-list">
                @foreach ($job['rows'] as $row)
                    <article class="hp-g-card">
                        <h3>{{ $row['name'] }}@if ($row['admin'])<span class="hp-g-tag">{{ __('শুধু অ্যাডমিন') }}</span>@endif</h3>
                        <p>{{ $row['does'] }}</p>
                        <dl>
                            <div class="hp-g-where"><dt>{{ __('কোথায়') }}</dt>
                                <dd>@if ($row['where']['group']){{ $row['where']['group'] }} → @endif
                                    @if ($row['where']['url'])<a href="{{ $row['where']['url'] }}">{{ $row['where']['label'] }}</a>@else{{ $row['where']['label'] }}@endif</dd></div>
                            <div><dt>{{ __('কখন লাগে') }}</dt><dd>{{ $row['when'] }}</dd></div>
                            <div><dt>{{ __('নিজে থেকেও হয়?') }}</dt>
                                @if ($row['auto'])<dd class="hp-g-auto">{{ $row['auto'] }}</dd>@else<dd class="hp-g-hand">{{ __('না, শুধু আপনার হাতে।') }}</dd>@endif</div>
                        </dl>
                    </article>
                @endforeach
            </div>
        </x-filament::section>
    @endforeach

    <x-filament::section id="guide-reports" data-guide-reports>
        <x-slot name="heading">{{ __('ডেস্কের রিপোর্ট') }}</x-slot>
        <p class="hp-g-about">{{ __('ডেস্ক যে সংখ্যাগুলো দেখায়, আর প্রতিটি কোন প্রশ্নের উত্তর দেয়। সব সংখ্যা পাতা খোলার মুহূর্তের।') }}</p>
        <table class="hp-g-table">
            <thead><tr><th>{{ __('রিপোর্ট') }}</th><th>{{ __('কোন প্রশ্নের উত্তর') }}</th><th>{{ __('কোথায়') }}</th></tr></thead>
            <tbody>
                @foreach ($g['reports'] as $row)
                    <tr><td><b>{{ $row['name'] }}</b></td><td>{{ $row['answers'] }}</td>
                        <td class="hp-g-where">@if ($row['where']['group']){{ $row['where']['group'] }} → @endif
                            @if ($row['where']['url'])<a href="{{ $row['where']['url'] }}">{{ $row['where']['label'] }}</a>@else{{ $row['where']['label'] }}@endif</td></tr>
                @endforeach
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
