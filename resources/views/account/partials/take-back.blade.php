{{-- D205 (owner + UX): before publication the writer changes a sent piece themselves: take it back, change, send again.
     D478 (owner, 2026-12-24: a writer took a selected piece back for one comma and lost its day): for a selected piece the
     day is named, the smaller way (write to the editor, keep the day) comes first, and taking back needs a tick.
     The tick is checked on the server too (SubmissionController::withdraw). --}}
@php $day = $p->status === 'scheduled' && $p->published_at ? \App\Support\Bn::date($p->published_at) : null; @endphp
<div class="{{ $class ?? '' }}">
    @if ($p->status === 'scheduled')
        <div class="rounded-xl border-2 border-red bg-white p-4" data-take-back-warning>
            <p class="font-display text-lg font-extrabold text-red-dark">{{ $day ? __('লেখাটি বাছাই হয়ে আছে। প্রকাশের দিন: :date', ['date' => $day]) : __('লেখাটি প্রকাশের জন্য বাছাই হয়ে আছে।') }}</p>
            <p class="mt-2 font-semibold">{{ $day ? __('ফিরিয়ে আনলে :date তারিখের প্রকাশ বাতিল হবে।', ['date' => $day]) : __('ফিরিয়ে আনলে প্রকাশের তারিখ বাতিল হবে।') }} {{ __('আবার পাঠানোর পরে লেখাটি সম্পাদকের জন্য অপেক্ষা করবে; সম্পাদক বদলটুকু দেখে নতুন করে প্রকাশের দিন জানাবেন। সেই দিন আগের দিনের পরে হতে পারে।') }}</p>
            <p class="mt-3 font-bold">{{ __('একটি-দুটি ছোট সংশোধন (একটি বানান, একটি যতিচিহ্ন)?') }}</p>
            <p class="text-sm text-ink2">{{ __('তাহলে ফিরিয়ে আনার দরকার নেই। নিচে "বদল চাই" খুলে কোথায় কী হবে লিখে সম্পাদককে পাঠান। সম্পাদক ঠিক করে দেবেন, প্রকাশের দিন যেমন আছে তেমনই থাকবে।') }}</p>
            @include('account.partials.change-request', ['p' => $p, 'class' => 'mt-2 rounded-xl border-2 border-navy'])
        </div>
        <p class="mt-4 font-bold">{{ __('তবু অনেকটা বদলাতে, যোগ করতে বা লেখাটি তুলে নিতে চান?') }}</p>
    @else
        <p class="font-bold">{{ __('কিছু বদলাতে, যোগ করতে বা লেখাটি তুলে নিতে চান?') }}</p>
    @endif
    <ol class="mt-1 list-decimal ps-5 text-sm text-ink2">
        <li>{{ __('"ফিরিয়ে এনে বদলান" টিপুন। লেখাটি সম্পাদকের কাছ থেকে আপনার কাছে খসড়া হয়ে ফিরবে।') }}</li>
        <li>{{ __('যা বদলানোর বদলান, তারপর "জমা দিন" টিপুন। না পাঠাতে চাইলে খসড়াটি রেখে দিন বা মুছে ফেলুন।') }}</li>
    </ol>
    <form method="POST" action="{{ \App\Support\Url::to('/submit/'.$p->id.'/withdraw') }}" class="mt-3">@csrf
        @if ($p->status === 'scheduled')
            <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border-2 border-navy bg-white p-3 font-semibold">
                <input type="checkbox" name="sure" value="1" required class="mt-0.5 h-6 w-6 flex-none accent-red">
                <span>{{ $day ? __('বুঝেছি: :date তারিখের প্রকাশ বাতিল হবে, আর লেখাটি আবার সম্পাদকের সিদ্ধান্তের জন্য অপেক্ষা করবে।', ['date' => $day]) : __('বুঝেছি: প্রকাশের তারিখ বাতিল হবে, আর লেখাটি আবার সম্পাদকের সিদ্ধান্তের জন্য অপেক্ষা করবে।') }}</span>
            </label>
            @error('sure')<p class="mt-2 font-semibold text-red">{{ $message }}</p>@enderror
        @endif
        <button class="{{ $p->status === 'scheduled' ? 'mt-3 ' : '' }}flex h-12 items-center rounded-full bg-red px-6 font-bold text-white">{{ __('ফিরিয়ে এনে বদলান') }}</button>
    </form>
    <p class="mt-2 text-xs text-ink2">{{ __('একই লেখা নতুন করে আবার পাঠাবেন না; তাতে দুটো লেখা জমা পড়ে।') }}</p>
</div>
