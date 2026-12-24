{{-- D473: a mail about a payment (receipt, bundle link, sponsor booking, monthly support). Inline styles only; logo
     palette; all text escaped. Bengali for the magazine's supporters and sponsors, English for the printable bundles. --}}
<!doctype html>
<html lang="{{ $bn ? 'bn' : 'en' }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>{{ $subject }}</title></head>
<body style="margin:0;background:#FFFBF4;font-family:{{ $bn ? "'Noto Sans Bengali','Anek Bangla'," : '' }}Arial,Helvetica,sans-serif;color:#13212C">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFFBF4"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border:1px solid #E8DCCB;border-radius:14px;table-layout:fixed;word-break:break-word;overflow-wrap:anywhere">
    <tr><td style="background:#13212C;border-radius:14px 14px 0 0;padding:22px 28px">
        <table role="presentation" cellpadding="0" cellspacing="0"><tr>
            <td valign="middle" style="padding-right:12px"><img src="{{ asset('images/mail-mark.png') }}" width="40" height="40" alt="" style="display:block;border:0"></td>
            <td valign="middle"><div style="color:#FFFFFF;font-size:28px;font-weight:700;line-height:1.2">{{ $bn ? 'হাতপাখা' : 'Hatpakha' }}</div></td>
        </tr></table>
    </td></tr>
    <tr><td height="3" style="background:#CB1B32;font-size:0;line-height:0">&nbsp;</td></tr>
    <tr><td height="2" style="background:#EFC08D;font-size:0;line-height:0">&nbsp;</td></tr>
    <tr><td style="padding:26px 28px 10px;font-size:17px;line-height:1.7">
        <h1 style="font-size:22px;line-height:1.4;margin:0 0 14px">{{ $title }}</h1>
        @foreach ($lines as $line)<p style="margin:0 0 14px">{{ $line }}</p>@endforeach
        @if ($button && $url)
            <p style="margin:8px 0 18px"><a href="{{ $url }}" style="display:inline-block;background:#CB1B32;color:#FFFFFF;text-decoration:none;border-radius:999px;padding:13px 28px;font-weight:700;font-size:17px">{{ $button }}</a></p>
        @endif
        @if ($receipt)
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 16px;background:#FBEBD8;border-radius:10px">
                <tr><td colspan="2" style="padding:12px 16px 4px;font-weight:700;font-size:15px">{{ $bn ? 'রসিদ' : 'Receipt' }}</td></tr>
                @foreach ($receipt as [$label, $value])
                    <tr><td style="padding:3px 16px;font-size:15px;color:#4D5A63;width:40%" valign="top">{{ $label }}</td><td style="padding:3px 16px;font-size:15px" valign="top">{{ $value }}</td></tr>
                @endforeach
                <tr><td colspan="2" style="padding:6px 16px 12px;font-size:13px;color:#4D5A63">{{ $operator }}</td></tr>
            </table>
        @endif
        @if ($small)
            <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#4D5A63">{{ $small }}@if ($smallUrl && $smallLink) <a href="{{ $smallUrl }}" style="display:inline-block;padding:10px 4px;font-size:16px;color:#12304A;font-weight:700;text-decoration:underline">{{ $smallLink }}</a>@endif</p>
        @endif
    </td></tr>
    <tr><td style="border-top:1px solid #E8DCCB;padding:14px 28px;font-size:13px;color:#4D5A63;line-height:1.6">
        {{ $bn ? 'এই ই-মেল এসেছে কারণ hatpakha.com-এ এই ঠিকানা দিয়ে টাকা দেওয়া বা জায়গা নেওয়া হয়েছিল। প্রশ্ন থাকলে:' : 'You are getting this e-mail because this address was used for a payment at hatpakha.com. Questions:' }}
        <a href="{{ \App\Support\Url::to('/contact-us') }}" style="color:#12304A">{{ $bn ? 'যোগাযোগ' : 'Contact us' }}</a> ·
        <a href="{{ \App\Support\Url::to('/refund-policy') }}" style="color:#12304A">{{ $bn ? 'টাকা ফেরতের নিয়ম' : 'Refund policy' }}</a>
    </td></tr>
</table></td></tr></table>
</body></html>
