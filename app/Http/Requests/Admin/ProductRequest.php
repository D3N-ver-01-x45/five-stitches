<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductCategory;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Add / edit product form. */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', Product::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'track_stock' => $this->boolean('track_stock'),
            'is_active' => $this->boolean('is_active'),
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', Rule::enum(ProductCategory::class)],
            'description' => ['required', 'string', 'max:2000'],
            'options' => ['nullable', 'string', 'max:500'],
            'base_price' => ['required', 'numeric', 'min:1', 'max:100000', 'decimal:0,2'],
            'ready_min_days' => ['required', 'integer', 'min:1', 'max:60'],
            'ready_max_days' => ['required', 'integer', 'gte:ready_min_days', 'max:90'],
            'track_stock' => ['boolean'],
            'stock' => ['nullable', 'required_if:track_stock,true', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=300,min_height=300'],
            'remove_image' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'base_price' => 'price',
            'ready_min_days' => 'fastest ready time',
            'ready_max_days' => 'slowest ready time',
            'image' => 'photo',
            'options' => '"You can choose" text',
        ];
    }

    public function messages(): array
    {
        return [
            'ready_max_days.gte' => 'The slowest ready time can’t be shorter than the fastest.',
            'stock.required_if' => 'Enter how many pieces you have, or turn off “Track stock”.',
            'image.dimensions' => 'The photo should be at least 300 × 300 pixels.',
            'image.max' => 'The photo must be 4 MB or smaller.',
            'image.uploaded' => 'The photo didn’t upload — it’s probably too big for the server ('.ini_get('upload_max_filesize').'B max). Try a smaller photo.',
        ];
    }
}
