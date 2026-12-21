<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\InventoryRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Http\Resources\Api\V1\MovementResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Http\Resources\Api\V1\TransactionResource;
use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class InventoryController extends Controller
{
    public function products(InventoryRequest $request): AnonymousResourceCollection
    {
        $products = Product::filtered($request->validated())->orderBy('name')->orderBy('id');

        return ProductResource::collection($products->paginate($request->integer('per_page', 25))->appends($request->validated()));
    }

    public function product(InventoryRequest $request, string $product): ProductResource
    {
        $record = Product::with('category')->findOrFail($product);
        Gate::authorize('view', $record);

        return new ProductResource($record);
    }

    public function categories(InventoryRequest $request): AnonymousResourceCollection
    {
        $categories = Category::orderBy('name')->orderBy('id');
        if ($request->filled('search')) {
            $categories->where('name', 'like', '%'.$request->input('search').'%');
        }

        return CategoryResource::collection($categories->paginate($request->integer('per_page', 25))->appends($request->validated()));
    }

    public function movements(InventoryRequest $request): AnonymousResourceCollection
    {
        $rows = StockMovement::history()->filtered($request->validated());

        return MovementResource::collection($rows->paginate($request->integer('per_page', 25))->appends($request->validated()));
    }

    public function sales(InventoryRequest $request): AnonymousResourceCollection
    {
        return TransactionResource::collection(InventoryTransaction::documents('sale', $request->validated(), $request->integer('per_page', 25)));
    }

    public function purchases(InventoryRequest $request): AnonymousResourceCollection
    {
        return TransactionResource::collection(InventoryTransaction::documents('purchase', $request->validated(), $request->integer('per_page', 25)));
    }
}
