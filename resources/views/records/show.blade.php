<x-app :title="ucfirst(Str::singular($resource)).' details'">
    <section class="panel max-w-2xl space-y-5">
        <x-record-status :record="$record" />
        <h2 class="text-xl font-semibold break-words">{{ $record->name }}</h2>
        @if($resource==='products')
            <dl class="grid grid-cols-2 gap-3">
                <dt>SKU</dt><dd>{{ $record->sku }}</dd>
                <dt>Category</dt><dd>{{ $record->category->name }}</dd>
                <dt>Selling price</dt><dd>₹{{ $record->sale_price }}</dd>
                <dt>Available stock</dt><dd>{{ $record->stock }}</dd>
                <dt>Stock status</dt>
                <dd>
                    @if($record->stock === 0)
                        <span class="font-semibold text-red-700">Out of stock</span>
                    @elseif($record->stock <= $record->reorder_point)
                        <span class="font-semibold text-amber-800">Low stock</span>
                    @else
                        <span class="font-semibold text-emerald-800">In stock</span>
                    @endif
                </dd>
                <dt>Total purchased</dt><dd>{{ $record->purchased ?? 0 }}</dd>
                <dt>Total sold</dt><dd>{{ abs($record->sold ?? 0) }}</dd>
                <dt>Low-stock threshold</dt><dd>{{ $record->reorder_point }}</dd>
            </dl>
            <p class="whitespace-pre-wrap break-words">{{ $record->description }}</p>
        @endif
        @if(in_array($resource,['suppliers','customers']))
            <dl class="grid grid-cols-2 gap-3 break-words">
                <dt>Email</dt><dd>{{ $record->email ?? 'Not provided' }}</dd>
                <dt>Phone</dt><dd>{{ $record->phone ?? 'Not provided' }}</dd>
            </dl>
        @endif
        <x-record-actions :record="$record" :resource="$resource" />
    </section>
    @if($resource === 'products')
        <section class="panel space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold">Recent stock movements</h2>
                <a class="font-medium text-brand" href="{{ route('stock-movements.index',['product_id'=>$record->id]) }}">View full history</a>
            </div>
            <x-movement-table :movements="$recent" />
        </section>
    @endif
    <a class="block font-medium text-brand" href="{{ route($resource.'.index') }}">Back to {{ $resource }}</a>
</x-app>
