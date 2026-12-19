<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);
        $request->validate(['search' => 'nullable|string|max:160', 'status' => 'nullable|in:active,archived']);
        $query = Category::query();
        if ($request->input('status') === 'archived') {
            $query->onlyTrashed();
        }
        if ($request->filled('search')) {
            $query->whereAny(['name'], 'like', '%'.$request->input('search').'%');
        }

        return view('records.index', [
            'resource' => 'categories',
            'model' => Category::class,
            'description' => 'Organize products into categories.',
            'records' => $query->orderBy('name')->orderBy('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('records.form', ['resource' => 'categories', 'record' => new Category]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return to_route('categories.index')->with('status', 'Category created.');
    }

    public function show(Category $category): View
    {
        Gate::authorize('view', $category);

        return view('records.show', ['resource' => 'categories', 'record' => $category]);
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('records.form', ['resource' => 'categories', 'record' => $category]);
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return to_route('categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);
        DB::transaction(function () use ($category): void {
            $locked = Category::lockForUpdate()->findOrFail($category->id);
            if ($locked->products()->exists()) {
                throw ValidationException::withMessages(['category' => 'Move or archive active products first.']);
            }
            $locked->delete();
        });

        return to_route('categories.index')->with('status', 'Category archived.');
    }
}
