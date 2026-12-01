@props(['wide' => false])
{{-- D361 (B7): the margin ad of a piece (D111/D167) for other long pages: wide screens only, in the empty margin beside the
     content, starting a full screen down, sticky inside the margin. Its parent must be `relative`. A wide (1120px) page has
     room only from 1536px; a narrow one from 1280px (160px), 300px from 1600px. Phones never see it. --}}
<div class="absolute left-full top-[100svh] ml-6 hidden h-[calc(100%-100svh)] w-[160px] {{ $wide ? 'min-[1536px]:block' : 'min-[1280px]:block min-[1600px]:w-[300px]' }}">
    <div class="sticky top-24"><x-ad-slot spot="sidebar" :height="600" class="!my-0" /></div>
</div>
