{{-- The end of the three pages of App\Support\DotsAndDays: what goes well with the page, the second ad, the questions,
     the other two pages and the way to all printables. Needs $p, $slug. --}}
@php($C = \App\Support\DotsAndDays::class)
<h2 class="tl-h2" id="goes-with">Goes well with</h2>
<ul class="pk-links">
    @foreach ($p['with'] as [$to, $name, $what])
        <li><a href="{{ \App\Support\Url::to('/'.$to) }}"><b>{{ $name }}</b><span>{{ $what }}</span></a></li>
    @endforeach
</ul>

<x-tool.ad spot="tool_faq" />

<x-tool.faq :faq="$p['faq']" heading="Questions and answers" />

<h2 class="tl-h2" id="more">More to print</h2>
<ul class="tl-tiles">
    @foreach (array_diff($C::slugs(), [$slug]) as $s)
        <li><a href="{{ $C::url($s) }}" class="tl-tile"><span class="pk-pic dt-pic" aria-hidden="true">{!! $C::thumb($C::PAGES[$s]['thumb']) !!}</span><span><b>{{ $C::PAGES[$s]['title'] }}</b><span>{{ $C::PAGES[$s]['blurb'] }}</span></span></a></li>
    @endforeach
</ul>
<a href="{{ \App\Support\Printables::url() }}" class="tl-all">See all free printables →</a>
@include('printables.partials.about')
