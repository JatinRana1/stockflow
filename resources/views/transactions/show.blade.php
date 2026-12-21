@php
    $sale = $document->type === 'sale';
    $resource = $document->type.'s';
    $contact = $sale ? $document->customer : $document->supplier;
@endphp
<x-app :title="$document->reference()">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route($resource.'.index') }}" class="font-medium text-brand">Back to {{ $resource }}</a>
        @unless(config('app.public_demo'))
            <a href="{{ route($resource.'.create') }}" class="primary w-auto">New {{ $document->type }}</a>
        @endunless
    </div>
    <section class="panel space-y-6">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold">{{ ucfirst($document->type) }} receipt</h2>
            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">Posted</span>
        </div>
        <dl class="grid gap-5 sm:grid-cols-3">
            <div>
                <dt class="text-slate-500">{{ $sale ? 'Customer' : 'Supplier' }}</dt>
                <dd class="font-semibold">{{ $contact?->name ?? 'Walk-in' }}</dd>
                <dd class="break-all">{{ $contact?->email }}</dd>
                <dd>{{ $contact?->phone }}</dd>
            </div>
            <div><dt class="text-slate-500">{{ ucfirst($document->type) }} date</dt><dd>{{ $document->document_date->format('d M Y') }}</dd></div>
            <div>
                <dt class="text-slate-500">Created by</dt>
                <dd>{{ $document->user->name }}</dd>
                <dd class="text-slate-500">{{ $document->posted_at->utc()->format('d M Y H:i') }} UTC</dd>
            </div>
        </dl>
        <div class="overflow-x-auto">
            <table class="w-full text-right whitespace-nowrap tabular-nums">
                <thead class="text-slate-500"><tr>
                    <th class="text-left">Product</th><th>Movement</th><th>Before</th><th>{{ $sale ? 'Sold' : 'Received' }}</th><th>After</th><th>{{ $sale ? 'Selling price' : 'Unit cost' }}</th><th>Line total</th>
                </tr></thead>
                <tbody>
                    @foreach($document->movements as $movement)
                        <tr class="border-t border-slate-200">
                            <td class="text-left font-medium">{{ $movement->product_name }}<span class="block text-xs text-slate-500">{{ $movement->sku }}</span></td>
                            <td>#{{ $movement->id }}</td>
                            <td>{{ $movement->balance_before }}</td>
                            <td @class([$sale ? 'text-red-700' : 'text-emerald-800'])>{{ sprintf('%+d', $movement->quantity_delta) }}</td>
                            <td>{{ $movement->balance_after }}</td>
                            <td>₹{{ $movement->unit_price }}</td>
                            <td>₹{{ $movement->lineTotal() }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-slate-200 text-base font-semibold">
                    <tr><th colspan="6">Grand total</th><td>₹{{ $document->total }}</td></tr>
                </tfoot>
            </table>
        </div>
        <div><h3 class="font-medium">Notes</h3><p class="whitespace-pre-wrap break-words text-slate-500">{{ $document->notes ?? 'No notes' }}</p></div>
    </section>
</x-app>
