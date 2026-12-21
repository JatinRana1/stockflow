<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public $timestamps = false;

    protected $hidden = ['unit_price'];

    #[Scope]
    protected function history(Builder $query): void
    {
        $query->select([
            'id', 'inventory_transaction_id', 'product_id', 'product_name', 'sku',
            'quantity_delta', 'balance_before', 'balance_after',
        ])->with([
            'inventoryTransaction:id,type,document_date,posted_at,user_id',
            'inventoryTransaction.user:id,name',
        ])->latest('id');
    }

    #[Scope]
    protected function filtered(Builder $query, array $filters): void
    {
        if (isset($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }
        if (isset($filters['search'])) {
            $term = $filters['search'];
            $query->where(function (Builder $search) use ($term): void {
                $search->whereAny(['product_name', 'sku'], 'like', "%{$term}%");
                if ($id = InventoryTransaction::referenceId($term)) {
                    $search->orWhere('inventory_transaction_id', $id);
                }
            });
        }
        if (isset($filters['type']) || isset($filters['from']) || isset($filters['to'])) {
            $query->whereHas('inventoryTransaction', function (Builder $documents) use ($filters): void {
                if (isset($filters['type'])) {
                    $documents->where('type', $filters['type']);
                }
                if (isset($filters['from'])) {
                    $documents->where('document_date', '>=', $filters['from']);
                }
                if (isset($filters['to'])) {
                    $documents->where('document_date', '<=', $filters['to']);
                }
            });
        }
    }

    protected static function booted(): void
    {
        static::updating(static fn (): bool => false);
        static::deleting(static fn (): bool => false);
    }

    public function inventoryTransaction(): BelongsTo
    {
        return $this->belongsTo(InventoryTransaction::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function lineTotal(): string
    {
        $paise = (int) str_replace('.', '', $this->unit_price) * abs($this->quantity_delta);

        return sprintf('%d.%02d', intdiv($paise, 100), $paise % 100);
    }
}
