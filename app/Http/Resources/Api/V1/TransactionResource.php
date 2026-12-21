<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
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
            'reference' => $this->reference(),
            'type' => $this->type,
            'date' => $this->document_date->toDateString(),
            'total' => $this->total,
            'customer_id' => $this->when($this->type === 'sale', $this->customer_id),
            'supplier_id' => $this->when($this->type === 'purchase' && $request->user()->isAdmin(), $this->supplier_id),
        ];
    }
}
