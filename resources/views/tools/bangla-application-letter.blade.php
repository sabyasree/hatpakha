{{-- D432/D433 দরখাস্ত ও চিঠি: the main page (/bangla-application-letter/: the rules and every purpose) and a page per purpose
     (/bangla-application-letter/{purpose}/: its sample in both styles, its rules, its questions), all with the same tool.
     The letters, fields and samples come from App\Support\Dorkhasto; the tool fills them in the reader's browser
     (resources/js/tools/application.js + application-page.js), nothing is sent. The look (direction.md §7.4): the letter as
     an A4 sheet on the mat, printed at 13pt Noto Serif Bengali with write-in lines for what is left empty
     (resources/css/tools/application.css). --}}
@php
    $D = \App\Support\Dorkhasto::class;
    $current = $data['slug'];
    $cp = $D::PURPOSES[$current];
    $fieldsBd = $D::fields($current, 'bd');
    $fieldsWb = $D::fields($current, 'wb');
    $byGroup = collect($D::PURPOSES)->groupBy('group', true);
    // what the print button prints, in each style's word
    $noun = match (true) {
        $cp['group'] === 'letter' => ['চিঠি', 'চিঠি'],
        $current === 'manpotro' => ['মানপত্র', 'মানপত্র'],
        $current === 'shok-prostab' => ['শোক প্রস্তাব', 'শোক প্রস্তাব'],
        $current === 'obhijog-potro' => ['অভিযোগপত্র', 'অভিযোগপত্র'],
        $current === 'chakrir-abedon' => ['আবেদনপত্র', 'আবেদনপত্র'],
        default => ['দরখাস্ত', 'আবেদনপত্র'],
    };
    // the form: the reader's own details (remembered across purposes), then what this letter is about
    $common = array_filter($fieldsBd, fn ($f) => $f['common']);
    $rest = array_diff_key($fieldsBd, $common);
    $short = ['class', 'section', 'roll', 'ward', 'years', 'age', 'exam', 'year', 'deposit'];
    // short fields side by side (two to a row)
    $rows = function (array $fields) use ($short): array {
        $out = [];
        foreach ($fields as $k => $f) {
            $last = count($out) - 1;
            if (in_array($k, $short, true) && $f['type'] === 'text' && $last >= 0 && count($out[$last]) === 1 && in_array(array_key_first($out[$last]), $short, true)) {
                $out[$last][$k] = $f;
            } else {
                $out[] = [$k => $f];
            }
        }

        return $out;
    };
    $sections = array_values(array_filter([
        $common ? ['আপনার পরিচয়', $rows($common)] : null,
        $rest ? [$cp['group'] === 'letter' ? 'চিঠির কথা' : 'কী লিখছেন, কাকে', $rows($rest)] : null,
    ]));
    $facts = [[\App\Support\Bn::num(count($D::PURPOSES)).' রকম', 'দরখাস্ত ও চিঠি'], ['দুই নিয়মে', 'বাংলাদেশ ও পশ্চিমবঙ্গ'], ['A4', 'ছাপুন বা কপি করুন']];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="application">
        <x-side-ad :wide="true" />
        @if ($p)
            @include('tools.partials.head', ['h1' => $p['name'], 'h1More' => 'নিয়ম ও নমুনা', 'lead' => $p['lead'], 'facts' => $facts,
                'crumbs' => [['হাতপাখা', \App\Support\Url::to('/')], ['বাংলা টুলস', \App\Support\Tools::url()], [$tool['short'], $D::url()], [$p['name'], $D::url($current)]]])
        @else
            @include('tools.partials.head', ['h1' => 'দরখাস্ত ও চিঠি লিখুন', 'h1More' => 'নিয়ম আর নমুনা', 'facts' => $facts,
                'lead' => 'ছুটির দরখাস্ত থেকে চাকরির আবেদন, বাংলাদেশ বা পশ্চিমবঙ্গের নিয়মে। তথ্য দিন, A4 কাগজে তৈরি চিঠি ছাপুন বা কপি করুন।',
                'leadEn' => 'Application and letter writing in Bangla.'])
        @endif

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="আপনার চিঠি, A4 কাগজে">
                    <div class="dk-clip" data-dk-clip tabindex="0" role="region" aria-label="চিঠির খসড়া">
                        <div class="tl-behind tl-paper dk-behind" aria-hidden="true"></div>
                        {{-- the A4 shape is kept before the script draws the letter (no layout shift) --}}
                        <div class="tl-front tl-paper tl-grain dk-front dk-w" style="aspect-ratio: 210 / 297">
                            <div id="dk-paper" data-dk-paper>
                                <noscript><p class="p-6 text-base text-navy">এই টুলটি চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার। নিচে নমুনা আর লেখার নিয়ম আছে।</p></noscript>
                            </div>
                        </div>
                    </div>
                    <div class="dk-more"><button type="button" data-dk-open aria-expanded="false" aria-controls="dk-paper">পুরো চিঠিটা দেখুন ↓</button></div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-dk-mini>A4, এক পাতা</b><span data-dk-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-dk-print data-dk-noun-bd="{{ $noun[0] }}" data-dk-noun-wb="{{ $noun[1] }}"><span data-dk-print-label>{{ $noun[0] }} ছাপুন</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-dk-copy>কপি করুন</button>
                    <button type="button" class="tl-textbtn" data-dk-whatsapp>WhatsApp-এ পাঠান</button>
                    <p class="dk-msg" data-dk-msg role="status"></p>
                    <p class="tl-note dk-count" data-dk-count-sub aria-live="polite">A4 কাগজে এক পাতা।</p>
                    <x-slot:note>PDF রাখতে প্রিন্টারের জায়গায় “Save as PDF” বেছে নিন, আর স্কেল ১০০% রাখুন।</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <x-tool.section n="১" title="কী লিখবেন">
                <x-tool.field for="dk-purpose" label="দরখাস্ত বা চিঠি" hint="বেছে নিলে সেই চিঠির পাতা খোলে, নমুনা আর নিয়মসহ।">
                    <select id="dk-purpose" data-dk-purpose aria-describedby="dk-purpose-hint" class="tl-input">
                        @foreach ($byGroup as $g => $list)
                            <optgroup label="{{ $D::GROUPS[$g] }}">
                                @foreach ($list as $s => $x)
                                    <option value="{{ $D::url($s) }}" @selected($s === $current)>{{ $x['name'] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </x-tool.field>
                <x-tool.segmented name="dk-style" label="কোন নিয়মে" :options="['bd' => ['বাংলাদেশ', 'বরাবর… জনাব'], 'wb' => ['পশ্চিমবঙ্গ', 'সমীপেষু… মহাশয়']]" value="bd" />
            </x-tool.section>

            @foreach ($sections as $si => [$title, $groups])
                <x-tool.section :n="\App\Support\Bn::num($si + 2)" :title="$title">
                    @foreach ($groups as $group)
                        @if (count($group) > 1)<div class="tl-row2 tl-keep">@endif
                        @foreach ($group as $key => $f)
                            @if ($f['type'] === 'gender' || $f['type'] === 'choice')
                                <x-tool.segmented :name="'dk-c-'.$key" :label="$f['label']" data-dk-choice="{{ $key }}" :value="$f['sample']"
                                    :options="$f['type'] === 'gender' ? ['m' => 'ছাত্র', 'f' => 'ছাত্রী'] : collect($f['options'])->mapWithKeys(fn ($o) => [$o[0] => $o[1]])->all()" />
                            @else
                                @php($hint = $f['hint'] ?? ($fieldsWb[$key]['hint'] ?? null))
                                @php($opt = $f['optional'] && ! str_contains($f['label'], 'ঐচ্ছিক') && ! str_contains($f['label'], 'ফাঁকা'))
                                <div class="tl-f" @if (count($group) > 1) style="margin-bottom: 0" @endif>
                                    <label for="dk-{{ $key }}" class="tl-label" data-dk-label="{{ $key }}">{{ $f['label'] }}@if ($opt)<span class="tl-opt"> (না দিলেও চলে)</span>@endif</label>
                                    @if ($f['type'] === 'long')
                                        <textarea id="dk-{{ $key }}" data-dk-field="{{ $key }}" rows="3" maxlength="600" lang="bn" @if ($hint) aria-describedby="dk-{{ $key }}-hint" @endif class="tl-input"></textarea>
                                    @elseif ($f['type'] === 'date')
                                        <input id="dk-{{ $key }}" data-dk-field="{{ $key }}" type="date" class="tl-input">
                                    @else
                                        <input id="dk-{{ $key }}" data-dk-field="{{ $key }}" type="text" maxlength="120" lang="bn" autocomplete="off" @if ($hint) aria-describedby="dk-{{ $key }}-hint" @endif class="tl-input">
                                    @endif
                                    @if ($hint)<p class="tl-hint" id="dk-{{ $key }}-hint" data-dk-hint="{{ $key }}">{{ $hint }}</p>@endif
                                </div>
                            @endif
                            @if ($key === 'to' && isset($fieldsBd['from']))
                                {{-- D432 review: an end date before the start is said aloud, and the letter leaves the dates blank --}}
                                <p data-dk-warn role="alert" hidden class="dk-warn"></p>
                            @endif
                        @endforeach
                        @if (count($group) > 1)</div>@endif
                    @endforeach
                </x-tool.section>
            @endforeach

            <x-tool.section :n="\App\Support\Bn::num(count($sections) + 2)" title="কাগজ">
                <x-tool.switch id="dk-ruled" label="খাতার মতো লাইন টানা কাগজ" hint="হালকা লাইন আর বাঁয়ে লাল মার্জিন, খাতার পাতার মতো। ফাঁকা ঘর হাতে লিখে নিতে সুবিধা।" data-dk-ruled />
            </x-tool.section>

            <x-tool.privacy>যা লেখেন তা আমাদের কাছে আসে না: চিঠি এই ব্রাউজারেই তৈরি হয়; নাম, শ্রেণি আর প্রতিষ্ঠান শুধু এখানে মনে রাখা হয়।</x-tool.privacy>
            <x-tool.more-actions>
                <button type="button" class="tl-textbtn" data-dk-copy>কপি করুন</button>
                <button type="button" class="tl-textbtn" data-dk-whatsapp>WhatsApp-এ পাঠান</button>
            </x-tool.more-actions>
            <p class="dk-msg" data-dk-msg role="status"></p>
            <button type="button" class="tl-textbtn dk-reset" data-dk-reset>সব মুছে নতুন করে</button>
        </x-tool.bench>
        <script type="application/json" data-dk-data>{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

        @include('tools.partials.guide')

        @if ($p)
            {{-- D432 review: the general how-to lives once, on the main page --}}
            <p class="tl-note-box">টুলটা কীভাবে চালাবেন আর দরখাস্তের প্রতিটি অংশের নিয়ম: <a href="{{ $D::url() }}" class="tl-next">দরখাস্ত লেখার নিয়ম, ধাপে ধাপে →</a></p>

            <h2 class="tl-h2">নমুনা: {{ $p['name'] }}</h2>
            <p class="dk-key"><span>দাগ টানা <span class="dk-eg">নাম, শ্রেণি, প্রতিষ্ঠান</span> শুধু উদাহরণ: সেখানে নিজের তথ্য বসবে। ওপরের টুলে তথ্য দিলে তৈরি চিঠি ছাপা যায়।</span></p>
            <div class="dk-samples">
                @foreach ($D::STYLES as $style => $name)
                    <section class="min-w-0">
                        <h3 class="tl-h3">{{ $name }}ের নিয়মে</h3>
                        @include('tools.partials.letter', ['slug' => $current, 'style' => $style, 'today' => $today])
                    </section>
                @endforeach
            </div>

            <h2 class="tl-h2">লেখার নিয়ম</h2>
            <ul class="dk-rules">
                @foreach ($p['guide'] as $g)<li>{{ $g }}</li>@endforeach
            </ul>
        @else
            <h2 class="tl-h2">দরখাস্ত লেখার নিয়ম</h2>
            <div class="tl-prose"><p>দরখাস্ত বা আবেদনপত্র কোনো পদের মানুষের কাছে কিছু চেয়ে লেখা হয়, তাই এর একটা বাঁধা ধাঁচ আছে। ওপর থেকে নিচে পরপর এই অংশগুলো থাকে। বাংলাদেশ আর পশ্চিমবঙ্গে কয়েকটা কথা আলাদা:</p></div>
            <div class="dk-scroll" role="region" aria-label="দরখাস্তের অংশ, দুই নিয়মে" tabindex="0">
                <table class="dk-table">
                    <thead><tr><th scope="col">অংশ</th><th scope="col">বাংলাদেশ</th><th scope="col">পশ্চিমবঙ্গ</th></tr></thead>
                    <tbody>
                        @foreach ([
                            ['১. প্রাপক', 'বরাবর / প্রধান শিক্ষক / বিদ্যালয়ের নাম / ঠিকানা।', 'মাননীয় প্রধান শিক্ষক মহাশয় সমীপেষু, / বিদ্যালয়ের নাম, / ঠিকানা।'],
                            ['২. বিষয়', 'বিষয়: অসুস্থতার জন্য ছুটির আবেদন।', 'বিষয়: অসুস্থতার জন্য ছুটির আবেদন।'],
                            ['৩. সম্ভাষণ', 'জনাব,', 'মহাশয়,'],
                            ['৪. মূল অংশ', 'বিনীত নিবেদন এই যে, … (কে আপনি, কী হয়েছে)', 'সবিনয় নিবেদন এই যে, … (কে আপনি, কী হয়েছে)'],
                            ['৫. প্রার্থনা', 'অতএব, মহোদয়ের কাছে বিনীত প্রার্থনা, … দিয়ে বাধিত করবেন।', 'অতএব, মহাশয়ের কাছে আমার বিনীত অনুরোধ, … দিয়ে বাধিত করবেন।'],
                            ['৬. বিদায় সম্ভাষণ', 'বিনীত নিবেদক / আপনার একান্ত বাধ্যগত ছাত্র', 'বিনীত / আপনার একান্ত অনুগত ছাত্র'],
                            ['৭. পরিচয়', 'নাম, শ্রেণি, শাখা, রোল', 'নাম, শ্রেণি, বিভাগ, রোল'],
                            ['৮. তারিখ', 'নিচে বাঁ দিকে, “বিনীত নিবেদক”-এর পাশে', 'নিচে বাঁ দিকে, তার নিচে স্থান'],
                        ] as [$part, $bd, $wb])
                            <tr><th scope="row">{{ $part }}</th><td>{{ $bd }}</td><td>{{ $wb }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <h3 class="tl-h3">ভালো দরখাস্তের কয়েকটি কথা</h3>
            <ul class="dk-rules">
                <li>এক দরখাস্তে এক বিষয়। বিষয়ের লাইন পড়েই যেন বোঝা যায় কী চাইছেন।</li>
                <li>কে আপনি, কী হয়েছে, কী চান: এই তিনটে কথা ছোট ছোট বাক্যে। অপ্রয়োজনীয় বর্ণনা বাদ দিন।</li>
                <li>দিন, তারিখ আর সংখ্যা স্পষ্ট লিখুন; দিনের সংখ্যা অঙ্কে ও কথায়, যেমন ৩ (তিন) দিন।</li>
                <li>চলিত ভাষায় লিখুন, সাধু আর চলিত মেশাবেন না। জমা দেওয়ার আগে বানান আর নাম একবার মিলিয়ে নিন।</li>
                <li>কাগজের বাঁ দিকে আর ওপরে-নিচে খানিকটা জায়গা ছাড়ুন; হাতে লিখলে পরিষ্কার অক্ষরে, কাটাকুটি ছাড়া।</li>
            </ul>
            <h3 class="tl-h3">চিঠি লেখার নিয়ম</h3>
            <div class="tl-prose"><p>ব্যক্তিগত চিঠির ধাঁচ আলাদা: ওপরে ডানে স্থান ও তারিখ, তারপর সম্বোধন (“প্রিয় …”, বড়দের “শ্রদ্ধেয় …”), কুশল, মূল কথা, আর শেষে ডানে “ইতি” ও নাম। বিষয় লাগে না। নমুনা দেখুন: <a href="{{ $D::url('bondhuke-chithi') }}" class="font-bold text-sky-night underline">বন্ধুকে চিঠি</a>। মানপত্র আর শোক প্রস্তাবেরও নিজস্ব ধাঁচ আছে, তাদের পাতায় নিয়ম দেওয়া আছে।</p></div>
        @endif

        <h2 class="tl-h2" id="somuna">{{ $p ? 'আরও দরখাস্ত ও চিঠির নমুনা' : 'সব দরখাস্ত ও চিঠির নমুনা' }}</h2>
        @foreach ($byGroup as $g => $list)
            <section class="tl-group dk-list" @if ($loop->first) style="margin-top: 0" @endif>
                <h3 class="tl-group-h">{{ $D::GROUPS[$g] }}</h3>
                <ul class="tl-tiles">
                    @foreach ($list as $s => $x)
                        <li><a href="{{ $D::url($s) }}" class="tl-tile" @if ($s === $purpose) aria-current="page" @endif>
                            <span><b>{{ $x['name'] }} →</b><span>{{ $x['lead'] }}</span></span></a></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
        @if ($p)
            <p class="mt-3"><a href="{{ $D::url() }}" class="tl-next">দরখাস্ত লেখার নিয়ম: সব অংশ, বাংলাদেশ ও পশ্চিমবঙ্গের তফাত →</a></p>
        @endif

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
