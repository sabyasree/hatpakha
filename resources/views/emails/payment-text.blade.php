{{-- D473: plain-text part (never shown as HTML): written unescaped --}}
{!! $title !!}

@foreach ($lines as $line)
{!! $line !!}

@endforeach
@if ($button && $url)
{!! $button !!}: {!! $url !!}

@endif
@if ($receipt)
@foreach ($receipt as [$label, $value])
{!! $label !!}: {!! $value !!}
@endforeach
{!! $operator !!}

@endif
@if ($small)
{!! $small !!}@if ($smallUrl) {!! $smallUrl !!}@endif

@endif
{!! $bn ? 'টাকা ফেরতের নিয়ম' : 'Refund policy' !!}: {!! \App\Support\Url::to('/refund-policy') !!}
