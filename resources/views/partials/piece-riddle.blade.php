{{-- D450 (owner: "make the games engaging, people come back"): the readers are on the pieces, the games were one small
     box on the home page. Under a Bengali piece, today's easy riddle in one compact card: the question and how long the
     answer is, never the answer (it is worth points on the game's page). One tap goes to the game. Taps are counted as
     a total (no person). Not under children's pieces (D101 keeps those short). $post. --}}
@php
    $hpRiddle = ($post->language ?? 'bn') === 'bn' && ! $post->isKids() ? rescue(fn () => \App\Support\WordGame::riddle()['words'][0] ?? null, null, false) : null;
    $hpRiddleN = $hpRiddle ? count(\App\Support\WordGame::letters($hpRiddle['answer'])) : 0;
@endphp
@if ($hpRiddle && filled($hpRiddle['clue']))
    <a href="{{ \App\Support\Url::to('/khela/dhadha') }}" data-piece-riddle data-md-skip class="mt-8 block rounded-2xl border-2 border-navy bg-peach-light p-4 shadow-[3px_3px_0_#13212C] hover:bg-white">
        <span class="flex items-center justify-between gap-3">
            <span class="font-hand text-2xl text-red">আজকের ধাঁধা</span>
            <span class="flex gap-1" aria-hidden="true">@for ($i = 0; $i < min(8, $hpRiddleN); $i++)<span class="h-7 w-7 rounded-lg border-2 border-dashed border-navy bg-white"></span>@endfor</span>
        </span>
        <span class="mt-2 block font-serif text-xl font-bold leading-relaxed">{{ $hpRiddle['clue'] }}</span>
        <span class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <span class="text-base text-ink2">উত্তর {{ \App\Support\Bn::num((string) $hpRiddleN) }} অক্ষরের। রোজ একটা নতুন ধাঁধা।</span>
            <span class="inline-flex h-11 items-center rounded-full bg-red px-5 font-bold text-white">উত্তর দিন →</span>
        </span>
    </a>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">document.querySelector('[data-piece-riddle]').addEventListener('click', function () { if (!navigator.sendBeacon || window.hpBot || window.hpStaff) return; var d = new FormData(); d.append('g', 'piece'); d.append('e', 'tap'); d.append('m', document.body.hasAttribute('data-member') ? '1' : '0'); navigator.sendBeacon('/khela/count', d); });</script>
@endif
