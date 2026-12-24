{{-- D369 (owner, after a UX review): the reading toolbar. On a phone, while the reader is inside the text, it takes the
     bottom bar's place (resources/js/app.js swaps them; it hides while scrolling down, comes back on a small scroll up,
     never covers an ad, and gives way to the bottom bar again at "সমাপ্ত"). Every action also exists in the page itself. --}}
@php
    $rcA = app()->isLocale('en') ? 'A' : 'অ';   // D485: the sample letter of the text-size buttons
    $sizes = ['0' => [__('স্বাভাবিক'), 'text-base'], '1' => [__('বড়'), 'text-xl'], '2' => [__('আরও বড়'), 'text-2xl']];
    $hasAudio = $post->audio_path && $post->audio_status === 'approved';
    $btn = 'flex h-16 flex-col items-center justify-center gap-0.5 font-bold';
    $svg = fn (string $d) => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
@endphp
<div id="read-bar-panel" data-read-bar-panel hidden class="fixed inset-x-3 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-40 rounded-2xl border-2 border-navy bg-white p-3 text-navy shadow-[4px_4px_0_#13212C] md:hidden">
    <p id="read-bar-size" class="text-sm font-bold text-ink2">{{ __('লেখার মাপ') }}</p>
    <div class="mt-1 grid grid-cols-3 gap-1.5" role="group" aria-labelledby="read-bar-size">
        @foreach ($sizes as $v => [$label, $sz])
            <button type="button" data-read-size-set="{{ $v }}" aria-pressed="{{ (string) $v === '0' ? 'true' : 'false' }}"
                class="flex min-h-14 flex-col items-center justify-center gap-0.5 rounded-xl border-2 border-navy px-1 font-bold aria-pressed:bg-navy aria-pressed:text-white">
                <span class="{{ $sz }} font-serif leading-none" aria-hidden="true">{{ $rcA }}</span><span class="text-xs">{{ $label }}</span></button>
        @endforeach
    </div>
    <button type="button" data-read-night-set="toggle" aria-pressed="false"
        class="mt-2 flex min-h-12 w-full items-center gap-2 rounded-xl border-2 border-navy px-3 font-bold aria-pressed:bg-navy aria-pressed:text-white">
        {!! $svg('<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/>') !!}<span>{{ __('রাতের পাতা') }}</span></button>
</div>
<nav aria-label="{{ __('পড়ার সুবিধা') }}" data-read-bar inert data-minutes="{{ (int) $post->reading_minutes }}" data-title="{{ $post->title }}" @guest data-guest @endguest
    class="fixed inset-x-0 bottom-0 z-40 grid translate-y-full grid-cols-5 border-t-2 border-navy bg-paper pb-[env(safe-area-inset-bottom)] text-[13px] transition-transform duration-200 ease-out motion-reduce:transition-none md:hidden">
    <a href="{{ $backTo[1] }}" data-back data-parent-url="{{ $backTo[1] }}" class="{{ $btn }}">
        {!! $svg('<path d="M15 5l-7 7 7 7"/>') !!}<span>{{ __('ফিরুন') }}</span><span data-read-left class="-mt-0.5 text-[10px] font-semibold text-ink2"></span>
    </a>
    <button type="button" data-read-bar-size-open aria-expanded="false" aria-controls="read-bar-panel" class="{{ $btn }}">
        <span class="font-serif text-xl leading-6" aria-hidden="true">{{ $rcA }}<span class="text-sm">{{ $rcA }}</span></span><span>{{ __('অক্ষর') }}</span>
    </button>
    @if ($hasAudio)
        <button type="button" data-read-audio class="{{ $btn }}" data-play="{{ __('শুনুন') }}" data-pause="{{ __('থামান') }}">
            {!! $svg('<path d="M8 5v14l11-7z"/>') !!}<span data-read-audio-label>{{ __('শুনুন') }}</span>
        </button>
    @else
        <a href="#reactions" class="{{ $btn }}">{!! $svg('<path d="M4 5h16v11H9l-5 4z"/>') !!}<span>{{ __('মতামত') }}</span></a>
    @endif
    @auth
        <form method="POST" action="{{ route('save', $post) }}" data-toggle="save" class="contents">@csrf
            <button class="{{ $btn }} aria-pressed:text-red" aria-pressed="{{ $saved ? 'true' : 'false' }}" data-on="{{ __('✓ রাখা আছে') }}" data-off="{{ __('পরে পড়ব') }}">{!! $svg('<path d="M6 3h12v18l-6-4-6 4z"/>') !!}<span data-label>{{ $saved ? __('✓ রাখা আছে') : __('পরে পড়ব') }}</span></button>
        </form>
    @else
        <a href="{{ \App\Support\Url::to('/login') }}?next={{ rawurlencode(parse_url($post->url(), PHP_URL_PATH)) }}" class="{{ $btn }}">{!! $svg('<path d="M6 3h12v18l-6-4-6 4z"/>') !!}<span>{{ __('পরে পড়ব') }}</span></a>
    @endauth
    <a href="{{ $waShare }}" data-share="{{ $post->url() }}" data-share-title="{{ $post->title }}" data-share-text="{{ $post->share_text }}" rel="noopener" target="_blank" class="{{ $btn }}">
        {!! $svg('<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/>') !!}<span>{{ __('শেয়ার') }}</span>
    </a>
</nav>
