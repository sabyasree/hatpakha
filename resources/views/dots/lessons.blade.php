{{-- The drawing lessons (App\Support\DrawingLessons, D525): each picture in six small drawings, the new lines in red, and the
     finished picture as a file that image search can read. "Print this lesson" ticks that one sheet in the tool above. Needs $p, $slug. --}}
@php($L = \App\Support\DrawingLessons::class)
<h2 class="tl-h2" id="lessons">{{ $p['lessons']['title'] }}</h2>
<p class="dy-p">{{ $p['lessons']['lead'] }}</p>
@foreach ($L::all() as $id => $lesson)
    @php($pic = $L::picture($slug, $id))
    <section class="dl" id="draw-{{ $id }}">
        <div class="dl-top">
            <div>
                <h3>{{ $lesson['h'] }}</h3>
                <p>{{ $lesson['text'] }}</p>
                <p><b>Colours.</b> {{ $lesson['colour'] }}</p>
                <button type="button" class="tl-textbtn" data-dt-only="draw-{{ $id }}">Print this lesson<span class="tl-sr">: {{ $lesson['title'] }}</span></button>
            </div>
            @if ($pic)
                <figure><img src="{{ $pic[0] }}" width="{{ $pic[1] }}" height="{{ $pic[2] }}" alt="{{ $lesson['title'] }}: easy Republic Day drawing to copy and colour" loading="lazy" decoding="async"></figure>
            @endif
        </div>
        <ol class="dl-steps">
            @foreach ($lesson['steps'] as $i => [$say])
                <li><span class="dl-pic">{!! $L::svg($lesson, $i + 1) !!}</span><span><b>{{ $i + 1 }}</b> {{ $say }}</span></li>
            @endforeach
        </ol>
    </section>
@endforeach
