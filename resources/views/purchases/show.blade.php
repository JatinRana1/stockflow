<x-app :title="$purchase->reference()">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('purchases.index') }}" class="font-medium text-brand">Back to purchases</a>
        <a href="{{ route('purchases.create') }}" class="primary w-auto">New purchase</a>
    </div>
    <section class="panel space-y-6">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold">Purchase receipt</h2>
            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">Posted</span>
        </div>
        <dl class="grid gap-5 sm:grid-cols-3">
            <div>
                <dt class="text-slate-500">Supplier</dt>
                <dd class="font-semibold">{{ $purchase->supplier->name }}</dd>
                <dd class="break-all">{{ $purchase->supplier->email }}</dd>
                <dd>{{ $purchase->supplier->phone }}</dd>
            </div>
            <div><dt class="text-slate-500">Purchase date</dt><dd>{{ $purchase->document_date->format('d M Y') }}</dd></div>
            <div>
                <dt class="text-slate-500">Created by</dt>
                <dd>{{ $purchase->user->name }}</dd>
                <dd class="text-slate-500">{{ $purchase->posted_at->utc()->format('d M Y H:i') }} UTC</dd>
            </div>
        </dl>
        <div class="overflow-x-auto">
            <table class="w-full text-right whitespace-nowrap tabular-nums">
                <thead class="text-slate-500"><tr>
                    <th class="text-left">Product</th><th>Movement</th><th>Before</th><th>Received</th><th>After</th><th>Unit cost</th><th>Line total</th>
                </tr></thead>
                <tbody>
                    @foreach($purchase->movements as $movement)
                        <tr class="border-t border-slate-200">
                            <td class="text-left font-medium">{{ $movement->product_name }}<span class="block text-xs text-slate-500">{{ $movement->sku }}</span></td>
                            <td>#{{ $movement->id }}</td>
                            <td>{{ $movement->balance_before }}</td>
                            <td class="text-emerald-800">+{{ $movement->quantity_delta }}</td>
                            <td>{{ $movement->balance_after }}</td>
                            <td>₹{{ $movement->unit_price }}</td>
                            <td>₹{{ $movement->lineTotal() }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-slate-200 text-base font-semibold">
                    <tr><th colspan="6">Grand total</th><td>₹{{ $purchase->total }}</td></tr>
                </tfoot>
            </table>
        </div>
        <div><h3 class="font-medium">Notes</h3><p class="whitespace-pre-wrap break-words text-slate-500">{{ $purchase->notes ?? 'No notes' }}</p></div>
    </section>
</x-app>
