{{-- D512: the stuck background jobs, for the owner to read before choosing what to do. --}}
@php use App\Support\Bn; @endphp
<div style="display:grid;gap:.5rem">
    <p>{{ __('এগুলো সাইটের পেছনের কাজ, যা করতে গিয়ে ভুল হয়েছে এবং থেমে আছে। পাঠকেরা এর কিছু দেখেন না।') }}</p>
    @forelse ($jobs as $job)
        <div style="border:1px solid rgba(127,127,127,.3);border-radius:.6rem;padding:.55rem .8rem">
            <b>{{ $job['what'] }}</b>
            @if ($job['at']) <span style="opacity:.75;font-size:.85rem">· {{ Bn::num($job['at']->timezone('Asia/Kolkata')->format('d/m/Y H:i')) }}</span> @endif
            <div style="font-size:.85rem;opacity:.85;overflow-wrap:anywhere" dir="ltr">{{ $job['why'] }}</div>
        </div>
    @empty
        <p><b>{{ __('এখন কোনো কাজ আটকে নেই।') }}</b></p>
    @endforelse
    @if ($total > count($jobs))
        <p style="opacity:.75;font-size:.85rem">{{ __('আরও') }} {{ Bn::num((string) ($total - count($jobs))) }}{{ __('টি আছে; উপরে সবচেয়ে নতুনগুলো।') }}</p>
    @endif
</div>
