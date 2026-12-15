{{-- D393/D433: the English section's own menu, under the site header on every English printable page. The page's own item is
     underlined in red (aria-current). A themed bingo page lights Bingo (D432). --}}
@php($here = in_array($slug ?? null, ['bridal-shower-bingo', 'baby-shower-bingo', 'christmas-bingo', 'classroom-bingo'], true) ? 'bingo-card-generator' : (($slug ?? null) === 'college-gpa-calculator' ? 'high-school-gpa-calculator' : ($slug ?? null)))
<nav aria-label="Free printables" lang="en" class="tl-bar print:hidden">
    <div>
        <a href="{{ \App\Support\Printables::url() }}" class="tl-bar-home" @if ($here === null) aria-current="page" @endif>Free Printables</a>
        @foreach (['printable-calendar' => 'Calendar', 'bingo-card-generator' => 'Bingo', 'raffle-ticket-generator' => 'Raffle tickets', 'seating-chart-maker' => 'Seating chart', 'name-tracing-worksheet' => 'Name tracing', 'word-search-maker' => 'Word search', 'passport-photo-2x2' => 'Passport photo', 'high-school-gpa-calculator' => 'GPA', 'final-grade-calculator' => 'Final grade', 'federal-holidays' => 'Holidays', 'classic-poems-and-stories' => 'Classics'] as $s => $label)
            <a href="{{ \App\Support\Printables::link($s) }}" @if ($here === $s) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </div>
</nav>
