{{-- D393/D433: the English printables' hub: a filter box for people who know what they want, the ways into each group, a
     fixed "popular now" shelf (chosen by hand, no counts), then every tool by what it is for, each with a small drawing
     of what it makes. A group of ten tools or more (the bingo themes) is a tight list of names, so the page can be read
     at a glance (2026-12-22, owner: "make those beautiful"). The ItemList data comes from the controller. --}}
@php
    $P = \App\Support\Printables::class;
    // a fixed list, the first four from the Keyword Planner check of 15 Dec 2026; a phone shows the first four
    $popular = ['bingo-card-generator' => 'Numbers or your own words', 'raffle-ticket-generator' => 'Numbered, with a stub', 'printable-calendar' => 'A year or a month a page', 'seating-chart-maker' => 'Rows or groups, mixed at random',
        'first-lines' => 'A new book puzzle every day', 'word-search-maker' => 'Your words, with an answer key', 'name-tracing-worksheet' => 'A child\'s name in dotted letters', 'printable-mazes' => 'Easy, medium and hard'];
    // the groups in the order people look for them (the Keyword Planner check of 15 Dec 2026: games and events lead)
    $order = ['Games' => 'A daily book game, bingo, word search', 'South Asian celebrations' => 'Bingo for weddings and festivals', 'Holidays and seasons' => 'Bingo for the year\'s occasions', 'Parties and gatherings' => 'Bingo for showers, reunions and groups', 'Classroom bingo' => 'Reading, math and first words', 'School' => 'Grades and classrooms', 'Calendars' => 'With US holidays', 'Events' => 'Raffles and parties', 'Kids' => 'Worksheets, tracing, coloring and charts', 'Everyday' => 'Photos', 'Reading' => 'Study guides'];
    $groups = collect($P::LIST)->groupBy('group', true)->sortBy(fn ($v, $g) => array_search($g, array_keys($order), true) === false ? 99 : array_search($g, array_keys($order), true));
    $id = fn ($g) => 'g-'.\Illuminate\Support\Str::slug($g);
    // the groups with several tools first, full width; the one-tool groups side by side after them
    [$big, $small] = $groups->partition(fn ($t) => count($t) > 1);
    // the children's section (/kids/): its way in, its hubs and the main page of each family, shown in the Kids group
    $kidsMore = \App\Support\EnglishMenu::kidsOnHub();
    $packs = collect(\App\Support\ActivityPacks::slugs())->mapWithKeys(fn ($s) => [$s => \App\Support\ActivityPacks::load($s)['name']]);
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => null])
    <article class="tl-page" lang="en" data-tl-hub>
        <x-tool.head :crumbs="[['Hatpakha', \App\Support\Url::to('/')], ['Free Printables', $P::url()]]" h1="Free Printables & Calculators"
            lead="Bingo cards for showers and classrooms, raffle tickets, seating charts, calendars with US holidays, school calculators and worksheets for kids. Free, no sign-up, and what you type stays in your browser."
            :facts="[[count($P::LIST), 'free tools'], ['Letter & A4', 'paper sizes'], ['No sign-up', 'nothing sent to us']]">
            <div class="tl-search tl-search-big">
                <label for="hub-find" class="tl-sr">Find a printable</label>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input id="hub-find" type="search" class="tl-input" placeholder="Find a printable: bingo, GPA, calendar…" autocomplete="off" data-tl-filter aria-describedby="hub-find-n">
            </div>
            <p id="hub-find-n" class="tl-hint" role="status" data-tl-filter-note></p>
            <nav aria-label="Groups" class="tl-chips-nav"><ul class="tl-jump tl-chips"><li><a href="#g-activity-packs">Activity packs</a></li>@foreach ($groups as $g => $t)<li><a href="#{{ $id($g) }}">{{ $g }}</a></li>@endforeach</ul></nav>
        </x-tool.head>

        {{-- UX review: the navy mat is kept for a tool's product preview; the most used ones are paper cards on the page --}}
        <section class="tl-popular" aria-labelledby="popular-h" data-tl-group>
            <h2 id="popular-h" class="tl-group-h">Popular now</h2>
            <ul class="tl-shelf tl-shelf-8">
                @foreach ($popular as $s => $line)
                    <li data-tl-item data-words="{{ strtolower($P::LIST[$s]['name'].' '.$P::LIST[$s]['short'].' '.$P::LIST[$s]['what']) }}"><a href="{{ $P::link($s) }}"><x-tool.picture :slug="$s" /><b>{{ $P::LIST[$s]['short'] }}</b><span>{{ $line }}</span></a></li>
                @endforeach
            </ul>
        </section>

        {{-- the activity packs (App\Support\ActivityPacks): sheets to do with a pencil and crayons, one pack per occasion --}}
        <section class="tl-group" id="g-activity-packs" aria-labelledby="g-activity-packs-h" data-tl-group>
            <h2 class="tl-group-h" id="g-activity-packs-h">Activity packs <small>Word search, maze and coloring sheets for each occasion</small></h2>
            <ul class="tl-chiplinks tl-chips" aria-label="Activity packs by occasion">
                <li data-tl-item data-words="activity packs sheets kids word search maze color by number coloring"><a href="{{ \App\Support\ActivityPacks::url() }}">All activity packs</a></li>
                @foreach ($packs as $packSlug => $packName)
                    <li data-tl-item data-words="{{ strtolower($packName.' activity sheets pack word search maze coloring') }}"><a href="{{ \App\Support\ActivityPacks::url($packSlug) }}">{{ $packName }}</a></li>
                @endforeach
            </ul>
        </section>

        @foreach ($big as $g => $tools)
            @include('printables.partials.hub-group')
            @if ($loop->index === 1)<x-tool.ad spot="english" />@endif
        @endforeach
        <div class="tl-groups-row">
            @foreach ($small as $g => $tools)
                @include('printables.partials.hub-group')
            @endforeach
        </div>
        <p class="tl-hint mt-6" data-tl-filter-empty hidden>No printable matches those words. Try "bingo", "calendar" or "grade", or clear the box.@if ($kidsMore['home']) Letter pages, forms for teachers and more worksheets are in <a href="{{ $kidsMore['home'] }}">everything for kids</a>.@endif</p>

        {{-- D433: the other hub: Bengali writing tools, and learning Bengali --}}
        <section class="tl-group" aria-labelledby="bn-h">
            <h2 class="tl-group-h" id="bn-h">In Bengali <small>For people who write or learn Bengali</small></h2>
            <ul class="tl-tiles">
                <li><a href="{{ \App\Support\Tools::url() }}" class="tl-tile"><x-tool.picture kind="swap" /><span><b>Bengali writing tools</b><span>Bijoy to Unicode, Bengali typing, Bengali dates, application letters and more (in Bengali).</span></span></a></li>
                <li><a href="{{ \App\Support\Url::to('/janun/learn-bengali/english') }}" class="tl-tile"><x-tool.picture kind="handwriting" /><span><b>Learn Bengali</b><span>The Bengali alphabet, words and phrases, explained in English.</span></span></a></li>
                <li><a href="{{ \App\Support\Url::to('/your-name-in-bengali') }}" class="tl-tile"><x-tool.picture kind="letter" /><span><b>Your name in Bengali</b><span>See how your name is written in Bengali script.</span></span></a></li>
            </ul>
        </section>
        @include('bundles.door')   {{-- D475 --}}
        @include('printables.partials.about')
    </article>
</x-layouts.app>
