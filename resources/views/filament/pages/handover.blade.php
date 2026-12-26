{{-- D208: the jobs handed to the AI team. Switches, what is about to go (with a stop), what was held and why, what was done. Logo palette only. --}}
@php
    use App\Support\Bn;
    use App\Filament\Resources\Posts\PostResource;
    $when = fn ($t) => Bn::num($t->copy()->timezone('Asia/Kolkata')->format('d/m, H:i'));
    $box = 'border:1px solid rgba(127,127,127,.25);border-radius:1rem;padding:1rem 1.1rem';
    $did = ['handover.fixes' => __('ছোট সংশোধন বসানো হলো'), 'handover.cover' => __('প্রচ্ছদের ছবি বসানো হলো'), 'handover.comment' => __('মন্তব্য প্রকাশ হলো'),
        'handover.letter' => __('পাঠকদের চিঠি পাঠানো শুরু হলো'), 'handover.monthly' => __('মাসের ছোট কাজ হলো'), 'handover.published' => __('লেখা মনোনীত হলো'),
        'handover.episode' => __('ধারাবাহিকের পর্ব প্রকাশের দিন পেল'), 'handover.serial_planned' => __('পরের ধারাবাহিকের পরিকল্পনা তৈরি হলো'), 'handover.serial_finished' => __('একটি ধারাবাহিক শেষ হলো'),
        'handover.episode_painted' => __('ধারাবাহিকের পর্বের ছবি আঁকানো হলো'), 'handover.serial_poster' => __('ধারাবাহিকের পোস্টার আঁকানো হলো'), 'handover.episode_mended' => __('পর্বের ভুল সারানো হলো'), 'handover.case_planned' => __('পরের কেসের পরিকল্পনা তৈরি হলো'), 'handover.case_finished' => __('একটি কেস শেষ হলো'),
        'handover.publish_stopped' => __('আপনি একটি লেখা থামালেন'), 'handover.letter_stopped' => __('আপনি চিঠি থামালেন'), 'handover.switch' => __('সুইচ বদলানো হলো')];
