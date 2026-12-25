{{-- D495: the winners of the week and the month that have just ended, as medals with names: the league's titles
     (GameTitles), written down by the rules alone. A winner who is looking gets the way to their own page.
     Needs $hall (GameTitles::hall), $me. --}}
@php
    use App\Support\ArcadeStage;
    use App\Support\Bn;
    use App\Support\GameTitles;
    $pastSets = array_filter([
        'week' => $hall['lastWeek'] ? ['গত সপ্তাহের সেরা তিন', $hall['lastWeek'][0]['label'], $hall['lastWeek']] : null,
        'month' => $hall['lastMonth'] ? [$hall['lastMonth'][0]['label'].'-এর সেরা তিন', 'গত মাসের খেতাব', $hall['lastMonth']] : null,
    ]);
@endphp
<section id="goto-sera" class="scroll-mt-24" data-stage-past>
    @foreach ($pastSets as $pastKind => [$pastTitle, $pastWhen, $pastRows])
        <h2 class="mt-8 font-display text-2xl font-extrabold leading-tight">{{ $pastTitle }} <span class="block text-base font-bold text-ink2">{{ $pastWhen }}</span></h2>
        <ol class="hp-stage-past">
            @foreach ($pastRows as $w)
                <li>
                    {!! GameTitles::svg($pastKind, $w['place'], 44) !!}
                    <b>{{ $w['name'] }}</b>
                    <span>{{ Bn::num(number_format($w['points'])) }}</span>
                    @if ($me && $w['user_id'] === $me->id && ($pastUrl = ArcadeStage::titleUrl($me->id, $pastKind, $w['period'])))
                        <a href="{{ $pastUrl }}">আপনার বিজয়ীর পাতা →</a>
                    @endif
                </li>
            @endforeach
        </ol>
    @endforeach
    @if (! $pastSets)
        <h2 class="mt-8 font-display text-2xl font-extrabold leading-tight">আগের বিজয়ীরা</h2>
        <p class="mt-2 rounded-2xl border-2 border-dashed border-navy bg-white p-4 text-lg">এখনও কোনো সপ্তাহ শেষ হয়নি। প্রথম নাম উঠবে সপ্তাহ শেষ হলেই।</p>
    @endif
    <p class="mt-3"><a href="#hall" class="inline-flex min-h-11 items-center font-bold text-sky-night underline" data-stage-hall-link>সব বিজয়ীর নাম: সম্মান-ফলক →</a></p>
</section>
