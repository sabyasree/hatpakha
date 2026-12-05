{{-- The English twin of /janun/puja/pujor-somoy/ (D302): every coming festival's checked tithi times in the reader's own
     time zone, with the same script (public/js/hp-tz.js, data-tz-lang="en"). Without JavaScript the times are India time.
     Ads: after the times and after the reading text, as on the Bengali page. --}}
@php
    $E = \App\Support\FestivalEnglish::class;
    $F = \App\Support\FestivalPlan::class;
    $U = fn ($p) => \App\Support\Url::to($p);
    $live = $F::livePages()->map(fn ($p) => $p[0].'|'.$p[1])->flip();
    $checked = \App\Models\FestivalTime::where('status', 'verified')->max('updated_at');
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[760px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $U('/') }}" class="inline-flex min-h-11 items-center underline">Hatpakha</a> › <a href="{{ $E::url() }}" class="inline-flex min-h-11 items-center underline">Bengali festivals</a> › <span>Puja time</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Puja time in your time zone</h1>
        <p class="mt-1 text-sm text-ink2">@if ($checked)Last checked {{ \Carbon\Carbon::parse($checked)->format('j M Y') }} · @endif<a href="{{ $U('/janun/puja/pujor-somoy') }}" lang="bn" class="underline">বাংলায় পড়ুন</a></p>
        <p class="mt-5 font-serif text-lg leading-relaxed">Kolkata, New York, Chicago, London or Sydney: wherever you live, choose your country or city below to see when each tithi begins and ends on your own clock. The time zone your phone or computer uses is chosen for you.</p>

        <section data-tz-box data-tz-lang="en" data-tz-all="All countries and cities" class="mt-6 rounded-2xl border-2 border-sky-deep bg-sky-tint p-4">
            <h2 class="font-display text-xl font-extrabold">Coming Bengali festivals</h2>
            <p data-tz-nojs class="mt-2 text-sm text-ink2">All times are India time (IST). Turn on JavaScript in your browser to see them in your own time zone.</p>
            <label data-tz-js hidden class="mt-2 block text-sm font-bold" for="tz-en">Show times for</label>
            <select id="tz-en" data-tz data-tz-js hidden class="mt-1 block min-h-12 w-full rounded-xl border-2 border-navy bg-white px-3 text-base">
                <option value="America/New_York">USA: Eastern (New York)</option>
                <option value="America/Chicago">USA: Central (Chicago, Houston)</option>
                <option value="America/Denver">USA: Mountain (Denver)</option>
                <option value="America/Los_Angeles">USA: Pacific (Los Angeles, Bay Area)</option>
                <option value="America/Toronto">Canada (Toronto)</option>
                <option value="Europe/London">UK (London)</option>
                <option value="Asia/Kolkata">India</option>
                <option value="Asia/Dhaka">Bangladesh</option>
                <option value="Australia/Sydney">Australia (Sydney)</option>
                <option value="Asia/Dubai">Dubai</option>
                <option value="Asia/Singapore">Singapore</option>
                <option value="Asia/Tokyo">Japan</option>
                <option value="Europe/Berlin">Germany</option>
                <option value="Pacific/Auckland">New Zealand</option>
            </select>
            <input type="search" data-tz-find data-tz-js hidden aria-label="Find a city or country" placeholder="Find a city, e.g. Houston, London, Tokyo" class="mt-2 block min-h-11 w-full rounded-xl border-2 border-rule bg-white px-3 text-base">
            <p data-tz-none hidden class="mt-1 text-sm font-bold text-red">No match; try a big city near you (e.g. Chicago).</p>
            <p class="mt-1 text-sm text-ink2">Showing times for: <b data-tz-name aria-live="polite">India</b></p>
            @if ($festivals->isEmpty())<p class="mt-4 rounded-xl bg-white p-3">This year's puja times are being checked; they will be here soon.</p>@endif
            @foreach ($festivals as [$key, $bn, $cycle, $rows])
                <div data-festival class="mt-4 rounded-xl bg-white p-3">
                    <h3 class="font-display text-lg font-extrabold">
                        @if ($live->has($key.'|'.$cycle))<a href="{{ $E::url($key, $cycle) }}" class="inline-flex min-h-11 items-center underline">{{ $F::PAGES[$key][1] }} {{ $cycle }}</a>@else{{ $F::PAGES[$key][1] }} {{ $cycle }}@endif
                    </h3>
                    <dl class="mt-2 space-y-3">
                        @foreach ($rows as $t)
                            <div>
                                <dt class="font-bold">{{ $E::label($t->label) }}</dt>
                                @if ($t->starts_at && $t->ends_at)
                                    <dd>Begins: <time datetime="{{ $t->starts_at->toIso8601String() }}" data-utc="{{ $t->starts_at->toIso8601String() }}">{{ $E::show($t->starts_at) }} IST</time></dd>
                                    <dd>Ends: <time datetime="{{ $t->ends_at->toIso8601String() }}" data-utc="{{ $t->ends_at->toIso8601String() }}">{{ $E::show($t->ends_at) }} IST</time></dd>
                                @endif
                                @if ($t->day)<dd class="text-sm text-ink2">Kept in Kolkata on {{ $E::show($t->day, false) }}</dd>@endif
                            </div>
                        @endforeach
                    </dl>
                    <p data-tz-differs hidden class="mt-2 rounded-lg bg-peach-light p-2 text-sm">In your time zone the tithi falls on a different date from Kolkata. Ask your local priest or puja committee which day the puja is held.</p>
                </div>
            @endforeach
            <p class="mt-3 text-sm text-ink2">Times: Bishuddha Siddhanta almanac (Kolkata), checked against published sources and shown on your own clock.</p>
        </section>
        <x-ad-slot spot="english" :height="250" />

        <h2 class="mt-8 font-display text-2xl font-extrabold">Which day is the puja abroad?</h2>
        <p class="mt-3 font-serif text-lg leading-relaxed">A tithi (lunar day) is set by the positions of the moon and the sun, so it begins and ends at the same moment all over the world. In the USA a tithi therefore often begins on the day before India's date, and in Japan or Australia on the day after. The puja is usually kept on the day the tithi covers the morning or most of the day, but the rule differs from puja to puja, and many puja committees abroad hold the puja on a weekend. Your local priest or puja committee will know the day.</p>
        <p class="mt-3 font-serif text-lg leading-relaxed">Bangladesh keeps Poila Boishakh on the same day every year (14 April); in West Bengal the almanac day can be a day earlier or later.</p>
        <x-ad-slot spot="english" :height="250" />

        <div class="mt-4 flex flex-wrap gap-x-4">
            @if ($usaHub)<a href="{{ $U('/festivals/usa') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Bengali festivals in the USA →</a>@endif
            <a href="{{ $E::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">All Bengali festivals →</a>
        </div>
    </article>
    <script src="{{ asset('js/hp-tz.js') }}?v=5" defer></script>
</x-layouts.app>
