{{-- D337: add or change a piece the writer published elsewhere ($item null = a new one). Plain text; one link. --}}
@php($u = $item ? \App\Support\Url::to('/account/elsewhere/'.$item->id) : \App\Support\Url::to('/account/elsewhere'))
<form method="POST" action="{{ $u }}">
    @csrf
    <x-field name="title" :label="__('লেখার নাম')" :value="$item?->title" maxlength="150" required />
    <x-field name="magazine" :label="__('কোথায় বেরিয়েছিল (পত্রিকা, কাগজ বা সংকলন)')" :value="$item?->magazine" maxlength="120" required />
    <div class="grid grid-cols-2 gap-3">
        <x-field name="place" :label="__('শহর')" :value="$item?->place" maxlength="60" />
        <x-field name="year" type="number" :label="__('সাল')" :value="$item?->year" min="1900" max="{{ now()->year + 1 }}" />
    </div>
    <x-field name="link" type="url" :label="__('লিংক (থাকলে)')" :value="$item?->link" maxlength="200" placeholder="https://" lang="en" />
    <button class="mt-2 h-14 w-full rounded-full bg-red text-lg font-bold text-white">{{ $item ? __('বদল সেভ করুন') : __('লেখাটি রাখুন') }}</button>
</form>
