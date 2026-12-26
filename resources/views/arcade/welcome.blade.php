{{-- D494 (PLAN 4, point 7), made slim on 2026-12-25 (three UX reviews): a one-time word for players who were here
     before the খেলাঘর opened: ONE line of paper with a close mark (56px at most on a 390px phone), never a popup and
     never above a game: on an older game's page it stands BELOW the game, on the games home and the board under the
     tabs (or where that page puts it). Shown for Arcade::WELCOME_DAYS days from the opening day (ARCADE_OPENED in
     config/arcade.php; empty = not shown), only to someone who really played before that day (arcade.marks: this
     browser's older marks dated before the opening, or the account's scores); closed once, it never comes back:
     remembered in the browser and, signed in, on the account (users.arcade_welcomed_at, D495), so it stays closed on
     the player's other devices. Nothing is e-mailed or pushed about the opening.
     "নতুন কী দেখুন" lands on #notun of the games home: the row of new games (the hub's own anchor). --}}
@include('arcade.marks')
@once
@if (\App\Support\Arcade::welcoming() && count(\App\Support\Arcade::playable()) > 0 && ! auth()->user()?->arcade_welcomed_at)
    {{-- its own few rules, written here: the site's stylesheet must not change for the arcade (the size test) --}}
    <style>
        .hp-arc-wl { display: none; align-items: stretch; margin: 1rem 0 0; min-height: 44px; max-height: 56px; overflow: hidden; border: 2px solid var(--color-navy); border-radius: 16px; background: #fff; font-size: 14px; font-weight: 700; line-height: 1.25; }
        .hp-arc-wl.is-top { margin: -0.25rem 0 1rem; }
        .hp-arc-wl.is-on { display: flex; }
        .hp-arc-wl a { display: flex; flex: 1; align-items: center; padding: 4px 4px 4px 12px; }
        .hp-arc-wl a u { white-space: nowrap; color: var(--color-sky-night); }
        .hp-arc-wl button { display: flex; flex: none; width: 44px; align-items: center; justify-content: center; border-left: 2px solid var(--color-rule); font-size: 18px; }
        /* D507: on the smallest phones tighter lines, so the three lines keep to 56px there too (it was 61px at 320) */
        @media (max-width: 359px) { .hp-arc-wl { font-size: 13px; line-height: 1.2; } .hp-arc-wl a { padding: 2px 4px 2px 10px; } }
    </style>
    <div class="hp-arc-wl {{ ($arcWelcomeTop ?? false) ? 'is-top' : '' }}" data-arc-welcome role="note">
        <a href="{{ \App\Support\Url::to('/khela/aaj') }}#notun" data-arc-welcome-go>
            <span>খেলাঘর খুলেছে। আপনার খেলা, পয়েন্ট আর খেতাব আগের মতোই আছে। <u>নতুন কী দেখুন →</u></span>
        </a>
        <button type="button" data-arc-welcome-x aria-label="বন্ধ করুন"><span aria-hidden="true">✕</span></button>
    </div>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var box = document.querySelector('[data-arc-welcome]'), s;
        try { s = localStorage; if (s.getItem('hp.arc.welcome')) return; } catch (e) { return; }
        // only someone who played before the opening day (this browser's older marks, or the account's scores)
        if (!window.hpArc || !window.hpArc.before) return;
        box.classList.add('is-on');
        var done = function () {
            try { s.setItem('hp.arc.welcome', '1'); } catch (e) { /* private window */ }
            @auth
            fetch(@json(route('arcade.welcomed')), { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json' } }).catch(function () {});
            @endauth
        };
        box.querySelector('[data-arc-welcome-x]').addEventListener('click', function () { done(); box.remove(); });
        box.querySelector('[data-arc-welcome-go]').addEventListener('click', done);
    })();
    </script>
@endif
@endonce
