<x-mail::message :preheader="strip_tags((string) ($introLines[0] ?? ''))" :reason="$reason ?? null">
{{-- Greeting: plain bold text; the headline ("## …" in the template) carries the news (D124) --}}
@if (! empty($greeting))
**{{ $greeting }}**

@endif

{{-- Intro Lines --}}
@foreach ($introLines as $line)
{{ $line }}

@endforeach

{{-- Action Button --}}
@isset($actionText)
<?php
    $color = match ($level) {
        'success', 'error', 'quiet' => $level,   // D374: quiet = a white button
        default => 'primary',
    };
?>
<x-mail::button :url="$actionUrl" :color="$color">
{{ $actionText }}
</x-mail::button>
@endisset

{{-- Outro Lines --}}
@foreach ($outroLines as $line)
{{ $line }}

@endforeach

{{-- Salutation --}}
@if (! empty($salutation))
{{ $salutation }}
@else
— হাতপাখা
@endif

{{-- Subcopy --}}
@isset($actionText)
<x-slot:subcopy>
{{-- D123: in Bengali, like the rest of the e-mail --}}
বোতামটি কাজ না করলে এই লিংকে চাপ দিন, বা লিংকটি কপি করে ব্রাউজারে বসান:

<span class="break-all"><a href="{{ $actionUrl }}" class="hp-link" style="color:#13212C;">{{ $displayableActionUrl }}</a></span>
</x-slot:subcopy>
@endisset
</x-mail::message>
