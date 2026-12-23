{{-- D469: "get the whole category in one go" on a coloring category page. A single picture stays free with no sign-up;
     the pack's link is sent by e-mail. A visitor who opened a pack before (the key is kept in this browser's own
     storage, no cookie) is shown the direct link instead of the form (resources/js/tools/printables-list.js).
     Needs $category, $c (the category), $total. --}}
<section id="pack" class="pl-pack" data-pl-pack data-pl-url="{{ \App\Support\PrintablesList::packUrl($category) }}" aria-labelledby="pack-h">
    <div class="pl-pack-say">
        <h2 id="pack-h">{{ $c['title'] }}: get all {{ $total }} {{ \Illuminate\Support\Str::plural('picture', $total) }} in one go</h2>
        <p>One page with every picture: press Print once for the whole set, or download them all as a ZIP file. Tell us where to send the link.</p>
        <p class="pl-pack-note">Single pictures stay free to print with no sign-up.</p>
    </div>
    <div class="pl-pack-do">
        <div data-pl-have hidden>
            <a href="{{ \App\Support\PrintablesList::packUrl($category) }}" class="tl-print" data-pl-open>Open the full pack →</a>
            <p class="pl-consent"><button type="button" class="pl-other" data-pl-other>Use a different e-mail</button></p>
        </div>
        <div data-pl-ask>
            {{-- the answer, with the address as typed, and the form still there for another try (UX review) --}}
            @if (session('printables_list'))<p class="pl-done" role="status">✓ {{ session('printables_list') }}</p>@endif
            @include('printables.partials.list-form', ['plKind' => 'pack', 'plLang' => 'en', 'plCategory' => $category])
        </div>
    </div>
</section>
