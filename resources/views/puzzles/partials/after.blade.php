{{-- The puzzle pages' reading part, after the tool: send it on and the first ad (printables.partials.guide, with the
     steps), the page's own guide for parents and teachers, the activity packs the puzzle comes from, then the second ad,
     the questions and the other printables (printables.partials.faq). Needs $slug, $tool, $w, $steps, $faq, $h1. --}}
@include('printables.partials.guide')

<h2 class="tl-h2" id="guide">{{ $w['guideTitle'] }}</h2>
<div class="pk-ideas">
    @foreach ($w['guide'] as [$h, $text])
        <section><h3>{{ $h }}</h3><p>{{ $text }}</p></section>
    @endforeach
</div>

<h2 class="tl-h2" id="goes-with">Goes well with</h2>
<ul class="pk-links">
    @foreach (array_diff(\App\Support\PuzzlePages::SLUGS, [$slug]) as $other)
        <li><a href="{{ \App\Support\PuzzlePages::url($other) }}"><b>{{ \App\Support\Printables::LIST[$other]['name'] }}</b><span>{{ \App\Support\Printables::LIST[$other]['what'] }}</span></a></li>
    @endforeach
    <li><a href="{{ \App\Support\ActivityPacks::url() }}"><b>Activity packs for every season</b><span>{{ $w['packsLine'] }}</span></a></li>
</ul>

@include('printables.partials.faq')
