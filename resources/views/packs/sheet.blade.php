{{-- D527: the picture of one sheet of a pack. Needs $shots (App\Support\SheetPictures::for), $k, $p. --}}
@isset($shots[$k])
    <img src="{{ $shots[$k][0] }}" width="{{ $shots[$k][1] }}" height="{{ $shots[$k][2] }}" alt="{{ $p['name'] }} {{ \Illuminate\Support\Str::lower(rtrim($shots[$k][3], '?')) }}, free printable sheet" loading="lazy" decoding="async">
@endisset
