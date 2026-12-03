{{-- D368: a cover on the home page: the WebP sizes when they exist, the size written out (no jump), loaded lazily.
     $path, $w, $h, $sizes, $class; $alt ('' when the words next to it already say what it is). --}}
<picture class="contents">{!! \App\Support\Images::source($path, $sizes) !!}<img src="{{ asset(ltrim($path, '/')) }}" alt="{{ $alt ?? '' }}" @if ($w) width="{{ $w }}" @endif @if ($h) height="{{ $h }}" @endif loading="lazy" decoding="async" class="{{ $class }}"></picture>
