{{-- D488: "About these printables" (/about-these-printables/, PrintableTermsController; words: resources/kids/terms.php).
     Who makes the English printables, what a parent, a teacher or a daycare may do with them, where the ads are and
     how the optional e-mail list works. A page to read: no tool, no ad, no e-mail box. --}}
@php
    $K = \App\Support\KidsHub::class;
    $links = array_values(array_filter([
        \App\Support\EnglishMenu::live(\App\Support\EnglishMenu::KIDS_HOME) ? ['Everything for kids', $K::url()] : null,
        \App\Support\EnglishMenu::live('/'.\App\Support\ColoringPages::HUB) ? ['Coloring pages', \App\Support\ColoringPages::url()] : null,
        $K::hub('teacher-printables') ? ['Teacher and daycare printables', $K::url('teacher-printables')] : null,
        ['All free printables', \App\Support\Printables::url()],
    ]));
@endphp
<x-layouts.app :seo="$seo">
    @vite(['resources/css/tools/kids.css', 'resources/js/tools.js'])
    @include('printables.partials.bar', ['slug' => null])
    <article class="tl-page kd kd-terms" lang="en" data-kd-terms>
        <x-tool.head :crumbs="$crumbs" :h1="$w['h1']" :h1-more="$w['h1More']" :lead="$w['lead']" />

        <section class="kd-sec kd-sec-first" aria-labelledby="who-h">
            <h2 class="tl-h2" id="who-h">Who makes them</h2>
            @foreach ($w['who'] as $para)<p class="tl-body-p">{{ $para }}</p>@endforeach
        </section>

        <div class="kd-terms-two">
            <section class="kd-terms-box kd-terms-yes" aria-labelledby="may-h">
                <h2 class="tl-h2" id="may-h">You may</h2>
                <ul>@foreach ($w['may'] as $line)<li>{{ $line }}</li>@endforeach</ul>
            </section>
            <section class="kd-terms-box kd-terms-no" aria-labelledby="maynot-h">
                <h2 class="tl-h2" id="maynot-h">Please do not</h2>
                <ul>@foreach ($w['mayNot'] as $line)<li>{{ $line }}</li>@endforeach</ul>
            </section>
        </div>

        <section class="kd-sec" aria-labelledby="print-h">
            <h2 class="tl-h2" id="print-h">Printing and saving</h2>
            @foreach ($w['print'] as $para)<p class="tl-body-p">{{ $para }}</p>@endforeach
        </section>

        <section class="kd-sec" aria-labelledby="ads-h">
            <h2 class="tl-h2" id="ads-h">Advertising</h2>
            @foreach ($w['ads'] as $para)<p class="tl-body-p">{{ $para }}</p>@endforeach
        </section>

        <section class="kd-sec" aria-labelledby="mail-h" id="email">
            <h2 class="tl-h2" id="mail-h">The e-mail list is optional</h2>
            @foreach ($w['mail'] as $para)<p class="tl-body-p">{{ $para }}</p>@endforeach
            <p class="tl-body-p">More on what the site keeps: <a href="{{ \App\Support\Url::to('/privacy-policy') }}" class="kd-terms-a">the privacy policy</a>.</p>
        </section>

        <section class="kd-sec" aria-labelledby="ages-h">
            <h2 class="tl-h2" id="ages-h">Ages and grades</h2>
            <p class="tl-body-p">{{ $w['ages'] }}</p>
        </section>

        <section class="kd-sec kd-words" aria-labelledby="faq">
            <x-tool.faq :faq="$w['faq']" heading="Questions and answers" />
        </section>

        <section class="kd-sec" aria-labelledby="ask-h">
            <h2 class="tl-h2" id="ask-h">Something else?</h2>
            <p class="tl-body-p">If you want to use a sheet in a way this page does not cover, or you have found a mistake on one, <a href="{{ \App\Support\Url::to('/contact-us') }}" class="kd-terms-a">write to us</a>.</p>
            <ul class="tl-chiplinks kd-pages">
                @foreach ($links as [$name, $href])<li><a href="{{ $href }}">{{ $name }}</a></li>@endforeach
            </ul>
        </section>
    </article>
</x-layouts.app>
