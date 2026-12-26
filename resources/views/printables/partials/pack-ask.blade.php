{{-- D469, D471: "get the whole set in one go": on a coloring category page, and (drawn by the layout under the page,
     asked for with printables.partials.pack-teaser) on the tracing and worksheet pages. A single sheet is free and
     asks for an address once before its print (D511); the pack's link is sent by e-mail. A visitor who opened a pack before (the key is kept in this
     browser's own storage, no cookie) is shown the direct link instead of the form (resources/js/tools/printables-list.js).
     Needs $plPack (App\Support\PrintablesList::pack()); optional $plToken (false on a page every guest shares: the
     script fetches the visitor's own token when the form is touched). --}}
@php
    $plL = \App\Support\PrintablesList::class;
    $plBn = $plPack['lang'] === 'bn';
    $plN = $plPack['count'];
    $plUrl = $plL::packUrl($plPack['id']);
    $plColoring = $plPack['family'] === 'coloring';
    $plW = $plL::askWords($plPack);
@endphp
<section id="pack" class="pl-pack" lang="{{ $plBn ? 'bn' : 'en' }}" data-pl-pack data-pl-url="{{ $plUrl }}" @unless ($plColoring) data-pl-hint="{{ $plW['hint'] }}" @endunless aria-labelledby="pack-h">
    <div class="pl-pack-say">
        <h2 id="pack-h">{{ $plW['h'] }}</h2>
        <p>{{ $plW['p'] }}</p>
        <p class="pl-pack-note">{{ $plW['note'] }}</p>
    </div>
    <div class="pl-pack-do">
        <div data-pl-have hidden>
            {{-- D482: the script puts the pack's address with this visitor's key here; without a key that address only redirects back to this block --}}
            <a href="#pack" class="{{ $plColoring ? 'tl-print' : 'pl-open' }}" data-pl-open>{{ $plBn ? 'পুরো প্যাক খুলুন →' : 'Open the full pack →' }}</a>
            <p class="pl-consent"><button type="button" class="pl-other" data-pl-other>{{ $plBn ? 'অন্য ই-মেল দিন' : 'Use a different e-mail' }}</button></p>
        </div>
        <div data-pl-ask>
            {{-- the answer, with the address as typed, and the form still there for another try (UX review) --}}
            @if (session('printables_list'))<p class="pl-done" role="status">✓ {{ session('printables_list') }}</p>@endif
            @include('printables.partials.list-form', ['plKind' => 'pack', 'plLang' => $plBn ? 'bn' : 'en', 'plCategory' => $plColoring ? $plPack['id'] : null, 'plPackId' => $plColoring ? null : $plPack['id'], 'plToken' => $plToken ?? true])
        </div>
    </div>
</section>
