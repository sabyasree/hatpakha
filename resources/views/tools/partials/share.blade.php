{{-- D379 (marketing review): every tool can be sent on, right under the tool. Links carry the D183-style tags so the
     analyst can see which tool's shares bring people back (utm_campaign = the tool). Copy uses app.js [data-copy]. --}}
@php
    $u = \App\Support\Tools::url($slug);
    $tag = fn (string $src) => $u.'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = $tool['name'].': বিনামূল্যে, হাতপাখায়';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 px-4 font-bold';
@endphp
<div class="mt-6 rounded-2xl border-2 border-rule bg-white p-4" data-tool-share>
    <p class="text-center text-sm font-bold text-ink2">কাজে লাগলে বন্ধুকে পাঠান</p>
    <div class="mt-2 flex flex-wrap items-center justify-center gap-2">
        <a href="https://wa.me/?text={{ rawurlencode($line.' — '.$tag('whatsapp')) }}" rel="noopener" target="_blank" class="{{ $btn }} border-red bg-white text-red" aria-label="হোয়াটসঅ্যাপে পাঠান">হোয়াটসঅ্যাপ</a>
        <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($tag('facebook')) }}" rel="noopener" target="_blank" class="{{ $btn }} border-navy bg-white" aria-label="ফেসবুকে শেয়ার">ফেসবুক</a>
        <button type="button" data-copy="{{ $tag('copy') }}" data-copied="✓ কপি হয়েছে" class="{{ $btn }} border-navy bg-white">লিংক কপি</button>
    </div>
</div>
