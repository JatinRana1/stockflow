<?php

namespace Database\Seeders;

use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Database\Factories\InventoryTransactionFactory;
use Database\Factories\StockMovementFactory;
use Illuminate\Database\Seeder;

class PurchaseSeeder extends Seeder
{
    public function run(InventoryService $inventory): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $actor = User::whereEmail('admin@example.test')->where('role', 'admin')->where('is_active', true)->firstOrFail();
        $receipts = [
            ['Bluebell Paper Co', 'PAP', 'Paper delivery', '21.75', '44.25'],
            ['Kaveri Office Supply', 'WRI', 'Writing supplies', '19.90', '39.95'],
            ['Lotus Cartons', 'PAC', 'Packing materials', '23.50', '42.75'],
        ];
        foreach ($receipts as $index => [$supplier,$prefix,$note,$first,$second]) {
            $key = '65ead85b-957e-4e3a-9a36-76b9fc20c81'.$index;
            if (InventoryTransaction::where('user_id', $actor->id)->where('request_key', $key)->exists()) {
                continue;
            }
            $lines = [];
            foreach ([$first, $second] as $offset => $cost) {
                $lines[] = StockMovementFactory::new()->raw([
                    'product_id' => Product::whereSku("SF-{$prefix}-".(101 + $offset))->firstOrFail()->id,
                    'quantity' => $offset === 0 ? 24 : 12,
                    'unit_cost' => $cost,
                ]);
            }
            $inventory->purchase($actor, InventoryTransactionFactory::new()->raw([
                'request_key' => $key,
                'supplier_id' => Supplier::whereName($supplier)->firstOrFail()->id,
                'document_date' => today()->subDays(5 - $index)->toDateString(),
                'notes' => $note.' · Demo receipt',
                'lines' => $lines,
            ]));
        }
    }
}
