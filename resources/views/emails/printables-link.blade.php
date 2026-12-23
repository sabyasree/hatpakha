{{-- D469: the mail with a pack's link (or the library's). Inline styles only; logo palette; all text escaped.
     English for every language but Bengali. The postal address line only when MAIL_POSTAL_ADDRESS is set. --}}
<!doctype html>
<html lang="{{ $bn ? 'bn' : 'en' }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>{{ $subject }}</title></head>
<body style="margin:0;background:#FFFBF4;font-family:{{ $bn ? "'Noto Sans Bengali','Anek Bangla'," : '' }}Arial,Helvetica,sans-serif;color:#13212C">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFFBF4"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border:1px solid #E8DCCB;border-radius:14px;table-layout:fixed;word-break:break-word;overflow-wrap:anywhere">
    <tr><td style="background:#13212C;border-radius:14px 14px 0 0;padding:22px 28px">
        <table role="presentation" cellpadding="0" cellspacing="0"><tr>
            <td valign="middle" style="padding-right:12px"><img src="{{ asset('images/mail-mark.png') }}" width="40" height="40" alt="" style="display:block;border:0"></td>
            <td valign="middle">
                <div style="color:#FFFFFF;font-size:28px;font-weight:700;line-height:1.2">{{ $bn ? 'হাতপাখা' : 'Hatpakha' }}</div>
                <div style="color:#EFC08D;font-size:14px;line-height:1.5;margin-top:4px">{{ $bn ? 'অভিভাবক ও শিক্ষকদের জন্য ছাপার পাতা' : 'Free printables for parents and teachers' }}</div>
            </td>
        </tr></table>
    </td></tr>
    <tr><td height="3" style="background:#CB1B32;font-size:0;line-height:0">&nbsp;</td></tr>
    <tr><td height="2" style="background:#EFC08D;font-size:0;line-height:0">&nbsp;</td></tr>
    <tr><td style="padding:26px 28px 10px;font-size:17px;line-height:1.7">
        <h1 style="font-size:22px;line-height:1.4;margin:0 0 14px">{{ $title }}</h1>
        @foreach ($lines as $line)<p style="margin:0 0 14px">{{ $line }}</p>@endforeach
        <p style="margin:8px 0 18px"><a href="{{ $url }}" style="display:inline-block;background:#CB1B32;color:#FFFFFF;text-decoration:none;border-radius:999px;padding:13px 28px;font-weight:700;font-size:17px">{{ $button }}</a></p>
        <p style="margin:0 0 14px;font-size:15px;color:#4D5A63">{{ $bn ? 'মাসে মোটামুটি দু’বার নতুন ছাপার পাতার খবর এই ঠিকানায় যাবে। আপনি এটি না চেয়ে থাকলে কিছু করতে হবে না: লিংক না খুললে আর কোনও চিঠি যাবে না।' : 'New free printables will come to this address about twice a month. If you did not ask for this, do nothing: unless the link is opened, no more e-mail is sent.' }}</p>
    </td></tr>
    <tr><td style="border-top:1px solid #E8DCCB;padding:14px 28px;font-size:13px;color:#4D5A63;line-height:1.6">
        @if ($bn)
            এই ই-মেল এসেছে কারণ hatpakha.com-এর ছাপার পাতায় এই ঠিকানা দেওয়া হয়েছিল।
            <a href="{{ $libraryUrl }}" style="color:#1A86C2">ছাপার পাতার তালিকা</a> · <a href="{{ $unsubscribeUrl }}" style="color:#1A86C2">এক ক্লিকে বন্ধ করুন</a>
        @else
            You are getting this e-mail because this address was entered on a free printables page at hatpakha.com.
            <a href="{{ $libraryUrl }}" style="color:#1A86C2">Your printables library</a> · <a href="{{ $unsubscribeUrl }}" style="color:#1A86C2">Unsubscribe</a>
        @endif
        @if ($postal !== '')<br>{{ $postal }}@endif
    </td></tr>
</table></td></tr></table>
</body></html>
