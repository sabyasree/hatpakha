{{-- D469: the e-mail form of the parents-and-teachers list (App\Support\PrintablesList). Posts to /printables/list/:
     hidden spam trap and the invisible Turnstile check exactly as the magazine's form; the token of a cached guest page
     is replaced when the visitor touches the form (resources/js/app.js). No name is asked, and nothing about a child.
     Needs $plKind ('pack' | 'card' | 'gate'), $plLang; optional $plCategory (a coloring pack) or $plPackId (a tracing or
     worksheet pack, D471), $plButton, $plId, $plToken. --}}
@php
    $plBn = $plLang === 'bn';
    $plId = $plId ?? 'pl-'.$plKind;
    $plQuiet = $plQuiet ?? false;   // D480: the box before a print is answered on the page: it never carries another form's error or address
    $plError = $plQuiet ? null : $errors->printables->first('email');
    $plPath = '/'.trim(request()->getPathInfo(), '/');
    $plPath = ($plPathAs ?? null) ?: ($plPath === '/' ? '/' : $plPath.'/');   // D491: a print page files the address under the page it belongs to
    $plAll = \App\Support\PrintablesList::forAll($plLang);   // D485: a Bengali tool for everyone, not only parents and teachers
@endphp
<form method="POST" action="{{ \App\Support\Url::to('/printables/list') }}" class="pl-form" data-pl-form="{{ $plKind }}">
    {{-- The card is shown by script only, and the script fetches the visitor's own token before any form is sent
         (app.js, hpFreshToken): so the card carries no token in the page, which is the same for every guest. --}}
    @if ($plToken ?? $plKind === 'pack')@csrf @else<input type="hidden" name="_token" value="" autocomplete="off">@endif
    <input type="hidden" name="kind" value="{{ $plKind }}">
    <input type="hidden" name="lang" value="{{ $plLang }}">
    <input type="hidden" name="path" value="{{ $plPath }}">
    @if ($plCategory ?? null)<input type="hidden" name="category" value="{{ $plCategory }}">@endif
    @if ($plPackId ?? null)<input type="hidden" name="pack" value="{{ $plPackId }}">@endif
    <label class="pl-label" for="{{ $plId }}-email">{{ $plBn ? 'আপনার ই-মেল' : 'Your e-mail' }} <span>{{ $plAll ? \App\Support\PrintablesList::FOR_ALL['who'] : ($plBn ? 'অভিভাবক ও শিক্ষকদের জন্য (১৮+)' : 'For parents and teachers (18+)') }}</span></label>
    <div class="pl-row">
        <input id="{{ $plId }}-email" name="email" type="email" required maxlength="190" autocomplete="email" value="{{ $plQuiet ? '' : old('email') }}" placeholder="name@example.com"
            autocapitalize="off" spellcheck="false"
            class="pl-input" @if ($plError) aria-invalid="true" aria-describedby="{{ $plId }}-error" @endif>
        <button class="pl-send">{{ $plButton ?? ($plBn ? 'লিংক পাঠান' : 'E-mail me the link') }}</button>
    </div>
    @if ($plError)<p id="{{ $plId }}-error" class="pl-error" role="alert">{{ $plError }}</p>@endif
    @unless ($plAll)
    <fieldset class="pl-role">
        <legend>{{ $plBn ? 'আমি (না বললেও চলে)' : 'I am a (optional)' }}</legend>
        <label><input type="radio" name="role" value="parent" @checked(! $plQuiet && old('role') === 'parent')> {{ $plBn ? 'অভিভাবক' : 'Parent' }}</label>
        <label><input type="radio" name="role" value="teacher" @checked(! $plQuiet && old('role') === 'teacher')> {{ $plBn ? 'শিক্ষক' : 'Teacher' }}</label>
    </fieldset>
    @endunless
    <div class="hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <x-turnstile action="newsletter" class="mt-2" :lazy="true" appearance="interaction-only" />
    <p class="pl-consent">{{ \App\Support\PrintablesList::consent($plLang, $plKind) }}
        <a href="{{ \App\Support\Url::to('/privacy-policy') }}">{{ $plBn ? 'গোপনীয়তা নীতি' : 'Privacy policy' }}</a></p>
</form>
