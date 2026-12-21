{{-- D420: what just happened, said once. --}}
@if (is_array(session('adda')))
    <p role="status" class="mt-5 flex items-start gap-2 rounded-2xl p-4 text-lg font-bold {{ session('adda')[0] === 'ok' ? 'bg-navy text-white' : 'border-2 border-navy bg-peach-light' }}">
        <span aria-hidden="true">{{ session('adda')[0] === 'ok' ? '✓' : '⏳' }}</span><span>{{ session('adda')[1] }}</span>
    </p>
@endif
@if ($errors->any())
    <p role="alert" class="mt-5 rounded-2xl border-2 border-red bg-white p-4 text-lg font-bold text-red-dark">{{ $errors->first() }}</p>
@endif
