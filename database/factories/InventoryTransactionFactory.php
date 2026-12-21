<?php

namespace Database\Factories;

use App\Models\InventoryTransaction;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryTransaction>
 */
class InventoryTransactionFactory extends Factory
{
    /**
     * Build a purchase request with raw() for posting through InventoryService.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'request_key' => fake()->uuid(),
            'document_date' => today()->toDateString(),
            'notes' => null,
            'lines' => fn (): array => [StockMovementFactory::new()->raw()],
        ];
    }
}
