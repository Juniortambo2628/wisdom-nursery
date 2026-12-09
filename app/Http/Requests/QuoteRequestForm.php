<?php

namespace App\Http\Requests;

use App\Rules\KenyanPhone;

class QuoteRequestForm extends PublicFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', new KenyanPhone],
            // Required: every step (request, quote, invoice, delivery) is confirmed by email, whatever SMS or WhatsApp can do.
            'email' => ['required', 'email:rfc', 'max:160'],
            'organisation' => ['nullable', 'string', 'max:160'],
            // Free-text plants line from the home band, used when the quote list is empty.
            'plants' => ['nullable', 'string', 'max:300'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }
}
