<x-app title="Purchases">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-slate-500">Review posted receipts and goods received from suppliers.</p>
        <a class="primary w-auto" href="{{ route('purchases.create') }}">Create purchase</a>
    </div>
    <section class="panel space-y-5">
        <form class="flex flex-wrap items-end gap-3" action="{{ route('purchases.index') }}">
            <label class="grow font-medium">Reference
                <input class="field" name="search" type="search" placeholder="INV-00000001" value="{{ request('search') }}">
            </label>
            <label class="font-medium">Supplier
                <select class="field max-w-56" name="supplier_id">
                    <option value="">All suppliers</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(request('supplier_id')==$supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="font-medium">From<input type="date" class="field" name="from" value="{{ request('from') }}"></label>
            <label class="font-medium">Through<input type="date" class="field" name="to" value="{{ request('to') }}"></label>
            <button class="rounded-lg border border-slate-200 px-4 py-2.5 font-medium">Apply</button>
            <a class="py-3 text-brand" href="{{ route('purchases.index') }}">Clear</a>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="text-slate-500"><tr><th>Reference</th><th>Purchase date</th><th>Supplier</th><th>Status</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                    @forelse($purchases as $purchase)
                        <tr class="border-t border-slate-200">
                            <td><a class="font-semibold whitespace-nowrap text-brand" href="{{ route('purchases.show',$purchase) }}">{{ $purchase->reference() }}</a></td>
                            <td class="whitespace-nowrap">{{ $purchase->document_date->format('d M Y') }}</td>
                            <td>{{ $purchase->supplier->name }}</td>
                            <td><span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-800">Posted</span></td>
                            <td class="text-right tabular-nums">₹{{ $purchase->total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12 text-center text-slate-500">No purchases found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $purchases->links() }}
    </section>
</x-app>
