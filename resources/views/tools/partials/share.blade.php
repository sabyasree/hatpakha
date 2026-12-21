{{-- D379/D433: every tool can be sent on, right under the tool, as one quiet line. Links carry the D183-style tags so the
     analyst can see which tool's shares bring people back (utm_campaign = the tool). Copy uses app.js [data-copy]. --}}
@php
    $variant ??= null;
    $u = $variant['url'] ?? \App\Support\Tools::url($slug);   // D455: a variant page shares its own address
    $tpEn = ($variant['lang'] ?? 'bn') === 'en';
    $tag = fn (string $src) => $u.'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = $tpEn ? ucfirst($tool['en']).': free, on Hatpakha' : ($variant['h1'] ?? $tool['name']).': বিনামূল্যে, হাতপাখায়';
@endphp
@if ($tpEn)
<x-tool.share label="Useful? Send it to a friend:" :copy="$tag('copy')" :links="[
    ['WhatsApp', 'https://wa.me/?text='.rawurlencode($line.' — '.$tag('whatsapp')), 'Send on WhatsApp'],
    ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($tag('facebook')), 'Share on Facebook'],
]" />
@else
<x-tool.share label="কাজে লাগলে বন্ধুকে পাঠান:" :copy="$tag('copy')" copy-label="লিংক কপি" copied="✓ কপি হয়েছে" :links="[
    ['হোয়াটসঅ্যাপ', 'https://wa.me/?text='.rawurlencode($line.' — '.$tag('whatsapp')), 'হোয়াটসঅ্যাপে পাঠান'],
    ['ফেসবুক', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($tag('facebook')), 'ফেসবুকে শেয়ার'],
]" />
@endif
