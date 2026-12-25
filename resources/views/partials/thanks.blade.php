{{-- Part D: one tap of thanks to the writer, right under the response card (App\Support\Thanks). Four fixed choices and
     no free text, so nothing needs screening; nobody but the writer sees it, and the writer sees only how many. Shown
     only where a writer with an account will see it; never to the writer, never on a children's piece. Without
     JavaScript the form posts and the page comes back here. A guest's choice is remembered on the phone. $post. --}}
@php
    $thMe = auth()->user();
    $thOpen = \App\Support\Thanks::open($post) && ! \App\Support\Thanks::isWriter($thMe, $post);
    $thMine = $thOpen ? \App\Support\Thanks::mine($thMe, $post) : null;
@endphp
@if ($thOpen)
    <section id="thanks" data-thanks data-md-skip @guest data-guest="{{ $post->id }}" @endguest class="mb-8 scroll-mt-24 rounded-2xl border-2 border-navy bg-peach-light px-4 py-3 print:hidden" aria-labelledby="thanks-h">
        <h2 id="thanks-h" class="font-bold text-navy">{{ __('লেখককে এক টোকায় জানান') }}</h2>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach (\App\Support\Thanks::KINDS as $key => [$label])
                <form method="POST" action="{{ route('thanks', $post) }}">@csrf<input type="hidden" name="kind" value="{{ $key }}">
                    <button data-thanks-kind="{{ $key }}" aria-pressed="{{ $thMine === $key ? 'true' : 'false' }}"
                        class="flex min-h-12 items-center gap-1.5 rounded-full border-2 px-4 font-bold {{ $thMine === $key ? 'border-red bg-red text-white' : 'border-navy bg-white text-navy' }}"><span class="hp-tick" aria-hidden="true">✓</span><span>{{ __($label) }}</span></button>
                </form>
            @endforeach
        </div>
        <p data-thanks-msg class="mt-2 text-navy" role="status" @if (! session('thanked') && ! $thMine) hidden @endif>{{ __('পৌঁছে গেছে। লেখক জানতে পারবেন; কে পাঠালেন, তা নয়।') }}</p>
    </section>
@endif
