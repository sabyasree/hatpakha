{{-- D421: one part of a জেনে রাখুন page, drawn from the page kind's shape. Needs $path, $key, $s, $value, $L, $depth. --}}
@php
    $type = $s['type'] ?? 'string';
    $label = __($L[$key] ?? $key);
    $id = 'hp-e-'.str_replace('.', '-', $path);
    $long = in_array($key, ['text', 'roman', 'english', 'intro', 'summary', 'a', 'description', 'meaning'], true) || $depth > 0;
@endphp
@if ($type === 'array')
    @php($item = (array) ($s['items'] ?? ['type' => 'string']))
    @php($list = array_values((array) $value))
    <div class="hp-e-group">
        <span class="hp-e-label">{{ $label }}@if ($list) <span class="hp-e-note">({{ \App\Support\Bn::num((string) count($list)) }})</span>@endif</span>
        @foreach ($list as $i => $v)
            @if (($item['type'] ?? 'string') === 'object')
                <div class="hp-e-item">
                    @foreach ((array) ($item['properties'] ?? []) as $k => $sub)
                        @include('filament.pages.janun-edit.field', ['path' => $path.'.'.$i.'.'.$k, 'key' => $k, 's' => $sub, 'value' => $v[$k] ?? null, 'L' => $L, 'depth' => $depth + 1])
                    @endforeach
                    <div class="hp-e-tools">
                        @if ($i > 0)<button type="button" class="hp-e-btn hp-e-sm" wire:click="moveItem('{{ $path }}', {{ $i }}, -1)">↑ {{ __('উপরে') }}</button>@endif
                        @if ($i < count($list) - 1)<button type="button" class="hp-e-btn hp-e-sm" wire:click="moveItem('{{ $path }}', {{ $i }}, 1)">↓ {{ __('নিচে') }}</button>@endif
                        <button type="button" class="hp-e-btn hp-e-sm" wire:click="removeItem('{{ $path }}', {{ $i }})" wire:confirm="{{ __('এই অংশটি মুছে দেবেন?') }}">{{ __('মুছুন') }}</button>
                    </div>
                </div>
            @else
                <div class="hp-e-row">
                    <textarea class="hp-e-in" rows="{{ max(2, min(12, (int) ceil(mb_strlen((string) $v) / 70) + substr_count((string) $v, "\n"))) }}" aria-label="{{ $label }} {{ $i + 1 }}" wire:model="data.{{ $path }}.{{ $i }}"></textarea>
                    <div style="display:flex;flex-direction:column;gap:.25rem">
                        @if ($i > 0)<button type="button" class="hp-e-btn hp-e-sm" wire:click="moveItem('{{ $path }}', {{ $i }}, -1)" aria-label="{{ __('উপরে') }}">↑</button>@endif
                        @if ($i < count($list) - 1)<button type="button" class="hp-e-btn hp-e-sm" wire:click="moveItem('{{ $path }}', {{ $i }}, 1)" aria-label="{{ __('নিচে') }}">↓</button>@endif
                        <button type="button" class="hp-e-btn hp-e-sm" wire:click="removeItem('{{ $path }}', {{ $i }})" aria-label="{{ __('মুছুন') }}">✕</button>
                    </div>
                </div>
            @endif
        @endforeach
        <div class="hp-e-tools"><button type="button" class="hp-e-btn hp-e-sm" wire:click="addItem('{{ $path }}')">+ {{ __('যোগ করুন') }}: {{ $label }}</button></div>
    </div>
@elseif ($type === 'object')
    <div class="hp-e-item">
        @foreach ((array) ($s['properties'] ?? []) as $k => $sub)
            @include('filament.pages.janun-edit.field', ['path' => $path.'.'.$k, 'key' => $k, 's' => $sub, 'value' => $value[$k] ?? null, 'L' => $L, 'depth' => $depth + 1])
        @endforeach
    </div>
@else
    <div style="margin-top:.7rem">
        <label class="hp-e-label" for="{{ $id }}">{{ $label }}</label>
        @if ($long || mb_strlen((string) $value) > 80)
            <textarea id="{{ $id }}" class="hp-e-in" rows="{{ max(2, min(16, (int) ceil(mb_strlen((string) $value) / 70) + substr_count((string) $value, "\n"))) }}" wire:model="data.{{ $path }}"></textarea>
        @else
            <input id="{{ $id }}" class="hp-e-in" type="text" wire:model="data.{{ $path }}">
        @endif
    </div>
@endif
