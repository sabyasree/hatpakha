{{-- D337: the writer-entered books and pieces elsewhere, for a light check. Logo palette only; inline styles (the desk
     has no site utilities). Links open in a new tab, with the full address shown before anyone clicks. --}}
@php
    $n = fn ($v) => \App\Support\Bn::num((string) $v);
@endphp
<x-filament-panels::page>
    <style>
        .hp-x-box { border: 1px solid rgba(127,127,127,.25); border-radius: 1rem; padding: 1rem 1.1rem; }
        .hp-x-row { border: 1px solid rgba(127,127,127,.25); border-radius: 1rem; padding: .8rem 1rem; margin-top: .6rem; }
        .hp-x-btn { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0 .9rem; border-radius: 999px; font-weight: 700; border: 2px solid currentColor; cursor: pointer; margin: .4rem .4rem 0 0; }
        .hp-x-ok { background: #CB1B32; border-color: #CB1B32; color: #fff; }
        .hp-x-url { word-break: break-all; font-size: .9rem; opacity: .85; }
        .hp-x-cover { float: right; width: 4.5rem; margin-left: .8rem; border-radius: .25rem; }
    </style>
    <div class="hp-x-box">
        <p>{{ __('লেখকেরা নিজেদের ছাপা বই আর অন্য পত্রিকায় বেরোনো লেখার কথা জানিয়েছেন। দেখতে আসল কি না আর লিংক খোলে কি না, এটুকু দেখে "ঘরে দেখান" টিপুন। লেখকের পাতায় এগুলো "লেখকের দেওয়া তথ্য" বলে দেখায়।') }}</p>
        <div style="margin-top:.4rem">
            @foreach (['pending' => __('দেখা বাকি'), 'approved' => __('দেখানো হচ্ছে'), 'rejected' => __('দেখানো হচ্ছে না')] as $k => $label)
                <button type="button" wire:click="$set('only', '{{ $k }}')" class="hp-x-btn {{ $only === $k ? 'hp-x-ok' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    <h2 style="font-size:1.25rem;font-weight:800;margin-top:1rem">{{ __('বই') }} ({{ $n($books->count()) }})</h2>
    @forelse ($books as $b)
        <div class="hp-x-row" wire:key="b{{ $b->id }}">
            @if ($b->cover_path)<img src="{{ $b->cover_path }}" alt="" class="hp-x-cover">@endif
            <p><b>{{ $b->title }}</b> · {{ $b->author?->publicName() }}</p>
            <p>{{ collect([$b->kind, $b->publisher, $b->place, $b->year, $b->isbn ? 'ISBN '.$b->isbn : null])->filter()->implode(' · ') }}</p>
            @foreach ((array) $b->links as $l)
                <p class="hp-x-url">{{ $l['label'] }}: <a href="{{ $l['url'] }}" target="_blank" rel="noopener noreferrer nofollow" style="text-decoration:underline">{{ $l['url'] }}</a></p>
            @endforeach
            @include('filament.pages.partials.writer-extra-buttons', ['kind' => 'book', 'id' => $b->id, 'status' => $b->status, 'author' => $b->author])
        </div>
    @empty
        <p style="opacity:.75;margin-top:.4rem">{{ __('কিছু নেই।') }}</p>
    @endforelse

    <h2 style="font-size:1.25rem;font-weight:800;margin-top:1rem">{{ __('অন্যত্র প্রকাশিত') }} ({{ $n($elsewhere->count()) }})</h2>
    @forelse ($elsewhere as $e)
        <div class="hp-x-row" wire:key="e{{ $e->id }}">
            <p><b>“{{ $e->title }}”</b> · {{ $e->author?->publicName() }}</p>
            <p>{{ collect([$e->magazine, $e->place, $e->year])->filter()->implode(' · ') }}</p>
            @if ($e->link)<p class="hp-x-url"><a href="{{ $e->link }}" target="_blank" rel="noopener noreferrer nofollow" style="text-decoration:underline">{{ $e->link }}</a></p>@endif
            @include('filament.pages.partials.writer-extra-buttons', ['kind' => 'elsewhere', 'id' => $e->id, 'status' => $e->status, 'author' => $e->author])
        </div>
    @empty
        <p style="opacity:.75;margin-top:.4rem">{{ __('কিছু নেই।') }}</p>
    @endforelse
</x-filament-panels::page>
