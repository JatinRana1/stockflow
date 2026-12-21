<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);
        $request->validate(['search' => 'nullable|string|max:160', 'status' => 'nullable|in:active,archived', 'category_id' => 'nullable|integer', 'stock_status' => 'nullable|in:low,out,available']);
        $query = Product::query();
        if ($request->input('status') === 'archived') {
            $query->onlyTrashed();
        }
        if ($request->filled('search')) {
            $query->whereAny(['name', 'sku'], 'like', '%'.$request->input('search').'%');
        }
        $query->with('category');
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        match ($request->input('stock_status')) {
            'low' => $query->whereColumn('stock', '<=', 'reorder_point'),
            'out' => $query->where('stock', 0),
            'available' => $query->where('stock', '>', 0),
            default => null,
        };

        return view('records.index', [
            'resource' => 'products',
            'model' => Product::class,
            'description' => 'Search by name or SKU and check available quantities.',
            'records' => $query->orderBy('name')->orderBy('id')->paginate(25)->withQueryString(),
            'categories' => Category::withTrashed()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('records.form', ['resource' => 'products', 'record' => new Product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(SaveProductRequest $request): RedirectResponse
    {
        $this->saveProduct($request, new Product);

        return to_route('products.index')->with('status', 'Product created.');
    }

    public function show(Product $product): View
    {
        Gate::authorize('view', $product);

        $product->load('category')->loadSum([
            'movements as purchased' => fn ($query) => $query->where('quantity_delta', '>', 0),
            'movements as sold' => fn ($query) => $query->where('quantity_delta', '<', 0),
        ], 'quantity_delta');

        return view('records.show', [
            'resource' => 'products',
            'record' => $product,
            'recent' => $product->movements()->history()->limit(5)->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('records.form', ['resource' => 'products', 'record' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(SaveProductRequest $request, Product $product): RedirectResponse
    {
        $this->saveProduct($request, $product);

        return to_route('products.index')->with('status', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);
        DB::transaction(function () use ($product): void {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            if ($locked->stock > 0) {
                throw ValidationException::withMessages(['stock' => 'Products with available stock cannot be archived.']);
            }
            $locked->delete();
        });

        return to_route('products.index')->with('status', 'Product archived.');
    }

    private function saveProduct(SaveProductRequest $request, Product $product): void
    {
        DB::transaction(function () use ($request, $product): void {
            $category = Category::lockForUpdate()->find($request->integer('category_id'));
            if (! $category) {
                throw ValidationException::withMessages(['category_id' => 'Select an active category.']);
            }
            $target = $product->exists ? Product::lockForUpdate()->findOrFail($product->id) : $product;
            $attributes = $target->exists ? $request->safe()->except('sku') : $request->validated();
            $target->fill($attributes)->save();
        }, 3);
    }
}
