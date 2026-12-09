@php
    use App\Commerce\Models\QuoteStatus;
    $paid = in_array($quote->status, [QuoteStatus::Paid, QuoteStatus::Fulfilled], true);
    $closed = ! $paid && ($quote->status === QuoteStatus::Cancelled || $quote->status === QuoteStatus::Expired || $quote->isExpired());
    $failed = ! $paid && ! $waiting && $quote->last_payment_error;
    $first = Str::before($quote->customer_name, ' ');
@endphp
<x-layouts.site :title="'Quote '.$quote->number" :floating-whatsapp="false">
    <div class="container-page py-10 lg:py-14">
        <h1 class="text-5xl lg:text-6xl">@if ($paid) Payment received @elseif ($closed) Quote {{ $quote->status === QuoteStatus::Cancelled ? 'cancelled' : 'expired' }} @else Your quote @endif</h1>
        <p class="mt-3 text-ink/80">Quote <strong class="font-semibold text-ink">{{ $quote->number }}</strong>@if (! $paid && ! $closed && $quote->valid_until) · valid until {{ $quote->valid_until->format('j F Y') }}@endif</p>

        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_440px]">
            <section class="rounded-card border-2 border-mpesa bg-white p-6 sm:p-8"
                     x-data="{ tries: 0,
                               init() { if ({{ $waiting ? 'true' : 'false' }}) setTimeout(() => this.poll(), 4000) },
                               poll() {
                                   if (this.tries++ > 75) return;
                                   fetch(@js(route('commerce.pay.status', $quote->pay_token)), { headers: { Accept: 'application/json' } })
                                       .then(r => r.json())
                                       .then(d => { if (d.paid || d.payment_status !== 'pending') { window.location.reload() } else { setTimeout(() => this.poll(), 4000) } })
                                       .catch(() => setTimeout(() => this.poll(), 8000))
                               } }">
                @if ($paid)
                    <div class="flex items-start gap-4">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-mpesa text-white"><x-glyph name="check" class="h-6 w-6" /></span>
                        <div>
                            <h2 class="text-2xl">Thank you, {{ $first }}!</h2>
                            <p class="mt-2 text-ink/80">We've received your payment for quote {{ $quote->number }}@if ($quote->invoice?->payment_reference) (M-Pesa {{ $quote->invoice->payment_reference }})@endif. Your invoice is in your email too.</p>
                            @if ($quote->invoice)
                                <a href="{{ route('commerce.pay.invoice', $quote->pay_token) }}" class="btn-dark mt-5 inline-flex">Download invoice {{ $quote->invoice->number }}</a>
                            @endif
                        </div>
                    </div>
                    @include('pages.partials.quote-delivery')
                @elseif ($closed)
                    <div class="rounded-2xl bg-mist p-5 sm:p-6" role="status">
                        <h2 class="text-2xl">This quote can't be paid any more</h2>
                        <p class="mt-2 text-ink/80">{{ $quote->status === QuoteStatus::Cancelled ? 'It was cancelled.' : 'It passed its validity date.' }} Prices and stock change with the seasons, so ask us for an updated quote.</p>
                        <a href="{{ route('quote.show') }}" class="btn-dark mt-5 inline-flex">Ask for a new quote</a>
                    </div>
                @else
                    @if ($waiting)
                        <div class="flex flex-col gap-6 rounded-2xl bg-mist p-5 sm:flex-row sm:items-center sm:p-6">
                            <div class="mx-auto w-36 shrink-0 rounded-[22px] border-[6px] border-forest bg-white p-3 text-[12px] leading-tight sm:mx-0" aria-hidden="true">
                                <p class="font-bold">M-PESA</p>
                                <p class="mt-1">Pay {{ ksh($quote->payableAmount()) }} to WISDOM PROPAGATION NURSERY?</p>
                                <p class="mt-2">Enter M-PESA PIN</p>
                                <div class="mt-1 h-4 rounded border border-ink/20"></div>
                                <div class="mt-2 flex gap-1"><span class="flex-1 rounded bg-ink/10 py-0.5 text-center">Cancel</span><span class="flex-1 rounded bg-mpesa py-0.5 text-center text-white">OK</span></div>
                            </div>
                            <div role="status" aria-live="polite">
                                <h2 class="text-2xl">Check your phone</h2>
                                <p class="mt-2 text-ink/80">We've sent an M-Pesa prompt to {{ $phone }}. Enter your PIN to pay. This page updates by itself once the payment goes through, and your invoice comes straight after.</p>
                            </div>
                        </div>
                    @else
                        <div class="rounded-2xl bg-mist p-5 sm:p-6" role="status">
                            @if ($failed)
                                <h2 class="text-2xl">The payment didn't go through</h2>
                                <p class="mt-2 text-ink/80">{{ $quote->last_payment_error }} You can send the prompt again below.</p>
                            @else
                                <h2 class="text-2xl">Pay {{ ksh($quote->payableAmount()) }} with <span class="whitespace-nowrap">M-Pesa</span></h2>
                                <p class="mt-2 text-ink/80">Enter your M-Pesa number and we'll send a prompt to your phone. Confirm it with your PIN and your invoice comes straight away.</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('commerce.pay.start', $quote->pay_token) }}" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-start">
                            @csrf
                            <x-field name="phone" label="M-Pesa phone number" type="tel" :value="old('phone', $phone)" required class="flex-1" />
                            <button class="btn-mpesa sm:mt-7">{{ $failed ? 'Send prompt again' : 'Pay '.ksh($quote->payableAmount()) }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('commerce.pay.code', $quote->pay_token) }}" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-start">
                        @csrf
                        <x-field name="mpesa_code" label="Paid another way? Enter the M-Pesa code" placeholder="e.g. SKL4H7XXXX" class="flex-1" autocomplete="off" maxlength="10" />
                        <button class="btn-dark sm:mt-7">Send code</button>
                    </form>
                @endif
            </section>

            <section class="card self-start p-6 sm:p-8">
                <h2 class="text-2xl sm:text-3xl">Quote summary</h2>
                <ul class="mt-6 divide-y divide-ink/10">
                    @foreach ($quote->lines as $line)
                        <li class="flex items-start gap-4 py-4">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $line->description }}</p>
                                <p class="text-sm text-ink/70">{{ number_format($line->quantity) }} × {{ money($line->unit_price) }}{{ $line->unit ? ' '.$line->unit : '' }}</p>
                            </div>
                            <span class="shrink-0 whitespace-nowrap font-semibold">{{ money($line->line_subtotal) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="space-y-3 border-t border-ink/10 pt-5">
                    @foreach ($quote->tax_breakdown ?? [] as $t)
                        <div class="flex justify-between text-ink/80"><span>{{ $t['label'] }}</span><span>{{ money($t['tax']) }}</span></div>
                    @endforeach
                    <div class="flex justify-between text-xl font-semibold"><span>Total</span><span class="text-forest">{{ money($quote->total) }}</span></div>
                </div>
                @if ($quote->notes)<p class="mt-5 text-sm text-ink/80">{!! nl2br(e($quote->notes)) !!}</p>@endif
                <a href="{{ route('commerce.pay.pdf', $quote->pay_token) }}" class="mt-6 inline-flex text-sm font-semibold text-forest underline">Download the quote (PDF)</a>
            </section>
        </div>
    </div>
</x-layouts.site>
