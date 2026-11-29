{{-- D337: add or change one of the writer's printed books ($book null = a new one). Plain text. Owner, 2026-11-28
     ("very simple"): the name, publisher, year and one shop link show; the rest is folded under "আরও তথ্য". --}}
@php
    $u = $book ? \App\Support\Url::to('/account/books/'.$book->id) : \App\Support\Url::to('/account/books');
    $links = array_pad(array_values((array) ($book?->links ?? [])), 3, ['label' => '', 'url' => '']);
    $more = $book && ($book->kind || $book->place || $book->isbn || $book->cover_path || filled($links[1]['url'] ?? null));
    $linkRow = function ($i, $l) {
        return '<div class="mb-3 grid gap-2">'
            .'<input name="links['.$i.'][label]" value="'.e($l['label'] ?? '').'" maxlength="40" placeholder="'.e(__('দোকানের নাম')).'" aria-label="'.e(__('দোকান বা প্রকাশকের নাম')).'" class="min-h-12 w-full min-w-0 rounded-xl border-2 border-navy bg-white px-3 text-lg">'
            .'<input name="links['.$i.'][url]" type="url" value="'.e($l['url'] ?? '').'" maxlength="200" placeholder="'.e(__('যেমন: https://www.rokomari.com/…')).'" aria-label="'.e(__('দোকানের লিংক')).'" lang="en" class="min-h-12 w-full min-w-0 rounded-xl border-2 border-navy bg-white px-3 text-lg">'
            .'</div>';
    };
@endphp
<form method="POST" action="{{ $u }}" enctype="multipart/form-data">
    @csrf
    <x-field name="title" :label="__('বইয়ের নাম')" :value="$book?->title" maxlength="150" required />
    <div class="grid grid-cols-[3fr_2fr] gap-3">
        <x-field name="publisher" :label="__('প্রকাশক')" :value="$book?->publisher" maxlength="120" />
        <x-field name="year" type="number" :label="__('সাল')" :value="$book?->year" min="1900" max="{{ now()->year + 1 }}" />
    </div>
    <p class="text-lg font-bold">{{ __('কোথায় কেনা যায়') }} <span class="font-normal text-ink2">{{ __('(না দিলেও চলবে)') }}</span></p>
    <p class="mb-2 text-base text-ink2">{{ __('দোকানের পাতাটা ফোনে খুলে ওপরের ঠিকানা কপি করে এখানে বসান।') }}</p>
    {!! $linkRow(0, $links[0]) !!}
    <details class="mt-3" @if ($more || $errors->hasAny(['isbn', 'cover'])) open @endif>
        <summary class="inline-flex min-h-11 cursor-pointer items-center text-base font-bold text-sky-night underline underline-offset-4">{{ __('আরও তথ্য (ইচ্ছে হলে)') }}</summary>
        <div class="mt-2">
            <x-field name="kind" :label="__('কী ধরনের (যেমন কবিতা, গল্প)')" :value="$book?->kind" maxlength="40" />
            <x-field name="place" :label="__('শহর')" :value="$book?->place" maxlength="60" />
            <x-field name="isbn" :label="__('ISBN')" :value="$book?->isbn" maxlength="17" lang="en" />
            <p class="mb-1 font-bold">{{ __('আরও দোকানের লিংক') }}</p>
            {!! $linkRow(1, $links[1]) !!}
            {!! $linkRow(2, $links[2]) !!}
            <label class="mt-2 block"><span class="font-bold">{{ __('মলাটের ছবি') }}</span>
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full"></label>
        </div>
    </details>
    <button class="mt-4 h-14 w-full rounded-full bg-red text-lg font-bold text-white">{{ $book ? __('বদল সেভ করুন') : __('বইটি রাখুন') }}</button>
    @if ($book?->status === 'approved')<p class="mt-2 text-base text-ink2">{{ __('বদলালে সম্পাদক আবার একবার দেখে নেবেন।') }}</p>@endif
</form>
