{{-- Where the customer is in the four steps of a quote (as on the quote page). --}}
@php $steps = ['Request', 'Quote', 'Pay', 'Delivery']; @endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0 0;border-top:1px solid #E4EDD9;">
    <tr>
        @foreach ($steps as $i => $s)
            @php $n = $i + 1; $done = $n < $current; $now = $n === $current; @endphp
            <td align="center" width="25%" style="padding-top:18px;font-size:12px;font-weight:600;color:{{ $now ? '#123524' : ($done ? '#2D6A3E' : '#7A8A80') }};">
                <span style="display:inline-block;width:28px;height:28px;line-height:28px;border-radius:999px;font-size:13px;font-weight:700;background:{{ $now ? '#123524' : ($done ? '#C9DBB4' : '#EEF2EA') }};color:{{ $now ? '#ffffff' : '#123524' }};">{!! $done ? '&#10003;' : $n !!}</span><br>{{ $s }}
            </td>
        @endforeach
    </tr>
</table>
