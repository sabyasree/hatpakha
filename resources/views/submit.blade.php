<x-layouts.app :seo="$seo">
    @vite('resources/js/submit.js')
    @include('partials.chat')
    <section class="mx-auto max-w-[820px] px-5 pb-28 pt-8 sm:pb-16">
        <div class="flex items-center justify-between gap-2">
            <nav aria-label="অবস্থান" class="text-sm text-ink2"><a href="{{ \App\Support\Url::to('/account') }}" class="inline-flex min-h-11 items-center hover:text-red">← আমার লেখা</a></nav>
            @include('partials.chat-button')
        </div>
        <div class="mt-2 flex flex-wrap items-end justify-between gap-2">
            <h1 class="font-display text-4xl font-extrabold">{{ ! $editable ? $post->title : ($post->exists ? 'লেখাটি সাজান' : 'নতুন লেখা') }}</h1>
            <span id="autosave-status" aria-live="polite" class="text-sm font-semibold text-sky-night"></span>
        </div>
        @if ($editable)
        <p class="mt-1 text-sm text-ink2">লিখতে লিখতে নিজে থেকেই খসড়া রাখা হয়। <a href="{{ \App\Support\Url::to('/submissions') }}" class="font-bold underline" target="_blank">লেখা পাঠানোর নিয়ম</a> · <a href="{{ \App\Support\Url::to('/lekhar-dak') }}" class="font-bold underline" target="_blank">লেখার ডাক</a></p>
        @endif

        @if (session('status'))
            <div role="status" class="mt-5 rounded-xl border-2 border-sky bg-sky-tint p-4 font-semibold text-sky-night">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-5 rounded-xl border-2 border-red bg-peach-light p-4 font-semibold text-red-dark">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        @endif
        @if ($post->status === 'changes' && $post->review_note)
            <div class="mt-5 whitespace-pre-line rounded-xl border-2 border-red bg-peach-light p-4"><strong>সম্পাদকের মন্তব্য:</strong> {{ $post->review_note }}@if ($post->review_fixes)<p class="mt-3 text-sm"><strong>আমাদের ছোট সংশোধন</strong> (শুধু বানান আর যতিচিহ্ন, লেখায় বসানো আছে):
{{ $post->fixesText() }}</p>@endif<p class="mt-3 text-sm text-ink2">যেমন আছে তেমনই রাখতে চাইলে কিছু না বদলেই আবার জমা দিতে পারেন; আমরা আবার মন দিয়ে পড়ব।</p></div>
        @endif
        @if ($needsVerification)
            <div class="mt-5 rounded-xl border-2 border-red bg-peach-light p-4 font-semibold">জমা দেওয়ার আগে ইমেল যাচাই করুন। খসড়া এখনই লিখে রাখতে পারেন।</div>
        @endif

        @if ($post->status === 'confirm' && $post->pending_edits)
            {{-- The editor's word changes, waiting for the writer's OK (D42). --}}
            <div class="mt-6 rounded-2xl border-2 border-sky bg-sky-tint p-5">
                <h2 class="text-xl font-extrabold">সম্পাদকের প্রস্তাবিত বদল</h2>
                <p class="mt-1">লেখাটি মনোনীত হয়েছে। প্রকাশের আগে সম্পাদক এই শব্দগুলো বদলাতে চান:</p>
                <ul class="mt-3 space-y-2">
                    @foreach ((array) ($post->pending_edits['edits'] ?? []) as $e)
                        <li class="rounded-xl bg-white p-3"><del class="text-ink2">{{ $e['original'] }}</del> → <strong>{{ $e['replacement'] }}</strong></li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ \App\Support\Url::to('/submit/'.$post->id.'/confirm') }}" class="mt-4">
                    @csrf
                    <button name="answer" value="accept" class="h-12 rounded-full bg-red px-6 font-bold text-white">ঠিক আছে, প্রকাশ করুন</button>
                </form>
                <form method="POST" action="{{ \App\Support\Url::to('/submit/'.$post->id.'/confirm') }}" class="mt-4">
                    @csrf
                    <label class="block"><span class="mb-1 block font-bold">আপত্তি থাকলে লিখুন</span>
                        <textarea name="reason" rows="3" class="block w-full rounded-xl border-2 border-navy bg-white p-3">{{ old('reason') }}</textarea></label>
                    <button name="answer" value="object" class="mt-2 h-11 rounded-full border-2 border-navy px-5 font-bold">আপত্তি জানান</button>
                </form>
            </div>
        @endif
        @if (! $editable)
            @php $selectedBefore = \App\Support\Reselect::waiting($post); /* D478 */ @endphp
            <div class="mt-6 rounded-xl border-2 border-navy p-5">
                <p class="text-ink2">অবস্থা: <strong class="text-ink">{{ $selectedBefore ? \App\Http\Controllers\AccountController::AGAIN[0] : (\App\Http\Controllers\AccountController::STATUS[$post->status][0] ?? $post->status) }}</strong></p>
                @if (in_array($post->status, ['pending', 'confirm', 'scheduled'], true) && $post->submitted_at)
                    @include('account.partials.tracker', ['p' => $post, 'class' => 'mt-3'])
                @endif
                @if ($selectedBefore)
                    <p class="mt-2 font-semibold">{{ \App\Http\Controllers\AccountController::AGAIN[1] }} আগের জানানো দিনটি ততদিন আর থাকছে না।</p>
                @elseif ($post->status === 'pending')
                    <p class="mt-2 text-sm text-ink2">{{ \App\Support\Review::REPLY_TEXT }} ই-মেলে জানাই।@if ($line = \App\Support\WriterJourney::replyLine()) {{ $line }}।@endif</p>
                @endif
                @if (in_array($post->status, \App\Http\Controllers\SubmissionController::TAKE_BACK, true) && ! $post->isLive())
                    @include('account.partials.take-back', ['p' => $post, 'class' => 'mt-3 rounded-xl bg-peach-light p-4'])
                @elseif ($post->status === 'published' || $post->isLive())
                    <p class="mt-2 font-bold">প্রকাশিত লেখা এখান থেকে বদলানো বা তুলে নেওয়া যায় না।</p>
                    <p class="mt-1 text-ink2">কিছু বদলাতে চাইলে নিচে লিখে সম্পাদককে পাঠান, বা <a class="font-bold underline" href="mailto:editor@hatpakha.com">editor@hatpakha.com</a>-এ ই-মেইল করুন।</p>
                    @include('account.partials.change-request', ['p' => $post, 'class' => 'mt-3 rounded-xl bg-peach-light'])
                @endif
            </div>
            @if ($post->status === 'rejected')
                @include('account.partials.declined', ['p' => $post])
                <h2 class="mt-8 font-display text-2xl font-extrabold">যে লেখাটি পাঠিয়েছিলেন</h2>
            @endif
            @if ($post->featured_image_path)<img src="{{ asset($post->featured_image_path) }}" alt="" class="mt-6 w-full rounded-2xl">@endif
            <div class="{{ $post->format === 'poem' ? 'poem-bn text-center' : 'prose-bn' }} mt-6">{!! $post->body_html !!}</div>
        @else
            @php request()->attributes->set('hp.no-bottom-nav', true); @endphp
            {{-- The composer (owner: "as easy as Facebook or Instagram", on phone and web). Field names are unchanged;
                 without JavaScript every part still works as a plain form. --}}
            @if ($shared ?? false)
                <p class="mt-4 rounded-2xl bg-sky-tint p-4 font-bold text-sky-night" role="status">শেয়ার করা লেখাটি নিচে বসানো আছে। শিরোনাম আর বিভাগ ঠিক করে, একবার পড়ে নিয়ে পাঠান।</p>
            @endif
            @if (! $post->exists)
                @php $withEditor = \App\Models\Post::where('submitted_by', auth()->id())->where('status', 'pending')->latest('submitted_at')->limit(3)->get(['id', 'title']); @endphp
                @if ($withEditor->isNotEmpty())
                    {{-- D205: a writer who sent half a piece by mistake wrote to say "sending the whole again" --}}
                    <div class="mt-4 rounded-2xl border-2 border-navy bg-peach-light p-4">
                        <p class="font-bold">আগে পাঠানো লেখাটিই বদলাতে বা পুরোটা আবার দিতে চান?</p>
                        <p class="mt-1 text-sm text-ink2">তাহলে এখানে নতুন করে লিখবেন না। নিচের লেখাটিতে টিপে “ফিরিয়ে এনে বদলান” বেছে নিন।</p>
                        <ul class="mt-2 space-y-1">
                            @foreach ($withEditor as $w)
                                <li><a href="{{ \App\Support\Url::to('/submit/'.$w->id) }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">“{{ $w->title }}” বদলান</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endif
            <form method="POST" data-submit-form @if ($editable) data-editable="1" @endif @if (! $post->exists) data-new="1" @endif
                action="{{ \App\Support\Url::to($post->exists ? '/submit/'.$post->id : '/submit') }}"
                data-word-url="{{ \App\Support\Url::to('/submit/word') }}"
                data-autosave-url="{{ \App\Support\Url::to($post->exists ? '/submit/'.$post->id.'/autosave' : '/submit/autosave') }}"
                data-preview-url="{{ \App\Support\Url::to('/submit/preview') }}" enctype="multipart/form-data" class="mt-5" novalidate>
                @csrf

                {{-- 1. What kind of writing: pills, one tap --}}
                <fieldset class="mb-5 min-w-0">
                    <legend class="mb-2 font-bold">কী লিখছেন?</legend>
                    <div class="relative flex flex-wrap gap-2" data-sections>
                        @foreach ($sections as $s)
                            <label class="relative flex-none">
                                <input type="radio" name="section_id" value="{{ $s->id }}" data-format="{{ $s->format }}" class="peer sr-only" @checked((int) old('section_id', $post->section_id) === $s->id) @if ($loop->first) required @endif>
                                <span class="flex h-11 cursor-pointer items-center rounded-full border-2 border-navy bg-white px-4 font-bold peer-checked:bg-navy peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-sky-deep">{{ $s->name_bn }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p data-error="section" hidden class="mt-2 text-sm font-bold text-red" role="alert">কোন ধরনের লেখা, একটি বেছে নিন।</p>
                </fieldset>

                @if (\App\Support\WriterInvites::open())
                    {{-- Owner (2026-11-14): pieces for the ফিরে আসা সংখ্যা and ordinary pieces come by the same form; the writer says which. --}}
                    @php
                        $returnIssue = \App\Models\Issue::where('slug', \App\Support\WriterInvites::ISSUE_SLUG)->first();
                        $forIssue = (bool) old('for_issue', $returnIssue && (int) $post->issue_id === $returnIssue->id);
                    @endphp
                    <label class="mb-5 flex cursor-pointer items-start gap-3 rounded-2xl border-2 border-navy bg-peach-light p-4">
                        <input type="hidden" name="for_issue" value="0">
                        <input type="checkbox" name="for_issue" value="1" @checked($forIssue) class="mt-1 h-6 w-6 shrink-0 accent-red">
                        <span><span class="block font-bold">এই লেখাটি “ফিরে আসা সংখ্যা”-র জন্য</span>
                            <span class="block text-sm text-ink2">বিষয়: {{ \App\Support\WriterInvites::THEME_NOTE }}। পাঠানোর শেষ দিন {{ \App\Support\Bn::date(\Illuminate\Support\Carbon::parse(\App\Support\WriterInvites::LAST_DATE, 'Asia/Kolkata')) }}। টিক না দিলে লেখাটি সাধারণ লেখা হিসেবে যাবে।</span></span>
                    </label>
                @endif

                @php $contests = \App\Models\Contest::openNow()->orderBy('ends_at')->get(); @endphp
                @if ($contests->isNotEmpty() || $post->contest_id)
                    {{-- Writing contests (D53): optional; entries go through this same form. --}}
                    <details class="mb-5 rounded-2xl border-2 border-peach-deep bg-peach-light p-4" @if (old('contest_id', $post->contest_id)) open @endif>
                        <summary class="cursor-pointer font-bold">প্রতিযোগিতায় পাঠাবেন? <span class="font-normal text-ink2">(ইচ্ছে হলে)</span></summary>
                        <select name="contest_id" aria-label="প্রতিযোগিতা" class="mt-3 block h-12 w-full rounded-xl border-2 border-navy bg-white px-3 text-lg">
                            <option value="">না, সাধারণ লেখা</option>
                            @foreach ($contests as $c)
                                <option value="{{ $c->id }}" @selected((int) old('contest_id', $post->contest_id) === $c->id)>{{ $c->title }}@if ($c->ends_at) (শেষ {{ \App\Support\Bn::num($c->ends_at->timezone('Asia/Kolkata')->format('d/m')) }})@endif</option>
                            @endforeach
                        </select>
                        @foreach ($contests as $c)
                            @if ($c->rules)
                                <details class="mt-2 text-sm"><summary class="cursor-pointer font-semibold">"{{ $c->title }}"-এর নিয়ম</summary><div class="mt-1 whitespace-pre-line">{{ $c->rules }}</div></details>
                            @endif
                        @endforeach
                    </details>
                @endif

                {{-- D193: a serial of one's own. "নতুন" proposes one with this piece as its first episode; later pieces join it. --}}
                @php
                    $mySerials = \App\Models\Serial::where('user_id', auth()->id())->whereIn('status', ['proposed', 'active', 'paused'])->orderByDesc('id')->get();
                    $ownSerial = $post->serial_id ? $mySerials->firstWhere('id', $post->serial_id) : null;
                    $serialNow = old('serial', $ownSerial ? ($ownSerial->status === 'proposed' && (int) $post->episode_no === 1 ? 'new' : (string) $ownSerial->id) : '');
                    $proposal = $ownSerial && $ownSerial->status === 'proposed' ? $ownSerial : null;
                @endphp
                @unless ($post->serial_id && ! $ownSerial)
                    {{-- D206 (owner: "I am not sure the user understands how to submit serials properly… think how a non computer
                         person will understand"): one plain question with big choices instead of a folded box and a drop-down;
                         choosing the ধারাবাহিক section asks it out loud; the new-serial fields are numbered steps with examples. --}}
                    @php
                        $serialErr = $errors->has('serial') || $errors->has('serial_title') || $errors->has('serial_plan') || $errors->has('serial_count');
                        $serialSectionId = $sections->firstWhere('slug', 'dharabahik')?->id;
                        $running = $mySerials->where('status', '!=', 'proposed');
                        $waiting = ! $proposal ? $mySerials->firstWhere('status', 'proposed') : null;
                        $card = 'flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 border-navy bg-white px-4 py-2 font-bold has-[:checked]:bg-navy has-[:checked]:text-white';
                    @endphp
                    <fieldset class="mb-5 rounded-2xl border-2 {{ $serialErr ? 'border-red' : 'border-navy' }} bg-sky-tint p-4" data-serial-box data-serial-section="{{ $serialSectionId }}">
                        <legend class="px-1 font-bold">এটি কি ধারাবাহিকের পর্ব?</legend>
                        <p class="text-sm text-ink2">ধারাবাহিক মানে একটাই বড় গল্প বা লেখা, যা কয়েক পর্বে ভাগ করে বেরোয়। সাধারণ কবিতা, গল্প বা প্রবন্ধ হলে প্রথমটাই থাকুক।</p>
                        <div class="mt-3 grid gap-2">
                            <label class="{{ $card }}"><input type="radio" name="serial" value="" data-serial-choice class="h-5 w-5 shrink-0 accent-red" @checked($serialNow === '')> <span>না, এটি একটাই লেখা</span></label>
                            @foreach ($running as $ms)
                                <label class="{{ $card }}"><input type="radio" name="serial" value="{{ $ms->id }}" data-serial-choice class="h-5 w-5 shrink-0 accent-red" @checked($serialNow === (string) $ms->id)>
                                    <span>হ্যাঁ, আমার ধারাবাহিক “{{ $ms->title }}”-এর পরের পর্ব (পর্ব {{ \App\Support\Bn::num((string) ((int) $post->serial_id === $ms->id && $post->episode_no ? $post->episode_no : $ms->nextEpisodeNo())) }})</span></label>
                            @endforeach
                            @if ($proposal || ! $waiting)
                                <label class="{{ $card }}"><input type="radio" name="serial" value="new" data-serial-choice class="h-5 w-5 shrink-0 accent-red" @checked($serialNow === 'new')> <span>হ্যাঁ, নতুন ধারাবাহিক শুরু করছি (এটি প্রথম পর্ব)</span></label>
                            @endif
                        </div>
                        @error('serial')<p class="mt-2 font-bold text-red" role="alert">{{ $message }}</p>@enderror
                        @if ($waiting)
                            <p class="mt-3 rounded-xl bg-white p-3 text-sm">আপনার ধারাবাহিক “{{ $waiting->title }}”-এর প্রথম পর্ব সম্পাদকের কাছে আছে। সেটি প্রকাশ হলে এখানে “পরের পর্ব” বাছাই করার জায়গা আসবে। ততদিন পরের পর্বগুলো লিখে খসড়া রেখে দিতে পারেন।</p>
                        @endif
                        @if ($running->isNotEmpty())
                            <p data-serial-next @if ($serialNow === '' || $serialNow === 'new') hidden @endif class="mt-3 rounded-xl bg-white p-3 text-sm">ঠিক আছে। নিচে “শিরোনাম”-এ শুধু <strong>এই পর্বের নাম</strong> লিখুন (ধারাবাহিকের নাম আবার লিখতে হবে না), তারপর পর্বের লেখা। পর্বের নম্বর নিজে থেকেই বসবে।</p>
                        @endif
                        <div data-serial-new @if ($serialNow !== 'new') hidden @endif class="mt-4 space-y-4 rounded-xl bg-white p-4">
                            <p class="font-bold">নতুন ধারাবাহিকের জন্য চারটি কথা জানান। তারপর নিচে প্রথম পর্বটা লিখুন।</p>
                            <div>
                                <label class="block font-bold" for="serial_title">১. পুরো ধারাবাহিকের নাম</label>
                                <input id="serial_title" name="serial_title" maxlength="150" value="{{ old('serial_title', $proposal?->title) }}" placeholder="যেমন: নদীর ওপারে" class="mt-1 block h-12 w-full rounded-xl border-2 border-navy bg-white px-3 text-lg" autocomplete="off">
                                <p class="mt-1 text-sm text-ink2">এই নাম সব পর্বের উপরে থাকবে। প্রথম পর্বের আলাদা নাম নিচের “শিরোনাম”-এ লিখবেন (যেমন: প্রথম পর্ব: ফেরা)।</p>
                                @error('serial_title')<p class="mt-1 text-sm font-bold text-red" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block font-bold" for="serial_logline">২. পাঠকদের জন্য এক-দুই লাইনে গল্প</label>
                                <textarea id="serial_logline" name="serial_logline" rows="2" maxlength="400" placeholder="যেমন: কুড়ি বছর পরে গ্রামে ফিরে এক মাস্টারমশাই খুঁজতে বেরোন হারিয়ে যাওয়া স্কুলবাড়ির গল্প।" class="mt-1 block w-full rounded-xl border-2 border-navy bg-white p-3 text-lg">{{ old('serial_logline', $proposal?->logline) }}</textarea>
                                <p class="mt-1 text-sm text-ink2">ধারাবাহিকের পাতায় আর প্রথম পাতায় নামের নিচে পাঠকেরা এটি দেখবেন। গল্পের শেষটা বলে দেবেন না।</p>
                                @error('serial_logline')<p class="mt-1 text-sm font-bold text-red" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block font-bold" for="serial_plan">৩. পুরো গল্পটা কী নিয়ে, কোন দিকে যাবে</label>
                                <textarea id="serial_plan" name="serial_plan" rows="5" maxlength="3000" placeholder="যেমন: কুড়ি বছর পরে গ্রামে ফেরা এক মাস্টারমশাইয়ের গল্প। প্রথম দিকে ছেলেবেলার বন্ধুদের খোঁজ, মাঝে হারানো স্কুলবাড়ির রহস্য, শেষে তিনি থেকে যাবেন কি না সেই সিদ্ধান্ত।" class="mt-1 block w-full rounded-xl border-2 border-navy bg-white p-3 text-lg leading-relaxed">{{ old('serial_plan', $proposal?->plan) }}</textarea>
                                <p class="mt-1 text-sm text-ink2">তিন-চার লাইনে নিজের মতো করে লিখুন: কাদের নিয়ে, কোথায়, শেষে কোথায় পৌঁছবে। এটা শুধু সম্পাদক পড়বেন, পাঠকেরা দেখবেন না।</p>
                                @error('serial_plan')<p class="mt-1 text-sm font-bold text-red" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block font-bold" for="serial_count">৪. মোটামুটি কত পর্ব হবে</label>
                                <input id="serial_count" name="serial_count" type="text" inputmode="numeric" maxlength="3" autocomplete="off" value="{{ old('serial_count', $proposal?->planned_count) }}" placeholder="যেমন: ৮" class="mt-1 block h-12 w-32 rounded-xl border-2 border-navy bg-white px-3 text-lg">
                                <p class="mt-1 text-sm text-ink2">আন্দাজে লিখুন (২ থেকে ৬০), বাংলা বা ইংরেজি অঙ্কে। পরে কমবেশি হলে ক্ষতি নেই।</p>
                                @error('serial_count')<p class="mt-1 text-sm font-bold text-red" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div class="rounded-xl bg-peach-light p-3 text-sm">
                                <p class="font-bold">এরপর কী হবে</p>
                                <ol class="mt-1 list-decimal space-y-0.5 ps-5">
                                    <li>এখন শুধু প্রথম পর্বটা পাঠান।</li>
                                    <li>সম্পাদক পড়ে সাধারণত ২–৩ সপ্তাহের মধ্যে ই-মেলে জানাবেন।</li>
                                    <li>প্রথম পর্ব প্রকাশ হলে ধারাবাহিক শুরু। পরের প্রতিটি পর্ব এই ফর্মেই লিখবেন, আর এই প্রশ্নে “আমার ধারাবাহিক …-এর পরের পর্ব” বেছে নেবেন।</li>
                                </ol>
                            </div>
                        </div>
                    </fieldset>
                @endunless

                {{-- 2. The writing: title, then the text, in one clean card --}}
                <div class="rounded-2xl border-2 border-navy bg-white shadow-[4px_4px_0_#13212C] focus-within:border-sky-deep">
                    <label class="block border-b-2 border-rule px-4 pt-3">
                        <span class="sr-only">শিরোনাম</span>
                        <input name="title" value="{{ old('title', $post->exists || filled($post->title) ? $post->title : '') }}" maxlength="200" required autocomplete="off" enterkeyhint="next"
                            placeholder="লেখার নাম (শিরোনাম)" class="block h-14 w-full border-0 bg-transparent p-0 font-display text-2xl font-extrabold placeholder:text-ink2 focus:outline-none focus:ring-0">
                    </label>
                    <p data-error="title" hidden class="px-4 pt-1 text-sm font-bold text-red" role="alert">একটি শিরোনাম দিন।</p>

                    {{-- D237: a Word file read into the box below (needs JavaScript; hidden without it) --}}
                    <div data-word-import hidden class="flex flex-wrap items-center gap-x-3 gap-y-1 border-t-2 border-rule px-4 py-3">
                        <label class="flex min-h-12 cursor-pointer items-center gap-2 rounded-full border-2 border-navy bg-white px-5 font-bold hover:bg-peach-light focus-within:ring-2 focus-within:ring-sky">
                            <svg viewBox="0 0 24 24" class="h-5 w-5 flex-none" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Zm0 0v5h5M12 18v-6m0 0-2.5 2.5M12 12l2.5 2.5"/></svg>
                            <span>ওয়ার্ড ফাইল থেকে লেখা আনুন</span>
                            <input type="file" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="sr-only" data-word-file>
                        </label>
                        <span class="text-sm text-ink2">লেখা ওয়ার্ডে (.docx) থাকলে ফাইলটা বেছে নিন, লেখা নিজে থেকে নিচে বসে যাবে। অন্য ফাইল হলে লেখাটা কপি করে বসান।</span>
                        <p data-word-status hidden class="w-full text-sm font-bold" role="status" aria-live="polite"></p>
                    </div>

                    {{-- Editor (D40). Without JavaScript the plain box below still works. --}}
                    <input type="hidden" name="body_format" value="text" data-body-format>
                    <script type="application/json" id="body-initial">@json(old('body_format') === 'html' ? (string) old('body') : $html)</script>
                    <span id="body-label" class="sr-only">লেখা</span>
                    <div data-editor-shell hidden>
                        {{-- Toolbar: familiar icons, one short everyday word under each (owner: "use common icon and word"). --}}
                        @php
                            $svg = fn ($d, $fill = false) => '<svg width="20" height="20" viewBox="0 0 24 24" '.($fill ? 'fill="currentColor"' : 'fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"').' aria-hidden="true">'.$d.'</svg>';
                            $txt = fn ($t, $cls = '') => '<span class="text-[19px] leading-none '.$cls.'" aria-hidden="true">'.$t.'</span>';
                            $main = [
                                ['bold', $txt('B', 'font-sans font-black'), 'মোটা', 'মোটা অক্ষর (Bold)'],
                                ['italic', $txt('I', 'font-serif italic'), 'হেলানো', 'হেলানো অক্ষর (Italic)'],
                                ['heading', $txt('H', 'font-sans font-black'), 'শিরোনাম', 'ছোট শিরোনাম'],
                                ['blockquote', $svg('<path d="M6 17h3l2-4V7H5v6h3zm8 0h3l2-4V7h-6v6h3z"/>', true), 'উক্তি', 'উক্তি / কোটেশন'],
                                ['bulletList', $svg('<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>'), 'তালিকা', 'তালিকা'],
                                ['photo', $svg('<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="12" cy="12" r="3.5"/><path d="M8 5l1.5-2h5L16 5"/>'), 'ছবি', 'ছবি যোগ করুন'],
                            ];
                            $more = [
                                ['underline', $txt('U', 'font-sans font-bold underline'), 'দাগ', 'নিচে দাগ (Underline)'],
                                ['strike', $txt('S', 'font-sans font-bold line-through'), 'কাটা', 'কেটে দেওয়া'],
                                ['orderedList', $svg('<path d="M10 6h10M10 12h10M10 18h10"/><path d="M4 4.5h1.5V8M4 8h3M4 11.5c.5-.7 2.5-.7 2.5.5S4 14 4 14.5h3"/>'), 'নম্বর', 'নম্বর দিয়ে তালিকা'],
                                ['superscript', $txt('x<sup class="text-[11px]">২</sup>', 'font-sans'), 'উপরে', 'উপরে ছোট লেখা (যেমন ১ম, পাদটীকা)'],
                                ['subscript', $txt('x<sub class="text-[11px]">২</sub>', 'font-sans'), 'নিচে', 'নিচে ছোট লেখা'],
                                ['horizontalRule', $svg('<path d="M3 12h18"/>'), 'রেখা', 'দাগ টেনে ভাগ'],
                                ['alignLeft', $svg('<path d="M4 6h16M4 10h10M4 14h16M4 18h10"/>'), 'বাঁয়ে', 'বাঁয়ে সাজান'],
                                ['alignCenter', $svg('<path d="M4 6h16M7 10h10M4 14h16M7 18h10"/>'), 'মাঝে', 'মাঝে সাজান'],
                                ['alignRight', $svg('<path d="M4 6h16M10 10h10M4 14h16M10 18h10"/>'), 'ডানে', 'ডানে সাজান'],
                                ['undo', $svg('<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>'), 'আগের', 'আগের অবস্থায় ফিরুন (Undo)'],
                                ['redo', $svg('<path d="m15 14 5-5-5-5"/><path d="M20 9H10a6 6 0 0 0 0 12h3"/>'), 'পরের', 'আবার করুন (Redo)'],
                                ['clear', $svg('<path d="M4 7V5h12v2M10 5l-3 14M14 19H6"/><path d="m16 14 5 5m0-5-5 5"/>'), 'সাজ মুছুন', 'বাছাই করা অংশের সব সাজ মুছুন'],
                            ];
                            $tile = 'ed-tile flex h-14 min-w-11 flex-col items-center justify-center gap-0.5 rounded-xl px-1 hover:bg-peach-light';
                        @endphp
                        <div role="toolbar" aria-label="লেখার সাজ" data-toolbar class="ed-toolbar sticky top-0 z-10 border-b-2 border-rule bg-paper/95 backdrop-blur">
                            <div class="flex items-center justify-between gap-0 overflow-x-auto whitespace-nowrap p-1 [&>*]:flex-none">
                                @foreach ($main as [$cmd, $icon, $word, $title])
                                    <button type="button" @if ($cmd === 'photo') data-pick-photo @else data-cmd="{{ $cmd }}" @endif title="{{ $title }}" aria-label="{{ $title }}" class="{{ $tile }}">{!! $icon !!}<span class="text-[11px] font-bold leading-none">{{ $word }}</span></button>
                                @endforeach
                                <button type="button" data-more-toggle aria-expanded="false" aria-controls="ed-more" title="আরও সাজ" class="{{ $tile }}">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
                                    <span class="text-[11px] font-bold leading-none" data-more-label>আরও</span>
                                </button>
                            </div>
                            <div id="ed-more" data-more hidden class="grid grid-cols-4 gap-0.5 border-t border-rule p-1 sm:grid-cols-6 md:grid-cols-12">
                                @foreach ($more as [$cmd, $icon, $word, $title])
                                    <button type="button" data-cmd="{{ $cmd }}" title="{{ $title }}" aria-label="{{ $title }}" class="{{ $tile }}">{!! $icon !!}<span class="text-[11px] font-bold leading-none">{{ $word }}</span></button>
                                @endforeach
                            </div>
                        </div>
                        <div class="ed-wrap font-serif text-lg leading-relaxed">
                            <div data-editor-placeholder class="ed-placeholder" aria-hidden="true">এখানে লিখুন… অথবা Word, Google Docs, WhatsApp বা ফেসবুক থেকে পেস্ট করুন।</div>
                            <div data-editor lang="bn"></div>
                        </div>
                    </div>
                    <textarea name="body" rows="14" required lang="bn" aria-labelledby="body-label"
                        class="block w-full rounded-b-2xl border-0 bg-transparent p-4 font-serif text-lg leading-relaxed focus:outline-none focus:ring-0"
                        placeholder="এখানে লিখুন… অথবা Word, Google Docs, WhatsApp বা ফেসবুক থেকে পেস্ট করুন।&#10;কবিতায় প্রতিটি লাইন আলাদা লাইনে; স্তবকের মাঝে একটি ফাঁকা লাইন।">{{ old('body_format') === 'html' ? '' : old('body', $text) }}</textarea>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t-2 border-rule px-4 py-2 text-sm text-ink2">
                        <span data-editor-hint hidden></span>
                        <span id="word-count" class="ml-auto"></span>
                    </div>
                    <p class="border-t-2 border-rule px-4 py-3 text-sm font-semibold text-sky-night">জমা দিলে {{ \App\Support\Review::REPLY_TEXT }} ই-মেলে জানাই।@if ($replyLine = \App\Support\WriterJourney::replyLine()) <span data-reply-time>{{ $replyLine }}।</span>@endif লেখা নিজে থেকেই সেভ হতে থাকে; পরে এসে শেষ করতে পারেন।</p>
                </div>
                <p data-error="body" hidden class="mt-2 text-sm font-bold text-red" role="alert">লেখাটি এখনও ফাঁকা।</p>
                {{-- D455: the tools a writer needs at this very point; each opens in a new tab so the form is not left --}}
                <p data-writing-tools class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink2"><span>লেখা তৈরিতে কাজে লাগবে:</span>
                    <a href="{{ \App\Support\Tools::url('bijoy-converter') }}" target="_blank" rel="noopener" class="font-bold underline underline-offset-4">বিজয়ের লেখা ইউনিকোডে</a>
                    <a href="{{ \App\Support\Tools::url('bangla-typing') }}" target="_blank" rel="noopener" class="font-bold underline underline-offset-4">ইংরেজি অক্ষরে বাংলা টাইপ</a>
                    <a href="{{ \App\Support\Tools::url('bangla-text-fixer') }}" target="_blank" rel="noopener" class="font-bold underline underline-offset-4">PDF থেকে কপি করা ভাঙা লেখা ঠিক করা</a></p>

                {{-- 3. A picture, Instagram-style: one big tap area, the photo shows at once --}}
                <div class="mt-6">
                    <span class="mb-2 block font-bold">ছবি <span class="font-normal text-ink2">(ইচ্ছে হলে)</span></span>
                    <label class="relative flex min-h-[9rem] cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-navy bg-paper text-center hover:bg-peach-light focus-within:ring-2 focus-within:ring-sky-deep" data-cover-drop>
                        <img data-cover-preview alt="" @if ($post->featured_image_path) src="{{ asset($post->featured_image_path) }}" @endif class="{{ $post->featured_image_path ? '' : 'hidden' }} absolute inset-0 h-full w-full object-cover" data-current-cover>
                        <span data-cover-empty class="{{ $post->featured_image_path ? 'hidden' : 'flex' }} flex-col items-center gap-1 p-4">
                            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="12" cy="12" r="3.5"/><path d="M8 5l1.5-2h5L16 5"/></svg>
                            <span class="font-bold">ছবি যোগ করুন</span>
                            <span class="text-sm text-ink2">ফোনের গ্যালারি বা ক্যামেরা থেকে</span>
                        </span>
                        <span data-cover-change class="{{ $post->featured_image_path ? '' : 'hidden' }} absolute bottom-2 right-2 rounded-full bg-navy px-3 py-1.5 text-sm font-bold text-white">ছবি বদলান</span>
                        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-cover class="absolute inset-0 h-full w-full cursor-pointer opacity-0" aria-label="ছবি যোগ করুন">
                    </label>
                    @if ($post->featured_image_path)
                        <label class="mt-2 flex min-h-11 items-center gap-3 text-sm"><input type="checkbox" name="remove_cover" value="1"> ছবিটি সরিয়ে দিন</label>
                    @endif
                    <p class="mt-2 text-xs text-ink2">নিজের তোলা বা আঁকা ছবি, বা যে ছবি ব্যবহারের অনুমতি আছে। JPG, PNG বা WebP, ৮ MB পর্যন্ত; আড়াআড়ি হলে ভালো। ছবির ভেতরের অবস্থান ও ক্যামেরার তথ্য মুছে রাখা হয়।</p>
                </div>

                {{-- 4. The promise --}}
                <label class="mt-6 flex items-start gap-3 rounded-2xl bg-peach-light p-4">
                    <input type="checkbox" name="original" value="1" class="mt-0.5" @checked(old('original'))>
                    <span>লেখাটি <strong>আমার নিজের</strong>। আগে অন্য কোথাও প্রকাশিত হয়ে থাকলে লেখার নিচে জানিয়েছি। <a href="{{ \App\Support\Url::to('/terms-conditions') }}" class="underline" target="_blank">শর্তাবলি</a> মেনে নিচ্ছি।</span>
                </label>
                <p data-error="original" hidden class="mt-2 text-sm font-bold text-red" role="alert">জমা দেওয়ার আগে এই ঘরে টিক দিন।</p>

                @if ($post->status === 'changes')
                    {{-- D171 (owner): when sending it back, the writer can say what they changed or why they kept it --}}
                    <label class="mt-6 block rounded-2xl border-2 border-navy bg-white p-4">
                        <span class="block text-lg font-bold">সম্পাদককে কিছু বলবেন? <span class="font-normal text-ink2">(ইচ্ছে হলে)</span></span>
                        <span class="block text-sm text-ink2">কী বদলালেন, বা কোনটা কেন যেমন ছিল তেমন রাখলেন। লেখার সঙ্গে সম্পাদকের কাছে যাবে।</span>
                        <textarea name="writer_note" rows="3" maxlength="2000" class="mt-2 block w-full rounded-xl border-2 border-navy bg-paper p-3 text-lg" placeholder="যেমন: শেষ স্তবকটা নতুন করে লিখেছি; নামটা যেমন ছিল রেখেছি।">{{ old('writer_note') }}</textarea>
                    </label>
                @endif



                {{-- 5. Actions: fixed at the bottom on phones (like a social app), at the end on wider screens --}}
                <div data-action-bar class="fixed inset-x-0 bottom-0 z-40 border-t-2 border-navy bg-paper/95 px-4 pb-[calc(.75rem+env(safe-area-inset-bottom))] pt-3 backdrop-blur sm:static sm:mt-8 sm:border-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-none">
                    <div class="mx-auto flex max-w-[820px] items-center gap-2">
                        <button type="submit" name="action" value="draft" formnovalidate class="flex h-12 flex-none items-center rounded-full px-3 text-sm font-bold text-ink2 underline sm:px-4 sm:text-base" data-draft-btn>খসড়া রাখুন</button>
                        <span data-bar-status hidden class="min-w-0 flex-1 truncate text-xs font-semibold text-sky-night sm:hidden"></span>
                        <button type="button" id="preview-btn" class="h-12 flex-none rounded-full border-2 border-navy bg-white px-4 font-bold sm:px-6">কেমন দেখাবে</button>
                        <button type="submit" name="action" value="submit" class="h-12 flex-1 rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">{{ $post->status === 'changes' ? 'আবার পাঠান' : 'জমা দিন' }}</button>
                    </div>
                </div>
            </form>
            @if ($post->exists && $post->status === 'draft')
                <details class="mt-8 pb-24 sm:pb-0">
                    <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-bold text-ink2 underline">এই খসড়াটি আর চাই না</summary>
                    <form method="POST" action="{{ \App\Support\Url::to('/submit/'.$post->id.'/delete') }}" class="mt-2 rounded-xl border-2 border-red bg-peach-light p-4">@csrf
                        <p class="font-semibold">খসড়াটি আপনার তালিকা থেকে সরে যাবে। সম্পাদকের কাছে কিছু যাবে না।</p>
                        <button class="mt-2 h-11 rounded-full border-2 border-red px-5 font-bold text-red-dark">হ্যাঁ, খসড়াটি মুছে ফেলুন</button>
                    </form>
                </details>
            @endif

            <dialog id="preview" class="m-auto max-h-[90vh] w-[min(760px,94vw)] overflow-auto rounded-2xl bg-paper p-6 text-navy backdrop:bg-navy/60">
                <div class="flex items-start justify-between gap-4">
                    <h2 data-title class="font-display text-3xl font-extrabold"></h2>
                    <button type="button" data-close class="h-11 rounded-full border-2 border-navy px-4 font-bold">বন্ধ</button>
                </div>
                <img data-preview-cover alt="" hidden class="mt-5 w-full rounded-2xl">
                <p class="mt-3 font-semibold text-ink2">{{ auth()->user()->name }}</p>
                <div data-body></div>
            </dialog>
        @endif
    </section>
</x-layouts.app>
