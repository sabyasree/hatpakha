@props([])
{{-- D433: under the desk: the one primary action, secondary text buttons, a note. On a phone the bar is fixed above the
     site's bottom menu (shown only while the bench is on screen and the keyboard is down): the "mini" slot is its
     summary ("0001–0100 / 13 sheets"); the note and text buttons are hidden there (repeat them in <x-tool.more-actions>). --}}
<div {{ $attributes->merge(['class' => 'tl-actions']) }} data-tl-bar>
    @isset($mini)<p class="tl-mini" aria-hidden="true">{{ $mini }}</p>@endisset
    {{ $slot }}
    @isset($status)<p class="tl-status" role="status">{{ $status }}</p>@endisset
    @isset($note)<p class="tl-note">{{ $note }}</p>@endisset
</div>
