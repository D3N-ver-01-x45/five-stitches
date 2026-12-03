<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ShopSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['remove_gcash_qr' => $this->boolean('remove_gcash_qr')]);
    }

    public function rules(): array
    {
        return [
            'shop_address' => ['nullable', 'string', 'max:150'],
            'shop_contact' => ['nullable', 'string', 'max:100'],
            'gcash_name' => ['nullable', 'string', 'max:80'],
            'gcash_number' => ['nullable', 'string', 'max:20', 'regex:/^(\+?63|0)9[\d\s-]{9,13}$/'],
            'gcash_payment_link' => ['nullable', 'url:https', 'max:255'],
            'gcash_qr' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_gcash_qr' => ['boolean'],
            'show_home_video' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'shop_address' => 'shop address',
            'shop_contact' => 'contact',
            'gcash_name' => 'GCash name',
            'gcash_number' => 'GCash number',
            'gcash_payment_link' => 'payment link',
            'gcash_qr' => 'QR code',
        ];
    }

    public function messages(): array
    {
        return [
            'gcash_number.regex' => 'Enter a mobile number like 0917 123 4567.',
            'gcash_payment_link.url' => 'The payment link must start with https://',
            'gcash_qr.uploaded' => 'The QR image didn’t upload — it’s probably too big for the server ('.ini_get('upload_max_filesize').'B max). Try a smaller image.',
        ];
    }
}
