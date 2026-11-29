{{-- D337: the three decisions for one writer-entered item, and the writer's page. --}}
<div>
    @if ($status !== 'approved')<button type="button" class="hp-x-btn hp-x-ok" wire:click="decide('{{ $kind }}', {{ $id }}, 'approved')">{{ __('ঘরে দেখান') }}</button>@endif
    @if ($status !== 'rejected')<button type="button" class="hp-x-btn" wire:click="decide('{{ $kind }}', {{ $id }}, 'rejected')">{{ __('দেখাবেন না') }}</button>@endif
    @if ($status !== 'pending')<button type="button" class="hp-x-btn" wire:click="decide('{{ $kind }}', {{ $id }}, 'pending')">{{ __('আবার দেখা বাকি') }}</button>@endif
    @if ($author)<a class="hp-x-btn" href="{{ $author->url() }}" target="_blank" rel="noopener">{{ __('লেখকের ঘর') }}</a>@endif
</div>
