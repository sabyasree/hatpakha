{{-- D443: পরিবারের হাতপাখা, /poribar/. One door for a family: this week's small pack for the children (a lesson, a
     poem, a story), the grown-ups' reading, the calendar, and a note for Bangla schools abroad. Every link is to
     something the site already has (App\Support\FamilyPack); English lines are for parents who read little Bengali. --}}
@php
    use App\Support\LearnCourse as L;
    use App\Support\Url;
    use App\Http\Controllers\BanglaCalendarController as Cal;
    $h2 = 'font-display text-2xl font-extrabold';
    $card = 'rounded-2xl border-2 border-navy bg-white p-4 md:p-5';
    $go = 'flex min-h-14 items-center justify-between gap-3 border-t border-rule py-2 hover:text-red';
    $en = 'text-base text-ink2';
@endphp
<x-layouts.app :seo="$seo">
    <div class="mx-auto max-w-[860px] px-5 pb-12 pt-6" data-family>
        <header class="border-b-2 border-navy pb-4">
            <p class="font-bold text-red">বাড়ির সবার জন্য</p>
            <h1 class="mt-1 font-display text-4xl font-extrabold leading-tight md:text-5xl">পরিবারের হাতপাখা</h1>
            <p class="mt-2 font-serif text-lg leading-relaxed">ছোটরা অক্ষর চিনুক, বড়রা গল্প পড়ুন, দাদু-দিদা তারিখ দেখুন। এক পাতায়, বিনামূল্যে।</p>
            <p lang="en" class="mt-1 {{ $en }}">Bengali for the whole family, on one page and free: a small weekly pack for children, reading for grown-ups, and the Bengali calendar. Made with families abroad in mind.</p>
        </header>

        <section aria-labelledby="fam-week" class="mt-6" data-family="week">
            <h2 id="fam-week" class="{{ $h2 }}">এই সপ্তাহে ছোটদের জন্য</h2>
            <p lang="en" class="{{ $en }}">This week for the children. A new set every Monday.</p>
            <div class="mt-3 grid gap-3 md:grid-cols-3">
                @if ($lesson)
                    <div class="{{ $card }}" data-family="lesson">
                        <p class="text-sm font-bold text-red">পাঠ · Lesson</p>
                        <a href="{{ $lesson['url'] }}" class="mt-1 block text-xl font-bold hover:text-red">{{ $lesson['title'] }}</a>
                        <p class="mt-1 text-ink2">{{ $lesson['unit'] }}@if ($lesson['unitEn']) <span lang="en">· {{ $lesson['unitEn'] }}</span>@endif</p>
                        <p class="mt-3"><a href="{{ $lesson['sheet'] }}" class="font-bold text-sky-night underline underline-offset-4">এই ধাপের ছাপার পাতা</a></p>
                    </div>
                @endif
                @if ($poem)
                    <div class="{{ $card }}" data-family="poem">
                        <p class="text-sm font-bold text-red">ছড়া · Rhyme</p>
                        <a href="{{ $poem->url() }}" class="mt-1 block text-xl font-bold hover:text-red">{{ $poem->title }}</a>
                        <p class="mt-1 text-ink2">{{ $poem->authors->map->publicName()->implode(', ') }}</p>
                        <p class="mt-3 text-ink2">একসঙ্গে জোরে পড়ুন।</p>
                    </div>
                @endif
                @if ($story)
                    <div class="{{ $card }}" data-family="story">
                        <p class="text-sm font-bold text-red">গল্প · Story</p>
                        <a href="{{ $story->url() }}" class="mt-1 block text-xl font-bold hover:text-red">{{ $story->title }}</a>
                        <p class="mt-1 text-ink2">{{ $story->authors->map->publicName()->implode(', ') }}</p>
                        <p class="mt-3 text-ink2">ঘুমের আগে পড়ে শোনান।</p>
                    </div>
                @endif
            </div>
        </section>

        <section aria-labelledby="fam-learn" class="mt-8" data-family="learn">
            <h2 id="fam-learn" class="{{ $h2 }}">বাংলা পড়তে শেখা</h2>
            <p lang="en" class="{{ $en }}">Learning to read Bengali: {{ $lessons }} short lessons, from the first letter to a first story.</p>
            <div class="mt-2 {{ $card }} !py-1">
                <a href="{{ L::url() }}" class="{{ $go }} !border-t-0"><span><span class="block font-bold">বাংলা শিখি: প্রথম পাঠ থেকে</span><span lang="en" class="block text-ink2">Start the course</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
                <a href="{{ L::url('parents') }}" class="{{ $go }}"><span><span class="block font-bold">বাবা-মায়ের জন্য</span><span lang="en" class="block text-ink2">For parents, even if you read little Bengali</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
                <a href="{{ L::url('english') }}" class="{{ $go }}"><span><span class="block font-bold" lang="en">How to read Bengali</span><span lang="en" class="block text-ink2">The script explained in English</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
                <a href="{{ L::url('worksheets') }}" class="{{ $go }}"><span><span class="block font-bold">ওয়ার্কশিট</span><span lang="en" class="block text-ink2">Worksheets to print</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
                <a href="{{ L::url('alphabet-chart') }}" class="{{ $go }}"><span><span class="block font-bold" lang="en">Bengali alphabet chart</span><span lang="en" class="block text-ink2">Print for the wall</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
                <a href="{{ L::url('flashcards') }}" class="{{ $go }}"><span><span class="block font-bold" lang="en">Flashcards</span><span lang="en" class="block text-ink2">Print and cut</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
                @if ($kidsUrl)<a href="{{ $kidsUrl }}" class="{{ $go }}"><span><span class="block font-bold">ছোটদের পাতা</span><span lang="en" class="block text-ink2">Rhymes and stories for children</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>@endif
                {{-- UX review 2026-12-22: the English pages to print --}}
                <a href="{{ \App\Support\KidsHub::url() }}" class="{{ $go }}"><span><span class="block font-bold">ছোটদের ছাপার পাতা: রং করা আর লেখার পাতা ছেপে নিন (ইংরেজিতে)</span><span lang="en" class="block text-ink2">Kids printables: coloring and tracing</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
            </div>
        </section>

        <section aria-labelledby="fam-big" class="mt-8" data-family="grown">
            <h2 id="fam-big" class="{{ $h2 }}">বড়দের জন্য</h2>
            <p lang="en" class="{{ $en }}">For the grown-ups.</p>
            <div class="mt-2 {{ $card }} !py-1">
                <a href="{{ \App\Support\Morning::url() }}" class="{{ $go }} !border-t-0"><span><span class="block font-bold">আজকের হাতপাখা</span><span class="block text-ink2">@if ($piece)আজকের লেখা: {{ $piece->title }}@else আজকের লেখা, পর্ব আর খেলা @endif</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
                <a href="{{ Url::to('/dharabahik') }}" class="{{ $go }}"><span><span class="block font-bold">ধারাবাহিক</span><span class="block text-ink2">রোজ একটি করে নতুন পর্ব</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
                <a href="{{ Url::to('/khela/aaj') }}" class="{{ $go }}"><span><span class="block font-bold">বাংলা খেলা</span><span class="block text-ink2">শব্দ, ধাঁধা, বানান: সবাই মিলে</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
            </div>
        </section>

        <section aria-labelledby="fam-cal" class="mt-8" data-family="calendar">
            <h2 id="fam-cal" class="{{ $h2 }}">তারিখ, তিথি, পুজো</h2>
            <p lang="en" class="{{ $en }}">The Bengali date, and festival times on your own country's clock.</p>
            <div class="mt-2 {{ $card }} !py-1">
                <a href="{{ \App\Support\BanglaDate::url() }}" class="{{ $go }} !border-t-0"><span class="font-bold">বাংলা ক্যালেন্ডার</span><span class="text-right text-ink2">{{ $line[0] ?? 'আজ বাংলা কত তারিখ?' }}</span></a>
                @if ($festival || \App\Support\FestivalPlan::pageLive())<a href="{{ $festival[2] ?? Url::to('/janun/puja/pujor-somoy') }}" class="{{ $go }}" data-family-row="puja-times"><span class="font-bold">পুজোর তিথি ও সময়</span><span class="text-right text-ink2">@if ($festival){{ $festival[0] }}: {{ Cal::short($festival[1]) }}@else আপনার দেশের ঘড়িতে @endif</span></a>@endif
            </div>
        </section>

        <section aria-labelledby="fam-school" class="mt-8 rounded-2xl border-2 border-navy bg-sky-tint p-4 md:p-5" data-family="schools">
            <h2 id="fam-school" class="font-display text-xl font-extrabold">বাংলা স্কুল আর শিক্ষকদের জন্য</h2>
            <p class="mt-1">প্রতিটি ধাপের ছাপার পাতা, ওয়ার্কশিট, বর্ণমালার চার্ট আর ফ্ল্যাশকার্ড ক্লাসে ছেপে ব্যবহার করতে পারেন। কোনো দাম নেই, অ্যাকাউন্টও লাগে না।</p>
            <p lang="en" class="mt-2">For weekend Bangla schools and teachers: every unit has a print sheet, and the worksheets, alphabet chart and flashcards are free to print for a class. No fee and no account.</p>
            <p class="mt-3 flex flex-wrap gap-2">
                <a href="{{ L::url('worksheets') }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy bg-white px-5 font-bold">ওয়ার্কশিট</a>
                <a href="{{ L::url('certificate') }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy bg-white px-5 font-bold">শেষে সার্টিফিকেট</a>
            </p>
        </section>
    </div>
</x-layouts.app>
