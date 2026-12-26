{{-- D356 (owner, after two UX reviews of the mockup): the response card sits right under the last line (serials: under the
     episode buttons), where phone readers still are. Until a feeling is chosen only the five feelings show; then one sentence
     in the feeling's own Bengali (counts only from 5 answers, "আপনিই প্রথম" for the first), and the comment box opens with a
     question that fits the feeling (nothing is focused, no keyboard pops up). A guest's name field appears once they start
     typing. Without JavaScript everything is simply shown. A children's piece has no comment box (D101). $post, $comments. --}}
@php
    use App\Support\Bn;
    use App\Support\Feelings;
    use App\Support\Url;
    $me = auth()->user();
    $kids = $post->isKids();
    $here = parse_url($post->url(), PHP_URL_PATH);
    $mine = Feelings::mine($me, $post);
    $feel = Feelings::counts($post);
    $showCounts = array_sum($feel) >= Feelings::SHOW_COUNTS_FROM;
    // only a writer with an account has a page where the answers show; desk pieces and old poets have none
    $writerSees = $post->authors->contains(fn ($a) => $a->user_id);
    $askDefault = __('লেখককে দু লাইন লিখুন');
@endphp
<section id="reactions" data-md-skip data-reaction-card @if ($mine) data-felt @endif @if ($showCounts) data-show-counts @endif
    data-writer-sees="{{ $writerSees ? '1' : '' }}"
    class="mb-8 scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6" aria-labelledby="reactions-h">
    <h2 id="reactions-h" class="text-center font-hand text-3xl font-normal text-red">{{ __('পড়ে কেমন লাগল?') }}</h2>
    <div class="mt-3 flex flex-wrap items-center justify-center gap-2" data-feelings>
        @foreach (Feelings::LIST as $key => [$label, $said])
            {{-- D252: a reader without an account taps too, no sign-in (POST /feel, once a phone); the phone remembers which --}}
            <form method="POST" action="{{ auth()->check() ? route('like', $post) : Url::to('/feel/'.$post->id) }}" data-toggle="feel" @guest data-guest="{{ $post->id }}" @endguest>@csrf<input type="hidden" name="feeling" value="{{ $key }}">
                <button data-feeling="{{ $key }}" data-said="{{ __($said) }}" data-ask="{{ __(Feelings::QUESTIONS[$key]) }}"
                    class="flex min-h-12 items-center gap-1.5 rounded-full border-2 px-4 font-bold {{ $mine === $key ? 'border-red bg-red text-white' : 'border-navy bg-white' }}" aria-pressed="{{ $mine === $key ? 'true' : 'false' }}">
                    <span class="hp-tick" aria-hidden="true">✓</span><span>{{ __($label) }}</span> <span data-count class="tabular-nums">{{ $showCounts && $feel[$key] ? Bn::num((string) $feel[$key]) : '' }}</span></button>
            </form>
        @endforeach
    </div>

    {{-- One sentence once a feeling is chosen (filled in by app.js from the counts the server sends back) --}}
    <p data-feel-thanks @if (! session('felt')) hidden @endif class="mt-3 rounded-xl bg-sky-tint p-3 text-sky-night" role="status">{{ __('ধন্যবাদ!') }}@if ($writerSees) {{ __('লেখক জানতে পারবেন।') }}@endif</p>

    @if ($kids)
        <a data-after-feel href="{{ \App\Support\ShareTags::whatsapp(($post->share_text ?: $post->title).' — '.$post->url(), $post) }}" rel="noopener" target="_blank"
            class="mt-3 flex min-h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-5 font-bold">{{ __('বন্ধুকে পাঠান') }}</a>
    @else
        @if (session('comment_status'))
            <p class="mt-3 rounded-xl bg-sky-tint p-3 font-semibold" role="status">{{ session('comment_status') }}</p>
        @endif

        {{-- Comment form (D39). Plain text; guests write with a name only and are always checked by an editor. --}}
        <form id="comment-form" data-after-feel method="POST" action="{{ route('comment.store', $post) }}" class="mt-4 scroll-mt-24">
            @csrf
            <input type="hidden" name="started" value="{{ \App\Http\Controllers\CommentController::startedToken() }}">
            <div aria-hidden="true" class="absolute -left-[9999px] h-px w-px overflow-hidden"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <label class="block">
                <span class="mb-1 block text-lg font-bold" data-ask-here data-default="{{ $askDefault }}">{{ $mine && isset(Feelings::QUESTIONS[$mine]) ? Feelings::QUESTIONS[$mine] : $askDefault }}</span>
                <textarea name="body" rows="2" enterkeyhint="send" required minlength="2" maxlength="3000" placeholder="{{ __('লেখককে কিছু বলুন…') }}"
                    class="block w-full rounded-xl border-2 border-navy bg-paper p-3 text-lg leading-relaxed focus:border-sky-deep focus:bg-white">{{ old('parent_id') ? '' : old('body') }}</textarea>
            </label>
            @if (! old('parent_id'))@error('body')<p class="mt-2 font-semibold text-red" role="alert">{{ $message }}</p>@enderror @endif
            @auth
                <p class="mt-2 text-sm text-ink2"><strong class="text-navy">{{ $me->name }}</strong> {{ __('হিসেবে লিখছেন') }}</p>
            @else
                <div data-when-typing>
                    <label class="mt-2 block">
                        <span class="sr-only">{{ __('আপনার নাম') }}</span>
                        <input name="name" type="text" value="{{ old('name') }}" required minlength="2" maxlength="80" autocomplete="name" placeholder="{{ __('আপনার নাম') }}"
                            class="block h-12 w-full rounded-xl border-2 border-navy bg-paper px-4 text-lg focus:border-sky-deep focus:bg-white">
                    </label>
                    @error('name')<p class="mt-2 font-semibold text-red" role="alert">{{ $message }}</p>@enderror
                    <x-turnstile action="comment" class="mt-2" :lazy="true" appearance="interaction-only" />
                </div>
            @endauth
            <label class="mt-1 flex min-h-11 items-center gap-2 text-sm text-ink2" @guest data-when-typing @endguest>
                <input type="checkbox" name="not_featured" value="1" class="h-6 w-6 accent-red" @checked(old('not_featured'))>
                @if (app()->isLocale('en'))Do not show it in "Readers' letters" on the home page @else প্রথম পাতার "পাঠকের চিঠি"-তে দেখাবেন না @endif
            </label>
            <div class="mt-1 grid grid-cols-2 gap-2">
                <button class="flex h-12 items-center justify-center rounded-full bg-red px-4 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">{{ app()->isLocale('en') ? 'Send comment' : 'মতামত পাঠান' }}</button>
                <a href="{{ \App\Support\ShareTags::whatsapp(($post->share_text ?: $post->title).' — '.$post->url(), $post) }}" rel="noopener" target="_blank"
                    class="flex h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3 font-bold">{{ __('বন্ধুকে পাঠান') }}</a>
            </div>
            <p class="mt-2 text-center text-xs text-ink2">
                @if (app()->isLocale('en'))
                @guest An editor reads each comment before it shows. <a class="inline-flex min-h-11 items-center font-bold text-sky-night underline" href="{{ Url::to('/login') }}?next={{ rawurlencode($here.'#reactions') }}">Sign in to write</a> and it shows sooner. @endguest
                Polite comments about the piece are published. Links, websites and e-mail addresses are not allowed.
                @else
                @guest সম্পাদক দেখে প্রকাশ করেন। <a class="inline-flex min-h-11 items-center font-bold text-sky-night underline" href="{{ Url::to('/login') }}?next={{ rawurlencode($here.'#reactions') }}">লগ-ইন করে লিখলে</a> তাড়াতাড়ি প্রকাশ পায়। @endguest
                ভদ্র ও প্রাসঙ্গিক মতামত প্রকাশ পায়। লিংক, ওয়েবসাইট বা ই-মেলের ঠিকানা দেওয়া যায় না।
                @endif
            </p>
        </form>
        {{-- Before a feeling is chosen the form is folded away (app.js); this opens it for a reader who only wants to write --}}
        <p data-before-feel hidden class="mt-3 text-center">
            <button type="button" data-open-comment class="inline-flex min-h-11 items-center font-bold text-sky-night underline">{{ __('অথবা সরাসরি লেখককে কিছু বলুন') }}</button>
        </p>

        {{-- A5 (research 2026-11): the comments are shown once, in the list further down; here only the way there --}}
        <div class="mt-4 border-t border-rule pt-3">
            @if ($comments->isEmpty())
                <p class="text-ink2">{{ __('এখনও কেউ লেখেননি। প্রথম মতামতটি আপনার হোক।') }}</p>
            @else
                <a href="#comments" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">{{ __(':nটি মতামত পড়ুন ↓', ['n' => Bn::num((string) ($comments->count() + $comments->sum(fn ($c) => $c->replies->count())))]) }}</a>
            @endif
        </div>
    @endif
</section>
