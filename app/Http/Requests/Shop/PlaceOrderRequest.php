<?php

namespace App\Http\Requests\Shop;

use App\Enums\PaymentMethod;
use App\Enums\ReleaseMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Figma B4 · Order form */
class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // guests can order too
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_name' => trim((string) $this->input('customer_name')),
            'customer_contact' => trim((string) $this->input('customer_contact')),
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:80'],
            'customer_contact' => ['required', 'string', 'max:80'],
            'date_needed' => ['nullable', 'date', 'after_or_equal:today', 'before:+1 year'],
            'release_method' => ['required', Rule::enum(ReleaseMethod::class)],
            'delivery_address' => ['nullable', 'required_if:release_method,'.ReleaseMethod::Delivery->value, 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'full name',
            'customer_contact' => 'Facebook name or mobile number',
            'date_needed' => 'date needed',
            'release_method' => 'release method',
            'delivery_address' => 'delivery address',
            'notes' => 'design details',
            'payment_method' => 'payment method',
        ];
    }

    public function messages(): array
    {
        return [
            'date_needed.after_or_equal' => 'The date needed can’t be in the past.',
            'delivery_address.required_if' => 'Please enter where we should deliver your order.',
        ];
    }
}
