{{-- D393/D433: the English printables' footer (the layout uses it when the request sets hp.usa-footer): short, in English --}}
@php
    $U = fn (string $p) => \App\Support\Url::to($p);
    $P = \App\Support\Printables::class;
    $cols = [
        'Free printables' => [['All free printables', $P::url()], ['Printable calendar', $P::url('printable-calendar')], ['Federal holidays', $P::url('federal-holidays-'.$P::calendarYear())], ['Name tracing worksheets', $P::url('name-tracing-worksheet')], ['Passport photo 2x2', $P::url('passport-photo-2x2')], ['Bingo cards', $P::url('bingo-card-generator')], ['Bridal shower bingo', $P::url('bridal-shower-bingo')], ['Baby shower bingo', $P::url('baby-shower-bingo')], ['Christmas bingo', $P::url('christmas-bingo')], ['Raffle tickets', $P::url('raffle-ticket-generator')], ['Word search maker', $P::url('word-search-maker')], ['Activity packs', \App\Support\ActivityPacks::url()], ['First Lines: daily book game', $P::url('first-lines')]],
        'School' => [['High school GPA', $P::url('high-school-gpa-calculator')], ['College GPA', $P::url('college-gpa-calculator')], ['Final grade calculator', $P::url('final-grade-calculator')], ['Seating chart maker', $P::url('seating-chart-maker')], ['Printable mazes', $P::url('printable-mazes')], ['Color by number', $P::url('color-by-number')], ['Word scramble maker', $P::url('word-scramble-maker')], ['Classroom bingo', $P::url('classroom-bingo')], ['Classic poems and stories', $P::url('classic-poems-and-stories')], ['Tagore\'s Gitanjali', $U('/tagore/gitanjali')]],
        'Hatpakha' => [['Hatpakha in English', $U('/category/english')], ['Learn Bengali', $U('/janun/learn-bengali/english')], ['Your name in Bengali', $U('/your-name-in-bengali')], ['Bengali writing tools', \App\Support\Tools::url()], ['Contact us', $U('/contact-us')], ['Privacy policy', $U('/privacy-policy')], ['Terms', $U('/terms-conditions')]],
    ];
@endphp
<footer lang="en" class="mt-16 bg-navy text-paper {{ ($hpBottomPad ?? true) ? 'pb-[calc(5.5rem+env(safe-area-inset-bottom))] md:pb-0' : '' }}">
    <div class="mx-auto max-w-[1120px] px-5 py-8">
        <img src="{{ asset('images/logo-wordmark.png') }}" alt="Hatpakha" width="1468" height="360" class="h-9 w-auto rounded bg-white px-2 py-1">
        <p class="mt-2 max-w-[60ch] text-sm text-peach-light">Free printables and calculators from Hatpakha, an online literary magazine published since 2012. ISSN 2321-3035.</p>
        <div class="mt-6 grid gap-6 sm:grid-cols-3">
            @foreach ($cols as $head => $links)
                <div><h2 class="font-display text-lg font-extrabold text-sky-light">{{ $head }}</h2>
                    <ul class="mt-2 space-y-0.5">@foreach ($links as [$name, $href])<li><a href="{{ $href }}" class="inline-flex min-h-10 items-center hover:underline">{{ $name }}</a></li>@endforeach</ul></div>
            @endforeach
        </div>
        <p class="mt-6 border-t border-ink2 pt-4 text-sm text-peach-light">© 2012–{{ now()->year }} Hatpakha | Operated by Sabyasachi Mondal</p>
    </div>
</footer>
