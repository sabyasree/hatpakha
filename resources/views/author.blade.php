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
    $linkNames = ['website' => 'ওয়েবসাইট', 'facebook' => 'ফেসবুক', 'instagram' => 'ইনস্টাগ্রাম'];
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
    if ($home && ! $story['events'] && ! $story['issues']) { unset($tabs['jibonpoth']); }
    $pinnedList = ($pinned ?? collect());
    $feature = $pinnedList->first();
    $featureLines = $feature ? array_slice(WriterHome::lines($feature), 0, 3) : [];
    $btn = 'flex min-h-12 items-center justify-center gap-2 border-2 border-navy bg-white px-2 text-center text-[0.95rem] font-bold leading-tight text-navy';
    $bell = '<svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>';
@endphp
<x-layouts.app :seo="$seo">
    <x-desk-edit :url="\App\Filament\Resources\Authors\AuthorResource::getUrl('edit', ['record' => $author], panel: 'desk')" label="লেখক সম্পাদনা" />
    <div @class(['ghor', 'ghor-night' => $night])>
    <section class="ghor-cover" aria-labelledby="writer-name">
        <div class="mx-auto max-w-[1100px] px-5 pb-8 pt-5">
            @if ($author->cover_path && $home)
                <picture class="mb-4 block">
                    @if ($w = \App\Support\ProfileImage::webp($author->cover_path))<source srcset="{{ $w }}" type="image/webp">@endif
                    <img src="{{ $author->cover_path }}" alt="" class="h-24 w-full rounded-xl object-cover sm:h-36" fetchpriority="high">
                </picture>
            @endif
            <p class="ghor-issue ghor-soft py-1 text-[0.95rem] font-semibold text-ink2">
                লেখকের ঘর
                @if ($since) · প্রথম লেখা {{ Bn::year((int) \Illuminate\Support\Carbon::parse($since)->year) }}@endif
                · {{ Bn::num((string) $count) }}টি লেখা
            </p>

            @if ($line !== '')
                <blockquote class="ghor-line-{{ $lineStyle }} mt-5 max-w-[760px]">
                    @if ($lineStyle === 'story')
                        <p class="ghor-quote ghor-drop font-serif text-[1.35rem] leading-[1.75] sm:text-[1.6rem]">{{ $line }}</p>
                    @elseif ($lineStyle === 'essay')
                        <p class="ghor-quote font-serif text-[1.45rem] font-bold leading-[1.6] sm:text-[1.75rem]"><span class="ghor-mark" aria-hidden="true">“</span>{{ $line }}</p>
                    @else
                        <p class="ghor-quote font-hand text-[2rem] leading-[1.3] text-red sm:text-[2.6rem]">@foreach ($lineParts as $part)<span>{{ $part }}</span>@endforeach</p>
                    @endif
                    <footer class="ghor-soft mt-2 text-[0.95rem] text-ink2">— <a href="{{ $linePost->url() }}" class="underline-offset-4 hover:underline">“{{ $linePost->title }}”</a> {{ $linePost->section?->name_bn }} থেকে</footer>
                </blockquote>
            @endif

            <div class="mt-7 flex flex-wrap items-end gap-x-2 gap-y-4">
                <div class="ghor-photo w-28 flex-none sm:w-32">
                    @if ($avatar)
                        <img src="{{ $avatar }}" alt="{{ $name }}-এর ছবি" class="aspect-square w-full object-cover">
                    @else
                        <span class="flex aspect-square w-full items-center justify-center bg-peach pt-2 font-hand text-6xl text-navy" aria-hidden="true">{{ $author->initial() }}</span>
                    @endif
                </div>
                <div class="min-w-[12rem] flex-1">
                    <h1 id="writer-name" class="ghor-name inline font-display text-[2.1rem] font-extrabold leading-tight sm:text-5xl" style="font-stretch: 80%">{{ $name }}</h1>
                    <p class="ghor-soft mt-1 text-base text-ink2">
                        @if ($latin)<span lang="en">{{ $latin }}</span>@endif
                        @if ($latin && $author->city) · @endif{{ $author->city }}
                        @if ($author->is_desk) পুরনো সংখ্যার যে লেখাগুলোর লেখকের নাম হারিয়ে গেছে
                        @elseif ($author->is_guest) {{ $latin || $author->city ? '·' : '' }} অতিথি লেখক @endif
                    </p>
                </div>
            </div>
            @if ($author->honour_label || $marks)
                <div class="mt-5 flex flex-wrap items-center gap-3">
                    @if ($author->honour_label)<p class="ghor-stamp inline-block -rotate-2 px-3 py-1 text-base font-extrabold text-red-dark {{ $night ? '!text-peach' : '' }}">{{ $author->honour_label }}</p>@endif
                    @foreach ($marks as $i => $mark)<p class="ghor-years inline-block px-3 py-1 text-base font-extrabold {{ $i % 2 ? 'rotate-1' : '-rotate-1' }}">{{ $mark }}</p>@endforeach
                </div>
            @endif

            @if (! $author->is_desk)
                <div class="mt-6 max-w-[560px] ghor-noprint">
                    @if ($isOwner)
                        <a href="{{ Url::to('/account/profile') }}#ghor" class="ghor-ticket flex min-h-14 items-center justify-center gap-2 bg-red px-6 text-lg font-extrabold text-white">ঘর সাজান</a>
                    @else
                        @php
                            $following = auth()->check() && \Illuminate\Support\Facades\DB::table('follows')->where(['user_id' => auth()->id(), 'author_id' => $author->id])->exists();
                        @endphp
                        <form method="POST" action="{{ route('follow', $author) }}" data-toggle="follow">@csrf
                            @auth
                                <button class="ghor-ticket flex min-h-14 w-full items-center justify-center gap-2 px-6 text-lg font-extrabold {{ $following ? 'bg-sky-tint text-navy' : 'bg-red text-white' }}" aria-pressed="{{ $following ? 'true' : 'false' }}"
                                    data-on="✓ নতুন লেখা এলে জানাব" data-off="নতুন লেখা এলে জানান">{!! $bell !!}<span>{{ $following ? '✓ নতুন লেখা এলে জানাব' : 'নতুন লেখা এলে জানান' }}</span></button>
                            @else
                                <a href="{{ Url::to('/login') }}?next={{ rawurlencode(parse_url($author->url(), PHP_URL_PATH)) }}" class="ghor-ticket flex min-h-14 items-center justify-center gap-2 bg-red px-6 text-lg font-extrabold text-white">{!! $bell !!} নতুন লেখা এলে জানান</a>
                            @endauth
                        </form>
                    @endif
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <a href="https://wa.me/?text={{ rawurlencode($share) }}" rel="noopener" target="_blank" class="{{ $btn }}"><svg class="h-5 w-5 flex-none" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.8-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg><span>হোয়াটসঅ্যাপে পাঠান</span></a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($author->url()) }}" rel="noopener" target="_blank" class="{{ $btn }}"><svg class="h-5 w-5 flex-none" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 22v-8h2.7l.4-3.2h-3.1V8.8c0-.9.3-1.5 1.6-1.5h1.7V4.4a22 22 0 0 0-2.5-.1c-2.4 0-4.1 1.5-4.1 4.2v2.3H7.5V14h2.7v8h3.3Z"/></svg><span>ফেসবুকে দিন</span></a>
                    </div>
                    <div class="mt-3 flex min-h-12 items-stretch border-[1.5px] border-dashed border-peach-deep bg-white text-navy">
                        <span class="flex min-w-0 flex-1 items-center break-words px-3 text-base font-bold" lang="en">{!! str_replace('/@', '/<wbr>@', e(preg_replace('~^https?://~', '', $author->shortUrl()))) !!}</span>
                        <button type="button" class="min-h-12 border-l-[1.5px] border-dashed border-peach-deep px-4 font-bold" data-copy="{{ $author->shortUrl() }}" data-done="কপি হল">ঠিকানা কপি</button>
                    </div>
                    @unless ($isOwner)<div class="mt-3"><x-push-button :topic="'author:'.$author->id" off="🔔 ফোনেও জানান" on="✓ ফোনেও জানাব" :small="true" /></div>@endunless
                </div>
            @endif
        </div>
    </section>
    </div>

    @if ($tabs)
        <nav aria-label="লেখকের ঘরে" class="sticky top-0 z-20 border-b-2 border-navy bg-paper ghor-noprint">
            <ul class="mx-auto flex max-w-[1100px] gap-1 overflow-x-auto px-2 pt-2">
                @foreach ($tabs as $id => $label)
                    <li><a href="#{{ $id }}" class="flex min-h-12 items-center whitespace-nowrap rounded-t-lg border-[1.5px] border-b-0 border-navy bg-white px-3 text-[0.95rem] font-extrabold hover:bg-peach-light aria-[current=true]:bg-navy aria-[current=true]:text-white" data-ghor-tab>{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
    @endif

    <div class="mx-auto max-w-[1100px] px-5">
        {{-- ===== লেখা ===== --}}
        <section id="lekha" class="scroll-mt-16 pt-6" aria-labelledby="lekha-h">
            <h2 id="lekha-h" class="font-display text-3xl font-extrabold">লেখা</h2>
            @if ($feature && $firstPage)
                <section data-pinned aria-labelledby="pinned-h">
                <h3 id="pinned-h" class="mt-3 font-display text-2xl font-extrabold">নির্বাচিত লেখা</h3>
                <p class="text-ink2">লেখক নিজে বেছে রেখেছেন</p>
                <article class="ghor-clip mt-4 max-w-[760px] bg-white p-5 pb-7 shadow-[2px_3px_0_rgba(19,33,44,.1)]">
                    <p class="text-base font-semibold text-ink2">{{ $feature->section?->name_bn }}@if ($feature->issue && $feature->issue->isLive()) · {{ $feature->issue->title }}@endif · {{ Bn::date($feature->published_at) }}</p>
                    <h3 class="mt-1 font-serif text-2xl font-extrabold"><a href="{{ $feature->url() }}" class="hover:text-red">{{ $feature->title }}</a></h3>
                    @if ($featureLines)<p class="mt-2 font-serif text-lg leading-relaxed">@foreach ($featureLines as $fl){{ $fl }}@if (! $loop->last)<br>@endif @endforeach</p>@endif
                    <a href="{{ $feature->url() }}" class="mt-2 inline-flex min-h-11 items-center font-extrabold text-red">পুরোটা পড়ুন →</a>
                </article>
                @if ($pinnedList->count() > 1)
                    <ul class="mt-4 max-w-[760px] divide-y divide-rule border-y border-rule">
                        @foreach ($pinnedList->slice(1) as $p)
                            <li><a href="{{ $p->url() }}" class="flex min-h-14 items-center justify-between gap-3 py-2 font-serif text-lg font-bold hover:text-red">{{ $p->title }} <span class="font-sans text-base font-semibold text-ink2">{{ $p->section?->name_bn }} · {{ Bn::year((int) $p->published_at->year) }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
                </section>
                <h3 class="mt-8 font-display text-2xl font-extrabold">সব লেখা</h3>
            @endif
            <ul class="mt-4 divide-y divide-rule border-y border-rule sm:hidden">
                @foreach ($posts as $p)
                    <li><x-post-row :post="$p" :meta="($p->section?->name_bn ?? '').' · '.Bn::date($p->published_at)" /></li>
                    @if ($loop->iteration % 10 === 0 && $loop->remaining > 2)<li class="list-none"><x-ad-slot spot="list" :height="250" class="!my-4" /></li>@endif {{-- D167 --}}
                @endforeach
            </ul>
            <div class="mt-6 hidden gap-6 sm:grid sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $p)
                    <a href="{{ $p->url() }}" class="block"><x-title-card :post="$p" />@if ($p->hasCardImage())<span class="mt-2 block font-serif text-base font-bold leading-snug sm:text-lg">{{ $p->title }}</span>@endif<span class="mt-1 block text-sm font-semibold text-ink2">{{ $p->section?->name_bn }} · {{ Bn::date($p->published_at) }}</span></a>
                    @if ($loop->iteration % 6 === 0 && $loop->remaining > 2)<div class="col-span-full"><x-ad-slot spot="list" :height="250" class="!my-0" /></div>@endif {{-- D167 --}}
                @endforeach
            </div>
            @if ($posts->count() >= 6)<x-ad-slot spot="list" :height="250" />@endif
            <div class="mt-10">{{ $posts->links('pagination.hatpakha') }}</div>
        </section>

        @if (isset($tabs['jibonpoth']))
            {{-- ===== জীবনপথ ===== --}}
            <section id="jibonpoth" class="mt-12 scroll-mt-16 border-t-2 border-navy pt-6" aria-labelledby="jibonpoth-h">
                <h2 id="jibonpoth-h" class="font-display text-3xl font-extrabold">জীবনপথ</h2>
                <p class="mt-1 text-ink2">হাতপাখার খাতা থেকে নিজে নিজে লেখা, নতুন থেকে পুরনো</p>
                <ol class="ghor-thread relative mt-5 max-w-[760px] space-y-6 pl-7">
                    @foreach ($story['events'] as $e)
                        @php
                            $at = \Illuminate\Support\Carbon::parse($e['at']);
                            $bnDate = $e['kind'] === 'start' ? WriterHome::banglaDate($calendar, $at) : null;
                            $momentText = $e['text'].($e['title'] ? ': “'.$e['title'].'”' : '').' · '.$name.' · '.$author->shortUrl();
                        @endphp
                        <li class="relative" data-moment="{{ $e['kind'] }}">
                            <span class="absolute -left-[2.15rem] top-1.5 h-3 w-3 rounded-full {{ $e['kind'] === 'honour' ? 'h-4 w-4 -left-[2.25rem] bg-red ring-4 ring-peach-light' : 'bg-red' }}" aria-hidden="true"></span>
                            @if ($e['kind'] === 'start')
                                <p class="text-base font-extrabold text-ink2">যাত্রা শুরু</p>
                                <div class="ghor-tape ghor-diary mt-3 -rotate-[0.6deg] bg-peach-light px-4 pb-3 pt-2">
                                    <p class="text-base font-extrabold text-ink2">{{ Bn::date($at) }}, {{ ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'][$at->dayOfWeek] }}@if ($bnDate) · {{ $bnDate }}@endif</p>
                                    <p class="font-serif text-lg">{{ $e['text'] }}: @if ($e['url'])<a href="{{ $e['url'] }}" class="underline underline-offset-4">“{{ $e['title'] }}”</a>@else “{{ $e['title'] }}”@endif।</p>
                                </div>
                            @else
                                <p class="text-base font-extrabold text-ink2">{{ $e['kind'] === 'years' ? Bn::date($at) : WriterHome::month($e['at']) }}</p>
                                <p class="text-lg font-bold leading-snug {{ $e['kind'] === 'honour' ? 'text-red-dark' : '' }}">{{ $e['text'] }}@if ($e['title']): @if ($e['url'])<a href="{{ $e['url'] }}" class="font-serif underline-offset-4 hover:underline">“{{ $e['title'] }}”</a>@else <span class="font-serif">“{{ $e['title'] }}”</span>@endif @endif</p>
                                @if ($e['kind'] === 'honour' && $author->honour_note && $e['text'] === $author->honour_label)
                                    <p class="mt-1 text-base text-ink2">সম্পাদকমণ্ডলী লিখেছেন: “{{ $author->honour_note }}”</p>
                                @endif
                            @endif
                            @if ($isOwner && in_array($e['kind'], ['honour', 'count', 'years', 'choice', 'start'], true))
                                <a href="https://wa.me/?text={{ rawurlencode($momentText) }}" rel="noopener" target="_blank" class="mt-2 inline-flex min-h-11 items-center gap-2 border-[1.5px] border-navy bg-white px-3 text-sm font-extrabold ghor-noprint">এই খবরটা শেয়ার করুন <span class="font-semibold text-ink2">(শুধু আপনি দেখছেন)</span></a>
                            @endif
                        </li>
                    @endforeach
                </ol>
                @if ($story['issues'])
                    <h3 class="mt-10 font-display text-2xl font-extrabold">যে সংখ্যাগুলোয় লেখা আছে</h3>
                    @php $tones = ['bg-red text-white', 'bg-peach text-navy', 'bg-navy text-white', 'bg-sky-tint text-navy']; @endphp
                    <ul class="mt-4 grid max-w-[760px] grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($story['issues'] as $i => $iss)
                            <li @if ($i >= 6) data-more-issue hidden @endif><a href="{{ $iss['url'] }}" class="flex min-h-20 flex-col justify-between border-2 border-navy p-3 {{ $tones[$i % 4] }}"><span class="text-lg font-extrabold leading-snug">{{ $iss['title'] }}</span>@if ($iss['at'])<span class="text-base font-semibold">{{ WriterHome::month($iss['at'].'-01') }}</span>@endif</a></li>
                        @endforeach
                    </ul>
                    @if (count($story['issues']) > 6)
                        <button type="button" class="mt-3 flex min-h-12 w-full max-w-[760px] items-center justify-center border-2 border-navy bg-white font-extrabold ghor-noprint" data-show-issues>সব {{ Bn::num((string) count($story['issues'])) }}টি সংখ্যা দেখুন</button>
                    @endif
                @endif
            </section>
        @endif

        @if ($home)
            {{-- ===== বই ও তালিকা ===== --}}
            <section id="boi" class="mt-12 scroll-mt-16 border-t-2 border-navy pt-6" aria-labelledby="boi-h">
                <h2 id="boi-h" class="font-display text-3xl font-extrabold">বই ও তালিকা</h2>
                @if ($books->isNotEmpty())
                    <h3 class="mt-5 font-display text-2xl font-extrabold">আমার বই</h3>
                    <ul class="mt-4 flex flex-wrap gap-6">
                        @foreach ($books as $b)
                            <li class="w-40">
                                @if ($b->cover_path)
                                    <img src="{{ $b->cover_path }}" alt="‘{{ $b->title }}’ বইয়ের মলাট" class="aspect-[2/3] w-28 object-cover shadow-[3px_4px_0_rgba(19,33,44,.18)]" loading="lazy">
                                @else
                                    <div class="flex aspect-[2/3] w-28 flex-col justify-between border-l-[6px] border-navy/25 bg-peach p-3 shadow-[3px_4px_0_rgba(19,33,44,.18)]"><span class="text-lg font-extrabold leading-tight">{{ $b->title }}</span><span class="text-sm font-bold">{{ $b->kind }}</span></div>
                                @endif
                                <p class="mt-2 text-base font-extrabold leading-snug">{{ $b->title }}</p>
                                <p class="text-base text-ink2">{{ collect([$b->kind, $b->publisher, $b->place, $b->year ? Bn::num((string) $b->year) : null])->filter()->implode(' · ') }}</p>
                                @foreach ((array) $b->links as $l)
                                    <a href="{{ $l['url'] }}" rel="nofollow noopener ugc sponsored" target="_blank" class="mt-2 flex min-h-11 items-center justify-between border-[1.5px] border-navy bg-white px-3 text-base font-extrabold">{{ $l['label'] }} <span aria-hidden="true">↗</span></a>
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-base text-ink2">বইয়ের তথ্য লেখকের দেওয়া; সম্পাদক লিংক মিলিয়ে দেখেছেন।</p>
                @endif

                @if ($citations)
                    @php $certCount = collect($citations)->whereNotNull('cert')->count(); @endphp
                    <h3 class="mt-8 font-display text-2xl font-extrabold">প্রকাশিত লেখার তালিকা</h3>
                    <p class="mt-1 text-base text-ink2">চাকরি, বায়োডেটা বা পুরস্কারের আবেদনে সরাসরি দেওয়া যায়। যে লেখাগুলো লাগবে টিক দিন, তারপর কপি করুন।</p>
                    <div class="relative mt-4 max-w-[760px] border-t-4 border-red bg-peach-light p-4" data-ghor-list>
                        <svg class="absolute right-3 top-2 w-16 -rotate-6 opacity-90" viewBox="0 0 100 100" aria-hidden="true"><defs><path id="seal-c" d="M50 50 m-36 0 a36 36 0 1 1 72 0 a36 36 0 1 1 -72 0"/></defs><circle cx="50" cy="50" r="46" fill="none" stroke="#13212C" stroke-width="2.5"/><circle cx="50" cy="50" r="27" fill="none" stroke="#13212C" stroke-width="1.5"/><text font-size="10.5" font-weight="800" fill="#13212C"><textPath href="#seal-c">হাতপাখা যাচাই করেছে · ISSN {{ WriterHome::ISSN }} ·</textPath></text><text x="50" y="56" text-anchor="middle" font-size="15" font-weight="800" fill="#CB1B32">যাচাই</text></svg>
                        <p class="pr-20 text-lg font-extrabold">{{ Bn::num((string) count($citations)) }}টি লেখা @if ($certCount)· {{ Bn::num((string) $certCount) }}টি লেখার যাচাই-পত্র @endif</p>
                        <p class="text-base text-ink2">ISSN {{ WriterHome::ISSN }}</p>
                        <ul class="mt-3 divide-y divide-dotted divide-peach-deep">
                            @foreach ($citations as $i => $c)
                                <li @if ($i >= 8) data-more-cite hidden @endif data-cite data-bn="{{ $c['bn'] }}" data-en="{{ $c['en'] }}" data-url="{{ $c['url'] }}">
                                    <label class="flex min-h-11 cursor-pointer gap-3 py-3"><input type="checkbox" @checked($i < 5) aria-label="এই লেখাটি নিন" class="mt-1 h-6 w-6 flex-none accent-red">
                                    <span><span class="font-serif text-lg leading-relaxed" data-text>{{ $c['bn'] }}</span>
                                        <a href="{{ $c['url'] }}" class="block break-all text-base font-bold text-sky-night" lang="en">{{ preg_replace('~^https?://~', '', urldecode($c['url'])) }}</a>
                                        @if ($c['cert'])<a href="{{ Url::to('/certificate/'.$c['cert']) }}" class="block text-base font-bold text-sky-night">যাচাই-পত্র {{ $c['cert'] }}</a>@endif</span></label>
                                </li>
                            @endforeach
                        </ul>
                        @if (count($citations) > 8)<button type="button" class="mt-2 flex min-h-12 w-full items-center justify-center border-2 border-navy bg-white font-extrabold ghor-noprint" data-show-cites>সব {{ Bn::num((string) count($citations)) }}টি লেখা দেখুন</button>@endif
                        <div class="mt-4 grid grid-cols-2 gap-3 ghor-noprint">
                            <button type="button" class="col-span-2 min-h-12 bg-red px-3 font-extrabold text-white sm:col-span-1" data-ghor-copy data-label=":nটি কপি করুন" data-done="কপি হল">টিক দেওয়াগুলো কপি করুন</button>
                            <button type="button" class="min-h-12 border-2 border-navy bg-white px-3 font-extrabold" data-ghor-lang aria-pressed="false" data-to-en="English version" data-to-bn="বাংলায় দেখুন">English version</button>
                            <a href="{{ Url::to('/lekhok-porichiti/'.rawurlencode($author->slug)) }}" class="flex min-h-12 items-center justify-center bg-navy px-3 text-center font-extrabold text-white" data-porichiti>ছাপুন বা PDF</a>
                            <a href="{{ Url::to('/lekhok-porichiti/'.rawurlencode($author->slug).'/card') }}" class="flex min-h-12 items-center justify-center border-2 border-navy bg-white px-3 text-center font-extrabold">ভিজিটিং কার্ড</a>
                        </div>
                    </div>
                @endif

                @if ($elsewhere->isNotEmpty())
                    <h3 class="mt-8 font-display text-2xl font-extrabold">অন্যত্র প্রকাশিত</h3>
                    <ul class="mt-4 max-w-[760px] space-y-3">
                        @foreach ($elsewhere as $e)
                            <li class="bg-white p-4 shadow-[1px_2px_0_rgba(19,33,44,.1)] {{ $loop->odd ? '-rotate-[0.8deg]' : 'ml-[6%] rotate-[0.6deg]' }}">
                                <p class="text-base font-bold text-ink2">{{ collect([$e->magazine, $e->place, $e->year ? Bn::num((string) $e->year) : null])->filter()->implode(' · ') }}</p>
                                <p class="font-serif text-lg font-bold">@if ($e->link)<a href="{{ $e->link }}" rel="nofollow noopener ugc" target="_blank" class="underline-offset-4 hover:underline">“{{ $e->title }}” ↗</a>@else “{{ $e->title }}”@endif</p>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-base text-ink2">লেখকের দেওয়া তথ্য; সম্পাদক লিংক মিলিয়ে দেখেছেন।</p>
                @endif
                @if ($books->isEmpty() && ! $citations && $elsewhere->isEmpty())
                    <p class="mt-3 text-ink2">এখনও কিছু যোগ হয়নি।</p>
                @endif
            </section>
        @endif

        @if ($firstPage)
            {{-- ===== পরিচয় ===== --}}
            <section id="porichoy" class="mt-12 scroll-mt-16 border-t-2 border-navy pt-6" aria-labelledby="porichoy-h">
                <h2 id="porichoy-h" class="font-display text-3xl font-extrabold">পরিচয়</h2>
                <p class="mt-2 text-base text-ink2">
                    @if ($author->is_desk) পুরনো সংখ্যার যে লেখাগুলোর লেখকের নাম হারিয়ে গেছে @elseif ($author->is_guest) অতিথি লেখক @else হাতপাখার লেখক @endif
                    · {{ Bn::num((string) $posts->total()) }}টি লেখা
                    @if ($author->followers_count) · {{ Bn::num((string) $author->followers_count) }} জন অনুসরণ করেন@endif
                    @if ($since) · {{ Bn::year((int) \Illuminate\Support\Carbon::parse($since)->year) }} থেকে@endif
                </p>
                @if ($author->bio)
                    @if (mb_strlen($author->bio) > 600)
                        {{-- a long bio from before the 500-letter limit: the start, the rest one tap away --}}
                        <p class="mt-4 max-w-[70ch] whitespace-pre-line font-serif text-lg leading-relaxed">{{ \Illuminate\Support\Str::limit($author->bio, 480) }}</p>
                        <details class="max-w-[70ch]"><summary class="inline-flex min-h-11 cursor-pointer items-center font-bold text-sky-night underline">আরও পড়ুন</summary>
                            <p class="whitespace-pre-line font-serif text-lg leading-relaxed">{{ $author->bio }}</p></details>
                    @else
                        <p class="mt-4 max-w-[70ch] whitespace-pre-line font-serif text-lg leading-relaxed">{{ $author->bio }}</p>
                    @endif
                @endif
                @if ($author->honour_note)
                    <figure class="mt-6 max-w-[760px] border-2 border-red bg-white p-5">
                        <blockquote class="font-serif text-lg leading-relaxed">“{{ $author->honour_note }}”</blockquote>
                        <figcaption class="mt-2 text-base font-bold text-ink2">— হাতপাখার সম্পাদকমণ্ডলী @if ($author->honoured_at)· {{ Bn::date($author->honoured_at) }}@endif</figcaption>
                    </figure>
                @endif
                @if ($sections->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-2" aria-label="যে বিভাগে লেখেন">
                        @foreach ($sections as $s)
                            <li><a href="{{ Url::to('/category/'.$s->slug) }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-3 text-base font-bold hover:bg-peach-light">{{ $s->name }} <span class="ml-1 text-ink2">{{ Bn::num((string) $s->n) }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
                @if ($links)
                    <ul class="mt-4 flex flex-wrap gap-2" aria-label="লেখকের লিংক">
                        @foreach ($links as $k => $u)
                            @if (isset($linkNames[$k]) && str_starts_with($u, 'https://'))
                                <li><a href="{{ $u }}" rel="nofollow noopener ugc me" target="_blank" class="inline-flex min-h-11 items-center rounded-full bg-peach-light px-4 font-bold hover:bg-peach">{{ $linkNames[$k] }} ↗</a></li>
                            @endif
                        @endforeach
                    </ul>
                @endif
                @foreach (\App\Models\Post::published()->whereNotNull('readers_choice')->whereHas('authors', fn ($q) => $q->whereKey($author->id))->orderByDesc('readers_choice')->limit(6)->get() as $won)
                    <a href="{{ $won->url() }}" class="mt-3 mr-1 inline-flex min-h-11 items-center gap-2 rounded-full bg-navy px-3 py-1 font-extrabold text-white">♥ পাঠকের পছন্দ · {{ \App\Support\Feelings::monthLabel($won->readers_choice) }}</a>
                @endforeach
                @if ($author->is_guest && ! $author->is_desk && ! $author->claimed_at)
                    <div class="mt-6 max-w-[720px] rounded-2xl bg-peach-light p-5"><div class="text-lg font-extrabold">এই প্রোফাইল কি আপনার?</div>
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
                    <p class="mt-6 ghor-noprint"><a href="{{ Url::to('/lekhok-porichiti/'.rawurlencode($author->slug)) }}" class="inline-flex min-h-11 items-center gap-2 rounded-full border-2 border-navy bg-white px-5 font-bold hover:bg-peach-light">লেখক-পরিচিতি (PDF)</a></p>
                @endif
            </section>
            @if (! $author->is_desk)
                <p class="mt-10 text-center text-base text-ink2">এই ঘর হাতপাখার · প্রতিটি লেখা সম্পাদক পড়েন</p>
            @endif
        @endif
    </div>
    <script src="{{ asset('js/hp-ghor.js') }}?v=1" defer></script>
</x-layouts.app>
