{{-- D169: one tap to the other language. The current page comes back in it.
     UX review 2026-12-22: the switch is shown only where it changes something. A page that is always drawn in English
     (D460) gets a plain link to the Bengali magazine instead (the switch only came back to the same English page); a
     guest on a Bengali page gets a plain link to the English pages (owner, 2026-12-22: guests' public pages stay Bengali,
     so the switch did nothing they could see). Signed-in people on Bengali pages, and everyone on the sign-in, register
     and account pages, keep the real switch. --}}
@php
    $toEn = app()->getLocale() !== 'en';
    $back = '/'.ltrim(request()->path(), '/').(request()->path() === '/' ? '' : '/').(request()->getQueryString() ? '?'.request()->getQueryString() : '');
    $back = preg_replace('#/+#', '/', $back);
    $lsOwn = request()->is(...\App\Http\Middleware\SiteLocale::OWN_PAGES);
    $lsPlain = match (true) {
        $lsOwn => null,
        (bool) ($hpEnglish ?? false) => [url('/').'/', 'বাংলা পত্রিকা', 'bn'],
        ! auth()->check() => [\App\Support\EnglishMenu::englishHome(), 'English pages', 'en'],
        default => null,
    };
    $lsClass = $class ?? 'inline-flex min-h-11 items-center gap-1.5 rounded-full border-2 border-navy bg-white px-4 text-sm font-bold hover:bg-peach-light';
    $lsGlobe = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/></svg>';
@endphp
@if ($lsPlain)
<a href="{{ $lsPlain[0] }}" lang="{{ $lsPlain[2] }}" data-lang-link class="{{ $lsClass }}">
    {!! $lsGlobe !!}
    {{ $lsPlain[1] }}
</a>
@else
{{-- nofollow: the switch is no page; robots.txt keeps crawlers out (D263), nofollow keeps Google from listing it unread (Search Console, 2026-12-08) --}}
<a href="{{ url('/language/'.($toEn ? 'en' : 'bn')) }}/?back={{ rawurlencode($back) }}" rel="nofollow" @if ($toEn) lang="en" @else lang="bn" @endif
    class="{{ $lsClass }}">
    {!! $lsGlobe !!}
    {{ $toEn ? 'English' : 'বাংলা' }}
</a>
@endif
