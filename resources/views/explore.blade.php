{{-- /explore/ (D487, ExploreController): "What is on Hatpakha", the six doors of the site in English. Each door: its
     name (to the door's front page), one line, and a few pages that open today (App\Support\DoorsMenu::english). Then
     the way to the Bengali magazine. Every word here is about pages that exist; no numbers that could go stale. --}}
<x-layouts.app :seo="$seo">
    <div lang="en" data-explore>
        <header class="border-b-2 border-navy bg-peach-light">
            <div class="mx-auto max-w-[1320px] px-5 py-10 sm:py-14">
                <nav aria-label="Breadcrumb" class="text-sm font-bold"><a href="{{ \App\Support\EnglishMenu::englishHome() }}" class="inline-flex min-h-11 items-center underline underline-offset-4 hover:text-red">Hatpakha in English</a> <span aria-hidden="true">›</span> <span aria-current="page">What is on Hatpakha</span></nav>
                <h1 class="mt-1 font-display text-4xl font-extrabold leading-tight sm:text-5xl">What is on Hatpakha</h1>
                <p class="mt-4 max-w-[62ch] font-serif text-xl leading-relaxed">Hatpakha (<span lang="bn">হাতপাখা</span>, "the hand fan") is an online Bengali literary magazine, published since 2012 (ISSN 2321-3035). Around the magazine there is now a place to write, daily word games, Bengali lessons, things to make and print, and pages for children. Reading is free, and so is publishing your writing. Here are the six doors, with what an English reader can use behind each.</p>
            </div>
        </header>

        <div class="mx-auto max-w-[1320px] px-5 pb-6 pt-10">
            <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-explore-doors>
                @foreach ($doors as $door)
                    <li class="flex flex-col rounded-[18px] border-2 border-navy bg-white p-5 shadow-[4px_4px_0_#13212C]" data-explore-door="{{ $door['key'] }}">
                        <h2 class="font-display text-[28px] font-extrabold leading-tight"><a href="{{ $door['url'] }}" class="hover:text-red">{{ $door['name'] }}</a></h2>
                        <p class="mt-1 text-ink2">{{ $door['line'] }}</p>
                        <ul class="mt-3 flex-1" aria-label="{{ $door['name'] }}">
                            @foreach ($door['links'] as [$name, $href])
                                <li><a href="{{ $href }}" class="flex min-h-11 items-center justify-between gap-3 border-t border-rule py-1 text-lg font-semibold leading-snug hover:text-red"><span>{{ $name }}</span><span class="text-ink2" aria-hidden="true">›</span></a></li>
                            @endforeach
                        </ul>
                        <a href="{{ $door['url'] }}" class="mt-3 inline-flex min-h-11 items-center self-start font-extrabold text-red-dark underline underline-offset-4 hover:text-red">Open {{ $door['name'] }} →</a>
                    </li>
                @endforeach
            </ul>

            <section class="mt-10 rounded-[18px] bg-navy p-6 text-white sm:p-8" aria-labelledby="explore-bn-h">
                <h2 id="explore-bn-h" class="font-display text-3xl font-extrabold">The magazine itself is in Bengali</h2>
                <p class="mt-2 max-w-[62ch] text-lg">Stories, poems, essays, serials and a monthly issue, with new writing every day. The games, the weekly readers' question and the open room for talk are in Bengali too.</p>
                <p class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ url('/') }}/" lang="bn" class="inline-flex min-h-12 items-center rounded-full bg-white px-6 py-2 text-lg font-extrabold leading-snug text-navy hover:bg-peach-light"><span>বাংলা পত্রিকা <span lang="en">· the Bengali magazine</span></span></a>
                    <a href="{{ \App\Support\Url::to('/hatpakhay-ki-ache') }}" lang="bn" class="inline-flex min-h-12 items-center rounded-full border-2 border-white px-6 py-2 text-lg font-bold leading-snug hover:bg-white hover:text-navy"><span>হাতপাখায় কী কী আছে <span lang="en">· this page in Bengali</span></span></a>
                </p>
            </section>
        </div>
    </div>
</x-layouts.app>
