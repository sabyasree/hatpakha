{{-- US readers plan, item 3: the hub of the English baby-name pages. Only letters with a page (App\Support\NameEnglish);
     the intro states only plain facts about writing Bengali names in English. Ad after the 2nd group, as on /janun/names/. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $E = \App\Support\NameEnglish::class;
@endphp
<x-layouts.app :seo="$seo">
    <article class="mx-auto max-w-[760px] px-5 py-8" lang="en">
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $U('/') }}" class="inline-flex min-h-11 items-center underline">Hatpakha</a> › <span aria-current="page">Bengali baby names</span></nav>
        <h1 class="mt-2 font-display text-3xl font-extrabold leading-tight sm:text-5xl">Bengali baby names with meanings</h1>
        <p class="mt-4 font-serif text-lg leading-relaxed">{{ $total }} Bengali names for boys and girls, by the first letter of their English spelling. Each name is shown in Bengali script with its English meaning and origin, and each meaning is checked in two dictionaries; names the dictionaries do not list are left out. <a href="{{ $U('/janun/names') }}" lang="bn" class="underline">বাংলায় পড়ুন</a></p>
        @foreach (\App\Support\NamePlan::GENDERS as $g => [, $gEn])
            @php($mine = $pages->where('gender', $g))
            @continue($mine->isEmpty())
            <h2 class="mt-8 font-display text-2xl font-extrabold">{{ $gEn }} names</h2>
            <ul class="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-6">
                @foreach ($mine as $e)
                    <li><a href="{{ $E::url($g, $e['letter']) }}" class="flex min-h-14 flex-col items-center justify-center rounded-xl border-2 border-navy hover:bg-peach-light" title="{{ $E::title($g, $e['letter']) }}">
                        <span class="text-2xl font-extrabold">{{ strtoupper($e['letter']) }}<span class="sr-only">: {{ strtolower($gEn) }} names</span></span><span class="text-xs font-bold text-ink2">{{ count($e['names']) }} names</span></a></li>
                @endforeach
            </ul>
            @if ($loop->iteration === 2)<x-ad-slot spot="english" :height="250" />@endif
        @endforeach

        <h2 class="mt-10 font-display text-2xl font-extrabold">How Bengali names are spelt in English</h2>
        <ul class="mt-3 list-disc space-y-2 pl-6 font-serif text-lg leading-relaxed">
            <li><b>Bengali has its own script</b>, with no capital letters. The English spelling of a Bengali name is a way of writing its sound, so one name can have more than one English spelling. The spellings here are one common way.</li>
            <li><b>One English letter can stand for two Bengali letters.</b> Names that begin with <span lang="bn" class="font-display text-xl font-extrabold">অ</span> and with <span lang="bn" class="font-display text-xl font-extrabold">আ</span> are both written with A, and names with <span lang="bn" class="font-display text-xl font-extrabold">শ</span> and <span lang="bn" class="font-display text-xl font-extrabold">স</span> both start with S in English. So each English letter here gathers names from all the Bengali letters it stands for.</li>
            <li><b>Every consonant carries a built-in vowel, close to "o"</b> (<span lang="bn" class="font-display text-xl font-extrabold">ক</span> is read "ko"). In English spellings of names this vowel is written sometimes as a and sometimes as o.</li>
            <li><b>Bengali has no "v" or "z" of its own.</b> A v sound is written with <span lang="bn" class="font-display text-xl font-extrabold">ভ</span> (bh) and z with <span lang="bn" class="font-display text-xl font-extrabold">জ</span> (j).</li>
        </ul>
        <p class="mt-4 text-sm text-ink2">Meanings are checked against the Bangla Academy Bengali–English dictionary (accessibledictionary.gov.bd), English Wiktionary and Bengali Wiktionary. Before choosing a name, check the spelling and your family's customs too.</p>
        <x-ad-slot spot="english" :height="250" />
        <div class="mt-4 flex flex-wrap gap-x-4">
            <a href="{{ $U('/your-name-in-bengali') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Your name in Bengali →</a>
            <a href="{{ \App\Support\LearnCourse::url('english') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Learn to read Bengali, free →</a>
        </div>
    </article>
</x-layouts.app>
