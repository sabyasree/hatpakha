{{-- D488: the ছোটদের door's own landing, on top of the children's section (/category/chhotoder/): five picture tiles, each to
     a page that opens today (App\Support\KidsDoor::tiles). Real pictures where the files are there (a sheet's preview, a
     coloring picture), drawn letters for the rest. A phone: two across; a computer: five in a row. The two English pages
     say so in their line. $ktSection: the section's address. --}}
@php
    $ktTiles = \App\Support\KidsDoor::tiles($ktSection);
    $ktFile = fn (string $path) => is_file(public_path($path)) ? asset($path) : null;
    $ktPics = [
        'trace' => $ktFile('images/previews/bangla-bornomala-worksheet.webp'),
        'color' => $ktFile('images/coloring/owl-coloring-page-share.jpg'),
        'sheet' => $ktFile('images/previews/alphabet-tracing-worksheets.webp'),
    ];
    $ktGround = ['book' => 'bg-peach', 'letters' => 'bg-sky-tint', 'trace' => 'bg-pink', 'color' => 'bg-sky-light', 'sheet' => 'bg-peach-light'];
@endphp
@if (count($ktTiles) >= 3)
    <nav class="mt-6" aria-labelledby="kids-door-h" data-kids-door>
        <h2 id="kids-door-h" class="font-display text-2xl font-extrabold">ছোটদের জন্য যা আছে</h2>
        <ul class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($ktTiles as [$ktName, $ktLine, $ktHref, $ktKind, $ktEn])
                <li class="flex min-w-0">
                    <a href="{{ $ktHref }}" class="flex min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border-2 border-navy bg-white shadow-[3px_3px_0_#13212C] hover:bg-paper" data-kids-tile="{{ $ktKind }}">
                        <span class="relative grid h-24 place-items-center overflow-hidden border-b-2 border-navy {{ $ktGround[$ktKind] }}" aria-hidden="true">
                            @if ($ktPics[$ktKind] ?? null)
                                <img src="{{ $ktPics[$ktKind] }}" alt="" width="160" height="{{ $ktKind === 'color' ? 84 : 207 }}" loading="lazy" decoding="async" class="{{ $ktKind === 'color' ? 'w-[86%] -rotate-3' : 'mt-10 w-[58%] rotate-3' }} rounded border-2 border-navy bg-white shadow-[3px_3px_0_#13212C]">
                            @elseif ($ktKind === 'book')
                                <span class="font-hand text-4xl leading-none text-navy">গল্প</span>
                            @else
                                <span class="font-hand text-4xl leading-none text-sky-night">অ আ ক খ</span>
                            @endif
                        </span>
                        <span class="flex flex-1 flex-col px-3 py-2.5">
                            <span class="text-lg font-extrabold leading-snug">{{ $ktName }}</span>
                            <span class="mt-0.5 text-[15px] leading-snug text-navy">{{ $ktLine }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
