@php
    use App\Filament\Pages\Planner;
    use App\Support\Bn;
    $isMonth = $this->mode === 'month';
@endphp
<x-filament-panels::page>
    {{-- D404: the publishing planner. Logo palette only (docs/DESIGN.md); every kind of item also carries a word. --}}
    <style>
        .hp-pl { display: grid; gap: 1rem; }
        .hp-sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
        .hp-pl-bar { display: flex; flex-wrap: wrap; gap: .6rem 1rem; align-items: center; justify-content: space-between; }
        .hp-pl-bar-l { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .hp-pl-seg { display: inline-flex; border: 1px solid rgba(127,127,127,.35); border-radius: .6rem; overflow: hidden; }
        .hp-pl-seg button, .hp-pl-nav button { min-height: 2.5rem; padding: .35rem .9rem; font-weight: 700; font-size: .9rem; }
        .hp-pl-seg button[aria-pressed="true"] { background: #13212C; color: #FFFFFF; }
        .hp-pl-nav { display: inline-flex; gap: .25rem; }
        .hp-pl-nav button { border: 1px solid rgba(127,127,127,.35); border-radius: .6rem; }
        .hp-pl-period { font-size: 1.1rem; font-weight: 800; }
        .hp-pl-legend { display: flex; flex-wrap: wrap; gap: .4rem .9rem; font-size: .82rem; align-items: center; }
        .hp-pl-legend > span { display: inline-flex; gap: .35rem; align-items: center; }
        .hp-pl-sw { display: inline-block; width: 1.4rem; height: .95rem; border-radius: .25rem; }
        .hp-pl-main { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); align-items: start; }
        @media (min-width: 1280px) { .hp-pl-main { grid-template-columns: minmax(0, 1fr) 18.5rem; } }

        /* items */
        .hp-pl-item { display: block; width: 100%; text-align: left; border-radius: .45rem; padding: .3rem .4rem .3rem .45rem; font-size: .8rem; line-height: 1.25; color: #13212C; background: #DDF1FA; border-left: 4px solid #1A86C2; cursor: pointer; }
        .hp-pl-item[draggable="true"] { cursor: grab; }
        .hp-pl-item:focus-visible, .hp-pl-plus:focus-visible, .hp-pl-line:focus-visible, .hp-pl-card button:focus-visible { outline: 3px solid #1A86C2; outline-offset: 2px; }
        .hp-pl-item .t { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; line-clamp: 2; font-weight: 700; overflow: hidden; white-space: normal; overflow-wrap: anywhere; }   /* D515: two lines, not eight letters */
        .hp-pl-item .w { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; opacity: .85; }
        .hp-pl-tag { display: inline-block; font-size: .7rem; font-weight: 700; padding: 0 .35rem; border-radius: .3rem; background: #FFFBF4; color: #13212C; border: 1px solid #1A86C2; margin-bottom: .15rem; white-space: nowrap; max-width: 100%; overflow: hidden; text-overflow: ellipsis; vertical-align: top; }
        .k-confirm { background: #FFFBF4; border: 2px dashed #F08D90; border-left-width: 4px; }
        .k-confirm .hp-pl-tag { background: #F08D90; border-color: #F08D90; }
        .k-published { background: #FBEBD8; color: #4D5A63; border-left-color: #E8DCCB; }
        .k-published .hp-pl-tag { border-color: #E8DCCB; color: #4D5A63; }
        .k-serial .hp-pl-tag { background: #7A1022; color: #FFFFFF; border-color: #7A1022; }
        .k-desk { background: #7CCBEE; border-left-color: #12304A; }
        .k-desk .hp-pl-tag { border-color: #12304A; }

        /* week grid */
        .hp-pl-week { display: grid; grid-template-columns: 4.2rem repeat(7, minmax(0, 1fr)); border: 1px solid rgba(127,127,127,.25); border-radius: .9rem; overflow: hidden; }
        .hp-pl-week > div { border-right: 1px solid rgba(127,127,127,.18); border-bottom: 1px solid rgba(127,127,127,.18); min-width: 0; }
        .hp-pl-head { padding: .45rem .4rem; display: flex; flex-direction: column; gap: .2rem; }
        .hp-pl-head .d { font-weight: 800; font-size: .9rem; }
        .hp-pl-head.today .d { color: #CB1B32; }
        .hp-pl-head.today { box-shadow: inset 0 -3px 0 #CB1B32; }
        .hp-pl-rowh { padding: .45rem .35rem; font-size: .8rem; font-weight: 700; }
        .hp-pl-rowh small { display: block; font-weight: 400; opacity: .8; }
        .hp-pl-cell { padding: .3rem; display: flex; flex-direction: column; gap: .3rem; min-height: 4.6rem; }
        .hp-pl-cell.past { opacity: .55; }
        .hp-pl-cell.over, .hp-pl-day.over { outline: 3px solid #2DAAE2; outline-offset: -3px; background: rgba(45,170,226,.08); }
        .hp-pl-plus { flex: 1; min-height: 2.75rem; border: 1px dashed rgba(127,127,127,.45); border-radius: .45rem; font-size: 1.1rem; opacity: .7; }
        .hp-pl-plus:hover { opacity: 1; border-color: #1A86C2; }
        .hp-pl-band { display: block; background: #CB1B32; color: #FFFFFF; font-size: .72rem; font-weight: 700; padding: .1rem .4rem; border-radius: .3rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .hp-pl-sat { display: inline-block; align-self: flex-start; background: #FBEBD8; color: #7A1022; font-size: .7rem; font-weight: 700; padding: 0 .35rem; border-radius: .3rem; }
        .hp-pl-warn { display: inline-block; align-self: flex-start; background: #F08D90; color: #13212C; font-size: .7rem; font-weight: 700; padding: 0 .35rem; border-radius: .3rem; }
        .hp-pl-time { font-size: .7rem; font-weight: 700; }

        /* month grid */
        .hp-pl-month { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); border: 1px solid rgba(127,127,127,.25); border-radius: .9rem; overflow: hidden; }
        .hp-pl-month > div { border-right: 1px solid rgba(127,127,127,.18); border-bottom: 1px solid rgba(127,127,127,.18); min-width: 0; }
        .hp-pl-dow { padding: .4rem; font-size: .8rem; font-weight: 700; text-align: center; }
        .hp-pl-day { padding: .35rem; display: flex; flex-direction: column; gap: .22rem; min-height: 8.2rem; }
        .hp-pl-day.past { opacity: .55; }
        .hp-pl-day.out { opacity: .4; }
        .hp-pl-day.today { box-shadow: inset 0 3px 0 #CB1B32; }
        .hp-pl-day .n { display: flex; justify-content: space-between; align-items: center; gap: .3rem; }
        .hp-pl-day .n button { font-weight: 800; font-size: .9rem; min-width: 1.8rem; min-height: 1.6rem; border-radius: .35rem; }
        .hp-pl-day.today .n button { color: #CB1B32; }
        .hp-pl-line { display: block; width: 100%; text-align: left; font-size: .75rem; line-height: 1.3; padding: .05rem .3rem; border-radius: .3rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #13212C; background: #DDF1FA; border-left: 3px solid #1A86C2; }
        .hp-pl-line.k-confirm { border: 1px dashed #F08D90; border-left-width: 3px; background: #FFFBF4; }
        .hp-pl-line.k-published { background: #FBEBD8; color: #4D5A63; border-left-color: #E8DCCB; }
        .hp-pl-line.k-desk { background: #7CCBEE; border-left-color: #12304A; }
        .hp-pl-line.k-serial { border-left-color: #7A1022; }
        .hp-pl-line b { font-weight: 800; }
        .hp-pl-hair { display: block; width: 100%; height: 1.05rem; border: 0; border-top: 1px dashed rgba(127,127,127,.4); margin-top: .5rem; }
        button.hp-pl-hair:hover { border-top-color: #1A86C2; }
        .hp-pl-more { align-self: flex-start; font-size: .72rem; font-weight: 800; padding: .05rem .45rem; border-radius: 999px; background: #13212C; color: #FFFFFF; }

        /* agenda (phones) */
        .hp-pl-agenda { display: grid; gap: .8rem; }
        .hp-pl-aday { border: 1px solid rgba(127,127,127,.25); border-radius: .8rem; overflow: hidden; }
        .hp-pl-aday.past { opacity: .6; }
        .hp-pl-aday > h3 { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; padding: .55rem .75rem; font-weight: 800; border-bottom: 1px solid rgba(127,127,127,.18); margin: 0; }
        .hp-pl-aday.today > h3 { color: #CB1B32; }
        .hp-pl-arow { display: grid; grid-template-columns: 4.4rem minmax(0, 1fr); gap: .5rem; padding: .45rem .75rem; border-bottom: 1px solid rgba(127,127,127,.12); align-items: start; }
        .hp-pl-arow:last-child { border-bottom: 0; }
        .hp-pl-arow > div { display: grid; gap: .35rem; min-width: 0; }
        .hp-pl-arow .hp-pl-plus { min-height: 44px; font-size: .9rem; width: 100%; }
        @media (max-width: 767.98px) { .hp-pl-desk { display: none; } }
        @media (min-width: 768px) { .hp-pl-agenda { display: none; } }

        /* waiting list */
        .hp-pl-wait { border: 1px solid rgba(127,127,127,.25); border-radius: .9rem; overflow: hidden; }
        .hp-pl-wait > h2 { font-weight: 800; padding: .7rem .9rem; margin: 0; border-bottom: 1px solid rgba(127,127,127,.18); }
        .hp-pl-filters { display: flex; flex-wrap: wrap; gap: .5rem; padding: .6rem .9rem; border-bottom: 1px solid rgba(127,127,127,.18); align-items: center; }
        .hp-pl-filters select { min-height: 2.4rem; border-radius: .5rem; font-size: .85rem; max-width: 100%; }
        .hp-pl-cards { max-height: 70vh; overflow-y: auto; }
        @media (max-width: 1279.98px) { .hp-pl-cards { max-height: none; } }
        .hp-pl-card { padding: .65rem .9rem; border-bottom: 1px solid rgba(127,127,127,.14); display: grid; gap: .25rem; }
        .hp-pl-card:last-child { border-bottom: 0; }
        .hp-pl-card[draggable="true"] { cursor: grab; }
        .hp-pl-card .t { font-weight: 700; }
        .hp-pl-card .m { font-size: .8rem; opacity: .8; }
        .hp-pl-card .a { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .4rem; }
        .hp-pl-ai { font-size: .72rem; font-weight: 700; padding: 0 .4rem; border-radius: .3rem; background: #FBEBD8; color: #13212C; }
        .hp-pl-ai.yes { background: #2DAAE2; }
        .hp-pl-card button { min-height: 2.5rem; padding: .25rem .9rem; border-radius: .5rem; background: #13212C; color: #FFFFFF; font-weight: 700; font-size: .85rem; }
    </style>

    <div class="hp-pl"
         x-data="{
            drag: null, over: null,
            start(e, kind, id, time) { this.drag = { kind, id, time }; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', kind + ':' + id); },
            end() { this.drag = null; this.over = null; },
            drop(at) { const d = this.drag; this.drag = null; this.over = null; if (! d) return;
                if (d.kind === 'wait') { this.$wire.place(d.id, at); } else { this.$wire.mountAction('move', { id: d.id, to: at }); } },
            dropDay(date, free) { const d = this.drag; if (! d) return;
                this.drop(d.kind === 'wait' ? free : date + 'T' + d.time + ':00+05:30'); },
         }">
        <div class="hp-sr" aria-live="polite" role="status">{{ $this->announce }}</div>

        <div class="hp-pl-bar">
            <div class="hp-pl-bar-l">
                <div class="hp-pl-seg" role="group" aria-label="{{ __('দেখার ধরন') }}">
                    <button type="button" wire:click="setMode('week')" aria-pressed="{{ $isMonth ? 'false' : 'true' }}">{{ __('সপ্তাহ') }}</button>
                    <button type="button" wire:click="setMode('month')" aria-pressed="{{ $isMonth ? 'true' : 'false' }}">{{ __('মাস') }}</button>
                </div>
                <div class="hp-pl-nav">
                    <button type="button" wire:click="shift(-1)" aria-label="{{ $isMonth ? __('আগের মাস') : __('আগের সপ্তাহ') }}">‹ {{ __('আগে') }}</button>
                    <button type="button" wire:click="goToday">{{ __('আজ') }}</button>
                    <button type="button" wire:click="shift(1)" aria-label="{{ $isMonth ? __('পরের মাস') : __('পরের সপ্তাহ') }}">{{ __('পরে') }} ›</button>
                </div>
                <span class="hp-pl-period" aria-live="polite">{{ $period }}</span>
            </div>
            <div class="hp-pl-legend" role="group" aria-label="{{ __('রঙের মানে') }}">
                <span><i class="hp-pl-sw" style="background:#DDF1FA;border-left:4px solid #1A86C2"></i>{{ __('সূচিতে') }}</span>
                <span><i class="hp-pl-sw" style="background:#FFFBF4;border:2px dashed #F08D90"></i>{{ __('সম্মতির অপেক্ষায়') }}</span>
                <span><i class="hp-pl-sw" style="background:#7A1022"></i>{{ __('ধারাবাহিকের পর্ব') }}</span>
                <span><i class="hp-pl-sw" style="background:#7CCBEE"></i>{{ __('ডেস্ক') }}</span>
                <span><i class="hp-pl-sw" style="background:#FBEBD8;border:1px solid #E8DCCB"></i>{{ __('প্রকাশিত') }}</span>
                <span><i class="hp-pl-sw" style="background:#CB1B32"></i>{{ __('সংখ্যা') }}</span>
            </div>
        </div>

        <div class="hp-pl-main">
            <div style="min-width:0">
                {{-- Desktop and tablet: the grid --}}
                <div class="hp-pl-desk">
                    @if (! $isMonth)
                        <div class="hp-pl-week">
                            <div class="hp-pl-rowh"><span class="hp-sr">{{ __('সময়') }}</span></div>
                            @foreach ($days as $d)
                                <div class="hp-pl-head {{ $d['today'] ? 'today' : '' }}">
                                    <span class="d">{{ $d['dow'] }} {{ $d['num'] }} <span style="font-weight:400">{{ $d['month'] }}</span></span>
                                    @if ($d['issue'])<span class="hp-pl-band">{{ __('সংখ্যা:') }} {{ $d['issue'] }}</span>@endif
                                    @if ($d['saturday'])<span class="hp-pl-sat">{{ __('ধারাবাহিক') }}</span>@endif
                                    @if ($d['count'] > 4)<span class="hp-pl-warn">{{ __('দিনে ৪টির বেশি') }}</span>@endif
                                </div>
                            @endforeach
                            @foreach (Planner::SLOT_SHORT as $i => $short)
                                <div class="hp-pl-rowh">{{ Bn::$latin ? \App\Support\Schedule::TIMES[$i] : $short }}<small>{{ __(Planner::SLOT_LONG[$i]) }}</small></div>
                                @foreach ($days as $d)
                                    @php($s = $d['slots'][$i])
                                    <div class="hp-pl-cell {{ $s['past'] ? 'past' : '' }}" wire:key="c-{{ $d['date'] }}-{{ $i }}"
                                         @unless ($s['past'])
                                             x-on:dragover.prevent="if (drag) over = '{{ $d['date'] }}-{{ $i }}'"
                                             x-on:dragleave="if (over === '{{ $d['date'] }}-{{ $i }}') over = null"
                                             x-on:drop.prevent="drop('{{ $s['at'] }}')"
                                             x-bind:class="over === '{{ $d['date'] }}-{{ $i }}' && 'over'"
                                         @endunless>
                                        @if (count($s['items']) > 1)<span class="hp-pl-warn">{{ __('একই সময়ে') }} {{ Bn::num((string) count($s['items'])) }}{{ __('টি') }}</span>@endif
                                        @foreach ($s['items'] as $it)
                                            @include('filament.pages.planner-item', ['it' => $it])
                                        @endforeach
                                        @if (! $s['past'] && ! $s['items'])
                                            <button type="button" class="hp-pl-plus" aria-label="{{ $s['aria'] }}" title="{{ __('এই সময়ে লেখা বসান') }}"
                                                    wire:click="mountAction('fill', { at: '{{ $s['at'] }}' })">+</button>
                                        @endif
                                    </div>
                                @endforeach
                            @endforeach
                            <div class="hp-pl-rowh">{{ __('অন্য সময়') }}</div>
                            @foreach ($days as $d)
                                <div class="hp-pl-cell {{ $d['past'] ? 'past' : '' }}" style="min-height:2.5rem">
                                    {{-- D515: a day with many pieces at odd times stays short: five, then "+ আরও", which opens the whole day --}}
                                    @foreach (array_slice($d['other'], 0, Planner::OTHER_SHOWN) as $it)
                                        <span class="hp-pl-time">{{ Bn::num(\Illuminate\Support\Carbon::parse($it['at'])->setTimezone(Planner::TZ)->format('H:i')) }}</span>
                                        @include('filament.pages.planner-item', ['it' => $it])
                                    @endforeach
                                    @if (count($d['other']) > Planner::OTHER_SHOWN)
                                        <button type="button" class="hp-pl-more" data-pl-more wire:click="mountAction('day', { date: '{{ $d['date'] }}' })"
                                                aria-label="{{ $d['name'] }}: {{ __('আরও') }} {{ Bn::num((string) (count($d['other']) - Planner::OTHER_SHOWN)) }}{{ __('টি লেখা') }}">+ {{ __('আরও') }} {{ Bn::num((string) (count($d['other']) - Planner::OTHER_SHOWN)) }}</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="hp-pl-month">
                            @foreach (array_slice($days, 0, 7) as $d)
                                <div class="hp-pl-dow">{{ $d['dow'] }}</div>
                            @endforeach
                            @foreach ($days as $d)
                                @php($free = collect($d['slots'])->first(fn ($s) => ! $s['past'] && ! $s['items'])['at'] ?? collect($d['slots'])->first(fn ($s) => ! $s['past'])['at'] ?? null)
                                <div class="hp-pl-day {{ $d['past'] ? 'past' : '' }} {{ $d['out'] ? 'out' : '' }} {{ $d['today'] ? 'today' : '' }}" wire:key="m-{{ $d['date'] }}"
                                     @if (! $d['past'] && $free)
                                         x-on:dragover.prevent="if (drag) over = '{{ $d['date'] }}'"
                                         x-on:dragleave="if (over === '{{ $d['date'] }}') over = null"
                                         x-on:drop.prevent="dropDay('{{ $d['date'] }}', '{{ $free }}')"
                                         x-bind:class="over === '{{ $d['date'] }}' && 'over'"
                                     @endif>
                                    <div class="n">
                                        <button type="button" wire:click="goTo('{{ $d['date'] }}')" aria-label="{{ $d['name'] }}: {{ __('সপ্তাহ দেখুন') }}">{{ $d['num'] }}</button>
                                        @if ($d['saturday'])<span class="hp-pl-sat">{{ __('ধারাবাহিক') }}</span>@endif
                                    </div>
                                    @if ($d['issue'])<span class="hp-pl-band">{{ __('সংখ্যা:') }} {{ $d['issue'] }}</span>@endif
                                    @php($shown = 0)
                                    @foreach ($d['slots'] as $s)
                                        @if ($s['items'])
                                            @php($it = $s['items'][0])
                                            @php($shown++)
                                            <button type="button" class="hp-pl-line k-{{ $it['kind'] }}" title="{{ $it['title'] }} — {{ Planner::tag($it) }}"
                                                    aria-label="{{ $s['aria'] }}: {{ $it['title'] }}, {{ Planner::tag($it) }}"
                                                    @if ($it['movable']) draggable="true" x-on:dragstart="start($event, 'post', {{ $it['id'] }}, '{{ substr(\Illuminate\Support\Carbon::parse($it['at'])->setTimezone(Planner::TZ)->format('H:i'), 0, 5) }}')" x-on:dragend="end()" @endif
                                                    wire:click="mountAction('detail', { key: '{{ $it['key'] }}' })"><b>{{ $it['initial'] }}</b> · {{ $it['title'] }}</button>
                                        @elseif (! $s['past'])
                                            <button type="button" class="hp-pl-hair" aria-label="{{ $s['aria'] }}" wire:click="mountAction('fill', { at: '{{ $s['at'] }}' })"></button>
                                        @endif
                                    @endforeach
                                    @if ($d['count'] > $shown)
                                        <button type="button" class="hp-pl-more" wire:click="mountAction('day', { date: '{{ $d['date'] }}' })"
                                                aria-label="{{ $d['name'] }}: {{ __('আরও') }} {{ Bn::num((string) ($d['count'] - $shown)) }}{{ __('টি লেখা') }}">+{{ Bn::num((string) ($d['count'] - $shown)) }}</button>
                                    @endif
                                    @if ($d['count'] > 4)<span class="hp-pl-warn">{{ __('দিনে ৪টির বেশি') }}</span>@endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Phones: an agenda, no dragging --}}
                <div class="hp-pl-agenda">
                    @foreach ($days as $d)
                        @continue($d['out'] || ($isMonth && $d['past'] && ! $d['count']))
                        <section class="hp-pl-aday {{ $d['past'] ? 'past' : '' }} {{ $d['today'] ? 'today' : '' }}" aria-label="{{ $d['name'] }}">
                            <h3>{{ $d['name'] }}
                                @if ($d['saturday'])<span class="hp-pl-sat">{{ __('ধারাবাহিক') }}</span>@endif
                                @if ($d['count'] > 4)<span class="hp-pl-warn">{{ __('দিনে ৪টির বেশি') }}</span>@endif
                            </h3>
                            @if ($d['issue'])<div style="padding:.4rem .75rem 0"><span class="hp-pl-band">{{ __('সংখ্যা:') }} {{ $d['issue'] }}</span></div>@endif
                            @foreach ($d['slots'] as $s)
                                <div class="hp-pl-arow">
                                    <span class="hp-pl-time" style="font-size:.8rem">{{ __(Planner::SLOT_LONG[$s['i']]) }}</span>
                                    <div>
                                        @foreach ($s['items'] as $it)
                                            @include('filament.pages.planner-item', ['it' => $it, 'noDrag' => true])
                                        @endforeach
                                        @if (! $s['past'] && ! $s['items'])
                                            <button type="button" class="hp-pl-plus" aria-label="{{ $s['aria'] }}" wire:click="mountAction('fill', { at: '{{ $s['at'] }}' })">+ {{ __('বসান') }}</button>
                                        @elseif (! $s['items'])
                                            <span class="hp-pl-time" style="opacity:.6">—</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                            @if ($d['other'])
                                <div class="hp-pl-arow">
                                    <span class="hp-pl-time" style="font-size:.8rem">{{ __('অন্য সময়') }}</span>
                                    <div>@foreach (array_slice($d['other'], 0, Planner::OTHER_SHOWN) as $it) @include('filament.pages.planner-item', ['it' => $it, 'noDrag' => true]) @endforeach
                                        @if (count($d['other']) > Planner::OTHER_SHOWN)
                                            <button type="button" class="hp-pl-more" wire:click="mountAction('day', { date: '{{ $d['date'] }}' })">+ {{ __('আরও') }} {{ Bn::num((string) (count($d['other']) - Planner::OTHER_SHOWN)) }}</button>
                                        @endif</div>
                                </div>
                            @endif
                        </section>
                    @endforeach
                </div>
            </div>

            <aside class="hp-pl-wait" aria-labelledby="hp-pl-wait-h">
                <h2 id="hp-pl-wait-h">{{ __('অপেক্ষায়') }} ({{ Bn::num((string) count($waiting)) }})</h2>
                <div class="hp-pl-filters">
                    <label class="hp-sr" for="hp-pl-sec">{{ __('বিভাগ') }}</label>
                    <select id="hp-pl-sec" wire:model.live="waitSection" class="fi-select-input" style="border:1px solid rgba(127,127,127,.35);padding:.25rem .5rem">
                        <option value="">{{ __('সব বিভাগ') }}</option>
                        @foreach ($sections as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                    </select>
                    <div class="hp-pl-seg" role="group" aria-label="{{ __('এআই-এর মত') }}">
                        <button type="button" wire:click="$set('waitAi', 'publish')" aria-pressed="{{ $this->waitAi === 'publish' ? 'true' : 'false' }}">{{ __('এআই: প্রকাশ') }}</button>
                        <button type="button" wire:click="$set('waitAi', 'all')" aria-pressed="{{ $this->waitAi === 'all' ? 'true' : 'false' }}">{{ __('সব') }}</button>
                    </div>
                </div>
                <div class="hp-pl-cards">
                    @forelse ($waiting as $w)
                        <div class="hp-pl-card" wire:key="w-{{ $w['id'] }}" draggable="true" x-on:dragstart="start($event, 'wait', {{ $w['id'] }}, '09:00')" x-on:dragend="end()">
                            <span class="t">{{ $w['title'] }}</span>
                            <span class="m">{{ $w['writer'] }} · {{ $w['section'] }}@if ($w['serial']) · {{ __('ধারাবাহিক') }}@endif</span>
                            <div class="a">
                                <span class="m">
                                    @if ($w['ai'] === 'publish')<span class="hp-pl-ai yes">{{ __('এআই: প্রকাশ') }}</span>
                                    @elseif ($w['ai'] === 'none')<span class="hp-pl-ai">{{ __('এআই পড়েনি') }}</span>
                                    @else<span class="hp-pl-ai">{{ __('এআই: প্রকাশ নয়') }}</span>@endif
                                    · {{ $w['days'] === null ? '' : ($w['days'] === 0 ? __('আজ এসেছে') : Bn::num((string) $w['days']).' '.__('দিন')) }}
                                </span>
                                <button type="button" wire:click="mountAction('place', { id: {{ $w['id'] }} })" aria-label="{{ __('বসান') }}: {{ $w['title'] }}">{{ __('বসান') }}</button>
                            </div>
                        </div>
                    @empty
                        <p class="hp-pl-card m">{{ __('এখন কোনো লেখা অপেক্ষায় নেই।') }}</p>
                    @endforelse
                </div>
            </aside>
        </div>
    </div>
</x-filament-panels::page>
