{{-- D487 (UX reviews, decision 4): the doors the phone's bottom bar has no tab for, on top of the "আরও" sheet: জানুন ও শিখুন,
     বানিয়ে ছাপুন, ছোটদের and English. A tile opens its own short list in place (<details>: works without JavaScript, the
     browser says "expanded"; one open at a time where the browser knows name=""); the list ends with the door's hub.
     Links from App\Support\DoorsMenu, so the sheet and the computer's panels never disagree. --}}
@php
    $dtDoors = collect(\App\Support\Doors::list())->keyBy('key');
    $dtCaret = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>';
    $dtEnglish = array_values(array_filter([
        \App\Support\DoorsMenu::liveFlags()['english'] ? ['English writing: poems, stories, essays', \App\Support\EnglishMenu::englishHome()] : null,
        ['Free printables', \App\Support\Printables::url()],
        \App\Support\EnglishMenu::live(\App\Support\EnglishMenu::KIDS_HOME) ? ['Kids printables', \App\Support\KidsHub::url()] : null,
        \App\Support\EnglishMenu::live('/'.\App\Support\ColoringPages::HUB) ? ['Coloring pages', \App\Support\ColoringPages::url()] : null,
        ['Learn Bengali', \App\Support\Url::to('/janun/learn-bengali/english')],
        ['Tagore\'s Gitanjali', \App\Support\Gitanjali::url()],
    ]));
@endphp
<div class="dn-tiles" data-door-tiles>
    @foreach (['learn', 'make', 'kids'] as $dtKey)
        @php($dt = $dtDoors[$dtKey])
        <details class="dn-tile" name="more-doors" data-door-tile="{{ $dtKey }}">
            <summary><span class="dn-tile-name">{{ __($dt['name']) }}{!! $dtCaret !!}</span><span class="dn-tile-line">{{ __($dt['line']) }}</span></summary>
            <div class="dn-tile-body">
                @foreach (\App\Support\DoorsMenu::groups($dtKey) as [$dtHead, $dtLinks])
                    <p @if (preg_match('/^[\x20-\x7e]+$/', $dtHead)) lang="en" @endif>{{ __($dtHead) }}</p>
                    <ul aria-label="{{ __($dtHead) }}">
                        @foreach ($dtLinks as [$dtText, $dtHref, $dtLang])
                            <li><a href="{{ $dtHref }}" @if ($dtLang === 'en') lang="en" @endif>{{ $dtLang === 'en' ? $dtText : __($dtText) }}</a></li>
                        @endforeach
                    </ul>
                @endforeach
                <a href="{{ $dt['url'] }}" class="dn-tile-all">{{ __('সব দেখুন') }}: {{ __($dt['name']) }} →</a>
            </div>
        </details>
    @endforeach
    <details class="dn-tile" name="more-doors" data-door-tile="english" lang="en">
        <summary><span class="dn-tile-name">English{!! $dtCaret !!}</span><span class="dn-tile-line">Reading, printables, Learn Bengali</span></summary>
        <div class="dn-tile-body">
            <ul aria-label="English">
                @foreach ($dtEnglish as [$dtText, $dtHref])
                    <li><a href="{{ $dtHref }}">{{ $dtText }}</a></li>
                @endforeach
            </ul>
            <a href="{{ \App\Support\Url::to('/explore') }}" class="dn-tile-all">What is on Hatpakha →</a>
        </div>
    </details>
</div>
