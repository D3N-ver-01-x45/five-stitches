<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

/** Buyer types the GCash reference number after sending the down payment. */
class SubmitPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the secret order link is the permission
    }

    protected function prepareForValidation(): void
    {
        // People paste "Ref No. 1234 567 890123" — keep only letters and digits.
        $value = preg_replace('/^\s*ref(erence)?\s*(no|number|#)?[.:#\s]*/i', '', (string) $this->input('payment_reference'));

        $this->merge([
            'payment_reference' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $value)),
        ]);
    }

    public function rules(): array
    {
        return [
            'payment_reference' => ['required', 'string', 'min:6', 'max:30'],
        ];
    }

    public function attributes(): array
    {
        return ['payment_reference' => 'GCash reference number'];
    }
}
