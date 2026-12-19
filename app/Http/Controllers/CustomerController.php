<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Customer::class);
        $request->validate(['search' => 'nullable|string|max:160', 'status' => 'nullable|in:active,archived']);
        $query = Customer::query();
        if ($request->input('status') === 'archived') {
            $query->onlyTrashed();
        }
        if ($request->filled('search')) {
            $query->whereAny(['name', 'email', 'phone'], 'like', '%'.$request->input('search').'%');
        }

        return view('records.index', [
            'resource' => 'customers',
            'model' => Customer::class,
            'description' => 'Find customers by name, email or phone.',
            'records' => $query->orderBy('name')->orderBy('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Customer::class);

        return view('records.form', ['resource' => 'customers', 'record' => new Customer]);
    }

    public function store(SaveCustomerRequest $request): RedirectResponse
    {
        Customer::create($request->validated());

        return to_route('customers.index')->with('status', 'Customer created.');
    }

    public function show(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        return view('records.show', ['resource' => 'customers', 'record' => $customer]);
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('records.form', ['resource' => 'customers', 'record' => $customer]);
    }

    public function update(SaveCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return to_route('customers.index')->with('status', 'Customer updated.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);
        $customer->delete();

        return to_route('customers.index')->with('status', 'Customer archived.');
    }
}
