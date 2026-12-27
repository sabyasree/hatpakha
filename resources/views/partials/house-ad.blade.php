{{-- D523 (owner: "I want one page of issues - which will have properly advertise what is there in hatpakha"): the house
     page of every issue: what Hatpakha has beyond this issue. One source for what it says (App\Support\HouseAd: the six
     doors of App\Support\Doors by their menu names, numbers counted now), drawn four ways by $houseAs:
       'page'  the issue's own page on the site (a magazine page on the stand: red head, the numbers, six doors, a way in)
       'mag'   a page of the page-turning magazine (the look: .mag-house in magazine.blade.php)
       'print' one A5 page of the printed issue, black only, addresses written out, a QR code (the look: .hs-* in issue-magazine.blade.php)
       'plain' the older print page (D68)
     Logo palette only; white text only on red; no invented numbers, quotes or praise. --}}
@php
    $ha = \App\Support\HouseAd::data();
    $houseAs = $houseAs ?? 'page';
    $haTop = ['read' => 'border-red', 'write' => 'border-navy', 'play' => 'border-sky', 'learn' => 'border-peach-deep', 'make' => 'border-navy', 'kids' => 'border-red'];
@endphp
@if ($houseAs === 'page')
    <section class="mx-auto max-w-[1100px] px-5 pb-14" aria-labelledby="house-h" data-house="page">
        <div class="overflow-hidden rounded-3xl border-2 border-navy bg-paper shadow-[6px_6px_0_#13212C]">
            <div class="relative overflow-hidden bg-red px-5 pb-6 pt-5 text-white sm:px-8 sm:pb-8 sm:pt-7">
                {{-- the fan never sits under the words: beside the short last line on a phone, in the free corner on a computer --}}
                <x-fan class="pointer-events-none absolute -bottom-1 -right-8 w-32 -rotate-[10deg] sm:-right-6 sm:-top-3 sm:bottom-auto sm:w-64 sm:rotate-[14deg]" :colors="['#FFFBF4', '#F08D90']" hub="#13212C" />
                <p class="relative font-hand text-2xl leading-none sm:text-3xl">{{ $ha['kicker'] }}</p>
                <h2 id="house-h" class="relative mt-1 font-display text-[2rem] font-extrabold leading-[1.15] sm:text-6xl">{{ $ha['title'] }}</h2>
                <p class="relative mt-3 max-w-[24ch] text-lg leading-snug sm:max-w-[34rem]">{{ $ha['line'] }}</p>
            </div>
            @if ($ha['facts'])
                <ul class="flex divide-x-2 divide-navy border-b-2 border-navy bg-peach-light text-center text-navy">
                    @foreach ($ha['facts'] as [$haN, $haWhat])
                        <li class="flex-1 px-1 py-3 sm:py-4"><span class="block font-display text-3xl font-extrabold leading-none sm:text-5xl">{{ $haN }}</span><span class="mt-1 block text-sm font-bold sm:text-base">{{ $haWhat }}</span></li>
                    @endforeach
                </ul>
            @endif
            {{-- two across on a phone so all six are seen in one screen; the whole tile is the link, and its last line says where it leads in the menu's own words --}}
            <ul class="grid grid-cols-2 gap-x-4 gap-y-5 px-4 py-5 sm:gap-x-8 sm:px-8 sm:py-7 lg:grid-cols-3">
                @foreach ($ha['doors'] as $haDoor)
                    <li>
                        <a href="{{ $haDoor['url'] }}" data-door="{{ $haDoor['key'] }}" class="group flex h-full min-h-11 flex-col border-t-4 {{ $haTop[$haDoor['key']] ?? 'border-navy' }} pt-2 text-navy">
                            <span class="block font-display text-xl font-extrabold leading-tight group-hover:underline sm:text-3xl">{{ $haDoor['name'] }}</span>
                            <span class="mt-1 block text-sm leading-snug sm:text-lg">{{ $haDoor['line'] }}</span>
                            @if ($haDoor['fact'])<span class="mt-1 block text-sm font-bold sm:text-base">{{ $haDoor['fact'] }}</span>@endif
                            <span class="mt-auto block pt-2 text-sm font-bold text-sky-night underline sm:text-base">{{ $haDoor['all'] }} <span class="no-underline" aria-hidden="true">→</span></span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="flex flex-wrap items-center gap-3 border-t-2 border-navy bg-peach-light px-5 py-5 sm:px-8">
                <a href="{{ $ha['submit'][1] }}" class="inline-flex min-h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white hover:bg-red-dark">{{ $ha['submit'][0] }}</a>
                <a href="{{ $ha['tour'][1] }}" class="inline-flex min-h-12 items-center rounded-full border-2 border-navy px-5 text-lg font-bold text-navy hover:bg-navy hover:text-white">{{ $ha['tour'][0] }}</a>
                <a href="{{ $ha['english'][1] }}" lang="en" class="inline-flex min-h-11 items-center px-1 font-bold text-navy underline">{{ $ha['english'][0] }}</a>
            </div>
        </div>
    </section>
@elseif ($houseAs === 'mag')
    <div class="mag-house" data-house="mag">
        <p class="mag-kicker">{{ $ha['kicker'] }}</p>
        <h2 class="mag-h">{{ $ha['title'] }}</h2>
        <p class="mag-house-line">{{ $ha['line'] }}</p>
        @if ($ha['facts'])
            <p class="mag-house-facts">@foreach ($ha['facts'] as [$haN, $haWhat])<span><b>{{ $haN }}</b>{{ $haWhat }}</span>@endforeach</p>
        @endif
        @foreach ($ha['doors'] as $haDoor)
            <a class="mag-house-door" href="{{ $haDoor['url'] }}"><b>{{ $haDoor['name'] }}</b><span>{{ $haDoor['line'] }}</span><i>{{ $haDoor['all'] }} →</i></a>
        @endforeach
        <p class="mag-house-go"><a class="mag-house-btn" href="{{ $ha['submit'][1] }}">{{ $ha['submit'][0] }}</a> <a href="{{ $ha['tour'][1] }}">{{ $ha['tour'][0] }}</a> · <a href="{{ $ha['english'][1] }}" lang="en">{{ $ha['english'][0] }}</a></p>
    </div>
@elseif ($houseAs === 'print')
    <div class="hs" data-house="print">
        <div class="hs-top">
            <p class="hs-k">{{ $ha['kicker'] }}</p>
            <h2 class="hs-h">{{ $ha['title'] }}</h2>
            <p class="hs-l">{{ $ha['line'] }}</p>
        </div>
        @if ($ha['facts'])
            <div class="hs-facts">@foreach ($ha['facts'] as [$haN, $haWhat])<div><b>{{ $haN }}</b><span>{{ $haWhat }}</span></div>@endforeach</div>
        @endif
        <div class="hs-doors">
            @foreach ($ha['doors'] as $haDoor)
                <div class="hs-door"><h3>{{ $haDoor['name'] }}</h3><p>{{ $haDoor['line'] }}@if ($haDoor['fact']) · {{ $haDoor['fact'] }}@endif</p><p class="hs-a">{{ $haDoor['addr'] }}</p></div>
            @endforeach
        </div>
        <div class="hs-foot">
            @if ($haQr = \App\Support\IssueBook::qr($ha['tour'][1]))<img src="{{ $haQr }}" alt="">@endif
            <div><h3>সব এক জায়গায়</h3><p>ফোনের ক্যামেরায় কোডটি ধরুন, বা লিখুন: <b>{{ $ha['tour'][2] }}</b></p>
                <p>{{ $ha['submit'][0] }}: <b>{{ $ha['submit'][2] }}</b></p><p>{{ $ha['english'][0] }}: <b>{{ $ha['english'][2] }}</b></p></div>
        </div>
    </div>
@else
    <h2>{{ $ha['title'] }}</h2>
    <p>{{ $ha['line'] }}</p>
    @foreach ($ha['doors'] as $haDoor)
        <p style="margin:0 0 .6em;break-inside:avoid"><b style="font-family:'Anek Bangla',sans-serif">{{ $haDoor['name'] }}</b><br>{{ $haDoor['line'] }}@if ($haDoor['fact']) · {{ $haDoor['fact'] }}@endif<br><span class="small">{{ $haDoor['addr'] }}</span></p>
    @endforeach
    <p class="small">{{ $ha['submit'][0] }}: {{ $ha['submit'][2] }} · {{ $ha['tour'][0] }}: {{ $ha['tour'][2] }} · {{ $ha['english'][0] }}: {{ $ha['english'][2] }}</p>
@endif
