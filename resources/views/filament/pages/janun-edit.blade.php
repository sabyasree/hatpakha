{{-- D421: one জেনে রাখুন page in a plain form. Logo palette only. --}}
@php
    $L = \App\Filament\Pages\JanunEdit::LABELS;
    $status = ['planned' => __('পরিকল্পনায়'), 'drafted' => __('লেখা হয়েছে'), 'scheduled' => __('তারিখ ঠিক'), 'published' => __('প্রকাশিত'), 'held' => __('আটকে আছে')][$p->status] ?? $p->status;
@endphp
<x-filament-panels::page>
    <style>
        .hp-e-box { border: 1px solid rgba(127,127,127,.25); border-radius: 1rem; padding: 1rem 1.1rem; }
        .hp-e-label { display: block; font-weight: 700; margin-bottom: .3rem; }
        .hp-e-in { width: 100%; border-radius: .6rem; border: 1px solid rgba(127,127,127,.45); padding: .5rem .7rem; background: transparent; font-size: 1rem; line-height: 1.6; }
        .hp-e-item { border: 1px solid rgba(127,127,127,.25); border-radius: .8rem; padding: .8rem; margin-top: .6rem; }
        .hp-e-row { display: flex; gap: .5rem; align-items: flex-start; margin-top: .5rem; }
        .hp-e-tools { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .5rem; }
        .hp-e-btn { display: inline-flex; align-items: center; min-height: 2.5rem; padding: 0 .8rem; border-radius: 999px; font-weight: 700; border: 2px solid #13212C; background: #fff; color: #13212C; cursor: pointer; font-size: .9rem; }
        .hp-e-sm { min-height: 2.2rem; padding: 0 .6rem; font-size: .82rem; border-width: 1px; }
        .hp-e-red { background: #CB1B32; border-color: #CB1B32; color: #fff; }
        .hp-e-navy { background: #13212C; color: #fff; }
        .hp-e-group { margin-top: 1rem; }
        .hp-e-group > .hp-e-label { font-size: 1.05rem; }
        .hp-e-bar { position: sticky; bottom: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: .5rem; padding: .7rem 0; background: inherit; }
        .hp-e-note { font-size: .88rem; opacity: .85; }
        .hp-c-wrap { border: 2px dashed #CB1B32; }
        .hp-c-h { font-size: 1.2rem; font-weight: 800; }
        .hp-c-p { margin-top: .4rem; font-size: 1rem; line-height: 1.6; }
        .hp-c-wait { margin-top: .6rem; font-weight: 700; color: #CB1B32; }
        .hp-c-one { margin-top: 1.4rem; padding-top: 1rem; border-top: 1px solid rgba(127,127,127,.25); }
        .hp-c-name { font-size: 1.1rem; font-weight: 800; }
        .hp-c-grid { display: grid; gap: .8rem; margin-top: .6rem; grid-template-columns: repeat(auto-fit, minmax(17rem, 1fr)); }
        .hp-c-card { display: flex; flex-direction: column; gap: .45rem; border: 1px solid rgba(127,127,127,.35); border-radius: .9rem; padding: .9rem; }
        .hp-c-card .hp-e-btn { align-self: flex-start; margin-top: auto; }
        .hp-c-ai { border: 2px solid #13212C; }
        .hp-c-src { font-weight: 800; }
        .hp-c-link { text-decoration: underline; font-weight: 700; }
        .hp-c-text { white-space: pre-line; font-size: 1.15rem; line-height: 1.9; font-weight: 600; }
        .hp-c-mark { background: #FBEBD8; color: #CB1B32; text-decoration: underline; text-underline-offset: 3px; border-radius: .2rem; padding: 0 .1rem; }
        .hp-c-ok { font-size: .92rem; font-weight: 700; color: #1A86C2; }
        .hp-c-warn { font-size: .92rem; font-weight: 700; color: #CB1B32; }
        .hp-c-note { font-size: .9rem; opacity: .85; }
    </style>

    <div class="hp-e-box">
        <p><b>{{ $p->title }}</b> · {{ $status }}</p>
        @if ($reason)<p class="hp-e-note" style="margin-top:.3rem">{{ $reason }}</p>@endif
        <div class="hp-e-tools">
            <a class="hp-e-btn" href="{{ \App\Filament\Pages\JanunBoard::getUrl() }}">← {{ __('জেনে রাখুন') }}</a>
            <a class="hp-e-btn" href="{{ route('janun.preview', $p) }}/" target="_blank" rel="noopener">{{ __('পাতাটি যেমন দেখাবে') }}</a>
            @if ($p->status === 'published')<a class="hp-e-btn" href="{{ $p->url() }}" target="_blank" rel="noopener">{{ __('সাইটে দেখুন') }}</a>@endif
        </div>
    </div>

    @if (! $editable)
        <div class="hp-e-box"><p>{{ $p->status === 'planned' ? __('এই পাতাটি এখনও লেখা হয়নি। লেখা হয়ে যাচাইয়ের পরে এখানে বদলানো যাবে।') : __('এই পাতাটির যাচাই চলছে। যাচাই শেষ হলে এখানে বদলানো যাবে।') }}</p></div>
    @else
        @if ($waiting)
            @include('filament.pages.janun-edit.compare', ['waiting' => $waiting, 'compare' => $compare, 'rev' => $rev])
        @endif
        <form wire:submit="save" class="hp-e-box" wire:key="form-{{ $rev }}">
            <label class="hp-e-label" for="hp-e-title">{{ __('পাতার নাম (পাতার উপরে বড় করে)') }}</label>
            <input id="hp-e-title" class="hp-e-in" type="text" maxlength="200" wire:model="data.title">
            <label class="hp-e-label" for="hp-e-seo" style="margin-top:.8rem">{{ __('গুগলে দেখানো নাম (৬০ অক্ষরের মধ্যে)') }}</label>
            <input id="hp-e-seo" class="hp-e-in" type="text" maxlength="120" wire:model="data.seo_title">
            <p class="hp-e-note" style="margin-top:.3rem">{{ __('পাতার ঠিকানা বদলায় না।') }}</p>

            @foreach ((array) ($schema['properties'] ?? []) as $key => $s)
                @include('filament.pages.janun-edit.field', ['path' => 'body.'.$key, 'key' => $key, 's' => $s, 'value' => $data['body'][$key] ?? null, 'L' => $L, 'depth' => 0])
            @endforeach

            <div class="hp-e-bar">
                <button type="submit" class="hp-e-btn hp-e-navy">{{ __('রাখুন') }}</button>
                @if ($p->status === 'held')
                    <button type="button" class="hp-e-btn hp-e-red" wire:click="publish" wire:confirm="{{ __('বদলগুলো রেখে পাতাটি এখনই প্রকাশ করবেন?') }}">{{ __('রেখে প্রকাশ করুন') }}</button>
                @endif
            </div>
        </form>
    @endif
</x-filament-panels::page>
