{{--
  D478: inside "আগের সিদ্ধান্ত বহাল রাখুন". The day the piece had, the day it will get now, and what the writer changed
  between the selected text and the text sent again. Inline styles: /desk ships only Filament's CSS (logo palette).
  The diff is built escaped by TextDiff. $post: Post
--}}
@php
    use App\Support\Bn;
    use App\Support\Reselect;
    $earlier = Reselect::waiting($post);
    $at = $earlier ? Reselect::keepAt($post, $earlier) : null;
    $diff = $earlier ? Reselect::changed($post, $earlier) : null;
    $time = fn ($t) => Bn::date($t).', '.Bn::num($t->copy()->setTimezone('Asia/Kolkata')->format('g:i A')).' '.__('(ভারতীয় সময়)');
    $box = 'border:1px solid rgba(127,127,127,.28);border-radius:.85rem;padding:.8rem 1rem;margin-top:.7rem';
@endphp
@if ($earlier)
    <div style="font-size:.95rem;line-height:1.75">
        <div style="{{ $box }}">
            <div><span style="opacity:.7">{{ __('আগের প্রকাশের দিন') }}:</span>
                <strong>{{ $earlier['at'] ? $time($earlier['at']) : ($earlier['day'] ? Bn::date($earlier['day']) : __('জানা নেই')) }}</strong></div>
            <div><span style="opacity:.7">{{ __('এখন যে দিনে প্রকাশ হবে') }}:</span> <strong style="color:#CB1B32">{{ $time($at) }}</strong></div>
            <div style="opacity:.8">{{ $earlier['at']?->isFuture() ? __('আগের দিনটি এখনও সামনে, তাই সেটিই থাকছে।') : __('আগের দিনটি আর ব্যবহার করা যাচ্ছে না, তাই পরের খালি সময় দেওয়া হল।') }}</div>
        </div>
        <div style="{{ $box }}">
            <p style="margin:0;font-weight:700">{{ __('লেখক কী বদলেছেন') }}
                @if ($diff)<span style="font-weight:400;opacity:.75"> · {{ $diff['same'] ? __('লেখায় কোনো বদল নেই') : __('+:a শব্দ, −:r শব্দ', ['a' => Bn::num((string) $diff['added']), 'r' => Bn::num((string) $diff['removed'])]) }}</span>@endif
                @if ($diff && ! $diff['same'])<span style="font-weight:400;opacity:.7"> ({{ __('সবুজ: নতুন, লাল: বাদ গেছে') }})</span>@endif</p>
            @if ($diff && ! $diff['same'])
                <div style="max-height:24rem;overflow:auto;border-left:3px solid rgba(127,127,127,.3);padding-left:.8rem;margin-top:.5rem">{!! $diff['html'] !!}</div>
            @elseif (! $diff)
                <p style="margin:.4rem 0 0;opacity:.8">{{ __('আগের লেখাটি রাখা নেই, তাই বদল দেখানো গেল না। লেখাটি নিচে পড়ে নিন।') }}</p>
            @endif
        </div>
    </div>
@endif
