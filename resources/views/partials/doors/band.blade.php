{{-- D487: the band above the footer of every page with the full footer: one line that says what Hatpakha is, and the six
     doors (App\Support\Doors) with the way to the other language. Red with white text; not printed (resources/css/doors.css).
     $bandLang: 'bn' on a Bengali page, 'en' on an English one. Written out, not through __(): the band says the same
     thing whatever a signed-in reader's interface language is. --}}
@php
    $bdEn = ($bandLang ?? 'bn') === 'en';
    $bdDoors = \App\Support\Doors::list($bdEn ? 'en' : 'bn');
    $bdKids = $bdEn && \App\Support\KidsDoor::on();   // D490: a printable, coloring or kids page says what a teacher came for
    $bdDoors = $bdEn ? \App\Support\KidsDoor::doors($bdDoors) : $bdDoors;   // D488: on a kids page, Kids and Make & print first
@endphp
<aside data-doors-band class="hp-band" lang="{{ $bdEn ? 'en' : 'bn' }}" aria-label="{{ $bdEn ? 'What is on Hatpakha' : 'হাতপাখায় যা আছে' }}">
    <div class="hp-band-in">
        <p class="hp-band-line">{{ $bdEn ? ($bdKids ? 'Hatpakha: free printables for home, classroom and daycare, from an online Bengali literary magazine published since 2012.' : 'Hatpakha: read, write, play and learn Bengali. Free to read and free to publish, since 2012.') : 'হাতপাখা: পড়ুন, লিখুন, খেলুন, শিখুন। পড়া ও লেখা প্রকাশ বিনামূল্যে, ২০১২ থেকে।' }}</p>
        <ul class="hp-band-doors">
            @foreach ($bdDoors as $bdDoor)
                <li><a href="{{ $bdDoor['url'] }}">{{ $bdDoor['name'] }}</a></li>
            @endforeach
            @if ($bdEn)
                <li><a href="{{ url('/') }}/" lang="bn">বাংলা পত্রিকা</a></li>
            @else
                <li><a href="{{ \App\Support\EnglishMenu::englishHome() }}" lang="en">English</a></li>
            @endif
        </ul>
    </div>
</aside>
