<x-app title="Stock Movements">
    <p class="text-slate-500">Follow each stock change in posting order. Date filters use the document date.</p>
    <section class="panel space-y-5">
        <form class="flex flex-wrap items-end gap-3" action="{{ route('stock-movements.index') }}">
            <label class="grow font-medium">Search
                <input class="field" name="search" type="search" value="{{ request('search') }}" placeholder="Product, SKU or reference">
            </label>
            <label class="font-medium">Product
                <select class="field max-w-56" name="product_id">
                    <option value="">All products</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected(request('product_id')==$product->id)>{{ $product->sku }} · {{ $product->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="font-medium">Type
                <select class="field" name="type">
                    <option value="">All movements</option>
                    <option value="purchase" @selected(request('type')==='purchase')>Purchase</option>
                    <option value="sale" @selected(request('type')==='sale')>Sale</option>
                </select>
            </label>
            <label class="font-medium">From<input type="date" class="field" name="from" value="{{ request('from') }}"></label>
            <label class="font-medium">Through<input type="date" class="field" name="to" value="{{ request('to') }}"></label>
            <button class="rounded-lg border border-slate-200 px-4 py-2.5 font-medium">Apply</button>
            <a class="py-3 text-brand" href="{{ route('stock-movements.index') }}">Clear</a>
        </form>
        <x-movement-table :movements="$movements" />
        {{ $movements->links() }}
    </section>
</x-app>
