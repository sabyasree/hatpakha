{{-- D473–D477: টাকা-পয়সা: everything about money on one page. Admins only. Amounts in rupees with the desk's numerals,
     dates in India time, status as a small coloured mark (logo palette only). --}}
@php
    $n = fn ($v) => \App\Support\Bn::num((string) $v);
    $rs = fn (int $paise) => $n(\App\Support\Payments::rupees($paise));
    $day = fn ($at) => $at ? \App\Support\Bn::date($at).', '.$n($at->timezone('Asia/Kolkata')->format('H:i')) : '';
    $kinds = \App\Support\Lang::t(\App\Models\Payment::KINDS);
    $payStatus = \App\Support\Lang::t(\App\Models\Payment::STATUS);
    $subStatus = \App\Support\Lang::t(\App\Models\Supporter::STATUS);
    $sources = \App\Support\Lang::t(\App\Support\AdFree::SOURCES);
    $mark = ['paid' => 'ok', 'active' => 'ok', 'created' => 'wait', 'failed' => 'bad', 'halted' => 'bad', 'refunded' => 'off', 'cancelled' => 'off'];
    $monthAll = array_sum(array_column($totals, 'month'));
    $allAll = array_sum(array_column($totals, 'all'));
    $what = function ($p) use ($bookings) {
        return match ($p->kind) {
            'sponsor' => ($bookings[$p->ref_id] ?? __('স্পনসর')).' · '.__(\App\Support\Sponsors::PLACES[$p->item]['name'] ?? ''),
            'bundle' => \App\Support\Bundles::BUNDLES[$p->item]['name'] ?? (string) $p->item,
            'supporter' => __('মাসিক সাহায্য'),
            'adfree' => $p->item === 'year' ? __('বিজ্ঞাপন ছাড়া, এক বছর') : __('বিজ্ঞাপন ছাড়া, এক মাস'),
            default => '',
        };
    };
    $link = fn ($p) => match ($p->kind) {
        'sponsor' => \App\Filament\Pages\SponsorDesk::getUrl().'#b'.$p->ref_id,
        'bundle' => '#bundles',
        'supporter' => '#supporters',
        'adfree' => '#adfree',
        default => null,
    };
