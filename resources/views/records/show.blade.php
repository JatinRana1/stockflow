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
    <a class="block font-medium text-brand" href="{{ route($resource.'.index') }}">Back to {{ $resource }}</a>
</x-app>
