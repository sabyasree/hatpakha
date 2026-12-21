{{-- D453: one talk in the open room: what was said, the replies in the order they came, a box to reply. Open to
     everyone; offered to Google only once it has a few replies. Every shown post has been screened. --}}
@php
    use App\Support\Bn;
    use App\Support\OpenAdda;
    use App\Support\Url;
    $desk = ! $thread->user_id;
    $tool = 'inline-flex min-h-11 cursor-pointer list-none items-center text-[17px] font-bold underline [&::-webkit-details-marker]:hidden';
    $who = $desk ? OpenAdda::DESK : ($people[$thread->user_id]['name'] ?? 'পাঠক');
    $path = '/adda/'.$thread->id.'/';
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[760px] px-4 pb-16 pt-5 sm:px-5">
        <nav aria-label="অবস্থান"><a href="{{ Url::to('/adda') }}#khola" class="inline-flex min-h-12 items-center text-lg font-bold text-sky-night hover:text-red">← হাতপাখা আড্ডা</a></nav>

        @include('adda._flash')

        <article class="mt-3 rounded-[20px] border-[1.5px] border-navy p-4 sm:p-6 {{ $desk ? 'bg-navy text-white' : 'bg-peach-light' }}" data-adda-post="{{ $thread->id }}">
            @include('adda._face', ['p' => $thread])
            @include('adda._waiting', ['p' => $thread])
            <h1 class="sr-only">হাতপাখা আড্ডা: {{ $who }}-এর কথা</h1>
            <p class="mt-3 whitespace-pre-line break-words font-serif text-xl leading-[1.75] sm:text-2xl sm:leading-[1.7]">{{ $thread->body }}</p>
            @include('adda._about', ['p' => $thread, 'dark' => $desk])
            @if ($thread->status === 'shown')
                <div class="mt-3 flex flex-wrap items-center justify-between gap-x-3">
                    @include('adda._like', ['action' => Url::to('/adda/'.$thread->id.'/bhalo'), 'count' => (int) $thread->likes, 'on' => in_array($thread->id, $liked, true), 'own' => $me && $thread->user_id === $me->id, 'next' => $path, 'dark' => $desk])
                    @if ($me && ! $desk)<div class="{{ $desk ? 'text-white' : '' }}">@include('adda._tools', ['p' => $thread])</div>@endif
                </div>
            @endif
        </article>

        <h2 class="mt-8 font-display text-2xl font-extrabold">{{ $shownCount ? Bn::num((string) $shownCount).'টি জবাব' : 'এখনও কেউ জবাব দেননি' }}</h2>
        @if ($replies->isNotEmpty())
            <ol class="mt-1 border-s-4 border-peach ps-3 sm:ps-4">
                @foreach ($replies as $r)
                    <li id="kotha-{{ $r->id }}" class="mt-3 scroll-mt-24 rounded-2xl border-[1.5px] border-navy bg-white p-4 target:bg-sky-tint" data-adda-reply="{{ $r->id }}">
                        @include('adda._face', ['p' => $r])
                        @include('adda._waiting', ['p' => $r])
                        <p class="mt-2 whitespace-pre-line break-words font-serif text-xl leading-[1.7]">{{ $r->body }}</p>
                        @if ($r->status === 'shown')
                            <div class="mt-1 flex flex-wrap items-center justify-between gap-x-3">
                                @include('adda._like', ['action' => Url::to('/adda/'.$r->id.'/bhalo'), 'count' => (int) $r->likes, 'on' => in_array($r->id, $liked, true), 'own' => $me && $r->user_id === $me->id, 'next' => $path])
                                @if ($me && $r->user_id)@include('adda._tools', ['p' => $r])@endif
                            </div>
                        @endif
                    </li>
                    @if ($loop->iteration === 6 && $shownCount >= 10)
                        <li class="list-none"><x-ad-slot spot="list" :height="280" /></li>
                    @endif
                @endforeach
            </ol>
        @endif

        <div id="uttor" class="mt-6 scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4 sm:p-5">
            @if ($thread->status !== 'shown')
                <p class="text-lg text-ink2">কথাটা সবাই দেখতে পেলে তখন জবাব আসবে।</p>
            @else
                @include('adda._write', ['action' => Url::to('/adda/'.$thread->id.'/uttor'), 'label' => 'আপনার জবাব', 'button' => 'জবাব দিন', 'id' => 'adda-reply', 'next' => $path.'#uttor'])
            @endif
        </div>

        <x-ad-slot spot="list" :height="280" />

        <p class="mt-6 text-[17px]">প্রতিটি কথা প্রকাশের আগে দেখে নেওয়া হয়। <a href="{{ Url::to('/adda/niyom') }}" class="font-bold underline">আড্ডার নিয়ম</a> · <a href="{{ Url::to('/adda/niyom') }}#apotti" class="font-bold underline">আপত্তি জানান</a></p>
        <a href="{{ Url::to('/adda') }}#khola" class="mt-4 flex min-h-12 w-fit items-center rounded-full border-2 border-navy bg-white px-5 text-lg font-bold hover:bg-peach-light">← আড্ডায় ফিরে যান</a>
    </section>
</x-layouts.app>
