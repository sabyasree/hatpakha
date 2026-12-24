{{-- D442: the editor's notes. Each draft sits in a box the owner can change; only an approved note is shown under the piece. --}}
<x-filament-panels::page>
    <style>
        .hp-n-row { border: 1px solid rgba(127,127,127,.22); border-radius: .9rem; padding: 1rem; margin-bottom: .9rem; }
        .hp-n-muted { font-size: .875rem; opacity: .7; }
        .hp-n-box { width: 100%; border: 1px solid rgba(127,127,127,.4); border-radius: .6rem; padding: .6rem .7rem; font-size: 1.05rem; line-height: 1.6; background: transparent; color: inherit; }
        .hp-n-acts { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .6rem; }
    </style>
    <x-filament::section :heading="__('কীভাবে')">
        <p>{{ __('প্রতিটি লেখার নিচে এক-দু লাইনে বলা থাকবে লেখাটি কেন নেওয়া হল। খসড়া তৈরি থাকে; আপনি নিজের ভাষায় বদলে নিন, তারপর "এটাই থাক" টিপুন। আপনি না টিপলে পাঠক কিছুই দেখেন না।') }}</p>
        <p class="hp-n-muted" style="margin-top:.4rem">{{ __('আপনি যত টীকা নিজের মতো করে বদলাবেন, পরের খসড়াগুলো তত আপনার লেখার মতো হবে। নিজে পুরোটা লিখতে চাইলে বাক্সের লেখা মুছে লিখুন।') }}</p>
        @if ($blocked)<p class="hp-n-muted" style="margin-top:.4rem">{{ __('এআই এখন বন্ধ, তাই নতুন খসড়া আসবে না। নিজে লিখে দিতে পারেন: লেখার সম্পাদনা পাতায় "সম্পাদকের টীকা" ঘরে।') }}</p>@endif
        <div class="hp-n-acts"><x-filament::button size="sm" color="gray" wire:click="more" wire:loading.attr="disabled">{{ __('আরও খসড়া আনুন') }}</x-filament::button>
            @if ($worn && ! $blocked)<x-filament::button size="sm" color="warning" outlined wire:click="redoWorn" wire:loading.attr="disabled" wire:confirm="{{ __('একই ছাঁচের টীকাগুলো লেখার নিচ থেকে সরে যাবে, নতুন খসড়া আপনার দেখার জন্য আসবে। করবেন?') }}">{{ __('একই ছাঁচের টীকা নতুন করে লিখুন') }} ({{ \App\Support\Bn::num((string) $worn) }})</x-filament::button>@endif</div>
        @if ($worn)<p class="hp-n-muted" style="margin-top:.4rem">{{ __('অনেক টীকা একই ভাবে লেখা ("…পড়ে থেমে গেলাম")। বোতামটি এক বারে বারোটি পর্যন্ত নতুন করে লেখে; নতুনগুলো আপনি দেখে তবেই পাঠক দেখবেন।') }}</p>@endif
    </x-filament::section>

    <x-filament::section :heading="__('আপনার জন্য অপেক্ষায়')">
        @forelse ($waiting as $p)
            <div class="hp-n-row" wire:key="why-{{ $p->id }}">
                <p><a href="{{ $p->url() }}" target="_blank" rel="noopener"><b>{{ $p->title }}</b></a> <span class="hp-n-muted">· {{ $p->authors->map->publicName()->implode(', ') }} · {{ $p->section?->name_bn }}</span></p>
                <textarea class="hp-n-box" rows="3" maxlength="500" wire:model="text.{{ $p->id }}" aria-label="{{ __('সম্পাদকের টীকা') }}" style="margin-top:.5rem"></textarea>
                <div class="hp-n-acts">
                    <x-filament::button size="sm" wire:click="approve({{ $p->id }})">{{ __('এটাই থাক') }}</x-filament::button>
                    <x-filament::button size="sm" color="gray" outlined wire:click="redo({{ $p->id }})" wire:loading.attr="disabled" wire:target="redo({{ $p->id }})">{{ __('আবার লিখুন') }}</x-filament::button>
                    <x-filament::button size="sm" color="gray" outlined wire:click="skip({{ $p->id }})">{{ __('বাদ দিন') }}</x-filament::button>
                </div>
            </div>
        @empty
            <p class="hp-n-muted">{{ __('এখন কোনো খসড়া অপেক্ষায় নেই।') }}</p>
        @endforelse
    </x-filament::section>

    <x-filament::section :heading="__('যেগুলো দেখানো হচ্ছে')">
        @forelse ($done as $p)
            <div class="hp-n-row" wire:key="done-{{ $p->id }}">
                <p><a href="{{ $p->url() }}" target="_blank" rel="noopener"><b>{{ $p->title }}</b></a> <span class="hp-n-muted">· {{ $p->authors->map->publicName()->implode(', ') }}</span></p>
                <p style="margin-top:.4rem">{{ $p->why_note }}</p>
                <div class="hp-n-acts"><x-filament::button size="xs" color="gray" outlined wire:click="redo({{ $p->id }})" wire:loading.attr="disabled" wire:target="redo({{ $p->id }})" wire:confirm="{{ __('এই টীকাটি নামিয়ে নতুন করে লেখা হবে; নতুনটি আপনি দেখে তবে বসাবেন। করবেন?') }}">{{ __('আবার লিখুন') }}</x-filament::button>
                    <x-filament::button size="xs" color="danger" outlined wire:click="remove({{ $p->id }})" wire:confirm="{{ __('টীকাটি লেখার নিচ থেকে সরাবেন?') }}">{{ __('সরান') }}</x-filament::button></div>
            </div>
        @empty
            <p class="hp-n-muted">{{ __('এখনও কোনো টীকা দেখানো হচ্ছে না।') }}</p>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
