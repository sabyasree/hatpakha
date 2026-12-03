{{-- D374: the writer's share kit inside the go-live e-mail. E-mail-safe: tables, inline styles, no SVG (Gmail drops it),
     no script. The card is drawn in HTML so it shows even with pictures off; the real picture files come from the
     kit page in four sizes. On a computer the card and buttons sit side by side; on a phone they stack by themselves. --}}
@php
    $f = "font-family:'Noto Sans Bengali','Nirmala UI','Kohinoor Bangla','Bangla Sangam MN','Vrinda',sans-serif;";
    $btn = 'display:block;padding:12px 16px;border-radius:999px;font-size:17px;font-weight:bold;line-height:1.3;text-align:center;text-decoration:none;margin:0 0 10px;';
    $size = 'display:block;border:2px solid #13212C;border-radius:14px;background-color:#FFFFFF;padding:8px 4px 9px;text-align:center;text-decoration:none;color:#13212C;font-weight:bold;font-size:15px;line-height:1.25;';
@endphp
<table class="hp-kit" role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 22px;background-color:#FFFBF4;border:2px solid #13212C;border-radius:16px;">
<tr><td style="padding:18px 18px 8px;{{ $f }}">
<div class="hp-kit-label" style="font-size:13px;font-weight:bold;color:#CB1B32;">আপনার শেয়ার-কিট</div>
<div class="hp-kit-text" style="font-size:21px;font-weight:bold;line-height:1.35;color:#13212C;margin:2px 0 4px;">এক ছোঁয়ায় বন্ধুদের জানান</div>
<div class="hp-kit-sub" style="font-size:15px;line-height:1.6;color:#4D5A63;margin:0 0 16px;">যত বেশি মানুষ পড়বেন, তত বেশি মতামত আসবে। ছবি আর লেখা তৈরি আছে।</div>

<div style="font-size:0;text-align:center;">
<!--[if mso]><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td width="212" valign="top"><![endif]-->
<div style="display:inline-block;width:100%;max-width:212px;vertical-align:top;padding-bottom:14px;">
<a href="{{ $d['card'] }}" style="display:block;margin:0 8px;text-decoration:none;color:#13212C;" aria-label="লেখার ছবি">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="hp-kit-card" style="background-color:#FFFBF4;border:2px solid #13212C;border-radius:12px;">
<tr><td style="background-color:#13212C;border-radius:9px 9px 0 0;padding:10px 14px;{{ $f }}font-size:13px;font-weight:bold;color:#FFFBF4;text-align:left;">আমার লেখা হাতপাখায়</td></tr>
<tr><td style="padding:16px 14px 6px;text-align:left;{{ $f }}">
@if ($d['section'] !== '')<span style="display:inline-block;background-color:#CB1B32;color:#FFFFFF;font-size:12px;font-weight:bold;padding:1px 10px;border-radius:999px;">{{ $d['section'] }}</span>@endif
<div style="font-size:24px;font-weight:bold;line-height:1.25;color:#13212C;margin:8px 0 6px;">{{ $d['title'] }}</div>
@if ($d['by'] !== '')<div style="font-size:14px;font-weight:bold;color:#4D5A63;">— {{ $d['by'] }}</div>@endif
</td></tr>
<tr><td style="padding:22px 14px 12px;{{ $f }}">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
<td style="text-align:left;vertical-align:bottom;{{ $f }}font-size:11px;line-height:1.3;"><span style="color:#4D5A63;">পুরো লেখাটি পড়ুন</span><br><b style="font-size:14px;color:#13212C;">hatpakha.com</b></td>
<td width="40" style="vertical-align:bottom;"><img src="{{ asset('images/mail-mark.png') }}" width="36" height="36" alt="" style="display:block;border:0;"></td>
</tr></table>
</td></tr>
</table>
</a>
</div>
<!--[if mso]></td><td width="260" valign="top"><![endif]-->
<div style="display:inline-block;width:100%;max-width:260px;vertical-align:top;text-align:left;{{ $f }}font-size:16px;"><div style="padding:0 2px 0 6px;">
<a href="{{ $d['whatsapp'] }}" target="_blank" rel="noopener" style="{{ $btn }}background-color:#CB1B32;border:2px solid #CB1B32;color:#FFFFFF;{{ $f }}">হোয়াটসঅ্যাপে পাঠান</a>
<a href="{{ $d['facebook'] }}" target="_blank" rel="noopener" class="hp-kit-navy" style="{{ $btn }}background-color:#13212C;border:2px solid #13212C;color:#FFFFFF;{{ $f }}">ফেসবুকে দিন</a>
<a href="{{ $d['instagram'] }}" target="_blank" rel="noopener" class="hp-kit-line" style="{{ $btn }}background-color:#FFFFFF;border:2px solid #13212C;color:#13212C;{{ $f }}">ইনস্টাগ্রামে দিন</a>
<div class="hp-kit-sub" style="font-size:13.5px;line-height:1.5;color:#4D5A63;margin:2px 4px 0;">বোতাম চাপলে হোয়াটসঅ্যাপ বা ফেসবুক খুলবে, লেখা আর লিংক বসানো থাকবে। পাঠানোর আগে নিজের কথা যোগ করতে পারেন।</div>
</div></div>
<!--[if mso]></td></tr></table><![endif]-->
</div>

