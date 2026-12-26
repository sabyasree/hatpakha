{{-- D166 "আমার পাতা" (now "প্রোফাইল", D169) (owner + UX review + tests with older users): a reader sets a photo and a name; a writer also a
     Bengali name, a few lines about themselves, and (folded away) city, links and a wide picture for the writer page. --}}
@php
    use App\Support\Url;
    $acct = \App\Support\AccountMenu::for($user);
    $writer = $acct['writer'];
    $avatar = $author?->avatar_path;
    $in = 'mt-1 block h-14 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg';
    // a writer with published pieces gets the one-step-at-a-time "লেখকের ঘর সাজান" (D337), the profile form as step ১
    $ghorOn = $writer && $author && ! $author->is_desk && \App\Models\Post::published()->whereHas('authors', fn ($q) => $q->whereKey($author->id))->exists();
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('reader')">
    <x-account-shell tab="profile" :user="$user" :author="$author" :counts="$counts" :two-factor-on="$twoFactorOn" :cert-count="$certCount">
        @if ($writer && ! $ghorOn)
            <p class="text-ink2">{{ __('এই তথ্য আপনার লেখক-পাতায় আর প্রতিটি লেখার নিচে পাঠকেরা দেখেন।') }}@if ($author && $author->published_count > 0) <a href="{{ $author->url() }}" class="font-bold text-sky-night underline">{{ __('লেখক-পাতাটি দেখুন') }}</a>@endif</p>
        @endif
        @if ($ghorOn)
            @include('account.partials.ghor', ['author' => $author])   {{-- লেখকের ঘর, step by step (D337); step ১ is the form --}}
        @else
            @include('account.partials.profile-form')
        @endif
        <a href="{{ Url::to('/account/settings') }}" class="mt-6 flex min-h-14 max-w-xl items-center justify-between gap-3 rounded-xl border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">
            <span>{{ __('ই-মেল বা নোটিফিকেশন বন্ধ করবেন? পাসওয়ার্ড বদলাবেন?') }}<span class="block text-sm font-medium text-ink2">{{ __('সেটিংস') }}</span></span><span aria-hidden="true">›</span></a>
        {{-- D243: titles and standing in the games --}}
        @include('partials.game-titles', ['user' => $user])
        {{-- D495: the খেলাঘর: collection, medals, the month's calendar, bests, this week's places --}}
        @include('arcade.my-games', ['user' => $user])
        {{-- D178: badges earned on Hatpakha --}}
        <h2 id="badges" class="mt-10 scroll-mt-24 font-display text-2xl font-extrabold">{{ __('আমার ব্যাজ') }}</h2>
        <p class="mt-1 text-ink2">{{ __('পড়লে, খেললে, লিখলে, মতামত দিলে ব্যাজ জমে। প্রতিটির তিন ধাপ: ব্রোঞ্জ, রুপো, সোনা।') }}</p>
        @include('partials.badges', ['badges' => \App\Support\Badges::for($user), 'who' => \App\Support\AccountMenu::for($user)['name']])
        @include('partials.invite', ['user' => $user])
    </x-account-shell>
</x-layouts.app>
