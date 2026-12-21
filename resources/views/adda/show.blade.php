{{-- D420: one talk in লেখকের আড্ডা: what was said, the replies in the order they came, and a box to reply. A writer
     can take back their own words; anyone can tell the editor about a post. Both are folded away and ask once more. --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    use App\Support\WritersRoom;
    $shown = $replies->where('status', 'shown')->count();
    $tool = 'inline-flex min-h-11 cursor-pointer list-none items-center text-base font-bold text-navy underline [&::-webkit-details-marker]:hidden';
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[760px] px-5 pb-16 pt-5">
        <nav aria-label="অবস্থান"><a href="{{ Url::to('/adda/lekhok') }}#kotha" class="inline-flex min-h-12 items-center text-lg font-bold text-sky-night hover:text-red">← লেখকের আড্ডা</a></nav>

        @include('adda._flash')

        <article class="mt-3 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6" data-adda-post="{{ $thread->id }}">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">@include('adda._who', ['who' => $people[$thread->user_id], 'at' => $thread->created_at])</div>
                <span class="flex-none rounded-full bg-peach-light px-3 py-1 text-sm font-bold">{{ WritersRoom::TOPICS[$thread->topic] ?? WritersRoom::TOPICS['alap'] }}</span>
            </div>
            @include('adda._waiting', ['p' => $thread])
            <h1 class="sr-only">লেখকের আড্ডা: {{ $people[$thread->user_id]['name'] }}-এর কথা</h1>
            <p class="mt-4 whitespace-pre-line break-words font-serif text-xl leading-relaxed sm:text-2xl sm:leading-relaxed">{{ $thread->body }}</p>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                @if ($thread->status === 'shown' && $left > 0)<a href="#uttor" class="flex min-h-12 items-center gap-2 rounded-full bg-navy px-6 text-lg font-bold text-white hover:bg-sky-night"><span>উত্তর লিখুন</span><span aria-hidden="true">↓</span></a>@else<span></span>@endif
                @include('adda._tools', ['p' => $thread])
            </div>
        </article>

        <h2 class="mt-8 font-display text-2xl font-extrabold">{{ $shown ? Bn::num((string) $shown).'টি উত্তর' : 'এখনও কেউ উত্তর দেননি' }}</h2>
        @if ($replies->isNotEmpty())
            <ol class="mt-3 space-y-3 border-s-4 border-peach ps-3 sm:ps-4">
                @foreach ($replies as $r)
                    <li id="kotha-{{ $r->id }}" class="scroll-mt-24 rounded-2xl border-2 border-navy bg-white p-4 target:bg-sky-tint" data-adda-reply="{{ $r->id }}">
                        @include('adda._who', ['who' => $people[$r->user_id], 'at' => $r->created_at, 'small' => true])
                        @include('adda._waiting', ['p' => $r])
                        <p class="mt-2 whitespace-pre-line break-words font-serif text-xl leading-relaxed">{{ $r->body }}</p>
                        <div class="mt-2">@include('adda._tools', ['p' => $r])</div>
                    </li>
                @endforeach
            </ol>
        @endif

        <div id="uttor" class="mt-6 scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4 sm:p-5">
            @if ($thread->status !== 'shown')
                <p class="text-lg text-ink2">কথাটা সবাই দেখতে পেলে তখন উত্তর আসবে।</p>
            @elseif ($left > 0)
                <form method="POST" action="{{ Url::to('/adda/'.$thread->id.'/uttor') }}">@csrf
                    <label for="adda-reply" class="block font-display text-2xl font-extrabold">আপনার উত্তর</label>
                    <textarea id="adda-reply" name="body" rows="3" maxlength="{{ WritersRoom::MAX }}" required class="mt-2 block w-full rounded-2xl border-2 border-navy bg-paper p-3 text-lg leading-relaxed" placeholder="এখানে লিখুন…">{{ old('body') }}</textarea>
                    <button class="mt-3 flex min-h-14 w-full items-center justify-center rounded-full bg-red px-8 text-xl font-bold text-white sm:w-auto">উত্তর দিন</button>
                </form>
            @else
                <p class="text-lg font-bold">আজ অনেক উত্তর দিয়েছেন। কাল আবার লিখুন।</p>
            @endif
        </div>

        <a href="{{ Url::to('/adda/lekhok') }}#kotha" class="mt-6 flex min-h-12 w-fit items-center rounded-full border-2 border-navy px-5 text-lg font-bold hover:bg-peach-light">← আড্ডায় ফিরে যান</a>
    </section>
</x-layouts.app>
