<x-app :title="ucfirst($resource)">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-slate-500">{{ $description }}</p>
        @can('create',$model)
            <a class="primary w-auto" href="{{ route($resource.'.create') }}">Create {{ Str::singular($resource) }}</a>
        @endcan
    </div>
    <section class="panel space-y-5">
        <form class="flex flex-wrap items-end gap-3" action="{{ route($resource.'.index') }}">
            <label class="grow font-medium">Search
                <input type="search" name="search" value="{{ request('search') }}" class="field" placeholder="Search {{ $resource }}">
            </label>
            <label class="font-medium">Status
                <select class="field" name="status">
                    <option value="active">Active</option>
                    <option value="archived" @selected(request('status')==='archived')>Archived</option>
                </select>
            </label>
            @if($resource==='products')
                <label class="font-medium">Category
                    <select name="category_id" class="field max-w-56">
                        <option value="">All categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id')==$category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="font-medium">Stock
                    <select name="stock_status" class="field">
                        <option value="">Any quantity</option>
                        @foreach(['low'=>'At or below threshold','out'=>'Out of stock','available'=>'In stock'] as $key=>$text)
                            <option value="{{ $key }}" @selected(request('stock_status')===$key)>{{ $text }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <button class="rounded-lg border border-slate-200 px-4 py-2.5 font-medium">Apply</button>
            <a class="py-3 text-brand" href="{{ route($resource.'.index') }}">Clear</a>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="text-slate-500"><tr>
                    <th>Name</th>
                    @if($resource==='products')
                        <th>SKU</th><th>Category</th><th>Price</th><th>Available</th><th>Threshold</th>
                    @endif
                    @if(in_array($resource,['suppliers','customers']))
                        <th>Email</th><th>Phone</th>
                    @endif
                    <th>Status</th><th>Actions</th>
                </tr></thead>
                <tbody>
                    @forelse($records as $record)
                        <tr class="border-t border-slate-200">
                            <td class="min-w-40 font-medium break-words">{{ $record->name }}</td>
                            @if($resource==='products')
                                <td>{{ $record->sku }}</td>
                                <td>{{ $record->category->name }}</td>
                                <td>₹{{ $record->sale_price }}</td>
                                <td>{{ $record->stock }}</td>
                                <td>{{ $record->reorder_point }}</td>
                            @endif
                            @if(in_array($resource,['suppliers','customers']))
                                <td>{{ $record->email ?? '—' }}</td>
                                <td>{{ $record->phone ?? '—' }}</td>
                            @endif
                            <td><x-record-status :record="$record" /></td>
                            <td><x-record-actions :resource="$resource" :record="$record" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="py-12 text-center text-slate-500">No {{ $resource }} found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    </section>
</x-app>
