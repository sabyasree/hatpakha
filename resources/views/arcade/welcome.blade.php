{{-- D494 (PLAN 4, point 7): a one-time word for players who were here before the খেলাঘর opened: a paper strip, never
     a popup, on the games home and on each older game's page for 14 days from the release day (ARCADE_OPENED in
     config/arcade.php; empty = not shown). Shown only in a browser that holds an older game's own marks; closed once,
     it never comes back: remembered in the browser and, signed in, on the account too (users.arcade_welcomed_at, D495),
     so it stays closed on the player's other devices. Nothing is e-mailed or pushed about the opening. --}}
@php
    $arcOpened = (string) config('arcade.opened');
    $arcWelcome = $arcOpened !== '' && now('Asia/Kolkata')->toDateString() <= \Illuminate\Support\Carbon::parse($arcOpened)->addDays(13)->toDateString();
    $arcNewCount = count(\App\Support\Arcade::playable());
@endphp
@if ($arcWelcome && $arcNewCount > 0 && ! auth()->user()?->arcade_welcomed_at)
    <div class="mb-4 hidden rounded-2xl border-2 border-navy bg-white px-4 py-3" data-arc-welcome role="note">
        <p class="font-bold">খেলাঘর খুলেছে: আপনার রোজের খেলা আগের জায়গাতেই আছে, সঙ্গে {{ \App\Support\Bn::num((string) $arcNewCount) }}টি নতুন খেলা। আপনার পয়েন্ট, ধারা আর খেতাব যেমন ছিল তেমনই আছে।</p>
        <p class="mt-2 flex flex-wrap gap-2 text-[15px] font-bold">
            <a href="{{ \App\Support\Url::to('/khela/aaj') }}#ajker-khela" class="flex min-h-11 items-center rounded-full bg-red px-4 text-white" data-arc-welcome-go>আমার খেলায় যান</a>
            <a href="{{ \App\Support\Url::to('/khela/aaj') }}#shob-khela" class="flex min-h-11 items-center rounded-full border-2 border-navy px-4" data-arc-welcome-go>নতুন কী দেখুন</a>
            <button type="button" class="flex min-h-11 items-center px-3 underline" data-arc-welcome-x>বন্ধ করুন</button>
        </p>
    </div>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var box = document.querySelector('[data-arc-welcome]'), s;
        try { s = localStorage; if (s.getItem('hp.arc.welcome')) return; } catch (e) { return; }
        // a returning player: this browser holds an older game's marks (or is signed in to an account that has played)
        var old = ['hp-khela', 'hp-jobdo', 'hp-probad', 'hp-jal', 'hp.firstlines'].some(function (k) { return s.getItem(k) !== null; }) || {{ auth()->check() && \Illuminate\Support\Facades\DB::table('game_scores')->where('user_id', auth()->id())->exists() ? 'true' : 'false' }};
        if (!old) return;
        box.classList.remove('hidden');
        var done = function () {
            try { s.setItem('hp.arc.welcome', '1'); } catch (e) { /* private window */ }
            @auth
            fetch(@json(route('arcade.welcomed')), { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json' } }).catch(function () {});
            @endauth
        };
        box.querySelector('[data-arc-welcome-x]').addEventListener('click', function () { done(); box.remove(); });
        [].forEach.call(box.querySelectorAll('[data-arc-welcome-go]'), function (a) { a.addEventListener('click', done); });
    })();
    </script>
@endif
