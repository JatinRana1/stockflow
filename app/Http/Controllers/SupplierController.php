<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Supplier::class);
        $request->validate(['search' => 'nullable|string|max:160', 'status' => 'nullable|in:active,archived']);
        $query = Supplier::query();
        if ($request->input('status') === 'archived') {
            $query->onlyTrashed();
        }
        if ($request->filled('search')) {
            $query->whereAny(['name', 'email', 'phone'], 'like', '%'.$request->input('search').'%');
        }

        return view('records.index', [
            'resource' => 'suppliers',
            'model' => Supplier::class,
            'description' => 'Find suppliers by name, email or phone.',
            'records' => $query->orderBy('name')->orderBy('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Supplier::class);

        return view('records.form', ['resource' => 'suppliers', 'record' => new Supplier]);
    }

    public function store(SaveSupplierRequest $request): RedirectResponse
    {
        Supplier::create($request->validated());

        return to_route('suppliers.index')->with('status', 'Supplier created.');
    }

    public function show(Supplier $supplier): View
    {
        Gate::authorize('view', $supplier);

        return view('records.show', ['resource' => 'suppliers', 'record' => $supplier]);
    }

    public function edit(Supplier $supplier): View
    {
        Gate::authorize('update', $supplier);

        return view('records.form', ['resource' => 'suppliers', 'record' => $supplier]);
    }

    public function update(SaveSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return to_route('suppliers.index')->with('status', 'Supplier updated.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        Gate::authorize('delete', $supplier);
        $supplier->delete();

        return to_route('suppliers.index')->with('status', 'Supplier archived.');
    }
}
