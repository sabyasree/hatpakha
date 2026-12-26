{{-- D453: হাতপাখা আড্ডা, the open room (design approved by the owner from the mockup, after UX, design and marketing
     reviews). One page a newcomer understands at a glance: the rooms, this week's পাঠকের কলম as the weekly question, then
     the open talk as speech bubbles with replies tucked inside. Everyone reads; signed-in readers write. No count is
     shown while it is small, nothing is invented, and the desk's own posts always say so. Text is 17px or larger. --}}
@php
    use App\Models\ReaderPrompt;
    use App\Support\Bn;
    use App\Support\OpenAdda;
    use App\Support\Url;
    $icon = fn (string $d) => '<svg viewBox="0 0 24 24" class="h-7 w-7 flex-none" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
    $cup = '<path d="M5 10h12l-1.5 9h-9z"/><path d="M17 12h2a2 2 0 0 1 0 4h-2.6M9 6c0-1.5 1.5-1.5 1.5-3M13 6c0-1.5 1.5-1.5 1.5-3"/>';
    $pen = '<path d="M4 20l1-5L16 4l4 4L9 19z"/><path d="M14 6l4 4"/>';
    $lock = '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>';
    $door = '<path d="M6 21V4h12v17M4 21h16"/><path d="M14.5 12.5v.1"/>';
    $rooms = [
        ['#khola', $cup, 'খোলা আড্ডা', 'বিষয় ছাড়া গল্পগুজব', true],
        [Url::to('/kolom'), $pen, 'পাঠকের কলম', $current ? 'এ সপ্তাহের বিষয়ে লিখুন' : 'সোমবার নতুন বিষয়', false],
        [Url::to('/adda/lekhok'), $writer ? $door : $lock, 'লেখকের ঘর', $writer ? 'শুধু হাতপাখার লেখকদের' : 'হাতপাখায় আপনার লেখা প্রকাশ হলে ঢুকতে পারবেন', false],
    ];
    $kolomPicks = $fresh?->picked->take(3) ?? collect();
    $waAsk = $current ? \App\Support\ShareTags::whatsapp('হাতপাখার পাঠকের কলমে এ সপ্তাহের বিষয় “'.$current->title.'”। '.$current->ask.' তুমিও লেখো: '.Url::to('/kolom'), 'kolom') : null;
    $bubble = ['bg-peach-light', 'bg-sky-tint'];
@endphp
<x-layouts.app :seo="$seo">
    <div class="mx-auto max-w-[1100px] px-4 pb-16 pt-5 sm:px-5 lg:grid lg:grid-cols-[minmax(0,1fr)_320px] lg:gap-9">
        <div class="min-w-0">
            <header>
                <h1 class="font-display text-4xl font-extrabold leading-tight sm:text-5xl" style="font-stretch: 80%">হাতপাখা আড্ডা</h1>
                <p class="mt-1 text-lg">বই, লেখা আর গল্পগুজবের খোলা ঘর। পড়তে পারেন সবাই; বলতে শুধু সাইন ইন।</p>
                @if ($facts['people'] >= OpenAdda::PEOPLE_TO_SHOW)
                    <p class="mt-3 flex items-center gap-3 text-lg" data-adda-people>
                        <span class="flex" aria-hidden="true">@foreach ($facts['initials'] as $i => $ch)<span class="{{ $i ? '-ms-2' : '' }} flex h-9 w-9 items-center justify-center rounded-full border-2 border-navy {{ $i % 2 ? 'bg-peach' : 'bg-sky-tint' }} font-display font-extrabold">{{ $ch }}</span>@endforeach</span>
                        <span><b>এ সপ্তাহে {{ Bn::num((string) $facts['people']) }} জন</b> আড্ডায় লিখেছেন</span>
                    </p>
                @endif
            </header>

            {{-- the rooms: a row to swipe on a phone; on a computer they stand in the side column --}}
            <nav aria-label="আড্ডার ঘর" class="-mx-4 mt-4 flex gap-3 overflow-x-auto px-4 pb-2 lg:hidden">
                @foreach ($rooms as [$href, $svg, $name, $line, $on])
                    <a href="{{ $href }}" class="w-40 flex-none rounded-2xl border-2 border-navy p-3 {{ $on ? 'bg-navy text-white' : 'bg-white' }}">
                        {!! $icon($svg) !!}<b class="mt-1 block text-xl leading-tight">{{ $name }}</b><span class="block text-[17px] leading-snug">{{ $line }}</span>
                    </a>
                @endforeach
            </nav>

            @include('adda._flash')

            {{-- পাঠকের কলম is the room's weekly question --}}
            @if ($kolomPicks->isNotEmpty() || $current)
                <section class="relative mt-5 rounded-3xl bg-navy p-5 text-white shadow-[5px_5px_0_#CB1B32]" aria-labelledby="adda-kolom" data-adda-kolom>
                    <svg viewBox="0 0 54 60" class="absolute right-4 top-4 h-14 w-12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 26h30l-4 26H12z"/><path d="M38 31h5a6 6 0 0 1 0 12h-7M18 16c0-5 4-5 4-10M28 16c0-5 4-5 4-10"/></svg>
                    @if ($kolomPicks->isNotEmpty())
                        <p class="font-hand text-2xl leading-tight text-peach">পাঠকের কলম · এ সপ্তাহের বাছাই</p>
                        <h2 id="adda-kolom" class="mt-1 pe-14 font-display text-3xl font-extrabold leading-tight">“{{ $fresh->title }}”</h2>
                        <ol class="mt-4 space-y-3 rounded-2xl bg-paper p-4 text-navy">
                            @foreach ($kolomPicks as $e)
                                <li class="{{ $loop->first ? '' : 'border-t border-rule pt-3' }}">
                                    <a href="{{ $e->url() }}" class="block">
                                        <span class="block whitespace-pre-line font-serif text-xl leading-[1.7]">“{{ \Illuminate\Support\Str::limit(trim($e->body), 180) }}”</span>
                                        <span class="mt-1 block text-[17px] font-bold">— {{ $e->shownName() }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                        <div class="mt-3 flex flex-wrap gap-x-5">
                            <a href="{{ $fresh->url() }}" class="inline-flex min-h-11 items-center text-lg font-extrabold underline underline-offset-4">সব বাছাই পড়ুন, শেয়ার করুন →</a>
                            @if ($current)<a href="{{ Url::to('/kolom') }}#form" class="inline-flex min-h-11 items-center text-lg font-bold underline underline-offset-4">নতুন বিষয়ে লিখুন</a>@endif
                        </div>
                    @else
                        <p class="font-hand text-2xl leading-tight text-peach">পাঠকের কলম · এ সপ্তাহের বিষয়</p>
                        <h2 id="adda-kolom" class="mt-1 pe-14 font-display text-3xl font-extrabold leading-tight">“{{ $current->title }}”</h2>
                        <p class="mt-2 text-lg">{{ $current->ask }}</p>
                        <p class="mt-1 text-[17px]">{{ ReaderPrompt::KINDS[$current->kind] }}। এক মিনিটের কাজ, সাইন ইন লাগে না। সেরা দশটি {{ \App\Support\Kolom::RESULT_WHEN }} ছাপা হয়।</p>
                        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2">
                            <a href="{{ Url::to('/kolom') }}#form" class="flex min-h-14 w-full items-center justify-center rounded-full bg-red px-8 text-xl font-bold text-white sm:w-auto">লিখুন</a>
                            <a href="{{ $waAsk }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-lg font-bold underline underline-offset-4">বন্ধুকে জিজ্ঞেস করুন (WhatsApp)</a>
                        </div>
                    @endif
                </section>
            @endif

            {{-- the open talk --}}
            <section id="khola" class="scroll-mt-24" aria-labelledby="khola-h">
                <h2 id="khola-h" class="mt-9 font-display text-3xl font-extrabold leading-tight">খোলা আড্ডা</h2>
                <p class="mt-1 text-lg">কোনো বিষয় নেই। চা, বৃষ্টি, আজ কী পড়লেন, কী রাঁধলেন: যা মনে আসে।</p>

                <div id="likhun" class="mt-4 scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4 sm:p-5">
                    @include('adda._write', ['action' => Url::to('/adda'), 'label' => $any ? 'কী বলতে চান?' : 'প্রথম কথাটি আপনার হোক।', 'button' => 'পাঠান', 'id' => 'adda-body', 'next' => '/adda/#likhun'])
                </div>

                <ul class="mt-2">
                    @foreach ($threads as $i => $t)
                        @php $desk = ! $t->user_id; @endphp
                        <li class="relative mt-5 rounded-[20px] border-[1.5px] border-navy p-4 {{ $desk ? 'bg-navy text-white' : $bubble[$i % 2] }}" data-adda-thread="{{ $t->id }}">
                            @include('adda._face', ['p' => $t])
                            @if ($t->pinned_until?->isFuture())<p class="mt-2 font-hand text-2xl leading-tight {{ $desk ? 'text-peach' : 'text-red' }}">লেখকের সঙ্গে প্রশ্নোত্তর</p>@endif
                            @include('adda._waiting', ['p' => $t])
                            <p class="mt-2 whitespace-pre-line break-words font-serif text-[19px] leading-[1.7]">{{ mb_strlen($t->body) > 420 ? rtrim(mb_substr($t->body, 0, 400)).'…' : $t->body }}</p>
                            @include('adda._about', ['p' => $t, 'dark' => $desk])
                            @foreach ($tails[$t->id] ?? [] as $r)
                                <div class="ms-4 mt-3 rounded-2xl border-[1.5px] border-navy bg-white p-3 text-navy">
                                    @include('adda._face', ['p' => $r])
                                    <p class="mt-1 whitespace-pre-line break-words font-serif text-[19px] leading-[1.7]">{{ mb_strlen($r->body) > 260 ? rtrim(mb_substr($r->body, 0, 240)).'…' : $r->body }}</p>
                                </div>
                            @endforeach
                            @if ($t->status === 'shown')
                                <div class="mt-2 flex flex-wrap items-center gap-x-3">
                                    <a href="{{ $t->url() }}{{ $t->replies_count > 2 ? '' : '#uttor' }}" class="inline-flex min-h-11 items-center text-[17px] font-bold underline underline-offset-4">{{ $t->replies_count > 2 ? Bn::num((string) $t->replies_count).'টি জবাব দেখুন' : 'জবাব দিন' }}</a>
                                    @include('adda._like', ['action' => Url::to('/adda/'.$t->id.'/bhalo'), 'count' => (int) $t->likes, 'on' => in_array($t->id, $liked, true), 'own' => $me && $t->user_id === $me->id, 'next' => '/adda/'.$t->id.'/', 'dark' => $desk])
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($threads->hasPages())
                    <nav aria-label="আরও কথা" class="mt-6 flex items-center justify-between gap-3">
                        @if ($threads->onFirstPage())<span></span>@else<a href="{{ $threads->previousPageUrl() }}#khola" class="flex min-h-12 items-center rounded-full border-2 border-navy bg-white px-5 text-lg font-bold">← নতুন কথা</a>@endif
                        @if ($threads->hasMorePages())<a href="{{ $threads->nextPageUrl() }}#khola" class="flex min-h-12 items-center rounded-full border-2 border-navy bg-white px-5 text-lg font-bold">আরও পুরোনো আড্ডা পড়ুন →</a>@endif
                    </nav>
                @endif
            </section>

            {{-- every post shown above has been screened; the advert has its own space, away from buttons --}}
            <x-ad-slot spot="list" :height="280" />

            @if ($best->isNotEmpty())
                <section class="mt-8 border-t-2 border-navy pt-5" aria-labelledby="best-h" data-adda-best>
                    <p class="font-hand text-2xl leading-tight text-red">গত সপ্তাহে সবচেয়ে ভালো লেগেছে</p>
                    <h2 id="best-h" class="sr-only">গত সপ্তাহের সেরা কথা</h2>
                    @foreach ($best as $b)
                        <a href="{{ $b->url() }}" class="mt-3 block border-s-[5px] border-red ps-4">
                            <span class="block font-serif text-xl leading-[1.7]">“{{ \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s+/u', ' ', $b->body)), 200) }}”</span>
                            <span class="block text-[17px] font-bold">— {{ $people[$b->user_id]['name'] ?? 'পাঠক' }} · ♥ {{ Bn::num((string) $b->likes) }}</span>
                        </a>
                    @endforeach
                </section>
            @endif

            {{-- while the room is new: what readers really said under pieces, each with its piece --}}
            @if ($fromPages->isNotEmpty())
                <section class="mt-8 border-t-2 border-navy pt-5" aria-labelledby="pages-h" data-adda-pages>
                    <h2 id="pages-h" class="font-display text-2xl font-extrabold">পত্রিকার পাতায় পাঠকেরা বলছেন</h2>
                    <p class="text-[17px] text-ink2">লেখার নিচে পাঠকদের মতামত থেকে নেওয়া।</p>
                    @foreach ($fromPages as $c)
                        <a href="{{ $c->post->url() }}#reactions" class="mt-3 block border-s-[5px] border-peach ps-4">
                            <span class="block font-serif text-xl leading-[1.7]">“{{ \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s+/u', ' ', $c->body)), 200) }}”</span>
                            <span class="block text-[17px] font-bold">— {{ $c->author_name }}, “{{ \Illuminate\Support\Str::limit($c->post->title, 50) }}” পড়ে</span>
                        </a>
                    @endforeach
                </section>
            @endif

            <p class="mt-8 text-[17px]">আড্ডার নিয়ম সহজ: ভদ্র ভাষা, নিজের কথা, কারও লেখা নকল নয়। প্রতিটি কথা প্রকাশের আগে দেখে নেওয়া হয়। <a href="{{ Url::to('/adda/niyom') }}" class="font-bold underline">সব নিয়ম</a> · <a href="{{ Url::to('/adda/niyom') }}#apotti" class="font-bold underline">আপত্তি জানান</a></p>
        </div>

        <aside class="hidden lg:block">
            <div class="sticky top-4">
                <h2 class="font-display text-2xl font-extrabold">আড্ডার ঘর</h2>
                @foreach ($rooms as [$href, $svg, $name, $line, $on])
                    <a href="{{ $href }}" class="mt-3 flex gap-3 rounded-2xl border-2 border-navy p-3 {{ $on ? 'bg-navy text-white' : 'bg-white hover:bg-peach-light' }}">
                        {!! $icon($svg) !!}<span><b class="block text-xl leading-tight">{{ $name }}</b><span class="block text-[17px] leading-snug">{{ $line }}</span></span>
                    </a>
                @endforeach
                <x-ad-slot spot="sidebar" :height="250" />
            </div>
        </aside>
    </div>
</x-layouts.app>
