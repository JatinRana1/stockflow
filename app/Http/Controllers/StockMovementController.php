<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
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
        $query = StockMovement::history()->filtered($filters);

        return view('movements.index', [
            'movements' => $query->paginate(25)->withQueryString(),
            'products' => Product::withTrashed()->orderBy('name')->get(['id', 'sku', 'name']),
        ]);
    }
}
