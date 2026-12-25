{{-- Part D: the one clear step on when a piece ends, on top of the "পরের লেখা" cards: the next episode of a serial,
     and for a signed-in reader the piece they left unfinished (App\Support\PieceEnd::next). Needs $peNext. --}}
@foreach ($peNext as $row)
    <a href="{{ $row['url'] }}" data-piece-next="{{ $row['kind'] }}" data-md-skip
        class="mt-3 flex min-h-16 items-center justify-between gap-3 rounded-2xl border-2 border-navy {{ $row['kind'] === 'episode' ? 'bg-navy text-white' : 'bg-sky-tint text-navy hover:bg-peach-light' }} px-4 py-3 print:hidden">
        <span class="min-w-0">
            <span class="block text-sm font-bold {{ $row['kind'] === 'episode' ? 'text-white' : 'text-navy' }}">{{ $row['label'] }}@if ($row['note']) · {{ $row['note'] }}@endif</span>
            <span class="block font-serif text-xl font-bold leading-snug {{ $row['kind'] === 'episode' ? 'text-white' : 'text-navy' }}">{{ $row['title'] }}</span>
        </span>
        <span aria-hidden="true" class="flex-none text-2xl {{ $row['kind'] === 'episode' ? 'text-white' : 'text-navy' }}">→</span>
    </a>
@endforeach
