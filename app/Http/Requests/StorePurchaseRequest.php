<?php

namespace App\Http\Requests;

use App\Models\InventoryTransaction;
use App\Services\InventoryService;
use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', InventoryTransaction::class);
    }

    public function rules(): array
    {
        return InventoryService::purchaseRules();
    }
}
