<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'sku', 'category_id', 'description', 'sale_price', 'reorder_point'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    public const DELETED_AT = 'archived_at';

    #[Scope]
    protected function filtered(Builder $query, array $filters): void
    {
        if (isset($filters['search'])) {
            $query->whereAny(['name', 'sku'], 'like', '%'.$filters['search'].'%');
        }
        $query->with('category');
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        match ($filters['stock_status'] ?? null) {
            'low' => $query->whereColumn('stock', '<=', 'reorder_point'),
            'out' => $query->where('stock', 0),
            'available' => $query->where('stock', '>', 0),
            default => null,
        };
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    protected function casts(): array
    {
        return ['sale_price' => 'decimal:2'];
    }
}
