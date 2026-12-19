<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product ? $this->user()->can('update', $product) : $this->user()->can('create', Product::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('sku'))) {
            $this->merge(['sku' => strtoupper(trim($this->input('sku')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'sku' => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/D', $this->route('product') ? Rule::in([$this->route('product')->sku]) : Rule::unique('products')],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('archived_at')],
            'description' => 'nullable|string|max:5000',
            'sale_price' => ['required', 'numeric', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D', 'gt:0'],
            'reorder_point' => 'required|integer|min:0|max:4294967295',
            'stock' => 'missing',
            'purchase_cost' => 'missing',
            'archived_at' => 'missing',
        ];
    }
}
