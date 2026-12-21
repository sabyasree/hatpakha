{{-- D453: what a desk post is about: the piece, or the week of পাঠকের কলম. Needs $p; $dark on navy. --}}
@php $aboutCls = 'mt-3 flex min-h-12 w-full items-center justify-between gap-2 rounded-2xl border-2 px-4 py-2 text-lg font-bold sm:w-fit '.(($dark ?? false) ? 'border-white text-white' : 'border-navy bg-white text-navy'); @endphp
@if ($p->piece && $p->piece->isLive())
    <a href="{{ $p->piece->url() }}" class="{{ $aboutCls }}"><span>লেখাটি পড়ুন: “{{ \Illuminate\Support\Str::limit($p->piece->title, 60) }}”</span><span aria-hidden="true">→</span></a>
@elseif ($p->prompt && $p->prompt->status === 'published')
    <a href="{{ $p->prompt->url() }}" class="{{ $aboutCls }}"><span>বাছাই লেখাগুলো পড়ুন</span><span aria-hidden="true">→</span></a>
@endif
