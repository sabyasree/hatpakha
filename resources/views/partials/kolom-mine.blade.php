{{-- D472 (owner, 2026-12-23: a writer sent two entries, saw nothing and asked where they went): a signed-in person sees
     their own entries of the last weeks on /kolom, with where each stands. Only the sender sees this; a guest's entry
     is shown back once, on the thank-you card (an address shared by a household is not a person). --}}
@php
    $mine = auth()->check()
        ? \App\Models\ReaderEntry::where('user_id', auth()->id())->where('created_at', '>=', now()->subDays(21))->with('prompt')->latest('id')->limit(12)->get()->filter(fn ($e) => $e->prompt)
        : collect();
@endphp
@if ($mine->isNotEmpty())
    <section id="amar-lekha" class="mt-8 scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-5" aria-labelledby="kolom-mine-h">
        <h2 id="kolom-mine-h" class="font-serif text-2xl font-extrabold">আপনার পাঠানো লেখা</h2>
        <p class="mt-1 text-base text-ink2">এগুলো শুধু আপনি দেখছেন। বাছাই করা লেখা {{ \App\Support\Kolom::RESULT_WHEN }} এই পাতায় ছাপা হয়।</p>
        <ul class="mt-4 space-y-3">
            @foreach ($mine as $e)
                <li class="rounded-2xl border border-rule bg-paper p-4">
                    <p class="text-sm font-bold text-ink2">{{ $e->prompt->title }}</p>
                    <p class="mt-1 whitespace-pre-line font-serif text-lg leading-relaxed">“{{ $e->body }}”</p>
                    @if ($e->status === 'picked' && $e->prompt->status === 'published')
                        <p class="mt-2 font-bold text-red">বাছাই হয়েছে। <a class="underline underline-offset-4" href="{{ $e->url() }}">ছাপা লেখাটি দেখুন</a></p>
                    @elseif ($e->prompt->status === 'published')
                        <p class="mt-2 text-base text-ink2">এ বারের বাছাইয়ে আসেনি। পরের সপ্তাহে আবার লিখুন।</p>
                    @else
                        <p class="mt-2 inline-block rounded-full bg-sky-tint px-3 py-1 text-base font-bold">পেয়েছি · {{ \App\Support\Kolom::RESULT_WHEN }} ফল</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
