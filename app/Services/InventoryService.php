<?php

namespace App\Services;

use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\ConcurrencyErrorDetector;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    private const MAX_TOTAL_PAISE = 9_999_999_999_999_999;

    private const MAX_STOCK = 4_294_967_295;

    public static function purchaseRules(): array
    {
        return [
            'request_key' => 'required|string|uuid',
            'supplier_id' => 'required|integer|min:1',
            'document_date' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:today',
            'notes' => 'nullable|string|max:2000',
            'lines' => 'required|array|list|min:1|max:100',
            'lines.*' => 'required|array:product_id,quantity,unit_cost',
            'lines.*.product_id' => 'required|integer|min:1|distinct',
            'lines.*.quantity' => 'required|integer|between:1,1000000',
            'lines.*.unit_cost' => ['required', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D'],
            'total' => 'missing',
            'subtotal' => 'missing',
            'user_id' => 'missing',
            'stock' => 'missing',
        ];
    }

    /**
     * @param  array{request_key:string,supplier_id:int|string,document_date:string,notes?:?string,lines:list<array{product_id:int|string,quantity:int|string,unit_cost:string}>}  $input
     */
    public function purchase(User $actor, array $input): InventoryTransaction
    {
        abort_unless($actor->isAdmin(), 403);
        $data = Validator::make($input, self::purchaseRules())->validate();
        $key = strtolower($data['request_key']);
        $supplierId = (int) $data['supplier_id'];
        $date = $data['document_date'];
        $notes = $data['notes'] ?? null;
        $lines = [];
        $total = 0;
        foreach ($data['lines'] as $index => $line) {
            $quantity = (int) $line['quantity'];
            $parts = explode('.', $line['unit_cost']);
            $cost = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
            if ($cost > intdiv(self::MAX_TOTAL_PAISE - $total, $quantity)) {
                throw ValidationException::withMessages(["lines.$index.unit_cost" => 'This purchase exceeds the maximum transaction total.']);
            }
            $total += $cost * $quantity;
            $lines[(int) $line['product_id']] = ['quantity' => $quantity, 'unit_cost' => $this->decimal($cost)];
        }
        ksort($lines, SORT_NUMERIC);
        $hash = hash('sha256', json_encode(['purchase', $supplierId, $date, $notes, $lines], JSON_THROW_ON_ERROR));

        try {
            return DB::transaction(function () use ($actor, $key, $hash, $supplierId, $date, $notes, $lines, $total): InventoryTransaction {
                /** Serialize submissions in the same actor's key namespace, including concurrent first use. */
                $user = User::lockForUpdate()->findOrFail($actor->id);
                abort_unless($user->isAdmin(), 403);
                $existing = InventoryTransaction::where('user_id', $user->id)->where('request_key', $key)->first();
                if ($existing) {
                    abort_if($existing->request_hash !== $hash, 409, 'This request key belongs to a different purchase. Start a new purchase.');

                    return $existing;
                }
                if (! Supplier::lockForUpdate()->find($supplierId)) {
                    throw ValidationException::withMessages(['supplier_id' => 'Choose an active supplier.']);
                }
                $products = $this->lockProducts(array_keys($lines));
                $purchase = new InventoryTransaction;
                $purchase->forceFill([
                    'type' => 'purchase', 'supplier_id' => $supplierId, 'user_id' => $user->id,
                    'request_key' => $key, 'request_hash' => $hash, 'total' => $this->decimal($total),
                    'document_date' => $date, 'notes' => $notes, 'posted_at' => now('UTC'),
                ]);
                if (! $purchase->save()) {
                    throw new \RuntimeException('Receipt creation failed.');
                }

                foreach ($lines as $id => $line) {
                    $this->receive($purchase, $products[$id], $line['quantity'], $line['unit_cost']);
                }

                return $purchase;
            }, 3);
        } catch (QueryException $exception) {
            if (! (new ConcurrencyErrorDetector)->causedByConcurrencyError($exception)) {
                throw $exception;
            }
            throw ValidationException::withMessages(['lines' => 'Inventory is busy. Retry this same submission.']);
        }
    }

    /**
     * @param  list<int>  $ids
     * @return array<int,Product>
     */
    private function lockProducts(array $ids): array
    {
        sort($ids, SORT_NUMERIC);
        $products = [];
        foreach ($ids as $id) {
            $product = Product::lockForUpdate()->find($id);
            if (! $product) {
                throw ValidationException::withMessages(['lines' => "Product #{$id} is unavailable. Select an active product."]);
            }
            $products[$id] = $product;
        }

        return $products;
    }

    private function receive(InventoryTransaction $purchase, Product $product, int $quantity, string $cost): void
    {
        $before = $product->stock;
        if ($quantity > self::MAX_STOCK - $before) {
            throw ValidationException::withMessages(['lines' => "Stock limit exceeded for {$product->sku}."]);
        }
        $product->stock = $before + $quantity;
        if (! $product->save()) {
            throw new \RuntimeException('Stock update failed.');
        }
        $movement = new StockMovement;
        $movement->forceFill([
            'inventory_transaction_id' => $purchase->id, 'product_id' => $product->id,
            'product_name' => $product->name, 'sku' => $product->sku,
            'quantity_delta' => $quantity, 'unit_price' => $cost,
            'balance_before' => $before, 'balance_after' => $product->stock,
        ]);
        if (! $movement->save()) {
            throw new \RuntimeException('Movement creation failed.');
        }
    }

    private function decimal(int $paise): string
    {
        return sprintf('%d.%02d', intdiv($paise, 100), $paise % 100);
    }
}