@endphp
<x-filament-panels::page>
    <style>
        .hp-m-cards { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(11.5rem, 1fr)); }
        .hp-m-card { border: 1px solid rgba(127,127,127,.22); border-radius: .9rem; padding: .9rem 1rem; }
        .hp-m-card b { display: block; font-size: 1.6rem; line-height: 1.25; }
        .hp-m-card small { display: block; opacity: .75; font-size: .85rem; margin-top: .15rem; }
        .hp-m-need { border: 2px solid #CB1B32; }
        .hp-m-muted { font-size: .875rem; opacity: .75; }
        .hp-m-table { width: 100%; border-collapse: collapse; font-size: .92rem; }
        .hp-m-table th, .hp-m-table td { text-align: start; padding: .5rem .5rem; border-bottom: 1px solid rgba(127,127,127,.18); vertical-align: top; }
        .hp-m-table td.num, .hp-m-table th.num { text-align: end; white-space: nowrap; }
        .hp-m-scroll { overflow-x: auto; }
        .hp-m-scroll > .hp-m-table { min-width: 44rem; }
        .hp-m-table td.hp-m-code:first-child { white-space: nowrap; word-break: normal; }
        .hp-m-cards > .hp-m-need { order: -1; }
        .hp-m-mark { display: inline-block; border-radius: 999px; padding: .1rem .6rem; font-size: .8rem; font-weight: 700; white-space: nowrap; }
        .hp-m-ok { background: #13212C; color: #FFFFFF; }
        .hp-m-wait { background: #FBEBD8; color: #13212C; }
        .hp-m-bad { background: #CB1B32; color: #FFFFFF; }
        .hp-m-off { background: #E8DCCB; color: #13212C; }
        .hp-m-row { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .hp-m-input { border: 1px solid rgba(127,127,127,.5); border-radius: .5rem; padding: .45rem .7rem; min-height: 2.5rem; background: transparent; color: inherit; }
        .hp-m-code { font-family: ui-monospace, monospace; font-size: .85rem; word-break: break-all; }
        .hp-m-line { display: flex; justify-content: space-between; gap: .75rem; padding: .15rem 0; }
    </style>

    @unless ($on && $hook)
        <x-filament::section :heading="$on ? __('আর একটি সেটিং বাকি') : __('টাকা নেওয়া এখনও চালু হয়নি')">
            <p>{{ $on ? __('টাকা নেওয়া চলছে, কিন্তু Razorpay-এর খবর (ওয়েবহুক) যাচাইয়ের গোপন শব্দটি এখনও দেওয়া নেই। সেটি ছাড়া মাসিক টাকা কাটার খবর আর ফেরতের খবর এখানে পৌঁছবে না।') : __('Razorpay-এর চাবি ENV_FILE-এ না দেওয়া পর্যন্ত সাইটের কোথাও টাকা নেওয়ার কোনো বোতাম দেখানো হয় না।') }}</p>
            <p style="margin-top:.5rem"><strong>{{ __('ENV_FILE-এ যা যোগ করতে হবে:') }}</strong></p>
            <ul style="margin:.25rem 0 0 1.25rem; list-style: disc">
                @foreach ($missing as $name)<li class="hp-m-code">{{ $name }}=</li>@endforeach
            </ul>
            <p class="hp-m-muted" style="margin-top:.5rem">{{ __('মানে ফাঁক থাকলে দুই পাশে ডবল কোট দিন (NAME="Two Words")।') }}</p>
        </x-filament::section>
    @endunless

    <x-filament::section :heading="__('এক নজরে')">
        <div class="hp-m-cards">
            <div class="hp-m-card"><b>{{ $rs($monthAll) }}</b>{{ __('এ মাসে এসেছে') }}<small>{{ $n(array_sum(array_column($totals, 'month_n'))) }} {{ __('টি পেমেন্ট') }}</small></div>
            <div class="hp-m-card"><b>{{ $rs($allAll) }}</b>{{ __('এ পর্যন্ত মোট') }}<small>{{ $n(array_sum(array_column($totals, 'all_n'))) }} {{ __('টি পেমেন্ট') }}</small></div>
            <div class="hp-m-card"><b>{{ $rs($refunds['paise']) }}</b>{{ __('ফেরত দেওয়া হয়েছে') }}<small>{{ $n($refunds['n']) }} {{ __('টি পেমেন্ট; উপরের মোটে ধরা নেই') }}</small></div>
            <div class="hp-m-card {{ array_sum($needs) ? 'hp-m-need' : '' }}">
                <b>{{ $n(array_sum($needs)) }}</b>{{ __('আপনাকে দেখতে হবে') }}
                <small>
                    @if ($needs['sponsors'])<a href="{{ \App\Filament\Pages\SponsorDesk::getUrl() }}" style="text-decoration:underline">{{ $n($needs['sponsors']) }} {{ __('টি স্পনসর বুকিং অপেক্ষায়') }}</a><br>@endif
                    @if ($needs['halted'])<a href="#supporters" style="text-decoration:underline">{{ $n($needs['halted']) }} {{ __('টি মাসিক পেমেন্ট কাটা যাচ্ছে না') }}</a><br>@endif
                    @if ($needs['late'])<a href="{{ \App\Filament\Pages\SponsorDesk::getUrl() }}" style="text-decoration:underline">{{ $n($needs['late']) }} {{ __('টি স্পনসর বুকিংয়ের টাকা দেরিতে এসেছে') }}</a><br>@endif
                    @if ($needs['stuck']){{ $n($needs['stuck']) }} {{ __('টি পেমেন্টে টাকা এসেছে, কিন্তু যা কেনা হয়েছিল তা দেওয়া যায়নি') }}<br>@endif
                    @if ($needs['partial']){{ $n($needs['partial']) }} {{ __('টি পেমেন্টের কিছু টাকা Razorpay থেকে ফেরত গেছে') }}@endif
                    @unless (array_sum($needs)){{ __('এখন কিছু নেই') }}@endunless
                </small>
            </div>
        </div>
        <div class="hp-m-cards" style="margin-top:.75rem">
            @foreach ($totals as $kind => $t)
                <div class="hp-m-card">
                    <span class="hp-m-muted">{{ $kinds[$kind] ?? $kind }}</span>
                    <div class="hp-m-line"><span>{{ __('এ মাসে') }}</span><strong>{{ $rs($t['month']) }} <span class="hp-m-muted">({{ $n($t['month_n']) }})</span></strong></div>
                    <div class="hp-m-line"><span>{{ __('মোট') }}</span><strong>{{ $rs($t['all']) }} <span class="hp-m-muted">({{ $n($t['all_n']) }})</span></strong></div>
                </div>
            @endforeach
        </div>
        <div class="hp-m-cards" style="margin-top:.75rem">
            <div class="hp-m-card">
                <span class="hp-m-muted">{{ __('মাসিক সাহায্য চলছে') }}: <strong>{{ $n($supportersActive) }}</strong> {{ __('জন') }}</span>
                @forelse ($tiers as $paise => $count)
                    <div class="hp-m-line"><span>{{ $rs((int) $paise) }} {{ __('মাসে') }}</span><strong>{{ $n($count) }} {{ __('জন') }}</strong></div>
                @empty
                    <div class="hp-m-muted">{{ __('প্রথম মাসিক সহায়ক এলে এখানে দেখা যাবে।') }}</div>
                @endforelse
            </div>
            <div class="hp-m-card">
                <span class="hp-m-muted">{{ __('বিজ্ঞাপন ছাড়া পড়ছেন') }}: <strong>{{ $n(array_sum($adFree)) }}</strong> {{ __('জন') }}</span>
                @foreach ($adFree as $source => $count)
                    <div class="hp-m-line"><span>{{ $sources[$source] ?? $source }}</span><strong>{{ $n($count) }} {{ __('জন') }}</strong></div>
                @endforeach
            </div>
        </div>
        @if ($refusal)
            <div class="hp-m-card hp-m-need" style="margin-top:.75rem">
                <strong>{{ __('মাসিক ব্যবস্থা লুকানো আছে: Razorpay মাসিক পেমেন্ট (Subscriptions) নিতে রাজি হয়নি।') }}</strong>
                <p class="hp-m-muted" style="margin:.25rem 0 .5rem">{{ __('Razorpay যা বলেছে:') }} <span class="hp-m-code">{{ $refusal }}</span>. {{ __('Razorpay-এর ড্যাশবোর্ডে Subscriptions চালু করে তারপর আবার চেষ্টা করুন।') }}</p>
                <x-filament::button size="sm" wire:click="retrySubscriptions">{{ __('আবার চেষ্টা করুন') }}</x-filament::button>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section :heading="__('পেমেন্ট')" id="payments">
        <x-slot name="afterHeader">
            <x-filament::button size="sm" color="gray" wire:click="export" wire:loading.attr="disabled">{{ __('হিসাবরক্ষকের জন্য CSV ফাইল নামান') }}</x-filament::button>
        </x-slot>
        <div class="hp-m-row" style="margin-bottom:.75rem">
            <label for="hp-m-q" class="hp-m-muted">{{ __('খুঁজুন') }}</label>
            <input id="hp-m-q" type="search" class="hp-m-input" style="flex:1; min-width: 14rem" wire:model.live.debounce.400ms="q" placeholder="{{ __('ই-মেল, রসিদ নম্বর (HP-000012) বা Razorpay আইডি') }}">
            <span class="hp-m-muted">{{ $q !== '' ? $n($found).' '.__('টি মিলেছে') : __('সবশেষ ৫০টি') }}</span>
        </div>
        <div class="hp-m-scroll">
            <table class="hp-m-table">
                <thead><tr><th>{{ __('রসিদ') }}</th><th>{{ __('তারিখ') }}</th><th>{{ __('কীসের জন্য') }}</th><th>{{ __('ই-মেল') }}</th><th class="num">{{ __('টাকা') }}</th><th>{{ __('অবস্থা') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse ($payments as $p)
                        <tr wire:key="pay-{{ $p->id }}">
                            <td class="hp-m-code">{{ $p->receipt() ?: '—' }}</td>
                            <td>{{ $day($p->paid_at ?? $p->created_at) }}</td>
                            <td><span class="hp-m-muted">{{ $kinds[$p->kind] ?? $p->kind }}</span><br>@if ($link($p))<a href="{{ $link($p) }}" style="text-decoration:underline">{{ $what($p) }}</a>@else{{ $what($p) }}@endif</td>
                            <td>{{ $p->email }}@if ($p->razorpay_payment_id)<br><span class="hp-m-code hp-m-muted">{{ $p->razorpay_payment_id }}</span>@endif</td>
                            <td class="num">{{ $rs($p->amount_paise) }}</td>
                            <td><span class="hp-m-mark hp-m-{{ $mark[$p->status] ?? 'wait' }}">{{ $payStatus[$p->status] ?? $p->status }}</span>@if ($p->refunded_at)<br><span class="hp-m-muted">{{ $day($p->refunded_at) }}</span>@endif</td>
                            <td>@if ($p->status === 'paid')<x-filament::button size="xs" color="danger" outlined wire:click="refund({{ $p->id }})" wire:confirm="{{ in_array($p->kind, ['supporter', 'adfree'], true) && $p->item !== 'year' ? __('পুরো টাকা ফেরত যাবে, আর এই মানুষটির মাসিক টাকা কাটাও বন্ধ হবে। ফেরত দেবেন?') : __('পুরো টাকা ফেরত যাবে, আর যা কেনা হয়েছিল তা বন্ধ হবে। ফেরত দেবেন?') }}">{{ __('টাকা ফেরত দিন') }}</x-filament::button>
                                @if ($p->fulfilled_at === null && $p->fulfil_tries >= \App\Support\Payments::FULFIL_TRIES)<br><span class="hp-m-muted">{{ __('যা কেনা হয়েছিল তা দেওয়া যায়নি') }}</span> <x-filament::button size="xs" outlined wire:click="retryFulfil({{ $p->id }})">{{ __('আবার চেষ্টা করুন') }}</x-filament::button>@endif
                                @if ($p->refunded_paise > 0)<br><span class="hp-m-muted">{{ $rs($p->refunded_paise) }} {{ __('Razorpay থেকে ফেরত গেছে; কিছু বন্ধ হয়নি') }}</span>@if ($p->refunded_at === null) <x-filament::button size="xs" outlined wire:click="seenPartRefund({{ $p->id }})">{{ __('দেখেছি') }}</x-filament::button>@endif @endif
                            @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="hp-m-muted">{{ $q !== '' ? __('এই খোঁজে কোনো পেমেন্ট মেলেনি।') : __('প্রথম পেমেন্ট এলে এখানে দেখা যাবে: রসিদ নম্বর, কীসের জন্য, কত টাকা।') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section :heading="__('মাসিক পেমেন্ট যাঁদের চলছে')" id="supporters">
        <div class="hp-m-scroll">
            <table class="hp-m-table">
                <thead><tr><th>{{ __('ই-মেল') }}</th><th>{{ __('ধরন') }}</th><th class="num">{{ __('মাসে') }}</th><th>{{ __('অবস্থা') }}</th><th>{{ __('শুরু') }}</th><th>{{ __('শেষ টাকা এসেছে') }}</th><th>{{ __('তালিকায় নাম') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse ($supporters as $s)
                        <tr wire:key="sup-{{ $s->id }}">
                            <td>{{ $s->email }}@if ($s->user_id)<br><span class="hp-m-muted">{{ __('অ্যাকাউন্ট আছে') }}</span>@endif</td>
                            <td>{{ $s->kind === 'adfree' ? __('বিজ্ঞাপন ছাড়া') : __('মাসিক সাহায্য') }}</td>
                            <td class="num">{{ $rs($s->amount_paise) }}</td>
                            <td><span class="hp-m-mark hp-m-{{ $mark[$s->status] ?? 'wait' }}">{{ $subStatus[$s->status] ?? $s->status }}</span></td>
                            <td>{{ $s->started_at ? \App\Support\Bn::date($s->started_at) : '' }}</td>
                            <td>{{ $s->last_charged_at ? \App\Support\Bn::date($s->last_charged_at) : '' }}</td>
                            <td>@if ($s->show_name && $s->name){{ $s->name }} <x-filament::button size="xs" color="gray" outlined wire:click="hideName({{ $s->id }})">{{ __('নাম সরান') }}</x-filament::button>@else<span class="hp-m-muted">{{ __('দেখানো হয় না') }}</span>@endif</td>
                            <td><x-filament::button size="xs" color="danger" outlined wire:click="stopSupporter({{ $s->id }})" wire:confirm="{{ __('এই মানুষটির মাসিক টাকা কাটা বন্ধ হবে। বন্ধ করবেন?') }}">{{ __('বন্ধ করুন') }}</x-filament::button></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="hp-m-muted">{{ __('কেউ মাসিক সাহায্য বা মাসিক "বিজ্ঞাপন ছাড়া" নিলে এখানে দেখা যাবে।') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section :heading="__('বিজ্ঞাপন ছাড়া যাঁরা পড়ছেন')" id="adfree">
        <div class="hp-m-scroll">
            <table class="hp-m-table">
                <thead><tr><th>{{ __('অ্যাকাউন্ট') }}</th><th>{{ __('কোথা থেকে') }}</th><th>{{ __('কবে পর্যন্ত') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse ($adFreeUsers as $u)
                        <tr wire:key="af-{{ $u->id }}">
                            <td>{{ $u->name }}<br><span class="hp-m-muted">{{ $u->email }}</span></td>
                            <td>{{ $sources[$u->ad_free_source] ?? $u->ad_free_source }}</td>
                            <td>{{ \App\Support\Bn::date($u->ad_free_until) }}</td>
                            <td><x-filament::button size="xs" color="danger" outlined wire:click="endAdFree({{ $u->id }})" wire:confirm="{{ __('এই অ্যাকাউন্টে আবার বিজ্ঞাপন দেখাবে। টাকা ফেরত হবে না; ফেরত দিতে চাইলে উপরের পেমেন্টের তালিকা থেকে দিন। শেষ করবেন?') }}">{{ __('এখনই শেষ করুন') }}</x-filament::button></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="hp-m-muted">{{ __('কেউ "বিজ্ঞাপন ছাড়া হাতপাখা" নিলে, বা মাসে ₹২৯ বা তার বেশি সাহায্য করলে, তাঁর অ্যাকাউন্ট এখানে দেখা যাবে।') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <form wire:submit="grant" class="hp-m-row" style="margin-top:.9rem">
            <label for="hp-m-grant" class="hp-m-muted">{{ __('নিজে হাতে দিন') }}</label>
            <input id="hp-m-grant" type="email" class="hp-m-input" style="flex:1; min-width: 14rem" wire:model="grantEmail" placeholder="{{ __('অ্যাকাউন্টের ই-মেল') }}">
            <input type="number" min="1" max="3660" class="hp-m-input" style="width: 6rem" wire:model="grantDays" aria-label="{{ __('কত দিন') }}">
            <span class="hp-m-muted">{{ __('দিন') }}</span>
            <x-filament::button size="sm" type="submit">{{ __('বিজ্ঞাপন বন্ধ করে দিন') }}</x-filament::button>
        </form>
    </x-filament::section>

    <x-filament::section :heading="__('ছাপার বান্ডল')" id="bundles">
        <div class="hp-m-scroll">
            <table class="hp-m-table">
                <thead><tr><th>{{ __('বান্ডল') }}</th><th class="num">{{ __('দাম') }}</th><th class="num">{{ __('পাতা') }}</th><th class="num">{{ __('বিক্রি') }}</th><th class="num">{{ __('আয়') }}</th><th>{{ __('বিক্রি চালু') }}</th><th>{{ __('তৈরি PDF') }}</th></tr></thead>
                <tbody>
                    @foreach ($bundles as $id => $b)
                        <tr wire:key="bd-{{ $id }}">
                            <td><a href="{{ \App\Support\Bundles::url() }}#{{ $id }}" target="_blank" rel="noopener" style="text-decoration:underline">{{ $b['name'] }}</a></td>
                            <td class="num">{{ $rs($b['rupees'] * 100) }}</td>
                            <td class="num">{{ $n($b['sheets']) }}</td>
                            <td class="num">{{ $n($sales[$id]['n']) }}</td>
                            <td class="num">{{ $rs($sales[$id]['paise']) }}</td>
                            <td><span class="hp-m-mark hp-m-{{ $b['off'] ? 'off' : 'ok' }}">{{ $b['off'] ? __('বন্ধ') : __('চালু') }}</span>
                                <x-filament::button size="xs" color="gray" outlined wire:click="toggleBundle('{{ $id }}')">{{ $b['off'] ? __('চালু করুন') : __('বন্ধ করুন') }}</x-filament::button></td>
                            <td>
                                @if ($b['pdf'])
                                    <span class="hp-m-mark hp-m-ok">{{ __('আছে') }}</span>
                                    <x-filament::button size="xs" color="danger" outlined wire:click="removePdf('{{ $id }}')" wire:confirm="{{ __('PDF ফাইলটি মুছে যাবে; ক্রেতারা আর Download বোতাম পাবেন না। মুছবেন?') }}">{{ __('মুছুন') }}</x-filament::button>
                                @else
                                    <div class="hp-m-row">
                                        <input type="file" accept="application/pdf" wire:model="pdf.{{ $id }}" aria-label="{{ __('PDF ফাইল') }}" style="max-width: 13rem">
                                        <x-filament::button size="xs" wire:click="savePdf('{{ $id }}')" wire:loading.attr="disabled" wire:target="pdf.{{ $id }}">{{ __('রাখুন') }}</x-filament::button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="hp-m-muted" style="margin-top:.5rem">{{ __('PDF না থাকলেও বান্ডল চলে: ক্রেতা প্রতিটি সেট খুলে "Print all" চাপেন, আর ছাপার জানলায় "Save as PDF" বেছে ফাইল রাখতে পারেন। বড় PDF এখান থেকে না উঠলে হোস্টিংয়ের ফাইল ম্যানেজারে storage/app/private/bundles/ ফোল্ডারে বান্ডলের নাম দিয়ে (যেমন all-in-one.pdf) রাখুন।') }}</p>
    </x-filament::section>

    <x-filament::section :heading="__('Razorpay-এর সেটিং')" collapsible :collapsed="$on && $hook">
        <p>{{ __('Razorpay ড্যাশবোর্ডে (Account & Settings → Webhooks) এই ঠিকানাটি যোগ করুন, আর নিচের ঘটনাগুলোতে টিক দিন:') }}</p>
        <p class="hp-m-code" style="margin:.4rem 0">{{ $webhookUrl }}</p>
        <p class="hp-m-code">{{ implode(', ', $events) }}</p>
        <p class="hp-m-muted" style="margin-top:.5rem">{{ __('ওয়েবহুক যোগ করার সময় যে গোপন শব্দ (Secret) দেবেন, সেটিই ENV_FILE-এ RAZORPAY_WEBHOOK_SECRET। ড্যাশবোর্ডে পেমেন্ট নিজে থেকে "capture" হওয়া চালু রাখুন।') }}</p>
        <div class="hp-m-row" style="margin-top:.5rem">
            <span class="hp-m-mark hp-m-{{ $on ? 'ok' : 'bad' }}">{{ $on ? __('চাবি দেওয়া আছে') : __('চাবি দেওয়া নেই') }}</span>
            <span class="hp-m-mark hp-m-{{ $hook ? 'ok' : 'bad' }}">{{ $hook ? __('ওয়েবহুকের গোপন শব্দ দেওয়া আছে') : __('ওয়েবহুকের গোপন শব্দ দেওয়া নেই') }}</span>
        </div>
    </x-filament::section>
</x-filament-panels::page>
