{{-- D487: "All of Hatpakha" in the header of an English page: the six doors in English (App\Support\DoorsMenu::english),
     the page that lists them, and the way to the Bengali magazine. Opened like every other header panel (desk-nav.js). --}}
<section id="dnav-all-en" data-dnav-panel hidden lang="en" aria-labelledby="dnav-all-en-h"
    class="absolute inset-x-0 top-full z-10 mt-0.5 overflow-y-auto overscroll-contain border-b-2 border-navy bg-paper text-navy shadow-[0_6px_0_rgb(19_33_44/0.12)]">
    <p id="dnav-all-en-h" class="sr-only">All of Hatpakha</p>
    <div class="mx-auto max-w-[1320px] px-5 pb-6 pt-7">
        <div class="grid grid-cols-3 gap-x-8 gap-y-6 xl:grid-cols-6 xl:gap-x-6">
            @foreach (\App\Support\KidsDoor::doors(\App\Support\DoorsMenu::english()) as $enDoor)   {{-- D488: on a kids page, Kids and Make & print first --}}
                <div>
                    <p class="mb-1.5 border-b-2 border-navy pb-2 text-lg font-extrabold"><a href="{{ $enDoor['url'] }}" class="hover:text-red">{{ $enDoor['name'] }}</a></p>
                    <ul aria-label="{{ $enDoor['name'] }}">
                        @foreach ($enDoor['links'] as [$enText, $enHref])
                            <li><a href="{{ $enHref }}" class="flex min-h-11 items-center border-b border-rule py-1 text-base font-semibold leading-snug last:border-b-0 hover:text-red">{{ $enText }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
        <p class="mt-4 flex flex-wrap items-center gap-x-6 border-t-2 border-navy pt-2">
            <a href="{{ \App\Support\Url::to('/explore') }}" class="inline-flex min-h-11 items-center font-extrabold text-red hover:underline">What is on Hatpakha →</a>
            <a href="{{ url('/') }}/" lang="bn" class="inline-flex min-h-11 items-center font-bold hover:underline">বাংলা পত্রিকা<span lang="en">&nbsp;· the Bengali magazine</span></a>
        </p>
    </div>
</section>
