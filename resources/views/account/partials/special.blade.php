{{-- Part D, on the writer's home ("আমার লেখা") and "আমার পাঠক": what readers sent with one tap (how many, which kind,
     never who), readers who joined after coming by the writer's links, a piece that passed a reading mark (only while
     the owner's switch is on), and the way to "আমার বছর". Needs $user and $specialPosts (the writer's published piece ids). --}}
@php
    use App\Support\Bn;
    $spN = fn ($v) => Bn::num(number_format((int) $v));
    $spThanks = \App\Support\Thanks::forWriter($specialPosts);
    $spJoined = \App\Support\Invites::joined($user);
    $spMarks = rescue(fn () => \App\Support\ComeBack::readNotices($specialPosts), [], false);
@endphp
<section class="mt-8" aria-labelledby="special-h" data-writer-special>
    <h3 id="special-h" class="text-lg font-extrabold">{{ __('পাঠকের কাছ থেকে') }}</h3>
    @foreach ($spMarks as $m)
        <p class="mt-2 rounded-2xl bg-navy p-4 text-white" data-read-mark><b class="text-white">“{{ $m['post']->title }}”</b> {{ __(':n বার পড়া হয়েছে। অভিনন্দন।', ['n' => $spN($m['mark'])]) }}</p>
    @endforeach
    <div class="mt-2 rounded-2xl border-2 border-navy bg-white p-4" data-thanks-got>
        @if ($spThanks['total'])
            <p class="font-bold"><span class="font-display text-2xl tabular-nums">{{ $spN($spThanks['total']) }}</span> {{ __('জন পাঠক এক টোকায় আপনাকে জানিয়েছেন') }}@if ($spThanks['month'] && $spThanks['month'] < $spThanks['total']) <span class="font-medium text-ink2">({{ __('গত ৩০ দিনে :n জন', ['n' => $spN($spThanks['month'])]) }})</span>@endif</p>
            <ul class="mt-2 flex flex-wrap gap-2">
                @foreach ($spThanks['kinds'] as $k => $n)
                    <li class="rounded-full bg-peach-light px-3 py-1.5 font-semibold text-navy">{{ __(\App\Support\Thanks::KINDS[$k][1], ['n' => $spN($n)]) }}</li>
                @endforeach
            </ul>
        @else
            <p class="text-ink2">{{ __('আপনার লেখার নিচে পাঠক এক টোকায় “ধন্যবাদ” বা “আরও লিখুন” জানাতে পারেন। কেউ জানালে এখানে দেখবেন।') }}</p>
        @endif
    </div>
    <p class="mt-3 rounded-2xl border-2 border-navy bg-white p-4" data-invite-credit>
        @if ($spJoined)
            <b class="font-display text-2xl tabular-nums">{{ $spN($spJoined) }}</b> {{ __('জন আপনার শেয়ার করা লিংক ধরে এসে হাতপাখার সদস্য হয়েছেন।') }}
        @else
            <span class="text-ink2">{{ __('আপনার শেয়ার করা লিংক ধরে এসে কেউ হাতপাখার সদস্য হলে, কতজন হলেন তা এখানে দেখবেন। কে, তা নয়।') }}</span>
        @endif
    </p>
    <p class="mt-3"><a href="{{ \App\Support\Url::to('/account/bochhor') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">{{ __('আমার বছর: এ বছর হাতপাখায় আপনি') }} →</a></p>
</section>
