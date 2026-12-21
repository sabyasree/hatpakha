{{-- D453: the writing box of the open room: a new talk, or a reply. Three visitors: signed in and able to write, signed in
     with an address not yet confirmed, and a guest. Needs $action, $label, $button, $id, $left, $canWrite, $me, $next. --}}
@php use App\Support\Url; use App\Support\WritersRoom; @endphp
@if ($me && $canWrite && $left > 0)
    <form method="POST" action="{{ $action }}">@csrf
        <label for="{{ $id }}" class="block font-display text-2xl font-extrabold">{{ $label }}</label>
        <textarea id="{{ $id }}" name="body" rows="3" maxlength="{{ WritersRoom::MAX }}" required class="mt-2 block w-full rounded-2xl border-2 border-navy bg-paper p-3 text-lg leading-relaxed text-navy" placeholder="এখানে লিখুন…">{{ old('body') }}</textarea>
        @unless ($me->adda_agreed_at)
            <label class="mt-3 flex cursor-pointer items-start gap-3 rounded-2xl border-2 border-navy bg-peach-light p-3 text-lg">
                <input type="checkbox" name="agree" value="1" required class="mt-1 h-6 w-6 flex-none accent-red">
                <span>আমার বয়স ১৮ বা তার বেশি, আর আমি <a href="{{ Url::to('/adda/niyom') }}" class="font-bold underline">আড্ডার নিয়ম</a> মেনে লিখব। (একবারই জিজ্ঞেস করব।)</span>
            </label>
        @endunless
        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
            <button class="flex min-h-14 w-full items-center justify-center rounded-full bg-red px-8 text-xl font-bold text-white sm:w-auto">{{ $button }}</button>
            <p class="text-[17px] text-ink2">শুধু লেখা, ৬০০ অক্ষর পর্যন্ত। দেখে নিয়ে প্রকাশ হয়; জবাব এলে ই-মেলে জানাব।</p>
        </div>
    </form>
@elseif ($me && $canWrite)
    <p class="text-lg font-bold">আজকের মতো অনেক লিখেছেন। কাল আবার লিখুন।</p>
@elseif ($me && $me->adda_blocked_at)
    <p class="text-lg font-bold">সম্পাদক আপাতত আপনার জন্য লেখা বন্ধ রেখেছেন। পড়তে পারবেন।</p>
@elseif ($me)
    <p class="text-lg font-bold">লেখার আগে আপনার ই-মেল ঠিকানাটি নিশ্চিত করুন।</p>
    <a href="{{ Url::to('/account') }}" class="mt-3 flex min-h-12 w-full items-center justify-center rounded-full bg-navy px-6 text-lg font-bold text-white sm:w-fit">আমার অ্যাকাউন্টে যান</a>
@else
    <p class="font-display text-2xl font-extrabold">{{ $label }}</p>
    <p class="mt-1 text-lg">পড়তে সাইন ইন লাগে না। নিজের কথা বলতে একবার সাইন ইন করুন: এক মিনিটের কাজ, টাকা লাগে না।</p>
    <a href="{{ Url::to('/login') }}?next={{ rawurlencode($next) }}" rel="nofollow" class="mt-3 flex min-h-14 w-full items-center justify-center rounded-full bg-red px-8 text-xl font-bold text-white sm:w-fit">সাইন ইন করে লিখুন</a>
@endif
