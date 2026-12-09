# Quotes and payments (OKJT Commerce)

How a quote request becomes a paid order with an invoice. Only one step needs a person: checking the prices and pressing **Send**.

## The flow

1. **The customer asks for a quote** on the website. They get an acknowledgement straight away: by email, or by SMS if they gave no email. The team gets the usual alert.
2. **Staff build the quote.** In the dashboard, go to **Orders > Quote requests**, then **Build quote**. A draft opens with every plant priced from its quote prices (or its usual price). For each line you can:
   - pick a ready price from **Price option** (ranges show their limits) or type a price;
   - change the quantity, unit or tax class;
   - add delivery or any other item with **Add an item**.

   Totals and any VAT update as you type.
3. **Press Save and send.** The customer gets an email with the quote PDF and a **Pay with M-Pesa** button, plus an SMS with the link. The quote is valid for 7 days (change this in **Site settings > Quotes and tax**).
4. **The customer pays.** On the quote's page they enter their M-Pesa number and confirm the prompt with their PIN. The page shows the result by itself.
5. **On success:**
   - the quote is marked paid;
   - invoice `WN-INV-<year>-<n>` is issued and emailed, and a receipt goes by SMS;
   - the team is alerted;
   - the quote request is marked Won.

   **On failure:** the customer sees why (cancelled, timed out, not enough balance, wrong PIN) and can try again.
6. **Staff fulfil** the order and press **Mark fulfilled**.

A reminder goes out the day before a quote expires. Unpaid quotes expire on their date.

## The order board

**Orders > Quotes and payments** lists every quote by status: Drafts, Awaiting payment, Paid (to fulfil), Fulfilled, and Expired or cancelled. It refreshes every 5 seconds. The **Latest** column shows what last happened, for example "Opened by customer", "M-Pesa prompt sent" or "Payment failed: …".

On a quote, **More** offers:
- **Record payment**, for money paid straight to the paybill (check the code on the M-Pesa statement first);
- **Mark fulfilled**;
- **Invoice PDF**;
- **Copy as a new quote**, for an expired quote;
- **Cancel quote**.

## Settings

- **Settings > M-Pesa setup:** paste the Daraja consumer key, consumer secret, paybill (or till) and passkey. The step-by-step guide is on the page. **Save and test** checks the keys with Safaricom; **Send me a KES 1 prompt** proves the whole loop. Secrets are stored encrypted and never shown again. Any field left empty falls back to the `MPESA_*` values in `.env`.
- **Settings > Site settings > Quotes and tax:**
  - VAT-registered (switch on only if the accountant confirms);
  - the nursery's KRA PIN;
  - the usual tax class for plants (zero-rated by default);
  - quote validity in days;
  - the terms printed on quotes.
- **Plants > (a plant) > Quote prices:** ready prices for quotes. A price can be fixed or a range, and can start from a quantity, for example "1,000 or more: KSh 45 to 60 per seedling".

## Tax

VAT is added only when the nursery is marked VAT-registered and **Include taxes** is on for that quote. Rates are saved on every line, so a later change never alters a document already sent. Seedlings default to zero-rated. **Wisdom's accountant must confirm the VAT status and tax classes before VAT is charged.**

KRA eTIMS submission is phase 3. Invoices already have the fields for it. It will be switched on once KRA approves the connection.

## For developers

- **Where the code lives:**
  - `app/Commerce`: quotes, lines, price presets, invoices, the tax engine, numbering and payments. It has no references to plants, so it can move into the OKJT Kit as `Okjt\Kit\Commerce`.
  - Wisdom's glue code: `Plant` (implements `Sellable`), `QuoteResource`, `MpesaSetup`, `QuotePayController`, the mailables and the listeners.
- **M-Pesa:**
  - The OKJT Kit (`okjt/laravel-kit`) provides the STK push, callback checks (token, CheckoutRequestID, amount) and the `okjt:mpesa-reconcile` job, which runs every minute.
  - The callback URL is `POST /api/commerce/mpesa/callback/{token}`.
  - The kit's `MpesaPaymentSettled` event triggers `QuotePayments::settled()`.
- **Schedule:** `commerce:quotes` runs daily at 08:05 and handles reminders and expiry.
- **Tests:** `tests/Feature/CommerceTest.php`.
- **Shop checkout** uses the same kit module: `PaymentService` sends the prompt with the order's `Payment` as the payable and applies the kit's outcome. The old Daraja client and `mpesa:reconcile` are gone.
