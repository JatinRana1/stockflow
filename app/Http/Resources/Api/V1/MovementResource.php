<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->inventoryTransaction->reference(),
            'type' => $this->inventoryTransaction->type,
            'date' => $this->inventoryTransaction->document_date->toDateString(),
            'product_id' => $this->product_id,
            'sku' => $this->sku,
            'product_name' => $this->product_name,
            'quantity_delta' => $this->quantity_delta,
            'before' => $this->balance_before,
            'after' => $this->balance_after,
        ];
    }
}
