{{-- D277: the issue cover ($print: the printed cover, Latin ISSN digits and the price, D402), drawn from App\Support\IssueCover::data() ($c). One cover for the magazine, the issue page,
     the lists and the desk; $fill: fill the parent's height (the magazine page). Styles in public/css/issue-cover.css.
     D523 (owner: "Issue cover need to have the logo, as we get the trademark"): a cover carries the Hatpakha logo with
     its ™ (the site header's own picture and mark, App\Support\IssueCover::LOGO) at every size: with a transparent
     background (owner, 2026-12-27; its own colours always), and on the paper strip of the full-picture cover. Only when
     $c['logo'] says so: the covers of issues that were out before the trademark stay exactly as they were (owner). --}}
@once
    <link rel="stylesheet" href="{{ asset('css/issue-cover.css') }}?v=5">
@endonce
@php
    $tag = fn (array $l) => $l['serial'] ? '<span class="tag">ধারাবাহিক</span>' : '';
    $lead = $c['lines'][0] ?? null;
    $rest = array_slice($c['lines'], 1);
    $withLogo = (bool) ($c['logo'] ?? false);
    $logo = ! $withLogo ? '' : '<span class="logo"><img src="'.e(asset(\App\Support\IssueCover::LOGO)).'" alt="" width="367" height="90"><span class="tm">™</span></span>';
@endphp
<span class="hp-cv {{ $c['style'] }} k-{{ $c['kind'] }} {{ ($fill ?? false) ? 'fill' : '' }} {{ $withLogo ? 'has-logo' : '' }}" role="img" aria-label="হাতপাখা · {{ $c['title'] }}">
    @if ($c['style'] === 'fan')
        <span class="abs ear hide-sm"><span>{{ $c['ear'] }}</span><span>Online ISSN {{ ($print ?? false) ? \App\Support\IssueCover::ISSN : \App\Support\IssueCover::bn(\App\Support\IssueCover::ISSN) }}{{ filled($price ?? null) ? ' · মূল্য ₹'.\App\Support\IssueCover::bn((string) $price) : '' }}</span></span>
        <span class="abs mast">হাতপাখা</span>
        <span class="abs fanart">{!! \App\Support\IssueCover::fanSvg($c['art'], $c['kind']) !!}</span>
        <span class="abs ttl"><span class="main serif ell" style="display:block;font-size:{{ $c['hero'] }}cqw">{{ $c['main'] }}</span><span class="lbl" style="display:block">{{ $c['sub'] }}</span></span>
        @if ($lead)
            <span class="abs lines hide-sm">
                <span class="lead serif"><span class="ell">{!! $tag($lead) !!}{{ $lead['t'] }}</span>@if ($lead['w'] !== '')<span class="w">{{ $lead['w'] }}</span>@endif</span>
                @foreach ($rest as $l)
                    <span class="sec">{!! $tag($l) !!}<span class="t ell">{{ $l['t'] }}</span>@if ($l['w'] !== '')<span style="flex:none">· {{ $l['w'] }}</span>@endif</span>
                @endforeach
            </span>
        @endif
        @if ($withLogo)<span class="abs lfoot">{!! $logo !!}<span class="url hide-sm">hatpakha.com</span></span>
        @else<span class="abs foot hide-sm">hatpakha.com</span>@endif
    @else
        <span class="art {{ $c['art'] ? '' : 'none' }}">
            @if ($c['art'])<img src="{{ $c['art'] }}" alt="">@else<span class="fanbg">{!! \App\Support\IssueCover::fanSvg(null, $c['kind']) !!}</span>@endif
        </span>
        <span class="abs scrim"></span>
        <span class="abs ear hide-sm"><span>বর্ষ {{ $c['vol'] }}{{ $c['no'] ? ' · সংখ্যা '.$c['no'] : '' }}</span><span>Online ISSN {{ ($print ?? false) ? \App\Support\IssueCover::ISSN : \App\Support\IssueCover::bn(\App\Support\IssueCover::ISSN) }}{{ filled($price ?? null) ? ' · মূল্য ₹'.\App\Support\IssueCover::bn((string) $price) : '' }}</span></span>
        <span class="abs mast">হাতপাখা</span>
        <span class="stamp hide-sm"><span class="m">{{ $c['month'] }}</span><span class="y">{{ $c['year'] }}</span><span class="v">বর্ষ {{ $c['vol'] }}</span></span>
        <span class="flag"><span class="kind" style="display:block">{{ $c['label'] }}</span><span class="main serif ell" style="display:block;font-size:{{ $c['hero'] }}cqw">{{ $c['main'] }}</span></span>
        <span class="abs panel hide-sm">
            <span class="ls">
                <span class="lead-rule" style="display:block"></span>
                @if ($lead)
                    <span class="lead serif" style="display:block"><span class="clamp2">{!! $tag($lead) !!}{{ $lead['t'] }}</span>@if ($lead['w'] !== '')<span class="w">{{ $lead['w'] }}</span>@endif</span>
                    @foreach ($rest as $l)
                        <span class="sec">{!! $tag($l) !!}<span class="t ell">{{ $l['t'] }}</span>@if ($l['w'] !== '')<span class="w">{{ $l['w'] }}</span>@endif</span>
                    @endforeach
                @else
                    <span class="lead serif" style="display:block">{{ $c['monthYear'] }}</span>
                @endif
            </span>
            <span class="bar">{!! $logo !!}{!! \App\Support\IssueCover::barcodeSvg() !!}<small>Online ISSN {{ \App\Support\IssueCover::ISSN }}</small><span class="url">hatpakha.com</span></span>
        </span>
        @if ($withLogo)<span class="abs strip show-sm">{!! $logo !!}</span>@endif
    @endif
</span>
