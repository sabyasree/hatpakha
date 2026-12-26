@php($drag = $it['movable'] && empty($noDrag))
<button type="button" class="hp-pl-item k-{{ $it['kind'] }}" title="{{ $it['title'] }}" wire:key="i-{{ $it['key'] }}-{{ empty($noDrag) ? 'g' : 'a' }}"
        aria-label="{{ $it['title'] }}, {{ $it['writer'] }}, {{ \App\Filament\Pages\Planner::tag($it) }}, {{ \App\Filament\Pages\Planner::when(\Illuminate\Support\Carbon::parse($it['at'])) }}"
        @if ($drag) draggable="true" x-on:dragstart="start($event, 'post', {{ $it['id'] }}, '{{ \Illuminate\Support\Carbon::parse($it['at'])->setTimezone(\App\Filament\Pages\Planner::TZ)->format('H:i') }}')" x-on:dragend="end()" @endif
        wire:click="mountAction('detail', { key: '{{ $it['key'] }}' })">
    <span class="hp-pl-tag">{{ \App\Filament\Pages\Planner::tag($it) }}</span>
    <span class="t">{{ $it['title'] }}</span>
    <span class="w">{{ $it['writer'] }}@if ($it['section']) · {{ $it['section'] }}@endif</span>
</button>
