{{-- Feature cards for /hatpakhay-ki-ache/ (D336). A card with a link is one tap target (the link covers the card) and
     names where it goes; a card without one has no border and says where the feature is found.
     $cards: list of [icon, title, text, link|null, link words|null, where|null]; uses $icon and $I from the page. --}}
<ul class="mt-4 grid gap-3 {{ $cols ?? 'md:grid-cols-2' }}">
    @foreach ($cards as [$ic, $title, $text, $link, $words, $where])
        <li @class(['relative flex gap-3 rounded-2xl p-4', 'border-2 border-navy bg-white hover:bg-peach-light' => $link, 'bg-paper ring-1 ring-rule' => ! $link]) data-feature>
            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full {{ $tone }}">{!! $icon($I[$ic]) !!}</span>
            <div>
                <h3 class="font-display text-xl font-extrabold leading-snug">{{ $title }}</h3>
                <p class="mt-1 text-base leading-normal text-ink2">{{ $text }}</p>
                @if ($link)
                    <a href="{{ \App\Support\Url::to($link) }}" class="mt-1 inline-flex min-h-11 items-center font-bold text-red after:absolute after:inset-0 after:content-['']">{{ $words }} →</a>
                @elseif ($where)
                    <p class="mt-2 inline-block rounded-full bg-sky-tint px-3 py-1 text-sm font-bold text-navy">{{ $where }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ul>
