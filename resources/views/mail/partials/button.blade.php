{{-- A pill button like the site's: forest (btn-dark), or M-Pesa green for paying. --}}
@php $bg = ($mpesa ?? false) ? '#3D9B35' : '#123524'; @endphp
<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:28px auto;">
    <tr><td align="center" bgcolor="{{ $bg }}" style="background:{{ $bg }};border-radius:999px;">
        <a href="{{ $url }}" style="display:inline-block;padding:15px 30px;font-family:'Inter',Arial,Helvetica,sans-serif;font-size:16px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:999px;">{{ $label }}</a>
    </td></tr>
</table>
