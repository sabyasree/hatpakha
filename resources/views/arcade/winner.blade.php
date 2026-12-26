{{-- D495: a winner's own page (/khela/bijoyi/{token}/): a card like a certificate, to keep and to share. Never indexed.
     Needs $w (ArcadeStage::winner), $mine (the winner is the one looking), $url. The card is drawn again on a canvas
     in the browser for the picture (our fonts shape Bengali); the winner's own browser sends it once as the page's
     share picture, as a certificate's is. --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    $shareText = $mine ? 'হাতপাখার খেলাঘরে আমি '.$w['title'].'! '.$w['when'].' '.$w['line'] : $w['name'].' হাতপাখার খেলাঘরে '.$w['title'].'। '.$w['when'].' '.$w['line'];
    $card = ['name' => $w['name'], 'title' => $w['title'], 'when' => $w['when'], 'line' => $w['line'], 'place' => $w['place'], 'top' => 'খেলাঘর · হাতপাখা', 'address' => 'hatpakha.com/khela'];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('game')">
    @push('head')
        @vite('resources/css/arcade.css')
    @endpush
    <section class="hp-kg-page hp-kg-winner pb-12 pt-6" data-winner>
        <p><a href="{{ Url::to('/khela/board') }}" class="inline-flex min-h-11 items-center gap-1 rounded-full border-2 border-navy bg-white px-4 font-bold"><span aria-hidden="true">←</span> সেরাদের তালিকা</a></p>
        <p class="mt-3 font-hand text-2xl text-red">{{ $mine ? 'অভিনন্দন! এই পাতাটা আপনার' : 'বিজয়ীর পাতা' }}</p>
        <h1 class="sr-only">{{ $w['name'] }}: {{ $w['title'] }}</h1>
        <div class="hp-win-card" data-winner-card>
            <div class="hp-win-in">
                <svg viewBox="0 0 120 64" class="hp-win-fan" aria-hidden="true" focusable="false">
                    @for ($k = 0; $k < 12; $k++)
                        @php [$a, $b] = [M_PI + M_PI * $k / 12, M_PI + M_PI * ($k + 1) / 12]; @endphp
                        <path d="M60 62L{{ round(60 + 56 * cos($a), 1) }} {{ round(62 + 56 * sin($a), 1) }}A56 56 0 0 1 {{ round(60 + 56 * cos($b), 1) }} {{ round(62 + 56 * sin($b), 1) }}Z" fill="{{ $k % 2 ? '#F08D90' : '#CB1B32' }}"/>
                    @endfor
                    <circle cx="60" cy="62" r="17" fill="#EFC08D"/>
                </svg>
                <p class="hp-win-top">খেলাঘর · হাতপাখা</p>
                <p class="hp-win-title">{{ $w['title'] }}</p>
                <p class="hp-win-name">{{ $w['name'] }}</p>
                <p class="hp-win-line">{{ $w['when'] }}<br>{{ $w['line'] }}</p>
                <img src="{{ asset('images/logo-wordmark.png') }}" alt="Hatpakha" width="150" height="40" class="hp-win-logo" loading="lazy">
                <span class="hp-win-seal" aria-hidden="true">খেলাঘর<br>সেরা · {{ Bn::num((string) $w['place']) }}</span>
            </div>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <button type="button" class="flex min-h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-4 text-lg font-bold shadow-[3px_3px_0_#13212C]" data-winner-save>ছবি নামান</button>
            <button type="button" class="flex min-h-14 items-center justify-center rounded-full bg-red px-4 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]" data-winner-share>শেয়ার করুন</button>
        </div>
        <p class="mt-3 flex flex-wrap gap-2 text-[15px] font-bold" data-winner-links>
            <a href="{{ \App\Support\ShareTags::whatsapp($shareText."\n".$url, 'game') }}" target="_blank" rel="noopener" class="flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4">WhatsApp</a>
            <a href="{{ \App\Support\ShareTags::facebook($url) }}" target="_blank" rel="noopener" class="flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4">Facebook</a>
            <button type="button" class="flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4" data-winner-copy>লিঙ্ক কপি করুন</button>
        </p>
        <p class="mt-2 min-h-6 font-bold" role="status" data-winner-msg></p>
        @if ($mine)
            <p class="mt-2 text-ink2">এই পাতার ঠিকানা শুধু আপনার জানা। শেয়ার করলে তবেই অন্যরা দেখবেন; সার্চ ইঞ্জিনে পাতাটি ওঠে না। নাম দেখাতে না চাইলে <a href="{{ Url::to('/account/settings') }}#games" class="font-bold underline">সেটিংস</a>-এ তালিকা থেকে নাম লুকোন: পাতাটিও তখন বন্ধ হয়ে যায়।</p>
        @else
            <div class="mt-6 rounded-3xl border-2 border-navy bg-sky-tint p-4">
                <p class="text-lg font-bold">পরের সপ্তাহে এই জায়গায় আপনার নাম উঠতে পারে।</p>
                <a href="{{ Url::to('/khela/aaj') }}" class="mt-3 flex h-14 items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">খেলাঘরে খেলুন</a>
            </div>
        @endif
        <canvas width="1200" height="630" class="hidden" data-winner-canvas></canvas>
    </section>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var d = @json($card, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG), url = @json($url), text = @json($shareText, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG), tg = function (t) { return window.hpTag ? window.hpTag(t) : t; };
        var root = document.querySelector('[data-winner]'), cv = root.querySelector('[data-winner-canvas]'), msg = root.querySelector('[data-winner-msg]');
        var W = 1200, H = 630, F = '"Anek Bangla", "Noto Sans Bengali", sans-serif', HAND = '"Galada", "Anek Bangla", cursive', SERIF = '"Noto Serif Bengali", serif';
        var drawn = null;
        var draw = function () {
            if (drawn) return drawn;
            return drawn = (document.fonts && document.fonts.load ? Promise.all(['800 60px "Anek Bangla"', '400 60px "Galada"', '700 40px "Noto Serif Bengali"'].map(function (f) { return document.fonts.load(f, d.name + d.title + d.line); })).catch(function () {}) : Promise.resolve()).then(function () {
                var c = cv.getContext('2d'), fit = function (t, font, size, max, min) { do { c.font = font.replace('#', size); size -= 3; } while (c.measureText(t).width > max && size > min); };
                c.fillStyle = '#FFFBF4'; c.fillRect(0, 0, W, H);
                c.strokeStyle = '#13212C'; c.lineWidth = 8; c.strokeRect(14, 14, W - 28, H - 28);
                c.strokeStyle = '#EFC08D'; c.lineWidth = 4; c.strokeRect(34, 34, W - 68, H - 68);
                c.setLineDash([8, 7]); c.lineWidth = 2; c.strokeStyle = '#CB1B32'; c.strokeRect(46, 46, W - 92, H - 92); c.setLineDash([]);
                var cx = W / 2, cy = 168, R = 96;
                for (var k = 0; k < 12; k++) { c.beginPath(); c.moveTo(cx, cy); c.arc(cx, cy, R, Math.PI + Math.PI * k / 12, Math.PI + Math.PI * (k + 1) / 12); c.closePath(); c.fillStyle = k % 2 ? '#F08D90' : '#CB1B32'; c.fill(); }
                c.beginPath(); c.arc(cx, cy, 30, Math.PI, 0); c.closePath(); c.fillStyle = '#EFC08D'; c.fill();
                c.textAlign = 'center'; c.textBaseline = 'alphabetic';
                c.fillStyle = '#13212C'; c.font = '700 28px ' + F; c.fillText(d.top, cx, 212);
                c.fillStyle = '#CB1B32'; fit(d.title, '400 #px ' + HAND, 76, W - 240, 40); c.fillText(d.title, cx, 292);
                c.fillStyle = '#13212C'; fit(d.name, '800 #px ' + F, 104, W - 260, 48); c.fillText(d.name, cx, 400);
                c.fillRect(cx - 240, 424, 480, 3);
                c.font = '500 30px ' + SERIF; c.fillText(d.when, cx, 474);
                fit(d.line, '500 #px ' + SERIF, 30, W - 200, 20); c.fillText(d.line, cx, 518);
                c.fillStyle = '#2DAAE2'; c.font = '800 34px ' + F; c.fillText(d.address, cx, 572);
                // the seal
                c.save(); c.translate(W - 170, H - 150); c.rotate(-0.2); c.strokeStyle = '#CB1B32'; c.lineWidth = 4; c.beginPath(); c.arc(0, 0, 62, 0, Math.PI * 2); c.stroke();
                c.setLineDash([5, 5]); c.lineWidth = 2; c.beginPath(); c.arc(0, 0, 52, 0, Math.PI * 2); c.stroke(); c.setLineDash([]);
                c.fillStyle = '#CB1B32'; c.font = '800 24px ' + F; c.fillText('খেলাঘর', 0, -4); c.fillText('সেরা', 0, 26); c.restore();
            });
        };
        var blob = function () { return draw().then(function () { return new Promise(function (r) { cv.toBlob(r, 'image/png'); }); }); };
        root.querySelector('[data-winner-save]').addEventListener('click', function () {
            blob().then(function (b) { var a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = 'hatpakha-bijoyi.png'; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000); msg.textContent = 'ছবি নামানো হল ✓'; });
        });
        root.querySelector('[data-winner-share]').addEventListener('click', function () {
            blob().then(function (b) {
                var f = new File([b], 'hatpakha-bijoyi.png', { type: 'image/png' });
                if (navigator.canShare && navigator.canShare({ files: [f] })) return navigator.share({ files: [f], text: tg(text + '\n' + url) });
                if (navigator.share) return navigator.share({ text: tg(text), url: url });
                msg.textContent = 'নিচের WhatsApp বা Facebook বোতামে শেয়ার করুন।';
            }).catch(function () { /* the sheet was closed */ });
        });
        root.querySelector('[data-winner-copy]').addEventListener('click', function () {
            (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(function () { msg.textContent = 'লিঙ্ক কপি হয়েছে ✓'; }, function () { msg.textContent = url; });
        });
        @if ($mine && ! $seo->image)
        // the winner's own browser draws the page's share picture once (as a certificate's picture is made)
        var send = function () { draw().then(function () {
            fetch(@json(route('arcade.winner.picture', ['token' => $w['token']])), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' }, body: JSON.stringify({ png: cv.toDataURL('image/png') }) }).catch(function () {});
        }); };
        if ('requestIdleCallback' in window) requestIdleCallback(send, { timeout: 4000 }); else setTimeout(send, 1500);
        @endif
    })();
    </script>
</x-layouts.app>
