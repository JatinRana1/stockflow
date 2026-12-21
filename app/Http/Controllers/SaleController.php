<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\TransactionIndexRequest;
use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(TransactionIndexRequest $request): View
    {
        return view('transactions.index', [
            'resource' => 'sales',
            'party' => 'customer',
            'documents' => InventoryTransaction::documents('sale', $request->validated()),
            'contacts' => Customer::withTrashed()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('createSale', InventoryTransaction::class);

        return view('transactions.create', [
            'sale' => true,
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'stock', 'sale_price']),
            'contacts' => Customer::orderBy('name')->get(['id', 'name']),
            'key' => (string) Str::uuid(),
        ]);
    }

    public function store(StoreSaleRequest $request, InventoryService $inventory): RedirectResponse
    {
        $sale = $inventory->sale($request->user(), $request->validated());

        return to_route('sales.show', $sale)->with('status', 'Sale posted.');
    }

    public function show(InventoryTransaction $sale): View
    {
        Gate::authorize('viewSale', $sale);

        return view('transactions.show', ['document' => $sale->load(['customer', 'user', 'movements'])]);
    }
}
