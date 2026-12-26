{{-- D420: লেখকের আড্ডা in the desk: what waits, the newest talk, who is shut out, and the one switch. Logo palette only. --}}
<x-filament-panels::page>
    <style>
        .hp-a-box { border: 1px solid rgba(127,127,127,.25); border-radius: 1rem; padding: 1rem 1.1rem; }
        .hp-a-post { border: 1px solid rgba(127,127,127,.25); border-radius: .8rem; padding: .8rem; margin-top: .7rem; }
        .hp-a-btn { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0 .9rem; border-radius: 999px; font-weight: 700; border: 2px solid #13212C; background: #fff; color: #13212C; cursor: pointer; }
        .hp-a-red { background: #CB1B32; border-color: #CB1B32; color: #fff; }
        .hp-a-tools { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .6rem; }
        .hp-a-badge { display: inline-block; font-size: .78rem; font-weight: 700; padding: .15rem .6rem; border-radius: 999px; background: #FBEBD8; color: #13212C; }
        .hp-a-body { white-space: pre-line; overflow-wrap: anywhere; margin-top: .4rem; font-size: 1.05rem; }
        .hp-a-quiet { opacity: .75; font-size: .9rem; }
    </style>

    {{-- D453: the open room and the desk's own jobs there --}}
    <div class="hp-a-box">
        <h2 style="font-size:1.2rem;font-weight:700">{{ __('হাতপাখা আড্ডা (সবার খোলা ঘর)') }}</h2>
        <p style="margin-top:.3rem">{{ __('সবাই পড়তে পারেন, সাইন ইন করা পাঠক লিখতে পারেন। প্রতিটি কথা প্রকাশের আগে এআই পড়ে; সন্দেহ হলে নিচে আপনার জন্য থাকে। ডেস্কের নিজের কথায় সব সময় “ডেস্ক · স্বয়ংক্রিয়” লেখা থাকে।') }}</p>
        <p class="hp-a-quiet" style="margin-top:.4rem">{{ __('এখন খোলা আড্ডায়: পাঠকদের :postsটি কথা, :people জন লিখেছেন।', ['posts' => \App\Support\Bn::num((string) $open['posts']), 'people' => \App\Support\Bn::num((string) $open['people'])]) }}
            <a href="{{ \App\Support\Url::to('/adda') }}" target="_blank" style="text-decoration:underline;font-weight:700">{{ __('খোলা আড্ডা দেখুন') }}</a></p>
        @foreach ($jobs as $key => [$name, $what, $on])
            <div class="hp-a-post" wire:key="j-{{ $key }}">
                <p><strong>{{ __($name) }}</strong> <span class="hp-a-badge">{{ $on ? __('চালু') : __('বন্ধ') }}</span></p>
                <p class="hp-a-quiet">{{ __($what) }}</p>
                <div class="hp-a-tools"><button type="button" class="hp-a-btn" wire:click="toggleJob('{{ $key }}')" wire:confirm="{{ $on ? __('এই কাজটি নিজে থেকে হওয়া বন্ধ করবেন?') : __('এই কাজটি নিজে থেকে হতে দেবেন?') }}">{{ $on ? __('বন্ধ করুন') : __('চালু করুন') }}</button></div>
            </div>
        @endforeach
        <div class="hp-a-post">
            <p><strong>{{ __('লেখকের সঙ্গে প্রশ্নোত্তর') }}</strong></p>
            <p class="hp-a-quiet">{{ __('কোনো লেখক পাঠকদের প্রশ্নের উত্তর দিতে রাজি হলে তাঁর নাম আর দু-এক লাইন লিখুন। কথাটি আড্ডার সবার উপরে এক সপ্তাহ থাকবে। লেখকের সম্মতি আগে নিয়ে নিন।') }}</p>
            <input type="text" wire:model="hourWriter" maxlength="80" placeholder="{{ __('লেখকের নাম') }}" style="margin-top:.5rem;width:100%;border:1px solid rgba(127,127,127,.5);border-radius:.6rem;padding:.5rem .7rem;color:#13212C;background:#fff">
            <textarea wire:model="hourWords" rows="2" maxlength="400" placeholder="{{ __('পাঠকদের জন্য দু-এক লাইন: কবে উত্তর দেবেন, কী নিয়ে প্রশ্ন করা যায়') }}" style="margin-top:.5rem;width:100%;border:1px solid rgba(127,127,127,.5);border-radius:.6rem;padding:.5rem .7rem;color:#13212C;background:#fff"></textarea>
            <div class="hp-a-tools"><button type="button" class="hp-a-btn hp-a-red" wire:click="openHour" wire:confirm="{{ __('কথাটি লেখকের নাম সহ সবার জন্য খোলা আড্ডার একদম উপরে এক সপ্তাহ থাকবে। খুলবেন?') }}">{{ __('আড্ডায় খুলুন') }}</button></div>
        </div>
    </div>

    <div class="hp-a-box">
        <p>{{ __('লেখকের আড্ডা শুধু প্রকাশিত লেখকদের ঘর। প্রতিটি লেখা এআই পড়ে: পরিষ্কার ভালো হলে নিজে থেকে ওঠে, সন্দেহ হলে বা লিংক, ফোন নম্বর, ই-মেল থাকলে এখানে আপনার জন্য থাকে।') }}</p>
        <p class="hp-a-quiet" style="margin-top:.4rem">{{ __('এখন আড্ডায়: :postsটি কথা, :repliesটি উত্তর; :writers জন লেখক লিখেছেন।', ['posts' => \App\Support\Bn::num((string) $counts['posts']), 'replies' => \App\Support\Bn::num((string) $counts['replies']), 'writers' => \App\Support\Bn::num((string) $counts['writers'])]) }}
            <a href="{{ \App\Support\Url::to('/adda/lekhok') }}" target="_blank" style="text-decoration:underline;font-weight:700">{{ __('আড্ডা খুলুন') }}</a></p>
        <div class="hp-a-tools">
            <span class="hp-a-badge">{{ $auto ? __('চালু: পরিষ্কার ভালো লেখা নিজে থেকে ওঠে') : __('বন্ধ: প্রতিটি লেখা আপনি দেখে ছাড়েন') }}</span>
            <button type="button" class="hp-a-btn" wire:click="toggleAuto" wire:confirm="{{ $auto ? __('এখন থেকে প্রতিটি লেখা আপনি দেখে তুলবেন। বন্ধ করবেন?') : __('পরিষ্কার ভালো লেখা আপনাকে না দেখিয়েই আড্ডায় উঠবে। চালু করবেন?') }}">{{ $auto ? __('বন্ধ করুন (সব লেখা আমি দেখব)') : __('চালু করুন (ভালো লেখা নিজে উঠুক)') }}</button>
        </div>
    </div>

    <div class="hp-a-box">
        <h2 style="font-size:1.2rem;font-weight:700">{{ __('আপনার দেখার অপেক্ষায়') }} ({{ \App\Support\Bn::num((string) $waiting->count()) }})</h2>
        @forelse ($waiting as $p)
            <div class="hp-a-post" wire:key="w-{{ $p->id }}">
                <p><strong>{{ $p->user_id ? ($people[$p->user_id]['name'] ?? '') : \App\Support\OpenAdda::DESK }}</strong> <span class="hp-a-badge">{{ $p->room === 'khola' ? __('খোলা আড্ডা') : __('লেখকের ঘর') }}</span> <span class="hp-a-quiet">· {{ \App\Support\WritersRoom::ago($p->created_at) }} · {{ $p->parent_id ? __('উত্তর') : __(\App\Support\WritersRoom::TOPICS[$p->topic] ?? 'আলাপ') }}</span>
                    <span class="hp-a-badge">{{ $p->status === 'held' ? ($p->reason ?: __('আটকে আছে')) : __('সদস্য জানিয়েছেন').' ('.\App\Support\Bn::num((string) $p->reports).')' }}</span></p>
                @if ($p->parent)<p class="hp-a-quiet" style="margin-top:.3rem">{{ __('যে কথার উত্তরে:') }} “{{ \Illuminate\Support\Str::limit($p->parent->body, 120) }}”</p>@endif
                <p class="hp-a-body">{{ $p->body }}</p>
                <div class="hp-a-tools">
                    <button type="button" class="hp-a-btn hp-a-red" wire:click="showPost({{ $p->id }})">{{ __('ঠিক আছে, দেখান') }}</button>
                    <button type="button" class="hp-a-btn" wire:click="removePost({{ $p->id }})" wire:confirm="{{ __('লেখাটা আড্ডা থেকে সরাবেন?') }}">{{ __('সরিয়ে দিন') }}</button>
                    <button type="button" class="hp-a-btn" wire:click="block({{ (int) $p->user_id }})" wire:confirm="{{ __('এই লেখক আর আড্ডায় ঢুকতে পারবেন না। পরে আবার খুলে দেওয়া যায়।') }}">{{ __('এই লেখকের জন্য আড্ডা বন্ধ করুন') }}</button>
                </div>
            </div>
        @empty
            <p style="margin-top:.5rem">{{ __('কিছু অপেক্ষায় নেই।') }}</p>
        @endforelse
    </div>

    <div class="hp-a-box">
        <h2 style="font-size:1.2rem;font-weight:700">{{ __('আড্ডার নতুন লেখা') }}</h2>
        @forelse ($recent as $p)
            <div class="hp-a-post" wire:key="r-{{ $p->id }}">
                <p><strong>{{ $p->user_id ? ($people[$p->user_id]['name'] ?? '') : \App\Support\OpenAdda::DESK }}</strong> <span class="hp-a-badge">{{ $p->room === 'khola' ? __('খোলা আড্ডা') : __('লেখকের ঘর') }}</span> <span class="hp-a-quiet">· {{ \App\Support\WritersRoom::ago($p->created_at) }} · {{ $p->parent_id ? __('উত্তর') : __(\App\Support\WritersRoom::TOPICS[$p->topic] ?? 'আলাপ') }}</span></p>
                <p class="hp-a-body">{{ $p->body }}</p>
                <div class="hp-a-tools">
                    <a class="hp-a-btn" href="{{ $p->url() }}" target="_blank">{{ __('আড্ডায় দেখুন') }}</a>
                    <button type="button" class="hp-a-btn" wire:click="removePost({{ $p->id }})" wire:confirm="{{ __('লেখাটা আড্ডা থেকে সরাবেন?') }}">{{ __('সরিয়ে দিন') }}</button>
                </div>
            </div>
        @empty
            <p style="margin-top:.5rem">{{ __('আড্ডায় এখনও কেউ লেখেননি।') }}</p>
        @endforelse
    </div>

    @if ($blocked->isNotEmpty())
        <div class="hp-a-box">
            <h2 style="font-size:1.2rem;font-weight:700">{{ __('যাঁদের জন্য আড্ডা বন্ধ') }}</h2>
            @foreach ($blocked as $u)
                <div class="hp-a-post" wire:key="b-{{ $u->id }}">
                    <p><strong>{{ $people[$u->id]['name'] ?? $u->name }}</strong></p>
                    <div class="hp-a-tools"><button type="button" class="hp-a-btn" wire:click="block({{ $u->id }}, false)">{{ __('আবার খুলে দিন') }}</button></div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
