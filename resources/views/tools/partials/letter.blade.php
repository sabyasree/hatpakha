{{-- D432/D433: a purpose's sample letter (App\Support\Dorkhasto: its layout filled with the sample values, the same text as
     Dorkhasto::sample()), drawn as the tool draws it (resources/js/tools/application-page.js sheet(), the classes in
     resources/css/tools/application.css), at a reading size. The reader's own details ("ক খ গ", the class, the school)
     are marked as examples on a line (.dk-eg): what goes there is theirs. $slug, $style, $today --}}
@php
    $D = \App\Support\Dorkhasto::class;
    $values = $D::sampleValues($slug, $style, $today);
    $fields = $D::fields($slug, $style);
    $own = array_keys(array_filter($fields, fn ($f) => in_array($f['type'], ['text', 'long'], true) && ! $f['prefill']));
    // one line as segments [t, k] (k: the field it came from), as Dorkhasto::fillLine() fills it
    $segs = function (string $line) use ($values): array {
        $line = preg_replace_callback('/\(\((.*?)\)\)/u', function ($m) use ($values) {
            preg_match_all('/\{(\w+)\}/', $m[1], $keys);
            foreach ($keys[1] as $k) {
                if (($values[$k] ?? '') === '') {
                    return '';
                }
            }

            return $m[1];
        }, $line);
        $out = [];
        foreach (preg_split('/(\{\w+\})/u', $line, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
            $out[] = preg_match('/^\{(\w+)\}$/', $part, $m) ? ['t' => (string) ($values[$m[1]] ?? ''), 'k' => $m[1]] : ['t' => $part, 'k' => null];
        }
        if ($out) {
            $out[0]['t'] = ltrim($out[0]['t']);
            $out[count($out) - 1]['t'] = rtrim($out[count($out) - 1]['t']);
        }

        return array_values(array_filter($out, fn ($s) => $s['t'] !== ''));
    };
    $blocks = [];
    foreach ($D::layout($slug, $style) as $b) {
        if (isset($b['need']) && ($values[$b['need']] ?? '') === '') {
            continue;
        }
        foreach (['lines', 'left', 'right'] as $k) {
            if (isset($b[$k])) {
                $b[$k] = array_values(array_filter(array_map($segs, $b[$k])));
            }
        }
        $blocks[] = $b;
    }
    $types = array_column($blocks, 't');
    $lastP = array_search('p', array_reverse($types, true), true);
    $close = null;
    foreach ($blocks as $i => $b) {
        if ($close === null && $i > $lastP && in_array($b['t'], ['split', 'right'], true)) {
            $close = $i;
        }
    }
@endphp
<div class="dk-sheet dk-read" lang="bn">
    @foreach ($blocks as $i => $b)
        <div @class(['dk-b', 'dk-'.$b['t'], 'dk-strong' => $b['strong'] ?? false, 'dk-close' => $i === $close])>
            @foreach ($b['t'] === 'split' || $b['t'] === 'box' ? [$b['left'], $b['right']] : [$b['lines']] as $lines)
                @if ($b['t'] === 'split' || $b['t'] === 'box')<div>@endif
                @foreach ($lines as $line)
                    @php($subject = $b['t'] === 'subject' && $line[0]['k'] === null && str_starts_with($line[0]['t'], 'বিষয়:'))
                    @if ($subject)
                        @php($line[0]['t'] = ltrim(mb_substr($line[0]['t'], mb_strlen('বিষয়:'))))
                        <p>বিষয়: <span class="dk-u">@foreach ($line as $s)@if (in_array($s['k'], $own, true))<span class="dk-eg">{{ $s['t'] }}</span>@else{{ $s['t'] }}@endif{{-- --}}@endforeach</span></p>
                    @else
                        <p>@foreach ($line as $s)@if (in_array($s['k'], $own, true))<span class="dk-eg">{{ $s['t'] }}</span>@else{{ $s['t'] }}@endif{{-- --}}@endforeach</p>
                    @endif
                @endforeach
                @if ($b['t'] === 'split' || $b['t'] === 'box')</div>@endif
            @endforeach
        </div>
    @endforeach
</div>
