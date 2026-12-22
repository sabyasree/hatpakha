{{-- The small picture of one item of the children's section (App\Support\KidsHub::item, 'art'): a builder's own line
     drawing on a sheet of paper, one of the site's product drawings, a pack's shape, or a stored coloring picture.
     Decorative: the link beside it carries the name. The SVG markup is static (written in code by the builders'
     catalogues, never by a reader), which is why it may be printed as it is. Needs $art. --}}
<span class="kd-art" aria-hidden="true">
    @if (! empty($art['svg']))
        <span class="kd-paper">{!! $art['svg'] !!}</span>
    @elseif (! empty($art['shape']))
        <span class="kd-paper"><svg viewBox="-6 -6 112 112" fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round" stroke-linecap="round"><path d="{{ $art['shape'] }}"/></svg></span>
    @elseif (! empty($art['img']))
        <span class="kd-paper kd-paper-img"><img src="{{ $art['img'] }}" alt="" width="400" height="518" loading="lazy" decoding="async"></span>
    @elseif (! empty($art['pic']))
        <x-tool.picture :slug="$art['pic']" />
    @else
        <x-tool.picture :kind="$art['kind'] ?? 'paper'" />
    @endif
</span>