@endphp
<x-filament-panels::page>
    <style>
        .hp-sw-wrap { display: inline-flex; align-items: center; gap: .5rem; white-space: nowrap; }
        .hp-sw-word { font-weight: 700; font-size: .9rem; }
        .hp-sw { position: relative; width: 2.75rem; height: 1.5rem; border-radius: 999px; border: 0; cursor: pointer; background: rgba(19,33,44,.28); transition: background .15s; flex: none; }
        .hp-sw > span { position: absolute; top: .15rem; inset-inline-start: .15rem; width: 1.2rem; height: 1.2rem; border-radius: 50%; background: #fff; transition: transform .15s; box-shadow: 0 1px 2px rgba(19,33,44,.4); }
        .hp-sw[aria-checked="true"] { background: #13212C; }
        .hp-sw[aria-checked="true"] > span { transform: translateX(1.25rem); }
        [dir="rtl"] .hp-sw[aria-checked="true"] > span { transform: translateX(-1.25rem); }
        .dark .hp-sw[aria-checked="true"] { background: #2DAAE2; }
        .hp-sw-list { display: grid; gap: 0; }
        .hp-sw-list > div { display: flex; flex-wrap: wrap; gap: .25rem .75rem; align-items: baseline; justify-content: space-between; padding: .45rem 0; border-top: 1px solid rgba(127,127,127,.2); }
    </style>
    <p style="max-width:52rem">{{ __('এই কাজগুলো এআই দল নিজে থেকে করে। প্রতিটি আলাদা করে বন্ধ করা যায়। লেখা বাতিল করা, লেখককে বদল করতে বলা, সম্পাদকীয়, লেখকদের ধারাবাহিক আর নকলের সতর্কতা আগের মতোই আপনার হাতে।') }}</p>

    <p style="font-size:.9rem;opacity:.8">{{ __('শেষ কাজ হয়েছে:') }} {{ $ranAt ? $when($ranAt) : __('এখনও হয়নি') }}
        @if ($ranAt && $ranAt->lt(now()->subMinutes(45)))<strong style="color:#CB1B32"> · {{ __('অনেকক্ষণ চলেনি; সাইটের নির্ধারিত কাজ (cron) চলছে কি না দেখুন।') }}</strong>@endif</p>
    @foreach ($flags as $f)
        <div style="border:2px solid #CB1B32;border-radius:1rem;padding:.75rem 1rem">
            <strong style="color:#CB1B32">{{ $f->title }}</strong>
            @foreach ((array) ($f->payload['errors'] ?? []) as $e)<div style="font-size:.92rem">{{ $e }}</div>@endforeach
        </div>
    @endforeach

    <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fill,minmax(19rem,1fr))">
        @foreach ($jobs as $key => $j)
            <div style="{{ $box }}">
                <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:center">
                    <strong style="font-size:1.05rem">{{ __($j['name']) }}</strong>
                    {{-- D515: a real switch, with its state in words beside it; it still asks before it changes. Off is grey, not red: off is not an alarm. --}}
                    <span class="hp-sw-wrap"><span class="hp-sw-word">{{ $j['on'] ? __('চালু') : __('বন্ধ') }}</span>
                        <button type="button" role="switch" aria-checked="{{ $j['on'] ? 'true' : 'false' }}" class="hp-sw" data-switch="{{ $key }}" aria-label="{{ __($j['name']) }}" wire:click="toggle('{{ $key }}')"
                            wire:confirm="{{ $j['on'] ? __('এই কাজটি নিজে থেকে হওয়া বন্ধ করবেন?') : __('এই কাজটি নিজে থেকে হতে দেবেন?') }}"><span></span></button></span>
                </div>
                <p style="margin:.4rem 0 0;opacity:.8;font-size:.9rem">{{ __($j['what']) }}</p>
            </div>
        @endforeach
    </div>

    {{-- Part D: notes to writers and readers that go by themselves. Each is off until the owner switches it on. --}}
    <x-filament::section :heading="__('পাঠক ও লেখককে নিজে থেকে যাওয়া খবর')" :description="__('এগুলো তৈরি আছে, কিন্তু বন্ধ। আপনি চালু করলে তবেই যাবে, আর চালু করার পরের ঘটনার খবরই যাবে; পুরনো কিছুর নয়।')">
        <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fill,minmax(19rem,1fr))" data-handover-notes>
            @foreach ($notes as $key => $j)
                <div style="{{ $box }}">
                    <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:center">
                        <strong style="font-size:1.05rem">{{ __($j['name']) }}</strong>
                        <span class="hp-sw-wrap"><span class="hp-sw-word">{{ $j['on'] ? __('চালু') : __('বন্ধ') }}</span>
                            <button type="button" role="switch" aria-checked="{{ $j['on'] ? 'true' : 'false' }}" class="hp-sw" data-switch="note-{{ $key }}" aria-label="{{ __($j['name']) }}" wire:click="toggleNote('{{ $key }}')"
                                wire:confirm="{{ $j['on'] ? __('এই খবর নিজে থেকে যাওয়া বন্ধ করবেন?') : __('এই খবর নিজে থেকে যেতে দেবেন?') }}"><span></span></button></span>
                    </div>
                    <p style="margin:.4rem 0 0;opacity:.8;font-size:.9rem">{{ __($j['what']) }}</p>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section :heading="__('নিজে থেকে মনোনীত হতে চলেছে')" :description="__('সময় হলে পরের ফাঁকা তারিখে প্রকাশের জন্য বসবে, লেখক ই-মেল পাবেন। থামালে লেখাটি আপনার জন্য অপেক্ষা করবে।')">
        @forelse ($going as $p)
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;justify-content:space-between;padding:.45rem 0;border-top:1px solid rgba(127,127,127,.2)">
                <span><a href="{{ PostResource::getUrl('edit', ['record' => $p]) }}" style="font-weight:700;text-decoration:underline">{{ $p->title }}</a>
                    <span style="opacity:.75"> · {{ $p->authors->first()?->publicName() }} · {{ __('মান') }} {{ Bn::num((string) ($p->latestAiReview?->report['quality_score'] ?? '')) }}</span></span>
                <span style="white-space:nowrap">{{ $when($p->auto_publish_at) }}
                    <x-filament::button size="xs" color="danger" outlined wire:click="stopPiece({{ $p->id }})">{{ __('থামান') }}</x-filament::button></span>
            </div>
        @empty
            <p style="opacity:.7">{{ __('এখন কিছু নেই।') }}</p>
        @endforelse
    </x-filament::section>

    <x-filament::section :heading="__('আপনার জন্য রাখা হয়েছে')" :description="__('এই লেখাগুলো নিজে থেকে প্রকাশ হবে না। কারণ পাশে লেখা আছে; খুলে দেখে আপনি ঠিক করবেন।')">
        @forelse ($held as $r)
            <div style="padding:.45rem 0;border-top:1px solid rgba(127,127,127,.2)">
                <a href="{{ PostResource::getUrl('edit', ['record' => $r['post']]) }}" style="font-weight:700;text-decoration:underline">{{ $r['post']->title }}</a>
                <span style="opacity:.75"> · {{ $r['post']->authors->first()?->publicName() }}</span>
                <div style="color:#CB1B32;font-weight:600">{{ $r['why'] }}</div>
            </div>
        @empty
            <p style="opacity:.7">{{ __('এখন কিছু নেই।') }}</p>
        @endforelse
    </x-filament::section>

    @if ($letters->isNotEmpty())
        <x-filament::section :heading="__('চিঠি নিজে থেকে যাবে')">
            @foreach ($letters as $n)
                <div style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;justify-content:space-between;padding:.45rem 0">
                    <a href="{{ \App\Filament\Resources\Newsletters\NewsletterResource::getUrl('edit', ['record' => $n]) }}" style="font-weight:700;text-decoration:underline">{{ $n->subject }}</a>
                    <span style="white-space:nowrap">{{ $when($n->auto_send_at) }}
                        <x-filament::button size="xs" color="danger" outlined wire:click="stopLetter({{ $n->id }})">{{ __('থামান') }}</x-filament::button></span>
                </div>
            @endforeach
        </x-filament::section>
    @endif

    {{-- D515: the switches that live on other pages, read-only, each with the way to its page --}}
    @if ($others)
        <x-filament::section :heading="__('অন্য পাতার সুইচ')" :description="__('এগুলো এখান থেকে বদলানো যায় না; প্রতিটি নিজের পাতায় আছে। পাতার নাম টিপলে সেখানে পৌঁছবেন।')" collapsible>
            <div class="hp-sw-list" data-other-switches>
                @foreach ($others as $o)
                    <div><span><strong>{{ __($o['name']) }}</strong> <span style="opacity:.75">· <a href="{{ $o['url'] }}" style="text-decoration:underline">{{ \App\Filament\Support\DeskMenu::text($o['page']) }}</a></span></span>
                        <span style="font-weight:700;{{ $o['on'] ? '' : 'opacity:.7' }}">{{ $o['on'] ? __('চালু') : __('বন্ধ') }}</span></div>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    <x-filament::section :heading="__('যা নিজে থেকে হয়েছে')" collapsible>
        @forelse ($log as $l)
            <div style="padding:.3rem 0;border-top:1px solid rgba(127,127,127,.15);font-size:.92rem">
                <span style="opacity:.7">{{ $when($l->created_at) }}</span> · {{ $did[$l->action] ?? $l->action }}
                @if ($l->subject instanceof \App\Models\Post) · <a href="{{ PostResource::getUrl('edit', ['record' => $l->subject]) }}" style="text-decoration:underline">{{ $l->subject->title }}</a>@endif
            </div>
        @empty
            <p style="opacity:.7">{{ __('এখনও কিছু হয়নি।') }}</p>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
