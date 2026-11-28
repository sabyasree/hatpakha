{{-- D337: add or change one of the writer's printed books ($book null = a new one). Plain text; up to four links. --}}
@php
    $u = $book ? \App\Support\Url::to('/account/books/'.$book->id) : \App\Support\Url::to('/account/books');
    $links = array_pad(array_values((array) ($book?->links ?? [])), 3, ['label' => '', 'url' => '']);
@endphp
<form method="POST" action="{{ $u }}" enctype="multipart/form-data">
    @csrf
    <x-field name="title" :label="__('বইয়ের নাম')" :value="$book?->title" maxlength="150" required />
    <x-field name="kind" :label="__('কী ধরনের (যেমন কবিতা, গল্প)')" :value="$book?->kind" maxlength="40" />
    <x-field name="publisher" :label="__('প্রকাশক')" :value="$book?->publisher" maxlength="120" />
    <div class="grid grid-cols-2 gap-3">
        <x-field name="place" :label="__('শহর')" :value="$book?->place" maxlength="60" />
        <x-field name="year" type="number" :label="__('সাল')" :value="$book?->year" min="1900" max="{{ now()->year + 1 }}" />
    </div>
    <x-field name="isbn" :label="__('ISBN (থাকলে)')" :value="$book?->isbn" maxlength="17" lang="en" />
    <p class="mb-1 font-bold">{{ __('কোথায় পাওয়া যায় (লিংক)') }}</p>
    @foreach ($links as $i => $l)
        <div class="mb-2 grid grid-cols-[1fr_2fr] gap-2">
            <input name="links[{{ $i }}][label]" value="{{ $l['label'] ?? '' }}" maxlength="40" placeholder="{{ __('নাম') }}" aria-label="{{ __('দোকান বা প্রকাশকের নাম') }}" class="min-h-12 rounded-xl border-2 border-navy bg-white px-3">
            <input name="links[{{ $i }}][url]" type="url" value="{{ $l['url'] ?? '' }}" maxlength="200" placeholder="https://" aria-label="{{ __('লিংক') }}" lang="en" class="min-h-12 rounded-xl border-2 border-navy bg-white px-3">
        </div>
    @endforeach
    <label class="mt-2 block"><span class="font-bold">{{ __('মলাটের ছবি') }}</span> <span class="text-ink2">{{ __('(থাকলে)') }}</span>
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full"></label>
    <button class="mt-4 h-12 w-full rounded-full bg-red font-bold text-white">{{ $book ? __('বদল সেভ করুন') : __('বই রাখুন') }}</button>
    @if ($book?->status === 'approved')<p class="mt-2 text-sm text-ink2">{{ __('বদলালে সম্পাদক আবার একবার দেখে নেবেন।') }}</p>@endif
</form>
