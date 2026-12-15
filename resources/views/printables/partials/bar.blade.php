{{-- D393: the English section's own menu, under the site header on every English printable page --}}
@php($here = in_array($slug ?? null, ['bridal-shower-bingo', 'baby-shower-bingo', 'christmas-bingo', 'classroom-bingo'], true) ? 'bingo-card-generator' : ($slug ?? null))   {{-- D432: a themed bingo page lights Bingo --}}
<nav aria-label="Free printables" lang="en" class="border-b-2 border-navy bg-peach-light">
    <div class="mx-auto flex max-w-[1120px] items-center gap-x-1 overflow-x-auto px-3 [scrollbar-width:none]">
        <a href="{{ \App\Support\Printables::url() }}" class="flex min-h-11 shrink-0 items-center px-2 font-display font-extrabold text-red">Free Printables</a>
        @foreach (['printable-calendar' => 'Calendar', 'federal-holidays' => 'Holidays', 'high-school-gpa-calculator' => 'GPA', 'final-grade-calculator' => 'Final grade', 'name-tracing-worksheet' => 'Name tracing', 'passport-photo-2x2' => 'Passport photo', 'bingo-card-generator' => 'Bingo', 'raffle-ticket-generator' => 'Raffle tickets', 'seating-chart-maker' => 'Seating chart', 'word-search-maker' => 'Word search', 'classic-poems-and-stories' => 'Classics'] as $s => $label)
            <a href="{{ $s === 'federal-holidays' ? \App\Support\Printables::url('federal-holidays-'.\App\Support\Printables::calendarYear()) : \App\Support\Printables::url($s) }}" @if ($here === $s) aria-current="page" @endif
               class="flex min-h-11 shrink-0 items-center rounded-full px-3 text-sm font-bold hover:bg-white aria-[current=page]:bg-navy aria-[current=page]:text-white">{{ $label }}</a>
        @endforeach
    </div>
</nav>
