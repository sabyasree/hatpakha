{{-- D377/D433 বয়স ক্যালকুলেটর: worked out on the server (App\Support\Age); a plain GET form, so it works without JavaScript.
     An answer page is noindex. The Bengali birth date uses App\Support\BanglaDate (Bangladesh by rule, West Bengal if checked).
     D433 look: the form on the bench, the answer as an age card on the mat; before a date is given the card shows lines. --}}
@php
    use App\Support\Bn;
    $n = fn ($v) => Bn::num((string) $v);
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    <article class="tl-page">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'জন্মতারিখ দিন: বয়স কত বছর, মাস আর দিন, আজ বা যেকোনো তারিখে, যেমন চাকরির বিজ্ঞপ্তির তারিখে। সঙ্গে বাংলা জন্মতারিখ আর পরের জন্মদিন।', 'leadEn' => 'Exact age in years, months and days on any date.',
            'facts' => [['বছর · মাস · দিন', 'যেকোনো তারিখে'], ['বয়সসীমা', 'কবে পূর্ণ হবে'], ['বিনামূল্যে', 'তারিখ আমরা রাখি না']]])

        <x-tool.bench class="tx-bench tx-in-first">
            <x-slot:desk>
                <x-tool.mat label="বয়সের হিসাব" :inches="8">
                    <div class="tx-sheet is-peach" id="age" tabindex="-1">
                        @if ($r)
                            <p class="tx-sheet-h"><b>{{ $r['isToday'] ? 'আজ' : $r['onText'].' তারিখে' }} বয়স</b></p>
                            <p class="ag-big" data-age>{{ $n($r['y']) }} বছর {{ $n($r['m']) }} মাস {{ $n($r['d']) }} দিন</p>
                            <button type="button" data-copy="বয়স: {{ $n($r['y']) }} বছর {{ $n($r['m']) }} মাস {{ $n($r['d']) }} দিন ({{ $r['onText'] }})" data-copied="✓ কপি হয়েছে" class="tl-textbtn relative">কপি করুন</button>
                            @if ($l = $r['limit'])
                                {{-- D379: the circular's limit, as facts only; its own rule decides --}}
                                <p class="ag-limit {{ $l['reached'] ? 'is-red' : '' }}" data-limit>
                                    <b>{{ $n($l['years']) }} বছর {{ $l['reached'] ? 'পূর্ণ হয়েছে' : 'পূর্ণ হবে' }}: {{ $l['date'] }}</b>
                                    ({{ $l['gap'] === 0 ? 'ঠিক এই তারিখেই' : ($l['reached'] ? $n($l['gap']).' দিন আগে' : 'আর '.$n($l['gap']).' দিন পরে') }})।
                                    <span class="tl-hint block">বয়সসীমা কোন তারিখে ধরা হবে, বিজ্ঞপ্তির নিয়ম মিলিয়ে নিন।</span></p>
                            @endif
                            <dl class="ag-facts">
                                <div><dt>মোট</dt>
                                    <dd>{{ $n(number_format($r['days'])) }} দিন<br>{{ $n(number_format($r['weeks'])) }} সপ্তাহ {{ $n($r['weekDays']) }} দিন<br>{{ $n(number_format($r['months'])) }} মাস {{ $n($r['d']) }} দিন</dd></div>
                                <div><dt>জন্ম</dt>
                                    <dd>{{ $r['bornText'] }}</dd></div>
                                <div class="ag-wide"><dt>পরের জন্মদিন</dt>
                                    <dd data-next>@if ($r['nextIn'] === 0)আজ! শুভ জন্মদিন। ({{ $n($r['nextAge']) }} বছর)@else{{ $r['next'] }}<br>আর {{ $n($r['nextIn']) }} দিন বাকি ({{ $n($r['nextAge']) }} বছর হবে)@endif</dd></div>
                                <div class="ag-wide"><dt>বাংলা জন্মতারিখ</dt>
                                    <dd data-bangla-birth>
                                        @if ($r['bd'])বাংলাদেশ: {{ $r['bd'] }}@endif
                                        @if ($r['bd'] && $r['wb']) · @endif
                                        @if ($r['wb'])পশ্চিমবঙ্গ: {{ $r['wb'] }}@endif
                                        @if (! $r['bd'] && ! $r['wb'])<span class="tl-hint">এই তারিখের বাংলা তারিখ আমরা এখনও মিলিয়ে দেখিনি, তাই আন্দাজে দিচ্ছি না।</span>@endif
                                    </dd></div>
                            </dl>
                        @else
                            {{-- nothing asked yet: the card with lines, as on paper (no invented birthday) --}}
                            <p class="tx-sheet-h"><b>বয়স</b></p>
                            <p class="ag-big is-empty"><i></i> বছর <i></i> মাস <i></i> দিন</p>
                            <dl class="ag-facts" aria-hidden="true">
                                <div><dt>মোট</dt><dd class="tx-lines"><i></i></dd></div>
                                <div><dt>জন্ম</dt><dd class="tx-lines"><i></i></dd></div>
                                <div class="ag-wide"><dt>পরের জন্মদিন</dt><dd class="tx-lines"><i></i></dd></div>
                            </dl>
                            <p class="tl-hint relative mt-3">বাঁ দিকে (ফোনে ওপরে) জন্মতারিখ দিয়ে “বয়স দেখুন” টিপুন।</p>
                        @endif
                    </div>
                </x-tool.mat>
            </x-slot:desk>

            <form method="get" data-bn-required action="{{ \App\Support\Tools::url('bangla-age-calculator') }}#age">
                <x-tool.field for="dob" label="জন্মতারিখ">
                    <input id="dob" type="date" name="dob" required min="1900-01-01" max="2100-12-31" value="{{ $born?->toDateString() }}" class="tl-input">
                </x-tool.field>
                <x-tool.field for="on" label="কোন তারিখে বয়স" optional="(না বদলালে আজ)" hint="চাকরি বা ভর্তির বিজ্ঞপ্তিতে যে তারিখে বয়স চেয়েছে, সেটা দিন।">
                    <input id="on" type="date" name="on" required min="1900-01-01" max="2100-12-31" value="{{ $on->toDateString() }}" aria-describedby="on-hint" class="tl-input">
                </x-tool.field>
                <x-tool.field for="limit" label="বয়সসীমা (বছর)" optional="(ঐচ্ছিক)" hint="দিলে দেখাবে সেই বয়স কবে পূর্ণ হয়েছে বা হবে।">
                    <input id="limit" type="number" name="limit" min="10" max="80" inputmode="numeric" value="{{ request('limit') }}" aria-describedby="limit-hint" class="tl-input max-w-40">
                </x-tool.field>
                <button class="tl-print tx-submit">বয়স দেখুন</button>
            </form>
            @if ($error)<p class="tl-hint mt-3 font-bold text-red" role="alert">{{ $error }}</p>@endif
            <div class="tx-late"><x-tool.privacy>জন্মতারিখ আমরা কোথাও রাখি না, নামও চাই না।</x-tool.privacy></div>
        </x-tool.bench>

        @include('tools.partials.guide')
        <p class="mt-6"><a href="{{ \App\Support\Tools::url('bangla-date-converter') }}" class="tl-next">যেকোনো দিনের বাংলা তারিখ দেখুন →</a></p>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
