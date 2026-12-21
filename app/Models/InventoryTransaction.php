<?php

namespace App\Models;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryTransaction extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(static fn (): bool => false);
        static::deleting(static fn (): bool => false);
    }

    protected $hidden = ['request_key', 'request_hash'];

    protected function casts(): array
    {
        return ['document_date' => 'date', 'posted_at' => 'datetime', 'total' => 'decimal:2'];
    }

    public function reference(): string
    {
        return sprintf('INV-%08d', $this->id);
    }

    public static function referenceId(string $reference): ?int
    {
        return preg_match('/^(?:INV-)?([0-9]+)$/iD', $reference, $matches) ? (int) $matches[1] : null;
    }

    public static function documents(string $type, array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $party = $type === 'sale' ? 'customer' : 'supplier';
        $query = self::with($party)->where('type', $type);
        if (isset($filters['search'])) {
            $query->whereKey(self::referenceId($filters['search']) ?? 0);
        }
        if (isset($filters[$party.'_id'])) {
            $query->where($party.'_id', $filters[$party.'_id']);
        }
        if (isset($filters['from'])) {
            $query->where('document_date', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->where('document_date', '<=', $filters['to']);
        }

        return $query->orderByDesc('document_date')->orderByDesc('id')->paginate($perPage)->appends($filters);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
