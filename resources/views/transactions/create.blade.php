@php
    $type = $sale ? 'sale' : 'purchase';
    $resource = $type.'s';
    $party = $sale ? 'customer_id' : 'supplier_id';
@endphp
<x-app :title="'Create '.$type">
    <a class="block font-medium text-brand" href="{{ route($resource.'.index') }}">Back to {{ $resource }}</a>
    @if((!$sale && $contacts->isEmpty()) || $products->isEmpty())
        <section class="panel">
            Add an active @unless($sale)<a class="text-brand" href="{{ route('suppliers.index') }}">supplier</a> and @endunless
            <a class="text-brand" href="{{ route('products.index') }}">product</a> before posting a {{ $type }}.
        </section>
    @else
        @php
            $stock = $products->pluck('stock','id');
            $previous = collect((array)old('lines', []))->take(100)->map(fn ($line) => Arr::only((array)$line, $sale ? ['product_id','quantity'] : ['product_id','quantity','unit_cost']))->values();
            $prices = $sale ? $products->pluck('sale_price','id') : null;
        @endphp
        <form method="post" action="{{ route($resource.'.store') }}" class="space-y-6"
              x-data="documentForm({{ Js::from($stock) }}, {{ Js::from($previous) }}, {{ Js::from($prices) }})"
              @submit="post($event)" @pageshow.window="busy = false">
            @csrf
            <input type="hidden" name="request_key" value="{{ Str::isUuid(old('request_key','')) ? old('request_key') : $key }}">
            <section class="panel space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold">Receipt information</h2>
                    <p class="text-slate-500">Reference assigned on posting</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="font-medium">{{ $sale ? 'Customer' : 'Supplier *' }}
                        <select class="field" name="{{ $party }}" @required(!$sale)>
                            <option value="">{{ $sale ? 'Walk-in customer' : 'Select supplier' }}</option>
                            @foreach($contacts as $contact)
                                <option value="{{ $contact->id }}" @selected(old($party)==$contact->id)>{{ $contact->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <x-field name="document_date" :label="ucfirst($type).' date *'" type="date" :value="today()->toDateString()" :max="today()->toDateString()" />
                </div>
                <label class="block font-medium">Notes (optional)
                    <textarea name="notes" class="field" maxlength="2000" rows="2" placeholder="Optional details for this receipt">{{ is_string(old('notes')) ? old('notes') : '' }}</textarea>
                </label>
            </section>
            <section class="panel space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold">{{ $sale ? 'Products sold' : 'Products received' }}</h2>
                    <span class="text-slate-500">One row per product · INR</span>
                </div>
                <template x-for="(row, index) in rows" :key="row.id">
                    <fieldset class="grid items-end gap-3 border-t border-slate-200 pt-4 sm:grid-cols-2 xl:grid-cols-12">
                        <legend class="sr-only" x-text="'Product row ' + (index + 1)"></legend>
                        <label class="font-medium sm:col-span-2 xl:col-span-4">Product *
                            <select class="field" x-model="row.product" :name="'lines['+index+'][product_id]'" required>
                                <option value="">Choose a product</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->sku }} · {{ $product->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="pb-2 text-slate-500">Stock <span class="block font-semibold text-slate-900" x-text="stock[row.product] ?? '—'"></span></div>
                        <label class="font-medium xl:col-span-2">Quantity *
                            <input class="field" type="number" required min="1" max="1000000" step="1" x-model="row.quantity" :name="'lines['+index+'][quantity]'">
                        </label>
                        @if($sale)
                            <label class="font-medium xl:col-span-2">Selling price
                                <input class="field bg-slate-50" readonly :value="prices[row.product] ?? ''" :name="'lines['+index+'][quoted_price]'">
                            </label>
                        @else
                            <label class="font-medium xl:col-span-2">Unit cost *
                                <input class="field" inputmode="decimal" required pattern="[0-9]{1,10}([.][0-9]{1,2})?" placeholder="0.00"
                                       x-model="row.cost" :name="'lines['+index+'][unit_cost]'">
                            </label>
                        @endif
                        <div class="pb-2 text-slate-500 xl:col-span-2">Line total
                            <output class="block font-semibold break-all text-slate-900 tabular-nums" x-text="money(amount(row))"></output>
                        </div>
                        <button type="button" class="py-3 font-medium text-red-700 disabled:text-slate-400"
                                :disabled="rows.length === 1" @click="rows.splice(index,1)">Remove</button>
                        @if($sale)
                            <p x-cloak x-show="shortage(row)" role="alert" class="col-span-full text-red-700">Insufficient stock. Reduce the quantity or select another product.</p>
                        @endif
                    </fieldset>
                </template>
                <button type="button" class="rounded-lg border border-slate-200 px-4 py-2 font-semibold text-brand disabled:opacity-50"
                        @click="add()" :disabled="rows.length >= 100">+ Add product</button>
            </section>
            <section class="panel space-y-4">
                <dl class="ml-auto max-w-md space-y-3 tabular-nums" aria-live="polite">
                    <div class="flex justify-between text-slate-500"><dt>Subtotal</dt><dd x-text="money(total)"></dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-3 text-lg font-semibold"><dt>Grand total</dt><dd x-text="money(total)"></dd></div>
                </dl>
                <div class="flex items-center justify-end gap-5">
                    <a class="text-brand" href="{{ route($resource.'.index') }}">Cancel</a>
                    <button class="primary w-auto disabled:opacity-50" disabled :disabled="busy || total === null || rows.some(row => shortage(row))" x-text="busy ? 'Posting…' : 'Post {{ $type }}'">Post {{ $type }}</button>
                </div>
            </section>
        </form>
    @endif
</x-app>
