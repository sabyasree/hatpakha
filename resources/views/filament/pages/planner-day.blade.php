<div style="display:grid;gap:.45rem">
    @forelse ($items as $it)
        <div style="display:grid;grid-template-columns:4.2rem minmax(0,1fr);gap:.5rem;align-items:start">
            <span style="font-weight:700;font-size:.85rem">{{ \App\Support\Bn::num(\Illuminate\Support\Carbon::parse($it['at'])->setTimezone(\App\Filament\Pages\Planner::TZ)->format('H:i')) }}</span>
            <button type="button" wire:click="replaceMountedAction('detail', { key: '{{ $it['key'] }}' })"
                    style="text-align:left;border-radius:.45rem;padding:.35rem .5rem;background:#DDF1FA;color:#13212C;border-left:4px solid #1A86C2">
                <span style="display:inline-block;font-size:.72rem;font-weight:700;padding:0 .35rem;border-radius:.3rem;background:#FFFBF4">{{ \App\Filament\Pages\Planner::tag($it) }}</span>
                <span style="display:block;font-weight:700">{{ $it['title'] }}</span>
                <span style="display:block;font-size:.8rem">{{ $it['writer'] }}@if ($it['section']) · {{ $it['section'] }}@endif</span>
            </button>
        </div>
    @empty
        <p>{{ __('এই দিনে কিছু নেই।') }}</p>
    @endforelse
</div>
