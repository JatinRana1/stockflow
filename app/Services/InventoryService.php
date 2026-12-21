<?php

namespace App\Services;

use App\Models\Customer;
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

    public static function saleRules(): array
    {
        return self::rules(true);
    }

    public static function purchaseRules(): array
    {
        return self::rules(false);
    }

    private static function rules(bool $sale): array
    {
        $price = $sale ? 'quoted_price' : 'unit_cost';

        return [
            'request_key' => 'required|string|uuid',
            'supplier_id' => $sale ? 'missing' : 'required|integer|min:1',
            'customer_id' => $sale ? 'nullable|integer|min:1' : 'missing',
            'type' => 'missing',
            'unit_price' => 'missing',
            'sale_price' => 'missing',
            'grand_total' => 'missing',
            'document_date' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:today',
            'notes' => 'nullable|string|max:2000',
            'lines' => 'required|array|list|min:1|max:100',
            'lines.*' => "required|array:product_id,quantity,$price",
            'lines.*.product_id' => 'required|integer|min:1|distinct',
            'lines.*.quantity' => 'required|integer|between:1,1000000',
            "lines.*.$price" => ['required', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D'],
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
        return $this->post($actor, $input, false);
    }

    /** @param array{request_key:string,customer_id?:int|string|null,document_date:string,notes?:?string,lines:list<array{product_id:int|string,quantity:int|string,quoted_price:string}>} $input */
    public function sale(User $actor, array $input): InventoryTransaction
    {
        return $this->post($actor, $input, true);
    }

    private function post(User $actor, array $input, bool $sale): InventoryTransaction
    {
        $type = $sale ? 'sale' : 'purchase';
        $ability = $sale ? 'createSale' : 'create';
        abort_unless($actor->can($ability, InventoryTransaction::class), 403);
        $data = Validator::make($input, self::rules($sale))->validate();
        $key = strtolower($data['request_key']);
        $party = $sale ? 'customer_id' : 'supplier_id';
        $partyId = isset($data[$party]) ? (int) $data[$party] : null;
        $price = $sale ? 'quoted_price' : 'unit_cost';
        $lines = [];
        $indexes = [];
        foreach ($data['lines'] as $index => $line) {
            $indexes[(int) $line['product_id']] = $index;
            $lines[(int) $line['product_id']] = [
                'quantity' => (int) $line['quantity'],
                $price => $this->decimal($this->paise($line[$price])),
            ];
        }
        ksort($lines, SORT_NUMERIC);
        $header = [
            'type' => $type,
            $party => $partyId,
            'user_id' => $actor->id,
            'request_key' => $key,
            'document_date' => $data['document_date'],
            'notes' => $data['notes'] ?? null,
        ];
        $header['request_hash'] = hash('sha256', json_encode([
            $type, $partyId, $header['document_date'], $header['notes'], $lines,
        ], JSON_THROW_ON_ERROR));

        try {
            return DB::transaction(function () use ($header, $ability, $sale, $partyId, $lines, $indexes, $price): InventoryTransaction {
                /** Serialize submissions in the same actor's key namespace, including concurrent first use. */
                $user = User::lockForUpdate()->findOrFail($header['user_id']);
                abort_unless($user->can($ability, InventoryTransaction::class), 403);
                $existing = InventoryTransaction::where('user_id', $user->id)->where('request_key', $header['request_key'])->first();
                if ($existing) {
                    abort_if($existing->request_hash !== $header['request_hash'], 409, 'This request key belongs to a different transaction. Start a new form.');

                    return $existing;
                }
                if ($sale && $partyId !== null && ! Customer::lockForUpdate()->find($partyId)) {
                    throw ValidationException::withMessages(['customer_id' => 'Choose an active customer or walk-in.']);
                }
                if (! $sale && ! Supplier::lockForUpdate()->find($partyId)) {
                    throw ValidationException::withMessages(['supplier_id' => 'Choose an active supplier.']);
                }
                $products = $this->lockProducts(array_keys($lines));
                $total = 0;
                foreach ($lines as $id => $line) {
                    $product = $products[$id];
                    $amount = $sale ? $product->sale_price : $line['unit_cost'];
                    if ($sale && $amount !== $line['quoted_price']) {
                        throw ValidationException::withMessages(['lines' => "Price changed for {$product->sku}. Review the updated prices before posting."]);
                    }
                    $paise = $this->paise($amount);
                    if ($paise > intdiv(self::MAX_TOTAL_PAISE - $total, $line['quantity'])) {
                        throw ValidationException::withMessages(["lines.{$indexes[$id]}.$price" => 'This transaction exceeds the maximum total.']);
                    }
                    $total += $paise * $line['quantity'];
                }
                $document = new InventoryTransaction;
                $document->forceFill($header + [
                    'total' => $this->decimal($total),
                    'posted_at' => now('UTC'),
                ]);
                if (! $document->save()) {
                    throw new \RuntimeException('Receipt creation failed.');
                }

                foreach ($lines as $id => $line) {
                    $this->move(
                        $document,
                        $products[$id],
                        $sale ? -$line['quantity'] : $line['quantity'],
                        $sale ? $products[$id]->sale_price : $line['unit_cost'],
                    );
                }

                return $document;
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

    private function move(InventoryTransaction $document, Product $product, int $quantity, string $unitPrice): void
    {
        $before = $product->stock;
        if ($before + $quantity < 0) {
            throw ValidationException::withMessages(['lines' => "Insufficient stock for {$product->sku}. Available units: {$before}."]);
        }
        if ($quantity > self::MAX_STOCK - $before) {
            throw ValidationException::withMessages(['lines' => "Stock limit exceeded for {$product->sku}."]);
        }
        $product->stock = $before + $quantity;
        if (! $product->save()) {
            throw new \RuntimeException('Stock update failed.');
        }
        $movement = new StockMovement;
        $movement->forceFill([
            'inventory_transaction_id' => $document->id, 'product_id' => $product->id,
            'product_name' => $product->name, 'sku' => $product->sku,
            'quantity_delta' => $quantity, 'unit_price' => $unitPrice,
            'balance_before' => $before, 'balance_after' => $product->stock,
        ]);
        if (! $movement->save()) {
            throw new \RuntimeException('Movement creation failed.');
        }
    }

    private function paise(string $value): int
    {
        $parts = explode('.', $value);

        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }

    private function decimal(int $paise): string
    {
        return sprintf('%d.%02d', intdiv($paise, 100), $paise % 100);
    }
}
