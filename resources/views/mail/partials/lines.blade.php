{{-- A list of lines, each [label, amount or null], with an optional bold total row. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;border-collapse:collapse;font-size:15px;background:#F8F7F1;border-radius:14px;">
    @foreach ($rows as [$label, $amount])
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #E4EDD9;">{{ $label }}</td>
            <td style="padding:12px 16px;border-bottom:1px solid #E4EDD9;text-align:right;white-space:nowrap;">{{ $amount }}</td>
        </tr>
    @endforeach
    @foreach ($extra ?? [] as [$label, $amount])
        <tr><td style="padding:10px 16px;color:#4A5A50;">{{ $label }}</td><td style="padding:10px 16px;text-align:right;color:#4A5A50;">{{ $amount }}</td></tr>
    @endforeach
    @isset($total)
        <tr><td style="padding:14px 16px;font-weight:700;">Total</td><td style="padding:14px 16px;text-align:right;font-weight:700;color:#123524;font-size:17px;">{{ $total }}</td></tr>
    @endisset
</table>
