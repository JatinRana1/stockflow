@props(['movements'])
<div class="overflow-x-auto">
    <table class="w-full text-left whitespace-nowrap tabular-nums">
        <thead class="text-slate-500">
            <tr>
                <th>Reference</th><th>Product</th><th>Type</th><th>Before</th>
                <th>Change</th><th>After</th><th>Document date</th><th>Created by</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movements as $movement)
                @php
                    $document = $movement->inventoryTransaction;
                    $sale = $document->type === 'sale';
                @endphp
                <tr class="border-t border-slate-200">
                    <td>
                        @can($sale ? 'viewSale' : 'view', $document)
                            <a class="font-semibold text-brand" href="{{ route($document->type.'s.show',$document) }}">{{ $document->reference() }}</a>
                        @else
                            {{ $document->reference() }}
                        @endcan
                    </td>
                    <td>{{ $movement->product_name }}<span class="block text-xs text-slate-500">{{ $movement->sku }}</span></td>
                    <td>
                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', $sale ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-800'])>
                            {{ ucfirst($document->type) }}
                        </span>
                    </td>
                    <td>{{ $movement->balance_before }}</td>
                    <td @class(['font-semibold', $sale ? 'text-red-700' : 'text-emerald-800'])>{{ sprintf('%+d',$movement->quantity_delta) }}</td>
                    <td>{{ $movement->balance_after }}</td>
                    <td>{{ $document->document_date->format('d M Y') }}
                        <span class="block text-xs text-slate-500">Posted {{ $document->posted_at->utc()->format('d M Y H:i') }} UTC</span>
                    </td>
                    <td>{{ $document->user->name }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-12 text-center text-slate-500">No stock movements found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
