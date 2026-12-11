@php($P = \App\Filament\Pages\Planner::class)
@if (! $item)
    <p>{{ __('লেখাটি আর এই সূচিতে নেই। পাতাটি আবার খুলুন।') }}</p>
@else
    <dl style="display:grid;grid-template-columns:auto minmax(0,1fr);gap:.5rem 1rem;margin:0">
        <dt style="opacity:.75">{{ __('লেখক') }}</dt><dd style="margin:0;font-weight:700">{{ $item['writer'] ?: '—' }}</dd>
        <dt style="opacity:.75">{{ __('বিভাগ') }}</dt><dd style="margin:0">{{ $item['section'] ?: '—' }}</dd>
        <dt style="opacity:.75">{{ __('অবস্থা') }}</dt><dd style="margin:0"><span style="display:inline-block;padding:0 .45rem;border-radius:.3rem;font-weight:700;font-size:.85rem;background:#DDF1FA;color:#13212C">{{ $P::tag($item) }}</span></dd>
        <dt style="opacity:.75">{{ __('সময়') }}</dt><dd style="margin:0;font-weight:700">{{ $P::when(\Illuminate\Support\Carbon::parse($item['at'])) }}</dd>
    </dl>
    @if ($item['kind'] === 'confirm')
        <p style="margin-top:.9rem;font-size:.9rem;opacity:.85">{{ __('লেখক শব্দ বদলে সম্মতি দিলে এই সময়ে প্রকাশ হবে।') }}</p>
    @elseif ($item['type'] === 'desk' || $item['kind'] === 'desk')
        <p style="margin-top:.9rem;font-size:.9rem;opacity:.85">{{ __('ডেস্কের কাজ নিজে থেকে বসে; এখান থেকে সরানো যায় না।') }}</p>
    @endif
    <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:1.1rem">
        @if ($item['open'])
            <x-filament::button tag="a" :href="$item['open']" target="_blank" rel="noopener" color="gray" icon="heroicon-o-arrow-top-right-on-square">{{ __('খুলুন') }}</x-filament::button>
        @endif
        @if ($item['edit'])
            <x-filament::button tag="a" :href="$item['edit']" color="gray" icon="heroicon-o-pencil-square">{{ __('সম্পাদনা') }}</x-filament::button>
        @endif
        @if ($item['movable'] && $item['type'] === 'post')
            <x-filament::button icon="heroicon-o-clock" wire:click="replaceMountedAction('reschedule', { id: {{ $item['id'] }} })">{{ __('সময় বদলান') }}</x-filament::button>
        @endif
    </div>
@endif
