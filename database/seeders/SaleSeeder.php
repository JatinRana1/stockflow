<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;

class SaleSeeder extends Seeder
{
    public function run(InventoryService $inventory): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $this->call(PurchaseSeeder::class);
        $actor = User::whereEmail('staff@example.test')->where('is_active', true)->firstOrFail();
        $orders = [
            ['Aarav Nair', ['SF-PAP-101' => 3, 'SF-WRI-102' => 2]],
            [null, ['SF-PAC-101' => 4]],
            ['Diya Shah', ['SF-PAP-102' => 2, 'SF-WRI-101' => 5]],
        ];

        foreach ($orders as $index => [$customer,$items]) {
            $key = '59d9b6fc-3bb1-41f3-9f40-f65cda216f4'.$index;
            if (InventoryTransaction::where('user_id', $actor->id)->where('request_key', $key)->exists()) {
                continue;
            }
            $lines = [];
            foreach ($items as $sku => $quantity) {
                $product = Product::whereSku($sku)->firstOrFail();
                $lines[] = ['product_id' => $product->id, 'quantity' => $quantity, 'quoted_price' => $product->sale_price];
            }
            $inventory->sale($actor, [
                'request_key' => $key,
                'document_date' => today()->subDays(2 - $index)->toDateString(),
                'customer_id' => $customer ? Customer::whereName($customer)->firstOrFail()->id : null,
                'notes' => 'Demo counter sale',
                'lines' => $lines,
            ]);
        }
    }
}
