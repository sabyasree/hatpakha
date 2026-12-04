{{-- D376: a tool page's top: where it sits, its name, what it does in one line, and the promise that writing stays with the reader --}}
<nav aria-label="ব্রেডক্রাম্ব" class="text-sm text-ink2">
    <a href="{{ \App\Support\Url::to('/') }}" class="inline-flex min-h-11 items-center underline hover:text-navy">হাতপাখা</a> <span aria-hidden="true">›</span>
    <a href="{{ \App\Support\Tools::url() }}" class="inline-flex min-h-11 items-center underline hover:text-navy">বাংলা টুলস</a> <span aria-hidden="true">›</span>
    <span aria-current="page">{{ $tool['short'] }}</span>
</nav>
<h1 class="mt-1 font-display text-3xl font-extrabold leading-tight sm:text-5xl">{{ $h1 ?? $tool['name'] }}</h1>
<p class="mt-2 max-w-[70ch] text-ink2">{{ $lead }} <span lang="en">{{ $leadEn }}</span></p>
