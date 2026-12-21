<?php

namespace App\Http\Requests;

use App\Models\InventoryTransaction;
use App\Services\InventoryService;
use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createSale', InventoryTransaction::class);
    }

    public function rules(): array
    {
        return InventoryService::saleRules();
    }
}
