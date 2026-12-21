<?php

namespace App\Http\Requests\Api;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Http\FormRequest;

class InventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        [$ability,$action,$model] = match ($this->route()->getActionMethod()) {
            'products','product' => ['catalog:read', 'viewAny', Product::class],
            'categories' => ['catalog:read', 'viewAny', Category::class],
            'movements' => ['movements:read', 'viewAny', StockMovement::class],
            'sales' => ['sales:read', 'viewSales', InventoryTransaction::class],
            'purchases' => ['purchases:read', 'viewAny', InventoryTransaction::class],
        };
        $actor = $this->user();

        return $actor->is_active && in_array($ability, $actor->readAbilities(), true)
            && $actor->tokenCan($ability) && $actor->can($action, $model);
    }

    public function rules(): array
    {
        $id = 'nullable|integer|min:1';
        $dates = [
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
        ];

        return [
            'search' => 'nullable|string|max:160',
            'page' => 'sometimes|integer|min:1|max:1000000',
            'per_page' => 'sometimes|integer|between:1,100',
        ] + match ($this->route()->getActionMethod()) {
            'products' => ['category_id' => $id, 'stock_status' => 'nullable|in:low,out,available'],
            'movements' => $dates + ['type' => 'nullable|in:purchase,sale', 'product_id' => $id],
            'sales' => $dates + ['customer_id' => $id],
            'purchases' => $dates + ['supplier_id' => $id],
            default => [],
        };
    }
}
