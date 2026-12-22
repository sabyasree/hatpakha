{{-- One field of a printable maker (App\Support\ChartMakers; resources/chart/{slug}.php): a line of text, a list (one
     item to a line), a choice, a select, a switch, a choice of border, or a row of ready lists. No field has a name
     that a form could post; the page script (chart-page.js) reads them by data-chart-field or, for radios, by the
     group's name "ch-{id}". A field with 'show' => 'layout=week' is shown only while that choice is made. --}}
@php
    $id = $f['id'] ?? null;
    $max = $f['max'] ?? 60;
@endphp
<div class="ch-w" @isset($f['show']) data-chart-show="{{ $f['show'] }}" @endisset>
    @switch($f['type'])
        @case('text')
            <x-tool.field :for="'ch-'.$id" :label="$f['label']" :optional="$f['optional'] ?? null" :hint="$f['hint'] ?? null">
                <input id="ch-{{ $id }}" data-chart-field="{{ $id }}" type="text" maxlength="{{ $max }}" autocomplete="off" @isset($f['placeholder']) placeholder="{{ $f['placeholder'] }}" @endisset @isset($f['hint']) aria-describedby="ch-{{ $id }}-hint" @endisset class="tl-input">
                @isset($f['suggest'])<x-tool.suggest :for="'ch-'.$id" :items="$f['suggest']" />@endisset
            </x-tool.field>
            @break
        @case('list')
            <x-tool.field :for="'ch-'.$id" :label="$f['label']" :optional="$f['optional'] ?? null" :hint="$f['hint'] ?? null">
                <textarea id="ch-{{ $id }}" data-chart-field="{{ $id }}" rows="{{ $f['rows'] ?? 5 }}" maxlength="{{ $f['max'] ?? 1200 }}" autocomplete="off" spellcheck="true" @isset($f['placeholder']) placeholder="{{ $f['placeholder'] }}" @endisset @isset($f['hint']) aria-describedby="ch-{{ $id }}-hint" @endisset class="tl-input"></textarea>
            </x-tool.field>
            @break
        @case('choice')
            <x-tool.segmented :name="'ch-'.$id" :label="$f['label']" :options="$f['options']" :value="$f['value']" :hint="$f['hint'] ?? null" />
            @break
        @case('select')
            <x-tool.field :for="'ch-'.$id" :label="$f['label']" :hint="$f['hint'] ?? null">
                <select id="ch-{{ $id }}" data-chart-field="{{ $id }}" class="tl-input" @isset($f['hint']) aria-describedby="ch-{{ $id }}-hint" @endisset>
                    @foreach ($f['options'] as $group => $list)
                        @if (is_array($list))
                            <optgroup label="{{ $group }}">
                                @foreach ($list as $v => $o)<option value="{{ is_int($v) ? $o : $v }}" @selected((is_int($v) ? $o : $v) === $f['value'])>{{ $o }}</option>@endforeach
                            </optgroup>
                        @else
                            <option value="{{ is_int($group) ? $list : $group }}" @selected((is_int($group) ? $list : $group) === $f['value'])>{{ $list }}</option>
                        @endif
                    @endforeach
                </select>
            </x-tool.field>
            @break
        @case('switch')
            <x-tool.switch :id="'ch-'.$id" :label="$f['label']" :hint="$f['hint'] ?? null" :checked="$f['value'] ?? false" :data-chart-field="$id" />
            @break
        @case('borders')
            <div class="tl-f">
                <span class="tl-label" id="ch-{{ $id }}-l">{{ $f['label'] }}</span>
                <div class="ch-borders" role="radiogroup" aria-labelledby="ch-{{ $id }}-l">
                    @foreach (['lines' => ['Lines', 'M2 2h36v26H2z M4.5 4.5h31v21h-31z'], 'stars' => ['Stars', 'M6 6h28v18H6z M4 3.4v1.2 M12 3.4v1.2 M20 3.4v1.2 M28 3.4v1.2 M36 3.4v1.2 M4 25.4v1.2 M12 25.4v1.2 M20 25.4v1.2 M28 25.4v1.2 M36 25.4v1.2 M3.4 10h1.2 M3.4 15h1.2 M3.4 20h1.2 M35.4 10h1.2 M35.4 15h1.2 M35.4 20h1.2'], 'dots' => ['Dots', 'M6 6h28v18H6z M3 3h.1 M8 3h.1 M13 3h.1 M18 3h.1 M23 3h.1 M28 3h.1 M33 3h.1 M37 3h.1 M3 27h.1 M8 27h.1 M13 27h.1 M18 27h.1 M23 27h.1 M28 27h.1 M33 27h.1 M37 27h.1 M3 9h.1 M3 15h.1 M3 21h.1 M37 9h.1 M37 15h.1 M37 21h.1'], 'ribbons' => ['Ribbons', 'M3 2h6l-3 5z M9 2h6l-3 5z M15 2h6l-3 5z M21 2h6l-3 5z M27 2h6l-3 5z M33 2h4l-2 5z M3 28h6l-3-5z M9 28h6l-3-5z M15 28h6l-3-5z M21 28h6l-3-5z M27 28h6l-3-5z M33 28h4l-2-5z M3 2v26 M37 2v26']] as $v => [$name, $d])
                        <label><input type="radio" name="ch-{{ $id }}" value="{{ $v }}" @checked($v === $f['value'])><svg viewBox="0 0 40 30" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $d }}"/></svg>{{ $name }}</label>
                    @endforeach
                </div>
            </div>
            @break
        @case('presets')
            <div class="tl-f">
                <span class="tl-label">{{ $f['label'] }} <span class="tl-opt">(then change it as you like)</span></span>
                <div class="ch-presets">
                    @foreach ($f['items'] as $name => $values)
                        <button type="button" data-chart-preset="{{ json_encode($values, JSON_UNESCAPED_UNICODE) }}">{{ $name }}</button>
                    @endforeach
                </div>
            </div>
            @break
    @endswitch
</div>
