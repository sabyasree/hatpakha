{{-- D507: an older daily game, finished today by this signed-in member in ANOTHER browser (or before the browser's
     store was cleared). The game's own state lives in the browser, so the page used to show the first question again
     as if nothing had been played (the points were never given twice: the first result of the day stands). The server
     knows the day's result (game_scores): this card says so and takes the board's place; the game's script is not
     started. Where this browser has the finished game itself, the game shows its own richer result and this card
     stays hidden. A guest never gets this card: a guest's games are known to the browser only.
     $key: the game's name in game_scores · $store: its key in localStorage · $id: what its store calls today
     (the date; the quiz's id) · $attr: the attribute its script looks for on the section · $hide: what to take away
     · $name, $slug (for the shared link) · $days: the days a result counts for (the quiz: its week). --}}
@php
    $keptUser = empty($practice) && empty($locked) ? auth()->user() : null;
    $keptDays = $days ?? [$id];
    $keptPoints = $keptUser ? \Illuminate\Support\Facades\DB::table('game_scores')->where('user_id', $keptUser->id)->where('game', $key)->whereIn('day', $keptDays)->orderByDesc('day')->value('points') : null;
@endphp
@if ($keptPoints !== null)
    @php
        $keptShare = \App\Http\Controllers\GameController::shareFor($slug, $keptDays[0] === $id ? $id : now('Asia/Kolkata')->toDateString());
        $keptText = 'হাতপাখা '.$name."\n".'আজ আমার '.\App\Support\Bn::num((string) $keptPoints).' পয়েন্ট'."\n".$keptShare['familyLine'].' '.($shareUrl ?? $keptShare['dayUrl']);
        $keptTotal = \App\Support\GameScores::today($keptUser)['total'];
    @endphp
    <div data-game-kept data-kept="{{ $key }}" data-kept-store="{{ $store }}" data-kept-id="{{ $id }}" data-kept-attr="{{ $attr }}" data-kept-hide="{{ $hide }}" hidden class="mt-5 rounded-3xl border-2 border-navy bg-peach-light p-5 shadow-[4px_4px_0_#13212C]">
        <p class="font-hand text-3xl text-red">{{ $week ?? false ? 'এ সপ্তাহেরটা হয়ে গেছে' : 'আজকেরটা হয়ে গেছে' }}</p>
        <p class="mt-1 text-2xl font-extrabold" data-kept-points>{{ \App\Support\Bn::num((string) $keptPoints) }} পয়েন্ট</p>
        <p class="mt-2 font-bold">আপনার ফল খাতায় উঠে আছে। আজ মোট {{ \App\Support\Bn::num((string) $keptTotal) }} পয়েন্ট।</p>
        <p class="mt-1 text-ink2">খেলাটা অন্য ফোন বা কম্পিউটারে খেলেছিলেন, তাই উত্তরগুলো এখানে নেই। {{ $week ?? false ? 'সপ্তাহে' : 'দিনে' }} একবারই পয়েন্ট ওঠে।</p>
        <div class="mt-4 grid gap-2">
            <button type="button" data-kept-share data-text="{{ $keptText }}" class="flex h-12 items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">বন্ধুদের দেখান</button>
            <a href="{{ \App\Support\ShareTags::whatsapp($keptText, 'game') }}" target="_blank" rel="noopener" class="flex h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-6 font-bold">WhatsApp-এ পাঠান</a>
        </div>
        <p class="mt-2 min-h-5 text-center text-sm font-semibold text-sky-night" role="status" data-kept-msg></p>
        <p class="mt-4 font-bold">{{ $week ?? false ? 'নতুন কুইজ আসবে রবিবার।' : 'নতুন খেলা আসবে রাত বারোটায় (ভারতের সময়)।' }}</p>
        <a href="{{ \App\Support\Url::to('/khela/aaj') }}" class="mt-3 flex h-12 items-center justify-center rounded-full bg-navy px-5 font-bold text-white">আজকের অন্য খেলা খেলুন</a>
        <a href="{{ \App\Support\Url::to('/khela/purono') }}" class="mt-3 inline-flex min-h-11 items-center font-bold text-sky-night underline">পুরোনো দিনের খেলা (অনুশীলন, পয়েন্ট ছাড়া) →</a>
    </div>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var card = document.currentScript.previousElementSibling, d = card.dataset, st = null, id = d.keptId;
        try { st = JSON.parse(localStorage.getItem(d.keptStore)); } catch (e) { st = null; }
        var day = st && typeof st.day === 'object' && st.day ? st.day : {};
        // this browser has the finished game itself: the game draws its own result
        if (st && ((st.ended === true && st.date === id) || (st.end && st.date === id) || ((day.date === id || day.id === id) && day.end))) return;
        var root = card.closest('section');
        root.removeAttribute(d.keptAttr);                     // the game's script finds no board to start
        root.querySelectorAll(d.keptHide).forEach(function (n) { n.hidden = true; });
        card.hidden = false;
        var share = card.querySelector('[data-kept-share]'), msg = card.querySelector('[data-kept-msg]');
        share.addEventListener('click', function () {
            var t = window.hpTag ? window.hpTag(share.dataset.text) : share.dataset.text;   // D520
            if (navigator.share) { navigator.share({ text: t }).catch(function () { /* closed */ }); return; }
            navigator.clipboard.writeText(t).then(function () { msg.textContent = 'কপি হয়েছে। যেখানে খুশি পেস্ট করুন।'; }, function () { msg.textContent = 'কপি করা গেল না। WhatsApp-এর বোতামটা ব্যবহার করুন।'; });
        });
    })();
    </script>
@endif
