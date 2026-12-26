{{-- D469: the printables list (parents and teachers) and the print/download counter. Admins only. --}}
@php
    $n = fn ($v) => \App\Support\Bn::num((string) $v);
    $langs = ['en' => __('ইংরেজি'), 'bn' => __('বাংলা'), 'hi' => __('হিন্দি')];
    $roles = ['parent' => __('অভিভাবক'), 'teacher' => __('শিক্ষক'), '' => __('বলেননি')];
    $sources = ['pack' => __('রং করার প্যাক চেয়ে'), 'card' => __('ছাপার পরের কার্ড থেকে'), 'gate' => __('ছাপার আগের বাক্স থেকে')];
    $status = \App\Support\Lang::t(\App\Models\PrintableSubscriber::STATUS);
@endphp
<x-filament-panels::page>
    <style>
        .hp-pl-cards { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); }
        .hp-pl-card { border: 1px solid rgba(127,127,127,.22); border-radius: .9rem; padding: .9rem 1rem; }
        .hp-pl-card b { display: block; font-size: 1.6rem; line-height: 1.2; }
        .hp-pl-line { display: flex; justify-content: space-between; gap: .75rem; padding: .15rem 0; }
        .hp-pl-muted { font-size: .875rem; opacity: .75; }
        .hp-pl-table { width: 100%; border-collapse: collapse; font-size: .92rem; }
        .hp-pl-table th, .hp-pl-table td { text-align: start; padding: .45rem .5rem; border-bottom: 1px solid rgba(127,127,127,.18); vertical-align: top; }
        .hp-pl-table td.num, .hp-pl-table th.num { text-align: end; white-space: nowrap; }
        .hp-pl-scroll { overflow-x: auto; }
        .hp-pl-acts { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .75rem; }
        .hp-pl-two { display: grid; gap: 1rem; }
        @media (min-width: 1024px) { .hp-pl-two { grid-template-columns: 1fr 1fr; } }
    </style>

    <x-filament::section :heading="__('তালিকায় কতজন')">
        <x-slot name="afterHeader">
            <x-filament::button size="sm" color="gray" wire:click="export" wire:loading.attr="disabled">{{ __('নিশ্চিত ঠিকানাগুলো CSV ফাইলে নামান') }}</x-filament::button>
        </x-slot>
        <div class="hp-pl-cards">
            <div class="hp-pl-card"><b>{{ $n($totals['confirmed']) }}</b>{{ __('নিশ্চিত করেছেন (চিঠি পাবেন)') }}</div>
            <div class="hp-pl-card"><b>{{ $n($totals['waiting']) }}</b>{{ __('লিংক খোলেননি এখনও') }}</div>
            <div class="hp-pl-card"><b>{{ $n($totals['unsubscribed']) }}</b>{{ __('বন্ধ করেছেন বা ই-মেল ফেরত এসেছে') }}</div>
        </div>
        <div class="hp-pl-cards" style="margin-top:.75rem">
            @foreach ([[__('ভাষা'), $totals['lang'], $langs], [__('কে'), $totals['role'], $roles], [__('কোথা থেকে'), $totals['source'], $sources]] as [$head, $rows, $names])
                <div class="hp-pl-card">
                    <span class="hp-pl-muted">{{ $head }}</span>
                    @forelse ($rows as $k => $v)
                        <div class="hp-pl-line"><span>{{ $names[(string) $k] ?? $k }}</span><strong>{{ $n($v) }}</strong></div>
                    @empty
                        <div class="hp-pl-muted">{{ __('এখনও কেউ নেই') }}</div>
                    @endforelse
                </div>
            @endforeach
        </div>
        <p class="hp-pl-muted" style="margin-top:.5rem">{{ __('ভাষা, কে আর কোথা থেকে: শুধু নিশ্চিত করা ঠিকানার হিসাব।') }}</p>
    </x-filament::section>

    <x-filament::section :heading="__('কী ছাপা ও নামানো হচ্ছে')">
        <p class="hp-pl-muted">{{ __('পাতা ধরে দিনের মোট সংখ্যা। কে ছাপলেন তা রাখা হয় না: কোনও IP, কুকি বা পরিচয় নয়।') }}</p>
        <div class="hp-pl-cards" style="margin:.75rem 0">
            <div class="hp-pl-card"><b>{{ $n($packs['ask7']) }} · {{ $n($packs['ask30']) }}</b>{{ __('প্যাক চাওয়া হয়েছে (৭ দিন · ৩০ দিন)') }}</div>
            <div class="hp-pl-card"><b>{{ $n($packs['open7']) }} · {{ $n($packs['open30']) }}</b>{{ __('প্যাক খোলা হয়েছে (৭ দিন · ৩০ দিন)') }}</div>
            <div class="hp-pl-card"><b>{{ $n($packs['join7']) }} · {{ $n($packs['join30']) }}</b>{{ __('কার্ড থেকে ই-মেল দেওয়া (৭ দিন · ৩০ দিন)') }}</div>
        </div>
        {{-- D480: the box shown before a print or download. D511: the address is needed now; the third number is the old "No thanks", which no longer grows --}}
        <p style="font-weight:700;margin:.5rem 0 .4rem">{{ __('ছাপার আগের ই-মেল বাক্স') }}</p>
        <div class="hp-pl-cards" style="margin:0 0 .75rem">
            <div class="hp-pl-card"><b>{{ $n($packs['gate7']) }} · {{ $n($packs['gate30']) }}</b>{{ __('বাক্স দেখানো হয়েছে (৭ দিন · ৩০ দিন)') }}</div>
            <div class="hp-pl-card"><b>{{ $n($packs['gateJoin7']) }} · {{ $n($packs['gateJoin30']) }}</b>{{ __('বাক্সে ই-মেল দেওয়া (৭ দিন · ৩০ দিন)') }}</div>
            <div class="hp-pl-card"><b>{{ $n($packs['gateSkip30']) }} · {{ $n($packs['gateSkipEver']) }}</b>{{ __('ই-মেল না দিয়ে ছাপা: পুরোনো নিয়মে, এখন ই-মেল লাগে (৩০ দিন · মোট)') }}</div>
        </div>
        {{-- D471: the packs by family (the counter files a pack under its page's address) --}}
        <div class="hp-pl-scroll" style="margin-bottom:.75rem">
            <table class="hp-pl-table">
                <caption style="text-align:start;font-weight:700;padding-bottom:.4rem">{{ __('প্যাক, ধরন অনুযায়ী (গত ৩০ দিন)') }}</caption>
                <thead><tr><th>{{ __('ধরন') }}</th><th class="num">{{ __('চাওয়া হয়েছে') }}</th><th class="num">{{ __('খোলা হয়েছে') }}</th></tr></thead>
                <tbody>
                    @foreach ($families as $key => $f)
                        <tr><td>{{ __(['coloring' => 'রং করার পাতা', 'tracing' => 'লেখা বোলানোর পাতা', 'worksheets' => 'অঙ্কের পাতা ও শিক্ষকের ফর্ম', 'puzzles' => 'ধাঁধা ও বিন্দু জোড়া'][$key]) }}</td><td class="num">{{ $n($f['asked']) }}</td><td class="num">{{ $n($f['opened']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="hp-pl-two">
            @foreach ([[__('গত ৭ দিন'), $top7], [__('গত ৩০ দিন'), $top30]] as [$head, $rows])
                <div class="hp-pl-scroll">
                    <table class="hp-pl-table">
                        <caption style="text-align:start;font-weight:700;padding-bottom:.4rem">{{ $head }}: {{ __('সবচেয়ে বেশি ছাপা ও নামানো ২০টি পাতা') }}</caption>
                        <thead><tr><th>{{ __('পাতা') }}</th><th class="num">{{ __('ছাপা') }}</th><th class="num">{{ __('নামানো') }}</th><th class="num">{{ __('মোট') }}</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $r)
                                <tr><td><a href="{{ url($r['path']) }}" target="_blank" rel="noopener">{{ $r['path'] }}</a></td><td class="num">{{ $n($r['print']) }}</td><td class="num">{{ $n($r['download']) }}</td><td class="num">{{ $n($r['total']) }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="hp-pl-muted">{{ __('এখনও কিছু গোনা হয়নি।') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    </x-filament::section>
    <x-filament::section :heading="__('সবশেষ ৫০ জন')">
        <div class="hp-pl-scroll">
            <table class="hp-pl-table">
                <thead><tr><th>{{ __('ই-মেল') }}</th><th>{{ __('ভাষা') }}</th><th>{{ __('কে') }}</th><th>{{ __('কোন পাতা থেকে') }}</th><th>{{ __('অবস্থা') }}</th><th>{{ __('নিশ্চিত করেছেন') }}</th><th class="num">{{ __('প্যাক খুলেছেন') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse ($latest as $s)
                        <tr wire:key="pl-{{ $s->id }}">
                            <td>{{ $s->email }}</td>
                            <td>{{ $langs[$s->lang] ?? $s->lang }}</td>
                            <td>{{ $roles[(string) $s->role] ?? $s->role }}</td>
                            <td>@if ($s->source_path)<a href="{{ url($s->source_path) }}" target="_blank" rel="noopener">{{ $s->source_path }}</a>@endif</td>
                            <td>{{ $status[$s->status] ?? $s->status }}</td>
                            <td>{{ $s->consented_at ? \App\Support\Bn::date($s->consented_at) : '' }}</td>
                            <td class="num">{{ $n($s->packs_opened) }}</td>
                            <td>@if ($s->active())<x-filament::button size="xs" color="danger" outlined wire:click="remove({{ $s->id }})" wire:confirm="{{ __('এই ঠিকানায় আর ই-মেল যাবে না, যতক্ষণ না মানুষটি নিজে আবার ই-মেল দিয়ে লিংক খোলেন। সরাবেন?') }}">{{ __('সরান') }}</x-filament::button>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="hp-pl-muted">{{ __('এখনও কেউ ই-মেল দেননি।') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section :heading="__('কীভাবে')" collapsible>
        <p class="hp-pl-muted">{{ __('এই তালিকা পত্রিকার গ্রাহক তালিকা থেকে আলাদা। চিঠি পাঠাতে: পাঠকের চিঠি → নতুন চিঠি, "কাকে পাঠাবেন"-এ "ছাপার পাতার তালিকা" বেছে নিন; আপনি "পাঠান" না টিপলে কিছুই যায় না।') }}</p>
        @unless ($postal)<p class="hp-pl-muted" style="margin-top:.4rem">{{ __('পত্রিকার ডাক-ঠিকানা এখনও সার্ভারে দেওয়া নেই, তাই এই তালিকায় চিঠি পাঠানো বন্ধ থাকবে (আমেরিকার আইনে প্রচারের চিঠিতে ডাক-ঠিকানা লাগে)। ঠিকানাটি Claude-কে দিন।') }} {{ \App\Filament\Support\Tech::fold('ENV_FILE: MAIL_POSTAL_ADDRESS="…" ('.__('ফাঁক থাকলে মানটি ডবল কোটের মধ্যে').')') }}</p>@endunless
    </x-filament::section>
</x-filament-panels::page>
