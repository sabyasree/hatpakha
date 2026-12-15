{{-- D432: a filled letter (App\Support\Dorkhasto::sample()) drawn as on paper. The same classes as application-page.js
     draws the live letter with (CLASSES there), so the sample and the tool look alike. $blocks --}}
@php
    $cls = ['title' => 'text-center font-display text-3xl font-extrabold tracking-wide', 'center' => 'text-center', 'left' => '', 'right' => 'ml-auto w-fit max-w-full',
        'subject' => 'font-bold', 'greet' => '', 'p' => '', 'list' => ''];
@endphp
<div class="space-y-4">
    @foreach ($blocks as $b)
        @if ($b['t'] === 'split' || $b['t'] === 'box')
            <div class="{{ $b['t'] === 'box' ? 'mt-8 grid grid-cols-2 gap-4 rounded-lg border-2 border-dashed border-rule p-3' : 'flex flex-wrap-reverse items-end justify-between gap-x-8 gap-y-4' }}">
                @foreach (['left', 'right'] as $side)
                    <div class="{{ $b['t'] === 'split' && $side === 'right' ? 'ml-auto' : '' }}">
                        @foreach ($b[$side] as $l)<p @class(['font-bold' => $b['t'] === 'box' && $loop->first, 'whitespace-pre-line'])>{{ $l }}</p>@endforeach
                    </div>
                @endforeach
            </div>
        @else
            <div @class([$cls[$b['t']], 'font-bold' => $b['strong'] ?? false])>
                @foreach ($b['lines'] as $l)<p @class(['indent-8 sm:text-justify print:text-justify' => $b['t'] === 'p', 'whitespace-pre-line', 'mt-3' => $b['t'] === 'p' && ! $loop->first])>{{ $l }}</p>@endforeach
            </div>
        @endif
    @endforeach
</div>
