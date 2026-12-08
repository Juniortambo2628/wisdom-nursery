<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#F3F6F1;font-family:Arial,Helvetica,sans-serif;color:#14211A;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F6F1;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;">
    <tr><td style="background:#2D6A3E;padding:18px 24px;color:#ffffff;font-size:17px;font-weight:bold;">Wisdom Propagation Nursery</td></tr>
    <tr><td style="padding:24px;font-size:15px;line-height:1.55;">
        @yield('body')
    </td></tr>
    <tr><td style="padding:16px 24px;background:#F6F9F5;font-size:12px;color:#5B6B60;line-height:1.5;">
        @php $phones = collect(site_phones())->pluck('number')->filter()->implode(' · '); @endphp
        Questions? Reply to this email{{ $phones ? ' or call '.$phones : '' }}.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
