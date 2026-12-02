<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Price + stock edited right in the products table. */
class QuickUpdateProductRequest extends FormRequest
{
    /** Shown as one banner above the table. */
    protected $errorBag = 'quick';

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    public function rules(): array
    {
        return [
            'base_price' => ['required', 'numeric', 'min:1', 'max:100000', 'decimal:0,2'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function attributes(): array
    {
        return ['base_price' => 'price'];
    }
}
