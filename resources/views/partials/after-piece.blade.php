{{-- D241 (owner, with two UX reviews: "the scroll is too much... he is not able to find it... first show me the
     design"; then "2nd ad at the end; cards in one line, horizontal scroll"). Everything under a piece, in the order
     a reader needs it:
       1. one card: how the piece left them, the comment box, and the way to the comments (D356: now right under the
          last line, partials/reaction-card, included from post.blade.php)
       2. sending the piece on: one compact row (2026-12, partials/share-row, included from post.blade.php under the card)
       3. the writer, in one row (D371: before more to read)
       4. more pieces (three cards side by side on a computer; one line that scrolls sideways on a phone), then topic pages
       5. the first ad, after a clear gap (D371: never between the response card and the next piece to read)
       6. every comment, then the second ad (only when there are comments, so the two ads never meet)
       7. ONE way to hear of new pieces (A5): the WhatsApp channel, with e-mail folded under "ই-মেলে চান?"
     A children's piece has no comments and one ad, after the topic pages (D101). $post, $related, $comments. --}}
@php
    use App\Support\Bn;
    use App\Support\Feelings;
    use App\Support\Url;
    $me = auth()->user();
    $kids = $post->isKids();
    $saved ??= $me && \Illuminate\Support\Facades\DB::table('saved_posts')->where(['user_id' => $me->id, 'post_id' => $post->id])->exists();
    $here = parse_url($post->url(), PHP_URL_PATH);
    $loginNext = Url::to('/login').'?next='.rawurlencode($here.'#reactions');
    $mine = Feelings::mine($me, $post);
    $feel = Feelings::counts($post);
    $writerUsers = $post->authors->pluck('user_id')->filter()->all();
    $who = function ($c) use ($writerUsers) {
        $isWriter = $c->user_id && in_array($c->user_id, $writerUsers, true);

        return [$isWriter, ! $isWriter && $c->user?->hasRole(\App\Enums\Role::Editor)];
    };
    $wa = config('services.social.whatsapp');
@endphp

{{-- 1. The response card now sits right under the last line (D356): partials/reaction-card, included from post.blade.php --}}


{{-- 2. The writer, in one row (owner, 2026-12-02: the writer first, then more to read) --}}
@foreach ($post->authors as $a)
    <x-author-card :author="$a" compact />
@endforeach

{{-- 3. More to read, right after the card (A5): cards in one line (owner: "cards, in one line, horizontal scroll").
     Part D: on top of the cards, the one clear step on (the next episode; for a signed-in reader, where they stopped). --}}
@php
    $peNext = rescue(fn () => \App\Support\PieceEnd::next($post, $me, $nav ?? null), [], false);
@endphp
@if ($related->isNotEmpty() || $peNext)
    <section class="mt-10" aria-labelledby="next-h">
        <div class="flex items-baseline justify-between gap-3">
            <h2 id="next-h" class="font-display text-3xl font-extrabold">{{ __('পরের লেখা') }}</h2>
            @if ($related->count() > 2)<span class="text-sm font-bold text-ink2 sm:hidden" aria-hidden="true">{{ __('পাশে সরান →') }}</span>@endif
        </div>
        @include('partials.piece-next')
        {{-- computers: three cards side by side (2026-12); phones keep the line that scrolls sideways --}}
        @if ($related->isNotEmpty())
        <ul class="-mx-5 mt-3 flex snap-x snap-mandatory gap-3 overflow-x-auto px-5 pb-3 md:mx-0 md:grid md:grid-cols-3 md:gap-4 md:overflow-visible md:px-0" tabindex="0" aria-label="{{ __('পরের লেখা') }}">
            @foreach ($related as $r)
                <li class="w-[44%] flex-none snap-start sm:w-[calc(25%-.6rem)] md:w-auto {{ $loop->index >= 3 ? 'md:hidden' : '' }}">
                    <a href="{{ $r->url() }}" class="lift block h-full overflow-hidden rounded-2xl border-2 border-navy bg-white hover:bg-peach-light">
                        @if ($r->hasCardImage())
                            <picture class="contents">{!! \App\Support\Images::source($r->featured_image_path, '300px') !!}<img src="{{ asset($r->featured_image_path) }}" alt="{{ $r->title }}" loading="lazy" width="300" height="200" class="aspect-[3/2] w-full object-cover"></picture>
                        @else
                            {{-- A7: no picture: the house title card (the title is on it), never a lone letter --}}
                            <x-title-card :post="$r" class="!aspect-[3/2] !rounded-none border-b-2 border-navy" />
                        @endif
                        <span class="block p-3">
                            @if ($r->hasCardImage())<span class="block font-serif text-[17px] font-bold leading-snug">{{ $r->title }}</span>@endif
                            <span class="mt-1 block text-sm text-ink2">{{ ($r->authors->first()?->publicName() ?? '').($r->section ? ' · '.$r->section->name_bn : '') }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        @endif
    </section>
@endif

{{-- 3. Sending it on moved up (desktop reading, 2026-12): one compact row right under the response card, partials/share-row --}}

{{-- 4. This piece's topic pages (D293), next to the other ways on --}}
@if ($post->isLive())
    @include('partials.topic-chips', ['topics' => \App\Support\Topics::forPost($post), 'heading' => __('এই বিষয়ের আরও লেখা'), 'class' => 'mt-8'])
@endif




{{-- 4a. Today's riddle, one compact card (D450) --}}
@include('partials.piece-riddle')

{{-- 4a2. D487 + part D: ONE box: "আজ হাতপাখায়", the links into the other doors ("হাতপাখায় আরও", "আপনিও লিখুন") and one quiet
     line for a home with children; the games are not linked again where the riddle card is --}}
@include('partials.piece-end', ['pe' => rescue(fn () => \App\Support\PieceEnd::box($post, ! $kids && ($post->language ?? 'bn') === 'bn' && filled(rescue(fn () => \App\Support\WordGame::riddle()['words'][0]['clue'] ?? null, null, false))), null, false)])

{{-- 4b. The first ad (owner, 2026-12-02, D371: never between "পড়ে কেমন লাগল?" and the next piece to read): after the writer,
     "পরের লেখা" and the topic pages, before the comments; a rule and clear space above it. A children's piece keeps its one ad here. --}}
<div class="mt-10 border-t border-rule pt-2" data-md-skip><x-ad-slot :spot="$kids ? 'article_2' : 'article'" :height="250" /></div>

{{-- 6. Every comment (D39, D74): who, when, what. Plain text, always escaped.
     D252: each with its published replies under it, and "উত্তর দিন" (a fold-out box: works without JavaScript). --}}
@if (! $kids && $comments->isNotEmpty())
    @php
        $total = $comments->count() + $comments->sum(fn ($c) => $c->replies->count());
        $replied = session('reply_status');
    @endphp
    <section id="comments" class="mt-10 scroll-mt-24" aria-labelledby="comments-h">
        <div class="flex items-baseline justify-between gap-3 border-b-2 border-navy pb-3">
            <h2 id="comments-h" class="font-display text-3xl font-extrabold">{{ __('পাঠকের মতামত') }} <span class="text-ink2">({{ Bn::num((string) $total) }})</span></h2>
            <a href="#comment-form" class="inline-flex min-h-11 flex-none items-center font-bold text-sky-night underline">{{ __('মতামত লিখুন ↑') }}</a>
        </div>
        <ol class="mt-2">
            @foreach ($comments as $c)
                @php [$isWriter, $isDesk] = $who($c); @endphp
                <li id="comment-{{ $c->id }}" class="scroll-mt-24 border-b border-rule py-5 last:border-0 target:rounded-xl target:border-l-4 target:border-navy target:bg-sky-tint target:px-3">
                    @include('partials.comment-one', ['c' => $c, 'isWriter' => $isWriter, 'isDesk' => $isDesk, 'small' => false])
                    @if ($c->replies->isNotEmpty())
                        <ol class="ml-6 mt-3 border-l-4 border-peach pl-4" aria-label="{{ app()->isLocale('en') ? 'Replies' : 'উত্তর' }}">
                            @foreach ($c->replies as $r)
                                @php [$rWriter, $rDesk] = $who($r); @endphp
                                <li id="comment-{{ $r->id }}" class="scroll-mt-24 py-2 target:rounded-xl target:border-l-4 target:border-navy target:bg-sky-tint target:px-3">
                                    @include('partials.comment-one', ['c' => $r, 'isWriter' => $rWriter, 'isDesk' => $rDesk, 'small' => true])
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    @if (is_array($replied) && (int) ($replied['to'] ?? 0) === $c->id)
                        <p class="ml-6 mt-3 rounded-xl bg-sky-tint p-3 font-semibold" role="status">{{ $replied['text'] }}</p>
                    @endif
                    {{-- reply box --}}
                    @php($mineFailed = (int) old('parent_id') === $c->id && $errors->any())
                    <details class="ml-6 mt-2 group" @if ($mineFailed) open @endif>
                        <summary class="inline-flex min-h-11 cursor-pointer list-none items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-peach-light">{{ __('উত্তর দিন') }}</summary>
                        <form method="POST" action="{{ route('comment.store', $post) }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $c->id }}">
                            <input type="hidden" name="started" value="{{ \App\Http\Controllers\CommentController::startedToken() }}">
                            <div aria-hidden="true" class="absolute -left-[9999px] h-px w-px overflow-hidden"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                            @if (! $me && $writerUsers)
                                <p class="mb-2 rounded-xl bg-peach-light p-3 text-sm">@if (app()->isLocale('en'))The writer? To reply as the writer, first <a href="{{ Url::to('/login') }}?next={{ rawurlencode($here.'#comment-'.$c->id) }}" class="font-bold text-sky-night underline">sign in</a>.@else লেখক? লেখক হিসেবে উত্তর দিতে আগে <a href="{{ Url::to('/login') }}?next={{ rawurlencode($here.'#comment-'.$c->id) }}" class="font-bold text-sky-night underline">লগ-ইন করুন</a>।@endif</p>
                            @endif
                            @auth<p class="mb-2 text-sm text-ink2"><strong class="text-navy">{{ $me->name }}</strong>@if (in_array($me->id, $writerUsers, true)) ({{ __('লেখক') }})@endif {{ __('হিসেবে লিখছেন') }}</p>@endauth
                            <label class="block"><span class="sr-only">{{ __('আপনার উত্তর') }}</span>
                                <textarea name="body" rows="2" required minlength="2" maxlength="3000" placeholder="{{ __(':name-কে উত্তর লিখুন…', ['name' => $c->author_name]) }}"
                                    class="block w-full rounded-xl border-2 border-navy bg-paper p-3 text-lg leading-relaxed focus:border-sky-deep focus:bg-white">{{ $mineFailed ? old('body') : '' }}</textarea>
                            </label>
                            @if ($mineFailed)@error('body')<p class="mt-2 font-semibold text-red" role="alert">{{ $message }}</p>@enderror @endif
                            @guest
                                <label class="mt-2 block"><span class="sr-only">{{ __('আপনার নাম') }}</span>
                                    <input name="name" type="text" required minlength="2" maxlength="80" autocomplete="name" placeholder="{{ __('আপনার নাম') }}" class="block h-12 w-full rounded-xl border-2 border-navy bg-paper px-4 text-lg focus:border-sky-deep focus:bg-white">
                                </label>
                                <x-turnstile action="comment" class="mt-2" :lazy="true" appearance="interaction-only" />
                            @endguest
                            <div class="mt-2 flex flex-wrap items-center gap-3">
                                <button class="flex h-12 flex-1 items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] sm:flex-none">{{ __('উত্তর পাঠান') }}</button>
                                <button type="button" data-close-details class="flex h-12 items-center px-3 font-bold text-ink2 underline">{{ app()->isLocale('en') ? 'Cancel' : 'বাতিল' }}</button>
                            </div>
                            <p class="mt-2 text-xs text-ink2">@if (app()->isLocale('en'))@guest An editor reads each reply before it shows. Want an e-mail when someone answers? <a class="font-bold text-sky-night underline" href="{{ Url::to('/login') }}?next={{ rawurlencode($here.'#comment-'.$c->id) }}">Sign in</a> first. @else You will get an e-mail when someone writes after your reply. @endguest @else @guest সম্পাদক দেখে প্রকাশ করেন। কেউ উত্তর দিলে ই-মেলে খবর পেতে চান? আগে <a class="font-bold text-sky-night underline" href="{{ Url::to('/login') }}?next={{ rawurlencode($here.'#comment-'.$c->id) }}">লগ-ইন করে</a> লিখুন। @else কেউ আপনার উত্তরের পরে লিখলে ই-মেলে খবর পাবেন। @endguest @endif</p>
                        </form>
                    </details>
                </li>
            @endforeach
        </ol>
    </section>
    {{-- 6b. The second ad (D361, moved by D371): after the comments, so it is never next to the first ad; only when there are comments --}}
    <x-ad-slot spot="article_2" :height="250" />
@elseif (! $kids)
    <span id="comments" class="block scroll-mt-24"></span>   {{-- old links to #comments still land near the form --}}
@endif


{{-- 8. One way to hear of new pieces (A5). The WhatsApp channel when there is one (not for children's pieces); e-mail
     stays one tap away, folded (opened again after a sign-up from it, to show the answer). Without a channel, the e-mail card. --}}
<section class="mt-10" data-md-skip aria-labelledby="news-h">
    <h2 id="news-h" class="font-display text-2xl font-extrabold">{{ __('নতুন লেখা বেরোলে খবর পান') }}</h2>
    @if (! $kids && filled($wa))
        <a href="{{ $wa }}" rel="noopener" target="_blank" class="mt-3 flex min-h-14 flex-wrap items-center justify-between gap-3 rounded-2xl bg-navy px-5 py-4 text-white">
            <span><span class="block text-lg font-bold leading-snug text-white">{{ __('হোয়াটসঅ্যাপ চ্যানেল') }}</span><span class="block text-sm text-white">{{ __('আপনার নম্বর কেউ দেখতে পায় না।') }}</span></span>
            <span class="flex min-h-11 flex-none items-center rounded-full bg-paper px-5 font-bold text-navy">{{ __('হোয়াটসঅ্যাপে খবর নিন →') }}</span></a>
        <details class="group mt-2" data-mail-fold @if (session('newsletter_from') === 'card' || ($errors->has('email') && old('from') === 'card')) open @endif>
            <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1 font-bold text-sky-night underline [&::-webkit-details-marker]:hidden">{{ $me && ! $me->mail_opt_out ? __('ই-মেলের চিঠি') : __('ই-মেলে চান?') }} <span class="transition group-open:rotate-90" aria-hidden="true">›</span></summary>
            <x-newsletter-signup variant="card" />
        </details>
    @else
        <x-newsletter-signup variant="card" />
    @endif
</section>
