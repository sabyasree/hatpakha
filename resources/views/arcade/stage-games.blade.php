{{-- D495: "খেলা ধরে সেরা" on সেরাদের মঞ্চ: every game's own week, shelf by shelf. The older games' boards come from
     their own scores, so today's players are on them from the first day; a new game's board starts empty for everyone.
     Children's and two-player games have no board. Only signed-in players who did not hide their names are listed.
     Needs $stage (ArcadeStage::games), $me. --}}
@php
    use App\Support\Arcade;
    use App\Support\ArcadeScores;
    use App\Support\ArcadeStage;
    use App\Support\Bn;
@endphp
<section id="khela-dhore" class="scroll-mt-24" data-stage-games aria-labelledby="khela-dhore-h">
    <h2 id="khela-dhore-h" class="mt-4 font-display text-2xl font-extrabold leading-tight">প্রতিটি খেলার সেরা <span class="block text-base font-bold text-ink2">প্রতিটি খেলার নিজের তালিকা, রবিবার থেকে শনিবার</span></h2>
    @if ($stage)
        <div class="hp-arc-filters" role="group" aria-label="কোন তাকের খেলা" data-stage-tabs hidden>
            @foreach ($stage as $stageGroup => $stageItems)
                <button type="button" data-stage-tab="{{ $stageGroup }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" @if ($stageGroup === 'english') lang="en" @endif>{{ Arcade::GROUPS[$stageGroup][0] }}</button>
            @endforeach
        </div>
        @foreach ($stage as $stageGroup => $stageItems)
            @php
                $stageFull = array_values(array_filter($stageItems, fn ($i) => $i['board']['count'] > 0 || $i['board']['mine'] || $i['last']));
                $stageEmpty = array_values(array_filter($stageItems, fn ($i) => ! ($i['board']['count'] > 0 || $i['board']['mine'] || $i['last'])));
            @endphp
            <div class="mt-4" data-stage-panel="{{ $stageGroup }}">
                <h3 class="font-display text-xl font-extrabold" data-stage-panel-title @if ($stageGroup === 'english') lang="en" @endif>{{ Arcade::GROUPS[$stageGroup][0] }}</h3>
                @foreach ($stageFull as $stageItem)
                    @php
                        $sg = $stageItem['game'];
                        $sb = $stageItem['board'];
                        $sbShort = ['rows' => array_slice($sb['rows'], 0, ArcadeStage::SHOW)] + $sb;
                    @endphp
                    <div class="hp-stage-game" data-stage-game="{{ $sg['slug'] }}">
                        <a href="{{ $sg['url'] }}" class="hp-stage-game-h" @if ($sg['lang'] === 'en') lang="en" @endif>
                            @include('arcade.tile', ['g' => $sg])
                            <span><b>{{ Arcade::name($sg) }}</b><small>{{ $sb['count'] ? 'এ সপ্তাহে '.Bn::num((string) $sb['count']).' জনের নাম উঠেছে' : 'এ সপ্তাহে এখনও ফাঁকা' }} · খেলুন →</small></span>
                        </a>
                        @include('arcade.board-rows', ['board' => $sbShort, 'g' => $sg, 'lang' => 'bn'])
                        @if (count($sb['rows']) > ArcadeStage::SHOW)
                            <details class="hp-stage-more">
                                <summary>{{ Bn::num((string) (ArcadeStage::SHOW + 1)) }} থেকে {{ Bn::num((string) count($sb['rows'])) }} নম্বর দেখুন</summary>
                                @include('arcade.board-rows', ['board' => ['rows' => array_slice($sb['rows'], ArcadeStage::SHOW), 'mine' => null] + $sb, 'g' => $sg, 'lang' => 'bn'])
                            </details>
                        @endif
                        @if ($stageItem['last'])
                            <p class="hp-stage-last">গত সপ্তাহের সেরা: <b>{{ $stageItem['last']['name'] }}</b> · {{ ArcadeScores::say($sg, $stageItem['last']['score']) }}@if ($stageItem['last']['url']) · <a href="{{ $stageItem['last']['url'] }}">আপনার বিজয়ীর পাতা →</a>@endif</p>
                        @endif
                    </div>
                @endforeach
                @if ($stageEmpty)
                    <p class="mt-3 font-bold">{{ $stageFull ? 'এ সপ্তাহে এখনও ফাঁকা' : 'এ সপ্তাহে এই তাকের সব তালিকা ফাঁকা' }}: প্রথম নামটা আপনার হোক।</p>
                    <p class="mt-2 flex flex-wrap gap-2 text-[15px] font-bold">
                        @foreach ($stageEmpty as $stageItem)
                            <a href="{{ $stageItem['game']['url'] }}" class="flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 hover:bg-peach-light" @if ($stageItem['game']['lang'] === 'en') lang="en" @endif>{{ Arcade::name($stageItem['game']) }}</a>
                        @endforeach
                    </p>
                @endif
            </div>
        @endforeach
        <p class="mt-4 text-sm text-ink2">পুরোনো খেলার তালিকা সপ্তাহের পয়েন্ট ধরে, নতুন খেলার তালিকা সপ্তাহের ফল ধরে (কঠিন স্তর বেশি গোনা হয়)। ছোটদের আর দু'জনের খেলায় নামের তালিকা নেই। এই তালিকার জন্য কোনো ই-মেল যায় না।</p>
    @else
        <p class="mt-3 rounded-2xl border-2 border-navy bg-white p-4 text-lg">এখনও কোনো খেলার তালিকা নেই।</p>
    @endif
</section>
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
(function () {
    var root = document.querySelector('[data-stage-games]'), bar = root && root.querySelector('[data-stage-tabs]');
    if (!bar) return;
    var tabs = [].slice.call(bar.querySelectorAll('[data-stage-tab]')), panels = [].slice.call(root.querySelectorAll('[data-stage-panel]'));
    if (tabs.length < 2) return;
    var show = function (key) {
        panels.forEach(function (p) { p.hidden = p.dataset.stagePanel !== key; });
        tabs.forEach(function (t) { t.setAttribute('aria-pressed', String(t.dataset.stageTab === key)); });
    };
    bar.hidden = false;
    root.querySelectorAll('[data-stage-panel-title]').forEach(function (h) { h.classList.add('sr-only'); });
    bar.addEventListener('click', function (e) { var t = e.target.closest('[data-stage-tab]'); if (t) show(t.dataset.stageTab); });
    show(tabs[0].dataset.stageTab);
})();
</script>
