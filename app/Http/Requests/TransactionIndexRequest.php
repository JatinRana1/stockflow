<?php

namespace App\Http\Requests;

use App\Models\InventoryTransaction;
use Illuminate\Foundation\Http\FormRequest;

class TransactionIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->routeIs('sales.index') ? 'viewSales' : 'viewAny', InventoryTransaction::class);
    }

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:32',
            'supplier_id' => 'nullable|integer|min:1',
            'customer_id' => 'nullable|integer|min:1',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
        ];
    }
}
