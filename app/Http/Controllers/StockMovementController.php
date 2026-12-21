<?php

namespace App\Http\Controllers;

use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', StockMovement::class);
        $filters = $request->validate([
            'search' => 'nullable|string|max:160',
            'product_id' => 'nullable|integer|min:1',
            'type' => 'nullable|in:purchase,sale',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);
        $query = StockMovement::history();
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
        if ($request->anyFilled(['type', 'from', 'to'])) {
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

        return view('movements.index', [
            'movements' => $query->paginate(25)->withQueryString(),
            'products' => Product::withTrashed()->orderBy('name')->get(['id', 'sku', 'name']),
        ]);
    }
}
