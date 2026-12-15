{{-- D379/D433: every tool can be sent on, right under the tool, as one quiet line. Links carry the D183-style tags so the
     analyst can see which tool's shares bring people back (utm_campaign = the tool). Copy uses app.js [data-copy]. --}}
@php
    $u = \App\Support\Tools::url($slug);
    $tag = fn (string $src) => $u.'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = $tool['name'].': বিনামূল্যে, হাতপাখায়';
@endphp
<x-tool.share label="কাজে লাগলে বন্ধুকে পাঠান:" :copy="$tag('copy')" copy-label="লিংক কপি" copied="✓ কপি হয়েছে" :links="[
    ['হোয়াটসঅ্যাপ', 'https://wa.me/?text='.rawurlencode($line.' — '.$tag('whatsapp')), 'হোয়াটসঅ্যাপে পাঠান'],
    ['ফেসবুক', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($tag('facebook')), 'ফেসবুকে শেয়ার'],
]" />
