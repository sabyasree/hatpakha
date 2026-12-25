{{-- লেখকের ঘর (D337; was the writer page of D59): each writer's page as their own little magazine ("ছোট কাগজ").
     Cover: the line they chose from their own piece (word for word), a taped photo, their name in both scripts, one
     honour stamp, one big button. Then four sections in one page, all sent by the server (the tabs are plain links):
     লেখা, জীবনপথ (built only from Hatpakha's records), বই ও তালিকা (their books and pieces elsewhere once an editor has
     looked; the list of pieces with ISSN and certificate codes), পরিচয়. Page 2 onwards shows only the list. Only the
     big line is hand-lettered and tilted; everything else is straight, 16px or more. --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    use App\Support\WriterHome;
    $avatar = $author->avatar_path;
    $links = array_filter((array) $author->links);
    $linkNames = ['website' => 'ওয়েবসাইট', 'facebook' => 'ফেসবুক', 'instagram' => 'ইনস্টাগ্রাম', 'x' => 'X', 'telegram' => 'টেলিগ্রাম'];
    $firstPage = $posts->currentPage() === 1;
    $home = ! $author->is_desk && $firstPage;
    $name = $author->publicName();
    $line = $home ? (string) $author->home_line : '';
    $linePost = $line !== '' ? $author->homeLinePost : null;
    if ($line !== '' && ! $linePost?->isLive()) { $line = ''; }   // a line whose piece is no longer out is not shown
    $words = $line !== '' ? preg_split('/\s+/u', $line) : [];
    $half = (int) ceil(count($words) / 2);
    $lineParts = count($words) > 3 ? [implode(' ', array_slice($words, 0, $half)), implode(' ', array_slice($words, $half))] : [$line];
    $night = $home && $author->home_look === 'night';
    $count = $story['count'] ?? $posts->total();
    $calendar = $author->bangla_date;
    // D340: the line takes its look from what the writer writes most; the cover carries the true marks of their years
    $lineStyle = WriterHome::lineStyle($sections->first()?->slug);
    $marks = $home ? WriterHome::marks($since, $calendar) : [];
    $share = $name.'-এর লেখা, হাতপাখায়: '.$author->shortUrl();
    $tabs = $home ? ['lekha' => 'লেখা', 'jibonpoth' => 'জীবনপথ', 'boi' => 'বই ও তালিকা', 'porichoy' => 'পরিচয়'] : [];
    // a single first step is not yet a road: জীবনপথ shows from the second event (or second issue) on (D343)
    if ($home && count($story['events']) < 2 && count($story['issues']) < 2) { unset($tabs['jibonpoth']); }
    if ($home && $books->isEmpty()) { $tabs['boi'] = 'তালিকা'; }
    $pinnedList = ($pinned ?? collect());
    $feature = $pinnedList->first();
    $featureLines = $feature ? array_slice(WriterHome::lines($feature), 0, 3) : [];
    $btn = 'flex min-h-12 items-center justify-center gap-2 border-2 border-navy bg-white px-2 text-center text-[0.95rem] font-bold leading-tight text-navy';
    $bell = '<svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>';
    // D343 (owner: "do best design for mobile and computer… awesome", mockups v2): the cover reads like a little
    // magazine's page about one writer. Name first; their line (or, before they choose one, the first sentence of their own
    // bio) as the epigraph; a polaroid of their photo with one honour seal; their years as a plain line between rules.
    $standfirst = '';
    if ($home && $line === '' && filled($author->bio)) {
        $standfirst = \Illuminate\Support\Str::limit(trim((preg_split('/(?<=[।?!.])\s+/u', trim(strip_tags((string) $author->bio))) ?: [''])[0]), 220);
    }
    $sinceAt = $since ? \Illuminate\Support\Carbon::parse($since) : null;
    $issueCount = count($story['issues'] ?? []);
    $photoNote = ! $home || ! $sinceAt ? '' : ($count === 1
        ? Bn::date($sinceAt).', প্রথম লেখা ছাপা হল'
        : Bn::year((int) $sinceAt->year).' থেকে লিখছেন, '.Bn::num((string) $count).'টি লেখা'.($issueCount ? ', '.Bn::num((string) $issueCount).'টি সংখ্যায়' : ''));
    $sealed = $home && $author->honour_label && mb_strlen($author->honour_label) <= 40;
    $stampLine = $marks;
    if ($home && ! $marks && $sinceAt) { $stampLine[] = 'হাতপাখায় নতুন কলম'; }
    // the big piece: the writer's own pick, else their newest (their first, when there is one)
    $autoFeature = ! $feature && $home && $posts->isNotEmpty() ? $posts->first() : null;
    $big = $feature ?? $autoFeature;
    $bigLines = $big ? array_slice(WriterHome::lines($big), 0, 4) : [];
    $bigPoem = $big?->isPoem() ?? false;
    $grouped = $posts->getCollection()->groupBy(fn ($p) => (int) $p->published_at?->timezone('Asia/Kolkata')->year);
    $recent = now()->subDays(30);
@endphp
<x-layouts.app :seo="$seo">
    <x-desk-edit :url="\App\Filament\Resources\Authors\AuthorResource::getUrl('edit', ['record' => $author], panel: 'desk')" label="লেখক সম্পাদনা" />
    <div @class(['ghor', 'ghor-night' => $night])>
    <section class="ghor-cover" aria-labelledby="writer-name">
        <div class="mx-auto max-w-[1120px] px-5 pb-9 sm:px-7">
            <p class="ghor-mast flex items-baseline justify-between gap-4 pt-5 text-[0.95rem] font-bold tracking-wide text-ink2"><span><b class="text-red">হাতপাখা</b> · লেখকের ঘর</span>@if (! $author->is_desk)<span class="hidden sm:inline" lang="en">{{ preg_replace('~^https?://~', '', $author->shortUrl()) }}</span>@endif</p>
            @if ($author->cover_path && $home)
                <picture class="mt-5 block">
                    @if ($w = \App\Support\ProfileImage::webp($author->cover_path))<source srcset="{{ $w }}" type="image/webp">@endif
                    <img src="{{ $author->cover_path }}" alt="" class="h-auto max-h-[22rem] w-full object-contain" fetchpriority="high">
                </picture>
            @endif

            <div class="relative pt-7 lg:min-h-[30rem] lg:pr-[22rem] lg:pt-10">
                {{-- the photo: a polaroid, a little tilted, with one strip of tape and (on a computer) the honour as a seal --}}
                <div class="ghor-pol-wrap float-right ml-4 w-[8.5rem] sm:w-44 lg:absolute lg:right-2 lg:top-8 lg:float-none lg:ml-0 lg:w-[18.5rem]">
                    <div class="ghor-pol">
                        <span class="ghor-pol-tape" aria-hidden="true"></span>
                        @if ($avatar)
                            <img src="{{ $avatar }}" alt="{{ $name }}-এর ছবি" class="aspect-[1/1.1] w-full object-cover">
                        @else
                            <span class="ghor-pol-init flex aspect-[1/1.1] w-full items-center justify-center font-serif font-extrabold text-sky-night" aria-hidden="true">{{ $author->initial() }}</span>
                        @endif
                        <p class="ghor-pol-cap hidden text-center font-hand text-[1.35rem] text-ink2 lg:block" aria-hidden="true">{{ $name }}</p>
                    </div>
                    @if ($sealed)<p class="ghor-seal hidden lg:flex">{{ $author->honour_label }}</p>@endif
                    @if ($photoNote)<p class="mt-4 hidden text-center font-serif text-[1.05rem] italic leading-snug text-sky-night lg:block ghor-soft">{{ $photoNote }}</p>@endif
                </div>

                <h1 id="writer-name" class="ghor-name relative inline-block max-w-[calc(100%-9.75rem)] font-display font-extrabold leading-[1.05] sm:max-w-[calc(100%-12.5rem)] lg:max-w-none {{ mb_strlen($name) > 14 ? 'text-[2.15rem] sm:text-5xl lg:text-[4.25rem]' : 'text-[2.7rem] sm:text-6xl lg:text-[5.25rem]' }}" style="font-stretch: 80%">{{ $name }}<svg class="ghor-under" viewBox="0 0 300 20" preserveAspectRatio="none" aria-hidden="true"><path d="M3 13 C60 5 120 17 180 10 S270 6 297 12" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/><path d="M40 17 C100 12 170 18 240 14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity=".55"/></svg></h1>
                <p class="ghor-soft mt-5 text-base font-semibold text-ink2">
                    @if ($latin)<span lang="en">{{ $latin }}</span>@endif
                    @if ($latin && $author->city) · @endif{{ $author->city }}
                    @if ($author->is_desk) পুরনো সংখ্যার যে লেখাগুলোর লেখকের নাম হারিয়ে গেছে
                    @elseif ($author->is_guest) {{ $latin || $author->city ? '·' : '' }} অতিথি লেখক @endif
                </p>
                @if ($stampLine || $author->honour_label)
                    <ul class="ghor-years-line mt-4 flex flex-col border-y border-current text-base font-bold text-ink2 sm:inline-flex sm:flex-row sm:flex-wrap" aria-label="হাতপাখায়">
                        @foreach ($stampLine as $mark)<li class="py-2">{{ $mark }}</li>@endforeach
                        @if ($author->honour_label)<li class="py-2 text-red {{ $sealed ? 'lg:hidden' : '' }}">{{ $author->honour_label }}</li>@endif
                    </ul>
                @endif

                @if ($line !== '')
                    <blockquote class="ghor-line-{{ $lineStyle }} clear-both mt-8 max-w-[700px]">
                        <p class="text-sm font-extrabold tracking-wider text-red ghor-kick">আমার লেখা থেকে</p>
                        @if ($lineStyle === 'story')
                            <p class="ghor-quote ghor-drop mt-2 font-serif text-[1.3rem] leading-[1.75] sm:text-[1.55rem]">{{ $line }}</p>
                        @elseif ($lineStyle === 'essay')
                            <p class="ghor-quote mt-2 font-serif text-[1.35rem] font-bold leading-[1.6] sm:text-[1.6rem]"><span class="ghor-mark" aria-hidden="true">“</span>{{ $line }}</p>
                        @else
                            <p class="ghor-quote mt-1 font-hand text-[1.95rem] leading-[1.3] text-red sm:text-[2.9rem]">@foreach ($lineParts as $part)<span>{{ $part }}</span>@endforeach</p>
                        @endif
                        <footer class="ghor-soft mt-2 text-base text-ink2">— <a href="{{ $linePost->url() }}" class="underline decoration-peach-deep underline-offset-4">“{{ $linePost->title }}”</a> {{ $linePost->section?->name_bn }} থেকে</footer>
                    </blockquote>
                @elseif ($standfirst !== '')
                    <div class="clear-both mt-8 max-w-[640px]">
                        <p class="text-sm font-extrabold tracking-wider text-red ghor-kick">নিজের কথায়</p>
                        <p class="ghor-quote mt-2 border-l-4 border-peach pl-4 font-serif text-[1.2rem] leading-[1.7] sm:text-2xl">{{ $standfirst }}</p>
                        <p class="ghor-soft mt-2 text-base text-ink2">— পরিচয় থেকে</p>
                    </div>
                @endif

                @if (! $author->is_desk)
                    <div class="clear-both mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-7 ghor-noprint">
                        @if ($isOwner)
                            <a href="{{ Url::to('/account/profile') }}#ghor" class="ghor-ticket flex min-h-[3.75rem] items-center justify-center gap-2 bg-red px-8 text-lg font-extrabold text-white">ঘর সাজান</a>
                        @else
                            @php
                                $following = auth()->check() && \Illuminate\Support\Facades\DB::table('follows')->where(['user_id' => auth()->id(), 'author_id' => $author->id])->exists();
                            @endphp
                            <form method="POST" action="{{ route('follow', $author) }}" data-toggle="follow">@csrf
                                @auth
                                    <button class="ghor-ticket flex min-h-[3.75rem] w-full items-center justify-center gap-2 px-8 text-lg font-extrabold {{ $following ? 'bg-sky-tint text-navy' : 'bg-red text-white' }}" aria-pressed="{{ $following ? 'true' : 'false' }}"
                                        data-on="✓ নতুন লেখা এলে জানাব" data-off="নতুন লেখা এলে জানান">{!! $bell !!}<span>{{ $following ? '✓ নতুন লেখা এলে জানাব' : 'নতুন লেখা এলে জানান' }}</span></button>
                                @else
                                    <a href="{{ Url::to('/login') }}?next={{ rawurlencode(parse_url($author->url(), PHP_URL_PATH)) }}" class="ghor-ticket flex min-h-[3.75rem] items-center justify-center gap-2 bg-red px-8 text-lg font-extrabold text-white">{!! $bell !!} নতুন লেখা এলে জানান</a>
                                @endauth
                            </form>
                        @endif
                        <a href="https://wa.me/?text={{ rawurlencode($share) }}" rel="noopener" target="_blank" class="ghor-share"><svg class="h-5 w-5 flex-none" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.8-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg><span>হোয়াটসঅ্যাপে পাঠান</span></a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($author->url()) }}" rel="noopener" target="_blank" class="ghor-share"><svg class="h-5 w-5 flex-none" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 22v-8h2.7l.4-3.2h-3.1V8.8c0-.9.3-1.5 1.6-1.5h1.7V4.4a22 22 0 0 0-2.5-.1c-2.4 0-4.1 1.5-4.1 4.2v2.3H7.5V14h2.7v8h3.3Z"/></svg><span>ফেসবুকে দিন</span></a>
                    </div>
                    <p class="ghor-soft mt-4 flex flex-wrap items-center gap-x-3 text-base text-ink2 ghor-noprint">ঠিকানা: <b class="break-words text-navy ghor-addr" lang="en">{!! str_replace('/@', '/<wbr>@', e(preg_replace('~^https?://~', '', $author->shortUrl()))) !!}</b>
                        <button type="button" class="inline-flex min-h-11 items-center px-1 font-extrabold text-red underline underline-offset-4" data-copy="{{ $author->shortUrl() }}" data-done="কপি হল">কপি</button></p>
                    @unless ($isOwner)<div class="mt-2 ghor-noprint"><x-push-button :topic="'author:'.$author->id" off="🔔 ফোনেও জানান" on="✓ ফোনেও জানাব" :small="true" /></div>@endunless
                @endif
            </div>
        </div>
    </section>
    </div>

    @if ($tabs)
        <nav aria-label="লেখকের ঘরে" class="sticky top-0 z-20 border-y-2 border-navy bg-paper ghor-noprint">
            <ul class="mx-auto flex max-w-[1120px] gap-6 overflow-x-auto px-5 sm:gap-9 sm:px-7">
                @foreach ($tabs as $id => $label)
                    <li><a href="#{{ $id }}" class="ghor-tab flex min-h-[3.25rem] items-center whitespace-nowrap text-[1.05rem] font-extrabold" data-ghor-tab>{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
    @endif

    <div @class(['mx-auto max-w-[1120px] px-5 pb-6 sm:px-7', 'lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] lg:gap-16' => $firstPage])>
        {{-- ===== লেখা: the big piece, then the contents page ===== --}}
        <section id="lekha" class="scroll-mt-16 pt-9" aria-labelledby="lekha-h">
            <h2 id="lekha-h" class="sr-only">লেখা</h2>
            @if ($big && $firstPage)
                @if ($feature)<section data-pinned aria-labelledby="pinned-h">@else<div>@endif
                <p id="pinned-h" class="text-sm font-extrabold tracking-wider text-red">{{ $feature ? 'নির্বাচিত লেখা' : ($count === 1 ? 'প্রথম লেখা' : 'নতুন লেখা') }}</p>
                <article class="mt-3 grid gap-5 sm:grid-cols-[minmax(0,17rem)_1fr] sm:gap-8">
                    <a href="{{ $big->url() }}" class="ghor-art block" aria-hidden="true" tabindex="-1"><x-title-card :post="$big" /></a>
                    <div>
                        <h3 class="font-serif text-[1.9rem] font-extrabold leading-tight sm:text-[2.4rem]"><a href="{{ $big->url() }}" class="hover:text-red">{{ $big->title }}</a></h3>
                        <p class="mt-1 text-base font-semibold text-ink2">{{ $big->section?->name_bn }}@if ($big->issue && $big->issue->isLive()) · {{ $big->issue->title }}@endif · {{ Bn::date($big->published_at) }}</p>
                        @if ($bigLines)
                            @if ($bigPoem)
                                <p class="mt-4 font-serif text-lg leading-[1.9] sm:text-[1.25rem]">@foreach ($bigLines as $fl){{ $fl }}@if (! $loop->last)<br>@endif @endforeach</p>
                            @else
                                <p class="ghor-drop mt-4 font-serif text-lg leading-[1.85] sm:text-[1.2rem]">{{ \Illuminate\Support\Str::limit(implode(' ', array_slice($bigLines, 0, 2)), 260) }}</p>
                            @endif
                        @endif
                        <a href="{{ $big->url() }}" class="mt-3 inline-flex min-h-11 items-center border-b-2 border-red font-extrabold text-red">পুরোটা পড়ুন →</a>
                    </div>
                </article>
                @if ($feature && $pinnedList->count() > 1)
                    <ul class="mt-5 divide-y divide-rule border-y border-rule">
                        @foreach ($pinnedList->slice(1) as $p)
                            <li><a href="{{ $p->url() }}" class="flex min-h-14 items-center justify-between gap-3 py-2 font-serif text-lg font-bold hover:text-red">{{ $p->title }} <span class="font-sans text-base font-semibold text-ink2">{{ $p->section?->name_bn }} · {{ Bn::year((int) $p->published_at->year) }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
                @if ($feature)</section>@else</div>@endif
            @endif

            {{-- সূচিপত্র: the writer's pieces as a printed issue's contents page --}}
            <div @class(['mt-14' => $big && $firstPage])>
                <p class="ghor-toc-h text-center font-serif text-[1.7rem] font-extrabold">সূচিপত্র<span class="mt-1 block font-sans text-base font-semibold text-ink2">{{ Bn::num((string) $posts->total()) }}টি লেখা@if ($posts->total() > 1) · নতুন থেকে পুরোনো@endif</span></p>
                @php $row = 0; @endphp
                @foreach ($grouped as $year => $list)
                    <p class="mt-7 font-hand text-[1.85rem] text-red">{{ $year ? Bn::year($year) : '' }}</p>
                    <ul class="divide-y divide-rule border-b border-rule">
                        @foreach ($list as $p)
                            @php $row++; $isNew = $p->published_at && $p->published_at->gte($recent); @endphp
                            <li>
                                <a href="{{ $p->url() }}" class="ghor-toc flex flex-wrap items-baseline gap-x-3 py-3 hover:text-red">
                                    <span class="font-serif text-lg font-bold leading-snug sm:text-[1.3rem]">{{ $p->title }}@if ($isNew)<span class="ghor-new ml-2 text-base font-extrabold text-red">নতুন</span>@endif</span>
                                    <span class="ghor-dots hidden flex-1 sm:block" aria-hidden="true"></span>
                                    <span class="w-full text-base font-semibold text-ink2 sm:w-auto">{{ $p->section?->name_bn }} · {{ Bn::date($p->published_at) }}</span>
                                    @if ($isNew && ($first = WriterHome::lines($p)[0] ?? null))<span class="basis-full font-serif text-base text-ink2">{{ \Illuminate\Support\Str::limit($first, 90) }}</span>@endif
                                </a>
                            </li>
                            @if ($row % 6 === 0 && $posts->count() - $row > 2)<li class="list-none"><x-ad-slot spot="list" :height="250" /></li>@endif {{-- D167 --}}
                        @endforeach
                    </ul>
                @endforeach
                @if ($posts->count() >= 3)<x-ad-slot spot="list" :height="250" />@endif   {{-- D361 (B3): from 3 pieces (was 6); fewer is a thin page, no ad --}}
                <div class="mt-8">{{ $posts->links('pagination.hatpakha') }}</div>
                {{-- Part D: a writer of children's pieces: one quiet line to the children's door --}}
                @if (($kidsHub = \App\Support\PieceEnd::kidsHub()) && $posts->getCollection()->contains(fn ($p) => $p->isKids()))
                    <p class="mt-6 text-lg" data-kids-line>ছোটদের জন্য আরও: <a href="{{ $kidsHub }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">ছড়া, বাংলা শেখা আর ছাপার পাতা →</a></p>
                @endif
            </div>
        </section>

        @if ($firstPage)
        <aside class="pt-4 lg:pt-9">
        @if (isset($tabs['jibonpoth']))
            {{-- ===== জীবনপথ ===== --}}
            <section id="jibonpoth" class="mt-10 scroll-mt-16 lg:mt-0" aria-labelledby="jibonpoth-h">
                <h2 id="jibonpoth-h" class="ghor-side-h">জীবনপথ</h2>
                <ol class="ghor-thread relative mt-4 space-y-5 pl-7">
                    @foreach ($story['events'] as $e)
                        @php
                            $at = \Illuminate\Support\Carbon::parse($e['at']);
                            $bnDate = $e['kind'] === 'start' ? WriterHome::banglaDate($calendar, $at) : null;
                            $momentText = $e['text'].($e['title'] ? ': “'.$e['title'].'”' : '').' · '.$name.' · '.$author->shortUrl();
                        @endphp
                        <li class="relative" data-moment="{{ $e['kind'] }}">
                            <span class="absolute -left-[2.05rem] top-1.5 h-3 w-3 rounded-full ring-4 ring-paper {{ $e['kind'] === 'honour' ? 'bg-navy' : 'bg-red' }}" aria-hidden="true"></span>
                            @if ($e['kind'] === 'start')
                                <p class="text-base font-bold text-ink2">যাত্রা শুরু · {{ Bn::date($at) }}, {{ ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'][$at->dayOfWeek] }}@if ($bnDate) · {{ $bnDate }}@endif</p>
                                <p class="text-lg font-semibold leading-snug">{{ $e['text'] }}: @if ($e['url'])<a href="{{ $e['url'] }}" class="font-serif underline underline-offset-4">“{{ $e['title'] }}”</a>@else <span class="font-serif">“{{ $e['title'] }}”</span>@endif</p>
                            @else
                                <p class="text-base font-bold text-ink2">{{ $e['kind'] === 'years' ? Bn::date($at) : WriterHome::month($e['at']) }}</p>
                                <p class="text-lg font-semibold leading-snug {{ $e['kind'] === 'honour' ? 'text-red-dark' : '' }}">{{ $e['text'] }}@if ($e['title']): @if ($e['url'])<a href="{{ $e['url'] }}" class="font-serif underline-offset-4 hover:underline">“{{ $e['title'] }}”</a>@else <span class="font-serif">“{{ $e['title'] }}”</span>@endif @endif</p>
                                @if ($e['kind'] === 'honour' && $author->honour_note && $e['text'] === $author->honour_label)
                                    <p class="mt-1 text-base text-ink2">সম্পাদকমণ্ডলী লিখেছেন: “{{ $author->honour_note }}”</p>
                                @endif
                            @endif
                            @if ($isOwner && in_array($e['kind'], ['honour', 'count', 'years', 'choice', 'start'], true))
                                <a href="https://wa.me/?text={{ rawurlencode($momentText) }}" rel="noopener" target="_blank" class="mt-1 inline-flex min-h-11 items-center gap-2 text-base font-extrabold underline underline-offset-4 ghor-noprint">এই খবরটা শেয়ার করুন <span class="font-semibold text-ink2 no-underline">(শুধু আপনি দেখছেন)</span></a>
                            @endif
                        </li>
                    @endforeach
                </ol>
                @if ($story['issues'])
                    <h3 class="mt-7 text-base font-extrabold">যে সংখ্যাগুলোয় লেখা আছে</h3>
                    <ul class="mt-2 divide-y divide-rule border-y border-rule">
                        @foreach ($story['issues'] as $i => $iss)
                            <li @if ($i >= 6) data-more-issue hidden @endif><a href="{{ $iss['url'] }}" class="flex min-h-12 items-center justify-between gap-3 py-2 font-bold hover:text-red"><span>{{ $iss['title'] }}</span>@if ($iss['at'])<span class="text-base font-semibold text-ink2">{{ WriterHome::month($iss['at'].'-01') }}</span>@endif</a></li>
                        @endforeach
                    </ul>
                    @if (count($story['issues']) > 6)
                        <button type="button" class="mt-2 flex min-h-12 w-full items-center justify-center border-2 border-navy bg-white font-extrabold ghor-noprint" data-show-issues>সব {{ Bn::num((string) count($story['issues'])) }}টি সংখ্যা দেখুন</button>
                    @endif
                @endif
            </section>
        @endif

        @if ($home)
            {{-- ===== বই ও তালিকা ===== --}}
            <section id="boi" class="mt-12 scroll-mt-16 {{ isset($tabs['jibonpoth']) ? '' : 'lg:mt-0' }}" aria-labelledby="boi-h">
                <h2 id="boi-h" class="ghor-side-h">{{ $books->isNotEmpty() ? 'বই ও তালিকা' : 'প্রকাশিত লেখার তালিকা' }}</h2>
                @if ($citations)
                    @php $certCount = collect($citations)->whereNotNull('cert')->count(); @endphp
                    <div class="relative mt-4 border-t-4 border-red bg-peach-light p-4" data-ghor-list>
                        <svg class="absolute right-3 top-3 w-14 -rotate-6 opacity-90" viewBox="0 0 100 100" aria-hidden="true"><defs><path id="seal-c" d="M50 50 m-36 0 a36 36 0 1 1 72 0 a36 36 0 1 1 -72 0"/></defs><circle cx="50" cy="50" r="46" fill="none" stroke="#13212C" stroke-width="2.5"/><circle cx="50" cy="50" r="27" fill="none" stroke="#13212C" stroke-width="1.5"/><text font-size="10.5" font-weight="800" fill="#13212C"><textPath href="#seal-c">হাতপাখা যাচাই করেছে · ISSN {{ WriterHome::ISSN }} ·</textPath></text><text x="50" y="56" text-anchor="middle" font-size="15" font-weight="800" fill="#CB1B32">যাচাই</text></svg>
                        <p class="pr-16 text-lg font-extrabold">{{ Bn::num((string) count($citations)) }}টি লেখা @if ($certCount)· {{ Bn::num((string) $certCount) }}টি লেখার যাচাই-পত্র @endif</p>
                        <p class="pr-16 text-base text-ink2">ISSN {{ WriterHome::ISSN }} · চাকরি, বায়োডেটা বা পুরস্কারের আবেদনে দিন। যেগুলো লাগবে টিক দিন।</p>
                        <ul class="mt-2 divide-y divide-dotted divide-peach-deep">
                            @foreach ($citations as $i => $c)
                                <li @if ($i >= 5) data-more-cite hidden @endif data-cite data-bn="{{ $c['bn'] }}" data-en="{{ $c['en'] }}" data-url="{{ $c['url'] }}">
                                    <label class="flex min-h-11 cursor-pointer gap-3 py-3"><input type="checkbox" @checked($i < 5) aria-label="এই লেখাটি নিন" class="mt-1 h-6 w-6 flex-none accent-red">
                                    <span><span class="font-serif text-base leading-relaxed" data-text>{{ $c['bn'] }}</span>
                                        <a href="{{ $c['url'] }}" class="block break-all text-base font-bold text-sky-night" lang="en">{{ preg_replace('~^https?://~', '', urldecode($c['url'])) }}</a>
                                        @if ($c['cert'])<a href="{{ Url::to('/certificate/'.$c['cert']) }}" class="block text-base font-bold text-sky-night">যাচাই-পত্র {{ $c['cert'] }}</a>@endif</span></label>
                                </li>
                            @endforeach
                        </ul>
                        @if (count($citations) > 5)<button type="button" class="mt-2 flex min-h-12 w-full items-center justify-center border-2 border-navy bg-white font-extrabold ghor-noprint" data-show-cites>সব {{ Bn::num((string) count($citations)) }}টি লেখা দেখুন</button>@endif
                        <div class="mt-3 flex flex-wrap items-center gap-x-5 ghor-noprint">
                            <button type="button" class="mb-1 min-h-[3.1rem] w-full bg-red px-3 font-extrabold text-white" data-ghor-copy data-label=":nটি কপি করুন" data-done="কপি হল">টিক দেওয়াগুলো কপি করুন</button>
                            <button type="button" class="min-h-11 font-extrabold underline underline-offset-4" data-ghor-lang aria-pressed="false" data-to-en="English version" data-to-bn="বাংলায় দেখুন">English version</button>
                            <a href="{{ Url::to('/lekhok-porichiti/'.rawurlencode($author->slug)) }}" class="inline-flex min-h-11 items-center font-extrabold underline underline-offset-4" data-porichiti>ছাপুন বা PDF</a>
                            <a href="{{ Url::to('/lekhok-porichiti/'.rawurlencode($author->slug).'/card') }}" class="inline-flex min-h-11 items-center font-extrabold underline underline-offset-4">ভিজিটিং কার্ড</a>
                        </div>
                    </div>
                @endif

                @if ($books->isNotEmpty())
                    <h3 class="mt-8 text-base font-extrabold">আমার বই</h3>
                    <ul class="mt-3 space-y-5">
                        @foreach ($books as $b)
                            <li class="flex gap-4">
                                @if ($b->cover_path)
                                    <img src="{{ $b->cover_path }}" alt="‘{{ $b->title }}’ বইয়ের মলাট" class="aspect-[2/3] w-24 flex-none object-cover shadow-[3px_4px_0_rgba(19,33,44,.18)]" loading="lazy">
                                @else
                                    <div class="flex aspect-[2/3] w-24 flex-none flex-col justify-between bg-sky-night p-2 font-serif text-base font-extrabold leading-snug text-peach-light shadow-[inset_6px_0_0_rgba(255,255,255,.12),3px_4px_0_rgba(19,33,44,.2)]">{{ $b->title }}<span class="font-sans text-sm font-bold opacity-80">{{ $name }}</span></div>
                                @endif
                                <div>
                                    <p class="font-serif text-lg font-extrabold leading-snug">{{ $b->title }}</p>
                                    <p class="text-base text-ink2">{{ collect([$b->kind, $b->publisher, $b->place, $b->year ? Bn::num((string) $b->year) : null])->filter()->implode(' · ') }}</p>
                                    @foreach ((array) $b->links as $l)
                                        <a href="{{ $l['url'] }}" rel="nofollow noopener ugc sponsored" target="_blank" class="mr-3 inline-flex min-h-11 items-center font-extrabold underline underline-offset-4">{{ $l['label'] }} ↗</a>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-base text-ink2">বইয়ের তথ্য লেখকের দেওয়া।</p>
                @endif

                @if ($elsewhere->isNotEmpty())
                    <h3 class="mt-8 text-base font-extrabold">অন্যত্র প্রকাশিত</h3>
                    <ul class="mt-2 divide-y divide-rule border-y border-rule">
                        @foreach ($elsewhere as $e)
                            <li class="py-3">
                                <p class="font-serif text-lg font-bold">@if ($e->link)<a href="{{ $e->link }}" rel="nofollow noopener ugc" target="_blank" class="underline-offset-4 hover:underline">“{{ $e->title }}” ↗</a>@else “{{ $e->title }}”@endif</p>
                                <p class="text-base text-ink2">{{ collect([$e->magazine, $e->place, $e->year ? Bn::num((string) $e->year) : null])->filter()->implode(' · ') }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-base text-ink2">লেখকের দেওয়া তথ্য।</p>
                @endif
                @if ($books->isEmpty() && ! $citations && $elsewhere->isEmpty())
                    <p class="mt-3 text-ink2">এখনও কিছু যোগ হয়নি।</p>
                @endif
            </section>
        @endif

            {{-- ===== পরিচয় ===== --}}
            <section id="porichoy" class="mt-12 scroll-mt-16 {{ $home ? '' : 'lg:mt-0' }}" aria-labelledby="porichoy-h">
                <h2 id="porichoy-h" class="ghor-side-h">পরিচয়</h2>
                <p class="mt-3 text-base text-ink2">
                    @if ($author->is_desk) পুরনো সংখ্যার যে লেখাগুলোর লেখকের নাম হারিয়ে গেছে @elseif ($author->is_guest) অতিথি লেখক @else হাতপাখার লেখক @endif
                    · {{ Bn::num((string) $posts->total()) }}টি লেখা
                    @if ($author->followers_count) · {{ Bn::num((string) $author->followers_count) }} জন অনুসরণ করেন@endif
                    @if ($since) · {{ Bn::year((int) \Illuminate\Support\Carbon::parse($since)->year) }} থেকে@endif
                </p>
                @if ($author->bio)
                    @if (mb_strlen($author->bio) > 600)
                        {{-- a long bio from before the 500-letter limit: the start, the rest one tap away --}}
                        <p class="mt-3 whitespace-pre-line font-serif text-[1.05rem] leading-[1.8]">{{ \Illuminate\Support\Str::limit($author->bio, 480) }}</p>
                        <details><summary class="inline-flex min-h-11 cursor-pointer items-center font-bold text-red underline">আরও পড়ুন</summary>
                            <p class="whitespace-pre-line font-serif text-[1.05rem] leading-[1.8]">{{ $author->bio }}</p></details>
                    @else
                        <p class="mt-3 whitespace-pre-line font-serif text-[1.05rem] leading-[1.8]">{{ $author->bio }}</p>
                    @endif
                @endif
                @if ($author->honour_note)
                    <figure class="mt-5 border-l-4 border-red bg-white p-4">
                        <blockquote class="font-serif text-lg leading-relaxed">“{{ $author->honour_note }}”</blockquote>
                        <figcaption class="mt-2 text-base font-bold text-ink2">— হাতপাখার সম্পাদকমণ্ডলী @if ($author->honoured_at)· {{ Bn::date($author->honoured_at) }}@endif</figcaption>
                    </figure>
                @endif
                @if ($sections->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1" aria-label="যে বিভাগে লেখেন">
                        @foreach ($sections as $s)
                            <li><a href="{{ Url::to('/category/'.$s->slug) }}" class="inline-flex min-h-11 items-center text-base font-bold underline decoration-peach-deep decoration-2 underline-offset-4 hover:text-red">{{ $s->name }} <span class="ml-1 text-ink2">{{ Bn::num((string) $s->n) }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
                @if ($links)
                    <ul class="mt-2 flex flex-wrap gap-x-5" aria-label="লেখকের লিংক">
                        @foreach ($links as $k => $u)
                            @if (isset($linkNames[$k]) && str_starts_with($u, 'https://'))
                                <li><a href="{{ $u }}" rel="nofollow noopener ugc me" target="_blank" class="inline-flex min-h-11 items-center font-extrabold underline underline-offset-4">{{ $linkNames[$k] }} ↗</a></li>
                            @endif
                        @endforeach
                    </ul>
                @endif
                @foreach (\App\Models\Post::published()->whereNotNull('readers_choice')->whereHas('authors', fn ($q) => $q->whereKey($author->id))->orderByDesc('readers_choice')->limit(6)->get() as $won)
                    <a href="{{ $won->url() }}" class="mt-3 mr-1 inline-flex min-h-11 items-center gap-2 rounded-full bg-navy px-3 py-1 font-extrabold text-white">♥ পাঠকের পছন্দ · {{ \App\Support\Feelings::monthLabel($won->readers_choice) }}</a>
                @endforeach
                @if ($author->is_guest && ! $author->is_desk && ! $author->claimed_at)
                    <div class="mt-6 rounded-2xl bg-peach-light p-5"><div class="text-lg font-extrabold">এই প্রোফাইল কি আপনার?</div>
                        <p class="mt-1 text-ink2">ছবি আর পরিচিতি যোগ করতে <a href="{{ Url::to('/contact-us') }}" class="font-bold underline">আমাদের জানান</a>; যাচাই করে প্রোফাইলটি আপনার অ্যাকাউন্টে জুড়ে দেওয়া হবে।</p></div>
                @endif
                {{-- D243: the games' titles this writer holds --}}
                @if ($author->user && ($gt = \App\Support\GameTitles::of($author->user)) && ($gt['years'] || $gt['months']))
                    <ul class="mt-5 flex flex-wrap gap-4" aria-label="খেলার খেতাব">
                        @if ($gt['multi'])<li class="flex w-24 flex-col items-center text-center">{!! \App\Support\GameTitles::svg('multi', 1, 84, 'সেরা', count($gt['years'])) !!}<span class="mt-1 text-base font-bold leading-tight">{{ $gt['multi'] }}</span></li>
                        @elseif ($gt['years'])<li class="flex w-24 flex-col items-center text-center">{!! \App\Support\GameTitles::svg('year', 1, 84, Bn::year((int) end($gt['years']))) !!}<span class="mt-1 text-base font-bold leading-tight">খেলায় বছরের সেরা</span></li>@endif
                        @if ($gt['months'])<li class="flex w-24 flex-col items-center text-center">{!! \App\Support\GameTitles::svg('month', 1, 84, 'সেরা', count($gt['months'])) !!}<span class="mt-1 text-base font-bold leading-tight">খেলায় মাসের সেরা</span></li>@endif
                    </ul>
                @endif
                {{-- D178: the badges this writer has earned on Hatpakha --}}
                @if ($author->user && ($earned = \App\Support\Badges::earned($author->user)))
                    <ul class="mt-5 flex flex-wrap gap-4" aria-label="হাতপাখার ব্যাজ">
                        @foreach ($earned as $b)
                            <li class="flex w-24 flex-col items-center text-center" title="{{ Bn::num((string) $b['count']).(str_starts_with($b['unit'], 'টি') ? '' : ' ').$b['unit'] }}">{!! \App\Support\Badges::medalSvg($b['key'], $b['tier'], 96) !!}<span class="mt-1 text-base font-bold leading-tight">{{ $b['name'] }}<span class="block font-medium text-ink2">{{ $b['tierName'] }}</span></span></li>
                        @endforeach
                    </ul>
                @endif
                @if (! $author->is_desk && $posts->total() > 0)
                    <p class="mt-5 ghor-noprint"><a href="{{ Url::to('/lekhok-porichiti/'.rawurlencode($author->slug)) }}" class="inline-flex min-h-11 items-center font-extrabold underline underline-offset-4">লেখক-পরিচিতি (PDF) →</a></p>
                @endif
            </section>
        </aside>
        @endif
    </div>
    <script src="{{ asset('js/hp-ghor.js') }}?v=3" defer></script>
</x-layouts.app>
