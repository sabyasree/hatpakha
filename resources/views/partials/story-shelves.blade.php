{{-- D526: under the list of a story page: shelves and questions (App\Support\StoryShelves). Needs $shelves, $shelfFaq. --}}
@foreach ($shelves as [$sid, $heading, $all, $pieces])
    <section class="mt-12 scroll-mt-24" id="tak-{{ $sid }}" aria-labelledby="tak-{{ $sid }}-h">
        <h2 id="tak-{{ $sid }}-h" class="font-display text-3xl font-extrabold">{{ $heading }}</h2>
        <ul class="mt-3 grid gap-x-8 divide-y divide-rule border-y border-rule sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-3">
            @foreach ($pieces as $p)<li><x-post-row :post="$p" /></li>@endforeach
        </ul>
        @if ($all)<a href="{{ $all }}" class="mt-2 inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">সব {{ $heading }} →</a>@endif
    </section>
@endforeach
<section class="mt-12 max-w-[720px]" aria-labelledby="golpo-faq-h">
    <h2 id="golpo-faq-h" class="font-display text-3xl font-extrabold">প্রশ্ন ও উত্তর</h2>
    @foreach ($shelfFaq as [$q, $a])
        <h3 class="mt-5 font-serif text-xl font-bold">{{ $q }}</h3>
        <p class="mt-1 font-serif text-lg leading-relaxed text-ink2">{{ $a }}</p>
    @endforeach
</section>