<div class="hp-kit-sub" style="font-size:14px;font-weight:bold;color:#4D5A63;margin:18px 0 8px;">ছবিটি নামিয়ে নিন</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
@foreach ([['square', 'বর্গ', 'ইনস্টাগ্রাম'], ['tall', 'লম্বা', 'স্ট্যাটাস · স্টোরি'], ['wide', 'চওড়া', 'ফেসবুক পোস্ট']] as $i => [$k, $a, $b])
<td width="33%" style="padding:0 {{ $i < 2 ? 4 : 0 }}px 0 {{ $i ? 4 : 0 }}px;vertical-align:top;"><a href="{{ $d[$k] }}" target="_blank" rel="noopener" class="hp-kit-line" style="{{ $size }}{{ $f }}">{{ $a }}<br><span class="hp-kit-sub" style="font-weight:normal;font-size:12.5px;color:#4D5A63;">{{ $b }}</span></a></td>
@endforeach
</tr></table>

<div class="hp-kit-sub" style="font-size:14px;font-weight:bold;color:#4D5A63;margin:20px 0 8px;">নিজে লিখে দিতে চাইলে, এটা কপি করুন</div>
<div class="hp-kit-copy" style="border:2px dashed #EFC08D;border-radius:14px;background-color:#FFFFFF;padding:12px 14px;font-size:16px;line-height:1.65;color:#13212C;{{ $f }}">{{ $d['text'] }}</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:14px;">
@foreach (array_filter([
    $d['writer'] !== '' ? [$d['writer'], 'আপনার লেখক-পাতা', 'সব লেখা এক লিংকে: '.$d['writer_label']] : null,
    [$d['mine'], 'প্রকাশের শংসাপত্র', 'দু-এক দিনের মধ্যে পাবেন; “আমার লেখা” পাতায় থাকবে'],
    [$d['card'], 'সব এক পাতায় খুলুন', 'ছবির মাপ বদলান, লেখা কপি করুন, ফোন থেকে শেয়ার করুন'],
]) as [$href, $a, $b])
<tr><td class="hp-kit-rule" style="padding:10px 0;border-top:1px solid #E8DCCB;{{ $f }}">
<a href="{{ $href }}" class="hp-kit-text" style="color:#13212C;font-weight:bold;font-size:16px;text-decoration:underline;">{{ $a }}</a>
<div class="hp-kit-sub" style="font-size:13.5px;line-height:1.5;color:#4D5A63;word-break:break-word;">{{ $b }}</div>
</td></tr>
@endforeach
</table>
</td></tr>
</table>
