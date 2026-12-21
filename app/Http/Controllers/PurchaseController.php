<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', InventoryTransaction::class);
        $request->validate([
            'search' => 'nullable|string|max:32',
            'supplier_id' => 'nullable|integer|min:1',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);
        $query = InventoryTransaction::with('supplier')->where('type', 'purchase');
        if ($request->filled('search')) {
            $number = preg_replace('/^INV-/i', '', $request->input('search'));
            $query->whereKey(ctype_digit($number) ? (ltrim($number, '0') ?: 0) : 0);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }
        if ($request->filled('from')) {
            $query->where('document_date', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->where('document_date', '<=', $request->input('to'));
        }

        return view('purchases.index', [
            'purchases' => $query->orderByDesc('document_date')->orderByDesc('id')->paginate(25)->withQueryString(),
            'suppliers' => Supplier::withTrashed()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', InventoryTransaction::class);

        return view('purchases.create', [
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'stock']),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'key' => (string) Str::uuid(),
        ]);
    }

    public function store(StorePurchaseRequest $request, InventoryService $inventory): RedirectResponse
    {
        $purchase = $inventory->purchase($request->user(), $request->validated());

        return to_route('purchases.show', $purchase)->with('status', 'Purchase posted.');
    }

    public function show(InventoryTransaction $purchase): View
    {
        Gate::authorize('view', $purchase);

        return view('purchases.show', ['purchase' => $purchase->load(['supplier', 'user', 'movements'])]);
    }
}
