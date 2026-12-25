{{-- Part D: "আপনি শেষ আসার পর", for a signed-in reader on /aaj/ and in the library only (never the home page: D288 keeps
     that the same for everyone). New pieces and episodes from the writers and serials they follow, and replies to
     their comments, since their last visit (App\Support\Visits). Nothing new, or a first visit: nothing is drawn. --}}
@php
    $slNews = auth()->check() ? rescue(fn () => \App\Support\Visits::news(auth()->user()), null, false) : null;
@endphp
@if ($slNews)
    <section class="{{ $class ?? 'mt-6' }} rounded-2xl border-2 border-navy bg-sky-tint p-4" aria-labelledby="since-h" data-since-last>
        <h2 id="since-h" class="font-display text-2xl font-extrabold text-navy">{{ __('আপনি শেষ আসার পর') }}</h2>
        <p class="text-sm text-navy">{{ \App\Support\Visits::ago($slNews['since']) }}</p>
        <ul class="mt-2 divide-y divide-rule rounded-xl bg-white px-3">
            @foreach ($slNews['posts'] as $p)
                <li><a href="{{ $p->url() }}" class="flex min-h-14 items-center justify-between gap-3 py-2">
                    <span class="min-w-0"><span class="block text-sm font-bold text-ink2">{{ $p->serial_id && $p->serial ? __('নতুন পর্ব').' · '.$p->serial->title : __('নতুন লেখা').' · '.($p->authors->first()?->publicName() ?? '') }}</span>
                        <span class="block font-serif text-lg font-bold leading-snug text-navy">{{ $p->title }}</span></span><span aria-hidden="true" class="flex-none text-navy">→</span></a></li>
            @endforeach
            @foreach ($slNews['replies'] as $c)
                <li><a href="{{ $c->post->url() }}#comment-{{ $c->id }}" class="flex min-h-14 items-center justify-between gap-3 py-2">
                    <span class="min-w-0"><span class="block text-sm font-bold text-ink2">{{ __('আপনার মতামতে উত্তর') }} · {{ $c->author_name }}</span>
                        <span class="block font-serif text-lg font-bold leading-snug text-navy">{{ $c->post->title }}</span></span><span aria-hidden="true" class="flex-none text-navy">→</span></a></li>
            @endforeach
        </ul>
    </section>
@endif
