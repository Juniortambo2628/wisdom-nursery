{{-- Every customer and team email. Styled after the home page hero: forest band, letter-spaced name,
     frosted pill, Fraunces headline with a moss italic accent. Inline styles only (email clients);
     Fraunces and Inter load where the client allows web fonts, otherwise Georgia and Arial. --}}
@php
    $serif = "'Fraunces','Fraunces Variable',Georgia,'Times New Roman',serif";
    $sans = "'Inter','Inter Variable',Arial,Helvetica,sans-serif";
    $phones = collect(site_phones())->pluck('number')->filter()->implode(' · ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ trim($__env->yieldContent('headline', 'Wisdom Propagation Nursery')) }}</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;1,9..144,500&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    @media (max-width: 620px) {
        .wn-pad { padding-left: 20px !important; padding-right: 20px !important; }
        .wn-headline { font-size: 34px !important; }
    }
    a { color: #2D6A3E; }
</style>
</head>
<body style="margin:0;padding:0;background:#E4EDD9;font-family:{{ $sans }};color:#14211A;-webkit-font-smoothing:antialiased;">
@hasSection('preheader')
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">@yield('preheader')</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#E4EDD9;">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;border-radius:20px;overflow:hidden;background:#ffffff;">

    {{-- Header: the logo, as on the site --}}
    <tr><td align="center" style="background:#E4EDD9;padding:8px 24px 16px;">
        <a href="{{ url('/') }}" style="text-decoration:none;"><img src="{{ asset('images/logo.png') }}" width="73" height="80" alt="Wisdom Nursery" style="display:block;border:0;width:73px;height:80px;"></a>
    </td></tr>

    {{-- Hero band --}}
    <tr><td align="center" class="wn-pad" style="background:#123524;padding:40px 36px 44px;text-align:center;">
        <p style="margin:0;font-family:{{ $sans }};font-size:13px;font-weight:700;letter-spacing:6px;text-transform:uppercase;color:#ffffff;">Wisdom Propagation Nursery</p>
        @hasSection('eyebrow')
            <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:18px auto 0;">
                <tr><td style="background:#2A4A39;border:1px solid #4E6B5B;border-radius:999px;padding:8px 18px;font-family:{{ $sans }};font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#ffffff;">
                    <span style="color:#8FB36B;">&#9679;</span>&nbsp; @yield('eyebrow')
                </td></tr>
            </table>
        @endif
        <h1 class="wn-headline" style="margin:22px 0 0;font-family:{{ $serif }};font-size:42px;line-height:1.1;font-weight:500;color:#ffffff;">
            @yield('headline', 'Wisdom Propagation Nursery')
            @hasSection('accent')<br><em style="font-style:italic;color:#8FB36B;">@yield('accent')</em>@endif
        </h1>
    </td></tr>

    {{-- Body --}}
    <tr><td class="wn-pad" style="padding:32px 36px 36px;font-family:{{ $sans }};font-size:16px;line-height:1.6;color:#14211A;">
        @yield('body')
    </td></tr>

    {{-- Footer --}}
    <tr><td class="wn-pad" style="background:#0D2A1C;padding:24px 36px;font-family:{{ $sans }};font-size:13px;line-height:1.6;color:#C9DBB4;text-align:center;">
        <p style="margin:0;font-family:{{ $serif }};font-size:18px;color:#ffffff;">Growing Green. <em style="color:#8FB36B;">Cultivating Prosperity.</em></p>
        <p style="margin:10px 0 0;">Questions? Reply to this email{{ $phones ? ' or call '.$phones : '' }}.</p>
        <p style="margin:6px 0 0;"><a href="{{ url('/') }}" style="color:#C9DBB4;">{{ preg_replace('#^https?://#', '', rtrim(url('/'), '/')) }}</a>@if (setting('address')) · {{ setting('address') }}@endif</p>
    </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
