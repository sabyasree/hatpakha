<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line($post)">
    @php
        // D281: where the reader is in a serial (published episodes, in order), worked out once
        $nav = $post->serial_id && $post->serial?->isPublic() ? \App\Support\EpisodeNav::for($post) : null;
        // পরে পড়ব: the same answer for the side rail and the buttons under the piece
        $saved = auth()->check() && \Illuminate\Support\Facades\DB::table('saved_posts')->where(['user_id' => auth()->id(), 'post_id' => $post->id])->exists();
        $waShare = \App\Support\ShareTags::whatsapp(($post->share_text ?: $post->title).' — '.$post->url(), $post);
        // D369: where "back" goes when the reader did not come from another Hatpakha page (Facebook, WhatsApp, a new tab)
        $backTo = $post->serial_id && $post->serial?->isPublic() ? [$post->serial->title, $post->serial->url()]
            : ($post->section ? [$post->section->name_bn, $post->section->url()] : [__('হোম'), url('/').'/']);
        if (empty($preview) && $post->isLive()) {
            // D369 (owner, after a UX review): inside the text the phone's bottom bar gives way to a reading toolbar (partials/read-bar)
            request()->attributes->set('hp.read-bar', ['post' => $post, 'saved' => $saved, 'waShare' => $waShare, 'backTo' => $backTo]);
        }
        // Desktop reading (2026-12): the standfirst under the title is the piece's excerpt, but only when it says something of
        // its own: an excerpt that merely repeats the title or the opening lines (an automatic copy) is not shown.
        $standfirst = trim(preg_replace('/\s+/u', ' ', (string) $post->excerpt));
        if ($standfirst !== '') {
            $squash = fn (string $t) => preg_replace('/[\s\p{P}\p{S}]+/u', '', html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $head = $squash(mb_substr(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', (string) $post->body_html)), 0, 1500));
            $probe = mb_substr($squash($standfirst), 0, 40);
            if (mb_strlen($probe) < 12 || $squash($standfirst) === $squash($post->title) || str_contains($head, $probe)) {
                $standfirst = '';
            }
        }
    @endphp
    {{-- "শুধু লেখা" (focus mode, computers only) is put back before the page draws, like the text size in the layout --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">(function(){try{if(localStorage.getItem('hp.focus')==='1'&&matchMedia('(min-width: 768px)').matches)document.documentElement.setAttribute('data-read-focus','');}catch(e){}})();</script>
    @if (! empty($preview))
        {{-- D251: the desk's preview; readers never see this page --}}
        <div class="sticky top-0 z-40 bg-navy px-4 py-2.5 text-center font-bold text-white">প্রিভিউ: পাঠকেরা ঠিক এভাবেই দেখবেন। @if (! $post->isLive())এখনও প্রকাশিত হয়নি।@endif <span class="font-semibold text-peach">ডেস্কে যা সেভ করেছেন, সেটাই দেখাচ্ছে।</span></div>
    @endif
    <div class="h-1 bg-gradient-to-r from-pink via-red to-peach" aria-hidden="true"></div>
    <div class="fixed inset-x-0 top-0 z-50 h-[3px] origin-left scale-x-0 bg-red" data-progress aria-hidden="true"></div>
    <x-desk-edit :url="\App\Filament\Resources\Posts\PostResource::getUrl('edit', ['record' => $post], panel: 'desk')" />
    <article class="relative mx-auto max-w-[760px] px-5 pb-10 pt-8" data-reading @if ($post->isLive() && $post->serial_id && $post->serial && $post->serial->status === 'active') data-push-serial="{{ $post->serial_id }}" data-push-serial-title="{{ $post->serial->title }}" @endif @if ($post->isLive() && empty($preview)) data-view="{{ $post->id }}" @endif @if ($post->isLive() && ! $post->isKids()) data-quote-by="{{ $post->authors->map->publicName()->implode(', ') }}" data-quote-title="{{ $post->title }}" data-quote-url="{{ $post->url() }}" @endif @if ($post->isLive() && auth()->user()?->reading_history) data-read-track="{{ route('reading.progress', $post) }}" data-read-token="{{ csrf_token() }}" @endif>
        {{-- D111: wide computer screens only: a tall ad in the empty margin beside the text, starting below the first screen (D361: a full screen down; at 85% its label showed on a laptop's first screen), never over the text.
             D167: from 1280px (common laptops) as a narrow 160px ad, the 300px one from 1500px; both fit the margin even with a 17px scrollbar. --}}
        {{-- D352: a long piece gets a second margin ad; the margin is split in two, each ad stays in view only through its own half. --}}
        <div class="absolute left-full top-[100svh] ml-8 hidden h-[calc(100%-100svh)] w-[160px] flex-col min-[1280px]:flex min-[1500px]:ml-10 min-[1500px]:w-[300px]">
            @foreach (range(1, \App\Support\Ads::sideCount($post)) as $i)
                <div class="flex-1" data-side-ad><div class="sticky top-24"><x-ad-slot spot="sidebar" :height="600" class="!my-0" /></div></div>
            @endforeach
        </div>
        {{-- C3: from 1280px, a quiet rail in the LEFT margin (the ad has the right one): how far, share, পরে পড়ব, text size, night --}}
        <aside class="absolute right-full top-0 mr-6 hidden h-full w-16 min-[1280px]:block" aria-label="{{ __('পড়ার সুবিধা') }}" data-md-skip data-read-rail>
            <div class="sticky top-24 mt-40 flex flex-col items-center gap-3" data-rail-tools>
                <div class="relative h-14 w-14" aria-hidden="true">
                    <svg viewBox="0 0 48 48" class="h-14 w-14 -rotate-90"><circle class="hp-ring-track" cx="24" cy="24" r="20" fill="none" stroke-width="4"/><circle data-progress-ring class="hp-ring-bar" cx="24" cy="24" r="20" fill="none" stroke-width="4" stroke-linecap="round" stroke-dasharray="125.66" stroke-dashoffset="125.66"/></svg>
                    <span data-progress-pct class="absolute inset-0 flex items-center justify-center text-xs font-bold"></span>
                </div>
                <a href="{{ $waShare }}" data-share="{{ $post->url() }}" data-share-title="{{ $post->title }}" data-share-text="{{ $post->share_text }}" rel="noopener" target="_blank" class="flex w-14 flex-col items-center gap-0.5 rounded-2xl border-2 border-navy py-1.5 text-xs font-bold hover:bg-peach-light" aria-label="{{ __('শেয়ার করুন') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.4M8.2 13.2l7.6 4.4"/></svg><span aria-hidden="true">{{ __('শেয়ার') }}</span></a>
                @if ($post->isLive())
                    @auth
                        <form method="POST" action="{{ route('save', $post) }}" data-toggle="save">@csrf
                            <button class="flex min-h-12 w-16 items-center justify-center rounded-2xl border-2 border-navy px-1 text-center text-xs font-bold leading-tight {{ $saved ? 'bg-navy text-white' : 'bg-white' }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                                data-on="{{ __('✓ তালিকায় আছে') }}" data-off="{{ __('পরে পড়ব') }}">{{ $saved ? __('✓ তালিকায় আছে') : __('পরে পড়ব') }}</button>
                        </form>
                    @else
                        <a href="{{ \App\Support\Url::to('/login') }}?next={{ rawurlencode(parse_url($post->url(), PHP_URL_PATH).'#reactions') }}" class="flex min-h-12 w-16 items-center justify-center rounded-2xl border-2 border-navy bg-white px-1 text-center text-xs font-bold leading-tight">{{ __('পরে পড়ব') }}</a>
                    @endauth
                @endif
                @include('partials.reading-controls', ['where' => 'rail'])
                @include('partials.reading-controls', ['where' => 'focus'])
            </div>
        </aside>
        {{-- D369: on phones a plain way back replaces the breadcrumb: the previous Hatpakha page, else the piece's section --}}
        <a href="{{ $backTo[1] }}" data-back data-parent-url="{{ $backTo[1] }}" class="-ml-2 inline-flex min-h-11 items-center gap-1 rounded-full bg-peach-light pl-2 pr-4 font-bold md:hidden">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg><span data-back-label>{{ $backTo[0] }}</span>
        </a>
        <nav aria-label="{{ __('অবস্থান') }}" data-crumbs class="hidden flex-wrap items-center text-base text-ink2 md:flex">
            @foreach (array_slice($crumbs, 0, -1) as $c)
                @if (! $loop->first)<span class="px-1" aria-hidden="true">›</span>@endif
                <a href="{{ $c[1] }}" class="inline-flex min-h-11 items-center hover:text-red">{{ $c[0] }}</a>
            @endforeach
        </nav>
        <div class="mt-4 flex flex-wrap items-center gap-2 text-base font-semibold">
            @if ($post->section)<a href="{{ $post->section->url() }}" class="inline-flex min-h-11 items-center rounded-full bg-red px-4 font-bold text-white">{{ $post->section->name_bn }}</a>@endif
            <span class="text-ink2">{{ __(':n মিনিট পড়া', ['n' => \App\Support\Bn::num($post->reading_minutes)]) }}</span>
            @if (empty($preview) && ($readMark = \App\Support\ReadMark::label($post)))<span class="rounded-full border-2 border-red px-3 py-0.5 font-bold text-red-dark" data-read-mark>{{ __('জনপ্রিয়') }} · {{ $readMark }}</span>@endif
            @if ($post->readers_choice)<a href="{{ \App\Support\Url::to('/pathoker-pochhondo') }}" class="inline-flex min-h-11 items-center rounded-full bg-navy px-4 font-bold text-white">পাঠকের পছন্দ · {{ \App\Support\Feelings::monthLabel($post->readers_choice) }}</a>@endif
            @if ($post->isKids() && $post->ageLabel())<span class="rounded-full bg-sky-tint px-3 py-1 font-bold text-sky-night">বয়স {{ $post->ageLabel() }}</span>@endif
            @if (\App\Support\Debut::is($post))<span class="rounded-full border-2 border-red bg-peach-light px-3 py-0.5 font-bold text-red-dark" data-debut title="{{ __('হাতপাখায় এই লেখকের প্রথম লেখা') }}">{{ __('নতুন কলম') }}</span>@endif
        </div>
        <h1 class="mt-4 font-display text-[2.4rem] font-extrabold leading-[1.1] sm:text-5xl sm:leading-[1.05] md:text-[48px] md:leading-[1.2] md:[text-wrap:balance] xl:text-[56px]" style="font-stretch: 80%">{{ $post->title }}</h1>
        @if ($standfirst !== '')
            {{-- the writer's own few lines about the piece (computers; on a phone the text itself comes first) --}}
            <p class="mt-3 hidden font-serif text-[22px] leading-[1.6] text-ink2 md:line-clamp-3" data-standfirst>{{ $standfirst }}</p>
        @endif
        <div class="mt-5 flex items-center gap-3">
            @foreach ($post->authors->take(1) as $a)
                <a href="{{ $a->url() }}" class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-gradient-to-br from-red to-red-dark text-xl font-extrabold text-white" aria-hidden="true" tabindex="-1">{{ $a->initial() }}</a>
            @endforeach
            <div class="min-w-0 flex-1">
                <div class="text-lg"><x-byline :post="$post" /></div>
                <div class="text-base text-ink2">{{ \App\Support\Bn::date($post->published_at) }}@if ($post->issue) · <a href="{{ $post->issue->url() }}" class="underline">{{ $post->issue->title }}</a>@endif</div>
                @if (! empty($twin))
                    {{-- D447: the same subject in the other language --}}
                    <div data-twin class="text-base"><a href="{{ $twin->url() }}" hreflang="{{ $twin->language }}" lang="{{ $twin->language }}" class="font-bold underline">{{ $twin->language === 'en' ? 'Read in English: ' : 'বাংলায় পড়ুন: ' }}{{ $twin->title }}</a></div>
                @endif
            </div>
            {{-- Share early: readers come from WhatsApp (mobile UX review). The phone's own share sheet when there is one. --}}
            @include('partials.reading-controls', ['where' => 'top'])
            <a href="{{ $waShare }}" data-share="{{ $post->url() }}" data-share-title="{{ $post->title }}" data-share-text="{{ $post->share_text }}"
                rel="noopener" target="_blank" class="flex h-11 w-11 flex-none items-center justify-center rounded-full border-2 border-navy hover:bg-peach-light" aria-label="{{ __('শেয়ার করুন') }}" title="{{ __('শেয়ার করুন') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.4M8.2 13.2l7.6 4.4"/></svg>
            </a>
        </div>
        {{-- C2: a device set to dark colours is offered the night page; it is never switched on by itself --}}
        <p data-night-offer hidden class="mt-4 flex flex-wrap items-center gap-2 rounded-xl bg-sky-tint p-3 font-semibold">
            <span class="min-w-0 flex-1">{{ __('আপনার ফোন বা কম্পিউটার রাতের রঙে আছে। লেখাটি রাতের পাতায় পড়বেন?') }}</span>
            <button type="button" data-read-night-set="1" class="h-11 rounded-full bg-navy px-4 font-bold text-white">{{ __('হ্যাঁ, রাতের পাতা') }}</button>
            <button type="button" data-read-night-set="0" class="h-11 rounded-full px-3 font-bold underline">{{ __('না') }}</button>
        </p>

        @if ($nav)
            {{-- D281 (owner: "no way to go to the previous episode or start from the 1st"): where you are, and the way back --}}
            {{-- Computers (2026-12): the same box folds into one ~52px strip above the cover: where you are on the left,
                 the way back to episode 1 and the list of every episode on the right (still a native <details>). --}}
            @php
                $epNo = (int) ($post->episode_no ?: $nav['index'] + 1);
                $epOf = 'পর্ব '.\App\Support\Bn::num((string) $epNo).($epNo <= $nav['count'] ? '/'.\App\Support\Bn::num((string) $nav['count']) : '');
            @endphp
            <nav aria-label="ধারাবাহিক" data-serial-strip class="mt-5 rounded-2xl border-2 border-navy bg-peach-light p-3 md:mt-6 md:flex md:min-h-[52px] md:flex-wrap md:items-center md:gap-x-4 md:gap-y-1 md:rounded-xl md:px-4 md:py-1.5">
                <div class="hidden min-w-0 flex-1 font-bold md:block">ধারাবাহিক · <a href="{{ $post->serial->url() }}" class="underline">{{ $post->serial->title }}</a> · {{ $epOf }}</div>
                @if ($nav['index'] <= 0)
                    <div class="font-bold md:hidden">ধারাবাহিক · <a href="{{ $post->serial->url() }}" class="underline">{{ $post->serial->title }}</a> · পর্ব ১ (শুরু)</div>
                @else
                    <div class="text-sm font-bold text-ink2 md:hidden">ধারাবাহিক · <a href="{{ $post->serial->url() }}" class="text-navy underline">{{ $post->serial->title }}</a></div>
                    <div class="mt-0.5 font-bold md:hidden">এটি পর্ব {{ \App\Support\Bn::num((string) $post->episode_no) }} · মোট {{ \App\Support\Bn::num((string) $nav['count']) }}টি পর্ব বেরিয়েছে</div>
                    <a href="{{ $nav['first']->url() }}" class="mt-2 flex min-h-12 items-center justify-center rounded-xl bg-navy px-3 font-bold text-white md:hidden">← প্রথম পর্ব থেকে পড়ুন</a>
                    <a href="{{ $nav['first']->url() }}" class="hidden min-h-10 items-center font-bold underline md:inline-flex" aria-label="প্রথম পর্ব থেকে পড়ুন">← প্রথম পর্ব</a>
                @endif
                @include('partials.episode-nav', ['nav' => $nav, 'where' => 'top'])
            </nav>
        @endif

        @if ($post->featured_image_path)
            {{-- Every cover shows (owner, 2026-11-07): never larger than its own size, never taller than the screen. --}}
            <picture>
                @if ($set = \App\Support\Images::srcset('/'.$post->featured_image_path))<source type="image/webp" srcset="{{ $set }}" sizes="(max-width: 760px) 100vw, 720px">@endif
                <img src="{{ asset($post->featured_image_path) }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="{{ $post->featured_image_width }}" height="{{ $post->featured_image_height }}" fetchpriority="high" class="mx-auto mt-7 block h-auto max-h-[80vh] w-auto max-w-full rounded-2xl md:max-h-[70vh]">
            </picture>
            @if ($post->image_is_ai)<p class="mt-1 text-right text-[11px] leading-none text-ink2">{{ __('ছবি: এআই') }}</p>@endif
        @elseif (! $post->isPoem())
            {{-- The made-up title card repeats the title: shown on wider screens only (mobile UX review). --}}
            <x-title-card :post="$post" class="mt-7 hidden !aspect-[16/7] sm:block" />
        @endif

        @php
            // D436: from the fourth episode of a serial a guest gets the opening and the sign-in box ($gate from PostController)
            $gate ??= null;
            $locked = (bool) ($gate['locked'] ?? false);
        @endphp
        @if ($post->audio_path && $post->audio_status === 'approved' && ! $locked)
            {{-- D67: the writer reads their own piece --}}
            <div class="mt-6 rounded-2xl border-2 border-navy bg-sky-tint p-4">
                @if ($post->audio_ai)
                    {{-- D101: a machine voice is always labelled as one --}}
                    <div class="mb-2 font-bold text-sky-night">{{ __('🔊 পড়ে শোনানো হচ্ছে') }}</div>
                    <p class="-mt-1 mb-2 text-sm text-ink2">{{ __('কণ্ঠ: হাতপাখার যন্ত্রকণ্ঠ') }}</p>
                @else
                    <div class="mb-2 font-bold text-sky-night">{{ __('🎙 লেখকের কণ্ঠে শুনুন') }}</div>
                @endif
                <audio controls preload="none" src="{{ $post->audio_path }}" class="w-full"></audio>
            </div>
        @endif

        {{-- body_html is sanitised on save (App\Support\HtmlSanitizer) — the only raw output allowed. --}}
        @php
            // Poems (2026-12): lines sit left inside a block centred on the page, never centred one by one; each line is a
            // .ln so a long one wraps with a hanging indent (presentation only: App\Support\PoemLines keeps every word and tag).
            $renderBody = function (string $html) use ($post) {
                $html = \App\Support\Images::renderBody(\App\Support\Embeds::render($html));

                return $post->isPoem() ? \App\Support\PoemLines::wrap($html) : $html;
            };
            // D436: a guest gets only the opening (cut on the server); everybody else the rest too, inside .gated
            $bodyHtml = $renderBody($gate ? ($locked ? $gate['opening'] : $gate['rest']) : (string) $post->body_html);
            $bodyKind = ($post->isPoem() ? 'poem-bn'.($post->poemLinesAreParagraphs() ? ' poem-tight' : '') : 'prose-bn').($post->isKids() ? ' kids-read' : '');
            $bodyTop = $post->isPoem() ? ' mt-8' : ' mt-6';
            $openingFirst = $gate && ! $locked && ! $gate['whole'];   // the opening in its own block, then the rest
            $bodyClass = $bodyKind.($openingFirst ? '' : $bodyTop);
            $bodyHalves = $locked ? null : \App\Support\Ads::splitForMid($bodyHtml, $post);   // D167: one ad near the middle of a long story only
        @endphp
        @if ($openingFirst)
            <div class="{{ $bodyKind.$bodyTop }}" lang="{{ $post->language }}" data-read-body>{!! $renderBody($gate['opening']) !!}</div>
        @endif
        @if ($gate && ! $locked)<div class="{{ \App\Support\SerialGate::CSS }}">@endif
        @if ($bodyHalves)
            <div class="{{ $bodyClass }}" lang="{{ $post->language }}" data-read-body>{!! $bodyHalves[0] !!}</div>
            <x-ad-slot spot="article_mid" :height="280" class="!mb-2 !mt-10" />
            <p class="mb-8 text-center text-sm font-semibold text-ink2">লেখাটি চলছে <span aria-hidden="true">↓</span></p>
            <div class="prose-bn" lang="{{ $post->language }}" data-read-body>{!! $bodyHalves[1] !!}</div>
        @else
            <div class="{{ $bodyClass }}" lang="{{ $post->language }}" data-read-body>{!! $bodyHtml !!}</div>
        @endif
        @if ($gate && ! $locked)</div>@endif
        @if ($locked)
            @include('partials.serial-gate')
        @endif

        @if ($post->isKids() && $post->glossaryRows())
            {{-- D101: hard words, for children learning Bengali abroad --}}
            <section class="mt-10 rounded-2xl border-2 border-navy bg-peach-light p-4 sm:p-5" aria-labelledby="glossary-h">
                <h2 id="glossary-h" class="font-display text-2xl font-extrabold">শব্দের মানে <span class="text-base font-bold text-ink2" lang="en">(Word meanings)</span></h2>
                <dl class="mt-3 divide-y divide-rule">
                    @foreach ($post->glossaryRows() as $g)
                        <div class="flex flex-wrap items-baseline gap-x-3 py-2">
                            <dt class="text-xl font-bold">{{ $g['word'] }}</dt>
                            <dd class="text-lg">@if (filled($g['bn'] ?? null)){{ $g['bn'] }}@endif @if (filled($g['en'] ?? null))<span class="text-ink2" lang="en">({{ $g['en'] }})</span>@endif</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($nav)
            {{-- D108: a serial episode ends with "ক্রমশ" (to be continued), as Bengali magazines always printed it --}}
            @unless ($locked)<div class="hp-mark my-10 text-center font-hand text-3xl text-red">{{ $post->isLastEpisode() ? __('সমাপ্ত') : 'ক্রমশ…' }}</div>@endunless
            {{-- D281: previous and next as two equal buttons, the way back to the start, and every episode --}}
            <nav class="mb-8 rounded-2xl border-2 border-navy bg-sky-tint p-4" aria-label="ধারাবাহিকের পর্ব">
                <div class="text-sm font-bold text-ink2">ধারাবাহিক: <a href="{{ $post->serial->url() }}" class="text-navy underline">{{ $post->serial->title }}</a></div>
                <div class="mt-2 grid gap-2 {{ $nav['prev'] ? 'grid-cols-2' : 'grid-cols-1' }}">
                    @if ($nav['prev'])
                        <a href="{{ $nav['prev']->url() }}" class="flex min-h-14 flex-col items-center justify-center rounded-xl border-2 border-navy bg-white px-2 py-1 text-center font-bold leading-snug">← আগের পর্ব<span class="text-sm font-semibold">পর্ব {{ \App\Support\Bn::num((string) $nav['prev']->episode_no) }}</span></a>
                    @endif
                    @if ($nav['next'])
                        <a href="{{ $nav['next']->url() }}" class="flex min-h-14 flex-col items-center justify-center rounded-xl bg-navy px-2 py-1 text-center font-bold leading-snug text-white">পরের পর্ব →<span class="text-sm font-semibold">{{ $nav['prev'] ? 'পর্ব '.\App\Support\Bn::num((string) $nav['next']->episode_no) : $nav['next']->episodeLabel() }}</span></a>
                    @elseif ($post->isLastEpisode())
                        <span class="flex min-h-14 items-center justify-center rounded-xl border-2 border-navy bg-white px-2 text-center font-bold">গল্প শেষ</span>
                    @else
                        <span class="flex min-h-14 flex-col items-center justify-center rounded-xl border-2 border-dashed border-navy bg-white px-2 py-1 text-center font-bold leading-snug text-ink2">পরের পর্ব আসবে<span class="text-sm font-semibold">{{ $post->serial->nextWord() }}</span></span>
                    @endif
                </div>
                @if (! $nav['next'] && ! $post->isLastEpisode())
                    @if ($post->episode_teaser)
                        {{-- D172: one line about what comes next, so readers come back --}}
                        <p class="mt-2 rounded-xl bg-white p-3 font-serif text-lg"><strong class="font-sans text-sm text-red">পরের পর্বে</strong><br>{{ $post->episode_teaser }}</p>
                    @endif
                    <div class="mt-3">@include('serial-follow', ['serial' => $post->serial, 'following' => $post->serial->isFollowedBy(auth()->user())])</div>
                @endif
                @if ($nav['index'] >= 2)
                    <a href="{{ $nav['first']->url() }}" class="mt-2 flex min-h-12 items-center justify-center rounded-xl border-2 border-navy bg-peach-light px-3 font-bold">শুরু থেকে পড়ুন (পর্ব ১)</a>
                @endif
                @if ($post->isLastEpisode())
                    <a href="{{ \App\Support\Url::to('/dharabahik') }}" class="mt-2 flex min-h-12 items-center justify-center rounded-xl bg-navy px-3 font-bold text-white">সব ধারাবাহিক দেখুন →</a>
                @endif
                @include('partials.episode-nav', ['nav' => $nav, 'where' => 'end'])
                @if ($genrePage = \App\Support\Genres::forSerial($post->serial))<a href="{{ $genrePage['url'] }}" class="mt-1 inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4" data-genre-link>আরও {{ $genrePage['name'] }} →</a>@endif   {{-- D435 --}}
            </nav>
            @include('case-guess', ['serial' => $post->serial])
            @include('partials.more-serials')   {{-- D436: two or three other serials to go on with --}}
        @else
        <div class="hp-mark my-10 text-center font-hand text-3xl text-red">{{ __('সমাপ্ত') }}</div>
        @endif
        {{-- D442: why the editor took this piece, in the editor's own approved words (never shown before the owner's click) --}}
        @if (filled($post->why_note) && ! $locked)
            <aside aria-labelledby="why-h" data-why-note class="mx-auto mb-8 max-w-[560px] border-l-4 border-red pl-4">
                <h2 id="why-h" class="text-sm font-bold text-red">{{ __('সম্পাদকের টীকা') }}</h2>
                <p class="mt-1 font-serif text-lg leading-relaxed">{{ $post->why_note }}</p>
            </aside>
        @endif
        {{-- D356: how the piece left the reader, right where it ends --}}
        @include('partials.reaction-card')
        {{-- Part D: one tap of thanks to the writer (fixed choices, no free text) --}}
        @include('partials.thanks')
        {{-- Sending it on (2026-12): one compact row right under the card, on every screen --}}
        @include('partials.share-row')
        @foreach (\App\Models\Collection::forPost($post->id) as $col)
            {{-- D97 (UX review): right where the piece ends, the next piece of its collection --}}
            @foreach ([\App\Models\Collection::nextAfter($col['ids'], $post->id)] as $nextPost)
            <a href="{{ $nextPost ? $nextPost->url() : \App\Support\Url::to('/sonkolon/'.$col['slug']) }}" class="mb-8 flex min-h-14 items-center justify-between gap-3 rounded-2xl border-2 border-navy bg-sky-tint px-4 py-3 hover:bg-peach-light">
                <span><span class="block text-sm font-bold text-ink2">“{{ $col['title'] }}” সংকলনের লেখা</span>
                    <span class="block font-bold">{{ $nextPost ? 'পরেরটি: '.$nextPost->title : 'সংকলনের সব লেখা দেখুন' }}</span></span><span aria-hidden="true">→</span></a>
            @endforeach
        @endforeach

        {{-- D293: the topic pages now follow "পরের লেখা" (partials/after-piece) --}}
        @include('partials.after-piece')
        @include('partials.support-nudge')   {{-- D454 --}}
    </article>
    {{-- "শুধু লেখা" on (computers): the one control left on screen, top right --}}
    <button type="button" data-read-focus-set="0" data-read-focus-exit class="fixed right-6 top-5 z-50 hidden h-10 items-center gap-2 rounded-full border-2 border-navy bg-white px-4 font-bold text-navy hover:bg-peach-light">
        {{ __('শুধু লেখা') }} <span aria-hidden="true">✕</span><kbd class="rounded border border-rule bg-paper px-1.5 font-sans text-xs font-semibold text-ink2">Esc</kbd></button>

    @if ($post->isLive() && ! $post->isKids())
        {{-- D173 (owner): a reader picks a line and shares it as a Hatpakha card. The card is drawn in the browser. --}}
        {{-- C6: next to it, "রাখুন" keeps the line in the reader's library (signed-in readers; guests are asked to sign in) --}}
        <div class="pointer-events-none fixed bottom-[calc(4.75rem+env(safe-area-inset-bottom))] left-1/2 z-40 flex w-max max-w-[calc(100vw-1.5rem)] -translate-x-1/2 flex-wrap-reverse items-center justify-center gap-2 md:bottom-6">
            <button type="button" data-quote-pill hidden class="pointer-events-auto flex h-12 items-center gap-2 whitespace-nowrap rounded-full bg-navy px-5 font-bold text-white shadow-[3px_3px_0_#CB1B32]">
                <span aria-hidden="true" class="font-serif text-2xl leading-none text-peach">❝</span> {{ __('এই লাইন শেয়ার করুন') }}</button>
            @auth
                <button type="button" data-keep-pill data-keep-url="{{ route('lines.store', $post) }}" data-kept="{{ __('✓ রাখা হলো') }}" hidden class="pointer-events-auto flex h-12 items-center whitespace-nowrap rounded-full border-2 border-navy bg-white px-4 font-bold text-navy shadow-[3px_3px_0_#CB1B32]">{{ __('রাখুন') }}</button>
            @else
                <a data-keep-pill hidden href="{{ \App\Support\Url::to('/login') }}?next={{ rawurlencode(parse_url($post->url(), PHP_URL_PATH)) }}" class="pointer-events-auto flex h-12 items-center whitespace-nowrap rounded-full border-2 border-navy bg-white px-4 text-sm font-bold text-navy shadow-[3px_3px_0_#CB1B32]">{{ __('সাইন ইন করে লাইন রাখুন') }}</a>
            @endauth
        </div>
        <p data-keep-msg role="status" class="sr-only"></p>
        <div data-quote-dialog hidden class="fixed inset-0 z-[70] flex items-end justify-center bg-navy/60 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="quote-dialog-h">
            <div class="max-h-[100dvh] w-full max-w-[460px] overflow-y-auto rounded-t-3xl border-2 border-navy bg-paper p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:rounded-3xl">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="quote-dialog-h" class="font-display text-xl font-extrabold">{{ __('আপনার বেছে নেওয়া লাইন') }}</h2>
                    <button type="button" data-quote-close class="flex h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold">{{ __('✕ বন্ধ') }}</button>
                </div>
                <canvas data-quote-canvas width="1080" height="1080" class="mt-3 block h-auto w-full rounded-2xl border border-rule" aria-label="{{ __('শেয়ার করার ছবি') }}"></canvas>
                <div class="mt-3 grid gap-2">
                    <button type="button" data-quote-share class="flex h-12 items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">{{ __('শেয়ার করুন') }}</button>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" data-quote-download class="flex h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3 font-bold">{{ __('ছবি নামান') }}</button>
                        <a data-quote-wa href="#" target="_blank" rel="noopener" class="flex h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3 font-bold">{{ __('WhatsApp-এ লেখা') }}</a>
                    </div>
                </div>
                <p data-quote-msg role="status" class="mt-2 min-h-5 text-center text-sm font-semibold text-sky-night"></p>
            </div>
        </div>
    @endif
</x-layouts.app>
