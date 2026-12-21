<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\TransactionIndexRequest;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(TransactionIndexRequest $request): View
    {
        return view('transactions.index', [
            'resource' => 'purchases',
            'party' => 'supplier',
            'documents' => InventoryTransaction::documents('purchase', $request->validated()),
            'contacts' => Supplier::withTrashed()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', InventoryTransaction::class);

        return view('transactions.create', [
            'sale' => false,
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'stock']),
            'contacts' => Supplier::orderBy('name')->get(['id', 'name']),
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

        return view('transactions.show', ['document' => $purchase->load(['supplier', 'user', 'movements'])]);
    }
}
