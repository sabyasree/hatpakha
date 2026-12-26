{{--
  D515 (desk review: "the decision buttons are only at the top of a 3,900 px page"): the same three decisions, repeated
  under the text of a waiting piece. Each opens the very dialog the top button opens; nothing is decided by this click.
  Inline styles: /desk ships only Filament's CSS.
--}}
<div data-decide-here style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;border-top:1px solid rgba(127,127,127,.28);padding-top:.9rem">
    <strong style="margin-inline-end:.25rem">{{ __('পড়া হয়ে গেলে, সিদ্ধান্ত:') }}</strong>
    <x-filament::button type="button" color="success" icon="heroicon-o-check-badge" wire:click="mountAction('approve')">{{ __('মনোনীত') }}</x-filament::button>
    <x-filament::button type="button" color="warning" icon="heroicon-o-pencil-square" wire:click="mountAction('requestChanges')">{{ __('বদল চাই') }}</x-filament::button>
    <x-filament::button type="button" color="gray" icon="heroicon-o-x-circle" wire:click="mountAction('reject')">{{ __('এবার নয়') }}</x-filament::button>
    <span style="font-size:.85rem;opacity:.75">{{ __('প্রতিটি বোতাম আগে দেখায় কী হবে আর লেখক কী পাবেন; তারপর আপনি নিশ্চিত করেন।') }}</span>
</div>
